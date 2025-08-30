<?php
require_once '../vendor/autoload.php';
require_once '../config/database.php';

use Dompdf\Dompdf;
use Dompdf\Options;

session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'auditor') {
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

// Preparar el HTML para Dompdf
$html = "<!DOCTYPE html>
<html lang=\"es\">
<head>
    <meta charset=\"UTF-8\">
    <title>Acuerdo de Auditoría</title>
    <style>
        @page {
            margin: 30px 40px;
        }
        body { font-family: 'Helvetica', sans-serif; color: #333; line-height: 1.6; }
        h1, h2, h3, h4 { color: #2c3e50; margin-bottom: 0.5em; }
        h1 { font-size: 24px; text-align: center; margin-bottom: 1em; }
        h2 { font-size: 20px; border-bottom: 1px solid #ccc; padding-bottom: 5px; margin-top: 20px; }
        h3 { font-size: 16px; margin-top: 15px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 12px; word-wrap: break-word; }
        th { background-color: #f2f2f2; font-weight: bold; width: 30%; }
        .section { margin-bottom: 25px; }
        .footer { width: 100%; text-align: center; position: fixed; bottom: 0px; font-size: 10px; color: #777; }
        .pagenum:before { content: counter(page); }
        ul { margin: 0; padding: 0; list-style: none; }
        ul li { margin-bottom: 5px; }
    </style>
</head>
<body>";

$html .= '<div class="footer">Página <span class="pagenum"></span></div>';

$html .= '<h1>Acuerdo de Auditoría de Accesibilidad</h1>';

$html .= '<div class="section">';
$html .= '<h2>Datos Generales de la Auditoría</h2>';
$html .= '<p>Se acuerda con <strong>' . htmlspecialchars($auditoria['nombre_cliente']) . '</strong> la realización de una auditoría de accesibilidad para el proyecto <strong>' . htmlspecialchars($auditoria['nombre_proyecto']) . '</strong>.</p>';
$html .= '<table>';
$html .= '<tr><th>Tipo de Auditoría</th><td>' . htmlspecialchars($auditoria['tipo_auditoria']) . '</td></tr>';
$html .= '<tr><th>Fecha de Solicitud</th><td>' . htmlspecialchars(date('d/m/Y', strtotime($auditoria['fecha_solicitud']))) . '</td></tr>';
$html .= '<tr><th>Normativa Aplicada</th><td>' . htmlspecialchars($auditoria['normativa']) . '</td></tr>';
if (!empty($auditoria['nivel_conformidad'])) {
    $html .= '<tr><th>Nivel de Conformidad</th><td>' . htmlspecialchars($auditoria['nivel_conformidad']) . '</td></tr>';
}
$html .= '</table>';
$html .= '</div>';

$html .= '<div class="section">';
$html .= '<h2>Objetivo y Entorno</h2>';
$html .= '<table>';
$html .= '<tr><th>Activo a Auditar</th><td><strong>' . htmlspecialchars($auditoria['tipo_auditoria']) . ':</strong> ' . htmlspecialchars($auditoria['url_objetivo'] ?: $auditoria['nombre_artefacto']) . '</td></tr>';

if (!empty($auditoria['entorno_navegador'])) {
    $html .= '<tr><th>Navegador Web</th><td>' . htmlspecialchars($auditoria['entorno_navegador']) . '</td></tr>';
}
if (!empty($auditoria['entorno_editor'])) {
    $html .= '<tr><th>Editor</th><td>' . htmlspecialchars($auditoria['entorno_editor']) . '</td></tr>';
}
if (!empty($auditoria['entorno_dispositivo_app'])) {
    $html .= '<tr><th>Dispositivo</th><td>' . htmlspecialchars($auditoria['entorno_dispositivo_app']) . '</td></tr>';
}
if (!empty($auditoria['entorno_nombre_navegador_editor'])) {
    $html .= '<tr><th>Nombre Navegador/Editor</th><td>' . htmlspecialchars($auditoria['entorno_nombre_navegador_editor']) . '</td></tr>';
}
if (!empty($auditoria['entorno_version_navegador_editor'])) {
    $html .= '<tr><th>Versión Navegador/Editor</th><td>' . htmlspecialchars($auditoria['entorno_version_navegador_editor']) . '</td></tr>';
}
if (!empty($auditoria['entorno_detalles_pantalla'])) {
    $html .= '<tr><th>Detalles de Pantalla</th><td>' . nl2br(htmlspecialchars($auditoria['entorno_detalles_pantalla'])) . '</td></tr>';
}

$html .= '</table>';

if (!empty($tecnologias)) {
    $html .= '<h3>Tecnologías de Asistencia Utilizadas</h3>';
    $html .= '<ul>';
    foreach ($tecnologias as $tech) {
        $html .= '<li>' . htmlspecialchars($tech['tipo_tecnologia']) . ': ' . htmlspecialchars($tech['nombre_tecnologia']) . ' (Versión: ' . htmlspecialchars($tech['version_tecnologia']) . ')</li>';
    }
    $html .= '</ul>';
}

if (!empty($dispositivos)) {
    $html .= '<h3>Dispositivos Utilizados</h3>
    <ul>';
    foreach ($dispositivos as $dev) {
        $html .= '<li>' . htmlspecialchars($dev['tipo_dispositivo']) . ': ' . htmlspecialchars($dev['sistema_operativo']) . ' (Versión: ' . htmlspecialchars($dev['version_so']) . ')</li>';
    }
    $html .= '</ul>';
}

$html .= '</div>';

$html .= '<div class="section">';
$html .= '<h2>Alcance de la Auditoría</h2>';
$html .= '<table>';
$html .= '<tr><th>Estándar</th><td>' . htmlspecialchars($auditoria['alcance_estandar']) . '</td></tr>';
$html .= '<tr><th>Versión</th><td>' . htmlspecialchars($auditoria['alcance_version']) . '</td></tr>';
if (!empty($auditoria['alcance_nivel_conformidad_adicional'])) {
    $html .= '<tr><th>Nivel de Conformidad Adicional</th><td>' . htmlspecialchars($auditoria['alcance_nivel_conformidad_adicional']) . '</td></tr>';
}
if (!empty($auditoria['alcance_normativas'])) {
    $html .= '<tr><th>Normativas Específicas</th><td>' . htmlspecialchars($auditoria['alcance_normativas']) . '</td></tr>';
}

$alcance_tipo_analisis = json_decode($auditoria['alcance_tipo_analisis'], true);
if (!empty($alcance_tipo_analisis)) {
    $html .= '<tr><th>Tipo de Análisis</th><td><ul>';
    foreach ($alcance_tipo_analisis as $analisis) {
        $html .= '<li>' . htmlspecialchars($analisis) . '</li>';
    }
    $html .= '</ul></td></tr>';
}
$html .= '</table>';
$html .= '</div>';

$html .= '<div class="section">';
$html .= '<h2>Documentación a Entregar</h2>';
$documentacion_entregable = json_decode($auditoria['documentacion_entregable'], true);
if (!empty($documentacion_entregable)) {
    $html .= '<ul>';
    foreach ($documentacion_entregable as $doc) {
        $html .= '<li>' . htmlspecialchars($doc) . '</li>';
    }
    $html .= '</ul>';
} else {
    $html .= '<p>No se especificó documentación a entregar.</p>';
}
$html .= '</div>';

$html .= '<div class="section">';
$html .= '<h2>Cronología Estimada</h2>';
$html .= '<table>';
if (!empty($auditoria['cronologia_inicio'])) {
    $html .= '<tr><th>Fecha de Inicio</th><td>' . htmlspecialchars(date('d/m/Y', strtotime($auditoria['cronologia_inicio']))) . '</td></tr>';
}
if (!empty($auditoria['cronologia_entrega_provisional'])) {
    $html .= '<tr><th>Entrega Provisional</th><td>' . htmlspecialchars(date('d/m/Y', strtotime($auditoria['cronologia_entrega_provisional']))) . '</td></tr>';
}
if (!empty($auditoria['cronologia_entrega_definitiva'])) {
    $html .= '<tr><th>Entrega Definitiva</th><td>' . htmlspecialchars(date('d/m/Y', strtotime($auditoria['cronologia_entrega_definitiva']))) . '</td></tr>';
}
$html .= '</table>';
$html .= '</div>';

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
$dompdf->stream('acuerdo_auditoria_' . $auditoria['nombre_proyecto'] . '.pdf', ['Attachment' => false]);

?>