<?php
session_start();
require_once '../config/database.php';

// Proteger la página: verificar que el usuario ha iniciado sesión y es un admin
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol_id"] != 3) {
    header("location: ../public/login.php");
    exit;
}

// Obtener el ID de la auditoría a eliminar de la URL
if (!isset($_GET['id']) || empty(trim($_GET['id']))) {
    header("location: admin_gestionar_auditorias.php?error=no_audit_id");
    exit;
}
$auditoria_id_to_delete = trim($_GET['id']);

// Eliminar la auditoría de la base de datos
// Las restricciones ON DELETE CASCADE en la base de datos se encargarán de las relaciones en auditoria_usuarios
$sql_delete = "DELETE FROM auditorias WHERE id = ?";
if ($stmt_delete = $conn->prepare($sql_delete)) {
    $stmt_delete->bind_param("i", $auditoria_id_to_delete);
    if ($stmt_delete->execute()) {
        header("location: admin_gestionar_auditorias.php?status=audit_deleted");
    } else {
        header("location: admin_gestionar_auditorias.php?error=delete_failed");
    }
    $stmt_delete->close();
} else {
    header("location: admin_gestionar_auditorias.php?error=prepare_failed");
}

$conn->close();
exit;
?>