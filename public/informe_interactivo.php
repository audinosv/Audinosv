<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario ha iniciado sesión y tiene permiso
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || ($_SESSION["rol_id"] != 1 && $_SESSION["rol_id"] != 2)) {
    header("location: login.php");
    exit;
}

$user_id = $_SESSION['id'];
$rol_id = $_SESSION['rol_id'];
$auditoria_id = $_GET['id'] ?? 0;
$auditoria = null;
$error_message = '';

if (empty($auditoria_id) || !is_numeric($auditoria_id)) {
    $error_message = "ID de auditoría no válido.";
} else {
    // Obtener detalles de la auditoría y verificar permisos
    $sql_auditoria = "SELECT a.*, u.nombre as nombre_cliente 
                      FROM auditorias a 
                      JOIN usuarios u ON a.cliente_id = u.id 
                      WHERE a.id = ? ";
    
    if ($rol_id == 2) { // Auditor
        $sql_auditoria .= "AND a.creador_id = ?";
    } elseif ($rol_id == 1) { // Cliente
        $sql_auditoria .= "AND a.cliente_id = ?";
    }

    if ($stmt_auditoria = $conn->prepare($sql_auditoria)) {
        if ($rol_id == 2 || $rol_id == 1) {
            $stmt_auditoria->bind_param("ii", $auditoria_id, $user_id);
        } else {
            $stmt_auditoria->bind_param("i", $auditoria_id);
        }
        
        $stmt_auditoria->execute();
        $result_auditoria = $stmt_auditoria->get_result();
        if ($result_auditoria->num_rows == 1) {
            $auditoria = $result_auditoria->fetch_assoc();
        } else {
            $error_message = "Auditoría no encontrada o no tiene permiso para acceder a ella.";
        }
        $stmt_auditoria->close();
    } else {
        $error_message = "Error al preparar la consulta de auditoría.";
    }
}

$stats_resultados = ['Cumple' => 0, 'No Cumple' => 0, 'No Aplica' => 0];
$stats_hallazgos = ['Crítica' => 0, 'Alta' => 0, 'Media' => 0, 'Baja' => 0];
$total_puntos_control = 0;
$hallazgos = [];
$mensajes = [];

if ($auditoria) {
    // Obtener estadísticas de resultados
    $sql_resultados = "SELECT resultado, COUNT(id) as count FROM auditoria_resultados WHERE auditoria_id = ? GROUP BY resultado";
    if ($stmt_resultados = $conn->prepare($sql_resultados)) {
        $stmt_resultados->bind_param("i", $auditoria_id);
        $stmt_resultados->execute();
        $result_resultados = $stmt_resultados->get_result();
        while ($row = $result_resultados->fetch_assoc()) {
            if (isset($stats_resultados[$row['resultado']])) {
                $stats_resultados[$row['resultado']] = (int)$row['count'];
            }
        }
        $stmt_resultados->close();
    }

    // Obtener estadísticas de hallazgos
    $sql_hallazgos_stats = "SELECT prioridad, COUNT(id) as count FROM auditoria_hallazgos WHERE auditoria_id = ? GROUP BY prioridad";
    if ($stmt_hallazgos_stats = $conn->prepare($sql_hallazgos_stats)) {
        $stmt_hallazgos_stats->bind_param("i", $auditoria_id);
        $stmt_hallazgos_stats->execute();
        $result_hallazgos_stats = $stmt_hallazgos_stats->get_result();
        while ($row = $result_hallazgos_stats->fetch_assoc()) {
            if (isset($stats_hallazgos[$row['prioridad']])) {
                $stats_hallazgos[$row['prioridad']] = (int)$row['count'];
            }
        }
        $stmt_hallazgos_stats->close();
    }

    // Total de puntos de control de la normativa
    $sql_total_pc = "SELECT COUNT(id) as total FROM normativa_puntos_control WHERE normativa_nombre = ?";
    if ($stmt_total_pc = $conn->prepare($sql_total_pc)) {
        $stmt_total_pc->bind_param("s", $auditoria['normativa']);
        $stmt_total_pc->execute();
        $total_pc = $stmt_total_pc->get_result()->fetch_assoc()['total'] ?? 0;
        $stmt_total_pc->close();
    }

    // Obtener hallazgos detallados
    $sql_hallazgos = "SELECT ah.descripcion_hallazgo, ah.recomendacion, ah.prioridad, npc.punto_control_ref, am.descripcion_elemento as muestra_elemento
                      FROM auditoria_hallazgos ah
                      JOIN normativa_puntos_control npc ON ah.punto_control_id = npc.id
                      JOIN auditoria_muestra am ON ah.muestra_id = am.id
                      WHERE ah.auditoria_id = ?
                      ORDER BY FIELD(ah.prioridad, 'Crítica', 'Alta', 'Media', 'Baja'), ah.fecha_creacion ASC";
    if ($stmt_hallazgos = $conn->prepare($sql_hallazgos)) {
        $stmt_hallazgos->bind_param("i", $auditoria_id);
        $stmt_hallazgos->execute();
        $hallazgos = $stmt_hallazgos->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_hallazgos->close();
    }

    // Obtener mensajes
    $sql_mensajes = "SELECT m.*, u.nombre as remitente_nombre FROM mensajes_auditoria m JOIN usuarios u ON m.remitente_id = u.id WHERE m.auditoria_id = ? ORDER BY m.fecha_envio ASC";
    if ($stmt_mensajes = $conn->prepare($sql_mensajes)) {
        $stmt_mensajes->bind_param("i", $auditoria_id);
        $stmt_mensajes->execute();
        $result_mensajes = $stmt_mensajes->get_result();
        $mensajes = $result_mensajes->fetch_all(MYSQLI_ASSOC);
        $stmt_mensajes->close();
    }
}

$conn->close();

$porcentaje_conformidad = ($total_pc > 0 && ($stats_resultados['Cumple'] + $stats_resultados['No Cumple'] + $stats_resultados['No Aplica']) != $stats_resultados['No Aplica']) 
                            ? ($stats_resultados['Cumple'] / ($stats_resultados['Cumple'] + $stats_resultados['No Cumple'] + $stats_resultados['No Aplica'] - $stats_resultados['No Aplica'])) * 100 
                            : 0;

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informe Interactivo - <?php echo htmlspecialchars($auditoria['nombre_proyecto'] ?? 'Auditoría'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/custom.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main class="container my-5">
        <?php if ($error_message): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
            <a href="<?php echo ($rol_id == 1) ? 'cliente_ver_auditorias.php' : '../private/ver_auditorias.php'; ?>" class="btn btn-secondary">Volver</a>
        <?php elseif ($auditoria): ?>
            <h2 class="mb-4">Informe Interactivo: <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></h2>

            <div class="card mb-4">
                <div class="card-header bg-primary text-white">Información General</div>
                <div class="card-body">
                    <p><strong>Tipo de Auditoría:</strong> <?php echo htmlspecialchars($auditoria['tipo_auditoria']); ?></p>
                    <p><strong>Estado:</strong> <?php echo htmlspecialchars($auditoria['estado_auditoria']); ?></p>
                    <p><strong>Normativa:</strong> <?php echo htmlspecialchars($auditoria['normativa']); ?></p>
                    <p><strong>Fecha de Solicitud:</strong> <?php echo htmlspecialchars(date('d/m/Y', strtotime($auditoria['fecha_solicitud']))); ?></p>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-success text-white">Resumen de Resultados</div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Porcentaje de Conformidad:</strong> <?php echo round($porcentaje_conformidad, 2); ?>%</p>
                            <canvas id="chartResultados"></canvas>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Hallazgos por Prioridad:</strong></p>
                            <canvas id="chartHallazgos"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-danger text-white">No Conformidades (Hallazgos)</div>
                <div class="card-body">
                    <?php if (empty($hallazgos)): ?>
                        <p>No se han registrado no conformidades para esta auditoría.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Prioridad</th>
                                        <th>Punto de Control</th>
                                        <th>Elemento de Muestra</th>
                                        <th>Descripción</th>
                                        <th>Recomendación</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($hallazgos as $hallazgo): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($hallazgo['prioridad']); ?></td>
                                            <td><?php echo htmlspecialchars($hallazgo['punto_control_ref']); ?></td>
                                            <td><?php echo htmlspecialchars($hallazgo['muestra_elemento']); ?></td>
                                            <td><?php echo nl2br(htmlspecialchars($hallazgo['descripcion_hallazgo'])); ?></td>
                                            <td><?php echo nl2br(htmlspecialchars($hallazgo['recomendacion'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-info text-white">Comunicación</div>
                <div class="card-body" id="mensajes-container" style="height: 300px; overflow-y: auto;">
                    <?php if (empty($mensajes)): ?>
                        <p class="text-muted">No hay mensajes en esta auditoría.</p>
                    <?php else: ?>
                        <?php
                        // Organizar mensajes en hilos
                        $messageMap = [];
                        foreach ($mensajes as $msg) {
                            $messageMap[$msg['id']] = (object) $msg;
                            $messageMap[$msg['id']]->replies = [];
                        }

                        $rootMessages = [];
                        foreach ($messageMap as $msg) {
                            if ($msg->parent_message_id && isset($messageMap[$msg->parent_message_id])) {
                                $messageMap[$msg->parent_message_id]->replies[] = $msg;
                            } else {
                                $rootMessages[] = $msg;
                            }
                        }

                        // Función para renderizar mensajes recursivamente
                        function renderInteractiveMessage($msg, $current_user_id, $indent = 0) {
                            $is_current_user = ($msg->remitente_id == $current_user_id);
                            $message_class = $is_current_user ? 'text-end bg-light' : 'text-start';
                            $sender_name = $is_current_user ? 'Tú' : htmlspecialchars($msg->remitente_nombre);
                            $indent_style = 'margin-left: ' . ($indent * 20) . 'px;';
                            
                            echo '<div class="mb-2 ' . $message_class . ' p-2 rounded" style="' . $indent_style . '">';
                            echo '<p class="mb-1"><strong>' . $sender_name . '</strong> <small class="text-muted">(' . date('d/m/Y H:i', strtotime($msg->fecha_envio)) . ')</small></p>';
                            echo '<p class="mb-0">' . nl2br(htmlspecialchars($msg->mensaje)) . '</p>';
                            echo '</div>';

                            if (!empty($msg->replies)) {
                                foreach ($msg->replies as $reply) {
                                    renderInteractiveMessage($reply, $current_user_id, $indent + 1);
                                }
                            }
                        }

                        foreach ($rootMessages as $msg) {
                            renderInteractiveMessage($msg, $user_id);
                        }
                        ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="<?php echo ($rol_id == 1) ? 'cliente_ver_auditorias.php' : '../private/ver_auditorias.php'; ?>" class="btn btn-secondary">Volver</a>
            </div>
        <?php endif; ?>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const statsResultados = {
                Cumple: <?php echo $stats_resultados['Cumple']; ?>,
                'No Cumple': <?php echo $stats_resultados['No Cumple']; ?>,
                'No Aplica': <?php echo $stats_resultados['No Aplica']; ?>
            };
            const statsHallazgos = {
                Crítica: <?php echo $stats_hallazgos['Crítica']; ?>,
                Alta: <?php echo $stats_hallazgos['Alta']; ?>,
                Media: <?php echo $stats_hallazgos['Media']; ?>,
                Baja: <?php echo $stats_hallazgos['Baja']; ?>
            };
            const totalPuntosControl = <?php echo $total_pc; ?>;

            // Chart.js para resultados
            const ctxResultados = document.getElementById('chartResultados');
            if (ctxResultados) {
                const evaluados = statsResultados.Cumple + statsResultados['No Cumple'] + statsResultados['No Aplica'];
                const noEvaluados = totalPuntosControl - evaluados;

                new Chart(ctxResultados, {
                    type: 'doughnut',
                    data: {
                        labels: ['Cumple', 'No Cumple', 'No Aplica', 'Sin Evaluar'],
                        datasets: [{
                            data: [statsResultados.Cumple, statsResultados['No Cumple'], statsResultados['No Aplica'], noEvaluados],
                            backgroundColor: ['#2ecc71', '#e74c3c', '#95a5a6', '#ecf0f1'],
                            borderColor: ['#27ae60', '#c0392b', '#7f8c8d', '#bdc3c7'],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: { position: 'top' },
                            title: { display: true, text: 'Estado de Puntos de Control' }
                        }
                    }
                });
            }

            // Chart.js para hallazgos
            const ctxHallazgos = document.getElementById('chartHallazgos');
            if (ctxHallazgos) {
                new Chart(ctxHallazgos, {
                    type: 'bar',
                    data: {
                        labels: ['Crítica', 'Alta', 'Media', 'Baja'],
                        datasets: [{
                            label: 'Nº de Hallazgos',
                            data: [statsHallazgos.Crítica, statsHallazgos.Alta, statsHallazgos.Media, statsHallazgos.Baja],
                            backgroundColor: ['#c0392b', '#e67e22', '#3498db', '#7f8c8d']
                        }]
                    },
                    options: {
                        responsive: true,
                        indexAxis: 'y',
                        plugins: {
                            legend: { display: false },
                            title: { display: true, text: 'Hallazgos por Prioridad' }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                ticks: { stepSize: 1 }
                            }
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>
