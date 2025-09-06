<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: ../public/login.php");
    exit;
}

require_once '../config/database.php';

$hallazgo_id = $_GET['id'] ?? null;
$programador_id = $_SESSION['user_id'];

if (!$hallazgo_id) {
    header("location: programador_auditorias.php");
    exit;
}

// Manejar la propuesta de solución
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['propuesta_solucion'])) {
    $propuesta = trim($_POST['propuesta_solucion']);
    if (!empty($propuesta)) {
        $sql_insert_propuesta = "INSERT INTO hallazgo_soluciones (hallazgo_id, programador_id, propuesta, estado_solucion) VALUES (?, ?, ?, 'Propuesta')";
        if ($stmt_insert = $conn->prepare($sql_insert_propuesta)) {
            $stmt_insert->bind_param("iis", $hallazgo_id, $programador_id, $propuesta);
            if ($stmt_insert->execute()) {
                // Redirigir para evitar reenvío del formulario
                header("location: programador_ver_detalle_error.php?id=" . $hallazgo_id . "&success=propuesta_enviada");
                exit;
            } else {
                $error_message = "Error al enviar la propuesta.";
            }
            $stmt_insert->close();
        }
    } else {
        $error_message = "La propuesta de solución no puede estar vacía.";
    }
}


$hallazgo = null;
$soluciones = [];

// Obtener detalles del hallazgo
$sql_hallazgo = "SELECT h.*, npc.punto_control_ref AS criterio, npc.normativa_nombre, a.nombre_proyecto AS nombre_auditoria, am.descripcion_elemento AS elemento_muestra
                 FROM auditoria_hallazgos h
                 JOIN normativa_puntos_control npc ON h.punto_control_id = npc.id
                 JOIN auditorias a ON h.auditoria_id = a.id
                 LEFT JOIN auditoria_muestra am ON h.muestra_id = am.id
                 WHERE h.id = ?";

if ($stmt_hallazgo = $conn->prepare($sql_hallazgo)) {
    $stmt_hallazgo->bind_param("i", $hallazgo_id);
    $stmt_hallazgo->execute();
    $result_hallazgo = $stmt_hallazgo->get_result();
    $hallazgo = $result_hallazgo->fetch_assoc();
    $stmt_hallazgo->close();
}

// Obtener historial de soluciones
$sql_soluciones = "SELECT s.*, u.nombre AS nombre_programador, au.nombre AS nombre_auditor 
                   FROM hallazgo_soluciones s
                   JOIN usuarios u ON s.programador_id = u.id
                   LEFT JOIN usuarios au ON s.auditor_id = au.id
                   WHERE s.hallazgo_id = ? ORDER BY s.fecha_propuesta DESC";

if ($stmt_soluciones = $conn->prepare($sql_soluciones)) {
    $stmt_soluciones->bind_param("i", $hallazgo_id);
    $stmt_soluciones->execute();
    $result_soluciones = $stmt_soluciones->get_result();
    while ($row = $result_soluciones->fetch_assoc()) {
        $soluciones[] = $row;
    }
    $stmt_soluciones->close();
}

$conn->close();

if (!$hallazgo) {
    echo "<div class=\"alert alert-danger\">Hallazgo no encontrado.</div>";
    exit;
}

$auditoria_id = $hallazgo['auditoria_id'];
$puede_proponer = in_array($hallazgo['estado_hallazgo'], ['En Corrección', 'Pendiente']) && (empty($soluciones) || $soluciones[0]['estado_solucion'] == 'Rechazada');

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles del Error: <?php echo htmlspecialchars($hallazgo['criterio']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="container my-5">
        <h2 class="mb-4">Detalles del Error: <?php echo htmlspecialchars($hallazgo['criterio']); ?> - <?php echo htmlspecialchars($hallazgo['normativa_nombre']); ?></h2>

        <?php if (isset($_GET['success']) && $_GET['success'] == 'propuesta_enviada'): ?>
            <div class="alert alert-success">Tu propuesta de solución ha sido enviada para revisión.</div>
        <?php endif; ?>
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header">Información General del Hallazgo</div>
            <div class="card-body">
                <p><strong>Auditoría:</strong> <?php echo htmlspecialchars($hallazgo['nombre_auditoria']); ?></p>
                <p><strong>Elemento de Muestra:</strong>
                    <?php
                    $elemento_muestra_text = $hallazgo['elemento_muestra'] ?: 'N/A';
                    if ($elemento_muestra_text !== 'N/A' && filter_var($elemento_muestra_text, FILTER_VALIDATE_URL)) {
                        echo '<a href="' . htmlspecialchars($elemento_muestra_text) . '" target="_blank" rel="noopener noreferrer">' . htmlspecialchars($elemento_muestra_text) . '</a>';
                    } else {
                        echo htmlspecialchars($elemento_muestra_text);
                    }
                    ?>
                </p>
                <p><strong>Descripción del Hallazgo:</strong> <?php echo nl2br(htmlspecialchars($hallazgo['descripcion_hallazgo'])); ?></p>
                <p><strong>Severidad:</strong> <?php echo htmlspecialchars($hallazgo['severidad']); ?></p>
                <p><strong>Estado:</strong> <span class="badge bg-warning text-dark"><?php echo htmlspecialchars($hallazgo['estado_hallazgo']); ?></span></p>
                <p><strong>Fecha de Detección:</strong> <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($hallazgo['fecha_creacion']))); ?></p>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">Detalles para Reproducir el Error</div>
            <div class="card-body">
                <p><strong>Pasos para Reproducir:</strong></p>
                <pre><?php echo htmlspecialchars($hallazgo['pasos_reproducir'] ?? 'No se han proporcionado pasos para la reproducción.'); ?></pre>
                <p><strong>Recomendación del Auditor:</strong></p>
                <pre><?php echo htmlspecialchars($hallazgo['recomendacion'] ?? 'No se ha proporcionado una recomendación.'); ?></pre>
            </div>
        </div>

        <!-- Historial de Soluciones y Propuestas -->
        <div class="card mb-4">
            <div class="card-header">Historial de Propuestas de Solución</div>
            <div class="card-body">
                <?php if (empty($soluciones)): ?>
                    <p>Aún no se han enviado propuestas de solución para este hallazgo.</p>
                <?php else: ?>
                    <?php foreach (array_reverse($soluciones) as $solucion):
                    ?>
                        <div class="border-bottom mb-3 pb-3">
                            <p><strong>Propuesta de:</strong> <?php echo htmlspecialchars($solucion['nombre_programador']); ?> (<?php echo date('d/m/Y H:i', strtotime($solucion['fecha_propuesta'])); ?>)</p>
                            <pre class="bg-light p-2 rounded"><code><?php echo htmlspecialchars($solucion['propuesta']); ?></code></pre>
                            <p><strong>Estado de la propuesta:</strong> 
                                <?php
                                $estado = $solucion['estado_solucion'];
                                $badge_class = '';
                                if ($estado == 'Propuesta') $badge_class = 'bg-info text-dark';
                                elseif ($estado == 'Aceptada') $badge_class = 'bg-success';
                                elseif ($estado == 'Rechazada') $badge_class = 'bg-danger';
                                ?>
                                <span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($estado); ?></span>
                            </p>
                            <?php if ($solucion['estado_solucion'] != 'Propuesta'): ?>
                                <div class="mt-2 p-3 bg-light border rounded">
                                    <p><strong>Revisión del Auditor:</strong> <?php echo htmlspecialchars($solucion['nombre_auditor'] ?? 'N/A'); ?> (<?php echo $solucion['fecha_revision'] ? date('d/m/Y H:i', strtotime($solucion['fecha_revision'])) : 'N/A'; ?>)</p>
                                    <p><strong>Comentarios:</strong></p>
                                    <pre><?php echo htmlspecialchars($solucion['comentarios_auditor'] ?: 'Sin comentarios.'); ?></pre>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Formulario para proponer solución -->
        <?php if (in_array($hallazgo['estado_hallazgo'], ['En Corrección', 'Pendiente'])): ?>
            <div class="card" id="form-propuesta-card">
                <div class="card-header">Proponer una Solución</div>
                <div class="card-body">
                    <?php if ($puede_proponer): ?>
                        <button id="btn-proponer" class="btn btn-primary">Proponer Solución</button>
                        <form id="form-propuesta" action="programador_ver_detalle_error.php?id=<?php echo $hallazgo_id; ?>" method="post" class="mt-3" style="display: none;">
                            <div class="mb-3">
                                <label for="propuesta_solucion" class="form-label">Describe tu propuesta de solución:</label>
                                <textarea name="propuesta_solucion" id="propuesta_solucion" class="form-control" rows="5" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-success">Enviar Propuesta</button>
                            <button type="button" id="btn-cancelar" class="btn btn-secondary">Cancelar</button>
                        </form>
                    <?php elseif (!empty($soluciones) && $soluciones[0]['estado_solucion'] == 'Propuesta'): ?>
                        <div class="alert alert-info">
                            Tu última propuesta está pendiente de revisión por parte del auditor. No puedes enviar una nueva hasta que la actual sea revisada.
                        </div>
                    <?php else: ?>
                         <div class="alert alert-warning">
                            Este hallazgo ya ha sido solucionado o no está en un estado que permita nuevas propuestas.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="mt-4">
            <a href="programador_ver_errores.php?auditoria_id=<?php echo $auditoria_id; ?>" class="btn btn-secondary">Volver al listado de errores</a>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const btnProponer = document.getElementById('btn-proponer');
            const formPropuesta = document.getElementById('form-propuesta');
            const btnCancelar = document.getElementById('btn-cancelar');

            if (btnProponer) {
                btnProponer.addEventListener('click', () => {
                    formPropuesta.style.display = 'block';
                    btnProponer.style.display = 'none';
                });
            }

            if (btnCancelar) {
                btnCancelar.addEventListener('click', () => {
                    formPropuesta.style.display = 'none';
                    btnProponer.style.display = 'block';
                });
            }

            if (window.location.hash === '#form-propuesta' && btnProponer) {
                btnProponer.click();
                const card = document.getElementById('form-propuesta-card');
                if (card) {
                    card.scrollIntoView({ behavior: 'smooth' });
                }
            }
        });
    </script>
</body>
</html>