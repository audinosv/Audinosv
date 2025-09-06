<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: ../public/login.php");
    exit;
}

require_once '../config/database.php';

$user_id = $_SESSION['user_id'];
$rol_nombre = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'Desconocido';
$user_rol = $rol_nombre;

// Inicializar variables para el dashboard del cliente
$total_auditorias = 0;
$total_hallazgos = 0;
$auditorias_por_estado = [];
$hallazgos_por_severidad = [];
$ultimas_auditorias = [];
$conformidad_promedio = 0;

// Si el usuario es un cliente, obtener los datos para su dashboard
if ($rol_nombre === 'cliente') {
    // Comprobar si su único rol secundario es 'programador'
    $sql_roles = "SELECT DISTINCT rol_secundario FROM auditoria_usuarios WHERE usuario_id = ?";
    if ($stmt_roles = $conn->prepare($sql_roles)) {
        $stmt_roles->bind_param("i", $user_id);
        $stmt_roles->execute();
        $result_roles = $stmt_roles->get_result();
        $roles_secundarios = [];
        while ($row = $result_roles->fetch_assoc()) {
            $roles_secundarios[] = $row['rol_secundario'];
        }
        $stmt_roles->close();

        if (count($roles_secundarios) === 1 && $roles_secundarios[0] === 'programador') {
            header("Location: programador_auditorias.php");
            $conn->close();
            exit;
        }
    }

    // Total de Mis Auditorías
    $stmt = $conn->prepare("SELECT COUNT(*) FROM auditorias WHERE cliente_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($total_auditorias);
    $stmt->fetch();
    $stmt->close();

    // Total de Mis Hallazgos
    $stmt = $conn->prepare("SELECT COUNT(h.id) FROM auditoria_hallazgos h JOIN auditorias a ON h.auditoria_id = a.id WHERE a.cliente_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($total_hallazgos);
    $stmt->fetch();
    $stmt->close();

    // Auditorías por Estado
    $stmt = $conn->prepare("SELECT estado_auditoria, COUNT(*) as count FROM auditorias WHERE cliente_id = ? GROUP BY estado_auditoria");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $auditorias_por_estado[$row['estado_auditoria']] = $row['count'];
    }
    $stmt->close();

    // Hallazgos por Severidad
    $stmt = $conn->prepare("SELECT h.severidad, COUNT(h.id) as count FROM auditoria_hallazgos h JOIN auditorias a ON h.auditoria_id = a.id WHERE a.cliente_id = ? GROUP BY h.severidad");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $hallazgos_por_severidad[$row['severidad']] = $row['count'];
    }
    $stmt->close();
    
    // Conformidad Promedio
    $stmt = $conn->prepare("SELECT AVG(porcentaje_conformidad) as avg_conformidad FROM auditorias WHERE cliente_id = ? AND porcentaje_conformidad IS NOT NULL AND estado_auditoria = 'Completada'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($conformidad_promedio);
    $stmt->fetch();
    $stmt->close();
    $conformidad_promedio = $conformidad_promedio ? round($conformidad_promedio, 2) : 0;

    // Últimas 5 auditorías
    $stmt = $conn->prepare("SELECT nombre_proyecto, estado_auditoria, fecha_solicitud FROM auditorias WHERE cliente_id = ? ORDER BY fecha_solicitud DESC LIMIT 5");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $ultimas_auditorias = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Obtener notificaciones no leídas (esto se puede quedar aquí)
$notificaciones = [];
$sql_notif = "SELECT id, mensaje, enlace FROM notificaciones WHERE usuario_id = ? AND leida = 0 ORDER BY fecha_creacion DESC";
if ($stmt_notif = $conn->prepare($sql_notif)) {
    $stmt_notif->bind_param("i", $user_id);
    $stmt_notif->execute();
    $result_notif = $stmt_notif->get_result();
    $notificaciones = $result_notif->fetch_all(MYSQLI_ASSOC);
    $stmt_notif->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="container my-5">
        <h2 class="mb-4">Bienvenido, <?php echo htmlspecialchars($_SESSION["nombre"]); ?>!</h2>
        
        <?php if (!empty($notificaciones)): ?>
            <div class="alert alert-info" role="alert">
                <h4 class="alert-heading">Notificaciones Pendientes</h4>
                <ul class="list-unstyled mb-0">
                    <?php foreach ($notificaciones as $notif): ?>
                        <li><i class="fas fa-bell me-2"></i> <a href="<?php echo htmlspecialchars($notif['enlace']); ?>" class="alert-link"><?php echo htmlspecialchars($notif['mensaje']); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <div class="mt-4">
            <?php
            switch ($rol_nombre) {
                case 'cliente': // Dashboard para el Cliente
                    ?>
                    <div class="row g-4">
                        <!-- KPIs Principales -->
                        <div class="col-md-4">
                            <div class="card text-center h-100">
                                <div class="card-body">
                                    <h5 class="card-title"><i class="fas fa-tasks me-2"></i>Total de Mis Auditorías</h5>
                                    <p class="card-text display-4"><?php echo $total_auditorias; ?></p>
                                </div>
                                <div class="card-footer"><a href="cliente_ver_auditorias.php" class="btn btn-primary">Ver Todas</a></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-center h-100">
                                <div class="card-body">
                                    <h5 class="card-title"><i class="fas fa-bug me-2"></i>Total de Mis Hallazgos</h5>
                                    <p class="card-text display-4"><?php echo $total_hallazgos; ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-center h-100">
                                <div class="card-body">
                                    <h5 class="card-title"><i class="fas fa-check-circle me-2"></i>Conformidad Promedio</h5>
                                    <p class="card-text display-4"><?php echo $conformidad_promedio; ?>%</p>
                                    <small class="text-muted">(Auditorías completadas)</small>
                                </div>
                            </div>
                        </div>

                        <!-- Estado de Auditorías -->
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-body">
                                    <h5 class="card-title">Estado de Mis Auditorías</h5>
                                    <?php if (!empty($auditorias_por_estado)): ?>
                                        <ul class="list-group list-group-flush">
                                            <?php foreach ($auditorias_por_estado as $estado => $count): ?>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <?php echo htmlspecialchars($estado); ?>
                                                    <span class="badge bg-primary rounded-pill"><?php echo $count; ?></span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <p class="text-center">No hay auditorías para mostrar.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Hallazgos por Severidad -->
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-body">
                                    <h5 class="card-title">Hallazgos por Severidad</h5>
                                    <?php if (!empty($hallazgos_por_severidad)): ?>
                                        <ul class="list-group list-group-flush">
                                            <?php 
                                            $severidad_colores = ['Crítica' => 'danger', 'Alta' => 'warning', 'Media' => 'info', 'Baja' => 'success'];
                                            foreach ($hallazgos_por_severidad as $severidad => $count): ?>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <?php echo htmlspecialchars($severidad); ?>
                                                    <span class="badge bg-<?php echo $severidad_colores[$severidad] ?? 'secondary'; ?> rounded-pill"><?php echo $count; ?></span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <p class="text-center">No se han reportado hallazgos.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Actividad Reciente -->
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">Actividad Reciente</h5>
                                    <p class="card-subtitle mb-2 text-muted">Últimas 5 auditorías iniciadas</p>
                                    <?php if (!empty($ultimas_auditorias)): ?>
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>Proyecto</th>
                                                        <th>Estado</th>
                                                        <th>Fecha de Solicitud</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($ultimas_auditorias as $auditoria): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></td>
                                                            <td><?php echo htmlspecialchars($auditoria['estado_auditoria']); ?></td>
                                                            <td><?php echo date("d/m/Y", strtotime($auditoria['fecha_solicitud'])); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-center">No hay actividad reciente.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php
                    break;
                case 'auditor':
                    echo "<p>Este es el panel del Auditor. Aquí podrás gestionar tus auditorías y clientes.</p>";
                    // Aquí se podría agregar un dashboard para el auditor en el futuro
                    break;
                case 'admin':
                    echo "<p>Este es el panel del Administrador. Aquí podrás gestionar usuarios y auditorías.</p>";
                    echo '<ul class="list-group list-group-flush">';
                    echo '<li class="list-group-item"><a href="admin_gestionar_usuarios.php" class="btn btn-warning">Gestionar Usuarios</a></li>';
                    echo '<li class="list-group-item"><a href="admin_gestionar_auditorias.php" class="btn btn-danger">Gestionar Auditorías</a></li>';
                    echo '</ul>';
                    break;
            }
            ?>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
