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

require_once '../includes/csrf.php';

$email_sent_status = 'error';
$message = 'Error al enviar el correo.';

if (isset($_GET['email']) && isset($_GET['password']) && isset($_GET['csrf_token'])) {
    // Validar token CSRF
    if (!validateCsrfToken($_GET['csrf_token'])) {
        $message = "Error de seguridad: Token CSRF inválido.";
    } else {
        $client_email = urldecode($_GET['email']);
        $client_password = urldecode($_GET['password']);
        $auditor_name = htmlspecialchars($_SESSION['nombre']);

        $subject = "Credenciales de Acceso a AudinOSV";
        $body = "Hola,\n\n";
        $body .= "El auditor " . $auditor_name . " ha creado una cuenta para ti en AudinOSV.\n\n";
        $body .= "Aquí están tus credenciales de acceso:\n";
        $body .= "Usuario (Email): " . $client_email . "\n";
        $body .= "Contraseña: " . $client_password . "\n\n";
        $body .= "Puedes acceder a tu panel de cliente aquí: http://localhost/audinosv/public/login.php\n\n"; // Ajusta esta URL si es necesario
        $body .= "Por favor, cambia tu contraseña después de iniciar sesión por primera vez.\n\n";
        $body .= "Saludos,\nEl equipo de AudinOSV";

        $headers = "From: no-reply@audinosv.com\r\n"; // Cambia esto por un email real
        $headers .= "Reply-To: no-reply@audinosv.com\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();

        // Envío del correo
        if (mail($client_email, $subject, $body, $headers)) {
            $email_sent_status = 'success';
            $message = "Correo enviado con éxito a " . htmlspecialchars($client_email) . ".";
        } else {
            $message = "Fallo al enviar el correo a " . htmlspecialchars($client_email) . ". Por favor, verifica la configuración de tu servidor de correo.";
        }
    }
} else {
    $message = "Parámetros de correo incompletos.";
}

// Redirigir de vuelta a la página de crear cliente con un mensaje de estado
header("Location: crear_cliente.php?email_status=" . $email_sent_status . "&msg=" . urlencode($message));
exit;
?>