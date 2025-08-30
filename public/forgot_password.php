<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");
// header("Strict-Transport-Security: max-age=31536000; includeSubDomains"); // Solo si se sirve exclusivamente a través de HTTPS

require_once '../config/database.php';
require_once '../includes/csrf.php';

$message = '';
$message_type = '';
$csrf_token = generateCsrfToken();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validar token CSRF
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $message = "Error de seguridad: Token CSRF inválido.";
        $message_type = "danger";
    } else {
        $email = filter_var(trim($_POST["email"]), FILTER_SANITIZE_EMAIL);

        // Validaciones de longitud y formato
        if (empty($email)) {
            $message = "El email no puede estar vacío.";
            $message_type = "danger";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Por favor, introduce un email válido.";
            $message_type = "danger";
        } elseif (strlen($email) > 100) {
            $message = "El email no puede exceder los 100 caracteres.";
            $message_type = "danger";
        } else {
            // Verificar si el email existe en la base de datos
            $sql_check_email = "SELECT id FROM usuarios WHERE email = ?";
            if ($stmt_check = $conn->prepare($sql_check_email)) {
                $stmt_check->bind_param("s", $email);
                $stmt_check->execute();
                $stmt_check->store_result();

                if ($stmt_check->num_rows > 0) {
                    // Email existe, generar token
                    $token = bin2hex(random_bytes(32)); // Generar un token aleatorio
                    $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour')); // Token válido por 1 hora

                    // Eliminar tokens antiguos para este email
                    $sql_delete_old = "DELETE FROM password_resets WHERE email = ?";
                    if ($stmt_delete = $conn->prepare($sql_delete_old)) {
                        $stmt_delete->bind_param("s", $email);
                        $stmt_delete->execute();
                        $stmt_delete->close();
                    }

                    // Insertar nuevo token en la base de datos
                    $sql_insert_token = "INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)";
                    if ($stmt_insert = $conn->prepare($sql_insert_token)) {
                        $stmt_insert->bind_param("sss", $email, $token, $expires_at);
                        if ($stmt_insert->execute()) {
                            $reset_link = "http://localhost/audinosv/public/reset_password.php?token=" . $token;
                            $message = "Se ha generado un enlace de restablecimiento de contraseña. Por favor, haz clic en el siguiente enlace para restablecer tu contraseña (válido por 1 hora): <a href=\"" . $reset_link . "\">" . $reset_link . "</a>";
                            $message_type = "success";
                        } else {
                            $message = "Error al generar el token de restablecimiento.";
                            $message_type = "danger";
                        }
                        $stmt_insert->close();
                    } else {
                        $message = "Error preparando la consulta de inserción de token.";
                        $message_type = "danger";
                    }
                } else {
                    $message = "Si el email existe en nuestro sistema, recibirás un enlace para restablecer tu contraseña.";
                    $message_type = "info";
                }
                $stmt_check->close();
            } else {
                $message = "Error preparando la consulta de verificación de email.";
                $message_type = "danger";
            }
        }
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
    <?php include('../includes/header.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Recuperar Contraseña</h2>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form action="forgot_password.php" method="post" class="p-4 border rounded shadow-sm">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div class="mb-3">
                <label for="email" class="form-label">Introduce tu Email:</label>
                <input type="email" class="form-control" id="email" name="email" required>
            </div>
            <button type="submit" class="btn btn-primary">Enviar Enlace de Restablecimiento</button>
        </form>
        <div class="mt-3 text-center">
            <a href="login.php">Volver al Inicio de Sesión</a>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>