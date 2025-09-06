<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'cliente') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$auditoria_id = isset($_GET['auditoria_id']) ? (int)$_GET['auditoria_id'] : 0;
$muestra_id = isset($_GET['muestra_id']) ? $_GET['muestra_id'] : 'all';

if ($auditoria_id === 0) {
    echo json_encode(['error' => 'Invalid audit ID']);
    exit;
}

// Get audit details
$stmt_audit = $conn->prepare("SELECT nivel_conformidad, normativa, normativa_version, elementos_a_auditar, elementos_totales FROM auditorias WHERE id = ?");
$stmt_audit->bind_param("i", $auditoria_id);
$stmt_audit->execute();
$auditoria = $stmt_audit->get_result()->fetch_assoc();
$stmt_audit->close();

if (!$auditoria) {
    echo json_encode(['error' => 'Audit not found']);
    exit;
}

// Calculate total applicable criteria
$levels_to_include = [];
if ($auditoria['nivel_conformidad'] === 'A') $levels_to_include = ['A'];
if ($auditoria['nivel_conformidad'] === 'AA') $levels_to_include = ['A', 'AA'];
if ($auditoria['nivel_conformidad'] === 'AAA') $levels_to_include = ['A', 'AA', 'AAA'];

$total_criterios_aplicables = 0;
if (!empty($levels_to_include) && !empty($auditoria['normativa']) && !empty($auditoria['normativa_version'])) {
    $params_total = [];
    $sql_total = "SELECT COUNT(*) FROM normativa_puntos_control WHERE normativa_nombre = ?";
    $params_total[] = $auditoria['normativa'];

    if ($auditoria['normativa'] === 'WCAG' && $auditoria['normativa_version'] === '2.2') {
        $sql_total .= " AND normativa_version IN ('2.0', '2.1', '2.2')";
    } else {
        $sql_total .= " AND normativa_version = ?";
        $params_total[] = $auditoria['normativa_version'];
    }

    $placeholders = implode(',', array_fill(0, count($levels_to_include), '?'));
    $sql_total .= " AND nivel_conformidad IN ($placeholders)";
    $params_total = array_merge($params_total, $levels_to_include);

    $types_total = str_repeat('s', count($params_total));

    $stmt_total = $conn->prepare($sql_total);
    $stmt_total->bind_param($types_total, ...$params_total);
    $stmt_total->execute();
    $stmt_total->bind_result($total_criterios_aplicables);
    $stmt_total->fetch();
    $stmt_total->close();
}

// Calculate fulfilled criteria
$sql_eval_results = "
    (SELECT r.resultado, npc.nivel_conformidad FROM auditoria_resultados r JOIN normativa_puntos_control npc ON r.punto_control_id = npc.id WHERE r.auditoria_id = ?)
    UNION ALL
    (SELECT r2.resultado, npc2.nivel_conformidad FROM evaluacion_directa_resultados r2 JOIN normativa_puntos_control npc2 ON r2.punto_control_id = npc2.id WHERE r2.auditoria_id = ?)
";
$params_eval = [$auditoria_id, $auditoria_id];
$types_eval = "ii";

if ($muestra_id !== 'all') {
    $sql_eval_results = "
        (SELECT r.resultado, npc.nivel_conformidad FROM auditoria_resultados r JOIN normativa_puntos_control npc ON r.punto_control_id = npc.id WHERE r.auditoria_id = ? AND r.muestra_id = ?)
        UNION ALL
        (SELECT r2.resultado, npc2.nivel_conformidad FROM evaluacion_directa_resultados r2 JOIN normativa_puntos_control npc2 ON r2.punto_control_id = npc2.id WHERE r2.auditoria_id = ? AND r2.muestra_id = ?)
    ";
    $params_eval = [$auditoria_id, $muestra_id, $auditoria_id, $muestra_id];
    $types_eval = "iiii";
}

$stmt_eval_results = $conn->prepare($sql_eval_results);
$stmt_eval_results->bind_param($types_eval, ...$params_eval);
$stmt_eval_results->execute();
$result_eval_results = $stmt_eval_results->get_result();

$cumplidos_aplicables = 0;
while ($row = $result_eval_results->fetch_assoc()) {
    if (in_array($row['nivel_conformidad'], $levels_to_include)) {
        if ($row['resultado'] === 'Cumple') {
            $cumplidos_aplicables++;
        }
    }
}
$stmt_eval_results->close();

$proporcion_cumplidos_kpi = ($total_criterios_aplicables > 0) ? round(($cumplidos_aplicables / $total_criterios_aplicables) * 100, 2) : 0;

// Get total findings
$sql_findings = "SELECT COUNT(*) FROM auditoria_hallazgos WHERE auditoria_id = ?";
$params_findings = [$auditoria_id];
$types_findings = "i";

$stmt_findings = $conn->prepare($sql_findings);
$stmt_findings->bind_param($types_findings, ...$params_findings);
$stmt_findings->execute();
$stmt_findings->bind_result($numero_hallazgos_kpi);
$stmt_findings->fetch();
$stmt_findings->close();

$cobertura_paginas_kpi = ($auditoria['elementos_a_auditar'] > 0) ? round(($auditoria['elementos_totales'] / $auditoria['elementos_a_auditar']) * 100, 2) : 0;

$conn->close();

echo json_encode([
    'proporcion_cumplidos_kpi' => $proporcion_cumplidos_kpi,
    'numero_hallazgos_kpi' => $numero_hallazgos_kpi,
    'cobertura_paginas_kpi' => $cobertura_paginas_kpi
]);
?>