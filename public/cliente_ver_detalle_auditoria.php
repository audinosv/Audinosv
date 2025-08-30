<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario ha iniciado sesión y es un cliente
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol_id"] != 1) {
    header("location: login.php");
    exit;
}

$cliente_id = $_SESSION['id'];
$auditoria_id = $_GET['id'] ?? 0;
$auditoria = null;
$error_message = '';

if (empty($auditoria_id) || !is_numeric($auditoria_id)) {
    $error_message = "ID de auditoría no válido.";
} else {
    // Obtener detalles de la auditoría y verificar que pertenece al cliente
    $sql_auditoria = "SELECT a.*, u.nombre as nombre_cliente 
                      FROM auditorias a 
                      JOIN usuarios u ON a.cliente_id = u.id 
                      WHERE a.id = ? AND a.cliente_id = ?";
    if ($stmt_auditoria = $conn->prepare($sql_auditoria)) {
        $stmt_auditoria->bind_param("ii", $auditoria_id, $cliente_id);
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

    // Obtener historial de estado
    $sql_historial = "SELECT ah.estado_anterior, ah.estado_nuevo, ah.fecha_cambio, u.nombre as usuario_nombre
                      FROM auditoria_historial_estado ah
                      LEFT JOIN usuarios u ON ah.usuario_id = u.id
                      WHERE ah.auditoria_id = ?
                      ORDER BY ah.fecha_cambio DESC";
    $historial_estados = [];
    if ($stmt_historial = $conn->prepare($sql_historial)) {
        $stmt_historial->bind_param("i", $auditoria_id);
        $stmt_historial->execute();
        $result_historial = $stmt_historial->get_result();
        $historial_estados = $result_historial->fetch_all(MYSQLI_ASSOC);
        $stmt_historial->close();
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
    <title>Detalle de Auditoría - Cliente</title>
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
            <a href="cliente_ver_auditorias.php" class="btn btn-secondary">Volver a Mis Auditorías</a>
        <?php elseif ($auditoria): ?>
            <h2 class="mb-4">Detalle de Auditoría: <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></h2>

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
                        function renderClientMessage($msg, $current_user_id, $indent = 0) {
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
                                    renderClientMessage($reply, $current_user_id, $indent + 1);
                                }
                            }
                        }

                        foreach ($rootMessages as $msg) {
                            renderClientMessage($msg, $cliente_id);
                        }
                        ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-secondary text-white">Historial de Estado</div>
                <div class="card-body">
                    <?php if (empty($historial_estados)): ?>
                        <p class="text-muted">No hay historial de estado disponible para esta auditoría.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($historial_estados as $historial): ?>
                                <li class="list-group-item">
                                    El estado cambió de <strong><?php echo htmlspecialchars($historial['estado_anterior'] ?: 'N/A'); ?></strong> a <strong><?php echo htmlspecialchars($historial['estado_nuevo']); ?></strong>
                                    el <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($historial['fecha_cambio']))); ?>
                                    <?php if ($historial['usuario_nombre']): ?>
                                        por <?php echo htmlspecialchars($historial['usuario_nombre']); ?>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-secondary text-white">Historial de Estado</div>
                <div class="card-body">
                    <?php if (empty($historial_estados)): ?>
                        <p class="text-muted">No hay historial de estado disponible para esta auditoría.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($historial_estados as $historial): ?>
                                <li class="list-group-item">
                                    El estado cambió de <strong><?php echo htmlspecialchars($historial['estado_anterior'] ?: 'N/A'); ?></strong> a <strong><?php echo htmlspecialchars($historial['estado_nuevo']); ?></strong>
                                    el <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($historial['fecha_cambio']))); ?>
                                    <?php if ($historial['usuario_nombre']): ?>
                                        por <?php echo htmlspecialchars($historial['usuario_nombre']); ?>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                <div class="card-footer">
                    <form id="form-enviar-mensaje-cliente">
                        <div class="input-group">
                            <textarea class="form-control" id="mensaje-texto-cliente" rows="2" placeholder="Escribe tu mensaje..." required></textarea>
                            <button class="btn btn-primary" type="submit" id="btn-enviar-mensaje-cliente">
                                <i class="fas fa-paper-plane"></i> Enviar
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-secondary text-white">Historial de Estado</div>
                <div class="card-body">
                    <?php if (empty($historial_estados)): ?>
                        <p class="text-muted">No hay historial de estado disponible para esta auditoría.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($historial_estados as $historial): ?>
                                <li class="list-group-item">
                                    El estado cambió de <strong><?php echo htmlspecialchars($historial['estado_anterior'] ?: 'N/A'); ?></strong> a <strong><?php echo htmlspecialchars($historial['estado_nuevo']); ?></strong>
                                    el <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($historial['fecha_cambio']))); ?>
                                    <?php if ($historial['usuario_nombre']): ?>
                                        por <?php echo htmlspecialchars($historial['usuario_nombre']); ?>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-secondary text-white">Historial de Estado</div>
                <div class="card-body">
                    <?php if (empty($historial_estados)): ?>
                        <p class="text-muted">No hay historial de estado disponible para esta auditoría.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($historial_estados as $historial): ?>
                                <li class="list-group-item">
                                    El estado cambió de <strong><?php echo htmlspecialchars($historial['estado_anterior'] ?: 'N/A'); ?></strong> a <strong><?php echo htmlspecialchars($historial['estado_nuevo']); ?></strong>
                                    el <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($historial['fecha_cambio']))); ?>
                                    <?php if ($historial['usuario_nombre']): ?>
                                        por <?php echo htmlspecialchars($historial['usuario_nombre']); ?>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-secondary text-white">Historial de Estado</div>
                <div class="card-body">
                    <?php if (empty($historial_estados)): ?>
                        <p class="text-muted">No hay historial de estado disponible para esta auditoría.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($historial_estados as $historial): ?>
                                <li class="list-group-item">
                                    El estado cambió de <strong><?php echo htmlspecialchars($historial['estado_anterior'] ?: 'N/A'); ?></strong> a <strong><?php echo htmlspecialchars($historial['estado_nuevo']); ?></strong>
                                    el <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($historial['fecha_cambio']))); ?>
                                    <?php if ($historial['usuario_nombre']): ?>
                                        por <?php echo htmlspecialchars($historial['usuario_nombre']); ?>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="cliente_ver_auditorias.php" class="btn btn-secondary">Volver a Mis Auditorías</a>
            </div>
        <?php endif; ?>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const auditoriaId = <?php echo $auditoria_id; ?>;
            const clienteId = <?php echo $cliente_id; ?>;

            // Chart.js para resultados
            const ctxResultados = document.getElementById('chartResultados');
            if (ctxResultados) {
                new Chart(ctxResultados, {
                    type: 'doughnut',
                    data: {
                        labels: ['Cumple', 'No Cumple', 'No Aplica'],
                        datasets: [{
                            data: [<?php echo $stats_resultados['Cumple']; ?>, <?php echo $stats_resultados['No Cumple']; ?>, <?php echo $stats_resultados['No Aplica']; ?>],
                            backgroundColor: ['#2ecc71', '#e74c3c', '#95a5a6'],
                            borderColor: ['#27ae60', '#c0392b', '#7f8c8d'],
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
                            data: [<?php echo $stats_hallazgos['Crítica']; ?>, <?php echo $stats_hallazgos['Alta']; ?>, <?php echo $stats_hallazgos['Media']; ?>, <?php echo $stats_hallazgos['Baja']; ?>],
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

            // Manejar envío de mensajes
            document.getElementById('form-enviar-mensaje-cliente').addEventListener('submit', async (e) => {
                e.preventDefault();
                const mensajeTextarea = document.getElementById('mensaje-texto-cliente');
                const mensaje = mensajeTextarea.value.trim();
                if (!mensaje) return;

                const btn = document.getElementById('btn-enviar-mensaje-cliente');
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

                try {
                    const formData = new FormData();
                    formData.append('auditoria_id', auditoriaId);
                    formData.append('mensaje', mensaje);
                    // No se envía parent_message_id desde aquí, ya que el cliente no puede responder a hilos específicos por ahora

                    const response = await fetch('../private/ajax_mensajes.php?action=send', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.success) {
                        mensajeTextarea.value = '';
                        // Recargar mensajes para ver el nuevo mensaje
                        loadMensajesCliente(); 
                    } else {
                        alert('Error al enviar el mensaje: ' + result.message);
                    }
                } catch (error) {
                    alert('Error de red al enviar el mensaje.');
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-paper-plane"></i> Enviar';
                }
            });

            // Función para cargar mensajes (simplificada para el cliente)
            async function loadMensajesCliente() {
                const mensajesContainer = document.getElementById('mensajes-container');
                mensajesContainer.innerHTML = '<p class="text-muted">Cargando mensajes...</p>';
                try {
                    const response = await fetch(`../private/ajax_mensajes.php?action=list&auditoria_id=${auditoriaId}`);
                    if (!response.ok) throw new Error('Error al cargar los mensajes.');
                    const mensajes = await response.json();

                    let html = '';
                    if (mensajes.length > 0) {
                        // Organizar mensajes en hilos (solo para visualización, el cliente no puede responder a hilos)
                        const messageMap = new Map(mensajes.map(msg => [msg.id, { ...msg, replies: [] }]));
                        const rootMessages = [];

                        messageMap.forEach(msg => {
                            if (msg.parent_message_id && messageMap.has(parseInt(msg.parent_message_id))) {
                                messageMap.get(parseInt(msg.parent_message_id)).replies.push(msg);
                            } else {
                                rootMessages.push(msg);
                            }
                        });

                        rootMessages.sort((a, b) => new Date(a.fecha_envio) - new Date(b.fecha_envio));
                        rootMessages.forEach(msg => {
                            msg.replies.sort((a, b) => new Date(a.fecha_envio) - new Date(b.fecha_envio));
                        });

                        function renderClientMessageRecursive(msg, indentLevel = 0) {
                            const isCurrentUser = msg.remitente_id == clienteId;
                            const messageClass = isCurrentUser ? 'text-end bg-light' : 'text-start';
                            const senderName = isCurrentUser ? 'Tú' : msg.remitente_nombre;
                            const indentStyle = `margin-left: ${indentLevel * 20}px;`;
                            
                            let messageHtml = `
                                <div class="mb-2 ${messageClass} p-2 rounded" style="${indentStyle}">
                                    <p class="mb-1"><strong>${senderName}</strong> <small class="text-muted">(${new Date(msg.fecha_envio).toLocaleString()})</small></p>
                                    <p class="mb-0">${msg.mensaje.replace(/\n/g, '<br>')}</p>
                                </div>
                            `;
                            if (msg.replies && msg.replies.length > 0) {
                                msg.replies.forEach(reply => {
                                    messageHtml += renderClientMessageRecursive(reply, indentLevel + 1);
                                });
                            }
                            return messageHtml;
                        }

                        rootMessages.forEach(msg => {
                            html += renderClientMessageRecursive(msg);
                        });

                    } else {
                        html = '<p class="text-center text-muted">No hay mensajes. ¡Inicia la conversación!</p>';
                    }
                    mensajesContainer.innerHTML = html;
                    mensajesContainer.scrollTop = mensajesContainer.scrollHeight; // Scroll al final
                } catch (error) {
                    mensajesContainer.innerHTML = `<div class="alert alert-danger">Error al cargar mensajes: ${error.message}</div>`;
                }
            }

            // Cargar mensajes al inicio
            loadMensajesCliente();

            // Opcional: Recargar mensajes periódicamente
            // setInterval(loadMensajesCliente, 10000); 
        });
    </script>
</body>
</html>
