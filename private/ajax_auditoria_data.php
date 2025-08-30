<?php
header('Content-Type: application/json');
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();
require_once '../config/database.php';

$response = ['success' => false, 'message' => 'Acceso no autorizado.'];

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'auditor') {
    echo json_encode($response);
    exit;
}

$auditor_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

function check_permission($conn, $auditor_id, $auditoria_id) {
    $sql = "SELECT id FROM auditorias WHERE id = ? AND creador_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $auditoria_id, $auditor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    return $result->num_rows === 1;
}

if ($action === 'get_tecnologias') {
    $auditoria_id = $_GET['auditoria_id'] ?? 0;
    if (!check_permission($conn, $auditor_id, $auditoria_id)) {
        echo json_encode($response);
        exit;
    }

    $sql = "SELECT tipo_tecnologia, nombre_tecnologia, version_tecnologia FROM auditoria_entorno_tecnologia WHERE auditoria_id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $auditoria_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $response['data'] = $result->fetch_all(MYSQLI_ASSOC);
        $response['success'] = true;
        $stmt->close();
    }

} elseif ($action === 'get_dispositivos') {
    $auditoria_id = $_GET['auditoria_id'] ?? 0;
    if (!check_permission($conn, $auditor_id, $auditoria_id)) {
        echo json_encode($response);
        exit;
    }

    $sql = "SELECT tipo_dispositivo, sistema_operativo, version_so FROM auditoria_entorno_dispositivos WHERE auditoria_id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $auditoria_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $response['data'] = $result->fetch_all(MYSQLI_ASSOC);
        $response['success'] = true;
        $stmt->close();
    }
} elseif ($action === 'get_summary_stats') {
    $auditoria_id = $_GET['auditoria_id'] ?? 0;
    
    $sql_check = "SELECT id, normativa, nivel_conformidad, porcentaje_progreso FROM auditorias WHERE id = ? AND creador_id = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("ii", $auditoria_id, $auditor_id);
    $stmt_check->execute();
    $auditoria_info = $stmt_check->get_result()->fetch_assoc();
    $stmt_check->close();

    if (!$auditoria_info) {
        echo json_encode($response);
        exit;
    }

    // 1. Stats de resultados
    $sql_resultados = "SELECT resultado, COUNT(id) as count FROM evaluacion_directa_resultados WHERE auditoria_id = ? GROUP BY resultado";
    $stmt_resultados = $conn->prepare($sql_resultados);
    $stmt_resultados->bind_param("i", $auditoria_id);
    $stmt_resultados->execute();
    $result_resultados = $stmt_resultados->get_result();
    $stats_resultados = ['Cumple' => 0, 'No Cumple' => 0, 'No Aplica' => 0, 'No Seguro' => 0];
    while ($row = $result_resultados->fetch_assoc()) {
        if (isset($stats_resultados[$row['resultado']])) {
            $stats_resultados[$row['resultado']] = (int)$row['count'];
        }
    }
    $stmt_resultados->close();

    // 2. Stats de hallazgos por prioridad
    $sql_hallazgos_prioridad = "SELECT prioridad, COUNT(id) as count FROM auditoria_hallazgos WHERE auditoria_id = ? GROUP BY prioridad";
    $stmt_hallazgos_prioridad = $conn->prepare($sql_hallazgos_prioridad);
    $stmt_hallazgos_prioridad->bind_param("i", $auditoria_id);
    $stmt_hallazgos_prioridad->execute();
    $result_hallazgos_prioridad = $stmt_hallazgos_prioridad->get_result();
    $stats_hallazgos_prioridad = ['Crítica' => 0, 'Alta' => 0, 'Media' => 0, 'Baja' => 0];
    while ($row = $result_hallazgos_prioridad->fetch_assoc()) {
        if (isset($stats_hallazgos_prioridad[$row['prioridad']])) {
            $stats_hallazgos_prioridad[$row['prioridad']] = (int)$row['count'];
        }
    }
    $stmt_hallazgos_prioridad->close();

    // 3. Total de puntos de control de la normativa aplicables
    $niveles_permitidos = [];
    switch ($auditoria_info['nivel_conformidad']) {
        case 'AAA': $niveles_permitidos[] = 'AAA';
        case 'AA':  $niveles_permitidos[] = 'AA';
        case 'A':   $niveles_permitidos[] = 'A';
    }

    $placeholders = implode(',', array_fill(0, count($niveles_permitidos), '?'));
    $sql_total_pc = "SELECT COUNT(id) as total FROM normativa_puntos_control WHERE normativa_nombre = ? AND nivel_conformidad IN ($placeholders)";
    $stmt_total_pc = $conn->prepare($sql_total_pc);
    
    $params = [$auditoria_info['normativa']];
    $types = 's' . str_repeat('s', count($niveles_permitidos));
    $stmt_total_pc->bind_param($types, ...$params, ...$niveles_permitidos);
    
    $stmt_total_pc->execute();
    $total_pc = $stmt_total_pc->get_result()->fetch_assoc()['total'] ?? 0;
    $stmt_total_pc->close();

    // 4. Historial de evolución
    $sql_historial = "SELECT h.fecha_cambio, h.estado_anterior, h.estado_nuevo, u.nombre as usuario_nombre 
                      FROM auditoria_historial_estado h 
                      LEFT JOIN usuarios u ON h.usuario_id = u.id 
                      WHERE h.auditoria_id = ? 
                      ORDER BY h.fecha_cambio DESC";
    $stmt_historial = $conn->prepare($sql_historial);
    $stmt_historial->bind_param("i", $auditoria_id);
    $stmt_historial->execute();
    $historial = $stmt_historial->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_historial->close();

    // 5. Hallazgos por Principio
    $sql_hallazgos_principio = "SELECT npc.principio, COUNT(ah.id) as count 
                                FROM auditoria_hallazgos ah
                                JOIN normativa_puntos_control npc ON ah.punto_control_id = npc.id
                                WHERE ah.auditoria_id = ? AND npc.principio IS NOT NULL
                                GROUP BY npc.principio
                                ORDER BY count DESC";
    $stmt_hallazgos_principio = $conn->prepare($sql_hallazgos_principio);
    $stmt_hallazgos_principio->bind_param("i", $auditoria_id);
    $stmt_hallazgos_principio->execute();
    $hallazgos_por_principio = $stmt_hallazgos_principio->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_hallazgos_principio->close();

    $response['success'] = true;
    $response['data'] = [
        'progreso_total' => $auditoria_info['porcentaje_progreso'] ?? 0,
        'resultados' => $stats_resultados,
        'hallazgos_prioridad' => $stats_hallazgos_prioridad,
        'hallazgos_principio' => $hallazgos_por_principio,
        'total_puntos_control' => (int)$total_pc,
        'historial' => $historial
    ];
} elseif ($action === 'save_active_tab') {
    $auditoria_id = $_POST['auditoria_id'] ?? 0;
    $active_tab = $_POST['active_tab'] ?? NULL;

    if (!check_permission($conn, $auditor_id, $auditoria_id)) {
        echo json_encode($response);
        exit;
    }

    $sql = "UPDATE auditorias SET active_audit_tab = ? WHERE id = ? AND creador_id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("sii", $active_tab, $auditoria_id, $auditor_id);
        if ($stmt->execute()) {
            $response['success'] = true;
        } else {
            $response['message'] = 'Error al guardar la pestaña activa.';
        }
        $stmt->close();
    } else {
        $response['message'] = 'Error al preparar la consulta para guardar la pestaña activa.';
    }
} elseif ($action === 'check_email_exists') {
    $email = $_GET['email'] ?? '';
    
    if (empty($email)) {
        $response['message'] = 'Email no proporcionado.';
        echo json_encode($response);
        exit;
    }

    $sql = "SELECT COUNT(*) FROM usuarios WHERE email = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();
        $response['success'] = true;
        $response['exists'] = ($count > 0);
    } else {
        $response['message'] = 'Error al verificar el email.';
    }
}

$conn->close();
echo json_encode($response);