<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !in_array($_SESSION["rol"], ['auditor', 'admin'])) {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol'];

require_once '../config/database.php';

$contacto_id = $_GET['id'] ?? null;

if (!$contacto_id) {
    header("location: mis_clientes.php");
    exit;
}

$contacto = null;
$auditorias = [];
$cliente_id = null;

// 1. Obtener datos del contacto y su usuario asociado
$sql_contacto = "SELECT cc.id, cc.nombre_contacto, cc.email_contacto, cc.telefono_contacto, cc.usuario_asociado_id, cc.cliente_id, r.nombre AS rol_nombre 
                 FROM clientes_contactos cc 
                 LEFT JOIN roles r ON cc.rol_id = r.id 
                 WHERE cc.id = ?";

if ($stmt_contacto = $conn->prepare($sql_contacto)) {
    $stmt_contacto->bind_param("i", $contacto_id);
    $stmt_contacto->execute();
    $result_contacto = $stmt_contacto->get_result();
    $contacto = $result_contacto->fetch_assoc();
    $stmt_contacto->close();
    
    if ($contacto) {
        $usuario_asociado_id = $contacto['usuario_asociado_id'];
        $cliente_id = $contacto['cliente_id'];

        // 2. Obtener las auditorías asociadas a este contacto (a través de la tabla auditoria_usuarios)
        if ($usuario_asociado_id) {
            $sql_auditorias = "SELECT a.id, a.nombre_proyecto, a.fecha_solicitud, a.fecha_finalizacion, a.estado, au.rol_secundario
                               FROM auditorias a
                               JOIN auditoria_usuarios au ON a.id = au.auditoria_id
                               WHERE au.usuario_id = ?
                               ORDER BY a.fecha_solicitud DESC";
            if ($stmt_auditorias = $conn->prepare($sql_auditorias)) {
                $stmt_auditorias->bind_param("i", $usuario_asociado_id);
                $stmt_auditorias->execute();
                $result_auditorias = $stmt_auditorias->get_result();
                while ($row = $result_auditorias->fetch_assoc()) {
                    $auditorias[] = $row;
                }
                $stmt_auditorias->close();
            }
        }
    }
}

$conn->close();

if (!$contacto) {
    echo "<div class=\"alert alert-danger\" role=\"alert\">Contacto no encontrado.</div>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles del Contacto: <?php echo htmlspecialchars($contacto['nombre_contacto']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Detalles del Contacto: <?php echo htmlspecialchars($contacto['nombre_contacto']); ?></h2>

        <div class="card mb-4">
            <div class="card-header">
                Información General del Contacto
            </div>
            <div class="card-body">
                <p><strong>Nombre:</strong> <?php echo htmlspecialchars($contacto['nombre_contacto']); ?></p>
                <p><strong>Correo Electrónico:</strong> <?php echo htmlspecialchars($contacto['email_contacto']); ?></p>
                <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($contacto['telefono_contacto'] ?: 'N/A'); ?></p>
                <p><strong>Rol Principal:</strong> <?php echo htmlspecialchars($contacto['rol_nombre'] ?: 'N/A'); ?></p>
            </div>
        </div>

        <h3 class="mb-3">Auditorías Asociadas</h3>
        <?php if (empty($auditorias)): ?>
            <div class="alert alert-info" role="alert">
                Este contacto no está asociado a ninguna auditoría.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Nombre del Proyecto</th>
                            <th>Rol en la Auditoría</th>
                            <th>Fecha de Solicitud</th>
                            <th>Fecha de Finalización</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($auditorias as $auditoria):
                            // Ensure date formatting is safe and handles potential nulls
                            $fecha_solicitud_formatted = isset($auditoria['fecha_solicitud']) ? date('d/m/Y', strtotime($auditoria['fecha_solicitud'])) : 'N/A';
                            $fecha_finalizacion_formatted = isset($auditoria['fecha_finalizacion']) ? date('d/m/Y', strtotime($auditoria['fecha_finalizacion'])) : 'N/A';
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst($auditoria['rol_secundario'])); ?></td>
                                <td><?php echo htmlspecialchars($fecha_solicitud_formatted); ?></td>
                                <td><?php echo htmlspecialchars($fecha_finalizacion_formatted); ?></td>
                                <td><?php echo htmlspecialchars($auditoria['estado']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="mt-3">
            <a href="ver_cliente.php?id=<?php echo $cliente_id; ?>" class="btn btn-secondary">Volver al Cliente</a>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
