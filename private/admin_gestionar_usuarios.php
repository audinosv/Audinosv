<?php
session_start();
require_once '../config/database.php';

// Proteger la página: verificar que el usuario ha iniciado sesión y es un admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'admin') {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol']; // Definir $user_rol para header_private.php

// Obtener todos los usuarios y sus roles
$usuarios = [];
$sql = "SELECT u.id, u.nombre, u.email, r.nombre as rol_nombre 
        FROM usuarios u 
        JOIN roles r ON u.rol_id = r.id 
        ORDER BY u.id ASC";

if ($result = $conn->query($sql)) {
    $usuarios = $result->fetch_all(MYSQLI_ASSOC);
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Usuarios</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Gestionar Usuarios del Sistema</h2>
        <a href="dashboard.php" class="btn btn-secondary mb-3">Volver al Dashboard</a>

        <?php if (isset($_GET['status']) && $_GET['status'] == 'user_deleted'): ?>
            <div class="alert alert-success" role="alert">
                Usuario eliminado correctamente.
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['error']) && $_GET['error'] == 'self_delete'): ?>
            <div class="alert alert-danger" role="alert">
                No puedes eliminar tu propia cuenta de administrador.
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['error']) && $_GET['error'] == 'delete_failed'): ?>
            <div class="alert alert-danger" role="alert">
                Error al eliminar el usuario.
            </div>
        <?php endif; ?>

        <?php if (empty($usuarios)): ?>
            <div class="alert alert-info" role="alert">
                No hay usuarios registrados en el sistema.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Nombre</th>
                            <th scope="col">Email</th>
                            <th scope="col">Rol Principal</th>
                            <th scope="col">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $usuario): ?>
                            <tr>
                                <td><?php echo $usuario['id']; ?></td>
                                <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst($usuario['rol_nombre'])); ?></td>
                                <td>
                                    <a href="admin_editar_usuario.php?id=<?php echo $usuario['id']; ?>" class="btn btn-sm btn-warning">Editar</a>
                                    <a href="#" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#confirmModal" data-bs-message="¿Estás seguro de que quieres eliminar a este usuario?" data-bs-confirm-url="admin_eliminar_usuario.php?id=<?php echo $usuario['id']; ?>">Eliminar</a>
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