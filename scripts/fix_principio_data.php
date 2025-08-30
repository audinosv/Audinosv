<?php
require_once '../config/database.php';
require_once '../private/wcag_criteria.php';

echo "Iniciando script de corrección de datos de principios...<br>";

$principio_map = [
    '1' => '1. Perceptible',
    '2' => '2. Operable',
    '3' => '3. Comprensible',
    '4' => '4. Robusto',
];

$sql_select = "SELECT id, punto_control_ref, principio FROM normativa_puntos_control";
$result = $conn->query($sql_select);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $id = $row['id'];
        $punto_control_ref = $row['punto_control_ref'];
        $current_principio = $row['principio'];

        $parts = explode('.', $punto_control_ref);
        $principio_num = $parts[0] ?? '';
        $correct_principio = $principio_map[$principio_num] ?? null;

        if ($correct_principio && $current_principio !== $correct_principio) {
            $sql_update = "UPDATE normativa_puntos_control SET principio = ? WHERE id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("si", $correct_principio, $id);
            if ($stmt_update->execute()) {
                echo "Actualizado ID: {$id} - Punto: {$punto_control_ref} - Principio anterior: '{$current_principio}' a '{$correct_principio}'<br>";
            } else {
                echo "Error al actualizar ID {$id}: " . $stmt_update->error . "<br>";
            }
            $stmt_update->close();
        } else if (!$correct_principio) {
            echo "Advertencia: No se pudo determinar el principio correcto para ID {$id} - Punto: {$punto_control_ref}<br>";
        } else {
            echo "ID: {$id} - Principio ya es correcto: '{$current_principio}'<br>";
        }
    }
} else {
    echo "No se encontraron puntos de control en la base de datos.<br>";
}

$conn->close();
echo "Script de corrección finalizado.<br>";
?>