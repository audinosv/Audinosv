<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || ($_SESSION["rol"] !== 'auditor' && $_SESSION["rol"] !== 'cliente')) {
    header("location: ../public/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $auditoria_id = $_POST['auditoria_id'] ?? null;
    $elementos = $_POST['elementos'] ?? [];

    if (!$auditoria_id || !is_numeric($auditoria_id)) {
        header("location: gestionar_auditoria.php?id=" . $auditoria_id . "&status=error");
        exit;
    }

    $auditoria_id = (int)$auditoria_id;
    $success = true;

    foreach ($elementos as $muestra_id => $data) {
        $muestra_id = (int)$data['muestra_id'];
        $num_botones = (int)($data['num_botones'] ?? 0);
        $num_enlaces = (int)($data['num_enlaces'] ?? 0);
        $num_imagenes = (int)($data['num_imagenes'] ?? 0);
        $num_formularios = (int)($data['num_formularios'] ?? 0);
        $num_campos_entrada = (int)($data['num_campos_entrada'] ?? 0);
        $num_elementos_interactivos_js = (int)($data['num_elementos_interactivos_js'] ?? 0);

        // Check if a record already exists for this auditoria_id and muestra_id
        $sql_check = "SELECT id FROM auditoria_paginas_descripcion WHERE auditoria_id = ? AND muestra_id = ?";
        if ($stmt_check = $conn->prepare($sql_check)) {
            $stmt_check->bind_param("ii", $auditoria_id, $muestra_id);
            $stmt_check->execute();
            $stmt_check->store_result();

            if ($stmt_check->num_rows > 0) {
                // Update existing record
                $sql_update = "UPDATE auditoria_paginas_descripcion SET num_botones = ?, num_enlaces = ?, num_imagenes = ?, num_formularios = ?, num_campos_entrada = ?, num_elementos_interactivos_js = ? WHERE auditoria_id = ? AND muestra_id = ?";
                if ($stmt_update = $conn->prepare($sql_update)) {
                    $stmt_update->bind_param("iiiiiiii", $num_botones, $num_enlaces, $num_imagenes, $num_formularios, $num_campos_entrada, $num_elementos_interactivos_js, $auditoria_id, $muestra_id);
                    if (!$stmt_update->execute()) {
                        $success = false;
                        error_log("Error updating page description: " . $stmt_update->error);
                    }
                    $stmt_update->close();
                } else {
                    $success = false;
                    error_log("Error preparing update statement: " . $conn->error);
                }
            } else {
                // Insert new record
                $sql_insert = "INSERT INTO auditoria_paginas_descripcion (auditoria_id, muestra_id, num_botones, num_enlaces, num_imagenes, num_formularios, num_campos_entrada, num_elementos_interactivos_js) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                if ($stmt_insert = $conn->prepare($sql_insert)) {
                    $stmt_insert->bind_param("iiiiiiii", $auditoria_id, $muestra_id, $num_botones, $num_enlaces, $num_imagenes, $num_formularios, $num_campos_entrada, $num_elementos_interactivos_js);
                    if (!$stmt_insert->execute()) {
                        $success = false;
                        error_log("Error inserting page description: " . $stmt_insert->error);
                    }
                    $stmt_insert->close();
                } else {
                    $success = false;
                    error_log("Error preparing insert statement: " . $conn->error);
                }
            }
            $stmt_check->close();
        } else {
            $success = false;
            error_log("Error preparing check statement: " . $conn->error);
        }
    }

    $conn->close();

    if ($success) {
        header("location: iniciar_auditoria.php?id=" . $auditoria_id . "&status=success");
    } else {
        header("location: iniciar_auditoria.php?id=" . $auditoria_id . "&status=error");
    }
    exit;
} else {
    // If not a POST request, redirect to the audit management page
    header("location: ver_auditorias.php");
    exit;
}
?>