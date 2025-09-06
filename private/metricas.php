<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../config/database.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'cliente') {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol'];
$cliente_id = $_SESSION['user_id'];
$auditoria_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($auditoria_id === 0) die("Error: ID de auditoría no válido.");

// Obtener info de la auditoría
$stmt = $conn->prepare("SELECT nombre_proyecto, nivel_conformidad, normativa, normativa_version, elementos_a_auditar, elementos_totales, active_audit_tab FROM auditorias WHERE id = ? AND cliente_id = ?");
$stmt->bind_param("ii", $auditoria_id, $cliente_id);
$stmt->execute();
$auditoria = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$auditoria) die("Error: Auditoría no encontrada o no tiene permiso para verla.");

$active_audit_tab = $auditoria['active_audit_tab'];
$muestra_id_filtro = isset($_GET['muestra_id']) ? $_GET['muestra_id'] : 'all';

// ---- PREPARACIÓN DE DATOS PARA GRÁFICAS ----

// 1. Obtener todos los elementos de la muestra para el filtro y el heatmap
$muestras = [];
$stmt_muestras = $conn->prepare("SELECT id, descripcion_elemento FROM auditoria_muestra WHERE auditoria_id = ? ORDER BY descripcion_elemento");
$stmt_muestras->bind_param("i", $auditoria_id);
$stmt_muestras->execute();
$result_muestras = $stmt_muestras->get_result();
while ($row = $result_muestras->fetch_assoc()) {
    $muestras[] = $row;
}
$stmt_muestras->close();

// 2. Obtener TODOS los resultados (de ambas tablas) con su muestra_id
$todos_los_resultados = [];
$sql_resultados_full = "
    (SELECT muestra_id, resultado FROM auditoria_resultados WHERE auditoria_id = ? " . ($muestra_id_filtro !== 'all' ? "AND muestra_id = ?" : "") . ")
    UNION ALL
    (SELECT 0 AS muestra_id, resultado FROM evaluacion_directa_resultados WHERE auditoria_id = ? " . ($muestra_id_filtro !== 'all' ? "AND 0 = ?" : "") . ")
";
$stmt_resultados_full = $conn->prepare($sql_resultados_full);
if ($muestra_id_filtro !== 'all') {
    $stmt_resultados_full->bind_param("iiii", $auditoria_id, $muestra_id_filtro, $auditoria_id, $muestra_id_filtro);
} else {
    $stmt_resultados_full->bind_param("ii", $auditoria_id, $auditoria_id);
}
$stmt_resultados_full->execute();
$result_resultados_full = $stmt_resultados_full->get_result();
while ($row = $result_resultados_full->fetch_assoc()) {
    $todos_los_resultados[] = $row;
}
$stmt_resultados_full->close();

// 3. Obtener TODOS los hallazgos con todos sus datos relevantes
$todos_los_hallazgos = [];
$sql_hallazgos_full = "
    SELECT h.muestra_id, h.severidad, h.estado_hallazgo, h.fecha_creacion, h.fecha_verificacion, npc.principio, npc.pauta
    FROM auditoria_hallazgos h
    LEFT JOIN normativa_puntos_control npc ON h.punto_control_id = npc.id
    WHERE h.auditoria_id = ? " . ($muestra_id_filtro !== 'all' ? "AND h.muestra_id = ?" : "") . "
";
$stmt_hallazgos_full = $conn->prepare($sql_hallazgos_full);
if ($muestra_id_filtro !== 'all') {
    $stmt_hallazgos_full->bind_param("ii", $auditoria_id, $muestra_id_filtro);
} else {
    $stmt_hallazgos_full->bind_param("i", $auditoria_id);
}
$stmt_hallazgos_full->execute();
$result_hallazgos_full = $stmt_hallazgos_full->get_result();
while ($row = $result_hallazgos_full->fetch_assoc()) {
    $todos_los_hallazgos[] = $row;
}
$stmt_hallazgos_full->close();

// 4. Consulta para la gráfica de niveles de conformidad
$resultados_por_nivel = [];
$sql_niveles = "
    SELECT r.resultado, npc.nivel_conformidad
    FROM auditoria_resultados r
    JOIN normativa_puntos_control npc ON r.punto_control_id = npc.id
    WHERE r.auditoria_id = ? " . ($muestra_id_filtro !== 'all' ? "AND r.muestra_id = ?" : "") . "
    UNION ALL
    SELECT r2.resultado, npc2.nivel_conformidad
    FROM evaluacion_directa_resultados r2
    JOIN normativa_puntos_control npc2 ON r2.punto_control_id = npc2.id
    WHERE r2.auditoria_id = ? " . ($muestra_id_filtro !== 'all' ? "AND 0 = ?" : "") . "
";
$stmt_niveles = $conn->prepare($sql_niveles);
if ($muestra_id_filtro !== 'all') {
    $stmt_niveles->bind_param("iiii", $auditoria_id, $muestra_id_filtro, $auditoria_id, $muestra_id_filtro);
} else {
    $stmt_niveles->bind_param("ii", $auditoria_id, $auditoria_id);
}
$stmt_niveles->execute();
$result_niveles = $stmt_niveles->get_result();
while ($row = $result_niveles->fetch_assoc()) {
    $resultados_por_nivel[] = $row;
}
$stmt_niveles->close();

// 5. Calcular criterios no evaluados (para gráfica de Resultados Generales)
$total_criterios_aplicables = 0;
$audit_normativa = $auditoria['normativa'];
$audit_version = $auditoria['normativa_version'];
$audit_level = $auditoria['nivel_conformidad'];
$levels_to_include = [];

if ($audit_level === 'A') $levels_to_include = ['A'];
if ($audit_level === 'AA') $levels_to_include = ['A', 'AA'];
if ($audit_level === 'AAA') $levels_to_include = ['A', 'AA', 'AAA'];

if (!empty($levels_to_include) && !empty($audit_normativa) && !empty($audit_version)) {
    $params = [];
    $sql_total = "SELECT COUNT(*) FROM normativa_puntos_control WHERE normativa_nombre = ?";
    $params[] = $audit_normativa;

    if ($audit_normativa === 'WCAG' && $audit_version === '2.2') {
        $sql_total .= " AND normativa_version IN ('2.0', '2.1', '2.2')";
    } else {
        $sql_total .= " AND normativa_version = ?";
        $params[] = $audit_version;
    }

    $placeholders = implode(',', array_fill(0, count($levels_to_include), '?'));
    $sql_total .= " AND nivel_conformidad IN ($placeholders)";
    $params = array_merge($params, $levels_to_include);
    
    $types = str_repeat('s', count($params));
    
    $stmt_total = $conn->prepare($sql_total);
    $stmt_total->bind_param($types, ...$params);
    $stmt_total->execute();
    $stmt_total->bind_result($total_criterios_aplicables);
    $stmt_total->fetch();
    $stmt_total->close();
}

$total_evaluados = count($todos_los_resultados);
$no_evaluados = max(0, $total_criterios_aplicables - $total_evaluados);

// 6. Calcular métricas clave (KPIs)

// Métrica 1: Proporción de criterios cumplidos respecto al total de criterios aplicables
$cumplidos_aplicables = 0;
foreach ($resultados_por_nivel as $res) {
    if (in_array($res['nivel_conformidad'], $levels_to_include)) {
        if ($res['resultado'] === 'Cumple') {
            $cumplidos_aplicables++;
        }
    }
}
$proporcion_cumplidos_kpi = ($total_criterios_aplicables > 0) ? round(($cumplidos_aplicables / $total_criterios_aplicables) * 100, 2) : 0;

// Métrica 2: Número de hallazgos detectados
$numero_hallazgos_kpi = count($todos_los_hallazgos);

// Métrica 3: Cobertura de las páginas auditadas
$paginas_evaluadas_count = 0;
$total_paginas_muestra = count($muestras);

$muestras_evaluadas_ids = [];
foreach ($todos_los_resultados as $res) {
    if ($res['muestra_id'] !== 0) { // Excluir 'Evaluación Directa General'
        $muestras_evaluadas_ids[$res['muestra_id']] = true;
    }
}
$paginas_evaluadas_count = count($muestras_evaluadas_ids);

$cobertura_paginas_kpi = ($auditoria['elementos_a_auditar'] > 0) ? round(($auditoria['elementos_totales'] / $auditoria['elementos_a_auditar']) * 100, 2) : 0;

// New Metric: Clasificación de los errores según su impacto en la accesibilidad e impacto en la funcionalidad (by severity)
$hallazgos_por_severidad = [
    'Bloqueante' => 0,
    'Grave' => 0,
    'Moderado' => 0,
    'Leve' => 0,
];

foreach ($todos_los_hallazgos as $hallazgo) {
    if (isset($hallazgos_por_severidad[$hallazgo['severidad']])) {
        $hallazgos_por_severidad[$hallazgo['severidad']]++;
    }
}

// New Metric: Tiempo medio en que se corrigen las incidencias tras ser detectadas
$total_dias_correccion = 0;
$incidencias_corregidas_count = 0;

foreach ($todos_los_hallazgos as $hallazgo) {
    if ($hallazgo['estado_hallazgo'] === 'Verificado' && !empty($hallazgo['fecha_creacion']) && !empty($hallazgo['fecha_verificacion'])) {
        try {
            $fecha_creacion = new DateTime($hallazgo['fecha_creacion']);
            $fecha_verificacion = new DateTime($hallazgo['fecha_verificacion']);
            $interval = $fecha_creacion->diff($fecha_verificacion);
            $total_dias_correccion += $interval->days;
            $incidencias_corregidas_count++;
        } catch (Exception $e) {
            // Handle invalid date format if necessary
        }
    }
}

$tiempo_medio_correccion_kpi = ($incidencias_corregidas_count > 0) ? round($total_dias_correccion / $incidencias_corregidas_count, 2) : 0;

// Lógica para calcular el User Impact Score (UIS)
$user_impact_score = 0;
$uis_data_for_chart = []; // To store UIS for each tipo_error > 0

// Severity mapping
$severidad_map = [
    'Bloqueante' => 4,
    'Grave' => 3,
    'Moderado' => 2,
    'Leve' => 1,
];

// 1. Obtener frecuencia de tipo_error y severidad de auditoria_hallazgos
$hallazgos_por_tipo_error = [];
$sql_hallazgos_uis = "
    SELECT tipo_error, severidad, COUNT(*) as frecuencia
    FROM auditoria_hallazgos
    WHERE auditoria_id = ? AND tipo_error IS NOT NULL " . ($muestra_id_filtro !== 'all' ? "AND muestra_id = ?" : "") . "
    GROUP BY tipo_error, severidad
";
$stmt_hallazgos_uis = $conn->prepare($sql_hallazgos_uis);
if ($muestra_id_filtro !== 'all') {
    $stmt_hallazgos_uis->bind_param("ii", $auditoria_id, $muestra_id_filtro);
} else {
    $stmt_hallazgos_uis->bind_param("i", $auditoria_id);
}
$stmt_hallazgos_uis->execute();
$result_hallazgos_uis = $stmt_hallazgos_uis->get_result();
while ($row = $result_hallazgos_uis->fetch_assoc()) {
    $hallazgos_por_tipo_error[] = $row;
}
$stmt_hallazgos_uis->close();

// 2. Obtener cobertura de la tabla Cobertura
$cobertura_por_tipo_error = [];
$stmt_cobertura = $conn->prepare("SELECT tipo_error, cobertura FROM Cobertura");
$stmt_cobertura->execute();
$result_cobertura = $stmt_cobertura->get_result();
while ($row = $result_cobertura->fetch_assoc()) {
    $cobertura_por_tipo_error[$row['tipo_error']] = $row['cobertura'];
}
$stmt_cobertura->close();

// 3. Calcular UIS para cada tipo_error y el total
foreach ($hallazgos_por_tipo_error as $hallazgo) {
    $tipo_error = $hallazgo['tipo_error'];
    $severidad_text = $hallazgo['severidad'];
    $frecuencia = $hallazgo['frecuencia'];

    $severidad_num = $severidad_map[$severidad_text] ?? 0; // Get numerical severity

    $cobertura = $cobertura_por_tipo_error[$tipo_error] ?? 0; // Get coverage

    $uis_individual = $severidad_num * $frecuencia * $cobertura;

    if ($uis_individual > 0) {
        $uis_data_for_chart[$tipo_error] = ($uis_data_for_chart[$tipo_error] ?? 0) + $uis_individual;
    }
    $user_impact_score += $uis_individual;
}

// Round individual UIS values for chart
foreach ($uis_data_for_chart as $key => $value) {
    $uis_data_for_chart[$key] = round($value, 2);
}

// Sort UIS data for chart
$densidad_errores_kpi = ($total_paginas_muestra > 0) ? round($numero_hallazgos_kpi / $total_paginas_muestra, 2) : 0;

// Nueva métrica: Densidad General de Errores
$stmt_total_elementos = $conn->prepare("
    SELECT SUM(apd.num_botones + apd.num_enlaces + apd.num_imagenes + apd.num_formularios + apd.num_campos_entrada + apd.num_elementos_interactivos_js) as total_elementos
    FROM auditoria_paginas_descripcion apd
    JOIN auditoria_muestra am ON apd.muestra_id = am.id
    WHERE am.auditoria_id = ?
");
$stmt_total_elementos->bind_param("i", $auditoria_id);
$stmt_total_elementos->execute();
$result_total_elementos = $stmt_total_elementos->get_result()->fetch_assoc();
$total_elementos_ui = $result_total_elementos['total_elementos'] ?? 0;
$stmt_total_elementos->close();

$densidad_general_errores_kpi = ($total_elementos_ui > 0) ? round(($numero_hallazgos_kpi / $total_elementos_ui) * 100, 2) : 0;

arsort($uis_data_for_chart);

// Lógica para los errores más comunes
$common_errors_data = [];
$sql_common_errors = "
    SELECT tipo_error, COUNT(*) as count
    FROM auditoria_hallazgos
    WHERE auditoria_id = ? AND tipo_error IS NOT NULL " . ($muestra_id_filtro !== 'all' ? "AND muestra_id = ?" : "") . "
    GROUP BY tipo_error
    ORDER BY count DESC
";
$stmt_common_errors = $conn->prepare($sql_common_errors);
if ($muestra_id_filtro !== 'all') {
    $stmt_common_errors->bind_param("ii", $auditoria_id, $muestra_id_filtro);
} else {
    $stmt_common_errors->bind_param("i", $auditoria_id);
}
$stmt_common_errors->execute();
$result_common_errors = $stmt_common_errors->get_result();
while ($row = $result_common_errors->fetch_assoc()) {
    $common_errors_data[$row['tipo_error']] = $row['count'];
}
$stmt_common_errors->close();

// Prepare data for chart (top 5 and all)
$top_5_errors = array_slice($common_errors_data, 0, 5, true);
$all_errors = $common_errors_data;

// Lógica para Criterios A, AA, AAA que se cumplen
$criterios_cumplidos = [
    'A' => ['total' => 0, 'cumplidos' => 0, 'porcentaje' => 0],
    'AA' => ['total' => 0, 'cumplidos' => 0, 'porcentaje' => 0],
    'AAA' => ['total' => 0, 'cumplidos' => 0, 'porcentaje' => 0]
];

$table_to_query = ($active_audit_tab == 'evaluacion_directa') ? 'evaluacion_directa_resultados' : 'auditoria_resultados';

$niveles_a_evaluar = [];
if ($auditoria['nivel_conformidad'] == 'A') {
    $niveles_a_evaluar = ['A'];
} elseif ($auditoria['nivel_conformidad'] == 'AA') {
    $niveles_a_evaluar = ['A', 'AA'];
} elseif ($auditoria['nivel_conformidad'] == 'AAA') {
    $niveles_a_evaluar = ['A', 'AA', 'AAA'];
}

foreach ($niveles_a_evaluar as $nivel) {
    // Total de criterios para el nivel y normativa
    $stmt_total_criterios = $conn->prepare("SELECT COUNT(*) FROM normativa_puntos_control WHERE normativa_nombre = ? AND nivel_conformidad = ?");
    $stmt_total_criterios->bind_param("ss", $auditoria['normativa'], $nivel);
    $stmt_total_criterios->execute();
    $criterios_cumplidos[$nivel]['total'] = $stmt_total_criterios->get_result()->fetch_column();
    $stmt_total_criterios->close();

    // Criterios cumplidos para el nivel y auditoría
    $sql_cumplidos = "
        SELECT COUNT(DISTINCT npc.id) FROM auditoria_resultados er JOIN normativa_puntos_control npc ON er.punto_control_id = npc.id WHERE er.auditoria_id = ? AND er.resultado = 'Cumple' AND npc.nivel_conformidad = ? " . ($muestra_id_filtro !== 'all' ? "AND er.muestra_id = ?" : "") . "
    ";
    
    if ($active_audit_tab == 'evaluacion_directa' && $muestra_id_filtro === 'all') {
        $sql_cumplidos .= "
            UNION ALL
            SELECT COUNT(DISTINCT npc.id) FROM evaluacion_directa_resultados er JOIN normativa_puntos_control npc ON er.punto_control_id = npc.id WHERE er.auditoria_id = ? AND er.resultado = 'Cumple' AND npc.nivel_conformidad = ?
        ";
    }

    $stmt_cumplidos = $conn->prepare($sql_cumplidos);
    if ($muestra_id_filtro !== 'all') {
        $stmt_cumplidos->bind_param("iis", $auditoria_id, $nivel, $muestra_id_filtro);
    } else if ($active_audit_tab == 'evaluacion_directa') {
        $stmt_cumplidos->bind_param("isis", $auditoria_id, $nivel, $auditoria_id, $nivel);
    } else {
        $stmt_cumplidos->bind_param("is", $auditoria_id, $nivel);
    }
    $stmt_cumplidos->execute();
    $criterios_cumplidos[$nivel]['cumplidos'] = $stmt_cumplidos->get_result()->fetch_column();
    $stmt_cumplidos->close();

    if ($criterios_cumplidos[$nivel]['total'] > 0) {
        $criterios_cumplidos[$nivel]['porcentaje'] = round((($criterios_cumplidos[$nivel]['cumplidos'] / $criterios_cumplidos[$nivel]['total']) * 100), 2);
    }
}

// Datos para la nueva tabla de densidad por página
$page_density_data = [];
$sql_page_density = "
    SELECT 
        am.descripcion_elemento,
        COUNT(ah.id) AS total_hallazgos,
        (apd.num_botones + apd.num_enlaces + apd.num_imagenes + apd.num_formularios + apd.num_campos_entrada + apd.num_elementos_interactivos_js) AS numero_elementos_ui
    FROM auditoria_muestra am
    LEFT JOIN auditoria_hallazgos ah ON am.id = ah.muestra_id
    LEFT JOIN auditoria_paginas_descripcion apd ON am.id = apd.muestra_id
    WHERE am.auditoria_id = ?
    GROUP BY am.id, am.descripcion_elemento, numero_elementos_ui
    ORDER BY am.descripcion_elemento;
";
$stmt_page_density = $conn->prepare($sql_page_density);
$stmt_page_density->bind_param("i", $auditoria_id);
$stmt_page_density->execute();
$result_page_density = $stmt_page_density->get_result();
while($row = $result_page_density->fetch_assoc()) {
    $density = 0;
    if (!empty($row['numero_elementos_ui']) && $row['numero_elementos_ui'] > 0) {
        $density = round(($row['total_hallazgos'] / $row['numero_elementos_ui']) * 100, 2);
    }
    $page_density_data[] = [
        'pagina' => $row['descripcion_elemento'],
        'errores' => $row['total_hallazgos'],
        'densidad' => $density
    ];
}
$stmt_page_density->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Métricas de Auditoría: <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="container my-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Métricas de Auditoría: <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></h2>
            <a href="cliente_dashboard_auditoria.php?id=<?php echo $auditoria_id; ?>" class="btn btn-secondary">Volver al Dashboard</a>
        </div>

        <div class="card mb-4">
            <div class="card-body d-flex align-items-center">
                <label for="filtroMuestra" class="form-label me-2 mb-0 fw-bold">Filtrar por:</label>
                <select id="filtroMuestra" class="form-select w-auto">
                    <option value="all" selected>Todas las páginas</option>
                    <?php foreach ($muestras as $muestra): ?>
                        <option value="<?php echo $muestra['id']; ?>"><?php echo htmlspecialchars($muestra['descripcion_elemento']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Criterios Cumplidos</h5>
                        <p class="card-text display-4"><?php echo htmlspecialchars($proporcion_cumplidos_kpi); ?>%</p>
                        <small class="text-muted">(Nivel <?php echo htmlspecialchars($auditoria['nivel_conformidad']); ?>)</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Hallazgos Detectados</h5>
                        <p class="card-text display-4"><?php echo $numero_hallazgos_kpi; ?></p>
                    </div>
                </div>
            </div>
            <?php if ($muestra_id_filtro === 'all'): ?>
            <div class="col-md-4" id="kpi-cobertura-paginas">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Cobertura de Páginas</h5>
                        <p class="card-text display-4"><?php echo htmlspecialchars($cobertura_paginas_kpi); ?>%</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

                <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">User Impact Score (UIS)</h5>
                        <p class="card-text display-4"><?php echo round($user_impact_score, 2); ?></p>
                        <small class="text-muted">Sumatorio de Severidad * Frecuencia * Cobertura</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Errores por Página</h5>
                        <p class="card-text display-4"><?php echo $densidad_errores_kpi; ?></p>
                        <small class="text-muted">Total de errores / Páginas auditadas</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Densidad de Errores</h5>
                        <p class="card-text display-4"><?php echo $densidad_general_errores_kpi; ?>%</p>
                        <small class="text-muted">Total de errores / Total de elementos UI</small>
                    </div>
                </div>
            </div>
        </div>

                <div class="row mb-4">
            <?php if (in_array('A', $niveles_a_evaluar)): ?>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Criterios A Cumplidos</h5>
                        <p class="card-text display-4"><?php echo round($criterios_cumplidos['A']['porcentaje'], 2); ?>%</p>
                        <p class="card-text text-muted"><?php echo $criterios_cumplidos['A']['cumplidos']; ?> de <?php echo $criterios_cumplidos['A']['total']; ?> criterios A</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if (in_array('AA', $niveles_a_evaluar)): ?>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Criterios AA Cumplidos</h5>
                        <p class="card-text display-4"><?php echo round($criterios_cumplidos['AA']['porcentaje'], 2); ?>%</p>
                        <p class="card-text text-muted"><?php echo $criterios_cumplidos['AA']['cumplidos']; ?> de <?php echo $criterios_cumplidos['AA']['total']; ?> criterios AA</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if (in_array('AAA', $niveles_a_evaluar)): ?>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Criterios AAA Cumplidos</h5>
                        <p class="card-text display-4"><?php echo round($criterios_cumplidos['AAA']['porcentaje'], 2); ?>%</p>
                        <p class="card-text text-muted"><?php echo $criterios_cumplidos['AAA']['cumplidos']; ?> de <?php echo $criterios_cumplidos['AAA']['total']; ?> criterios AAA</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

                <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Hallazgos Bloqueantes</h5>
                        <p class="card-text display-4"><?php echo $hallazgos_por_severidad['Bloqueante']; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Hallazgos Graves</h5>
                        <p class="card-text display-4"><?php echo $hallazgos_por_severidad['Grave']; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Hallazgos Moderados</h5>
                        <p class="card-text display-4"><?php echo $hallazgos_por_severidad['Moderado']; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Hallazgos Leves</h5>
                        <p class="card-text display-4"><?php echo $hallazgos_por_severidad['Leve']; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Tiempo Medio de Corrección</h5>
                        <p class="card-text display-4"><?php echo htmlspecialchars($tiempo_medio_correccion_kpi); ?> días</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-lg-6 mb-4">
                <h5 class="mb-0">Errores Más Comunes</h5>
                <div class="card-body">
                <p style="margin-top: 2em;">Top 10 Errores por Frecuencia</p>
                <table class="table table-striped table-hover mt-3">
                    <thead>
                        <tr>
                            <th>Error</th>
                            <th>Frecuencia</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $count = 0;
                        foreach ($all_errors as $error_type => $frequency) {
                            if ($count < 10) {
                                echo "<tr><td>" . htmlspecialchars($error_type) . "</td><td>" . htmlspecialchars($frequency) . "</td></tr>";
                                $count++;
                            } else {
                                break;
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div></div>
            <div class="col-lg-6 mb-4">
                <h5 class="mb-0">Errores y Densidad por Página</h5>
                <div class="card-body">
                    <table class="table table-striped table-hover mt-3">
                        <thead>
                            <tr>
                                <th>Página</th>
                                <th>Nº Errores</th>
                                <th>Densidad (%)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($page_density_data as $data): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($data['pagina']); ?></td>
                                    <td><?php echo htmlspecialchars($data['errores']); ?></td>
                                    <td><?php echo htmlspecialchars($data['densidad']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

            </div>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const filtroMuestra = document.getElementById('filtroMuestra');
            filtroMuestra.addEventListener('change', function() {
                const selectedMuestraId = this.value;
                window.location.href = `metricas.php?id=<?php echo $auditoria_id; ?>&muestra_id=${selectedMuestraId}`;
            });

            // Set the selected value on page load
            const urlParams = new URLSearchParams(window.location.search);
            const currentMuestraId = urlParams.get('muestra_id');
            if (currentMuestraId) {
                filtroMuestra.value = currentMuestraId;
            }
        });
    </script>
</body>
</html>