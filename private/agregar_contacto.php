<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();

// Si no hay sesión iniciada o no es un auditor, redirigir al login
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !in_array($_SESSION["rol"], ['auditor', 'admin'])) {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol']; // Definir $user_rol para header_private.php

require_once '../config/database.php';

$cliente_id = $_GET['cliente_id'] ?? null;
$cliente_nombre = '';
$error_message = '';
$success_message = '';
$auditorias_cliente = []; // Array para almacenar las auditorías del cliente
$roles = [];

if (!$cliente_id) {
    header("location: mis_clientes.php");
    exit;
}

// Obtener el nombre del cliente
$sql_cliente_nombre = "SELECT nombre FROM usuarios WHERE id = ? AND rol_id = 1";
if ($stmt_cliente_nombre = $conn->prepare($sql_cliente_nombre)) {
    $stmt_cliente_nombre->bind_param("i", $cliente_id);
    $stmt_cliente_nombre->execute();
    $result_cliente_nombre = $stmt_cliente_nombre->get_result();
    if ($row = $result_cliente_nombre->fetch_assoc()) {
        $cliente_nombre = $row['nombre'];
    }
    $stmt_cliente_nombre->close();
}

// Obtener las auditorías del auditor actual con este cliente
$sql_auditorias_cliente = "SELECT id, nombre_proyecto FROM auditorias WHERE creador_id = ? AND cliente_id = ? ORDER BY nombre_proyecto ASC";
if ($stmt_auditorias_cliente = $conn->prepare($sql_auditorias_cliente)) {
    $stmt_auditorias_cliente->bind_param("ii", $_SESSION['user_id'], $cliente_id);
    $stmt_auditorias_cliente->execute();
    $result_auditorias_cliente = $stmt_auditorias_cliente->get_result();
    while ($row = $result_auditorias_cliente->fetch_assoc()) {
        $auditorias_cliente[] = $row;
    }
    $stmt_auditorias_cliente->close();
}

// Obtener la lista de roles
$sql_roles = "SELECT id, nombre FROM roles WHERE nombre IN ('cliente', 'consultor', 'programador') ORDER BY nombre ASC";
if ($stmt_roles = $conn->prepare($sql_roles)) {
    $stmt_roles->execute();
    $result_roles = $stmt_roles->get_result();
    while ($row = $result_roles->fetch_assoc()) {
        $roles[] = $row;
    }
    $stmt_roles->close();
}

// Variables para el formulario
$nombre_contacto_val = '';
$email_contacto_val = '';
$telefono_contacto_val = '';
$cargo_contacto_val = '';
$show_password_fields = true; // Por defecto, mostrar campos de contraseña

// Procesar el formulario si se ha enviado
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre_contacto = trim($_POST['nombre_contacto']);
    $email_contacto = trim($_POST['email_contacto']);
    $telefono_contacto = trim($_POST['telefono_contacto']);
    $auditoria_id = $_POST['auditoria_id'] === '' ? NULL : (int)$_POST['auditoria_id'];
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $rol_auditoria = $_POST['rol_auditoria'] ?? null;
    $auditor_id_to_insert = $_SESSION['user_id']; // Auditor que crea el contacto
    $rol_id_para_contacto = null; // Variable para el rol que se insertará en clientes_contactos

    // Validaciones básicas
    if (empty($nombre_contacto)) {
        $error_message = "Por favor, ingrese el nombre del contacto.";
    } elseif (empty($email_contacto) || !filter_var($email_contacto, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Por favor, ingrese un correo electrónico válido.";
    } else {
        $conn->begin_transaction();
        try {
            $usuario_asociado_id = NULL;
            $user_exists = false;

            // 1. Verificar si el email ya existe en la tabla de usuarios y obtener su rol
            $sql_check_user = "SELECT id, password, rol_id FROM usuarios WHERE email = ?";
            if ($stmt_check_user = $conn->prepare($sql_check_user)) {
                $stmt_check_user->bind_param("s", $email_contacto);
                $stmt_check_user->execute();
                $result_check_user = $stmt_check_user->get_result();
                if ($row_user = $result_check_user->fetch_assoc()) {
                    $usuario_asociado_id = $row_user['id'];
                    $rol_id_para_contacto = $row_user['rol_id']; // Guardar el rol existente
                    $user_exists = true;
                    $show_password_fields = false; // Si el usuario existe, no mostrar campos de contraseña
                }
                $stmt_check_user->close();
            } else {
                throw new Exception("Error al preparar la consulta de verificación de usuario.");
            }

            // 2. Si el usuario no existe, crearlo con rol de cliente
            if (!$user_exists) {
                if (empty($password)) {
                    throw new Exception("Por favor, ingrese una contraseña para el nuevo usuario.");
                }
                if ($password !== $confirm_password) {
                    throw new Exception("Las contraseñas no coinciden.");
                }
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $rol_id_para_nuevo_usuario = 1; // rol_id 1 para cliente
                $rol_id_para_contacto = $rol_id_para_nuevo_usuario; // Asignar rol de cliente

                $sql_insert_user = "INSERT INTO usuarios (nombre, email, password, rol_id) VALUES (?, ?, ?, ?)";
                if ($stmt_insert_user = $conn->prepare($sql_insert_user)) {
                    $stmt_insert_user->bind_param("sssi", $nombre_contacto, $email_contacto, $hashed_password, $rol_id_para_nuevo_usuario);
                    if (!$stmt_insert_user->execute()) {
                        throw new Exception("Error al crear el nuevo usuario: " . $stmt_insert_user->error);
                    }
                    $usuario_asociado_id = $stmt_insert_user->insert_id;
                    $stmt_insert_user->close();
                } else {
                    throw new Exception("Error al preparar la consulta de inserción de usuario.");
                }
            }

            // 3. Insertar datos en la tabla clientes_contactos
            $sql_insert_contact = "INSERT INTO clientes_contactos (cliente_id, auditor_id, usuario_asociado_id, nombre_contacto, email_contacto, telefono_contacto, rol_id, auditoria_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            if ($stmt_insert_contact = $conn->prepare($sql_insert_contact)) {
                $stmt_insert_contact->bind_param("iiisssii", $cliente_id, $auditor_id_to_insert, $usuario_asociado_id, $nombre_contacto, $email_contacto, $telefono_contacto, $rol_id_para_contacto, $auditoria_id);
                if (!$stmt_insert_contact->execute()) {
                    throw new Exception("Error al agregar el contacto: " . $stmt_insert_contact->error);
                }
                $stmt_insert_contact->close();
            } else {
                throw new Exception("Error al preparar la consulta de inserción de contacto.");
            }

            // 4. Si se seleccionó una auditoría y un rol, insertar en auditoria_usuarios
            if (!empty($auditoria_id) && !empty($rol_auditoria)) {
                // Mapear 'revisor' a 'colaborador' para la base de datos
                $rol_db = ($rol_auditoria === 'revisor') ? 'colaborador' : $rol_auditoria;

                // Verificar si ya existe una entrada para este usuario en esta auditoría
                $sql_check_aud_user = "SELECT id FROM auditoria_usuarios WHERE auditoria_id = ? AND usuario_id = ?";
                if ($stmt_check_aud_user = $conn->prepare($sql_check_aud_user)) {
                    $stmt_check_aud_user->bind_param("ii", $auditoria_id, $usuario_asociado_id);
                    $stmt_check_aud_user->execute();
                    if ($stmt_check_aud_user->get_result()->num_rows > 0) {
                        // Si ya existe, actualizar el rol
                        $sql_update_aud_user = "UPDATE auditoria_usuarios SET rol_secundario = ? WHERE auditoria_id = ? AND usuario_id = ?";
                        if ($stmt_update_aud_user = $conn->prepare($sql_update_aud_user)) {
                            $stmt_update_aud_user->bind_param("sii", $rol_db, $auditoria_id, $usuario_asociado_id);
                            if (!$stmt_update_aud_user->execute()) {
                                throw new Exception("Error al actualizar el rol del usuario en la auditoría: " . $stmt_update_aud_user->error);
                            }
                            $stmt_update_aud_user->close();
                        } else {
                            throw new Exception("Error al preparar la consulta de actualización de rol en auditoría.");
                        }
                    } else {
                        // Si no existe, insertar nueva entrada
                        $sql_insert_aud_user = "INSERT INTO auditoria_usuarios (auditoria_id, usuario_id, rol_secundario) VALUES (?, ?, ?)";
                        if ($stmt_insert_aud_user = $conn->prepare($sql_insert_aud_user)) {
                            $stmt_insert_aud_user->bind_param("iis", $auditoria_id, $usuario_asociado_id, $rol_db);
                            if (!$stmt_insert_aud_user->execute()) {
                                throw new Exception("Error al asignar el rol al usuario en la auditoría: " . $stmt_insert_aud_user->error);
                            }
                            $stmt_insert_aud_user->close();
                        } else {
                            throw new Exception("Error al preparar la consulta de inserción de rol en auditoría.");
                        }
                    }
                    $stmt_check_aud_user->close();
                } else {
                    throw new Exception("Error al preparar la consulta de verificación de rol en auditoría.");
                }
            }

            $success_message = "Contacto agregado correctamente.";
            $conn->commit();
            header("location: ver_cliente.php?id=" . $cliente_id . "&success_message=" . urlencode($success_message));
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            $error_message = $e->getMessage();
        }
    }
    // Mantener los valores en el formulario si hay un error
    $nombre_contacto_val = $nombre_contacto;
    $email_contacto_val = $email_contacto;
    $telefono_contacto_val = $telefono_contacto;
    $rol_id_val = $rol_id;
    $auditoria_id_val = $auditoria_id;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Contacto para <?php echo htmlspecialchars($cliente_nombre); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Agregar Contacto para: <?php echo htmlspecialchars($cliente_nombre); ?></h2>

        <?php if ($error_message): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="alert alert-success" role="alert">
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <form action="agregar_contacto.php?cliente_id=<?php echo $cliente_id; ?>" method="post">
            <div class="mb-3">
                <label for="nombre_contacto" class="form-label">Nombre del Contacto</label>
                <input type="text" class="form-control" id="nombre_contacto" name="nombre_contacto" value="<?php echo htmlspecialchars($nombre_contacto_val); ?>" required>
            </div>
            <div class="mb-3">
                <label for="email_contacto" class="form-label">Correo Electrónico del Contacto</label>
                <input type="email" class="form-control" id="email_contacto" name="email_contacto" value="<?php echo htmlspecialchars($email_contacto_val); ?>" required>
                <div id="email_status_message" class="form-text"></div>
            </div>
            <div id="password_fields_container" style="display: <?php echo $show_password_fields ? 'block' : 'none'; ?>;">
                <div class="mb-3">
                    <label for="password" class="form-label">Contraseña</label>
                    <input type="password" class="form-control" id="password" name="password" <?php echo $show_password_fields ? 'required' : ''; ?>>
                </div>
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirmar Contraseña</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" <?php echo $show_password_fields ? 'required' : ''; ?>>
                </div>
            </div>
            <div class="mb-3">
                <label for="telefono_contacto" class="form-label">Teléfono del Contacto (Opcional)</label>
                <input type="text" class="form-control" id="telefono_contacto" name="telefono_contacto" value="<?php echo htmlspecialchars($telefono_contacto_val); ?>">
            </div>
            

            <div class="mb-3">
                <label for="auditoria_id" class="form-label">Asignar a Auditoría (Obligatorio)</label>
                <select class="form-select" id="auditoria_id" name="auditoria_id" required>
                    <option value="">-- Seleccione una auditoría --</option>
                    <?php foreach ($auditorias_cliente as $auditoria_item): ?>
                        <option value="<?php echo htmlspecialchars($auditoria_item['id']); ?>" <?php echo (isset($auditoria_id_val) && $auditoria_id_val == $auditoria_item['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($auditoria_item['nombre_proyecto']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3" id="rol_auditoria_container" style="display: none;">
                <label for="rol_auditoria" class="form-label">Rol en Auditoría</label>
                <select class="form-select" id="rol_auditoria" name="rol_auditoria">
                    <option value="cliente" selected>Cliente</option>
                    <option value="consultor">Consultor</option>
                    <option value="programador">Programador</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Agregar Contacto</button>
            <a href="ver_cliente.php?id=<?php echo $cliente_id; ?>" class="btn btn-secondary">Cancelar</a>
        </form>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // JavaScript para la validación de email y mostrar/ocultar campos de contraseña
        document.addEventListener('DOMContentLoaded', function() {
            const emailInput = document.getElementById('email_contacto');
            const passwordFieldsContainer = document.getElementById('password_fields_container');
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            const emailStatusMessage = document.getElementById('email_status_message');

            // Función para verificar el email y actualizar la UI
            async function checkEmailAndTogglePasswordFields() {
                const email = emailInput.value.trim();
                if (email === '') {
                    passwordFieldsContainer.style.display = 'block';
                    passwordInput.setAttribute('required', 'required');
                    confirmPasswordInput.setAttribute('required', 'required');
                    emailStatusMessage.textContent = '';
                    return;
                }

                try {
                    const response = await fetch(`ajax_auditoria_data.php?action=check_email_exists&email=${encodeURIComponent(email)}`);
                    const result = await response.json();

                    if (result.exists) {
                        passwordFieldsContainer.style.display = 'none';
                        passwordInput.removeAttribute('required');
                        confirmPasswordInput.removeAttribute('required');
                        emailStatusMessage.textContent = 'Este correo electrónico ya está registrado. El contacto se vinculará al usuario existente.';
                        emailStatusMessage.style.color = 'orange';
                    } else {
                        passwordFieldsContainer.style.display = 'block';
                        passwordInput.setAttribute('required', 'required');
                        confirmPasswordInput.setAttribute('required', 'required');
                        emailStatusMessage.textContent = 'Este correo electrónico no está registrado. Se creará un nuevo usuario.';
                        emailStatusMessage.style.color = 'green';
                    }
                } catch (error) {
                    console.error('Error al verificar el email:', error);
                    emailStatusMessage.textContent = 'Error al verificar el correo electrónico.';
                    emailStatusMessage.style.color = 'red';
                    passwordFieldsContainer.style.display = 'block'; // Por seguridad, mostrar campos de contraseña en caso de error
                    passwordInput.setAttribute('required', 'required');
                    confirmPasswordInput.setAttribute('required', 'required');
                }
            }

            // Event listener para el campo de email
            emailInput.addEventListener('blur', checkEmailAndTogglePasswordFields);
            emailInput.addEventListener('keyup', function(event) {
                if (event.key === 'Enter') {
                    checkEmailAndTogglePasswordFields();
                }
            });

            // Llamar a la función al cargar la página para el estado inicial
            checkEmailAndTogglePasswordFields();

            // Lógica para mostrar/ocultar el campo de rol de auditoría
            const auditoriaSelect = document.getElementById('auditoria_id');
            const rolAuditoriaContainer = document.getElementById('rol_auditoria_container');
            const rolAuditoriaSelect = document.getElementById('rol_auditoria');

            auditoriaSelect.addEventListener('change', function() {
                if (this.value === '') {
                    rolAuditoriaContainer.style.display = 'none';
                    rolAuditoriaSelect.removeAttribute('required');
                } else {
                    rolAuditoriaContainer.style.display = 'block';
                    rolAuditoriaSelect.setAttribute('required', 'required');
                }
            });
        });
    </script>
</body>
</html>
