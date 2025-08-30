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

// 2. Obtener el ID de la auditoría a editar de la URL
if (!isset($_GET['id']) || empty(trim($_GET['id']))) {
    echo "Error: No se ha especificado una auditoría para editar.";
    exit;
}
$auditoria_id = trim($_GET['id']);

$auditoria_data = null;
$auditores = [];
$clientes = [];
$error_message = '';
$success_message = '';
$csrf_token = generateCsrfToken();

// --- Obtener datos de la auditoría a editar ---
$sql_auditoria = "SELECT id, nombre_proyecto, tipo_auditoria, creador_id, cliente_id FROM auditorias WHERE id = ?";
if ($stmt_auditoria = $conn->prepare($sql_auditoria)) {
    $stmt_auditoria->bind_param("i", $auditoria_id);
    $stmt_auditoria->execute();
    $result_auditoria = $stmt_auditoria->get_result();
    if ($result_auditoria->num_rows == 1) {
        $auditoria_data = $result_auditoria->fetch_assoc();
    } else {
        $error_message = "Auditoría no encontrada.";
    }
    $stmt_auditoria->close();
} else {
    $error_message = "Error preparando la consulta de auditoría.";
}

// --- Obtener todos los usuarios con rol de auditor ---
$sql_auditores = "SELECT id, nombre FROM usuarios WHERE rol_id = 2 ORDER BY nombre ASC";
if ($result_auditores = $conn->query($sql_auditores)) {
    $auditores = $result_auditores->fetch_all(MYSQLI_ASSOC);
} else {
    $error_message = "Error obteniendo auditores.";
}

// --- Obtener todos los usuarios con rol de cliente ---
$sql_clientes = "SELECT id, nombre FROM usuarios WHERE rol_id = 1 ORDER BY nombre ASC";
if ($result_clientes = $conn->query($sql_clientes)) {
    $clientes = $result_clientes->fetch_all(MYSQLI_ASSOC);
} else {
    $error_message = "Error obteniendo clientes.";
}

// --- Procesar el formulario cuando se envía ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && $auditoria_data) {
    // Validar token CSRF
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $error_message = "Error de seguridad: Token CSRF inválido.";
    } else {
        $new_nombre_proyecto = htmlspecialchars(strip_tags(trim($_POST["nombre_proyecto"])));
        $new_tipo_auditoria = htmlspecialchars(strip_tags(trim($_POST["tipo_auditoria"])));
        $new_creador_id = trim($_POST["creador_id"]);
        $new_cliente_id = trim($_POST["cliente_id"]);

        // Validaciones básicas
        if (empty($new_nombre_proyecto) || empty($new_tipo_auditoria) || empty($new_creador_id) || empty($new_cliente_id)) {
            $error_message = "Todos los campos obligatorios deben ser rellenados.";
        } else {
            $sql_update = "UPDATE auditorias SET nombre_proyecto = ?, tipo_auditoria = ?, creador_id = ?, cliente_id = ? WHERE id = ?";
            if ($stmt_update = $conn->prepare($sql_update)) {
                $stmt_update->bind_param("ssiii", $new_nombre_proyecto, $new_tipo_auditoria, $new_creador_id, $new_cliente_id, $auditoria_id);

                if ($stmt_update->execute()) {
                    $success_message = "Auditoría actualizada correctamente.";
                    // Actualizar los datos en la página para reflejar los cambios
                    $auditoria_data['nombre_proyecto'] = $new_nombre_proyecto;
                    $auditoria_data['tipo_auditoria'] = $new_tipo_auditoria;
                    $auditoria_data['creador_id'] = $new_creador_id;
                    $auditoria_data['cliente_id'] = $new_cliente_id;
                } else {
                    $error_message = "Error al actualizar la auditoría: " . $stmt_update->error;
                }
                $stmt_update->close();
            } else {
                $error_message = "Error preparando la consulta de actualización: " . $conn->error;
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
    <title>Editar Auditoría</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Editar Auditoría: <?php echo htmlspecialchars($auditoria_data['nombre_proyecto'] ?? ''); ?></h2>
        <a href="admin_gestionar_auditorias.php" class="btn btn-secondary mb-3">Volver a Gestión de Auditorías</a>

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

        <?php if ($auditoria_data): ?>
            <form action="admin_editar_auditoria.php?id=<?php echo $auditoria_id; ?>" method="post" class="p-4 border rounded shadow-sm">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <div class="mb-3">
                    <label for="nombre_proyecto" class="form-label">Nombre del Proyecto:</label>
                    <input type="text" class="form-control" id="nombre_proyecto" name="nombre_proyecto" value="<?php echo htmlspecialchars($auditoria_data['nombre_proyecto']); ?>" required>
                </div>

                <div class="mb-3">
                    <label for="tipo_auditoria" class="form-label">Tipo de Auditoría:</label>
                    <select class="form-select" id="tipo_auditoria" name="tipo_auditoria" required>
                        <option value="Documental" <?php echo ($auditoria_data['tipo_auditoria'] == 'Documental') ? 'selected' : ''; ?>>Documental</option>
                        <option value="Web" <?php echo ($auditoria_data['tipo_auditoria'] == 'Web') ? 'selected' : ''; ?>>Web</option>
                        <option value="Aplicacion" <?php echo ($auditoria_data['tipo_auditoria'] == 'Aplicacion') ? 'selected' : ''; ?>>Aplicación Móvil</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="creador_id" class="form-label">Auditor Creador:</label>
                    <select class="form-select" id="creador_id" name="creador_id" required>
                        <?php foreach ($auditores as $auditor): ?>
                            <option value="<?php echo $auditor['id']; ?>" <?php echo ($auditoria_data['creador_id'] == $auditor['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($auditor['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="cliente_id" class="form-label">Cliente:</label>
                    <select class="form-select" id="cliente_id" name="cliente_id" required>
                        <?php foreach ($clientes as $cliente): ?>
                            <option value="<?php echo $cliente['id']; ?>" <?php echo ($auditoria_data['cliente_id'] == $cliente['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($cliente['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">Actualizar Auditoría</button>
            </form>
        <?php endif; ?>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>