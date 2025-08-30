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

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || ($_SESSION["rol"] !== 'auditor' && $_SESSION["rol"] !== 'cliente')) {
    echo json_encode($response);
    exit;
}

$auditor_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

// Verificar que el auditor tiene permiso sobre la auditoría
function check_permission($conn, $auditor_id, $auditoria_id) {
    $sql = "SELECT id FROM auditorias WHERE id = ? AND creador_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $auditoria_id, $auditor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    return $result->num_rows === 1;
}

try {
    if ($action === 'get_items') {
        $auditoria_id = $_GET['auditoria_id'] ?? 0;
        if (!check_permission($conn, $auditor_id, $auditoria_id)) {
            $response['message'] = 'No tiene permiso para realizar esta acción.';
            echo json_encode($response);
            exit;
        }

        $sql = "SELECT id, tipo_elemento, descripcion_elemento, notas FROM auditoria_muestra WHERE auditoria_id = ? ORDER BY id ASC";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("i", $auditoria_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $items = $result->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            $response['success'] = true;
            $response['data'] = $items;
            echo json_encode($response);
            exit;
        } else {
            $response['message'] = 'Error al cargar los elementos de la muestra.';
            echo json_encode($response);
            exit;
        }

    } elseif ($action === 'add_item') {
        $input = json_decode(file_get_contents('php://input'), true);
        $auditoria_id = $input['auditoria_id'] ?? 0;
        $tipo_elemento = $input['tipo_elemento'] ?? '';
        $descripcion_elemento = $input['descripcion_elemento'] ?? '';
        $notas = $input['notas'] ?? '';

        if (!check_permission($conn, $auditor_id, $auditoria_id) || empty($tipo_elemento) || empty($descripcion_elemento)) {
            $response['message'] = 'Datos inválidos o insuficientes.';
            echo json_encode($response);
            exit;
        }

        $sql = "INSERT INTO auditoria_muestra (auditoria_id, tipo_elemento, descripcion_elemento, notas) VALUES (?, ?, ?, ?)";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("isss", $auditoria_id, $tipo_elemento, $descripcion_elemento, $notas);
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Elemento añadido a la muestra.';
                $response['new_item_id'] = $stmt->insert_id;
                echo json_encode($response);
                exit;
            } else {
                $response['message'] = 'Error al añadir el elemento.';
                echo json_encode($response);
                exit;
            }
            $stmt->close();
        } else {
            $response['message'] = 'Error al preparar la consulta.';
            echo json_encode($response);
            exit;
        }

    } elseif ($action === 'delete_item') {
        $input = json_decode(file_get_contents('php://input'), true);
        $item_id = $input['item_id'] ?? 0;
        $auditoria_id = $input['auditoria_id'] ?? 0; // Se necesita para verificar el permiso

        if (!check_permission($conn, $auditor_id, $auditoria_id)) {
            $response['message'] = 'No tiene permiso para realizar esta acción.';
            echo json_encode($response);
            exit;
        }

        $sql = "DELETE FROM auditoria_muestra WHERE id = ? AND auditoria_id = ? LIMIT 1"; // Added LIMIT 1 for safety
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ii", $item_id, $auditoria_id);
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Elemento eliminado de la muestra.';
                echo json_encode($response);
                exit;
            } else {
                $response['message'] = 'Error al eliminar el elemento.';
                echo json_encode($response);
                exit;
            }
            $stmt->close();
        } else {
            $response['message'] = 'Error al preparar la consulta de eliminación.';
            echo json_encode($response);
            exit;
        }
    } elseif ($action === 'get_or_create_general_muestra') {
        $auditoria_id = $_GET['auditoria_id'] ?? 0;
        if (!check_permission($conn, $auditor_id, $auditoria_id)) {
            $response['message'] = 'No tiene permiso para realizar esta acción.';
            echo json_encode($response);
            exit;
        }

        // Buscar si ya existe
        $sql_find = "SELECT id FROM auditoria_muestra WHERE auditoria_id = ? AND descripcion_elemento = 'General'";
        $stmt_find = $conn->prepare($sql_find);
        if (!$stmt_find) {
            $response['message'] = 'Error al preparar la consulta de búsqueda.';
            echo json_encode($response);
            exit;
        }
        $stmt_find->bind_param("i", $auditoria_id);
        if (!$stmt_find->execute()) {
            $response['message'] = 'Error al ejecutar la búsqueda.';
            echo json_encode($response);
            exit;
        }
        $result = $stmt_find->get_result();
        
        if ($result->num_rows > 0) {
            $muestra = $result->fetch_assoc();
            $response['success'] = true;
            $response['muestra_id'] = $muestra['id'];
            echo json_encode($response);
            exit;
        } else {
            // Si no existe, crearlo
            $sql_create = "INSERT INTO auditoria_muestra (auditoria_id, tipo_elemento, descripcion_elemento, notas) VALUES (?, 'Sección', 'General', 'Elemento global para la evaluación directa.')";
            $stmt_create = $conn->prepare($sql_create);
            if (!$stmt_create) {
                $response['message'] = 'Error al preparar la consulta de creación.';
                echo json_encode($response);
                exit;
            }
            $stmt_create->bind_param("i", $auditoria_id);
            if ($stmt_create->execute()) {
                $response['success'] = true;
                $response['muestra_id'] = $stmt_create->insert_id;
                echo json_encode($response);
                exit;
            } else {
                $response['message'] = 'Error al crear el elemento de muestra general.';
                echo json_encode($response);
                exit;
            }
            $stmt_create->close();
        }
        $stmt_find->close();
    } else {
        $response['message'] = 'Acción no válida.';
        echo json_encode($response);
        exit;
    }
} catch (Exception $e) {
    $response['message'] = 'Error interno del servidor: ' . $e->getMessage();
    echo json_encode($response);
    exit;
}