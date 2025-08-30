<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();

// Si no hay sesión iniciada o no es un auditor, redirigir al login
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'auditor') {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol']; // Definir $user_rol para header_private.php

require_once '../config/database.php';
require_once '../includes/csrf.php';

$registration_error = '';
$registration_success = '';
$csrf_token = generateCsrfToken();
$email_already_registered = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validar token CSRF
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $registration_error = "Error de seguridad: Token CSRF inválido.";
    } else {
        $nombre = htmlspecialchars(trim($_POST["nombre"]));
        $email = filter_var(trim($_POST["email"]), FILTER_SANITIZE_EMAIL);
        $password = trim($_POST["password"]);
        $persona_contacto = htmlspecialchars(trim($_POST["persona_contacto"]));

        // Validación de longitud y formato
        if (empty($nombre) || empty($email) || empty($password) || empty($persona_contacto)) {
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
            $registration_error = "Por favor, confirma la contraseña.";
        } elseif ($password !== trim($_POST["confirm_password"])) {
            $registration_error = "Las contraseñas no coinciden.";
        } else {
            // Verificar si el email ya existe
            $sql_check = "SELECT id, password FROM usuarios WHERE email = ?";
            if ($stmt_check = $conn->prepare($sql_check)) {
                $stmt_check->bind_param("s", $email);
                $stmt_check->execute();
                $stmt_check->store_result();

                if ($stmt_check->num_rows > 0) {
                    $stmt_check->bind_result($existing_user_id, $existing_password_hash);
                    $stmt_check->fetch();
                    $registration_error = "El email ya está registrado. No se puede asignar una nueva contraseña a un cliente existente.";
                    $email_already_registered = true;
                } else {
                    $email_already_registered = false;
                    // Hashear la contraseña
                    $password_hash = password_hash($password, PASSWORD_BCRYPT);
                    
                    // Insertar el nuevo usuario (cliente)
                    $rol_id = 1; // Rol de Cliente
                    $estado_cliente = 'activo'; // Estado por defecto: activo
                    $auditor_id = $_SESSION['user_id']; // Obtener el ID del auditor logueado
                    $sql_insert = "INSERT INTO usuarios (nombre, email, password, rol_id, persona_contacto, estado_cliente, creador_id) VALUES (?, ?, ?, ?, ?, ?, ?)";
                    if ($stmt_insert = $conn->prepare($sql_insert)) {
                        $stmt_insert->bind_param("ssssisi", $nombre, $email, $password_hash, $rol_id, $persona_contacto, $estado_cliente, $auditor_id);

                        if ($stmt_insert->execute()) {
                            $registration_success = "Cliente registrado con éxito.";
                            $_SESSION['client_creation_success'] = "Cliente '" . htmlspecialchars($nombre) . "' registrado con éxito.";
                            header("Location: mis_clientes.php");
                            exit();
                        } else {
                            $registration_error = "Error al registrar el cliente. Por favor, inténtelo de nuevo.";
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
    <title>Crear Nuevo Cliente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Crear Nuevo Cliente</h2>

        <?php if(!empty($registration_error)): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo $registration_error; ?>
            </div>
        <?php endif; ?>

        <?php if(!empty($registration_success)): ?>
            <div class="alert alert-success" role="alert">
                <?php echo $registration_success; ?>
            </div>
        <?php endif; ?>

        <div class="alert alert-info" role="alert">
            <h4 class="alert-heading">Instrucciones para Crear un Cliente:</h4>
            <p>Por favor, complete los siguientes campos para registrar un nuevo cliente:</p>
            <ul>
                <li><strong>Nombre Completo:</strong> Ingrese el nombre completo del cliente o de la empresa. Máximo 100 caracteres.</li>
                <li><strong>Email:</strong> Proporcione una dirección de correo electrónico válida para el cliente. Será su nombre de usuario para iniciar sesión y no debe exceder los 100 caracteres.</li>
                <li><strong>Contraseña:</strong> Cree una contraseña segura para el cliente. Debe tener al menos 8 caracteres y un máximo de 255 caracteres, incluyendo al menos una mayúscula, una minúscula, un número y un carácter especial.</li>
                <li><strong>Confirmar Contraseña:</strong> Vuelva a escribir la contraseña para confirmar que coinciden.</li>
                <li><strong>Persona de Contacto:</strong> Ingrese el nombre de la persona de contacto principal del cliente. Máximo 100 caracteres.</li>
            </ul>
            <p>Asegúrese de que todos los campos obligatorios estén rellenados correctamente.</p>
        </div>

        <form action="crear_cliente.php" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div class="mb-3">
                <label for="nombre" class="form-label">Nombre Completo (Cliente/Empresa):</label>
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

            <div class="mb-3">
                <label for="persona_contacto" class="form-label">Persona de Contacto:</label>
                <input type="text" class="form-control" id="persona_contacto" name="persona_contacto" required>
            </div>

            <button type="submit" class="btn btn-primary" id="registerButton">Registrar Cliente</button>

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

        const emailAlreadyRegistered = <?php echo json_encode($email_already_registered); ?>;

        if (emailAlreadyRegistered) {
            passwordInput.disabled = true;
            confirmPasswordInput.disabled = true;
            generatePasswordBtn.disabled = true;
            registerButton.disabled = true;
            passwordMatchMessage.textContent = 'El email ya está registrado. No se puede asignar una nueva contraseña.';
            passwordMatchMessage.style.color = 'orange';
            passwordStrengthMeter.style.display = 'none';
        }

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

<!-- Modal para enviar credenciales -->
<div class="modal fade" id="sendCredentialsModal" tabindex="-1" aria-labelledby="sendCredentialsModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="sendCredentialsModalLabel">Cliente Registrado con Éxito</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p>El cliente ha sido registrado correctamente. ¿Desea enviar las credenciales por correo electrónico?</p>
        <p><strong>Email:</strong> <span id="modalClientEmail"></span></p>
        <p><strong>Contraseña:</strong> <span id="modalClientPassword"></span></p>
        <small class="text-danger">Advertencia: Enviar contraseñas en texto plano por correo electrónico no es seguro.</small>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
        <button type="button" class="btn btn-primary" id="sendEmailBtn">Enviar Correo</button>
      </div>
    </div>
  </div>
</div>

<script>
    // Lógica para mostrar el modal después del registro exitoso
    document.addEventListener('DOMContentLoaded', function() {
        <?php if ($show_modal): ?>
            const sendCredentialsModal = new bootstrap.Modal(document.getElementById('sendCredentialsModal'));
            document.getElementById('modalClientEmail').textContent = "<?php echo htmlspecialchars($client_email_for_modal); ?>";
            document.getElementById('modalClientPassword').textContent = "<?php echo htmlspecialchars($client_password_for_modal); ?>";
            sendCredentialsModal.show();

            document.getElementById('sendEmailBtn').addEventListener('click', function() {
                // Redirigir a la página de envío de correo con los datos
                window.location.href = 'send_client_credentials_email.php?email=<?php echo urlencode($client_email_for_modal); ?>&password=<?php echo urlencode($client_password_for_modal); ?>&csrf_token=<?php echo urlencode($csrf_token); ?>';
            });
        <?php endif; ?>
    });
</script>
</body>
</html>