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
require_once 'functions_progress.php';
require_once 'wcag_criteria.php';

$response = ['success' => false, 'message' => 'Acceso no autorizado.'];

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || ($_SESSION["rol"] !== 'auditor' && $_SESSION["rol"] !== 'cliente')) {
    echo json_encode($response);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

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
        case 'get_bloques':
            global $wcag_criteria;
            $bloques = array_keys($wcag_criteria);
            $response = ['success' => true, 'data' => $bloques];
            break;

        case 'get_puntos':
            $auditoria_id = $_GET['auditoria_id'] ?? 0;
            $muestra_id = $_GET['muestra_id'] ?? 0;
            $bloque_filtro = $_GET['bloque'] ?? null; // Nuevo parámetro para filtrar por bloque

            if (!check_permission($conn, $user_id, $auditoria_id) || empty($muestra_id)) {
                $response['message'] = 'ID de auditoría o muestra inválido.';
                break;
            }

            $sql_auditoria = "SELECT normativa, nivel_conformidad FROM auditorias WHERE id = ?";
            $stmt_auditoria = $conn->prepare($sql_auditoria);
            $stmt_auditoria->bind_param("i", $auditoria_id);
            $stmt_auditoria->execute();
            $auditoria_details = $stmt_auditoria->get_result()->fetch_assoc();
            $stmt_auditoria->close();

            if (!$auditoria_details || empty($auditoria_details['normativa'])) {
                $response['message'] = 'No se pudieron obtener los detalles de la normativa de la auditoría.';
                break;
            }

            $normativa_parts = explode(' ', $auditoria_details['normativa'], 2);
            $normativa_nombre = $normativa_parts[0];
            $normativa_version = $normativa_parts[1] ?? null;
            $nivel_conformidad_auditoria = $auditoria_details['nivel_conformidad'];

            $niveles_permitidos = [];
            switch ($nivel_conformidad_auditoria) {
                case 'AAA':
                    $niveles_permitidos[] = 'AAA';
                case 'AA':
                    $niveles_permitidos[] = 'AA';
                case 'A':
                    $niveles_permitidos[] = 'A';
                    break;
            }

            $puntos_control_filtrados = [];

            // Load criteria based on normative (currently only WCAG is supported)
            if (strtoupper($normativa_nombre) === 'WCAG') {
                // $wcag_criteria is loaded via require_once 'wcag_criteria.php'; at the top
                foreach ($wcag_criteria as $bloque_nombre => $criterios_bloque) {
                    // Apply block filter if specified
                    if ($bloque_filtro && $bloque_nombre !== $bloque_filtro) {
                        continue;
                    }
                    foreach ($criterios_bloque as $punto_ref => $descripcion_completa) {
                        // Extract level from description (e.g., "Info and Relationships (A)")
                        preg_match('/\((A|AA|AAA)\)$/', $descripcion_completa, $matches);
                        $nivel_criterio = $matches[1] ?? null;

                        if ($nivel_criterio && in_array($nivel_criterio, $niveles_permitidos)) {
                            $principio_map = [
                '1' => '1. Perceptible',
                '2' => '2. Operable',
                '3' => '3. Comprensible',
                '4' => '4. Robusto',
            ];

            // Extract principle and guideline from the point reference (e.g., 1.3.1 -> Principle 1, Guideline 3)
            $parts = explode('.', $punto_ref);
            $principio_num = $parts[0] ?? '';
            $principio = $principio_map[$principio_num] ?? '';
            $pauta = $parts[1] ?? '';

                            $puntos_control_filtrados[] = [
                                'punto_control_ref' => $punto_ref,
                                'descripcion' => $descripcion_completa,
                                'nivel_conformidad' => $nivel_criterio,
                                'bloque' => $bloque_nombre,
                                'principio' => $principio,
                                'pauta' => $pauta
                            ];
                        }
                    }
                }
            }
            // Add logic for other normatives (e.g., ATAG) here if needed in the future

            // Fetch existing results for the current audit and sample
            $resultados_existentes = [];
            $sql_resultados = "SELECT punto_control_id, resultado FROM auditoria_resultados WHERE auditoria_id = ? AND muestra_id = ?";
            $stmt_resultados = $conn->prepare($sql_resultados);
            $stmt_resultados->bind_param("ii", $auditoria_id, $muestra_id);
            $stmt_resultados->execute();
            $result_resultados = $stmt_resultados->get_result();
            while ($row = $result_resultados->fetch_assoc()) {
                $resultados_existentes[$row['punto_control_id']] = $row['resultado'];
            }
            $stmt_resultados->close();

            // Merge filtered points with their results and fetch hallazgos
            $puntos_con_resultados = [];
            foreach ($puntos_control_filtrados as $punto) {
                $punto_id = null;
                // Try to find the point_control_id from the database based on ref and normative
                $sql_get_punto_id = "SELECT id FROM normativa_puntos_control WHERE punto_control_ref = ? AND normativa_nombre = ? AND nivel_conformidad = ? AND bloque = ?";
                $stmt_get_punto_id = $conn->prepare($sql_get_punto_id);
                $stmt_get_punto_id->bind_param("ssss", $punto['punto_control_ref'], $normativa_nombre, $punto['nivel_conformidad'], $punto['bloque']);
                $stmt_get_punto_id->execute();
                $result_punto_id = $stmt_get_punto_id->get_result();
                if ($row_punto_id = $result_punto_id->fetch_assoc()) {
                    $punto_id = $row_punto_id['id'];
                } else {
                    // If not found, insert it into normativa_puntos_control
                    $sql_insert_punto = "INSERT INTO normativa_puntos_control (normativa_nombre, normativa_version, nivel_conformidad, punto_control_ref, descripcion, bloque, principio, pauta) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt_insert_punto = $conn->prepare($sql_insert_punto);
                    $stmt_insert_punto->bind_param("ssssssss", $normativa_nombre, $normativa_version, $punto['nivel_conformidad'], $punto['punto_control_ref'], $punto['descripcion'], $punto['bloque'], $punto['principio'], $punto['pauta']);
                    $stmt_insert_punto->execute();
                    $punto_id = $stmt_insert_punto->insert_id;
                    $stmt_insert_punto->close();
                }
                $stmt_get_punto_id->close();

                $punto['id'] = $punto_id;
                $punto['resultado'] = $resultados_existentes[$punto_id] ?? null;

                // Fetch hallazgos for this punto_id and muestra_id
                $hallazgos = [];
                $sql_hallazgos = "SELECT id, descripcion_hallazgo, recomendacion, prioridad FROM auditoria_hallazgos WHERE auditoria_id = ? AND punto_control_id = ? AND muestra_id = ?";
                $stmt_hallazgos = $conn->prepare($sql_hallazgos);
                $stmt_hallazgos->bind_param("iii", $auditoria_id, $punto_id, $muestra_id);
                $stmt_hallazgos->execute();
                $result_hallazgos = $stmt_hallazgos->get_result();
                while ($h = $result_hallazgos->fetch_assoc()) {
                    $hallazgos[] = $h;
                }
                $stmt_hallazgos->close();
                $punto['hallazgos'] = $hallazgos;

                $puntos_con_resultados[] = $punto;
            }

            $response = ['success' => true, 'data' => $puntos_con_resultados];
            break;

        case 'get_puntos_flat':
            $auditoria_id = $_GET['auditoria_id'] ?? 0;
            if (!check_permission($conn, $user_id, $auditoria_id)) {
                break;
            }

            $sql = "SELECT id, punto_control_ref, descripcion FROM normativa_puntos_control";
            $result = $conn->query($sql);
            $puntos = [];
            while($row = $result->fetch_assoc()) {
                $puntos[] = $row;
            }
            $response['success'] = true;
            $response['data'] = $puntos;
            break;

        case 'save_resultado':
            $auditoria_id = $_POST['auditoria_id'] ?? 0;
            if (!check_permission($conn, $user_id, $auditoria_id)) {
                break;
            }
            $punto_control_id = $_POST['punto_control_id'] ?? 0;
            $muestra_id = $_POST['muestra_id'] ?? 0;
            $resultado = $_POST['resultado'] ?? '';

            if (empty($punto_control_id) || empty($muestra_id) || empty($resultado)) {
                $response['message'] = 'Datos incompletos para guardar.';
                break;
            }

            $sql_save = "INSERT INTO auditoria_resultados (auditoria_id, punto_control_id, muestra_id, resultado) 
                         VALUES (?, ?, ?, ?) 
                         ON DUPLICATE KEY UPDATE resultado = VALUES(resultado)";
            
            $stmt_save = $conn->prepare($sql_save);
            $stmt_save->bind_param("iiis", $auditoria_id, $punto_control_id, $muestra_id, $resultado);
            if ($stmt->execute()) {
                    $response['success'] = true;
                    recalculate_and_update_audit_progress($auditoria_id);
                } else {
                $response['message'] = 'Error al guardar el resultado.';
            }
            $stmt_save->close();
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