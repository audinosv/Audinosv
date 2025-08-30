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

$cliente_id = $_GET['id'] ?? null;
$cliente = null;
$error_message = '';
$success_message = '';

if (!$cliente_id) {
    header("location: mis_clientes.php");
    exit;
}

// Obtener datos del cliente
$sql_select = "SELECT id, nombre, email, persona_contacto, telefono FROM usuarios WHERE id = ? AND rol_id = 1";
if ($stmt_select = $conn->prepare($sql_select)) {
    $stmt_select->bind_param("i", $cliente_id);
    $stmt_select->execute();
    $result_select = $stmt_select->get_result();
    $cliente = $result_select->fetch_assoc();
    $stmt_select->close();
}

if (!$cliente) {
    $error_message = "Cliente no encontrado.";
}

// Procesar el formulario si se ha enviado
if ($_SERVER["REQUEST_METHOD"] == "POST" && $cliente) {
    $persona_contacto = trim($_POST['persona_contacto']);
    $email = trim($_POST['email']);
    $telefono = trim($_POST['telefono']);

    // Validaciones básicas
    if (empty($persona_contacto)) {
        $error_message = "Por favor, ingrese la persona de contacto.";
    } elseif (empty($email)) {
        $error_message = "Por favor, ingrese el correo electrónico.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "El formato del correo electrónico no es válido.";
    } else {
        // Actualizar datos en la base de datos
        $sql_update = "UPDATE usuarios SET persona_contacto = ?, email = ?, telefono = ? WHERE id = ?";
        if ($stmt_update = $conn->prepare($sql_update)) {
            $stmt_update->bind_param("sssi", $persona_contacto, $email, $telefono, $cliente_id);
            if ($stmt_update->execute()) {
                $success_message = "Datos del cliente actualizados correctamente.";
                header("location: ver_cliente.php?id=" . $cliente_id . "&success_message=" . urlencode($success_message));
                exit;
            } else {
                $error_message = "Error al actualizar los datos del cliente: " . $stmt_update->error;
            }
            $stmt_update->close();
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
    <title>Modificar Cliente: <?php echo htmlspecialchars($cliente['nombre'] ?? ''); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Modificar Cliente: <?php echo htmlspecialchars($cliente['nombre'] ?? ''); ?></h2>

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

        <?php if ($cliente): ?>
            <form action="editar_cliente.php?id=<?php echo $cliente['id']; ?>" method="post">
                <div class="mb-3">
                    <label for="persona_contacto" class="form-label">Persona de Contacto</label>
                    <input type="text" class="form-control" id="persona_contacto" name="persona_contacto" value="<?php echo htmlspecialchars($cliente['persona_contacto'] ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Correo Electrónico</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($cliente['email'] ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="telefono" class="form-label">Teléfono</label>
                    <input type="text" class="form-control" id="telefono" name="telefono" value="<?php echo htmlspecialchars($cliente['telefono'] ?? ''); ?>">
                </div>
                <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                <a href="ver_cliente.php?id=<?php echo $cliente['id']; ?>" class="btn btn-secondary">Cancelar</a>
            </form>
        <?php endif; ?>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
