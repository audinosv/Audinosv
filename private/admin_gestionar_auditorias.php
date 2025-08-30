<?php
session_start();
require_once '../config/database.php';
require_once '../includes/csrf.php';

// Proteger la página: verificar que el usuario ha iniciado sesión y es un admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'admin') {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol']; // Definir $user_rol para header_private.php

// Obtener todas las auditorías, incluyendo el nombre del creador y del cliente
$auditorias = [];
$sql = "SELECT a.id, a.nombre_proyecto, a.tipo_auditoria, a.fecha_solicitud, 
               uc.nombre AS creador_nombre, 
               ul.nombre AS cliente_nombre 
        FROM auditorias a 
        JOIN usuarios uc ON a.creador_id = uc.id 
        JOIN usuarios ul ON a.cliente_id = ul.id 
        ORDER BY a.fecha_solicitud DESC";

if ($result = $conn->query($sql)) {
    $auditorias = $result->fetch_all(MYSQLI_ASSOC);
}

$conn->close();

$csrf_token = generateCsrfToken();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Auditorías</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Gestionar Auditorías del Sistema</h2>
        <a href="dashboard.php" class="btn btn-secondary mb-3">Volver al Dashboard</a>

        <?php if (isset($_GET['status']) && $_GET['status'] == 'audit_deleted'): ?>
            <div class="alert alert-success" role="alert">
                Auditoría eliminada correctamente.
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['error']) && $_GET['error'] == 'delete_failed'): ?>
            <div class="alert alert-danger" role="alert">
                Error al eliminar la auditoría.
            </div>
        <?php endif; ?>

        <?php if (empty($auditorias)): ?>
            <div class="alert alert-info" role="alert">
                No hay auditorías registradas en el sistema.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Proyecto</th>
                            <th scope="col">Tipo</th>
                            <th scope="col">Fecha Solicitud</th>
                            <th scope="col">Creador</th>
                            <th scope="col">Cliente</th>
                            <th scope="col">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($auditorias as $auditoria): ?>
                            <tr>
                                <td><?php echo $auditoria['id']; ?></td>
                                <td><?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></td>
                                <td><?php echo htmlspecialchars($auditoria['tipo_auditoria']); ?></td>
                                <td><?php echo date("d/m/Y", strtotime($auditoria['fecha_solicitud'])); ?></td>
                                <td><?php echo htmlspecialchars($auditoria['creador_nombre']); ?></td>
                                <td><?php echo htmlspecialchars($auditoria['cliente_nombre']); ?></td>
                                <td>
                                    <a href="admin_editar_auditoria.php?id=<?php echo $auditoria['id']; ?>" class="btn btn-sm btn-warning">Editar</a>
                                    <a href="#" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#confirmModal" data-bs-message="¿Estás seguro de que quieres eliminar esta auditoría? Esto también eliminará los usuarios asignados a ella." data-bs-confirm-url="admin_eliminar_auditoria.php?id=<?php echo $auditoria['id']; ?>&csrf_token=<?php echo $csrf_token; ?>">Eliminar</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

    <?php include('../includes/footer.php'); ?>
    <?php include('../includes/modal_confirm.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>