<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");
// header("Strict-Transport-Security: max-age=31536000; includeSubDomains"); // Solo si se sirve exclusivamente a través de HTTPS

require_once '../config/database.php';
require_once '../includes/csrf.php';

$registration_error = '';
$registration_success = '';
$csrf_token = generateCsrfToken();

// Determinar el rol basado en el parámetro GET
$rol_id = 2; // Por defecto, rol de Auditor
$page_title = "Registro de Auditor";
$heading_text = "Registro de Nuevo Auditor";

if (isset($_GET['role']) && $_GET['role'] == 'client') {
    $rol_id = 1; // Rol de Cliente
    $page_title = "Registro de Cliente";
    $heading_text = "Registro de Nuevo Cliente";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validar token CSRF
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $registration_error = "Error de seguridad: Token CSRF inválido.";
    } else {
        $nombre = htmlspecialchars(trim($_POST["nombre"]));
        $email = filter_var(trim($_POST["email"]), FILTER_SANITIZE_EMAIL);
        $password = trim($_POST["password"]);

        // Validación de longitud y formato
        if (empty($nombre) || empty($email) || empty($password)) {
            $registration_error = "Todos los campos son obligatorios.";
        } elseif (strlen($nombre) > 100) {
            $registration_error = "El nombre no puede exceder los 100 caracteres.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $registration_error = "Formato de email no válido.";
        } elseif (strlen($email) > 100) {
            $registration_error = "El email no puede exceder los 100 caracteres.";
        } elseif (strlen($password) < 8) {
            $registration_error = "La contraseña debe tener al menos 8 caracteres.";
        } elseif (strlen($password) > 255) {
            $registration_error = "La contraseña no puede exceder los 255 caracteres.";
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $registration_error = "La contraseña debe contener al menos una letra mayúscula.";
        } elseif (!preg_match('/[a-z]/', $password)) {
            $registration_error = "La contraseña debe contener al menos una letra minúscula.";
        } elseif (!preg_match('/[0-9]/', $password)) {
            $registration_error = "La contraseña debe contener al menos un número.";
        } elseif (!preg_match('/[^\w]/', $password)) {
            $registration_error = "La contraseña debe contener al menos un carácter especial.";
        } elseif (empty($_POST["confirm_password"])) {
            $registration_error = "Por favor, confirma tu contraseña.";
        } elseif ($password !== trim($_POST["confirm_password"])) {
            $registration_error = "Las contraseñas no coinciden.";
        } else {
            // Verificar si el email ya existe
            $sql_check = "SELECT id FROM usuarios WHERE email = ?";
            if ($stmt_check = $conn->prepare($sql_check)) {
                $stmt_check->bind_param("s", $email);
                $stmt_check->execute();
                $stmt_check->store_result();

                if ($stmt_check->num_rows > 0) {
                    $registration_error = "El email ya está registrado.";
                } else {
                    // Hashear la contraseña
                    $password_hash = password_hash($password, PASSWORD_BCRYPT);
                    
                    // Insertar el nuevo usuario
                    $sql_insert = "INSERT INTO usuarios (nombre, email, password, rol_id) VALUES (?, ?, ?, ?)";
                    if ($stmt_insert = $conn->prepare($sql_insert)) {
                        $stmt_insert->bind_param("sssi", $nombre, $email, $password_hash, $rol_id);

                        if ($stmt_insert->execute()) {
                            header("Location: login.php?status=registered");
                            exit();
                        } else {
                            $registration_error = "Error al registrar el usuario. Por favor, inténtelo de nuevo.";
                        }
                        $stmt_insert->close();
                    }
                }
                $stmt_check->close();
            } else {
                $registration_error = "Error preparando la consulta de verificación de email.";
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
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4"><?php echo $heading_text; ?></h2>

        <?php if(!empty($registration_error)): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo $registration_error; ?>
            </div>
        <?php endif; ?>

        <div class="alert alert-info" role="alert">
            <h4 class="alert-heading">Instrucciones para el Registro:</h4>
            <p>Por favor, complete los siguientes campos para crear su cuenta:</p>
            <ul>
                <li><strong>Nombre Completo:</strong> Ingrese su nombre completo. Debe tener un máximo de 100 caracteres.</li>
                <li><strong>Email:</strong> Proporcione una dirección de correo electrónico válida. Será su nombre de usuario para iniciar sesión y no debe exceder los 100 caracteres.</li>
                <li><strong>Contraseña:</strong> Cree una contraseña segura. Debe tener al menos 8 caracteres y un máximo de 255 caracteres, incluyendo al menos una mayúscula, una minúscula, un número y un carácter especial.</li>
                <li><strong>Confirmar Contraseña:</strong> Vuelva a escribir su contraseña para confirmar que coinciden.</li>
            </ul>
            <p>Asegúrese de que todos los campos obligatorios estén rellenados correctamente.</p>
        </div>

        <form action="register.php<?php echo (isset($_GET['role']) && $_GET['role'] == 'client') ? '?role=client' : ''; ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div class="mb-3">
                <label for="nombre" class="form-label">Nombre Completo:</label>
                <input type="text" class="form-control" id="nombre" name="nombre" required>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Email:</label>
                <input type="email" class="form-control" id="email" name="email" required>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Contraseña:</label>
                <div class="d-flex align-items-baseline position-relative">
                    <input type="password" class="form-control flex-grow-1" id="password" name="password" required>
                    <span class="pe-3" style="cursor: pointer; margin-left: -30px;" tabindex="0" role="button" aria-label="Mostrar Contraseña" onclick="togglePasswordVisibility('password', this)" onkeydown="handlePasswordToggleKeydown(event, 'password', this)">
                        <i class="fa-solid fa-eye"></i>
                    </span>
                    <button type="button" class="btn btn-outline-secondary btn-sm ms-2" id="generatePasswordBtn">Generar</button>
                </div>
                <div id="password-strength-meter" class="mt-2"></div>
            </div>

            <div class="mb-3">
                <label for="confirm_password" class="form-label">Confirmar Contraseña:</label>
                <div class="d-flex align-items-baseline position-relative">
                    <input type="password" class="form-control flex-grow-1" id="confirm_password" name="confirm_password" required>
                    <span class="pe-3" style="cursor: pointer; margin-left: -30px;" tabindex="0" role="button" aria-label="Mostrar Contraseña" onclick="togglePasswordVisibility('confirm_password', this)" onkeydown="handlePasswordToggleKeydown(event, 'confirm_password', this)">
                        <i class="fa-solid fa-eye"></i>
                    </span>
                </div>
                <span id="password_match_message" class="form-text"></span>
            </div>

            <button type="submit" class="btn btn-primary" id="registerButton">Registrarse</button>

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

    document.addEventListener('DOMContentLoaded', function() {
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const passwordMatchMessage = document.getElementById('password_match_message');
        const passwordStrengthMeter = document.getElementById('password-strength-meter');
        const registerButton = document.getElementById('registerButton');
        const generatePasswordBtn = document.getElementById('generatePasswordBtn');

        function generatePassword(length) {
            const charset = {
                lower: "abcdefghijklmnopqrstuvwxyz",
                upper: "ABCDEFGHIJKLMNOPQRSTUVWXYZ",
                numbers: "0123456789",
                symbols: "!@#$%^&*()_+-=[]{}|;:'\",.<>/?`~"
            };

            let password = [];
            password.push(charset.lower[Math.floor(Math.random() * charset.lower.length)]);
            password.push(charset.upper[Math.floor(Math.random() * charset.upper.length)]);
            password.push(charset.numbers[Math.floor(Math.random() * charset.numbers.length)]);
            password.push(charset.symbols[Math.floor(Math.random() * charset.symbols.length)]);

            let allChars = charset.lower + charset.upper + charset.numbers + charset.symbols;

            for (let i = password.length; i < length; i++) {
                password.push(allChars[Math.floor(Math.random() * allChars.length)]);
            }

            return password.sort(() => Math.random() - 0.5).join('');
        }

        generatePasswordBtn.addEventListener('click', function() {
            const newPassword = generatePassword(11); // 11 caracteres
            passwordInput.value = newPassword;
            confirmPasswordInput.value = newPassword; // Rellenar también el campo de confirmación
            checkPasswords();
            calculatePasswordStrength(newPassword);
        });

        function checkPasswords() {
            if (passwordInput.value === confirmPasswordInput.value) {
                passwordMatchMessage.textContent = 'Las contraseñas coinciden.';
                passwordMatchMessage.style.color = 'green';
            } else {
                passwordMatchMessage.textContent = 'Las contraseñas no coinciden.';
                passwordMatchMessage.style.color = 'red';
            }
        }

        function calculatePasswordStrength(password) {
            let strength = 0;
            const messages = [];
            const colors = [];

            // Longitud
            if (password.length >= 8) {
                strength += 1;
            }
            if (password.length >= 12) {
                strength += 1;
            }

            // Mayúsculas
            if (/[A-Z]/.test(password)) {
                strength += 1;
            }

            // Minúsculas
            if (/[a-z]/.test(password)) {
                strength += 1;
            }

            // Números
            if (/[0-9]/.test(password)) {
                strength += 1;
            }

            // Símbolos
            if (/[^A-Za-z0-9]/.test(password)) {
                strength += 1;
            }

            if (strength <= 2) {
                messages.push('Muy Débil');
                colors.push('red');
                registerButton.disabled = true;
            } else if (strength === 3) {
                messages.push('Débil');
                colors.push('orange');
                registerButton.disabled = false;
            } else if (strength === 4) {
                messages.push('Moderado');
                colors.push('yellowgreen');
                registerButton.disabled = false;
            } else if (strength === 5) {
                messages.push('Alto');
                colors.push('green');
                registerButton.disabled = false;
            } else if (strength >= 6) {
                messages.push('Muy Alto');
                colors.push('darkgreen');
                registerButton.disabled = false;
            }

            passwordStrengthMeter.textContent = 'Seguridad: ' + messages.join(', ');
            passwordStrengthMeter.style.color = colors[0];
        }

        passwordInput.addEventListener('keyup', function() {
            checkPasswords();
            calculatePasswordStrength(passwordInput.value);
        });
        confirmPasswordInput.addEventListener('keyup', checkPasswords);

        // Inicializar el estado del botón al cargar la página
        calculatePasswordStrength(passwordInput.value);
    });
</script>
        </form>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
