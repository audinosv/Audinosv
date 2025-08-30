<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();
require_once '../config/database.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'cliente') {
    header("location: ../public/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $cliente_id = $_SESSION['user_id'];
    $auditoria_id = $_POST['auditoria_id'] ?? 0;
    $decision = $_POST['decision'] ?? '';
    $comentarios = $_POST['comentarios'] ?? '';

    // Validaciones
    if (empty($auditoria_id) || empty($decision) || !in_array($decision, ['aceptado', 'rechazado'])) {
        header("location: cliente_ver_auditorias.php?status=invalid_data");
        exit;
    }
    if ($decision === 'rechazado' && empty(trim($comentarios))) {
        header("location: cliente_revisar_acuerdo.php?id={$auditoria_id}&error=comments_required");
        exit;
    }

    // Verificar que el cliente tiene permiso sobre la auditoría
    $sql_check = "SELECT id, nombre_proyecto, creador_id FROM auditorias WHERE id = ? AND cliente_id = ? AND acuerdo_estado IN ('pendiente', 'modificado')";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("ii", $auditoria_id, $cliente_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    if ($result_check->num_rows !== 1) {
        header("location: cliente_ver_auditorias.php?status=no_permission");
        exit;
    }
    $auditoria = $result_check->fetch_assoc();
    $stmt_check->close();

    $conn->begin_transaction();
    try {
        // 1. Actualizar el estado del acuerdo en la tabla de auditorías
        $sql_update = "UPDATE auditorias SET acuerdo_estado = ? WHERE id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("si", $decision, $auditoria_id);
        $stmt_update->execute();
        $stmt_update->close();

        // 2. Insertar en el historial de decisiones
        $sql_historial = "INSERT INTO auditoria_acuerdo_historial (auditoria_id, usuario_id, decision, comentarios) VALUES (?, ?, ?, ?)";
        $stmt_historial = $conn->prepare($sql_historial);
        $stmt_historial->bind_param("iiss", $auditoria_id, $cliente_id, $decision, $comentarios);
        $stmt_historial->execute();
        $stmt_historial->close();

        // 3. Enviar notificación al auditor
        $auditor_id = $auditoria['creador_id'];
        $mensaje_notificacion = "El cliente ha {$decision} el acuerdo para la auditoría '{$auditoria['nombre_proyecto']}'.";
        if ($decision === 'rechazado') {
            $mensaje_notificacion .= "\nComentarios del cliente: " . $comentarios;
        }
        $sql_mensaje = "INSERT INTO mensajes_auditoria (auditoria_id, remitente_id, mensaje) VALUES (?, ?, ?)";
        $stmt_mensaje = $conn->prepare($sql_mensaje);
        $stmt_mensaje->bind_param("iis", $auditoria_id, $cliente_id, $mensaje_notificacion);
        $stmt_mensaje->execute();
        $stmt_mensaje->close();

        // 4. Crear notificación para el auditor
        $notificacion_mensaje = "El cliente ha {$decision} el acuerdo para '{$auditoria['nombre_proyecto']}'.";
        $notificacion_enlace = "/audinosv/private/gestionar_auditoria.php?id={$auditoria_id}&notif_id="; // El ID se añadirá después
        $sql_notif = "INSERT INTO notificaciones (usuario_id, auditoria_id, mensaje, enlace) VALUES (?, ?, ?, ?)";
        $stmt_notif = $conn->prepare($sql_notif);
        $stmt_notif->bind_param("iiss", $auditor_id, $auditoria_id, $notificacion_mensaje, $notificacion_enlace);
        $stmt_notif->execute();
        $notif_id = $stmt_notif->insert_id;
        
        // Actualizar el enlace con el ID de la notificación
        $notificacion_enlace_final = $notificacion_enlace . $notif_id;
        $sql_update_enlace = "UPDATE notificaciones SET enlace = ? WHERE id = ?";
        $stmt_update_enlace = $conn->prepare($sql_update_enlace);
        $stmt_update_enlace->bind_param("si", $notificacion_enlace_final, $notif_id);
        $stmt_update_enlace->execute();
        $stmt_update_enlace->close();

        $conn->commit();

        // Redirigir con mensaje de éxito
        header("location: cliente_ver_auditorias.php?status=decision_sent");
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        // Manejar el error, por ejemplo, redirigiendo con un mensaje de error
        header("location: cliente_ver_auditorias.php?status=error");
        exit;
    }

} else {
    header("location: cliente_ver_auditorias.php");
    exit;
}
