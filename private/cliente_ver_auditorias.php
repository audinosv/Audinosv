<?php
session_start();
require_once '../config/database.php';

// Proteger la página: verificar que el usuario ha iniciado sesión y es un cliente
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'cliente') {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol']; // Definir $user_rol para header_private.php

// Obtener las auditorías del cliente actual
$cliente_id = $_SESSION['user_id'];
$auditorias = [];

// Consulta para obtener las auditorías y el nombre del auditor creador
$sql = "SELECT a.id, a.nombre_proyecto, a.tipo_auditoria, a.fecha_solicitud, a.acuerdo_estado, u.nombre AS auditor_nombre 
        FROM auditorias a 
        JOIN usuarios u ON a.creador_id = u.id 
        WHERE a.cliente_id = ? 
        ORDER BY a.fecha_solicitud DESC";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $cliente_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $auditorias = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Auditorías Contratadas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Mis Auditorías Contratadas</h2>
        <a href="dashboard.php" class="btn btn-secondary mb-3">Volver al Dashboard</a>

        <?php if (empty($auditorias)): ?>
            <div class="alert alert-info" role="alert">
                Aún no tienes ninguna auditoría contratada.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th scope="col">Nombre del Proyecto</th>
                            <th scope="col">Tipo</th>
                            <th scope="col">Fecha de Solicitud</th>
                            <th scope="col">Auditor a Cargo</th>
                            <th scope="col">Estado del Acuerdo</th>
                            <th scope="col">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($auditorias as $auditoria): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></td>
                                <td><?php echo htmlspecialchars($auditoria['tipo_auditoria']); ?></td>
                                <td><?php echo date("d/m/Y", strtotime($auditoria['fecha_solicitud'])); ?></td>
                                <td><?php echo htmlspecialchars($auditoria['auditor_nombre']); ?></td>
                                <td>
                                    <?php 
                                        $estado = $auditoria['acuerdo_estado'];
                                        $badge_class = '';
                                        switch ($estado) {
                                            case 'pendiente':
                                            case 'modificado':
                                                $badge_class = 'bg-warning text-dark';
                                                $texto = 'Pendiente de Revisión';
                                                break;
                                            case 'aceptado':
                                                $badge_class = 'bg-success';
                                                $texto = 'Aceptado';
                                                break;
                                            case 'rechazado':
                                                $badge_class = 'bg-danger';
                                                $texto = 'Rechazado';
                                                break;
                                            default:
                                                $badge_class = 'bg-secondary';
                                                $texto = ucfirst($estado);
                                                break;
                                        }
                                        echo "<span class=\"badge {$badge_class}\">{$texto}</span>";
                                    ?>
                                </td>
                                <td>
                                    <?php if ($estado === 'pendiente' || $estado === 'modificado'): ?>
                                        <a href="cliente_revisar_acuerdo.php?id=<?php echo $auditoria['id']; ?>" class="btn btn-sm btn-primary">Revisar Acuerdo</a>
                                    <?php else: ?>
                                        <a href="cliente_ver_detalle_auditoria.php?id=<?php echo $auditoria['id']; ?>" class="btn btn-sm btn-info">Ver Detalles</a>
                                        <a href="cliente_dashboard_auditoria.php?id=<?php echo $auditoria['id']; ?>" class="btn btn-sm btn-success">Dashboard</a>
                                    <?php endif; ?>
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