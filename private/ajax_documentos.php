<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'auditor') {
    echo json_encode(['success' => false, 'message' => 'Acceso no autorizado.']);
    exit;
}

$action = $_GET['action'] ?? '';
$auditor_id = $_SESSION['user_id'];

switch ($action) {
    case 'upload':
        handle_upload($conn, $auditor_id);
        break;
    case 'list':
        handle_list($conn, $auditor_id);
        break;
    case 'delete':
        handle_delete($conn, $auditor_id);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Acción no válida.']);
        break;
}

function handle_upload($conn, $auditor_id) {
    $auditoria_id = $_POST['auditoria_id'] ?? 0;
    if (empty($auditoria_id) || !isset($_FILES['fichero_documento'])) {
        echo json_encode(['success' => false, 'message' => 'Datos incompletos.']);
        return;
    }

    // Verificar permiso sobre la auditoría
    if (!check_permission($conn, $auditoria_id, $auditor_id)) {
        echo json_encode(['success' => false, 'message' => 'No tiene permiso para subir documentos a esta auditoría.']);
        return;
    }

    $file = $_FILES['fichero_documento'];
    $upload_dir = '../uploads/auditorias/' . $auditoria_id . '/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $file_name = basename($file['name']);
    $target_path = $upload_dir . $file_name;
    $relative_path = 'uploads/auditorias/' . $auditoria_id . '/' . $file_name;

    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        $sql = "INSERT INTO documentos_auditoria (auditoria_id, usuario_id, nombre_archivo, ruta_archivo, tipo_mime, tamano_bytes) VALUES (?, ?, ?, ?, ?, ?)";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("iisssi", $auditoria_id, $auditor_id, $file_name, $relative_path, $file['type'], $file['size']);
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Fichero subido correctamente.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error al guardar en la base de datos.']);
            }
            $stmt->close();
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al preparar la consulta.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al mover el fichero subido.']);
    }
}

function handle_list($conn, $auditor_id) {
    $auditoria_id = $_GET['auditoria_id'] ?? 0;
    if (empty($auditoria_id)) {
        echo json_encode([]);
        return;
    }

    if (!check_permission($conn, $auditoria_id, $auditor_id)) {
        echo json_encode([]);
        return;
    }

    $sql = "SELECT d.*, u.nombre as usuario_nombre FROM documentos_auditoria d JOIN usuarios u ON d.usuario_id = u.id WHERE d.auditoria_id = ? ORDER BY d.fecha_subida DESC";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $auditoria_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $documentos = $result->fetch_all(MYSQLI_ASSOC);
        echo json_encode($documentos);
        $stmt->close();
    }
}

function handle_delete($conn, $auditor_id) {
    $doc_id = $_GET['doc_id'] ?? 0;
    if (empty($doc_id)) {
        echo json_encode(['success' => false, 'message' => 'ID de documento no proporcionado.']);
        return;
    }

    $sql_select = "SELECT ruta_archivo, auditoria_id FROM documentos_auditoria WHERE id = ?";
    if ($stmt_select = $conn->prepare($sql_select)) {
        $stmt_select->bind_param("i", $doc_id);
        $stmt_select->execute();
        $stmt_select->bind_result($ruta_archivo, $auditoria_id);
        $stmt_select->fetch();
        $stmt_select->close();

        if (!$ruta_archivo || !check_permission($conn, $auditoria_id, $auditor_id)) {
             echo json_encode(['success' => false, 'message' => 'Documento no encontrado o sin permiso para eliminarlo.']);
             return;
        }

        if (unlink('../' . $ruta_archivo)) {
            $sql_delete = "DELETE FROM documentos_auditoria WHERE id = ?";
            if ($stmt_delete = $conn->prepare($sql_delete)) {
                $stmt_delete->bind_param("i", $doc_id);
                if ($stmt_delete->execute()) {
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Error al eliminar de la base de datos.']);
                }
                $stmt_delete->close();
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al eliminar el fichero físico.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al buscar el documento.']);
    }
}

function check_permission($conn, $auditoria_id, $user_id) {
    $sql = "SELECT id FROM auditorias WHERE id = ? AND creador_id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ii", $auditoria_id, $user_id);
        $stmt->execute();
        $stmt->store_result();
        $num_rows = $stmt->num_rows;
        $stmt->close();
        return $num_rows > 0;
    }
    return false;
}

$conn->close();
?>