<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../config/database.php';

// Seguridad y obtención de datos iniciales
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'cliente') {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol'];
$cliente_id = $_SESSION['user_id'];
$auditoria_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($auditoria_id === 0) die("Error: ID de auditoría no válido.");

// Obtener info de la auditoría (incluyendo nivel, normativa y version) y verificar pertenencia
$stmt = $conn->prepare("SELECT nombre_proyecto, nivel_conformidad, normativa, normativa_version FROM auditorias WHERE id = ? AND cliente_id = ?");
$stmt->bind_param("ii", $auditoria_id, $cliente_id);
$stmt->execute();
$auditoria = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$auditoria) die("Error: Auditoría no encontrada o no tiene permiso para verla.");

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
    (SELECT muestra_id, resultado FROM auditoria_resultados WHERE auditoria_id = ?)
    UNION ALL
    (SELECT 0 AS muestra_id, resultado FROM evaluacion_directa_resultados WHERE auditoria_id = ?)
";
$stmt_resultados_full = $conn->prepare($sql_resultados_full);
$stmt_resultados_full->bind_param("ii", $auditoria_id, $auditoria_id);
$stmt_resultados_full->execute();
$result_resultados_full = $stmt_resultados_full->get_result();
while ($row = $result_resultados_full->fetch_assoc()) {
    $todos_los_resultados[] = $row;
}
$stmt_resultados_full->close();

// 3. Obtener TODOS los hallazgos con todos sus datos relevantes
$todos_los_hallazgos = [];
$stmt_hallazgos_full = $conn->prepare("
    SELECT h.muestra_id, h.severidad, h.estado_hallazgo, h.fecha_creacion, h.fecha_verificacion, npc.principio, npc.pauta
    FROM auditoria_hallazgos h
    LEFT JOIN normativa_puntos_control npc ON h.punto_control_id = npc.id
    WHERE h.auditoria_id = ?
");
$stmt_hallazgos_full->bind_param("i", $auditoria_id);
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
    WHERE r.auditoria_id = ?
    UNION ALL
    SELECT r2.resultado, npc2.nivel_conformidad
    FROM evaluacion_directa_resultados r2
    JOIN normativa_puntos_control npc2 ON r2.punto_control_id = npc2.id
    WHERE r2.auditoria_id = ?
";
$stmt_niveles = $conn->prepare($sql_niveles);
$stmt_niveles->bind_param("ii", $auditoria_id, $auditoria_id);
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

$cobertura_paginas_kpi = ($total_paginas_muestra > 0) ? round(($paginas_evaluadas_count / $total_paginas_muestra) * 100, 2) : 0;

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard: <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns/dist/chartjs-adapter-date-fns.bundle.min.js"></script>
    <style>
        .chart-card { cursor: pointer; }
        #chartModal .modal-dialog { max-width: 75%; height: 80vh; }
        #chartModal .modal-content { height: 100%; }
        #chartModal .modal-body { overflow-y: auto; }
        #modal-chart-container { height: 90%; }
    </style>
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="container my-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Dashboard: <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></h2>
            <a href="cliente_ver_auditorias.php" class="btn btn-secondary">Volver</a>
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
            <div class="col-md-4" id="kpi-cobertura-paginas">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">Cobertura de Páginas</h5>
                        <p class="card-text display-4"><?php echo htmlspecialchars($cobertura_paginas_kpi); ?>%</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-6 mb-4"><div class="card h-100 chart-card" id="card-resultados"><div class="card-header">Resultados Generales</div><div class="card-body"><canvas id="chartResultados"></canvas></div></div></div>
            <div class="col-lg-6 mb-4"><div class="card h-100 chart-card" id="card-hallazgos"><div class="card-header"><div class="d-flex justify-content-between align-items-center"><h5 class="mb-0">Hallazgos de Accesibilidad</h5><div><label for="agruparHallazgos" class="visually-hidden">Seleccione como filtrar los hallazgos</label><select id="agruparHallazgos" class="form-select form-select-sm w-auto"><option value="principio" selected>Hallazgos por Principio WCAG</option><option value="pauta">Hallazgos por Pauta WCAG</option></select></div></div></div><div class="card-body"><canvas id="chartHallazgos"></canvas></div></div></div>
            <div class="col-lg-6 mb-4"><div class="card h-100 chart-card" id="card-niveles"><div class="card-header"><h5 class="mb-0">Criterios por Nivel de Conformidad</h5></div><div class="card-body"><canvas id="chartNiveles"></canvas></div></div></div>
            <div class="col-lg-6 mb-4"><div class="card h-100 chart-card" id="card-severidad"><div class="card-header"><h5 class="mb-0">Impacto de Hallazgos (Severidad)</h5></div><div class="card-body"><canvas id="chartSeveridad"></canvas></div></div></div>
            <div class="col-lg-6 mb-4"><div class="card h-100 chart-card" id="card-estado"><div class="card-header"><h5 class="mb-0">Estado de Corrección de Hallazgos</h5></div><div class="card-body"><canvas id="chartEstadoHallazgos"></canvas></div></div></div>
            <div class="col-lg-6 mb-4"><div class="card h-100 chart-card" id="card-timeline"><div class="card-header"><div class="d-flex justify-content-between align-items-center"><h5 class="mb-0">Línea Temporal de Hallazgos</h5><div><label for="filtroTiempoHallazgos" class="visually-hidden">Filtrar por tiempo</label><select id="filtroTiempoHallazgos" class="form-select form-select-sm w-auto"><option value="historico" selected>Histórico</option><option value="dia">Último Día</option><option value="semana">Última Semana</option><option value="quincena">Última Quincena</option><option value="mes">Último Mes</option></select></div></div></div><div class="card-body"><canvas id="chartTimeline"></canvas></div></div></div>
            <div class="col-12 mb-4"><div class="card h-100 chart-card" id="card-heatmap"><div class="card-header"><h5 class="mb-0">Incidencias por Página y Severidad</h5></div><div class="card-body table-responsive"><table class="table table-bordered text-center"><thead><tr><th scope="col" class="text-start">Página / Elemento</th><th scope="col">Crítica</th><th scope="col">Alta</th><th scope="col">Media</th><th scope="col">Baja</th></tr></thead><tbody id="heatmap-body"></tbody></table></div></div></div>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>

    <div class="modal fade" id="chartModal" tabindex="-1" aria-labelledby="chartModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="chartModalLabel">Vista Detallada</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="modal-chart-view">
                        <div class="container-fluid h-100">
                            <div class="row h-100 g-3">
                                <div class="col-lg-8" id="modal-chart-container">
                                    <canvas id="modalChartCanvas"></canvas>
                                </div>
                                <div class="col-lg-4">
                                    <h4>Resumen de Datos</h4>
                                    <div id="modalTextSummary"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="modal-heatmap-view" class="d-none table-responsive"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
    console.log('JavaScript block loaded.'); // Test message
    document.addEventListener('DOMContentLoaded', function () {
        const todosLosResults = <?php echo json_encode($todos_los_resultados); ?>;
        const todosLosHallazgos = <?php echo json_encode($todos_los_hallazgos); ?>;
        const resultadosPorNivel = <?php echo json_encode($resultados_por_nivel); ?>;
        const muestras = <?php echo json_encode($muestras); ?>;
        const auditConformityLevel = '<?php echo $auditoria['nivel_conformidad']; ?>';
        const totalNoEvaluados = <?php echo $no_evaluados; ?>;
        const labelsPrincipios = ['Perceptible', 'Operable', 'Comprensible', 'Robusto'];

        let chartResultados, chartHallazgos, chartNiveles, chartSeveridad, chartEstadoHallazgos, chartTimeline, modalChart = null;
        const bsModal = new bootstrap.Modal(document.getElementById('chartModal'));

        function initCharts() {
            const options = { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'top' } } };
            const barOptions = { ...options, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } };
            const stackedBarOptions = { ...options, scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { stepSize: 1 } } } };
            const lineOptions = { ...options, scales: { x: { type: 'time', time: { unit: 'day' } }, y: { beginAtZero: true, ticks: { stepSize: 1 } } } };

            chartResultados = new Chart(document.getElementById('chartResultados').getContext('2d'), { type: 'doughnut', data: { labels: ['Cumple', 'No Cumple', 'No Aplica', 'No Seguro', 'No Evaluado'], datasets: [{ data: [], backgroundColor: ['#28a745', '#dc3545', '#000000', '#ffc107', '#6c757d'] }] }, options: options });
            chartHallazgos = new Chart(document.getElementById('chartHallazgos').getContext('2d'), { type: 'bar', data: { labels: [], datasets: [{ label: 'Nº de Hallazgos', data: [], backgroundColor: '#007bff' }] }, options: { ...barOptions, plugins: { legend: { display: false } } } });
            chartNiveles = new Chart(document.getElementById('chartNiveles').getContext('2d'), { type: 'bar', data: { labels: [], datasets: [] }, options: stackedBarOptions });
            chartSeveridad = new Chart(document.getElementById('chartSeveridad').getContext('2d'), { type: 'doughnut', data: { labels: ['Crítica', 'Alta', 'Media', 'Baja'], datasets: [{ data: [], backgroundColor: ['#7c1c25', '#dc3545', '#ffc107', '#198754'] }] }, options: options });
            chartEstadoHallazgos = new Chart(document.getElementById('chartEstadoHallazgos').getContext('2d'), { type: 'pie', data: { labels: ['Pendiente', 'En Corrección', 'Verificado'], datasets: [{ data: [], backgroundColor: ['#ffc107', '#0dcaf0', '#198754'] }] }, options: options });
            chartTimeline = new Chart(document.getElementById('chartTimeline').getContext('2d'), {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [
                        { label: 'Hallazgos Abiertos (Acumulado)', data: [], borderColor: '#dc3545', fill: false, tension: 0.1 },
                        { label: 'Hallazgos Corregidos (Acumulado)', data: [], borderColor: '#198754', fill: false, tension: 0.1 }
                    ]
                },
                options: lineOptions
            });
        }

        function showChartModal(sourceChart, title, data, isHeatmap = false) {
            if (modalChart) { modalChart.destroy(); }
            document.getElementById('chartModalLabel').textContent = title;
            
            const chartView = document.getElementById('modal-chart-view');
            const heatmapView = document.getElementById('modal-heatmap-view');

            if (isHeatmap) {
                chartView.classList.add('d-none');
                heatmapView.classList.remove('d-none');
                heatmapView.innerHTML = data;
            } else {
                heatmapView.classList.add('d-none');
                chartView.classList.remove('d-none');

                const summaryDiv = document.getElementById('modalTextSummary');
                const ctx = document.getElementById('modalChartCanvas').getContext('2d');
                const cleanOptions = { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'top', display: sourceChart.options.plugins.legend.display !== false } } };
                if (sourceChart.options.scales) { cleanOptions.scales = sourceChart.options.scales; }

                modalChart = new Chart(ctx, { type: sourceChart.config.type, data: sourceChart.data, options: cleanOptions });
                
                let summaryHtml = '<ul class="list-group list-group-flush">';
                sourceChart.data.labels.forEach((label, index) => {
                    let value = 0;
                    if (sourceChart.data.datasets.length > 1) { 
                        value = sourceChart.data.datasets.map(ds => ds.data[index]).reduce((a, b) => a + b, 0) + " (Total)";
                    } else {
                        value = sourceChart.data.datasets[0].data[index];
                    }
                    summaryHtml += `<li class="list-group-item d-flex justify-content-between align-items-center">${label}<span class="badge bg-primary rounded-pill">${value}</span></li>`;
                });
                summaryHtml += '</ul>';
                summaryDiv.innerHTML = summaryHtml;
            }
            bsModal.show();
        }

        function updateCharts() {
            const muestraIdFiltro = document.getElementById('filtroMuestra').value;
            const groupBy = document.getElementById('agruparHallazgos').value;
            const resultadosFiltrados = muestraIdFiltro === 'all' ? todosLosResults : todosLosResults.filter(r => r.muestra_id == muestraIdFiltro);
            const hallazgosFiltrados = muestraIdFiltro === 'all' ? todosLosHallazgos : todosLosHallazgos.filter(h => h.muestra_id == muestraIdFiltro);

            // Chart 1 (Resultados Generales)
            console.log('--- Chart 1 (Resultados Generales) Debug ---');
            console.log('muestraIdFiltro:', muestraIdFiltro);
            fetch('ajax_get_resultados_generales_data.php?auditoria_id=<?php echo $auditoria_id; ?>&muestra_id=' + muestraIdFiltro)
                .then(response => response.json())
                .then(data => {
                    console.log('Data for Chart 1 from AJAX:', data);
                    chartResultados.data.labels = data.labels;
                    chartResultados.data.datasets[0].data = data.data;
                    chartResultados.update();
                })
                .catch(error => console.error('Error fetching Chart 1 data:', error));
            console.log('--- End Chart 1 Debug ---');
            
            // Chart 2
            if (groupBy === 'principio') { const dataHallazgosPrincipio = { 'Perceptible': 0, 'Operable': 0, 'Comprensible': 0, 'Robusto': 0 }; hallazgosFiltrados.forEach(h => { let principioKey = h.principio; if (principioKey && principioKey.includes('.')) { principioKey = principioKey.substring(principioKey.indexOf(' ') + 1); } if (dataHallazgosPrincipio[principioKey] !== undefined) { dataHallazgosPrincipio[principioKey]++; } }); chartHallazgos.data.labels = labelsPrincipios; chartHallazgos.data.datasets[0].data = labelsPrincipios.map(p => dataHallazgosPrincipio[p]); } else { const dataHallazgosPauta = {}; hallazgosFiltrados.forEach(h => { if (h.pauta) { dataHallazgosPauta[h.pauta] = (dataHallazgosPauta[h.pauta] || 0) + 1; } }); chartHallazgos.data.labels = Object.keys(dataHallazgosPauta); chartHallazgos.data.datasets[0].data = Object.values(dataHallazgosPauta); } chartHallazgos.update();
            
            // Chart 3
            const dataNiveles = { 'A': { 'Cumple': 0, 'No Cumple': 0 }, 'AA': { 'Cumple': 0, 'No Cumple': 0 }, 'AAA': { 'Cumple': 0, 'No Cumple': 0 } }; resultadosPorNivel.forEach(r => { if (dataNiveles[r.nivel_conformidad]) { let resultado = r.resultado; if (resultado === 'No Seguro') resultado = 'No Cumple'; if (resultado === 'Cumple' || resultado === 'No Cumple') { dataNiveles[r.nivel_conformidad][resultado]++; } } }); let labelsNiveles = ['A', 'AA', 'AAA']; let cumpleData = [dataNiveles.A.Cumple, dataNiveles.AA.Cumple, dataNiveles.AAA.Cumple]; let noCumpleData = [dataNiveles.A['No Cumple'], dataNiveles.AA['No Cumple'], dataNiveles.AAA['No Cumple']]; if (auditConformityLevel === 'A') { labelsNiveles = ['A']; cumpleData = [cumpleData[0]]; noCumpleData = [noCumpleData[0]]; } else if (auditConformityLevel === 'AA') { labelsNiveles = ['A', 'AA']; cumpleData = cumpleData.slice(0, 2); noCumpleData = noCumpleData.slice(0, 2); } chartNiveles.data.labels = labelsNiveles; chartNiveles.data.datasets = [ { label: 'Cumple', data: cumpleData, backgroundColor: '#28a745' }, { label: 'No Cumple', data: noCumpleData, backgroundColor: '#dc3545' } ]; chartNiveles.update();
            
            // Chart 4
            const dataSeveridad = { 'Crítica': 0, 'Alta': 0, 'Media': 0, 'Baja': 0 }; hallazgosFiltrados.forEach(h => { if (dataSeveridad[h.severidad] !== undefined) { dataSeveridad[h.severidad]++; } }); chartSeveridad.data.datasets[0].data = [ dataSeveridad.Crítica, dataSeveridad.Alta, dataSeveridad.Media, dataSeveridad.Baja ]; chartSeveridad.update();
            
            // Chart 5
            const dataEstado = { 'Pendiente': 0, 'En Corrección': 0, 'Verificado': 0 }; hallazgosFiltrados.forEach(h => { if (dataEstado[h.estado_hallazgo] !== undefined) { dataEstado[h.estado_hallazgo]++; } }); chartEstadoHallazgos.data.datasets[0].data = [ dataEstado.Pendiente, dataEstado['En Corrección'], dataEstado.Verificado ]; chartEstadoHallazgos.update();
            
            // Heatmap
            const heatmapBody = document.getElementById('heatmap-body'); heatmapBody.innerHTML = ''; const heatmapData = {}; const muestraMap = Object.fromEntries(muestras.map(m => [m.id, m.descripcion_elemento])); if (!muestraMap[0]) { muestraMap[0] = "Evaluación Directa General"; } for (const id in muestraMap) { heatmapData[muestraMap[id]] = { 'Crítica': 0, 'Alta': 0, 'Media': 0, 'Baja': 0 }; } todosLosHallazgos.forEach(h => { const pageName = muestraMap[h.muestra_id]; if (pageName && heatmapData[pageName] && heatmapData[pageName][h.severidad] !== undefined) { heatmapData[pageName][h.severidad]++; } }); for (const pageName in heatmapData) { const severities = heatmapData[pageName]; const row = document.createElement('tr'); const getColor = (value) => { if (value === 0) return 'transparent'; const alpha = Math.min(0.2 + (value / 10), 1); return `rgba(220, 53, 69, ${alpha})`; }; row.innerHTML = `<td class="text-start">${pageName}</td><td style="background-color: ${getColor(severities.Crítica)}">${severities.Crítica}</td><td style="background-color: ${getColor(severities.Alta)}">${severities.Alta}</td><td style="background-color: ${getColor(severities.Media)}">${severities.Media}</td><td style="background-color: ${getColor(severities.Baja)}">${severities.Baja}</td>`; heatmapBody.appendChild(row); }
            
            // Chart 7 (Línea Temporal de Hallazgos)
            const filtroTiempo = document.getElementById('filtroTiempoHallazgos').value;
            fetch('ajax_get_hallazgos_timeline_data.php?auditoria_id=<?php echo $auditoria_id; ?>&filtro=' + filtroTiempo)
                .then(response => response.json())
                .then(data => {
                    chartTimeline.data.labels = data.labels;
                    chartTimeline.data.datasets[0].data = data.abiertosData;
                    chartTimeline.data.datasets[1].data = data.cerradosData;
                    chartTimeline.update();
                })
                .catch(error => console.error('Error fetching timeline data:', error));

            // Toggle visibility of "Cobertura de Páginas" KPI
            const coberturaPaginasKpi = document.getElementById('kpi-cobertura-paginas');
            if (muestraIdFiltro === 'all') {
                coberturaPaginasKpi.style.display = 'block'; // Or 'flex' depending on its original display type
            } else {
                coberturaPaginasKpi.style.display = 'none';
            }
        }

        document.getElementById('chartModal').addEventListener('hidden.bs.modal', () => { if (modalChart) { modalChart.destroy(); } });
        document.getElementById('filtroMuestra').addEventListener('change', updateCharts);
        document.getElementById('agruparHallazgos').addEventListener('change', updateCharts);
        document.getElementById('filtroTiempoHallazgos').addEventListener('change', function(event) {
            event.stopPropagation(); // Prevent change event from bubbling up to the card
            updateCharts();
        });
        document.getElementById('filtroTiempoHallazgos').addEventListener('click', function(event) {
            event.stopPropagation(); // Prevent click event from bubbling up to the card
        });

        document.getElementById('card-resultados').addEventListener('click', () => showChartModal(chartResultados, 'Resultados Generales'));
        document.getElementById('card-hallazgos').addEventListener('click', () => showChartModal(chartHallazgos, 'Hallazgos de Accesibilidad'));
        document.getElementById('card-niveles').addEventListener('click', () => showChartModal(chartNiveles, 'Criterios por Nivel de Conformidad'));
        document.getElementById('card-severidad').addEventListener('click', () => showChartModal(chartSeveridad, 'Impacto de Hallazgos (Severidad)'));
        document.getElementById('card-estado').addEventListener('click', () => showChartModal(chartEstadoHallazgos, 'Estado de Corrección de Hallazgos'));
        document.getElementById('card-timeline').addEventListener('click', () => showChartModal(chartTimeline, 'Línea Temporal de Hallazgos'));
        document.getElementById('card-heatmap').addEventListener('click', () => {
            const heatmapBody = document.getElementById('heatmap-body');
            let summary = '<div class="table-responsive"><table class="table table-sm table-bordered">' + heatmapBody.parentElement.querySelector('thead').outerHTML + heatmapBody.outerHTML + '</table></div>';
            showChartModal(null, 'Incidencias por Página y Severidad', summary, true);
        });

        initCharts();
        updateCharts();
    });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>