<?php
require_once '../vendor/autoload.php';
require_once '../config/database.php';

use Dompdf\Dompdf;
use Dompdf\Options;

session_start();

// 1. SEGURIDAD Y AUTENTICACIÓN
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'cliente') {
    header("location: ../public/login.php");
    exit;
}

$cliente_id = $_SESSION['user_id'];
$auditoria_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($auditoria_id === 0) {
    die("Error: ID de auditoría no válido.");
}

// 2. OBTENCIÓN Y CÁLCULO DE DATOS (Unificado de dashboard y métricas)

// --- Lógica de cliente_dashboard_auditoria.php ---
$stmt = $conn->prepare("SELECT nombre_proyecto, elementos_totales, elementos_a_auditar, active_audit_tab, normativa, normativa_version, nivel_conformidad FROM auditorias WHERE id = ? AND cliente_id = ?");
$stmt->bind_param("ii", $auditoria_id, $cliente_id);
$stmt->execute();
$auditoria = $stmt->get_result()->fetch_assoc();
if (!$auditoria) die("Error: Auditoría no encontrada o no tiene permiso para verla.");
$stmt->close();

$muestras = [];
$stmt_muestras = $conn->prepare("SELECT id, descripcion_elemento FROM auditoria_muestra WHERE auditoria_id = ? ORDER BY descripcion_elemento");
$stmt_muestras->bind_param("i", $auditoria_id);
$stmt_muestras->execute();
$result_muestras = $stmt_muestras->get_result();
while ($row = $result_muestras->fetch_assoc()) {
    $muestras[] = $row;
}
$stmt_muestras->close();

$todos_los_hallazgos = [];
$stmt_hallazgos_full = $conn->prepare("SELECT h.muestra_id, h.severidad, h.estado_hallazgo, h.tipo_error FROM auditoria_hallazgos h WHERE h.auditoria_id = ?");
$stmt_hallazgos_full->bind_param("i", $auditoria_id);
$stmt_hallazgos_full->execute();
$result_hallazgos_full = $stmt_hallazgos_full->get_result();
while ($row = $result_hallazgos_full->fetch_assoc()) {
    $todos_los_hallazgos[] = $row;
}
$stmt_hallazgos_full->close();

// KPIs Dashboard
$numero_hallazgos_kpi = count($todos_los_hallazgos);
$cobertura_paginas_kpi = ($auditoria['elementos_a_auditar'] > 0) ? round(($auditoria['elementos_totales'] / $auditoria['elementos_a_auditar']) * 100, 2) : 0;

// Datos para tablas (reemplazo de gráficos)
$dataSeveridad = ['Bloqueante' => 0, 'Grave' => 0, 'Moderado' => 0, 'Leve' => 0];
$dataEstado = ['Pendiente' => 0, 'En Corrección' => 0, 'Verificado' => 0];
foreach ($todos_los_hallazgos as $h) {
    if (isset($dataSeveridad[$h['severidad']])) $dataSeveridad[$h['severidad']]++;
    if (isset($dataEstado[$h['estado_hallazgo']])) $dataEstado[$h['estado_hallazgo']]++;
}

$heatmapData = [];
$muestraMap = array_column($muestras, 'descripcion_elemento', 'id');
$muestraMap[0] = "Evaluación Directa General"; 
foreach ($muestraMap as $name) {
    $heatmapData[$name] = ['Bloqueante' => 0, 'Grave' => 0, 'Moderado' => 0, 'Leve' => 0];
}
foreach ($todos_los_hallazgos as $h) {
    $pageName = $muestraMap[$h['muestra_id']] ?? 'Desconocido';
    if (isset($heatmapData[$pageName]) && isset($heatmapData[$pageName][$h['severidad']])) {
        $heatmapData[$pageName][$h['severidad']]++;
    }
}

// --- Lógica de metricas.php ---
$total_paginas_muestra = count($muestras);
$densidad_errores_kpi = ($total_paginas_muestra > 0) ? round($numero_hallazgos_kpi / $total_paginas_muestra, 2) : 0;

$stmt_total_elementos = $conn->prepare("SELECT SUM(apd.num_botones + apd.num_enlaces + apd.num_imagenes + apd.num_formularios + apd.num_campos_entrada + apd.num_elementos_interactivos_js) as total_elementos FROM auditoria_paginas_descripcion apd JOIN auditoria_muestra am ON apd.muestra_id = am.id WHERE am.auditoria_id = ?");
$stmt_total_elementos->bind_param("i", $auditoria_id);
$stmt_total_elementos->execute();
$total_elementos_ui = $stmt_total_elementos->get_result()->fetch_assoc()['total_elementos'] ?? 0;
$stmt_total_elementos->close();

$densidad_general_errores_kpi = ($total_elementos_ui > 0) ? round(($numero_hallazgos_kpi / $total_elementos_ui) * 100, 2) : 0;

$common_errors_data = [];
foreach ($todos_los_hallazgos as $h) {
    if (!empty($h['tipo_error'])) {
        $common_errors_data[$h['tipo_error']] = ($common_errors_data[$h['tipo_error']] ?? 0) + 1;
    }
}
arsort($common_errors_data);
$top_10_errors = array_slice($common_errors_data, 0, 10, true);

$page_density_data = [];
// ... (Esta lógica ya está implícita en el heatmap, se puede re-usar o recalcular si es necesario)

$conn->close();

// 3. GENERACIÓN DE HTML PARA EL PDF

ob_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe de Auditoría</title>
    <style>
        body { font-family: sans-serif; margin: 20px; }
        h1, h2, h3 { color: #333; }
        h1 { font-size: 28px; text-align: center; margin-bottom: 30px; }
        h2 { font-size: 22px; border-bottom: 2px solid #eee; padding-bottom: 5px; margin-top: 30px; }
        .page-break { page-break-after: always; }
        .kpi-container { display: -webkit-box; display: -ms-flexbox; display: flex; -ms-flex-wrap: wrap; flex-wrap: wrap; margin: 0 -10px; }
        .kpi-card { -webkit-box-flex: 1; -ms-flex: 1 1 200px; flex: 1 1 200px; border: 1px solid #ccc; border-radius: 5px; padding: 15px; margin: 10px; text-align: center; background-color: #f9f9f9; }
        .kpi-title { font-size: 16px; font-weight: bold; color: #555; margin-bottom: 10px; }
        .kpi-value { font-size: 36px; font-weight: bold; color: #111; }
        .kpi-note { font-size: 12px; color: #777; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 12px; }
        th { background-color: #f2f2f2; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Informe de Auditoría: <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></h1>
    
    <h2>Dashboard General</h2>
    <div class="kpi-container">
        <div class="kpi-card">
            <div class="kpi-title">Hallazgos Detectados</div>
            <div class="kpi-value"><?php echo $numero_hallazgos_kpi; ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-title">Cobertura de Páginas</div>
            <div class="kpi-value"><?php echo $cobertura_paginas_kpi; ?>%</div>
        </div>
    </div>

    <h3>Impacto de Hallazgos (Severidad)</h3>
    <table>
        <tr><th>Severidad</th><th>Cantidad</th></tr>
        <?php foreach($dataSeveridad as $severidad => $cantidad): ?>
        <tr><td><?php echo htmlspecialchars($severidad); ?></td><td><?php echo $cantidad; ?></td></tr>
        <?php endforeach; ?>
    </table>

    <h3>Estado de Corrección</h3>
    <table>
        <tr><th>Estado</th><th>Cantidad</th></tr>
        <?php foreach($dataEstado as $estado => $cantidad): ?>
        <tr><td><?php echo htmlspecialchars($estado); ?></td><td><?php echo $cantidad; ?></td></tr>
        <?php endforeach; ?>
    </table>

    <h3>Incidencias por Página y Severidad</h3>
    <table>
        <tr><th>Página / Elemento</th><th>Bloqueante</th><th>Grave</th><th>Moderado</th><th>Leve</th></tr>
        <?php foreach($heatmapData as $pagina => $datos): ?>
        <tr>
            <td><?php echo htmlspecialchars($pagina); ?></td>
            <td><?php echo $datos['Bloqueante']; ?></td>
            <td><?php echo $datos['Grave']; ?></td>
            <td><?php echo $datos['Moderado']; ?></td>
            <td><?php echo $datos['Leve']; ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <div class="page-break"></div>

    <h2>Métricas Generales</h2>
    <div class="kpi-container">
        <div class="kpi-card">
            <div class="kpi-title">Errores por Página</div>
            <div class="kpi-value"><?php echo $densidad_errores_kpi; ?></div>
            <div class="kpi-note">Total de errores / Páginas auditadas</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-title">Densidad de Errores</div>
            <div class="kpi-value"><?php echo $densidad_general_errores_kpi; ?>%</div>
            <div class="kpi-note">Total de errores / Total de elementos UI</div>
        </div>
    </div>

    <h3>Top 10 Errores Comunes</h3>
    <table>
        <tr><th>Tipo de Error</th><th>Frecuencia</th></tr>
        <?php foreach($top_10_errors as $error => $freq): ?>
        <tr><td><?php echo htmlspecialchars($error); ?></td><td><?php echo $freq; ?></td></tr>
        <?php endforeach; ?>
    </table>

    <?php
    // --- INICIO DEL BUCLE POR PÁGINA ---
    foreach ($muestras as $muestra):
        $muestra_id = $muestra['id'];
        $muestra_nombre = $muestra['descripcion_elemento'];

        // --- Filtrar datos para esta página ---
        $hallazgos_pagina = array_filter($todos_los_hallazgos, function($h) use ($muestra_id) {
            return $h['muestra_id'] == $muestra_id;
        });

        if (empty($hallazgos_pagina)) continue; // Opcional: saltar páginas sin hallazgos

        // --- Recalcular KPIs para esta página ---
        $numero_hallazgos_pagina = count($hallazgos_pagina);

        $dataSeveridad_pagina = ['Bloqueante' => 0, 'Grave' => 0, 'Moderado' => 0, 'Leve' => 0];
        $dataEstado_pagina = ['Pendiente' => 0, 'En Corrección' => 0, 'Verificado' => 0];
        $common_errors_pagina = [];
        foreach ($hallazgos_pagina as $h) {
            if (isset($dataSeveridad_pagina[$h['severidad']])) $dataSeveridad_pagina[$h['severidad']]++;
            if (isset($dataEstado_pagina[$h['estado_hallazgo']])) $dataEstado_pagina[$h['estado_hallazgo']]++;
            if (!empty($h['tipo_error'])) {
                $common_errors_pagina[$h['tipo_error']] = ($common_errors_pagina[$h['tipo_error']] ?? 0) + 1;
            }
        }
        arsort($common_errors_pagina);
        $top_5_errors_pagina = array_slice($common_errors_pagina, 0, 5, true);
    ?>
    <div class="page-break"></div>
    <h2>Análisis de Página: <?php echo htmlspecialchars($muestra_nombre); ?></h2>

    <h3>Dashboard de la Página</h3>
    <div class="kpi-container">
        <div class="kpi-card">
            <div class="kpi-title">Hallazgos en la Página</div>
            <div class="kpi-value"><?php echo $numero_hallazgos_pagina; ?></div>
        </div>
    </div>

    <h4>Impacto de Hallazgos (Severidad)</h4>
    <table>
        <tr><th>Severidad</th><th>Cantidad</th></tr>
        <?php foreach($dataSeveridad_pagina as $severidad => $cantidad): ?>
        <tr><td><?php echo htmlspecialchars($severidad); ?></td><td><?php echo $cantidad; ?></td></tr>
        <?php endforeach; ?>
    </table>

    <h4>Estado de Corrección</h4>
    <table>
        <tr><th>Estado</th><th>Cantidad</th></tr>
        <?php foreach($dataEstado_pagina as $estado => $cantidad): ?>
        <tr><td><?php echo htmlspecialchars($estado); ?></td><td><?php echo $cantidad; ?></td></tr>
        <?php endforeach; ?>
    </table>

    <h4>Top 5 Errores Comunes en la Página</h4>
    <table>
        <tr><th>Tipo de Error</th><th>Frecuencia</th></tr>
        <?php foreach($top_5_errors_pagina as $error => $freq): ?>
        <tr><td><?php echo htmlspecialchars($error); ?></td><td><?php echo $freq; ?></td></tr>
        <?php endforeach; ?>
    </table>
    <?php endforeach; // --- FIN DEL BUCLE POR PÁGINA --- ?>

</body>
</html>
<?php
$html = ob_get_clean();

// 4. RENDERIZADO DEL PDF
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream('informe_auditoria_' . preg_replace('/[^a-zA-Z0-9-]/', '_', $auditoria['nombre_proyecto']) . '.pdf', ['Attachment' => false]);