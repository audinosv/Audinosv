<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario ha iniciado sesión y es un cliente
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol_id"] != 1) {
    header("location: login.php");
    exit;
}

$cliente_id = $_SESSION['id'];
$auditorias = [];
$filter_status = $_GET['status'] ?? 'all'; // Obtener el estado del filtro, por defecto 'all'

// Obtener las auditorías asociadas a este cliente
$sql = "SELECT id, nombre_proyecto, estado_auditoria, fecha_solicitud FROM auditorias WHERE cliente_id = ?";
$params = ['i', $cliente_id];

if ($filter_status !== 'all') {
    $sql .= " AND estado_auditoria = ?";
    $params[0] .= 's';
    $params[] = $filter_status;
}

$sql .= " ORDER BY fecha_solicitud DESC";

if ($stmt = $conn->prepare($sql)) {
    // Construir los parámetros dinámicamente
    $types = array_shift($params);
    $bind_names = [];
    for ($i = 0; $i < count($params); $i++) {
        $bind_name = 'bind' . $i;
        $bind_name = $params[$i];
        $bind_names[] = &$bind_name;
    }
    call_user_func_array([$stmt, 'bind_param'], array_merge([$types], $bind_names));

    $stmt_execute_result = $stmt->execute();
    if ($stmt_execute_result) {
        $result = $stmt->get_result();
        $auditorias = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        // Manejar error de ejecución de la consulta
        error_log("Error al ejecutar la consulta de auditorías para el cliente: " . $stmt->error);
    }
    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Auditorías - Cliente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main class="container my-5">
        <h2 class="mb-4">Mis Auditorías</h2>

        <div class="mb-3">
            <label for="filterStatus" class="form-label">Filtrar por Estado:</label>
            <select class="form-select" id="filterStatus" onchange="window.location.href = 'cliente_ver_auditorias.php?status=' + this.value;">
                <option value="all" <?php echo ($filter_status == 'all') ? 'selected' : ''; ?>>Todos</option>
                <option value="Pendiente" <?php echo ($filter_status == 'Pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                <option value="En Proceso" <?php echo ($filter_status == 'En Proceso') ? 'selected' : ''; ?>>En Proceso</option>
                <option value="Revisión" <?php echo ($filter_status == 'Revisión') ? 'selected' : ''; ?>>Revisión</option>
                <option value="Completada" <?php echo ($filter_status == 'Completada') ? 'selected' : ''; ?>>Completada</option>
                <option value="Cancelada" <?php echo ($filter_status == 'Cancelada') ? 'selected' : ''; ?>>Cancelada</option>
            </select>
        </div>

        <?php if (empty($auditorias)): ?>
            <div class="alert alert-info" role="alert">
                No tienes auditorías asignadas en este momento.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Nombre del Proyecto</th>
                            <th>Estado</th>
                            <th>Fecha de Solicitud</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($auditorias as $auditoria): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></td>
                                <td><?php echo htmlspecialchars($auditoria['estado_auditoria']); ?></td>
                                <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($auditoria['fecha_solicitud']))); ?></td>
                                <td>
                                    <a href="cliente_ver_detalle_auditoria.php?id=<?php echo $auditoria['id']; ?>" class="btn btn-info btn-sm">
                                        <i class="fas fa-eye"></i> Ver Detalles
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
