<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();
require_once '../config/database.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'cliente') {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol']; // Definir $user_rol para header_private.php

$cliente_id = $_SESSION['user_id'];
$auditoria = null;
$error_message = '';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("location: cliente_ver_auditorias.php");
    exit;
}

$auditoria_id = (int)$_GET['id'];

// Cargar datos de la auditoría para el cliente
$sql_load = "SELECT a.*, u.nombre as nombre_auditor FROM auditorias a JOIN usuarios u ON a.creador_id = u.id WHERE a.id = ? AND a.cliente_id = ?";
if ($stmt_load = $conn->prepare($sql_load)) {
    $stmt_load->bind_param("ii", $auditoria_id, $cliente_id);
    $stmt_load->execute();
    $result = $stmt_load->get_result();
    if ($result->num_rows == 1) {
        $auditoria = $result->fetch_assoc();
        // Solo permitir revisión si el estado es 'pendiente' o 'modificado'
        if (!in_array($auditoria['acuerdo_estado'], ['pendiente', 'modificado'])) {
            header("location: cliente_ver_auditorias.php?status=invalid_access");
            exit;
        }
    } else {
        $error_message = "Auditoría no encontrada o no tiene permiso para revisarla.";
    }
    $stmt_load->close();
} else {
    $error_message = "Error al cargar la información de la auditoría.";
}

// Marcar notificación como leída
if (isset($_GET['notif_id']) && is_numeric($_GET['notif_id'])) {
    $notif_id = (int)$_GET['notif_id'];
    $sql_mark_read = "UPDATE notificaciones SET leida = 1 WHERE id = ? AND usuario_id = ?";
    if ($stmt_mark_read = $conn->prepare($sql_mark_read)) {
        $stmt_mark_read->bind_param("ii", $notif_id, $cliente_id);
        $stmt_mark_read->execute();
        $stmt_mark_read->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revisar Acuerdo de Auditoría</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="container my-5">
        <?php if ($error_message): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
            <a href="cliente_ver_auditorias.php" class="btn btn-secondary">Volver a Mis Auditorías</a>
        <?php elseif ($auditoria): ?>
            <h2>Revisar Acuerdo: <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></h2>
            <p>Por favor, revise los términos del acuerdo de auditoría propuesto por <strong><?php echo htmlspecialchars($auditoria['nombre_auditor']); ?></strong>. Puede aceptar el acuerdo para iniciar la auditoría o rechazarlo con comentarios para que el auditor lo modifique.</p>
            
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Detalles del Acuerdo</h5>
                </div>
                <div class="card-body">
                    <!-- Aquí se mostrarían los detalles del acuerdo. Por ahora, un placeholder. -->
                    <p><strong>Estándar:</strong> <?php echo htmlspecialchars($auditoria['alcance_estandar'] ?? 'No definido'); ?></p>
                    <p><strong>Versión:</strong> <?php echo htmlspecialchars($auditoria['alcance_version'] ?? 'No definido'); ?></p>
                    <p><strong>Nivel de Conformidad:</strong> <?php echo htmlspecialchars($auditoria['alcance_nivel_conformidad_adicional'] ?? 'No definido'); ?></p>
                    <p><strong>Fecha de Inicio Propuesta:</strong> <?php echo htmlspecialchars($auditoria['cronologia_inicio'] ?? 'No definido'); ?></p>
                    <p class="text-center">
                        <a href="generar_acuerdo_pdf.php?id=<?php echo $auditoria_id; ?>" target="_blank" class="btn btn-primary"><i class="fas fa-file-pdf"></i> Ver Acuerdo Completo en PDF</a>
                    </p>
                </div>
            </div>

            <form action="procesar_decision_acuerdo.php" method="post" class="mt-4">
                <input type="hidden" name="auditoria_id" value="<?php echo $auditoria_id; ?>">
                
                <div class="mb-3">
                    <label for="comentarios" class="form-label">Comentarios (Opcional si acepta, requerido si rechaza)</label>
                    <textarea class="form-control" id="comentarios" name="comentarios" rows="4" placeholder="Si rechaza el acuerdo, por favor explique los motivos aquí..."></textarea>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" name="decision" value="rechazado" class="btn btn-danger me-2" id="btn-rechazar"><i class="fas fa-times"></i> Rechazar Acuerdo</button>
                    <button type="submit" name="decision" value="aceptado" class="btn btn-success"><i class="fas fa-check"></i> Aceptar Acuerdo</button>
                </div>
            </form>
        <?php endif; ?>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('btn-rechazar').addEventListener('click', function(e) {
            const comentarios = document.getElementById('comentarios').value.trim();
            if (comentarios === '') {
                alert('Los comentarios son obligatorios si rechaza el acuerdo.');
                e.preventDefault();
            }
        });
    </script>
</body>
</html>
