<?php

require_once(__DIR__ . '/../config/database.php');
require_once(__DIR__ . '/../includes/csrf.php');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_rol = $_SESSION['rol'];



if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$sql = "SELECT * FROM usuarios WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$sql_telefonos = "SELECT * FROM usuario_telefonos WHERE usuario_id = ?";
$stmt_telefonos = $conn->prepare($sql_telefonos);
$stmt_telefonos->bind_param("i", $user_id);
$stmt_telefonos->execute();
$result_telefonos = $stmt_telefonos->get_result();
$telefonos = [];
while ($row = $result_telefonos->fetch_assoc()) {
    $telefonos[] = $row;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'])) {
        die("Error de CSRF: Token inválido.");
    }

    $nombre = $_POST['nombre'];
    $apellidos = $_POST['apellidos'];
    $email = $_POST['email'];

    if ($user_rol === 'cliente') {
        $nombre_empresa = $_POST['nombre_empresa'];
        $sql = "UPDATE usuarios SET nombre = ?, apellidos = ?, email = ?, nombre_empresa = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $nombre, $apellidos, $email, $nombre_empresa, $user_id);
    } else {
        $descripcion_auditor = $_POST['descripcion_auditor'];
        $experiencia_auditor = $_POST['experiencia_auditor'];
        $sql = "UPDATE usuarios SET nombre = ?, apellidos = ?, email = ?, descripcion_auditor = ?, experiencia_auditor = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssi", $nombre, $apellidos, $email, $descripcion_auditor, $experiencia_auditor, $user_id);
    }
    $stmt->execute();

    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $foto_perfil = $_FILES['foto_perfil'];
        $upload_dir = '../uploads/perfiles/';
        $file_extension = pathinfo($foto_perfil['name'], PATHINFO_EXTENSION);
        $new_filename = uniqid('user_' . $user_id . '_') . '.' . $file_extension;
        $upload_file = $upload_dir . $new_filename;

        if (move_uploaded_file($foto_perfil['tmp_name'], $upload_file)) {
            $sql = "UPDATE usuarios SET foto_perfil = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $new_filename, $user_id);
            $stmt->execute();
        }
    }

    if ($user_rol === 'cliente' && isset($_FILES['logo_empresa']) && $_FILES['logo_empresa']['error'] === UPLOAD_ERR_OK) {
        $logo_empresa = $_FILES['logo_empresa'];
        $upload_dir = '../uploads/perfiles/';
        $file_extension = pathinfo($logo_empresa['name'], PATHINFO_EXTENSION);
        $new_filename = uniqid('logo_' . $user_id . '_') . '.' . $file_extension;
        $upload_file = $upload_dir . $new_filename;

        if (move_uploaded_file($logo_empresa['tmp_name'], $upload_file)) {
            $sql = "UPDATE usuarios SET logo_empresa = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $new_filename, $user_id);
            $stmt->execute();
        }
    }

    // Eliminar teléfonos existentes
    $sql_delete_telefonos = "DELETE FROM usuario_telefonos WHERE usuario_id = ?";
    $stmt_delete_telefonos = $conn->prepare($sql_delete_telefonos);
    $stmt_delete_telefonos->bind_param("i", $user_id);
    $stmt_delete_telefonos->execute();
    $stmt_delete_telefonos->close();

    // Insertar nuevos teléfonos
    if (isset($_POST['telefonos']) && is_array($_POST['telefonos'])) {
        $sql_insert_telefono = "INSERT INTO usuario_telefonos (usuario_id, telefono) VALUES (?, ?)";
        $stmt_insert_telefono = $conn->prepare($sql_insert_telefono);
        foreach ($_POST['telefonos'] as $telefono_val) {
            $telefono_val = trim($telefono_val);
            if (!empty($telefono_val)) {
                $stmt_insert_telefono->bind_param("is", $user_id, $telefono_val);
                $stmt_insert_telefono->execute();
            }
        }
        $stmt_insert_telefono->close();
    }

    $conn->close();
    header('Location: mi_perfil.php?success=true');
    exit();
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - Audinfor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script>
        function addTelefono() {
            const container = document.getElementById('telefonos-container');
            const newIndex = container.children.length;
            const newTelefono = document.createElement('div');
            newTelefono.className = 'form-group';
            newTelefono.innerHTML = `
                <label for="telefono_${newIndex}">Teléfono ${newIndex + 1}</label>
                <input type="text" id="telefono_${newIndex}" name="telefonos[]" class="form-control">
            `;
            container.appendChild(newTelefono);
        }
    </script>
</head>
<body>
    <?php include '../includes/header_private.php'; ?>
    <main class="container">
        <h1>Mi Perfil</h1>
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                Perfil actualizado correctamente.
            </div>
        <?php endif; ?>
        <form action="editar_perfil.php" method="post" enctype="multipart/form-data">
            <?php generateCsrfToken(); ?>
            <div class="form-group">
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" class="form-control" value="<?php echo htmlspecialchars($user['nombre']); ?>">
            </div>
            <div class="form-group">
                <label for="apellidos">Apellidos</label>
                <input type="text" id="apellidos" name="apellidos" class="form-control" value="<?php echo htmlspecialchars(isset($user['apellidos']) ? $user['apellidos'] : ''); ?>">
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>">
            </div>
            <div class="form-group">
                <label for="foto_perfil">Imagen de Perfil</label>
                <input type="file" id="foto_perfil" name="foto_perfil" class="form-control">
                <?php if (isset($user['foto_perfil']) && $user['foto_perfil']): ?>
                    <img src="../uploads/perfiles/<?php echo htmlspecialchars($user['foto_perfil']); ?>" alt="Imagen de perfil" width="100">
                <?php endif; ?>
            </div>

            <?php if ($user_rol === 'cliente'): ?>
                <div class="form-group">
                    <label for="nombre_empresa">Nombre de la Empresa</label>
                    <input type="text" id="nombre_empresa" name="nombre_empresa" class="form-control" value="<?php echo htmlspecialchars(isset($user['nombre_empresa']) ? $user['nombre_empresa'] : ''); ?>">
                </div>
                <div class="form-group">
                    <label for="logo_empresa">Logo de la Empresa</label>
                    <input type="file" id="logo_empresa" name="logo_empresa" class="form-control">
                    <?php if (isset($user['logo_empresa']) && $user['logo_empresa']): ?>
                        <img src="../uploads/perfiles/<?php echo htmlspecialchars($user['logo_empresa']); ?>" alt="Logo de la empresa" width="100">
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="form-group">
                    <label for="descripcion_auditor">Descripción</label>
                    <textarea id="descripcion_auditor" name="descripcion_auditor" class="form-control"><?php echo htmlspecialchars(isset($user['descripcion_auditor']) ? $user['descripcion_auditor'] : ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="experiencia_auditor">Experiencia</label>
                    <textarea id="experiencia_auditor" name="experiencia_auditor" class="form-control"><?php echo htmlspecialchars(isset($user['experiencia_auditor']) ? $user['experiencia_auditor'] : ''); ?></textarea>
                </div>
            <?php endif; ?>

            <div id="telefonos-container">
                <h4>Teléfonos</h4>
                <?php foreach ($telefonos as $index => $telefono): ?>
                    <div class="form-group">
                        <label for="telefono_${newIndex}">Teléfono ${newIndex + 1}</label>
                        <input type="text" id="telefono_${newIndex}" name="telefonos[]" class="form-control" value="<?php echo htmlspecialchars($telefono['telefono']); ?>">
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-secondary" onclick="addTelefono()">Añadir Teléfono</button>

            <br><br>
            <button type="submit" class="btn btn-primary">Guardar Cambios</button>
            <a href="mi_perfil.php" class="btn btn-secondary">Cancelar</a>
        </form>
    </main>
    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
