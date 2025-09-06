<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();

// Si no hay sesión iniciada o no es un auditor, redirigir al login
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !in_array($_SESSION['rol'], ['auditor', 'admin'])) {
    header("location: ../public/login.php");
    exit;
}

require_once '../config/database.php';

$contacto_id = $_GET['id'] ?? null;
$cliente_id = $_GET['cliente_id'] ?? null;

if (!$contacto_id || !$cliente_id) {
    header("location: mis_clientes.php");
    exit;
}

$success_message = '';
$error_message = '';

// Eliminar el contacto de la base de datos
$sql_delete = "DELETE FROM clientes_contactos WHERE id = ?";
if ($stmt_delete = $conn->prepare($sql_delete)) {
    $stmt_delete->bind_param("i", $contacto_id);
    if ($stmt_delete->execute()) {
        $success_message = "Contacto eliminado correctamente.";
    } else {
        $error_message = "Error al eliminar el contacto: " . $stmt_delete->error;
    }
    $stmt_delete->close();
}

$conn->close();

// Redirigir de vuelta a la página de detalles del cliente con un mensaje
$redirect_url = "ver_cliente.php?id=" . $cliente_id;
if ($success_message) {
    $redirect_url .= "&success_message=" . urlencode($success_message);
} elseif ($error_message) {
    $redirect_url .= "&error_message=" . urlencode($error_message);
}
header("location: " . $redirect_url);
exit;
?>