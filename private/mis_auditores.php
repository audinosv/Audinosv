

<?php
session_start();

// Debugging: Log session variables
error_log("mis_auditores.php: Session ID: " . session_id());
error_log("mis_auditores.php: SESSION user_id: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'NOT SET'));
error_log("mis_auditores.php: SESSION rol: " . (isset($_SESSION['rol']) ? $_SESSION['rol'] : 'NOT SET'));

if (!isset($_SESSION['user_id']) || $_SESSION['rol'] !== 'cliente') {
    header('Location: ../public/login.php');
    exit();
}

$user_rol = $_SESSION['rol']; // Definir $user_rol para header_private.php

require_once '../config/database.php';

$user_id = $_SESSION['user_id'];
$auditores_asignados = []; // Renombrado para mayor claridad
$todos_auditores = []; // Nueva variable para todos los auditores

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Obtener todas las auditorías donde el usuario actual es el cliente
    $stmt_auditorias = $pdo->prepare("
        SELECT
            a.id AS auditoria_id,
            a.nombre_proyecto,
            a.estado AS estado_auditoria,
            au.usuario_id AS auditor_id
        FROM
            auditorias a
        JOIN
            auditoria_usuarios au ON a.id = au.auditoria_id
        WHERE
            a.cliente_id = :user_id AND au.rol_secundario = 'auditor'
    ");
    $stmt_auditorias->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt_auditorias->execute();
    $auditorias_cliente = $stmt_auditorias->fetchAll(PDO::FETCH_ASSOC);

    foreach ($auditorias_cliente as $auditoria) {
        $auditor_id = $auditoria['auditor_id'];

        // Obtener el nombre del auditor
        if (!isset($auditores_asignados[$auditor_id])) {
            $stmt_auditor_nombre = $pdo->prepare("SELECT nombre FROM usuarios WHERE id = :auditor_id");
            $stmt_auditor_nombre->bindParam(':auditor_id', $auditor_id, PDO::PARAM_INT);
            $stmt_auditor_nombre->execute();
            $auditor_nombre = $stmt_auditor_nombre->fetchColumn();
            $auditores_asignados[$auditor_id] = [
                'nombre' => $auditor_nombre,
                'auditorias' => []
            ];
        }

        $auditores_asignados[$auditor_id]['auditorias'][] = [
            'id' => $auditoria['auditoria_id'],
            'nombre_proyecto' => $auditoria['nombre_proyecto'],
            'estado' => $auditoria['estado_auditoria']
        ];
    }

    // Obtener todos los usuarios con rol de auditor
    $stmt_todos_auditores = $pdo->prepare("SELECT id, nombre, email FROM usuarios WHERE rol_id = 2 ORDER BY nombre ASC");
    $stmt_todos_auditores->execute();
    $todos_auditores = $stmt_todos_auditores->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Auditores</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Mis Auditores Asignados</h2>

        <?php if (empty($auditores_asignados)): ?>
            <div class="alert alert-info" role="alert">
                No tienes auditores asignados o auditorías en curso.
            </div>
        <?php else: ?>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Nombre del Auditor</th>
                        <th>Auditorías Asignadas</th>
                        <th>Estado de Auditoría</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($auditores_asignados as $auditor_id => $data): ?>
                        <?php foreach ($data['auditorias'] as $auditoria): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($data['nombre']); ?></td>
                                <td><a href="ver_auditoria.php?id=<?php echo $auditoria['id']; ?>"><?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></a></td>
                                <td><?php echo htmlspecialchars($auditoria['estado']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <h2 class="mb-4 mt-5">Auditores Disponibles en la Plataforma</h2>

        <?php if (empty($todos_auditores)): ?>
            <div class="alert alert-info" role="alert">
                No hay auditores registrados en la plataforma.
            </div>
        <?php else: ?>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($todos_auditores as $auditor): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($auditor['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($auditor['email']); ?></td>
                            <td>
                                <!-- Aquí podrías añadir acciones como "Contactar" o "Ver Perfil" -->
                                <a href="#" class="btn btn-sm btn-info" title="Contactar a <?php echo htmlspecialchars($auditor['nombre']); ?>">Contactar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>

    <?php require_once '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>