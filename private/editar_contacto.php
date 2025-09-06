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

$contacto_id = $_GET['id'] ?? null;
$cliente_id = $_GET['cliente_id'] ?? null;
$contacto = null;
$error_message = '';
$success_message = '';
$auditores = [];
$roles = [];
$auditorias = [];

if (!$contacto_id || !$cliente_id) {
    header("location: mis_clientes.php");
    exit;
}

// Obtener datos del contacto
$sql_select_contacto = "SELECT id, cliente_id, auditor_id, auditoria_id, rol_id, nombre_contacto, email_contacto, telefono_contacto FROM clientes_contactos WHERE id = ? AND cliente_id = ?";
if ($stmt_select_contacto = $conn->prepare($sql_select_contacto)) {
    $stmt_select_contacto->bind_param("ii", $contacto_id, $cliente_id);
    $stmt_select_contacto->execute();
    $result_select_contacto = $stmt_select_contacto->get_result();
    $contacto = $result_select_contacto->fetch_assoc();
    $stmt_select_contacto->close();
}

if (!$contacto) {
    $error_message = "Contacto no encontrado.";
}

// Obtener la lista de auditores
$sql_auditores = "SELECT id, nombre FROM usuarios WHERE rol_id = 2 ORDER BY nombre ASC";
if ($stmt_auditores = $conn->prepare($sql_auditores)) {
    $stmt_auditores->execute();
    $result_auditores = $stmt_auditores->get_result();
    while ($row = $result_auditores->fetch_assoc()) {
        $auditores[] = $row;
    }
    $stmt_auditores->close();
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

// Obtener la lista de auditorías para el cliente
$sql_auditorias = "SELECT id, nombre_proyecto FROM auditorias WHERE cliente_id = ? ORDER BY nombre_proyecto ASC";
if ($stmt_auditorias = $conn->prepare($sql_auditorias)) {
    $stmt_auditorias->bind_param("i", $cliente_id);
    $stmt_auditorias->execute();
    $result_auditorias = $stmt_auditorias->get_result();
    while ($row = $result_auditorias->fetch_assoc()) {
        $auditorias[] = $row;
    }
    $stmt_auditorias->close();
}

// Procesar el formulario si se ha enviado
if ($_SERVER["REQUEST_METHOD"] == "POST" && $contacto) {
    $nombre_contacto = trim($_POST['nombre_contacto']);
    $email_contacto = trim($_POST['email_contacto']);
    $telefono_contacto = trim($_POST['telefono_contacto']);
    $rol_id = $_POST['rol_id'] === '' ? NULL : (int)$_POST['rol_id'];
    $auditoria_id = $_POST['auditoria_id'] === '' ? NULL : (int)$_POST['auditoria_id'];
    $auditor_id = $_POST['auditor_id'] === '' ? NULL : (int)$_POST['auditor_id'];

    // Validaciones básicas
    if (empty($nombre_contacto)) {
        $error_message = "Por favor, ingrese el nombre del contacto.";
    } else {
        // Actualizar datos en la base de datos
        $sql_update = "UPDATE clientes_contactos SET nombre_contacto = ?, email_contacto = ?, telefono_contacto = ?, rol_id = ?, auditoria_id = ?, auditor_id = ? WHERE id = ?";
        if ($stmt_update = $conn->prepare($sql_update)) {
            $stmt_update->bind_param("sssiiii", $nombre_contacto, $email_contacto, $telefono_contacto, $rol_id, $auditoria_id, $auditor_id, $contacto_id);
            
            if ($stmt_update->execute()) {
                $success_message = "Contacto actualizado correctamente.";
                header("location: ver_cliente.php?id=" . $cliente_id . "&success_message=" . urlencode($success_message));
                exit;
            } else {
                $error_message = "Error al actualizar el contacto: " . $stmt_update->error;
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
    <title>Editar Contacto: <?php echo htmlspecialchars($contacto['nombre_contacto'] ?? ''); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Editar Contacto: <?php echo htmlspecialchars($contacto['nombre_contacto'] ?? ''); ?></h2>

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

        <?php if ($contacto): ?>
            <form action="editar_contacto.php?id=<?php echo $contacto['id']; ?>&cliente_id=<?php echo $contacto['cliente_id']; ?>" method="post">
                <div class="mb-3">
                    <label for="nombre_contacto" class="form-label">Nombre del Contacto</label>
                    <input type="text" class="form-control" id="nombre_contacto" name="nombre_contacto" value="<?php echo htmlspecialchars($contacto['nombre_contacto'] ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label for="email_contacto" class="form-label">Correo Electrónico del Contacto (Opcional)</label>
                    <input type="email" class="form-control" id="email_contacto" name="email_contacto" value="<?php echo htmlspecialchars($contacto['email_contacto'] ?? ''); ?>">
                </div>
                <div class="mb-3">
                    <label for="telefono_contacto" class="form-label">Teléfono del Contacto (Opcional)</label>
                    <input type="text" class="form-control" id="telefono_contacto" name="telefono_contacto" value="<?php echo htmlspecialchars($contacto['telefono_contacto'] ?? ''); ?>">
                </div>
                <div class="mb-3">
                    <label for="rol_id" class="form-label">Rol del Contacto (Opcional)</label>
                    <select class="form-select" id="rol_id" name="rol_id">
                        <option value="">-- No Asignado --</option>
                        <?php foreach ($roles as $rol): ?>
                            <option value="<?php echo htmlspecialchars($rol['id']); ?>" <?php echo ($contacto['rol_id'] == $rol['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($rol['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="auditoria_id" class="form-label">Auditoría Asociada (Opcional)</label>
                    <select class="form-select" id="auditoria_id" name="auditoria_id">
                        <option value="">-- Ninguna --</option>
                        <?php foreach ($auditorias as $auditoria): ?>
                            <option value="<?php echo htmlspecialchars($auditoria['id']); ?>" <?php echo ($contacto['auditoria_id'] == $auditoria['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="auditor_id" class="form-label">Auditor Asociado (Opcional)</label>
                    <select class="form-select" id="auditor_id" name="auditor_id">
                        <option value="">-- Contacto General --</option>
                        <?php foreach ($auditores as $auditor): ?>
                            <option value="<?php echo htmlspecialchars($auditor['id']); ?>" <?php echo ($contacto['auditor_id'] == $auditor['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($auditor['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                <a href="ver_cliente.php?id=<?php echo $contacto['cliente_id']; ?>" class="btn btn-secondary">Cancelar</a>
            </form>
        <?php endif; ?>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
