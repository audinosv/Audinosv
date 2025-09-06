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

$sql = "
    SELECT tipo_error, COUNT(*) as count
    FROM auditoria_hallazgos
    WHERE auditoria_id = ? AND tipo_error IS NOT NULL
";

$params = [$auditoria_id];
$types = "i";

if ($muestra_id !== 'all') {
    $sql .= " AND muestra_id = ?";
    $params[] = $muestra_id;
    $types .= "i";
}

$sql .= " GROUP BY tipo_error ORDER BY count DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$errores_comunes = [];
while ($row = $result->fetch_assoc()) {
    $errores_comunes[] = $row;
}

$stmt->close();
$conn->close();

echo json_encode($errores_comunes);
?>