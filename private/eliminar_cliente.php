<?php
session_start();

// Seguridad: solo auditores y administradores pueden acceder
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !in_array($_SESSION['rol'], ['auditor', 'admin'])) {
    header("location: ../public/login.php");
    exit;
}

require_once '../config/database.php';

$cliente_id = $_GET['id'] ?? null;
$redirect_url = "ver_cliente.php?id=" . $cliente_id;
$list_url = "mis_clientes.php";

if (!$cliente_id) {
    header("location: " . $list_url);
    exit;
}

// Iniciar conexión a la base de datos
$conn->begin_transaction();

try {
    // 1. Verificar si el cliente tiene auditorías asociadas
    $sql_check_audits = "SELECT COUNT(*) as audit_count FROM auditorias WHERE cliente_id = ?";
    $stmt_check_audits = $conn->prepare($sql_check_audits);
    $stmt_check_audits->bind_param("i", $cliente_id);
    $stmt_check_audits->execute();
    $result_check_audits = $stmt_check_audits->get_result();
    $audit_count = $result_check_audits->fetch_assoc()['audit_count'];
    $stmt_check_audits->close();

    if ($audit_count > 0) {
        // Si tiene auditorías, no se puede eliminar
        throw new Exception("No se puede eliminar el cliente porque tiene auditorías asociadas. Considere ocultarlo en su lugar.");
    }

    // 2. Eliminar contactos asociados al cliente
    $sql_delete_contacts = "DELETE FROM clientes_contactos WHERE cliente_id = ?";
    $stmt_delete_contacts = $conn->prepare($sql_delete_contacts);
    $stmt_delete_contacts->bind_param("i", $cliente_id);
    $stmt_delete_contacts->execute();
    $stmt_delete_contacts->close();

    // 3. Eliminar el usuario (cliente)
    $sql_delete_user = "DELETE FROM usuarios WHERE id = ? AND rol_id = 1";
    $stmt_delete_user = $conn->prepare($sql_delete_user);
    $stmt_delete_user->bind_param("i", $cliente_id);
    $stmt_delete_user->execute();
    
    if ($stmt_delete_user->affected_rows > 0) {
        // Si la eliminación fue exitosa, confirmar la transacción
        $conn->commit();
        $_SESSION['success_message'] = "Cliente eliminado correctamente.";
        header("location: " . $list_url . "?success_message=" . urlencode("Cliente eliminado correctamente."));
    } else {
        // Si no se afectaron filas, puede que el cliente no existiera
        throw new Exception("No se encontró el cliente o ya fue eliminado.");
    }
    $stmt_delete_user->close();

} catch (Exception $e) {
    // Si algo falla, revertir la transacción
    $conn->rollback();
    $_SESSION['error_message'] = $e->getMessage();
    header("location: " . $redirect_url . "&error_message=" . urlencode($e->getMessage()));
} finally {
    // Cerrar la conexión
    if (isset($conn)) {
        $conn->close();
    }
}

exit;
?>