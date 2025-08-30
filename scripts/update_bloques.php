<?php
require_once '../config/database.php';
require_once '../private/wcag_criteria.php';

echo "<pre>";

$total_actualizados = 0;
$total_no_encontrados = 0;

// Iterar sobre la estructura de bloques y criterios de wcag_criteria.php
foreach ($wcag_criteria as $bloque => $criterios) {
    echo "Procesando bloque: <strong>$bloque</strong>...\n";
    foreach ($criterios as $ref => $nombre) {
        // Limpiar la referencia para la búsqueda (ej. "1.3.1")
        $punto_control_ref = trim($ref);

        // Preparar y ejecutar la actualización
        $sql = "UPDATE normativa_puntos_control SET bloque = ? WHERE punto_control_ref = ? AND normativa_nombre LIKE '%WCAG%'";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param('ss', $bloque, $punto_control_ref);
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    echo "  - Criterio <strong>$punto_control_ref</strong> actualizado a bloque '" . htmlspecialchars($bloque) . "'. Filas afectadas: " . $stmt->affected_rows . "\n";
                    $total_actualizados += $stmt->affected_rows;
                } else {
                    echo "  - Criterio <strong>$punto_control_ref</strong> no encontrado o ya actualizado.\n";
                    $total_no_encontrados++;
                }
            } else {
                echo "  - <span style='color:red;'>Error al ejecutar la consulta para el criterio $punto_control_ref: " . htmlspecialchars($stmt->error) . "</span>\n";
            }
            $stmt->close();
        } else {
            echo "<span style='color:red;'>Error al preparar la consulta: " . htmlspecialchars($conn->error) . "</span>\n";
        }
    }
    echo "\n";
}

$conn->close();

echo "</pre>";
echo "<hr>";
echo "<h3>Resumen de la operación:</h3>";
echo "<p><strong style='color:green;'>$total_actualizados</strong> registros fueron actualizados correctamente.</p>";
echo "<p><strong style='color:orange;'>$total_no_encontrados</strong> criterios no necesitaron actualización (no encontrados o ya actualizados).</p>";

?>