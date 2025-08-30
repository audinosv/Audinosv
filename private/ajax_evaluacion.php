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

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

function check_permission($conn, $user_id, $auditoria_id) {
    $sql = "SELECT id FROM auditorias WHERE id = ? AND creador_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $auditoria_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    return $result->num_rows === 1;
}

try {
    switch ($action) {
        case 'save_evaluacion_bloque':
            $auditoria_id = $_POST['auditoria_id'] ?? 0;
            if (!check_permission($conn, $user_id, $auditoria_id)) {
                break;
            }
            $bloque = $_POST['bloque'] ?? '';
            $punto_ref = $_POST['punto_ref'] ?? '';
            $resultado = $_POST['resultado'] ?? '';
            $observaciones = $_POST['observaciones'] ?? '';

            if (empty($bloque) || empty($punto_ref) || empty($resultado)) {
                $response['message'] = 'Datos incompletos para guardar.';
                break;
            }

            $sql_get_punto_id = "SELECT id FROM normativa_puntos_control WHERE punto_control_ref = ?";
            $stmt_get_punto_id = $conn->prepare($sql_get_punto_id);
            $stmt_get_punto_id->bind_param("s", $punto_ref);
            $stmt_get_punto_id->execute();
            $result_punto_id = $stmt_get_punto_id->get_result();
            if ($row_punto_id = $result_punto_id->fetch_assoc()) {
                $punto_control_id = $row_punto_id['id'];
            } else {
                $response['message'] = 'Punto de control no encontrado.';
                break;
            }
            $stmt_get_punto_id->close();

            $sql_save = "INSERT INTO auditoria_resultados (auditoria_id, punto_control_id, resultado, observaciones) 
                         VALUES (?, ?, ?, ?) 
                         ON DUPLICATE KEY UPDATE resultado = VALUES(resultado), observaciones = VALUES(observaciones)";
            
            $stmt_save = $conn->prepare($sql_save);
            $stmt_save->bind_param("iiss", $auditoria_id, $punto_control_id, $resultado, $observaciones);
            if ($stmt_save->execute()) {
                $response = ['success' => true, 'message' => 'Evaluación guardada.'];
            } else {
                $response['message'] = 'Error al guardar la evaluación.';
            }
            $stmt_save->close();
            break;

        case 'save_evaluacion_directa':
            $auditoria_id = $_POST['auditoria_id'] ?? 0;
            if (!check_permission($conn, $user_id, $auditoria_id)) {
                break;
            }

            $resultados = $_POST['resultado'] ?? [];
            $comentarios = $_POST['comentarios'] ?? [];

            $all_saved = true;
            foreach ($resultados as $punto_control_id => $resultado) {
                if ($resultado !== 'No Evaluado') {
                    $comentario = $comentarios[$punto_control_id] ?? '';

                    $sql_save = "INSERT INTO evaluacion_directa_resultados (auditoria_id, punto_control_id, resultado, comentarios) 
                                 VALUES (?, ?, ?, ?) 
                                 ON DUPLICATE KEY UPDATE resultado = VALUES(resultado), comentarios = VALUES(comentarios)";
                    
                    $stmt_save = $conn->prepare($sql_save);
                    $stmt_save->bind_param("iiss", $auditoria_id, $punto_control_id, $resultado, $comentario);
                    if (!$stmt_save->execute()) {
                        $all_saved = false;
                        error_log("Error al guardar resultado para punto_control_id $punto_control_id: " . $stmt_save->error);
                    }
                    $stmt_save->close();
                }
            }

            if ($all_saved) {
                $response = ['success' => true, 'message' => 'Evaluación directa guardada con éxito.'];
            } else {
                $response = ['success' => false, 'message' => 'Ocurrió un error al guardar algunos resultados.'];
            }
            break;

        case 'get_muestras':
            $auditoria_id = $_GET['auditoria_id'] ?? 0;
            if (!check_permission($conn, $user_id, $auditoria_id)) {
                break;
            }
            $sql_muestras = "SELECT id, tipo_elemento, descripcion_elemento FROM auditoria_muestra WHERE auditoria_id = ?";
            $stmt_muestras = $conn->prepare($sql_muestras);
            $stmt_muestras->bind_param("i", $auditoria_id);
            $stmt_muestras->execute();
            $result_muestras = $stmt_muestras->get_result();
            $muestras = $result_muestras->fetch_all(MYSQLI_ASSOC);
            $stmt_muestras->close();
            $response = ['success' => true, 'data' => $muestras];
            break;

        case 'create_hallazgo':
            $auditoria_id = filter_input(INPUT_POST, 'auditoria_id', FILTER_VALIDATE_INT);
            if (!$auditoria_id || !check_permission($conn, $user_id, $auditoria_id)) {
                $response['message'] = 'Permiso denegado para esta auditoría.';
                break;
            }

            // Recoger y sanear todos los datos del formulario
            $muestra_id = filter_input(INPUT_POST, 'pagina_web_id', FILTER_VALIDATE_INT);
            $punto_control_id = filter_input(INPUT_POST, 'punto_control_id', FILTER_VALIDATE_INT);
            $descripcion_hallazgo = filter_input(INPUT_POST, 'descripcion_hallazgo', FILTER_SANITIZE_STRING);
            $pasos_reproducir = filter_input(INPUT_POST, 'pasos_reproducir', FILTER_SANITIZE_STRING);
            $resultado_actual = filter_input(INPUT_POST, 'resultado_actual', FILTER_SANITIZE_STRING);
            $resultado_esperado = filter_input(INPUT_POST, 'resultado_esperado', FILTER_SANITIZE_STRING);
            $tipo_evidencia = filter_input(INPUT_POST, 'tipo_evidencia', FILTER_SANITIZE_STRING);
            $impacto_funcional = filter_input(INPUT_POST, 'impacto_funcional', FILTER_SANITIZE_STRING);
            $severidad = filter_input(INPUT_POST, 'severidad', FILTER_SANITIZE_STRING);
            $recomendacion = filter_input(INPUT_POST, 'recomendacion', FILTER_SANITIZE_STRING);
            $prioridad = filter_input(INPUT_POST, 'prioridad', FILTER_SANITIZE_STRING);
            
            // Procesar discapacidades afectadas
            $discapacidades_afectadas_raw = $_POST['discapacidades_afectadas'] ?? '[]';
            $discapacidades_afectadas_array = json_decode($discapacidades_afectadas_raw, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $discapacidades_afectadas_array = [];
            }
            $discapacidades_afectadas = json_encode($discapacidades_afectadas_array);

            if (!$muestra_id || !$punto_control_id || empty($descripcion_hallazgo)) {
                $response['message'] = 'Faltan datos obligatorios (muestra, criterio o descripción).';
                break;
            }

            // Gestión de la subida del fichero de evidencia
            $ruta_evidencia = null;
            if (isset($_FILES['fichero_evidencia']) && $_FILES['fichero_evidencia']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../uploads/hallazgos/';
                if (!is_dir($upload_dir)) {
                    if (!mkdir($upload_dir, 0777, true)) {
                        $response['message'] = 'Error al crear el directorio de subida.';
                        break;
                    }
                }
                
                $file_name = uniqid('auditoria_' . $auditoria_id . '_') . '_' . basename($_FILES['fichero_evidencia']['name']);
                $target_file = $upload_dir . $file_name;

                if (move_uploaded_file($_FILES['fichero_evidencia']['tmp_name'], $target_file)) {
                    $ruta_evidencia = 'uploads/hallazgos/' . $file_name; // Guardar ruta relativa
                } else {
                    $response['message'] = 'Error al mover el fichero subido.';
                    break;
                }
            }

            // Insertar en la base de datos
            $sql = "INSERT INTO auditoria_hallazgos (
                        auditoria_id, muestra_id, punto_control_id, descripcion_hallazgo, 
                        pasos_reproducir, resultado_actual, resultado_esperado, 
                        tipo_evidencia, ruta_evidencia, impacto_funcional, severidad, 
                        discapacidades_afectadas, recomendacion, prioridad
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param(
                    "iiisssssssssss",
                    $auditoria_id,
                    $muestra_id,
                    $punto_control_id,
                    $descripcion_hallazgo,
                    $pasos_reproducir,
                    $resultado_actual,
                    $resultado_esperado,
                    $tipo_evidencia,
                    $ruta_evidencia,
                    $impacto_funcional,
                    $severidad,
                    $discapacidades_afectadas,
                    $recomendacion,
                    $prioridad
                );

                if ($stmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'Hallazgo guardado con éxito.';
                } else {
                    $response['message'] = 'Error al guardar el hallazgo en la base de datos: ' . $stmt->error;
                }
                $stmt->close();
            } else {
                $response['message'] = 'Error al preparar la consulta: ' . $conn->error;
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
?>
