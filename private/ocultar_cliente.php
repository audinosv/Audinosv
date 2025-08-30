<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();

// Si no hay sesión iniciada o no es un auditor, redirigir al login
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol_id"] != 2) {
    header("location: ../public/login.php");
    exit;
}

require_once '../config/database.php';

$cliente_id = $_GET['id'] ?? null;

if (!$cliente_id) {
    header("location: mis_clientes.php");
    exit;
}

$success_message = '';
$error_message = '';

// Actualizar el estado del cliente a 'inactivo'
$sql_update = "UPDATE usuarios SET estado_cliente = 'inactivo' WHERE id = ? AND rol_id = 1";
if ($stmt_update = $conn->prepare($sql_update)) {
    $stmt_update->bind_param("i", $cliente_id);
    if ($stmt_update->execute()) {
        $success_message = "Cliente ocultado correctamente.";
    } else {
        $error_message = "Error al ocultar el cliente: " . $stmt_update->error;
    }
    $stmt_update->close();
}

$conn->close();

// Redirigir de vuelta a la página de mis clientes con un mensaje
$redirect_url = "mis_clientes.php";
if ($success_message) {
    $redirect_url .= "?success_message=" . urlencode($success_message);
} elseif ($error_message) {
    $redirect_url .= "?error_message=" . urlencode($error_message);
}
header("location: " . $redirect_url);
exit;
?>