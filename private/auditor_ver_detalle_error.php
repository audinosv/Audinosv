<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();

// Asegurarse de que el usuario está logueado y es un auditor (o admin)
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !in_array($_SESSION['rol'], ['auditor', 'administrador'])) {
    header("location: ../public/login.php");
    exit;
}

require_once '../config/database.php';

$hallazgo_id = $_GET['id'] ?? null;
$auditor_id = $_SESSION['user_id'];

if (!$hallazgo_id) {
    // Redirigir a una página de gestión de auditorías si no hay ID
    header("location: gestionar_auditoria.php"); 
    exit;
}

// Manejar la revisión de la solución
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['solucion_id'], $_POST['decision'])) {
    $solucion_id = $_POST['solucion_id'];
    $decision = $_POST['decision']; // 'Aceptada' o 'Rechazada'
    $comentarios = trim($_POST['comentarios_auditor']);

    $conn->begin_transaction();

    try {
        // Actualizar el estado de la solución
        $sql_update_solucion = "UPDATE hallazgo_soluciones SET estado_solucion = ?, comentarios_auditor = ?, auditor_id = ?, fecha_revision = NOW() WHERE id = ?";
        $stmt_update = $conn->prepare($sql_update_solucion);
        $stmt_update->bind_param("ssii", $decision, $comentarios, $auditor_id, $solucion_id);
        $stmt_update->execute();

        // Si es aceptada, actualizar el estado del hallazgo a 'Solucionado'
        if ($decision == 'Aceptada') {
            $sql_update_hallazgo = "UPDATE auditoria_hallazgos SET estado_hallazgo = 'Verificado', fecha_solucion = NOW() WHERE id = ?";
            $stmt_hallazgo_update = $conn->prepare($sql_update_hallazgo);
            $stmt_hallazgo_update->bind_param("i", $hallazgo_id);
            $stmt_hallazgo_update->execute();
        }

        $conn->commit();
        header("location: auditor_ver_detalle_error.php?id=" . $hallazgo_id . "&success=revision_guardada");
        exit;

    } catch (mysqli_sql_exception $exception) {
        $conn->rollback();
        $error_message = "Error al procesar la revisión.";
    }
}


$hallazgo = null;
$soluciones = [];

// Cargar datos del hallazgo y soluciones (similar a la vista de programador)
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
$propuesta_pendiente = null;
if (!empty($soluciones) && $soluciones[0]['estado_solucion'] == 'Propuesta') {
    $propuesta_pendiente = $soluciones[0];
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revisar Solución de Error: <?php echo htmlspecialchars($hallazgo['criterio']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="container my-5">
        <h2 class="mb-4">Revisar Solución de Error: <?php echo htmlspecialchars($hallazgo['criterio']); ?></h2>

        <?php if (isset($_GET['success'])) : ?>
            <div class="alert alert-success">Revisión guardada correctamente.</div>
        <?php endif; ?>
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <!-- Detalles del Hallazgo -->
        <div class="card mb-4">
            <div class="card-header">Información del Hallazgo</div>
            <div class="card-body">
                 <p><strong>Auditoría:</strong> <?php echo htmlspecialchars($hallazgo['nombre_auditoria']); ?></p>
                <p><strong>Elemento de Muestra:</strong> <?php echo htmlspecialchars($hallazgo['elemento_muestra'] ?: 'N/A'); ?></p>
                <p><strong>Descripción:</strong> <?php echo nl2br(htmlspecialchars($hallazgo['descripcion_hallazgo'])); ?></p>
                <p><strong>Severidad:</strong> <?php echo htmlspecialchars($hallazgo['severidad']); ?></p>
                <p><strong>Estado Actual:</strong> <span class="badge bg-warning text-dark"><?php echo htmlspecialchars($hallazgo['estado_hallazgo']); ?></span></p>
            </div>
        </div>

        <!-- Revisión de Propuesta Pendiente -->
        <?php if ($propuesta_pendiente): ?>
            <div class="card mb-4 border-primary">
                <div class="card-header bg-primary text-white">Propuesta de Solución Pendiente de Revisión</div>
                <div class="card-body">
                    <p><strong>Propuesta de:</strong> <?php echo htmlspecialchars($propuesta_pendiente['nombre_programador']); ?> (<?php echo date('d/m/Y H:i', strtotime($propuesta_pendiente['fecha_propuesta'])); ?>)</p>
                    <p><strong>Solución Propuesta:</strong></p>
                    <pre class="bg-light p-2 rounded"><code><?php echo htmlspecialchars($propuesta_pendiente['propuesta']); ?></code></pre>
                    
                    <hr>

                    <form action="auditor_ver_detalle_error.php?id=<?php echo $hallazgo_id; ?>" method="post">
                        <input type="hidden" name="solucion_id" value="<?php echo $propuesta_pendiente['id']; ?>">
                        <div class="mb-3">
                            <label for="comentarios_auditor" class="form-label"><strong>Tus Comentarios (Obligatorio si se rechaza):</strong></label>
                            <textarea name="comentarios_auditor" id="comentarios_auditor" class="form-control" rows="4"></textarea>
                        </div>
                        <button type="submit" name="decision" value="Aceptada" class="btn btn-success">Aceptar Solución</button>
                        <button type="submit" name="decision" value="Rechazada" class="btn btn-danger">Rechazar Solución</button>
                    </form>
                </div>
            </div>
        <?php elseif ($hallazgo['estado_hallazgo'] != 'Verificado'): ?>
             <div class="alert alert-info">No hay nuevas propuestas de solución para revisar en este momento.</div>
        <?php endif; ?>

        <!-- Historial de Revisiones -->
        <div class="card mb-4">
            <div class="card-header">Historial de Propuestas</div>
            <div class="card-body">
                <?php if (empty($soluciones)): ?>
                    <p>No hay historial de propuestas para este hallazgo.</p>
                <?php else: ?>
                    <?php foreach ($soluciones as $solucion):
                        $estado = $solucion['estado_solucion'];
                        $badge_class = '';
                        if ($estado == 'Propuesta') $badge_class = 'bg-info text-dark';
                        elseif ($estado == 'Aceptada') $badge_class = 'bg-success';
                        elseif ($estado == 'Rechazada') $badge_class = 'bg-danger';
                    ?>
                        <div class="border-bottom mb-3 pb-3">
                             <p><strong>Propuesta de:</strong> <?php echo htmlspecialchars($solucion['nombre_programador']); ?> (<?php echo date('d/m/Y H:i', strtotime($solucion['fecha_propuesta'])); ?>)</p>
                            <pre class="bg-light p-2 rounded"><code><?php echo htmlspecialchars($solucion['propuesta']); ?></code></pre>
                            <p><strong>Estado:</strong> 
                                <span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($estado); ?></span>
                            </p>
                            <?php if ($solucion['estado_solucion'] != 'Propuesta'): ?>
                                <div class="mt-2 p-3 bg-light border rounded">
                                    <p><strong>Revisado por:</strong> <?php echo htmlspecialchars($solucion['nombre_auditor'] ?? 'N/A'); ?> (<?php echo $solucion['fecha_revision'] ? date('d/m/Y H:i', strtotime($solucion['fecha_revision'])) : 'N/A'; ?>)</p>
                                    <p><strong>Comentarios del Auditor:</strong></p>
                                    <pre><?php echo htmlspecialchars($solucion['comentarios_auditor'] ?: 'Sin comentarios.'); ?></pre>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="mt-4">
            <a href="gestionar_auditoria.php?id=<?php echo $auditoria_id; ?>" class="btn btn-secondary">Volver a la Auditoría</a>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
