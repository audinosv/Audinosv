<?php
session_start();
require_once '../config/database.php';

// Proteger la página: verificar que el usuario ha iniciado sesión y es un admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol_id"] != 3) {
    header("location: ../public/login.php");
    exit;
}

// Obtener el ID del usuario a eliminar de la URL
if (!isset($_GET['id']) || empty(trim($_GET['id']))) {
    header("location: admin_gestionar_usuarios.php?error=no_user_id");
    exit;
}
$user_id_to_delete = trim($_GET['id']);

// Evitar que un administrador se elimine a sí mismo (opcional pero recomendado)
if ($user_id_to_delete == $_SESSION['user_id']) {
    header("location: admin_gestionar_usuarios.php?error=self_delete");
    exit;
}

// Eliminar el usuario de la base de datos
// Las restricciones ON DELETE CASCADE en la base de datos se encargarán de las relaciones
$sql_delete = "DELETE FROM usuarios WHERE id = ?";
if ($stmt_delete = $conn->prepare($sql_delete)) {
    $stmt_delete->bind_param("i", $user_id_to_delete);
    if ($stmt_delete->execute()) {
        header("location: admin_gestionar_usuarios.php?status=user_deleted");
    } else {
        header("location: admin_gestionar_usuarios.php?error=delete_failed");
    }
    $stmt_delete->close();
} else {
    header("location: admin_gestionar_usuarios.php?error=prepare_failed");
}

$conn->close();
exit;
?>