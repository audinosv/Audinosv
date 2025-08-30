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
        <div class="profile-info">
            <div class="form-group">
                <label>Nombre:</label>
                <p><?php echo htmlspecialchars($user['nombre']); ?></p>
            </div>
            <div class="form-group">
                <label>Apellidos:</label>
                <p><?php echo htmlspecialchars(isset($user['apellidos']) ? $user['apellidos'] : 'No especificado'); ?></p>
            </div>
            <div class="form-group">
                <label>Email:</label>
                <p><?php echo htmlspecialchars($user['email']); ?></p>
            </div>
            <div class="form-group">
                <label>Imagen de Perfil:</label>
                <?php if (isset($user['foto_perfil']) && $user['foto_perfil']): ?>
                    <img src="../uploads/perfiles/<?php echo htmlspecialchars($user['foto_perfil']); ?>" alt="Imagen de perfil" width="100">
                <?php else: ?>
                    <p>No hay imagen de perfil.</p>
                <?php endif; ?>
            </div>

            <?php if ($user_rol === 'cliente'): ?>
                <div class="form-group">
                    <label>Nombre de la Empresa:</label>
                    <?php if (isset($user['nombre_empresa']) && $user['nombre_empresa']): ?>
                        <p><?php echo htmlspecialchars($user['nombre_empresa']); ?></p>
                    <?php else: ?>
                        <p>No especificado.</p>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label>Logo de la Empresa:</label>
                    <?php if (isset($user['logo_empresa']) && $user['logo_empresa']): ?>
                        <img src="../uploads/perfiles/<?php echo htmlspecialchars($user['logo_empresa']); ?>" alt="Logo de la empresa" width="100">
                    <?php else: ?>
                        <p>No hay logo de empresa.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="form-group">
                    <label>Descripción:</label>
                    <?php if (isset($user['descripcion_auditor']) && $user['descripcion_auditor']): ?>
                        <p><?php echo nl2br(htmlspecialchars($user['descripcion_auditor'])); ?></p>
                    <?php else: ?>
                        <p>No especificado.</p>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label>Experiencia:</label>
                    <?php if (isset($user['experiencia_auditor']) && $user['experiencia_auditor']): ?>
                        <p><?php echo nl2br(htmlspecialchars($user['experiencia_auditor'])); ?></p>
                    <?php else: ?>
                        <p>No especificado.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label>Fecha de Creación:</label>
                <p><?php echo htmlspecialchars(isset($user['fecha_creacion']) ? $user['fecha_creacion'] : 'No disponible'); ?></p>
            </div>
        </div>
        <a href="editar_perfil.php" class="btn btn-primary">Modificar Perfil</a>
    </main>
    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
