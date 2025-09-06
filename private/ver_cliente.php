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

$cliente_id = $_GET['id'] ?? null;

if (!$cliente_id) {
    header("location: mis_clientes.php");
    exit;
}

$cliente = null;
$contactos = [];

// Obtener datos del cliente
$sql_cliente = "SELECT id, nombre, email, persona_contacto, telefono, estado_cliente FROM usuarios WHERE id = ? AND rol_id = 1";
if ($stmt_cliente = $conn->prepare($sql_cliente)) {
    $stmt_cliente->bind_param("i", $cliente_id);
    $stmt_cliente->execute();
    $result_cliente = $stmt_cliente->get_result();
    $cliente = $result_cliente->fetch_assoc();
    $stmt_cliente->close();
}

// Obtener contactos del cliente
$sql_contactos = "SELECT cc.id, cc.nombre_contacto, cc.email_contacto, r.nombre AS rol_nombre, a.nombre_proyecto
                  FROM clientes_contactos cc
                  LEFT JOIN auditorias a ON cc.auditoria_id = a.id
                  LEFT JOIN roles r ON cc.rol_id = r.id
                  WHERE cc.cliente_id = ?";
if ($stmt_contactos = $conn->prepare($sql_contactos)) {
    $stmt_contactos->bind_param("i", $cliente_id);
    $stmt_contactos->execute();
    $result_contactos = $stmt_contactos->get_result();
    while ($row = $result_contactos->fetch_assoc()) {
        $contactos[] = $row;
    }
    $stmt_contactos->close();
}

$auditorias = [];
// Obtener auditorías del cliente
$sql_auditorias = "SELECT id, nombre_proyecto, fecha_solicitud, fecha_finalizacion, estado
                   FROM auditorias
                   WHERE cliente_id = ?
                   ORDER BY fecha_solicitud DESC";
if ($stmt_auditorias = $conn->prepare($sql_auditorias)) {
    $stmt_auditorias->bind_param("i", $cliente_id);
    $stmt_auditorias->execute();
    $result_auditorias = $stmt_auditorias->get_result();
    while ($row = $result_auditorias->fetch_assoc()) {
        $auditorias[] = $row;
    }
    $stmt_auditorias->close();
}

$conn->close();

if (!$cliente) {
    echo "<div class=\"alert alert-danger\" role=\"alert\">Cliente no encontrado.</div>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles del Cliente: <?php echo htmlspecialchars($cliente['nombre']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Detalles del Cliente: <?php echo htmlspecialchars($cliente['nombre']); ?></h2>

        <?php
        if (isset($_GET['success_message'])) {
            echo '<div class="alert alert-success" role="alert">' . htmlspecialchars($_GET['success_message']) . '</div>';
        }
        if (isset($_GET['error_message'])) {
            echo '<div class="alert alert-danger" role="alert">' . htmlspecialchars($_GET['error_message']) . '</div>';
        }
        ?>

        <div class="card mb-4">
            <div class="card-header">
                Información General
            </div>
            <div class="card-body">
                <p><strong>Nombre de la Empresa:</strong> <?php echo htmlspecialchars($cliente['nombre']); ?></p>
                <p><strong>Correo Electrónico:</strong> <?php echo htmlspecialchars($cliente['email']); ?></p>
                <p><strong>Persona de Contacto Principal:</strong> <?php echo htmlspecialchars($cliente['persona_contacto'] ?: 'N/A'); ?></p>
                <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($cliente['telefono'] ?: 'N/A'); ?></p>
                <p><strong>Estado:</strong> <?php echo htmlspecialchars($cliente['estado_cliente']); ?></p>
            </div>
        </div>

        <h3 class="mb-3">Personas de Contacto Adicionales</h3>
        <?php if (empty($contactos)): ?>
            <div class="alert alert-info" role="alert">
                No hay personas de contacto adicionales registradas para este cliente.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Correo Electrónico</th>
                            <th>Rol en la Auditoría</th>
                            <th>Auditoría asociada</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($contactos as $contacto): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($contacto['nombre_contacto']); ?></td>
                                <td><?php echo htmlspecialchars($contacto['email_contacto'] ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($contacto['rol_nombre'] ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($contacto['nombre_proyecto'] ?: 'N/A'); ?></td>
                                <td>
                                    <a href="ver_contacto.php?id=<?php echo $contacto['id']; ?>" class="btn btn-info btn-sm" title="Consultar">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="editar_contacto.php?id=<?php echo $contacto['id']; ?>&cliente_id=<?php echo $cliente['id']; ?>" class="btn btn-primary btn-sm" title="Editar">
                                        <i class="fas fa-pen-to-square"></i>
                                    </a>
                                    <a href="eliminar_contacto.php?id=<?php echo $contacto['id']; ?>&cliente_id=<?php echo $cliente['id']; ?>" class="btn btn-danger btn-sm" title="Eliminar" onclick="return confirm('¿Está seguro de que desea eliminar este contacto?');">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <h3 class="mb-3">Auditorías del Cliente</h3>
        <?php if (empty($auditorias)): ?>
            <div class="alert alert-info" role="alert">
                No hay auditorías registradas para este cliente.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Nombre del Proyecto</th>
                            <th>Fecha de Solicitud</th>
                            <th>Fecha de Finalización</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($auditorias as $auditoria): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></td>
                                <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($auditoria['fecha_solicitud']))); ?></td>
                                <td><?php echo htmlspecialchars($auditoria['fecha_finalizacion'] ? date('d/m/Y', strtotime($auditoria['fecha_finalizacion'])) : 'N/A'); ?></td>
                                <td>
                                    <?php
                                    $estado_auditoria = $auditoria['estado'];
                                    $es_activa = in_array($estado_auditoria, ['Pendiente', 'En Proceso', 'Revisión']);
                                    echo $es_activa ? '<span class="badge bg-success">Activa</span>' : '<span class="badge bg-secondary">Inactiva</span>';
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="mt-3">
            <a href="editar_cliente.php?id=<?php echo $cliente['id']; ?>" class="btn btn-primary">Modificar Cliente</a>
            <a href="agregar_contacto.php?cliente_id=<?php echo $cliente['id']; ?>" class="btn btn-success">Agregar Contacto</a>
            <a href="eliminar_cliente.php?id=<?php echo $cliente['id']; ?>" class="btn btn-danger" onclick="return confirm('¿Estás seguro de que deseas eliminar este cliente? Esta acción es irreversible y solo es posible si el cliente no tiene auditorías asociadas.');">Eliminar Cliente</a>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
