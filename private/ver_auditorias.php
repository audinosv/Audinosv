<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");
// header("Strict-Transport-Security: max-age=31536000; includeSubDomains"); // Solo si se sirve exclusivamente a través de HTTPS

session_start();
require_once '../config/database.php';

// Proteger la página: verificar que el usuario ha iniciado sesión y es un auditor
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || ($_SESSION["rol"] !== 'auditor' && $_SESSION["rol"] !== 'cliente')) {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol']; // Definir $user_rol para header_private.php

// Obtener las auditorías creadas por el auditor actual
$auditor_id = $_SESSION['user_id'];
$auditorias = [];

// Consulta para obtener las auditorías y el nombre del cliente
$sql = "SELECT a.id, a.nombre_proyecto, a.tipo_auditoria, a.fecha_solicitud, a.fecha_finalizacion, a.estado, a.normativa, a.nivel_conformidad, a.porcentaje_conformidad, a.next_step_page, u.nombre AS cliente_nombre 
        FROM auditorias a 
        JOIN usuarios u ON a.cliente_id = u.id 
        WHERE a.creador_id = ? 
        ORDER BY a.fecha_solicitud DESC";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $auditor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $auditorias = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Auditorías</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header_private.php'); // Usaremos un header diferente para la parte privada ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Mis Auditorías</h2>
        <a href="crear_auditoria.php" class="btn btn-success mb-3">Crear Auditoría</a>

        <?php if (empty($auditorias)): ?>
            <div class="alert alert-info" role="alert">
                Aún no has creado ninguna auditoría.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th scope="col">Nombre</th>
                            <th scope="col">Cliente</th>
                            <th scope="col">Tipo</th>
                            <th scope="col">Normativa</th>
                            <th scope="col">Nivel de Conformidad</th>
                            <th scope="col">Progreso</th>
                            <th scope="col">Estado</th>
                            <th scope="col">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($auditorias as $auditoria): ?>
                            <tr>
                                <td><a href="<?php echo htmlspecialchars($auditoria['next_step_page'] ?: '#'); ?>?id=<?php echo $auditoria['id']; ?>" title="Ir al siguiente paso de la auditoría"><?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></a></td>
                                <td><?php echo htmlspecialchars($auditoria['cliente_nombre']); ?></td>
                                <td><?php echo htmlspecialchars($auditoria['tipo_auditoria']); ?></td>
                                <td><?php echo htmlspecialchars($auditoria['normativa'] ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($auditoria['nivel_conformidad'] ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($auditoria['porcentaje_conformidad'] ?: 'N/A'); ?></td>
                                <td>
                                    <?php
                                    $estado_auditoria = $auditoria['estado'];
                                    $es_activa = in_array($estado_auditoria, ['Pendiente', 'En Proceso', 'Revisión']);
                                    echo $es_activa ? '<span class="badge bg-success">Activa</span>' : '<span class="badge bg-secondary">Inactiva</span>';
                                    ?>
                                </td>
                                <td>
                                    <a href="crear_auditoria.php?id=<?php echo $auditoria['id']; ?>" class="btn btn-sm btn-primary" title="Editar Auditoría <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?>" aria-label="Editar Auditoría <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?>"><i class="fas fa-edit"></i></a>
                                    <a href="cliente_ver_detalle_auditoria.php?id=<?php echo $auditoria['id']; ?>" class="btn btn-sm btn-info" title="Consultar Auditoría <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?>" aria-label="Consultar Auditoría <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?>"><i class="fas fa-eye"></i></a>
                                    <a href="<?php echo htmlspecialchars($auditoria['next_step_page'] ?: '#'); ?>?id=<?php echo $auditoria['id']; ?>" class="btn btn-sm btn-warning" title="Corregir Auditoría <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?>" aria-label="Corregir Auditoría <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?>"><i class="fas fa-tools"></i></a>
                                    <a href="admin_eliminar_auditoria.php?id=<?php echo $auditoria['id']; ?>" class="btn btn-sm btn-danger" title="Ocultar Auditoría <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?>" aria-label="Ocultar Auditoría <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?>"><i class="fas fa-eye-slash"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>