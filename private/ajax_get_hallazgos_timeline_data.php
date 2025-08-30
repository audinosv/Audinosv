<?php
session_start();
require_once '../config/database.php';

// Custom Set class for PHP (since PHP doesn't have a native Set)
class Set implements IteratorAggregate, Countable {
    private $elements = [];

    public function add($element) {
        $this->elements[$element] = true;
    }

    public function has($element) {
        return isset($this->elements[$element]);
    }

    public function delete($element) {
        unset($this->elements[$element]);
    }

    public function clear() {
        $this->elements = [];
    }

    public function size() {
        return count($this->elements);
    }

    public function getIterator(): Traversable {
        return new ArrayIterator(array_keys($this->elements));
    }

    public function count(): int {
        return $this->size();
    }
}

header('Content-Type: application/json');

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'cliente') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$auditoria_id = isset($_GET['auditoria_id']) ? (int)$_GET['auditoria_id'] : 0;
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'historico';

if ($auditoria_id === 0) {
    echo json_encode(['error' => 'Invalid audit ID']);
    exit;
}

$date_condition = "";
$today = date('Y-m-d');

switch ($filtro) {
    case 'dia':
        $date_condition = "AND (DATE(h.fecha_creacion) = '$today' OR DATE(h.fecha_verificacion) = '$today')";
        break;
    case 'semana':
        $date_condition = "AND (h.fecha_creacion >= DATE_SUB('$today', INTERVAL 7 DAY) OR h.fecha_verificacion >= DATE_SUB('$today', INTERVAL 7 DAY))";
        break;
    case 'quincena':
        $date_condition = "AND (h.fecha_creacion >= DATE_SUB('$today', INTERVAL 15 DAY) OR h.fecha_verificacion >= DATE_SUB('$today', INTERVAL 15 DAY))";
        break;
    case 'mes':
        $date_condition = "AND (h.fecha_creacion >= DATE_SUB('$today', INTERVAL 30 DAY) OR h.fecha_verificacion >= DATE_SUB('$today', INTERVAL 30 DAY))";
        break;
    case 'historico':
    default:
        $date_condition = ""; // No date filter
        break;
}

$sql_hallazgos_filtered = "
    SELECT h.fecha_creacion, h.fecha_verificacion
    FROM auditoria_hallazgos h
    WHERE h.auditoria_id = ?
    $date_condition
    ORDER BY h.fecha_creacion ASC
";

$stmt_hallazgos_filtered = $conn->prepare($sql_hallazgos_filtered);
$stmt_hallazgos_filtered->bind_param("i", $auditoria_id);
$stmt_hallazgos_filtered->execute();
$result_hallazgos_filtered = $stmt_hallazgos_filtered->get_result();

$hallazgos_data = [];
while ($row = $result_hallazgos_filtered->fetch_assoc()) {
    $hallazgos_data[] = $row;
}
$stmt_hallazgos_filtered->close();
$conn->close();

// Process data for timeline chart
$dates = new Set();
foreach ($hallazgos_data as $h) {
    if ($h['fecha_creacion']) {
        $dates->add(explode(' ', $h['fecha_creacion'])[0]);
    }
    if ($h['fecha_verificacion']) {
        $dates->add(explode(' ', $h['fecha_verificacion'])[0]);
    }
}
$sortedDates = array_values(array_unique(array_filter(iterator_to_array($dates)))); // Convert Set to array, filter empty, unique, then sort
sort($sortedDates);

$abiertosAcumulados = 0;
$cerradosAcumulados = 0;
$abiertosData = [];
$cerradosData = [];
$hallazgosPorCreacion = [];
$hallazgosPorVerificacion = [];

foreach ($hallazgos_data as $h) {
    if ($h['fecha_creacion']) {
        $creacion = explode(' ', $h['fecha_creacion'])[0];
        $hallazgosPorCreacion[$creacion] = ($hallazgosPorCreacion[$creacion] ?? 0) + 1;
    }
    if ($h['fecha_verificacion']) {
        $verificacion = explode(' ', $h['fecha_verificacion'])[0];
        $hallazgosPorVerificacion[$verificacion] = ($hallazgosPorVerificacion[$verificacion] ?? 0) + 1;
    }
}

foreach ($sortedDates as $date) {
    $abiertosAcumulados += ($hallazgosPorCreacion[$date] ?? 0);
    $cerradosAcumulados += ($hallazgosPorVerificacion[$date] ?? 0);
    $abiertosData[] = $abiertosAcumulados;
    $cerradosData[] = $cerradosAcumulados;
}

echo json_encode([
    'labels' => $sortedDates,
    'abiertosData' => $abiertosData,
    'cerradosData' => $cerradosData
]);

