<?php
header("Content-Type: application/json");
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();
require_once '../config/database.php';

$response = ['success' => false, 'message' => ''];

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'auditor') {
    $response['message'] = 'Acceso no autorizado.';
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auditoria_id = filter_input(INPUT_POST, 'auditoria_id', FILTER_SANITIZE_NUMBER_INT);
    $method = filter_input(INPUT_POST, 'method', FILTER_SANITIZE_STRING);

    if (!$auditoria_id || !$method) {
        $response['message'] = 'Datos incompletos.';
        echo json_encode($response);
        exit;
    }

    // Validar que el método sea uno de los permitidos
    $allowed_methods = ['auditoria_hallazgos', 'evaluacion_directa', 'auditoria_bloques', 'auditoria_puntos_control'];
    if (!in_array($method, $allowed_methods)) {
        $response['message'] = 'Método de auditoría no válido.';
        echo json_encode($response);
        exit;
    }

    $auditor_id = $_SESSION['user_id'];

    $sql = "UPDATE auditorias SET active_audit_tab = ? WHERE id = ? AND creador_id = ?";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("sii", $method, $auditoria_id, $auditor_id);
        if ($stmt->execute()) {
            // Si la fila se actualizó o si ya tenía el valor correcto, lo consideramos un éxito.
            // El objetivo es asegurar que el estado final sea el deseado.
            if ($stmt->affected_rows > 0) {
                $response['success'] = true;
                $response['message'] = 'Método de auditoría actualizado con éxito.';
            } else {
                // Si no se afectaron filas, puede ser que el valor ya estuviera establecido
                // o que la auditoría no exista. Vamos a verificarlo.
                $check_sql = "SELECT id FROM auditorias WHERE id = ? AND creador_id = ?";
                if ($check_stmt = $conn->prepare($check_sql)) {
                    $check_stmt->bind_param("ii", $auditoria_id, $auditor_id);
                    $check_stmt->execute();
                    $check_stmt->store_result();
                    if ($check_stmt->num_rows > 0) {
                        // La auditoría existe, así que el método ya estaba establecido. Es un éxito.
                        $response['success'] = true;
                        $response['message'] = 'El método de auditoría ya estaba establecido.';
                    } else {
                        // La auditoría no existe o no pertenece al auditor.
                        $response['message'] = 'No se encontró la auditoría o no tiene permiso para modificarla.';
                    }
                    $check_stmt->close();
                } else {
                     $response['message'] = 'Error al verificar la auditoría.';
                }
            }
        } else {
            $response['message'] = 'Error al ejecutar la consulta: ' . $stmt->error;
        }
        $stmt->close();
    } else {
        $response['message'] = 'Error al preparar la consulta: ' . $conn->error;
    }
}

$conn->close();
echo json_encode($response);
?>