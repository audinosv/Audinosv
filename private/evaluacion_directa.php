<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();
require_once '../config/database.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || ($_SESSION["rol"] !== 'auditor')) {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol'];
$user_id = $_SESSION['user_id'];
$auditoria = null;
$error_message = '';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("location: ver_auditorias.php");
    exit;
}

$auditoria_id = (int)$_GET['id'];

// Cargar datos de la auditoría
$sql_load = "SELECT a.*, u.nombre as nombre_cliente FROM auditorias a JOIN usuarios u ON a.cliente_id = u.id WHERE a.id = ? AND a.creador_id = ?";
if ($stmt_load = $conn->prepare($sql_load)) {
    $stmt_load->bind_param("ii", $auditoria_id, $user_id);
    $stmt_load->execute();
    $result = $stmt_load->get_result();
    if ($result->num_rows == 1) {
        $auditoria = $result->fetch_assoc();
    } else {
        $error_message = "Auditoría no encontrada o no tiene permiso para acceder a ella.";
    }
    $stmt_load->close();
} else {
    $error_message = "Error al preparar la consulta para cargar la auditoría.";
}

// Obtener los puntos de control según la normativa de la auditoría
$puntos_control = [];
if ($auditoria) {
    $normativa_parts = explode(' ', $auditoria['normativa']);
    $normativa_nombre = $normativa_parts[0];
    $normativa_version = $auditoria['normativa_version'] ?? '';

    $niveles_permitidos = [];
    switch ($auditoria['nivel_conformidad']) {
        case 'AAA': $niveles_permitidos[] = 'AAA';
        case 'AA':  $niveles_permitidos[] = 'AA';
        case 'A':   $niveles_permitidos[] = 'A';
    }

    $version_filter_sql = '';
    $version_params = [];
    $version_types = '';

    if ($normativa_nombre === 'WCAG') {
        if ($normativa_version === '2.2') {
            $version_filter_sql = ' AND normativa_version IN (?, ?)';
            $version_params = ['2.1', '2.2'];
            $version_types = 'ss';
        } else {
            $version_filter_sql = ' AND normativa_version = ?';
            $version_params = [$normativa_version];
            $version_types = 's';
        }
    } else {
        // For other normatives, assume exact version match
        $version_filter_sql = ' AND normativa_version = ?';
        $version_params = [$normativa_version];
        $version_types = 's';
    }

    $nivel_placeholders = implode(',', array_fill(0, count($niveles_permitidos), '?'));
    $sql_puntos = "SELECT npc.*, edr.resultado, edr.comentarios 
                   FROM normativa_puntos_control npc
                   LEFT JOIN evaluacion_directa_resultados edr ON npc.id = edr.punto_control_id AND edr.auditoria_id = ?
                   WHERE npc.normativa_nombre = ?" . $version_filter_sql . " AND npc.nivel_conformidad IN ($nivel_placeholders) ORDER BY npc.id";
    
    if ($stmt_puntos = $conn->prepare($sql_puntos)) {
        $types = 'is' . $version_types . str_repeat('s', count($niveles_permitidos));
        $params = array_merge([$auditoria_id, $normativa_nombre], $version_params, $niveles_permitidos);
        $stmt_puntos->bind_param($types, ...$params);
        $stmt_puntos->execute();
        $result_puntos = $stmt_puntos->get_result();
        while ($row = $result_puntos->fetch_assoc()) {
            $puntos_control[] = $row;
        }
        $stmt_puntos->close();

    // Obtener las muestras para el modal
    $sql_muestras = "SELECT id, descripcion_elemento FROM auditoria_muestra WHERE auditoria_id = ? ORDER BY descripcion_elemento ASC";
    if ($stmt_muestras = $conn->prepare($sql_muestras)) {
        $stmt_muestras->bind_param("i", $auditoria_id);
        $stmt_muestras->execute();
        $muestras = $stmt_muestras->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_muestras->close();
    }
    }
}

// Agrupar puntos de control por principio y ordenar numéricamente
$puntos_por_principio = [];
foreach ($puntos_control as $punto) {
    $principio_nombre = $punto['principio'];
    if (!isset($puntos_por_principio[$principio_nombre])) {
        $puntos_por_principio[$principio_nombre] = [];
    }
    $puntos_por_principio[$principio_nombre][] = $punto;
}

// Ordenar los principios numéricamente
uksort($puntos_por_principio, function($a, $b) {
    preg_match('/\d+/', $a, $matches_a);
    preg_match('/\d+/', $b, $matches_b);
    $num_a = (int)($matches_a[0] ?? 0);
    $num_b = (int)($matches_b[0] ?? 0);
    return $num_a <=> $num_b;
});



$focus_punto_id = isset($_GET['focus_punto_id']) ? (int)$_GET['focus_punto_id'] : null;
$principio_a_expandir = null;
if ($focus_punto_id) {
    foreach ($puntos_por_principio as $principio_nombre => $puntos_en_principio) {
        foreach ($puntos_en_principio as $punto) {
            if ($punto['id'] === $focus_punto_id) {
                $principio_a_expandir = $principio_nombre;
                break 2;
            }
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluación Directa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">Evaluación Directa: <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></h2>
                <a href="gestionar_auditoria.php?id=<?php echo $auditoria_id; ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver a la Auditoría</a>
            </div>

            <?php if ($error_message): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
            <?php elseif ($auditoria): ?>
                <div class="alert alert-info">
                    <h5 class="alert-heading">Detalles de la Auditoría</h5>
                    <p>
                        <strong>Normativa:</strong> <?php echo htmlspecialchars($auditoria['normativa']); ?><br>
                        <strong>Nivel de Conformidad:</strong> <?php echo htmlspecialchars($auditoria['nivel_conformidad']); ?>
                    </p>
                </div>

                <form id="form-evaluacion-directa">
                    <div class="accordion" id="accordionPrincipios">
                        <?php foreach ($puntos_por_principio as $principio_nombre => $puntos_en_principio): ?>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="headingPrincipio-<?php echo str_replace(' ', '-', $principio_nombre); ?>">
                                    <button class="accordion-button <?php echo ($principio_nombre !== $principio_a_expandir) ? 'collapsed' : ''; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePrincipio-<?php echo str_replace(' ', '-', $principio_nombre); ?>" aria-expanded="<?php echo ($principio_nombre === $principio_a_expandir) ? 'true' : 'false'; ?>" aria-controls="collapsePrincipio-<?php echo str_replace(' ', '-', $principio_nombre); ?>">
                                        Principio: <?php echo htmlspecialchars($principio_nombre); ?>
                                    </button>
                                </h2>
                                <div id="collapsePrincipio-<?php echo str_replace(' ', '-', $principio_nombre); ?>" class="accordion-collapse collapse <?php echo ($principio_nombre === $principio_a_expandir) ? 'show' : ''; ?>" aria-labelledby="headingPrincipio-<?php echo str_replace(' ', '-', $principio_nombre); ?>" data-bs-parent="#accordionPrincipios">
                                    <div class="accordion-body">
                                        <div class="accordion" id="accordionCriterios-<?php echo str_replace(' ', '-', $principio_nombre); ?>">
                                            <?php foreach ($puntos_en_principio as $punto): ?>
                                                <div class="accordion-item" id="item-<?php echo $punto['id']; ?>">
                                                    <h2 class="accordion-header" id="heading-<?php echo $punto['id']; ?>">
                                                        <button class="accordion-button <?php echo ($punto['id'] !== $focus_punto_id) ? 'collapsed' : ''; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-<?php echo $punto['id']; ?>" aria-expanded="<?php echo ($punto['id'] === $focus_punto_id) ? 'true' : 'false'; ?>" aria-controls="collapse-<?php echo $punto['id']; ?>">
                                                            <strong><?php echo htmlspecialchars($punto['punto_control_ref']); ?>:</strong> <?php echo htmlspecialchars($punto['descripcion']); ?> (<?php echo htmlspecialchars($punto['nivel_conformidad']); ?>)
                                                        </button>
                                                    </h2>
                                                    <div id="collapse-<?php echo $punto['id']; ?>" class="accordion-collapse collapse <?php echo ($punto['id'] === $focus_punto_id) ? 'show' : ''; ?>" aria-labelledby="heading-<?php echo $punto['id']; ?>" data-bs-parent="#accordionCriterios-<?php echo str_replace(' ', '-', $principio_nombre); ?>">
                                                        <div class="accordion-body">
                                                            <?php
                                                                $current_resultado = $punto['resultado'] ?? 'No Evaluado';
                                                                $current_comentarios = $punto['comentarios'] ?? '';
                                                            ?>
                                                            <div class="row align-items-center mb-3">
                                                                <div class="col-md-4">
                                                                    <label for="resultado-<?php echo $punto['id']; ?>" class="form-label">Valoración</label>
                                                                    <select class="form-select" name="resultado[<?php echo $punto['id']; ?>]" id="resultado-<?php echo $punto['id']; ?>">
                                                                        <option value="No Evaluado" <?php echo ($current_resultado === 'No Evaluado') ? 'selected' : ''; ?>>No Evaluado</option>
                                                                        <option value="Cumple" <?php echo ($current_resultado === 'Cumple') ? 'selected' : ''; ?>>Cumple</option>
                                                                        <option value="No Cumple" <?php echo ($current_resultado === 'No Cumple') ? 'selected' : ''; ?>>No Cumple</option>
                                                                        <option value="No Aplica" <?php echo ($current_resultado === 'No Aplica') ? 'selected' : ''; ?>>No Aplica</option>
                                                                        <option value="No Seguro" <?php echo ($current_resultado === 'No Seguro') ? 'selected' : ''; ?>>No Seguro</option>
                                                                    </select>
                                                                </div>
                                                                <div class="col-md-8">
                                                                    <button type="button" class="btn btn-warning btn-sm ms-3 btn-add-hallazgo" data-punto-id="<?php echo $punto['id']; ?>" style="display: none;"><i class="fas fa-plus"></i> Añadir Hallazgo</button>
                                                                </div>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label for="comentarios-<?php echo $punto['id']; ?>" class="form-label">Comentarios</label>
                                                                <textarea class="form-control" id="comentarios-<?php echo $punto['id']; ?>" name="comentarios[<?php echo $punto['id']; ?>]" rows="3"><?php echo htmlspecialchars($current_comentarios); ?></textarea>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="submit" class="btn btn-primary mt-4">Guardar Evaluación</button>
                </form>
            <?php endif; ?>
        </div>
    </main>

    <!-- Modal para crear hallazgo -->
    <div class="modal fade" id="modal-crear-hallazgo" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Crear Nuevo Hallazgo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="form-crear-hallazgo" enctype="multipart/form-data">
                        <div id="form-messages"></div>
                        <input type="hidden" name="auditoria_id" value="<?php echo $auditoria_id; ?>">
                        <input type="hidden" id="hallazgo-punto-control-id" name="punto_control_id">

                        <div class="mb-3">
                            <label class="form-label">Punto de Control:</label>
                            <p id="hallazgo-punto-control-desc" class="fw-bold"></p>
                        </div>

                        <div class="mb-3">
                            <label for="descripcion_hallazgo" class="form-label">Descripción breve <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="descripcion_hallazgo" name="descripcion_hallazgo" rows="3" required aria-required="true"></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="pasos_reproducir" class="form-label">Pasos para reproducir el error</label>
                            <textarea class="form-control" id="pasos_reproducir" name="pasos_reproducir" rows="3"></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="resultado_actual" class="form-label">Resultado Actual</label>
                                    <input type="text" class="form-control" id="resultado_actual" name="resultado_actual">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="resultado_esperado" class="form-label">Resultado Esperado</label>
                                    <input type="text" class="form-control" id="resultado_esperado" name="resultado_esperado">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="recomendacion" class="form-label">Recomendación</label>
                            <textarea class="form-control" id="recomendacion" name="recomendacion" rows="3"></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="severidad" class="form-label">Severidad <span class="text-danger">*</span></label>
                                    <select class="form-select" id="severidad" name="severidad" required aria-required="true">
                                        <option value="Baja">Baja</option>
                                        <option value="Media" selected>Media</option>
                                        <option value="Alta">Alta</option>
                                        <option value="Crítica">Crítica</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="prioridad" class="form-label">Prioridad <span class="text-danger">*</span></label>
                                    <select class="form-select" id="prioridad" name="prioridad" required aria-required="true">
                                        <option value="Baja">Baja</option>
                                        <option value="Media" selected>Media</option>
                                        <option value="Alta">Alta</option>
                                        <option value="Crítica">Crítica</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="impacto_funcional" class="form-label">Impacto Funcional</label>
                                    <input type="text" class="form-control" id="impacto_funcional" name="impacto_funcional">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Discapacidades Afectadas</label>
                            <div>
                                <input class="form-check-input" type="checkbox" value="Visual" id="discapacidad_visual" name="discapacidades_afectadas[]">
                                <label class="form-check-label" for="discapacidad_visual">Visual</label>
                            </div>
                            <div>
                                <input class="form-check-input" type="checkbox" value="Auditiva" id="discapacidad_auditiva" name="discapacidades_afectadas[]">
                                <label class="form-check-label" for="discapacidad_auditiva">Auditiva</label>
                            </div>
                            <div>
                                <input class="form-check-input" type="checkbox" value="Motriz" id="discapacidad_motriz" name="discapacidades_afectadas[]">
                                <label class="form-check-label" for="discapacidad_motriz">Motriz</label>
                            </div>
                            <div>
                                <input class="form-check-input" type="checkbox" value="Cognitiva" id="discapacidad_cognitiva" name="discapacidades_afectadas[]">
                                <label class="form-check-label" for="discapacidad_cognitiva">Cognitiva</label>
                            </div>
                            <div>
                                <input class="form-check-input" type="checkbox" value="Habla" id="discapacidad_habla" name="discapacidades_afectadas[]">
                                <label class="form-check-label" for="discapacidad_habla">Habla</label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="fichero_evidencia" class="form-label">Fichero de Evidencia</label>
                            <input type="file" class="form-control" id="fichero_evidencia" name="fichero_evidencia">
                        </div>

                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </form>
                </div>
            </div>
</main>

<!-- Modal para crear hallazgo -->
<div class="modal fade" id="modal-crear-hallazgo" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Crear Nuevo Hallazgo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="form-crear-hallazgo" enctype="multipart/form-data">
                        <div id="form-messages"></div>
                        <input type="hidden" name="auditoria_id" value="<?php echo $auditoria_id; ?>">
                        <input type="hidden" id="hallazgo-punto-control-id" name="punto_control_id">

                        <div class="mb-3">
                            <label class="form-label">Punto de Control:</label>
                            <p id="hallazgo-punto-control-desc" class="fw-bold"></p>
                        </div>

                        <div class="mb-3">
                            <label for="descripcion_hallazgo" class="form-label">Descripción breve <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="descripcion_hallazgo" name="descripcion_hallazgo" rows="3" required aria-required="true"></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="pasos_reproducir" class="form-label">Pasos para reproducir el error</label>
                            <textarea class="form-control" id="pasos_reproducir" name="pasos_reproducir" rows="3"></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="resultado_actual" class="form-label">Resultado Actual</label>
                                    <input type="text" class="form-control" id="resultado_actual" name="resultado_actual">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="resultado_esperado" class="form-label">Resultado Esperado</label>
                                    <input type="text" class="form-control" id="resultado_esperado" name="resultado_esperado">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="recomendacion" class="form-label">Recomendación</label>
                            <textarea class="form-control" id="recomendacion" name="recomendacion" rows="3"></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="severidad" class="form-label">Severidad <span class="text-danger">*</span></label>
                                    <select class="form-select" id="severidad" name="severidad" required aria-required="true">
                                        <option value="Baja">Baja</option>
                                        <option value="Media" selected>Media</option>
                                        <option value="Alta">Alta</option>
                                        <option value="Crítica">Crítica</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="prioridad" class="form-label">Prioridad <span class="text-danger">*</span></label>
                                    <select class="form-select" id="prioridad" name="prioridad" required aria-required="true">
                                        <option value="Baja">Baja</option>
                                        <option value="Media" selected>Media</option>
                                        <option value="Alta">Alta</option>
                                        <option value="Crítica">Crítica</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="impacto_funcional" class="form-label">Impacto Funcional</label>
                                    <input type="text" class="form-control" id="impacto_funcional" name="impacto_funcional">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Discapacidades Afectadas</label>
                            <div>
                                <input class="form-check-input" type="checkbox" value="Visual" id="discapacidad_visual" name="discapacidades_afectadas[]">
                                <label class="form-check-label" for="discapacidad_visual">Visual</label>
                            </div>
                            <div>
                                <input class="form-check-input" type="checkbox" value="Auditiva" id="discapacidad_auditiva" name="discapacidades_afectadas[]">
                                <label class="form-check-label" for="discapacidad_auditiva">Auditiva</label>
                            </div>
                            <div>
                                <input class="form-check-input" type="checkbox" value="Motriz" id="discapacidad_motriz" name="discapacidades_afectadas[]">
                                <label class="form-check-label" for="discapacidad_motriz">Motriz</label>
                            </div>
                            <div>
                                <input class="form-check-input" type="checkbox" value="Cognitiva" id="discapacidad_cognitiva" name="discapacidades_afectadas[]">
                                <label class="form-check-label" for="discapacidad_cognitiva">Cognitiva</label>
                            </div>
                            <div>
                                <input class="form-check-input" type="checkbox" value="Habla" id="discapacidad_habla" name="discapacidades_afectadas[]">
                                <label class="form-check-label" for="discapacidad_habla">Habla</label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="fichero_evidencia" class="form-label">Fichero de Evidencia</label>
                            <input type="file" class="form-control" id="fichero_evidencia" name="fichero_evidencia">
                        </div>

                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

<div aria-live="polite" aria-atomic="true" class="position-relative">
    <div class="toast-container position-fixed bottom-0 end-0 p-3" id="toast-container">
        <!-- Toasts will be appended here -->
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const auditoriaId = <?php echo $auditoria_id; ?>;
    // Para cada grupo de radios de resultado
    document.querySelectorAll('.accordion-body').forEach(function(body) {
        const select = body.querySelector('select[name^="resultado"]');
        const btnHallazgo = body.querySelector('.btn-add-hallazgo');

        if (select && btnHallazgo) {
            function toggleHallazgo() {
                const selectedValue = select.value;
                if (selectedValue === 'No Cumple' || selectedValue === 'No Seguro') {
                    btnHallazgo.style.display = 'inline-block';
                } else {
                    btnHallazgo.style.display = 'none';
                }
            }

            select.addEventListener('change', toggleHallazgo);
            // Inicializa el estado al cargar
            toggleHallazgo();
        }
    });

    document.querySelectorAll('.btn-add-hallazgo').forEach(btn => {
        btn.addEventListener('click', function() {
            const puntoControlId = this.dataset.puntoId;
            const select = document.getElementById(`resultado-${puntoControlId}`);
            const resultado = select.value;

            const formData = new FormData();
            formData.append('action', 'save_evaluacion_directa');
            formData.append('auditoria_id', auditoriaId);
            formData.append(`resultado[${puntoControlId}]`, resultado);

            fetch('ajax_evaluacion.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = `auditoria_hallazgos.php?id=${auditoriaId}&punto_control_id=${puntoControlId}&return_to=evaluacion_directa`;
                } else {
                    showToast('Error al guardar el resultado: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                showToast('Error de conexión al guardar el resultado.', 'danger');
            });
        });
    });

    const form = document.getElementById('form-evaluacion-directa');
    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(form);
        formData.append('action', 'save_evaluacion_directa');
        formData.append('auditoria_id', auditoriaId);

        fetch('ajax_evaluacion.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
            } else {
                showToast(data.message, 'danger');
            }
        })
        .catch(error => {
            showToast('Error de conexión.', 'danger');
        });
    });

    function showToast(message, type) {
        const toastContainer = document.getElementById('toast-container');
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-white bg-${type} border-0`;
        toast.role = 'alert';
        toast.ariaLive = 'assertive';
        toast.ariaAtomic = 'true';

        const dFlex = document.createElement('div');
        dFlex.className = 'd-flex';

        const toastBody = document.createElement('div');
        toastBody.className = 'toast-body';
        toastBody.textContent = message;

        const closeButton = document.createElement('button');
        closeButton.type = 'button';
        closeButton.className = 'btn-close btn-close-white me-2 m-auto';
        closeButton.dataset.bsDismiss = 'toast';
        closeButton.ariaLabel = 'Close';

        dFlex.appendChild(toastBody);
        dFlex.appendChild(closeButton);
        toast.appendChild(dFlex);

        toastContainer.appendChild(toast);

        const bsToast = new bootstrap.Toast(toast);
        bsToast.show();

        toast.addEventListener('hidden.bs.toast', function () {
            toast.remove();
        });
    }

    setInterval(function() {
        const form = document.getElementById('form-evaluacion-directa');
        const formData = new FormData(form);
        formData.append('action', 'save_evaluacion_directa');
        formData.append('auditoria_id', auditoriaId);

        const savingIndicator = document.createElement('span');
        savingIndicator.textContent = 'Guardando automáticamente...';
        savingIndicator.className = 'ms-2 text-muted';
        form.querySelector('button[type="submit"]').insertAdjacentElement('afterend', savingIndicator);

        fetch('ajax_evaluacion.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Resultados guardados automáticamente.', 'success');
            } else {
                showToast('Error al guardar automáticamente: ' + data.message, 'danger');
            }
        })
        .catch(error => {
            showToast('Error de conexión al guardar automáticamente.', 'danger');
        })
        .finally(() => {
            savingIndicator.remove();
        });
    }, 1800000);
});
</script>

    <?php include('../includes/footer.php'); ?>