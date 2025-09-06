<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'cliente') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$auditoria_id = isset($_GET['auditoria_id']) ? (int)$_GET['auditoria_id'] : 0;
$muestra_id = isset($_GET['muestra_id']) ? $_GET['muestra_id'] : 'all'; // 'all' or specific muestra_id

if ($auditoria_id === 0) {
    echo json_encode(['error' => 'Invalid audit ID']);
    exit;
}

// 1. Get audit details (normative, version, level)
$stmt_audit = $conn->prepare("SELECT nivel_conformidad, normativa, normativa_version FROM auditorias WHERE id = ?");
$stmt_audit->bind_param("i", $auditoria_id);
$stmt_audit->execute();
$auditoria = $stmt_audit->get_result()->fetch_assoc();
$stmt_audit->close();

if (!$auditoria) {
    echo json_encode(['error' => 'Audit not found']);
    exit;
}

$audit_normativa = $auditoria['normativa'];
$audit_version = $auditoria['normativa_version'];
$audit_level = $auditoria['nivel_conformidad'];

$levels_to_include = [];
if ($audit_level === 'A') $levels_to_include = ['A'];
if ($audit_level === 'AA') $levels_to_include = ['A', 'AA'];
if ($audit_level === 'AAA') $levels_to_include = ['A', 'AA', 'AAA'];

// 2. Get all findings for the audit/muestra
$no_cumple_criteria_ids = [];
$sql_no_cumple = "SELECT DISTINCT punto_control_id FROM auditoria_hallazgos WHERE auditoria_id = ?";
$params = [$auditoria_id];
$types = "i";

if ($muestra_id !== 'all') {
    $sql_no_cumple .= " AND muestra_id = ?";
    $params[] = $muestra_id;
    $types .= "i";
}

$stmt_no_cumple = $conn->prepare($sql_no_cumple);
$stmt_no_cumple->bind_param($types, ...$params);
$stmt_no_cumple->execute();
$result_no_cumple = $stmt_no_cumple->get_result();
while ($row = $result_no_cumple->fetch_assoc()) {
    $no_cumple_criteria_ids[] = $row['punto_control_id'];
}
$stmt_no_cumple->close();

// 3. Calculate total applicable criteria
$total_criterios_aplicables = 0;
if (!empty($levels_to_include) && !empty($audit_normativa) && !empty($audit_version)) {
    $params_total = [];
    $sql_total = "SELECT COUNT(*) FROM normativa_puntos_control WHERE normativa_nombre = ?";
    $params_total[] = $audit_normativa;

    if ($audit_normativa === 'WCAG' && $audit_version === '2.2') {
        $sql_total .= " AND normativa_version IN ('2.0', '2.1', '2.2')";
    } else {
        $sql_total .= " AND normativa_version = ?";
        $params_total[] = $audit_version;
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

// 4. Calculate 'Cumple', 'No Aplica', 'No Seguro' from evaluation results
$count_cumple = 0;
$count_no_aplica = 0;
$count_no_seguro = 0;

$sql_eval_results = "
    (SELECT r.punto_control_id, r.resultado FROM auditoria_resultados r WHERE r.auditoria_id = ?)
    UNION ALL
    (SELECT r2.punto_control_id, r2.resultado FROM evaluacion_directa_resultados r2 WHERE r2.auditoria_id = ?)
";
$params_eval = [$auditoria_id, $auditoria_id];
$types_eval = "ii";

if ($muestra_id !== 'all') {
    // When a specific page is selected, we don't show 'No Evaluado' in the same way.
    // The context is the page itself, not the entire audit.
    $sql_eval_results = "
        (SELECT r.punto_control_id, r.resultado FROM auditoria_resultados r WHERE r.auditoria_id = ? AND r.muestra_id = ?)
        UNION ALL
        (SELECT r2.punto_control_id, r2.resultado FROM evaluacion_directa_resultados r2 WHERE r2.auditoria_id = ? AND r2.muestra_id = ?)
    ";
    $params_eval = [$auditoria_id, $muestra_id, $auditoria_id, $muestra_id];
    $types_eval = "iiii";
} else {
    $sql_eval_results = "
        (SELECT r.punto_control_id, r.resultado FROM auditoria_resultados r WHERE r.auditoria_id = ?)
        UNION ALL
        (SELECT r2.punto_control_id, r2.resultado FROM evaluacion_directa_resultados r2 WHERE r2.auditoria_id = ?)
    ";
    $params_eval = [$auditoria_id, $auditoria_id];
    $types_eval = "ii";
}

$stmt_eval_results = $conn->prepare($sql_eval_results);
$stmt_eval_results->bind_param($types_eval, ...$params_eval);
$stmt_eval_results->execute();
$result_eval_results = $stmt_eval_results->get_result();

$evaluated_criteria_ids = [];
$results_by_criteria = [];
while ($row = $result_eval_results->fetch_assoc()) {
    $evaluated_criteria_ids[] = $row['punto_control_id'];
    $results_by_criteria[$row['punto_control_id']] = $row['resultado'];
}
$stmt_eval_results->close();

// 4.5. Consolidate counts
$final_no_cumple_ids = $no_cumple_criteria_ids;
$count_cumple = 0;
$count_no_aplica = 0;
$count_no_seguro = 0;

foreach ($results_by_criteria as $criterion_id => $resultado) {
    if (in_array($criterion_id, $final_no_cumple_ids)) {
        // This criterion has a finding, so it's definitively 'No Cumple'.
        // We don't need to do anything here as it's already in the list.
        continue;
    }
    switch ($resultado) {
        case 'Cumple':
            $count_cumple++;
            break;
        case 'No Aplica':
            $count_no_aplica++;
            break;
        case 'No Seguro':
            $count_no_seguro++;
            break;
        case 'No Cumple':
            // This case handles 'No Cumple' from results tables that don't have a finding.
            if (!in_array($criterion_id, $final_no_cumple_ids)) {
                $final_no_cumple_ids[] = $criterion_id;
            }
            break;
    }
}

$count_no_cumple = count(array_unique($final_no_cumple_ids));

// Total evaluated criteria (excluding those with findings, as findings are definitive 'No Cumple')
$total_evaluated_from_results = $count_cumple + $count_no_aplica + $count_no_seguro + $count_no_cumple;

// 5. Calculate 'No Evaluado'
if ($muestra_id !== 'all') {
    // For a specific page, we don't calculate 'No Evaluado' against the grand total.
    // We just show the results we have for that page.
    $count_no_evaluado = 0;
} else {
    $count_no_evaluado = $total_criterios_aplicables - $total_evaluated_from_results;
    if ($count_no_evaluado < 0) $count_no_evaluado = 0; // Prevent negative values
}

$labels = ['Cumple', 'No Cumple', 'No Aplica', 'No Seguro', 'No Evaluado'];
// If a specific page is selected, and there are no results, we should show that.
if ($muestra_id !== 'all' && $total_evaluated_from_results == 0) {
    $labels = ['Sin resultados para esta página'];
    $data = [1];
} else {
    $data = [$count_cumple, $count_no_cumple, $count_no_aplica, $count_no_seguro, $count_no_evaluado];
}

$conn->close();

echo json_encode([
    'labels' => $labels,
    'data' => $data
]);
?>