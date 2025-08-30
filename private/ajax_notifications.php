<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();
require_once '../config/database.php';

$response = ['success' => false, 'message' => 'Acceso no autorizado.'];

try {

    if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
        echo json_encode($response);
        exit;
    }

    $user_id = $_SESSION['user_id'];
    $action = $_GET['action'] ?? '';

    switch ($action) {
        case 'get_unread_count':
            $sql = "SELECT COUNT(*) AS unread_count FROM notificaciones WHERE usuario_id = ? AND leida = 0";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result->fetch_assoc();
                $response = ['success' => true, 'unread_count' => $row['unread_count']];
                $stmt->close();
            } else {
                $response['message'] = 'Error al preparar la consulta.';
            }
            break;

        case 'get_notifications':
            $sql = "SELECT id, mensaje, fecha_creacion, leida FROM notificaciones WHERE usuario_id = ? ORDER BY fecha_creacion DESC LIMIT 10";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $notifications = $result->fetch_all(MYSQLI_ASSOC);
                $response = ['success' => true, 'notifications' => $notifications];
                $stmt->close();
            } else {
                $response['message'] = 'Error al preparar la consulta.';
            }
            break;

        case 'mark_as_read':
            $notification_id = $_POST['notification_id'] ?? 0;
            $sql = "UPDATE notificaciones SET leida = 1 WHERE id = ? AND usuario_id = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("ii", $notification_id, $user_id);
                if ($stmt->execute()) {
                    $response = ['success' => true];
                } else {
                    $response['message'] = 'Error al marcar como leída.';
                }
                $stmt->close();
            } else {
                $response['message'] = 'Error al preparar la consulta.';
            }
            break;

        default:
            $response['message'] = 'Acción no válida.';
            break;
    }

} catch (Exception $e) {
    $response['message'] = 'Error interno del servidor: ' . $e->getMessage();
}

$conn->close();
echo json_encode($response);
exit;
?>
echo json_encode($response);
?>