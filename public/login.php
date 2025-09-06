<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");
// header("Strict-Transport-Security: max-age=31536000; includeSubDomains"); // Solo si se sirve exclusivamente a través de HTTPS

// Establecer la duración de la cookie de sesión si "Mantener sesión iniciada" está marcado
if (isset($_POST['stayLoggedIn']) && $_POST['stayLoggedIn'] == 'on') {
    $lifetime = 60 * 60 * 24 * 30; // 30 días
    session_set_cookie_params($lifetime);
}

session_start();
require_once '../config/database.php';
require_once '../includes/csrf.php';

$login_error = '';
$csrf_token = generateCsrfToken();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validar token CSRF
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $login_error = "Error de seguridad: Token CSRF inválido.";
    } else {
        $email = filter_var(trim($_POST["email"]), FILTER_SANITIZE_EMAIL);
        $password = trim($_POST["password"]);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $login_error = "Email o contraseña incorrectos.";
        } else {
            $sql = "SELECT id, nombre, password, rol_id FROM usuarios WHERE email = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $stmt->store_result();

                if ($stmt->num_rows == 1) {
                    $stmt->bind_result($id, $nombre, $hashed_password, $rol_id);
                    if ($stmt->fetch()) {
                        if (password_verify($password, $hashed_password)) {
                            // Iniciar sesión
                            $_SESSION["loggedin"] = true;
                            $_SESSION["user_id"] = $id; // Cambiado de "id" a "user_id"
                            $_SESSION["nombre"] = $nombre;
                            // Obtener el nombre del rol
                            $stmt_rol = $conn->prepare("SELECT nombre FROM roles WHERE id = ?");
                            $stmt_rol->bind_param("i", $rol_id);
                            $stmt_rol->execute();
                            $stmt_rol->bind_result($rol_nombre);
                            $stmt_rol->fetch();
                            $stmt_rol->close();
                            $_SESSION["rol"] = $rol_nombre; // Cambiado de "rol_id" a "rol" con el nombre del rol

                            // Comprobar si el usuario es programador en alguna auditoría
                            $sql_check_prog = "SELECT COUNT(*) FROM auditoria_usuarios WHERE usuario_id = ? AND rol_secundario = 'programador'";
                            if ($stmt_check_prog = $conn->prepare($sql_check_prog)) {
                                $stmt_check_prog->bind_param('i', $id);
                                $stmt_check_prog->execute();
                                $stmt_check_prog->bind_result($prog_count);
                                $stmt_check_prog->fetch();
                                $_SESSION['es_programador'] = ($prog_count > 0);
                                $stmt_check_prog->close();
                            } else {
                                $_SESSION['es_programador'] = false;
                            }

                            // Regenerar ID de sesión para prevenir fijación de sesión
                            session_regenerate_id(true);

                            // Si "Recordarme" está marcado, establecer cookies
                            if (isset($_POST['rememberMe']) && $_POST['rememberMe'] == 'on') {
                                setcookie('remember_email', $email, time() + (86400 * 30), "/"); // 30 días
                                setcookie('remember_password_hash', $hashed_password, time() + (86400 * 30), "/"); // 30 días
                            } else {
                                // Si no está marcado, eliminar cookies si existen
                                setcookie('remember_email', '', time() - 3600, "/");
                                setcookie('remember_password_hash', '', time() - 3600, "/");
                            }

                            // Redirigir al dashboard
                            header("Location: ../private/dashboard.php");
                            exit;
                        } else {
                            $login_error = "Email o contraseña incorrectos.";
                        }
                    }
                } else {
                    $login_error = "Email o contraseña incorrectos.";
                }
                $stmt->close();
            }
        }
    }
    $conn->close();
} else if (isset($_COOKIE['remember_email']) && isset($_COOKIE['remember_password_hash'])) {
    // Autocompletar campos si las cookies de "Recordarme" existen
    $email = $_COOKIE['remember_email'];
    $password_hash_from_cookie = $_COOKIE['remember_password_hash'];
} else {
    $email = '';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Iniciar Sesión</h2>

        <?php if(!empty($login_error)): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo $login_error; ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['status']) && $_GET['status'] == 'registered'): ?>
            <div class="alert alert-success" role="alert">
                ¡Registro completado con éxito! Ya puedes iniciar sesión.
            </div>
        <?php endif; ?>

        <form action="login.php" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div class="mb-3">
                <label for="email" class="form-label">Email:</label>
                <input type="email" class="form-control" id="email" name="email" required value="<?php echo htmlspecialchars($email); ?>">
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Contraseña:</label>
                <div class="d-flex align-items-baseline position-relative">
                    <input type="password" class="form-control flex-grow-1" id="password" name="password" required>
                    <span class="pe-3" style="cursor: pointer; margin-left: -30px;" tabindex="0" role="button" aria-label="Mostrar Contraseña" onclick="togglePasswordVisibility('password', this)" onkeydown="handlePasswordToggleKeydown(event, 'password', this)">
                        <i class="fa-solid fa-eye"></i>
                    </span>
                </div>
            </div>

            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="rememberMe" name="rememberMe">
                <label class="form-check-label" for="rememberMe">Recordarme</label>
            </div>
            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="stayLoggedIn" name="stayLoggedIn">
                <label class="form-check-label" for="stayLoggedIn">Mantener sesión iniciada</label>
            </div>

            <button type="submit" class="btn btn-primary">Entrar</button>
        </form>
        <div class="mt-3 text-center">
            <a href="forgot_password.php">¿Olvidaste tu contraseña?</a>
        </div>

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

    function handlePasswordToggleKeydown(event, fieldId, iconElement) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault(); // Prevenir el scroll de la página si se presiona espacio
            togglePasswordVisibility(fieldId, iconElement);
        }
    }
</script>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
