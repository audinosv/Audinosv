<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();
require_once '../config/database.php';

// 1. Verificación de sesión y rol
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'auditor') {
    header("location: ../public/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$auditoria = null;
$error_message = '';
$muestras = [];
$puntos_control = [];

// 2. Validar y obtener el ID de la auditoría desde la URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("location: ver_auditorias.php");
    exit;
}
$auditoria_id = (int)$_GET['id'];

$selected_punto_control_id = isset($_GET['punto_control_id']) ? (int)$_GET['punto_control_id'] : 0;
$selected_muestra_id = isset($_GET['muestra_id']) ? (int)$_GET['muestra_id'] : 0;
$return_to = isset($_GET['return_to']) ? htmlspecialchars($_GET['return_to']) : '';

// 3. Obtener los detalles de la auditoría para asegurar permisos y obtener configuración
$sql_load_audit = "SELECT a.*, u.nombre as nombre_cliente FROM auditorias a JOIN usuarios u ON a.cliente_id = u.id WHERE a.id = ? AND a.creador_id = ?";
if ($stmt_load_audit = $conn->prepare($sql_load_audit)) {
    $stmt_load_audit->bind_param("ii", $auditoria_id, $user_id);
    $stmt_load_audit->execute();
    $result = $stmt_load_audit->get_result();
    if ($result->num_rows == 1) {
        $auditoria = $result->fetch_assoc();
    } else {
        $error_message = "Auditoría no encontrada o no tiene permiso para acceder a ella.";
    }
    $stmt_load_audit->close();
} else {
    $error_message = "Error al preparar la consulta para cargar la auditoría.";
}

if ($auditoria) {
    // 4. Obtener los elementos de la muestra para el primer desplegable
    $sql_muestras = "SELECT id, descripcion_elemento FROM auditoria_muestra WHERE auditoria_id = ? ORDER BY descripcion_elemento ASC";
    if ($stmt_muestras = $conn->prepare($sql_muestras)) {
        $stmt_muestras->bind_param("i", $auditoria_id);
        $stmt_muestras->execute();
        $muestras = $stmt_muestras->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_muestras->close();
    }

    // 5. Lógica para filtrar los Criterios de Éxito según la configuración de la auditoría
    $normativa_nombre = $auditoria['normativa'];
    $normativa_version = $auditoria['normativa_version'];
    $nivel_conformidad = $auditoria['nivel_conformidad'];

    // Determinar los niveles de conformidad permitidos (jerarquía A < AA < AAA)
    $niveles_permitidos = [];
    switch ($nivel_conformidad) {
        case 'AAA': $niveles_permitidos[] = 'AAA';
        case 'AA':  $niveles_permitidos[] = 'AA';
        case 'A':   $niveles_permitidos[] = 'A';
    }

    // Construcción de la consulta SQL dinámica
    $sql_puntos = "SELECT id, punto_control_ref, descripcion FROM normativa_puntos_control WHERE normativa_nombre = ?";
    $params = [$normativa_nombre];
    $types = 's';

    // Lógica especial para WCAG 2.2 que incluye 2.1
    if ($normativa_nombre === 'WCAG' && $normativa_version === '2.2') {
        $sql_puntos .= " AND normativa_version IN (?, ?)";
        $params[] = '2.1';
        $params[] = '2.2';
        $types .= 'ss';
    } else {
        $sql_puntos .= " AND normativa_version = ?";
        $params[] = $normativa_version;
        $types .= 's';
    }

    if (!empty($niveles_permitidos)) {
        $placeholders = implode(',', array_fill(0, count($niveles_permitidos), '?'));
        $sql_puntos .= " AND nivel_conformidad IN ($placeholders)";
        $params = array_merge($params, $niveles_permitidos);
        $types .= str_repeat('s', count($niveles_permitidos));
    }

    $sql_puntos .= " ORDER BY punto_control_ref ASC";

    if ($stmt_puntos = $conn->prepare($sql_puntos)) {
        $stmt_puntos->bind_param($types, ...$params);
        $stmt_puntos->execute();
        $puntos_control = $stmt_puntos->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_puntos->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Hallazgo de Auditoría</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <div class="container">
            <?php if ($error_message): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
            <?php elseif ($auditoria): ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="mb-0">Registrar Hallazgo: <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></h2>
                    <a href="gestionar_auditoria.php?id=<?php echo $auditoria_id; ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver a la Auditoría</a>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">Nuevo Hallazgo</h4>
                    </div>
                    <div class="card-body">
                        <form id="form-crear-hallazgo" enctype="multipart/form-data">
                            <div id="form-messages"></div>
                            <input type="hidden" name="auditoria_id" value="<?php echo $auditoria_id; ?>">
                            <input type="hidden" name="return_to" value="<?php echo $return_to; ?>">

                            <div class="mb-3">
                                <label for="muestra_id" class="form-label">Página Web <span class="text-danger">*</span></label>
                                <select class="form-select" id="muestra_id" name="muestra_id" required aria-required="true">
                                    <option value="" disabled selected>Seleccione una página o elemento...</option>
                                    <?php foreach ($muestras as $muestra): ?>
                                        <option value="<?php echo $muestra['id']; ?>" <?php if ($muestra['id'] == $selected_muestra_id) echo 'selected'; ?>><?php echo htmlspecialchars($muestra['descripcion_elemento']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="punto_control_id" class="form-label">Criterio de Éxito Incumplido <span class="text-danger">*</span></label>
                                <select class="form-select" id="punto_control_id" name="punto_control_id" required aria-required="true">
                                    <option value="" disabled selected>Seleccione un criterio...</option>
                                    <?php foreach ($puntos_control as $punto): ?>
                                        <option value="<?php echo $punto['id']; ?>" <?php if ($punto['id'] == $selected_punto_control_id) echo 'selected'; ?>>
                                            <?php echo htmlspecialchars($punto['punto_control_ref'] . ' - ' . $punto['descripcion']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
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

                            <button type="submit" class="btn btn-primary">Continuar</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning">No se pudo cargar la información de la auditoría.</div>
            <?php endif; ?>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('form-crear-hallazgo').addEventListener('submit', function(e) {
            e.preventDefault();

            const form = e.target;
            const formData = new FormData(form);
            const messagesDiv = document.getElementById('form-messages');

            fetch('ajax_hallazgos.php?action=create', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    messagesDiv.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    form.reset();
                    const returnTo = formData.get('return_to');
                    const puntoControlId = formData.get('punto_control_id');
                    if (returnTo === 'evaluacion_directa') {
                        setTimeout(() => {
                            window.location.href = `evaluacion_directa.php?id=<?php echo $auditoria_id; ?>&focus_punto_id=${puntoControlId}`;
                        }, 1000);
                    } else {
                        setTimeout(() => {
                            messagesDiv.innerHTML = '';
                        }, 3000);
                    }
                } else {
                    messagesDiv.innerHTML = '<div class="alert alert-danger">' + (data.message || 'Ocurrió un error inesperado.') + '</div>';
                }
            })
            .catch(error => {
                messagesDiv.innerHTML = '<div class="alert alert-danger">Error de conexión. Por favor, inténtelo de nuevo.</div>';
                console.error('Error:', error);
            });
        });
    </script>
</body>
</html>
