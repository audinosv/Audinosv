<?php
session_start();
require_once '../config/database.php';
require_once '../includes/csrf.php';

// --- Seguridad y Verificación Inicial ---

// 1. Proteger la página (solo clientes logueados)
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'cliente') {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol']; // Definir $user_rol para header_private.php

// 2. Obtener el ID de la auditoría de la URL
if (!isset($_GET['id']) || empty(trim($_GET['id']))) {
    echo "Error: No se ha especificado una auditoría.";
    exit;
}
$auditoria_id = trim($_GET['id']);
$cliente_id = $_SESSION['user_id'];

$auditoria_data = null;
$assigned_users = [];
$error_message = '';
$success_message = '';
$csrf_token = generateCsrfToken();

// 3. Verificar que la auditoría pertenece al cliente actual y obtener sus detalles
$sql_auditoria = "SELECT a.id, a.nombre_proyecto, a.tipo_auditoria, a.fecha_solicitud, a.estado, u.nombre AS auditor_nombre 
                  FROM auditorias a 
                  JOIN usuarios u ON a.creador_id = u.id 
                  WHERE a.id = ? AND a.cliente_id = ?";
if ($stmt_auditoria = $conn->prepare($sql_auditoria)) {
    $stmt_auditoria->bind_param("ii", $auditoria_id, $cliente_id);
    $stmt_auditoria->execute();
    $result = $stmt_auditoria->get_result();
    if ($result->num_rows != 1) {
        // Si no devuelve una fila, no es el cliente propietario o no existe
        header("location: cliente_ver_auditorias.php?error=unauthorized");
        exit;
    }
    $auditoria_data = $result->fetch_assoc();
    $stmt_auditoria->close();
} else {
    die("Error preparando la consulta de auditoría.");
}

// Marcar notificación como leída
if (isset($_GET['notif_id']) && is_numeric($_GET['notif_id'])) {
    $notif_id = (int)$_GET['notif_id'];
    $sql_mark_read = "UPDATE notificaciones SET leida = 1 WHERE id = ? AND usuario_id = ?";
    if ($stmt_mark_read = $conn->prepare($sql_mark_read)) {
        $stmt_mark_read->bind_param("ii", $notif_id, $cliente_id);
        $stmt_mark_read->execute();
        $stmt_mark_read->close();
    }
}

// --- Lógica para Manejar el Formulario (Enviar Mensaje) ---

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validar token CSRF
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $error_message = "Error de seguridad: Token CSRF inválido.";
    } else {
        if (isset($_POST['send_message'])) {
            $mensaje_texto = trim($_POST['mensaje_texto']);
            $remitente_id = $_SESSION['user_id'];

            if (empty($mensaje_texto)) {
                $error_message = "El mensaje no puede estar vacío.";
            } elseif (strlen($mensaje_texto) > 1000) { // Límite para TEXT
                $error_message = "El mensaje es demasiado largo (máx. 1000 caracteres).";
            } else {
                $sql_insert_message = "INSERT INTO mensajes_auditoria (auditoria_id, remitente_id, mensaje) VALUES (?, ?, ?)";
                if ($stmt_message = $conn->prepare($sql_insert_message)) {
                    $stmt_message->bind_param("iis", $auditoria_id, $remitente_id, $mensaje_texto);
                    if ($stmt_message->execute()) {
                        $success_message = "Mensaje enviado correctamente.";
                    } else {
                        $error_message = "Error al enviar el mensaje: " . $stmt_message->error;
                    }
                    $stmt_message->close();
                } else {
                    $error_message = "Error preparando la consulta de mensaje: " . $conn->error;
                }
            }
        }
    }
}

// --- Obtener Datos para Mostrar en la Página ---

// 1. Obtener usuarios asignados a esta auditoría
$sql_assigned_users = "SELECT u.nombre, u.email, au.rol_secundario 
                       FROM auditoria_usuarios au 
                       JOIN usuarios u ON au.usuario_id = u.id 
                       WHERE au.auditoria_id = ?";
$assigned_users = [];
if ($stmt_assigned = $conn->prepare($sql_assigned_users)) {
    $stmt_assigned->bind_param("i", $auditoria_id);
    $stmt_assigned->execute();
    $result_assigned = $stmt_assigned->get_result();
    $assigned_users = $result_assigned->fetch_all(MYSQLI_ASSOC);
    $stmt_assigned->close();
} else {
    $error_message = "Error obteniendo usuarios asignados: " . $conn->error;
}

// 2. Obtener comentarios de la auditoría
$sql_comments = "SELECT c.comentario, c.fecha_creacion, u.nombre AS usuario_nombre 
                 FROM comentarios_auditoria c 
                 JOIN usuarios u ON c.usuario_id = u.id 
                 WHERE c.auditoria_id = ? 
                 ORDER BY c.fecha_creacion DESC";
$comments = [];
if ($stmt_comments = $conn->prepare($sql_comments)) {
    $stmt_comments->bind_param("i", $auditoria_id);
    $stmt_comments->execute();
    $result_comments = $stmt_comments->get_result();
    $comments = $result_comments->fetch_all(MYSQLI_ASSOC);
    $stmt_comments->close();
} else {
    $error_message = "Error obteniendo comentarios: " . $conn->error;
}

// 3. Obtener mensajes de la auditoría
$sql_messages = "SELECT m.mensaje, m.fecha_envio, u.nombre AS remitente_nombre 
                 FROM mensajes_auditoria m 
                 JOIN usuarios u ON m.remitente_id = u.id 
                 WHERE m.auditoria_id = ? 
                 ORDER BY m.fecha_envio ASC";
$messages = [];
if ($stmt_messages = $conn->prepare($sql_messages)) {
    $stmt_messages->bind_param("i", $auditoria_id);
    $stmt_messages->execute();
    $result_messages = $stmt_messages->get_result();
    $messages = $result_messages->fetch_all(MYSQLI_ASSOC);
    $stmt_messages->close();
} else {
    $error_message = "Error obteniendo mensajes: " . $conn->error;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de Auditoría</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Detalle de Auditoría: <?php echo htmlspecialchars($auditoria_data['nombre_proyecto']); ?></h2>
        <a href="cliente_ver_auditorias.php" class="btn btn-secondary mb-3">Volver a Mis Auditorías</a>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success" role="alert">
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header">
                <h3>Información del Proyecto</h3>
            </div>
            <div class="card-body">
                <p><strong>Tipo de Auditoría:</strong> <?php echo htmlspecialchars($auditoria_data['tipo_auditoria']); ?></p>
                <p><strong>Fecha de Solicitud:</strong> <?php echo date("d/m/Y", strtotime($auditoria_data['fecha_solicitud'])); ?></p>
                <p><strong>Auditor a Cargo:</strong> <?php echo htmlspecialchars($auditoria_data['auditor_nombre']); ?></p>
                <p><strong>Estado Actual:</strong> <?php echo htmlspecialchars($auditoria_data['estado']); ?></p>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h3>Equipo Asignado a esta Auditoría</h3>
            </div>
            <div class="card-body">
                <?php if (empty($assigned_users)): ?>
                    <div class="alert alert-info" role="alert">
                        No hay usuarios asignados a esta auditoría.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th scope="col">Nombre</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">Rol en el Proyecto</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assigned_users as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo ucfirst(htmlspecialchars($user['rol_secundario'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h3>Comentarios</h3>
            </div>
            <div class="card-body">
                <?php if (empty($comments)): ?>
                    <div class="alert alert-info" role="alert">
                        No hay comentarios para esta auditoría.
                    </div>
                <?php else: ?>
                    <?php foreach ($comments as $comment): ?>
                        <div class="card mb-2">
                            <div class="card-body">
                                <h6 class="card-subtitle mb-2 text-muted">Por <?php echo htmlspecialchars($comment['usuario_nombre']); ?> el <?php echo date("d/m/Y H:i", strtotime($comment['fecha_creacion'])); ?></h6>
                                <p class="card-text"><?php echo nl2br(htmlspecialchars($comment['comentario'])); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h3>Mensajes con el Equipo de Auditoría</h3>
            </div>
            <div class="card-body">
                <div class="message-list" style="max-height: 300px; overflow-y: auto; border: 1px solid #eee; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                    <?php if (empty($messages)): ?>
                        <div class="alert alert-info" role="alert">
                            No hay mensajes en esta conversación.
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $message_item): ?>
                            <div class="card mb-2 <?php echo ($message_item['remitente_nombre'] == $_SESSION['nombre']) ? 'bg-light' : ''; ?>">
                                <div class="card-body">
                                    <h6 class="card-subtitle mb-1 text-muted">
                                        <strong><?php echo htmlspecialchars($message_item['remitente_nombre']); ?></strong> el <?php echo date("d/m/Y H:i", strtotime($message_item['fecha_envio'])); ?>
                                    </h6>
                                    <p class="card-text mb-0"><?php echo nl2br(htmlspecialchars($message_item['mensaje'])); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <h4 class="mt-4">Enviar Nuevo Mensaje</h4>
                <form action="cliente_ver_detalle_auditoria.php?id=<?php echo $auditoria_id; ?>" method="post" class="mt-3">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <div class="mb-3">
                        <label for="mensaje_texto" class="form-label">Tu Mensaje:</label>
                        <textarea class="form-control" id="mensaje_texto" name="mensaje_texto" rows="3" required></textarea>
                    </div>
                    <button type="submit" name="send_message" class="btn btn-primary">Enviar Mensaje</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Documentos de la Auditoría</h3>
            </div>
            <div class="card-body">
                <?php if (empty($documents)): ?>
                    <div class="alert alert-info" role="alert">
                        No hay documentos subidos para esta auditoría.
                    </div>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach ($documents as $doc): ?>
                            <a href="../<?php echo htmlspecialchars($doc['ruta_archivo']); ?>" class="list-group-item list-group-item-action" target="_blank">
                                <?php echo htmlspecialchars($doc['nombre_archivo']); ?> (Subido por <?php echo htmlspecialchars($doc['usuario_nombre']); ?> el <?php echo date("d/m/Y H:i", strtotime($doc['fecha_subida'])); ?>)
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>