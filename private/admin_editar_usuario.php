<?php
session_start();
require_once '../config/database.php';
require_once '../includes/csrf.php';

// --- Seguridad y Verificación Inicial ---

// 1. Proteger la página (solo admins logueados)
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'admin') {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol']; // Definir $user_rol para header_private.php

// 2. Obtener el ID del usuario a editar de la URL
if (!isset($_GET['id']) || empty(trim($_GET['id']))) {
    echo "Error: No se ha especificado un usuario para editar.";
    exit;
}
$user_id = trim($_GET['id']);

$user_data = null;
$roles = [];
$error_message = '';
$success_message = '';
$csrf_token = generateCsrfToken();

// --- Obtener datos del usuario a editar ---
$sql_user = "SELECT id, nombre, email, rol_id FROM usuarios WHERE id = ?";
if ($stmt_user = $conn->prepare($sql_user)) {
    $stmt_user->bind_param("i", $user_id);
    $stmt_user->execute();
    $result_user = $stmt_user->get_result();
    if ($result_user->num_rows == 1) {
        $user_data = $result_user->fetch_assoc();
    } else {
        $error_message = "Usuario no encontrado.";
    }
    $stmt_user->close();
} else {
    $error_message = "Error preparando la consulta de usuario.";
}

// --- Obtener todos los roles disponibles ---
$sql_roles = "SELECT id, nombre FROM roles ORDER BY nombre ASC";
if ($result_roles = $conn->query($sql_roles)) {
    $roles = $result_roles->fetch_all(MYSQLI_ASSOC);
} else {
    $error_message = "Error obteniendo roles.";
}

// --- Procesar el formulario cuando se envía ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && $user_data) {
    // Validar token CSRF
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $error_message = "Error de seguridad: Token CSRF inválido.";
    } else {
        $new_nombre = htmlspecialchars(strip_tags(trim($_POST["nombre"])));
        $new_email = filter_var(trim($_POST["email"]), FILTER_SANITIZE_EMAIL);
        $new_rol_id = trim($_POST["rol_id"]);
        $new_password = trim($_POST["password"]); // Opcional, solo si se cambia

        // Validaciones básicas
        if (empty($new_nombre) || empty($new_email) || empty($new_rol_id)) {
            $error_message = "Todos los campos obligatorios (Nombre, Email, Rol) deben ser rellenados.";
        } elseif (strlen($new_nombre) > 100) {
            $error_message = "El nombre no puede exceder los 100 caracteres.";
        } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Formato de email no válido.";
        } elseif (strlen($new_email) > 100) {
            $error_message = "El email no puede exceder los 100 caracteres.";
        } elseif (!empty($new_password) && strlen($new_password) < 8) {
            $error_message = "La nueva contraseña debe tener al menos 8 caracteres.";
        } elseif (!empty($new_password) && strlen($new_password) > 255) {
            $error_message = "La nueva contraseña no puede exceder los 255 caracteres.";
        } else {
            // Verificar si el nuevo email ya existe para otro usuario
            $sql_check_email = "SELECT id FROM usuarios WHERE email = ? AND id != ?";
            if ($stmt_check_email = $conn->prepare($sql_check_email)) {
                $stmt_check_email->bind_param("si", $new_email, $user_id);
                $stmt_check_email->execute();
                $stmt_check_email->store_result();
                if ($stmt_check_email->num_rows > 0) {
                    $error_message = "El email ya está registrado por otro usuario.";
                }
                $stmt_check_email->close();
            }

            if (empty($error_message)) {
                $sql_update = "UPDATE usuarios SET nombre = ?, email = ?, rol_id = ?";
                $params = "ssi";
                $values = [&$new_nombre, &$new_email, &$new_rol_id];

                if (!empty($new_password)) {
                    $password_hash = password_hash($new_password, PASSWORD_BCRYPT);
                    $sql_update .= ", password = ?";
                    $params .= "s";
                    $values[] = &$password_hash;
                }
                $sql_update .= " WHERE id = ?";
                $params .= "i";
                $values[] = &$user_id;

                if ($stmt_update = $conn->prepare($sql_update)) {
                    call_user_func_array([$stmt_update, 'bind_param'], array_merge([$params], $values));

                    if ($stmt_update->execute()) {
                        $success_message = "Usuario actualizado correctamente.";
                        // Actualizar los datos en la página para reflejar los cambios
                        $user_data['nombre'] = $new_nombre;
                        $user_data['email'] = $new_email;
                        $user_data['rol_id'] = $new_rol_id;
                    } else {
                        $error_message = "Error al actualizar el usuario: " . $stmt_update->error;
                    }
                    $stmt_update->close();
                } else {
                    $error_message = "Error preparando la consulta de actualización: " . $conn->error;
                }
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
    <title>Editar Usuario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Editar Usuario: <?php echo htmlspecialchars($user_data['nombre'] ?? ''); ?></h2>
        <a href="admin_gestionar_usuarios.php" class="btn btn-secondary mb-3">Volver a Gestión de Usuarios</a>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success" role="alert">
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <?php if ($user_data): ?>
            <form action="admin_editar_usuario.php?id=<?php echo $user_id; ?>" method="post" class="p-4 border rounded shadow-sm">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre:</label>
                    <input type="text" class="form-control" id="nombre" name="nombre" value="<?php echo htmlspecialchars($user_data['nombre']); ?>" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email:</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
                </div>

                <div class="mb-3">
                    <label for="rol_id" class="form-label">Rol Principal:</label>
                    <select class="form-select" id="rol_id" name="rol_id" required>
                        <?php foreach ($roles as $rol): ?>
                            <option value="<?php echo $rol['id']; ?>" <?php echo ($rol['id'] == $user_data['rol_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars(ucfirst($rol['nombre'])); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Nueva Contraseña (dejar en blanco para no cambiar):</label>
                    <input type="password" class="form-control" id="password" name="password">
                </div>

                <button type="submit" class="btn btn-primary">Actualizar Usuario</button>
            </form>
        <?php endif; ?>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>