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

$auditor_id = $_SESSION['user_id'];
$clientes = [];

// Parámetros de ordenación
$sort_by = $_GET['sort_by'] ?? 'nombre_cliente'; // Columna por defecto
$sort_order = $_GET['sort_order'] ?? 'ASC'; // Orden por defecto

// Parámetro para mostrar clientes ocultos
$show_hidden = isset($_GET['show_hidden']) && $_GET['show_hidden'] == 'true';

// Validar parámetros de ordenación para evitar inyección SQL
$allowed_sort_by = ['nombre_cliente', 'estado_para_auditor'];
if (!in_array($sort_by, $allowed_sort_by)) {
    $sort_by = 'nombre_cliente';
}

$allowed_sort_order = ['ASC', 'DESC'];
if (!in_array(strtoupper($sort_order), $allowed_sort_order)) {
    $sort_order = 'ASC';
}

// Condición para filtrar clientes activos/inactivos
$estado_filter = " AND u.estado_cliente = 'activo'";
if ($show_hidden) {
    $estado_filter = ""; // Mostrar todos los clientes, incluyendo inactivos
}

// Consulta para obtener los clientes asociados al auditor y el número de auditorías contratadas
$sql = "SELECT
            u.id AS cliente_id,
            u.nombre AS nombre_cliente,
            u.persona_contacto,
            u.email,
            u.telefono,
            u.estado_cliente,
            COUNT(a.id) AS total_auditorias,
            MAX(CASE WHEN a.estado NOT IN ('Completada', 'Cancelada') THEN 1 ELSE 0 END) AS tiene_auditorias_activas,
            MAX(CASE WHEN a.estado IN ('Completada', 'Cancelada') THEN a.fecha_finalizacion ELSE NULL END) AS ultima_fecha_finalizacion
        FROM
            usuarios u
        LEFT JOIN
            auditorias a ON u.id = a.cliente_id
        WHERE
            u.creador_id = ? AND u.rol_id = 1" . $estado_filter . "
        GROUP BY
            u.id, u.nombre, u.persona_contacto, u.email, u.telefono, u.estado_cliente
        ORDER BY
            " . $sort_by . " " . $sort_order;

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $auditor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        // Calcular el estado del cliente para este auditor
        $estado_para_auditor = 'Inactivo';
        if ($row['tiene_auditorias_activas'] == 1) {
            $estado_para_auditor = 'Activo';
        } else if ($row['ultima_fecha_finalizacion']) {
            $fecha_finalizacion_dt = new DateTime($row['ultima_fecha_finalizacion']);
            $seis_meses_atras = new DateTime();
            $seis_meses_atras->modify('-6 months');

            if ($fecha_finalizacion_dt >= $seis_meses_atras) {
                $estado_para_auditor = 'Activo';
            }
        }
        $row['estado_para_auditor'] = $estado_para_auditor;
        $clientes[] = $row;
    }
    $stmt->close();
}

// Verificar si hay clientes ocultos para mostrar el botón
$has_hidden_clients = false;
$sql_check_hidden = "SELECT COUNT(u.id) FROM usuarios u WHERE u.creador_id = ? AND u.rol_id = 1 AND u.estado_cliente = 'inactivo'";
if ($stmt_check_hidden = $conn->prepare($sql_check_hidden)) {
    $stmt_check_hidden->bind_param("i", $auditor_id);
    $stmt_check_hidden->execute();
    $stmt_check_hidden->bind_result($count_hidden);
    $stmt_check_hidden->fetch();
    $stmt_check_hidden->close();
    if ($count_hidden > 0) {
        $has_hidden_clients = true;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Clientes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Mis Clientes</h2>

        <?php
        // Función para generar el enlace de ordenación
        function sort_link($column, $current_sort_by, $current_sort_order) {
            $new_sort_order = ($current_sort_by == $column && $current_sort_order == 'ASC') ? 'DESC' : 'ASC';
            $icon = ($current_sort_by == $column) ? ($current_sort_order == 'ASC' ? ' <i class="fas fa-sort-up"></i>' : ' <i class="fas fa-sort-down"></i>') : ' <i class="fas fa-sort"></i>';
            return '<a href="?sort_by=' . $column . '&sort_order=' . $new_sort_order . '">' . ($column == 'nombre_cliente' ? 'Nombre' : 'Estado') . $icon . '</a>';
        }
        ?>

        <?php
        if (isset($_SESSION['client_creation_success'])) {
            echo '<div class="alert alert-success" role="alert">' . $_SESSION['client_creation_success'] . '</div>';
            unset($_SESSION['client_creation_success']); // Limpiar el mensaje después de mostrarlo
        }
        if (isset($_GET['success_message'])) {
            echo '<div class="alert alert-success" role="alert">' . htmlspecialchars($_GET['success_message']) . '</div>';
        }
        if (isset($_GET['error_message'])) {
            echo '<div class="alert alert-danger" role="alert">' . htmlspecialchars($_GET['error_message']) . '</div>';
        }
        ?>

        <?php if (empty($clientes)): ?>
            <div class="alert alert-info" role="alert">
                No tienes clientes asociados a tus auditorías aún.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th><?php echo sort_link('nombre_cliente', $sort_by, $sort_order); ?></th>
                            <th>Persona de Contacto</th>
                            <th>Correo Electrónico</th>
                            <th>Teléfono</th>
                            <th><?php echo sort_link('estado_para_auditor', $sort_by, $sort_order); ?></th>
                            <th>Auditorías Contratadas</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clientes as $cliente): ?>
                            <tr>
                                <td><a href="ver_cliente.php?id=<?php echo $cliente['cliente_id']; ?>"><?php echo htmlspecialchars($cliente['nombre_cliente']); ?></a></td>
                                <td><?php echo htmlspecialchars($cliente['persona_contacto'] ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($cliente['email']); ?></td>
                                <td><?php echo htmlspecialchars($cliente['telefono'] ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($cliente['estado_para_auditor']); ?></td>
                                <td><?php echo htmlspecialchars($cliente['total_auditorias']); ?></td>
                                <td>
                                    <a href="editar_cliente.php?id=<?php echo $cliente['cliente_id']; ?>" class="btn btn-sm btn-primary" title="Editar Cliente <?php echo htmlspecialchars($cliente['nombre_cliente']); ?>">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($cliente['estado_para_auditor'] == 'Inactivo'): ?>
                                        <a href="ocultar_cliente.php?id=<?php echo $cliente['cliente_id']; ?>" class="btn btn-sm btn-danger" title="Ocultar Cliente <?php echo htmlspecialchars($cliente['nombre_cliente']); ?>">
                                            <i class="fas fa-eye-slash"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="mt-3">
            <a href="crear_cliente.php" class="btn btn-success">Crear Nuevo Cliente</a>
            <?php if ($has_hidden_clients && !$show_hidden): ?>
                <a href="mis_clientes.php?show_hidden=true" class="btn btn-info">Mostrar Clientes Ocultos</a>
            <?php elseif ($show_hidden): ?>
                <a href="mis_clientes.php" class="btn btn-info">Ocultar Clientes Inactivos</a>
            <?php endif; ?>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
