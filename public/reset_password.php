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
$show_form = false;
$email_from_token = '';
$csrf_token = generateCsrfToken();

if (isset($_GET['token']) && !empty(trim($_GET['token']))) {
    $token = trim($_GET['token']);

    // Verificar el token en la base de datos
    $sql_check_token = "SELECT email, expires_at FROM password_resets WHERE token = ?";
    if ($stmt_check = $conn->prepare($sql_check_token)) {
        $stmt_check->bind_param("s", $token);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows == 1) {
            $stmt_check->bind_result($email_from_token, $expires_at);
            $stmt_check->fetch();

            // Verificar si el token ha caducado
            if (new DateTime() < new DateTime($expires_at)) {
                $show_form = true; // Token válido, mostrar formulario
            } else {
                $message = "El token de restablecimiento ha caducado.";
                $message_type = "danger";
            }
        } else {
            $message = "Token de restablecimiento no válido.";
            $message_type = "danger";
        }
        $stmt_check->close();
    } else {
        $message = "Error preparando la consulta de verificación de token.";
        $message_type = "danger";
    }
}

// Procesar el formulario de nueva contraseña
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['token']) && isset($_POST['email'])) {
    // Validar token CSRF
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $message = "Error de seguridad: Token CSRF inválido.";
        $message_type = "danger";
    } else {
        $token = trim($_POST['token']);
        $email_from_form = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
        $new_password = trim($_POST['password']);
        $confirm_password = trim($_POST['confirm_password']);

        // Re-verificar el token y el email para mayor seguridad
        $sql_recheck_token = "SELECT email, expires_at FROM password_resets WHERE token = ? AND email = ?";
        if ($stmt_recheck = $conn->prepare($sql_recheck_token)) {
            $stmt_recheck->bind_param("ss", $token, $email_from_form);
            $stmt_recheck->execute();
            $stmt_recheck->store_result();

            if ($stmt_recheck->num_rows == 1) {
                $stmt_recheck->bind_result($recheck_email, $recheck_expires_at);
                $stmt_recheck->fetch();

                if (new DateTime() < new DateTime($recheck_expires_at)) {
                    if (empty($new_password) || empty($confirm_password)) {
                    $message = "Por favor, rellena ambos campos de contraseña.";
                    $message_type = "danger";
                } elseif (strlen($new_password) < 8) {
                    $message = "La nueva contraseña debe tener al menos 8 caracteres.";
                    $message_type = "danger";
                } elseif (strlen($new_password) > 255) {
                    $message = "La nueva contraseña no puede exceder los 255 caracteres.";
                    $message_type = "danger";
                } elseif ($new_password !== $confirm_password) {
                    $message = "Las contraseñas no coinciden.";
                    $message_type = "danger";
                } else {
                    // Hashear la nueva contraseña
                    $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);

                    // Actualizar la contraseña del usuario
                    $sql_update_password = "UPDATE usuarios SET password = ? WHERE email = ?";
                    if ($stmt_update = $conn->prepare($sql_update_password)) {
                        $stmt_update->bind_param("ss", $hashed_password, $email_from_form);
                        if ($stmt_update->execute()) {
                            // Eliminar el token de restablecimiento usado
                            $sql_delete_token = "DELETE FROM password_resets WHERE token = ?";
                            if ($stmt_delete = $conn->prepare($sql_delete_token)) {
                                $stmt_delete->bind_param("s", $token);
                                $stmt_delete->execute();
                                $stmt_delete->close();
                            }
                            $message = "Tu contraseña ha sido restablecida correctamente. Ya puedes iniciar sesión.";
                            $message_type = "success";
                            $show_form = false; // Ocultar el formulario después del éxito
                        } else {
                            $message = "Error al actualizar la contraseña.";
                            $message_type = "danger";
                        }
                        $stmt_update->close();
                    } else {
                        $message = "Error preparando la consulta de actualización de contraseña.";
                        $message_type = "danger";
                    }
                }
            } else {
                $message = "El token de restablecimiento ha caducado o no es válido.";
                $message_type = "danger";
            }
        } else {
            $message = "Token o email no válidos.";
            $message_type = "danger";
        }
        $stmt_recheck->close();
    } else {
        $message = "Error preparando la consulta de re-verificación de token.";
        $message_type = "danger";
    }
}
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Contraseña</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Restablecer Contraseña</h2>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($show_form): ?>
            <form action="reset_password.php" method="post" class="p-4 border rounded shadow-sm">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                <input type="hidden" name="email" value="<?php echo htmlspecialchars($email_from_token); ?>">

                <div class="mb-3">
                    <label for="password" class="form-label">Nueva Contraseña:</label>
                    <div class="d-flex align-items-baseline position-relative">
                        <input type="password" class="form-control flex-grow-1" id="password" name="password" required>
                        <span class="pe-3" style="cursor: pointer; margin-left: -30px;" tabindex="0" role="button" aria-label="Mostrar Contraseña" onclick="togglePasswordVisibility('password', this)">
                            <i class="fa-solid fa-eye"></i>
                        </span>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirmar Nueva Contraseña:</label>
                    <div class="d-flex align-items-baseline position-relative">
                        <input type="password" class="form-control flex-grow-1" id="confirm_password" name="confirm_password" required>
                        <span class="pe-3" style="cursor: pointer; margin-left: -30px;" tabindex="0" role="button" aria-label="Mostrar Contraseña" onclick="togglePasswordVisibility('confirm_password', this)">
                            <i class="fa-solid fa-eye"></i>
                        </span>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Restablecer Contraseña</button>
            </form>
        <?php endif; ?>

        <div class="mt-3 text-center">
            <a href="login.php">Volver al Inicio de Sesión</a>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script>
        function togglePasswordVisibility(fieldId, iconElement) {
            const field = document.getElementById(fieldId);
            const icon = iconElement.querySelector('i');
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
                iconElement.setAttribute('aria-label', 'Ocultar Contraseña');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
                iconElement.setAttribute('aria-label', 'Mostrar Contraseña');
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>