<?php
require_once '../config/database.php';

echo "<pre>";

// --- Insertar Cliente de Prueba ---

$nombre_cliente = 'Cliente de Prueba';
$email_cliente = 'cliente@ejemplo.com';
$password_cliente = 'cliente123';
$rol_id_cliente = 1; // ID del rol de cliente

// Hashear la contraseña
$password_hash = password_hash($password_cliente, PASSWORD_BCRYPT);

// Verificar si el cliente ya existe
$sql_check = "SELECT id FROM usuarios WHERE email = ?";
if ($stmt_check = $conn->prepare($sql_check)) {
    $stmt_check->bind_param("s", $email_cliente);
    $stmt_check->execute();
    $stmt_check->store_result();

    if ($stmt_check->num_rows > 0) {
        echo "El cliente de prueba ya existe.\n";
    } else {
        // Insertar el nuevo cliente
        $sql_insert = "INSERT INTO usuarios (nombre, email, password, rol_id) VALUES (?, ?, ?, ?)";
        if ($stmt_insert = $conn->prepare($sql_insert)) {
            $stmt_insert->bind_param("sssi", $nombre_cliente, $email_cliente, $password_hash, $rol_id_cliente);

            if ($stmt_insert->execute()) {
                echo "Cliente de prueba insertado correctamente.\n";
                echo "Email: " . $email_cliente . "\n";
                echo "Contraseña: " . $password_cliente . "\n";
            } else {
                echo "Error al insertar el cliente de prueba.\n";
            }
            $stmt_insert->close();
        }
    }
    $stmt_check->close();
}

// --- Insertar Administrador de Prueba ---

$nombre_admin = 'Admin General';
$email_admin = 'admin@ejemplo.com';
$password_admin = 'admin123';
$rol_id_admin = 3; // ID del rol de admin

// Hashear la contraseña
$password_hash_admin = password_hash($password_admin, PASSWORD_BCRYPT);

// Verificar si el admin ya existe
$sql_check_admin = "SELECT id FROM usuarios WHERE email = ?";
if ($stmt_check_admin = $conn->prepare($sql_check_admin)) {
    $stmt_check_admin->bind_param("s", $email_admin);
    $stmt_check_admin->execute();
    $stmt_check_admin->store_result();

    if ($stmt_check_admin->num_rows > 0) {
        echo "El administrador de prueba ya existe.\n";
    } else {
        // Insertar el nuevo admin
        $sql_insert_admin = "INSERT INTO usuarios (nombre, email, password, rol_id) VALUES (?, ?, ?, ?)";
        if ($stmt_insert_admin = $conn->prepare($sql_insert_admin)) {
            $stmt_insert_admin->bind_param("sssi", $nombre_admin, $email_admin, $password_hash_admin, $rol_id_admin);

            if ($stmt_insert_admin->execute()) {
                echo "Administrador de prueba insertado correctamente.\n";
                echo "Email: " . $email_admin . "\n";
                echo "Contraseña: " . $password_admin . "\n";
            } else {
                echo "Error al insertar el administrador de prueba.\n";
            }
            $stmt_insert_admin->close();
        }
    }
    $stmt_check_admin->close();
}


$conn->close();

echo "</pre>";
?>