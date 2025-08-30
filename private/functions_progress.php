<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Recalcula y actualiza el progreso de una auditoría en la base de datos.
 *
 * @param int $auditoria_id El ID de la auditoría a procesar.
 * @return bool True si se actualizó correctamente, False en caso de error.
 */
function recalculate_and_update_audit_progress($auditoria_id) {
    global $conn; // Usar la conexión global de database.php

    // 1. Obtener detalles de la auditoría (tipo, normativa, etc.)
    $sql_audit_details = "SELECT tipo_auditoria, normativa, normativa_version, nivel_conformidad FROM auditorias WHERE id = ?";
    $stmt_details = $conn->prepare($sql_audit_details);
    if (!$stmt_details) return false;
    $stmt_details->bind_param("i", $auditoria_id);
    $stmt_details->execute();
    $result_details = $stmt_details->get_result();
    $auditoria = $result_details->fetch_assoc();
    $stmt_details->close();

    if (!$auditoria) {
        return false; // Auditoría no encontrada
    }

    $tipo_auditoria = $auditoria['tipo_auditoria'];
    $progreso_porcentaje = 0.00;

    // 2. Obtener la muestra de la auditoría
    $sql_muestra = "SELECT id FROM auditoria_muestra WHERE auditoria_id = ?";
    $stmt_muestra = $conn->prepare($sql_muestra);
    $stmt_muestra->bind_param("i", $auditoria_id);
    $stmt_muestra->execute();
    $result_muestra = $stmt_muestra->get_result();
    $paginas_muestra = $result_muestra->fetch_all(MYSQLI_ASSOC);
    $total_paginas = count($paginas_muestra);
    $stmt_muestra->close();

    if ($total_paginas === 0) {
        // Si no hay muestra, el progreso es 0.
        $progreso_porcentaje = 0.00;
    } else {
        // 3. Calcular el progreso según el tipo de auditoría
        switch ($tipo_auditoria) {
            case 'Evaluación Directa':
                // Total Tareas = (Nº Páginas) * (Nº Criterios Aplicables)
                // Tareas Completadas = Nº de resultados guardados
                $sql_criterios = "SELECT COUNT(id) as total FROM normativa_puntos_control WHERE normativa_nombre = ? AND normativa_version = ? AND nivel_conformidad <= ?";
                $stmt_criterios = $conn->prepare($sql_criterios);
                $stmt_criterios->bind_param("sss", $auditoria['normativa'], $auditoria['normativa_version'], $auditoria['nivel_conformidad']);
                $stmt_criterios->execute();
                $total_criterios = $stmt_criterios->get_result()->fetch_assoc()['total'];
                $stmt_criterios->close();

                $total_tareas = $total_paginas * $total_criterios;

                $sql_completadas = "SELECT COUNT(id) as total FROM auditoria_resultados WHERE auditoria_id = ?";
                $stmt_completadas = $conn->prepare($sql_completadas);
                $stmt_completadas->bind_param("i", $auditoria_id);
                $stmt_completadas->execute();
                $tareas_completadas = $stmt_completadas->get_result()->fetch_assoc()['total'];
                $stmt_completadas->close();

                if ($total_tareas > 0) {
                    $progreso_porcentaje = ($tareas_completadas / $total_tareas) * 100;
                }
                break;

            case 'Auditoría por Hallazgos':
                // Total Tareas = Nº Páginas
                // Tareas Completadas = Nº de páginas únicas con al menos un resultado o hallazgo
                $sql_paginas_evaluadas = "SELECT COUNT(DISTINCT muestra_id) as total FROM (
                                            SELECT muestra_id FROM auditoria_resultados WHERE auditoria_id = ?
                                            UNION
                                            SELECT muestra_id FROM auditoria_hallazgos WHERE auditoria_id = ?
                                        ) as paginas_con_actividad";
                $stmt_paginas_evaluadas = $conn->prepare($sql_paginas_evaluadas);
                $stmt_paginas_evaluadas->bind_param("ii", $auditoria_id, $auditoria_id);
                $stmt_paginas_evaluadas->execute();
                $paginas_evaluadas = $stmt_paginas_evaluadas->get_result()->fetch_assoc()['total'];
                $stmt_paginas_evaluadas->close();

                if ($total_paginas > 0) {
                    $progreso_porcentaje = ($paginas_evaluadas / $total_paginas) * 100;
                }
                break;

            case 'Auditar por Bloques':
                // Total Tareas = (Nº Páginas) * (Nº Bloques)
                // Tareas Completadas = Suma de bloques completados por cada página
                $sql_bloques = "SELECT DISTINCT bloque FROM normativa_puntos_control WHERE normativa_nombre = ? AND bloque IS NOT NULL";
                $stmt_bloques = $conn->prepare($sql_bloques);
                $stmt_bloques->bind_param("s", $auditoria['normativa']);
                $stmt_bloques->execute();
                $result_bloques = $stmt_bloques->get_result();
                $bloques = $result_bloques->fetch_all(MYSQLI_ASSOC);
                $total_bloques = count($bloques);
                $stmt_bloques->close();

                $total_tareas = $total_paginas * $total_bloques;
                $tareas_completadas = 0;

                if ($total_tareas > 0) {
                    foreach ($paginas_muestra as $pagina) {
                        foreach ($bloques as $bloque) {
                            $sql_puntos_bloque = "SELECT COUNT(id) as total FROM normativa_puntos_control WHERE normativa_nombre = ? AND bloque = ?";
                            $stmt_puntos_bloque = $conn->prepare($sql_puntos_bloque);
                            $stmt_puntos_bloque->bind_param("ss", $auditoria['normativa'], $bloque['bloque']);
                            $stmt_puntos_bloque->execute();
                            $puntos_en_bloque = $stmt_puntos_bloque->get_result()->fetch_assoc()['total'];
                            $stmt_puntos_bloque->close();

                            $sql_puntos_evaluados = "SELECT COUNT(ar.id) as total 
                                                   FROM auditoria_resultados ar
                                                   JOIN normativa_puntos_control npc ON ar.punto_control_id = npc.id
                                                   WHERE ar.auditoria_id = ? AND ar.muestra_id = ? AND npc.bloque = ?";
                            $stmt_puntos_evaluados = $conn->prepare($sql_puntos_evaluados);
                            $stmt_puntos_evaluados->bind_param("iis", $auditoria_id, $pagina['id'], $bloque['bloque']);
                            $stmt_puntos_evaluados->execute();
                            $puntos_evaluados_en_bloque = $stmt_puntos_evaluados->get_result()->fetch_assoc()['total'];
                            $stmt_puntos_evaluados->close();

                            if ($puntos_evaluados_en_bloque >= $puntos_en_bloque) {
                                $tareas_completadas++;
                            }
                        }
                    }
                    $progreso_porcentaje = ($tareas_completadas / $total_tareas) * 100;
                }
                break;
        }
    }

    // 4. Actualizar la base de datos
    $sql_update = "UPDATE auditorias SET porcentaje_progreso = ? WHERE id = ?";
    $stmt_update = $conn->prepare($sql_update);
    if (!$stmt_update) return false;
    
    // Formatear a 2 decimales
    $progreso_formateado = number_format($progreso_porcentaje, 2);

    $stmt_update->bind_param("di", $progreso_formateado, $auditoria_id);
    $success = $stmt_update->execute();
    $stmt_update->close();

    return $success;
}
?>