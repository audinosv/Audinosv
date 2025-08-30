<?php
require_once '../config/database.php';

$bloques_mapeo = [
    'Navegación mediante teclado' => ['2.1.1', '2.1.2', '2.1.4', '2.4.3', '2.4.7', '2.4.11', '2.4.12', '2.4.13', '3.2.1', '2.5.1', '2.5.2', '2.5.4', '2.5.6', '2.5.7'],
    'Colores y contraste' => ['1.4.1', '1.4.3', '1.4.6', '1.4.11', '1.4.7'],
    'Contenido de Texto y Legibilidad' => ['3.1.1', '3.1.2', '3.1.3', '3.1.4', '3.1.5', '3.1.6', '1.4.8', '1.4.12'],
    'Formularios y Entradas de Usuario' => ['1.3.5', '3.3.1', '3.3.2', '3.3.3', '3.3.4', '3.3.5', '3.3.6', '3.3.7', '3.3.8', '3.3.9', '2.5.3', '3.2.2', '1.3.3', '1.3.6', '2.2.1', '2.2.3', '2.2.4', '2.2.5', '2.2.6'],
    'Imágenes y Contenido No Textual' => ['1.1.1', '1.4.5', '1.4.9'],
    'Tablas de Datos' => ['1.3.1'],
    'Multimedia (Audio y Vídeo)' => ['1.2.1', '1.2.2', '1.2.3', '1.2.4', '1.2.5', '1.2.6', '1.2.7', '1.2.8', '1.2.9', '1.4.2', '2.2.2', '2.3.1', '2.3.2', '2.3.3'],
    'Diseño Responsivo y Adaptabilidad' => ['1.3.4', '1.4.4', '1.4.10', '2.5.5', '2.5.8', '1.4.13'],
    'Navegación y Estructura del Sitio' => ['1.3.2', '2.4.1', '2.4.2', '2.4.4', '2.4.5', '2.4.6', '2.4.8', '2.4.9', '2.4.10', '3.2.3', '3.2.4', '3.2.5', '3.2.6'],
    'Lectores de Pantalla' => ['4.1.1', '4.1.2', '4.1.3']
];

echo "<pre>";
$total_actualizados = 0;

foreach ($bloques_mapeo as $bloque => $criterios) {
    echo "Asignando bloque: <strong>$bloque</strong>...\n";
    if (empty($criterios)) continue;

    $placeholders = implode(',', array_fill(0, count($criterios), '?'));
    $sql = "UPDATE normativa_puntos_control SET bloque = ? WHERE punto_control_ref IN ($placeholders)";
    
    if ($stmt = $conn->prepare($sql)) {
        $types = 's' . str_repeat('s', count($criterios));
        $params = array_merge([$bloque], $criterios);
        $stmt->bind_param($types, ...$params);

        if ($stmt->execute()) {
            $afectados = $stmt->affected_rows;
            echo "  - Bloque '" . htmlspecialchars($bloque) . "' asignado a $afectados criterios.\n";
            $total_actualizados += $afectados;
        } else {
            echo "  - <span style='color:red;'>Error al ejecutar la consulta para el bloque $bloque: " . htmlspecialchars($stmt->error) . "</span>\n";
        }
        $stmt->close();
    } else {
        echo "<span style='color:red;'>Error al preparar la consulta: " . htmlspecialchars($conn->error) . "</span>\n";
    }
    echo "\n";
}

$conn->close();

echo "</pre>";
echo "<hr>";
echo "<h3>Resumen de la re-clasificación:</h3>";
echo "<p><strong style='color:green;'>$total_actualizados</strong> registros fueron actualizados con la nueva estructura de bloques.</p>";

?>