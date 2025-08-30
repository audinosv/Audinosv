<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    echo json_encode(['success' => false, 'message' => 'Acceso no autorizado.']);
    exit;
}

$action = $_GET['action'] ?? '';
$user_id = $_SESSION['user_id'];
$rol = $_SESSION['rol'];

switch ($action) {
    case 'send':
        handle_send($conn, $user_id, $rol);
        break;
    case 'list':
        handle_list($conn, $user_id, $rol);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Acción no válida.']);
        break;
}

function handle_send($conn, $user_id, $rol) {
    $auditoria_id = $_POST['auditoria_id'] ?? 0;
    $mensaje = $_POST['mensaje'] ?? '';
    $parent_message_id = $_POST['parent_message_id'] ?? NULL;

    if (empty($auditoria_id) || empty($mensaje)) {
        echo json_encode(['success' => false, 'message' => 'Datos incompletos.']);
        return;
    }

    // Obtener detalles de la auditoría para check_permission y notificaciones
    $auditoria_details = null;
    $sql_auditoria_details = "SELECT creador_id, cliente_id, nombre_proyecto FROM auditorias WHERE id = ?";
    if ($stmt_details = $conn->prepare($sql_auditoria_details)) {
        $stmt_details->bind_param("i", $auditoria_id);
        $stmt_details->execute();
        $result_details = $stmt_details->get_result();
        $auditoria_details = $result_details->fetch_assoc();
        $stmt_details->close();
    }

    if (!check_permission($conn, $auditoria_id, $user_id, $rol, $auditoria_details)) {
        echo json_encode(['success' => false, 'message' => 'No tiene permiso para enviar mensajes en esta auditoría.']);
        return;
    }

    $sql = "INSERT INTO mensajes_auditoria (auditoria_id, remitente_id, parent_message_id, mensaje) VALUES (?, ?, ?, ?)";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("iiis", $auditoria_id, $user_id, $parent_message_id, $mensaje);
        if ($stmt->execute()) {
            // Notificación al destinatario
            $remitente_nombre = $_SESSION['nombre'];
            $destinatario_id = ($rol === 'auditor') ? $auditoria_details['cliente_id'] : $auditoria_details['creador_id'];
            
            $notificacion_mensaje = "Nuevo mensaje de {$remitente_nombre} en la auditoría '{$auditoria_details['nombre_proyecto']}'.";
            $notificacion_enlace = "/audinosv/private/gestionar_auditoria.php?id={$auditoria_id}&active_tab=comunicacion&notif_id=";
            if ($rol !== 'auditor') { // Si no es el auditor, el enlace es diferente
                 $notificacion_enlace = "/audinosv/private/cliente_ver_detalle_auditoria.php?id={$auditoria_id}&active_tab=comunicacion&notif_id=";
            }

            $sql_notif = "INSERT INTO notificaciones (usuario_id, auditoria_id, mensaje, enlace) VALUES (?, ?, ?, ?)";
            $stmt_notif = $conn->prepare($sql_notif);
            $stmt_notif->bind_param("iiss", $destinatario_id, $auditoria_id, $notificacion_mensaje, $notificacion_enlace);
            $stmt_notif->execute();
            $notif_id = $stmt_notif->insert_id;

            $notificacion_enlace_final = $notificacion_enlace . $notif_id;
            $sql_update_enlace = "UPDATE notificaciones SET enlace = ? WHERE id = ?";
            $stmt_update_enlace = $conn->prepare($sql_update_enlace);
            $stmt_update_enlace->bind_param("si", $notificacion_enlace_final, $notif_id);
            $stmt_update_enlace->execute();

            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al enviar el mensaje.']);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al preparar la consulta.']);
    }
}

function handle_list($conn, $user_id, $rol) {
    $auditoria_id = $_GET['auditoria_id'] ?? 0;
    if (empty($auditoria_id)) {
        echo json_encode([]);
        return;
    }

    // Obtener detalles de la auditoría para check_permission
    $auditoria_details = null;
    $sql_auditoria_details = "SELECT creador_id, cliente_id, nombre_proyecto FROM auditorias WHERE id = ?";
    if ($stmt_details = $conn->prepare($sql_auditoria_details)) {
        $stmt_details->bind_param("i", $auditoria_id);
        $stmt_details->execute();
        $result_details = $stmt_details->get_result();
        $auditoria_details = $result_details->fetch_assoc();
        $stmt_details->close();
    }

    if (!check_permission($conn, $auditoria_id, $user_id, $rol, $auditoria_details)) {
        echo json_encode([]);
        return;
    }

    $sql = "SELECT m.*, u.nombre as remitente_nombre FROM mensajes_auditoria m JOIN usuarios u ON m.remitente_id = u.id WHERE m.auditoria_id = ? ORDER BY m.fecha_envio ASC, m.id ASC";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $auditoria_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $mensajes = $result->fetch_all(MYSQLI_ASSOC);
        echo json_encode($mensajes);
        $stmt->close();
    }
}

function check_permission($conn, $auditoria_id, $user_id, $rol, $auditoria_details) {
    // El admin (rol 'admin') puede ver todo.
    if ($rol === 'admin') return true;
    
    if (!$auditoria_details) return false; // Si no se encontraron detalles de la auditoría

    // El auditor (rol 'auditor') debe ser el creador.
    if ($rol === 'auditor') {
        return $auditoria_details['creador_id'] == $user_id;
    }
    
    // El cliente (rol 'cliente') debe ser el asignado a la auditoría.
    if ($rol === 'cliente') {
        return $auditoria_details['cliente_id'] == $user_id;
    }

    return false;
}
?>