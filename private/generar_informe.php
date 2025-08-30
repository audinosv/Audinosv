<?php
require_once '../vendor/autoload.php';
require_once '../config/database.php';

use Dompdf\Dompdf;
use Dompdf\Options;

session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol_id"] != 2) {
    header("location: ../public/login.php");
    exit;
}

$auditor_id = $_SESSION['user_id'];
$auditoria_id = $_GET['id'] ?? 0;

if (empty($auditoria_id) || !is_numeric($auditoria_id)) {
    die("ID de auditoría no válido.");
}

// Obtener datos de la auditoría
$sql_auditoria = "SELECT a.*, u.nombre as nombre_cliente 
                  FROM auditorias a 
                  JOIN usuarios u ON a.cliente_id = u.id 
                  WHERE a.id = ? AND a.creador_id = ?";
$stmt_auditoria = $conn->prepare($sql_auditoria);
$stmt_auditoria->bind_param("ii", $auditoria_id, $auditor_id);
$stmt_auditoria->execute();
$auditoria = $stmt_auditoria->get_result()->fetch_assoc();
$stmt_auditoria->close();

if (!$auditoria) {
    die("Auditoría no encontrada o no tiene permiso para acceder a ella.");
}

// Obtener tecnologías de asistencia
$sql_tecnologias = "SELECT tipo_tecnologia, nombre_tecnologia, version_tecnologia FROM auditoria_entorno_tecnologia WHERE auditoria_id = ?";
$stmt_tecnologias = $conn->prepare($sql_tecnologias);
$stmt_tecnologias->bind_param("i", $auditoria_id);
$stmt_tecnologias->execute();
$tecnologias = $stmt_tecnologias->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_tecnologias->close();

// Obtener dispositivos
$sql_dispositivos = "SELECT tipo_dispositivo, sistema_operativo, version_so FROM auditoria_entorno_dispositivos WHERE auditoria_id = ?";
$stmt_dispositivos = $conn->prepare($sql_dispositivos);
$stmt_dispositivos->bind_param("i", $auditoria_id);
$stmt_dispositivos->execute();
$dispositivos = $stmt_dispositivos->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_dispositivos->close();

// Obtener resultados de puntos de control (solo para la muestra 'General' si existe)
$sql_resultados = "SELECT npc.punto_control_ref, npc.descripcion, npc.nivel_conformidad, ar.resultado
                   FROM auditoria_resultados ar
                   JOIN normativa_puntos_control npc ON ar.punto_control_id = npc.id
                   JOIN auditoria_muestra am ON ar.muestra_id = am.id
                   WHERE ar.auditoria_id = ? AND am.descripcion_elemento = 'General'
                   ORDER BY npc.punto_control_ref ASC";
$stmt_resultados = $conn->prepare($sql_resultados);
$stmt_resultados->bind_param("i", $auditoria_id);
$stmt_resultados->execute();
$resultados = $stmt_resultados->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_resultados->close();

// Calcular estadísticas de resultados
$stats = ['Cumple' => 0, 'No Cumple' => 0, 'No Aplica' => 0, 'Total' => 0];
foreach ($resultados as $res) {
    if (isset($stats[$res['resultado']])) {
        $stats[$res['resultado']]++;
    }
    $stats['Total']++;
}
$porcentaje_conformidad = ($stats['Total'] > 0 && $stats['Total'] != $stats['No Aplica']) ? ($stats['Cumple'] / ($stats['Total'] - $stats['No Aplica'])) * 100 : 0;


// Obtener hallazgos
$sql_hallazgos = "SELECT ah.descripcion_hallazgo, ah.recomendacion, ah.prioridad, npc.punto_control_ref, am.descripcion_elemento as muestra_elemento
                  FROM auditoria_hallazgos ah
                  JOIN normativa_puntos_control npc ON ah.punto_control_id = npc.id
                  JOIN auditoria_muestra am ON ah.muestra_id = am.id
                  WHERE ah.auditoria_id = ?
                  ORDER BY FIELD(ah.prioridad, 'Crítica', 'Alta', 'Media', 'Baja'), ah.fecha_creacion ASC";
$stmt_hallazgos = $conn->prepare($sql_hallazgos);
$stmt_hallazgos->bind_param("i", $auditoria_id);
$stmt_hallazgos->execute();
$hallazgos = $stmt_hallazgos->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_hallazgos->close();

// Recibir datos de los gráficos (si se envían)
$chartResultadosData = $_POST['chartResultadosData'] ?? null;
$chartHallazgosData = $_POST['chartHallazgosData'] ?? null;

// Contar hallazgos por prioridad
$stats_hallazgos = ['Crítica' => 0, 'Alta' => 0, 'Media' => 0, 'Baja' => 0];
foreach ($hallazgos as $h) {
    if (isset($stats_hallazgos[$h['prioridad']])) {
        $stats_hallazgos[$h['prioridad']]++;
    }
}

$conn->close();

// Preparar el HTML para Dompdf
$html = '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe de Auditoría</title>
    <style>
        @page {
            margin: 30px 40px;
        }
        body { font-family: 'Helvetica', sans-serif; color: #333; }
        h1, h2, h3, h4 { color: #2c3e50; margin-bottom: 0.5em; }
        h1 { font-size: 24px; }
        h2 { font-size: 20px; }
        h3 { font-size: 16px; border-bottom: 1px solid #ccc; padding-bottom: 5px; margin-top: 20px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 12px; word-wrap: break-word; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .section { margin-bottom: 25px; }
        .header, .footer { width: 100%; text-align: center; position: fixed; }
        .header { top: 0px; }
        .footer { bottom: 0px; font-size: 10px; color: #777; }
        .pagenum:before { content: counter(page); }
        .summary-box { background-color: #ecf0f1; border: 1px solid #bdc3c7; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .priority-Critica { border-left: 5px solid #e74c3c; }
        .priority-Alta { border-left: 5px solid #f39c12; }
        .priority-Media { border-left: 5px solid #3498db; }
        .priority-Baja { border-left: 5px solid #95a5a6; }
        .hallazgo-item { padding-left: 10px; margin-bottom: 15px; }
    </style>
</head>
<body>';

$html .= '<div class="footer">Página <span class="pagenum"></span></div>';

$html .= '<div class="header">';
$html .= '<h1>Informe de Auditoría de Accesibilidad</h1>';
$html .= '</div>';

$html .= '<div style="margin-top: 80px;">'; // Main content container

$html .= '<div class="section">';
$html .= '<h2>1. Datos Generales</h2>';
$html .= '<table>';
$html .= '<tr><th>Proyecto</th><td>' . htmlspecialchars($auditoria['nombre_proyecto']) . '</td></tr>';
$html .= '<tr><th>Cliente</th><td>' . htmlspecialchars($auditoria['nombre_cliente']) . '</td></tr>
<tr><td colspan="2" style="text-align: center;"><a href="http://localhost/audinosv/public/informe_interactivo.php?id=' . $auditoria_id . '" target="_blank">Ver Informe Interactivo Online</a></td></tr>';
$html .= '<tr><th>Fecha de Solicitud</th><td>' . htmlspecialchars(date('d/m/Y', strtotime($auditoria['fecha_solicitud']))) . '</td></tr>';
$html .= '<tr><th>Normativa Aplicada</th><td>' . htmlspecialchars($auditoria['normativa']) . '</td></tr>';
$html .= '</table>';
$html .= '</div>';

$html .= '<div class="section summary-box">';
$html .= '<h2>2. Resumen Ejecutivo</h2>';
if ($chartResultadosData && $chartHallazgosData) {
    $html .= '<div style="text-align:center; margin-bottom: 20px;">';
    $html .= '<img src="' . $chartResultadosData . '" style="width: 48%; margin-right: 2%;">';
    $html .= '<img src="' . $chartHallazgosData . '" style="width: 48%;">';
    $html .= '</div>';
} else {
    $html .= '<p><strong>Nivel de Conformidad General:</strong> ' . round($porcentaje_conformidad, 2) . '%</p>';
    $html .= '<h4>Distribución de Resultados:</h4>';
    $html .= '<table><tr>';
    $html .= '<th>Cumple</th><th>No Cumple</th><th>No Aplica</th><th>Total Puntos</th></tr>';
    $html .= sprintf('<tr><td>%d</td><td>%d</td><td>%d</td><td>%d</td></tr>', $stats['Cumple'], $stats['No Cumple'], $stats['No Aplica'], $stats['Total']);
    $html .= '</table>';
    $html .= '<h4>Distribución de No Conformidades por Prioridad:</h4>';
    $html .= '<table><tr>';
    $html .= '<th>Crítica</th><th>Alta</th><th>Media</th><th>Baja</th></tr>';
    $html .= sprintf('<tr><td>%d</td><td>%d</td><td>%d</td><td>%d</td></tr>', $stats_hallazgos['Crítica'], $stats_hallazgos['Alta'], $stats_hallazgos['Media'], $stats_hallazgos['Baja']);
    $html .= '</table>';
}
$html .= '</div>';

$html .= '<div class="section">';
$html .= '<h2>3. Detalle de No Conformidades (Hallazgos)</h2>';
if (!empty($hallazgos)) {
    $html .= '<table>';
    $html .= '<thead><tr><th>Prioridad</th><th>PC</th><th>Elemento de Muestra</th><th>Descripción</th><th>Recomendación</th></tr></thead>';
    $html .= '<tbody>';
    foreach ($hallazgos as $h) {
        $html .= '<tr>';
        $html .= '<td class="priority-' . htmlspecialchars($h['prioridad']) . '">' . htmlspecialchars($h['prioridad']) . '</td>';
        $html .= '<td>' . htmlspecialchars($h['punto_control_ref']) . '</td>';
        $html .= '<td>' . htmlspecialchars($h['muestra_elemento']) . '</td>';
        $html .= '<td>' . nl2br(htmlspecialchars($h['descripcion_hallazgo'])) . '</td>';
        $html .= '<td>' . nl2br(htmlspecialchars($h['recomendacion'])) . '</td>';
        $html .= '</tr>';
    }
    $html .= '</tbody></table>';
} else {
    $html .= '<p>¡Excelente! No se encontraron no conformidades en esta auditoría.</p>';
}
$html .= '</div>';

$html .= '</div>'; // End main content container

$html .= '</body></html>';

// Configurar Dompdf
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);

$dompdf->loadHtml($html);

// (Opcional) Configurar el tamaño del papel y la orientación
$dompdf->setPaper('A4', 'portrait');

// Renderizar el HTML como PDF
$dompdf->render();

// Enviar el PDF al navegador
$dompdf->stream('informe_auditoria_' . $auditoria['nombre_proyecto'] . '.pdf', ['Attachment' => false]); // Changed to false for easier testing
