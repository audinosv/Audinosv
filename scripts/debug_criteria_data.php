<?php
require_once '../config/database.php';

echo "<h2>Debugging Criteria Data in normativa_puntos_control</h2>";

$sql = "SELECT id, normativa_nombre, normativa_version, punto_control_ref, descripcion, nivel_conformidad, principio, bloque, pauta FROM normativa_puntos_control ORDER BY principio, punto_control_ref";
$result = $conn->query($sql);

$criteria_by_principle = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $principio = $row['principio'] ?: 'Sin Principio';
        if (!isset($criteria_by_principle[$principio])) {
            $criteria_by_principle[$principio] = [];
        }
        $criteria_by_principle[$principio][] = $row;
    }
} else {
    echo "<p>No se encontraron criterios en la tabla `normativa_puntos_control`.</p>";
}

$conn->close();

if (!empty($criteria_by_principle)) {
    foreach ($criteria_by_principle as $principio_name => $criteria_list) {
        echo "<h3>" . htmlspecialchars($principio_name) . "</h3>";
        echo "<table border=\"1\" style=\"width:100%; border-collapse: collapse;\">";
        echo "<thead><tr><th>ID</th><th>Normativa</th><th>Versión</th><th>Punto Ref.</th><th>Descripción</th><th>Nivel</th><th>Bloque</th><th>Pauta</th></tr></thead>";
        echo "<tbody>";
        foreach ($criteria_list as $criterion) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($criterion['id']) . "</td>";
            echo "<td>" . htmlspecialchars($criterion['normativa_nombre']) . "</td>";
            echo "<td>" . htmlspecialchars($criterion['normativa_version']) . "</td>";
            echo "<td>" . htmlspecialchars($criterion['punto_control_ref']) . "</td>";
            echo "<td>" . htmlspecialchars($criterion['descripcion']) . "</td>";
            echo "<td>" . htmlspecialchars($criterion['nivel_conformidad']) . "</td>";
            echo "<td>" . htmlspecialchars($criterion['bloque']) . "</td>";
            echo "<td>" . htmlspecialchars($criterion['pauta']) . "</td>";
            echo "</tr>";
        }
        echo "</tbody>";
        echo "</table>";
    }
} else {
    echo "<p>No hay datos para mostrar.</p>";
}
?>