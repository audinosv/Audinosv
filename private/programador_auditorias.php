<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol'];
$user_id = $_SESSION['user_id'];

require_once '../config/database.php';

$auditorias = [];

// Obtener las auditorías donde el usuario es programador
$sql = "SELECT a.id, a.nombre_proyecto,
        (SELECT COUNT(*) FROM auditoria_hallazgos WHERE auditoria_id = a.id) as total_errores,
        (SELECT COUNT(*) FROM auditoria_hallazgos WHERE auditoria_id = a.id AND estado_hallazgo = 'En Corrección') as en_proceso,
        (SELECT COUNT(*) FROM auditoria_hallazgos WHERE auditoria_id = a.id AND estado_hallazgo = 'Verificado') as resueltos,
        (SELECT COUNT(*) FROM auditoria_hallazgos WHERE auditoria_id = a.id AND estado_hallazgo = 'Pendiente') as pendientes,
        (SELECT COUNT(*) FROM hallazgo_soluciones hs JOIN auditoria_hallazgos ah ON hs.hallazgo_id = ah.id WHERE ah.auditoria_id = a.id AND hs.estado_solucion = 'Rechazada') as soluciones_rechazadas,
        (SELECT COUNT(*) FROM auditoria_hallazgos WHERE auditoria_id = a.id AND prioridad = 'Crítica') as severidad_bloqueante,
        (SELECT COUNT(*) FROM auditoria_hallazgos WHERE auditoria_id = a.id AND prioridad = 'Alta') as severidad_grave,
        (SELECT COUNT(*) FROM auditoria_hallazgos WHERE auditoria_id = a.id AND prioridad = 'Media') as severidad_moderado,
        (SELECT COUNT(*) FROM auditoria_hallazgos WHERE auditoria_id = a.id AND prioridad = 'Baja') as severidad_leve,
        (SELECT COUNT(DISTINCT ah.id) FROM auditoria_hallazgos ah JOIN hallazgo_soluciones hs ON ah.id = hs.hallazgo_id WHERE ah.auditoria_id = a.id AND hs.estado_solucion = 'Propuesta') as con_propuesta_enviada,
        (SELECT COUNT(*) FROM auditoria_hallazgos WHERE auditoria_id = a.id AND estado_hallazgo = 'No Aplica') as no_aplica
        FROM auditorias a
        JOIN auditoria_usuarios au ON a.id = au.auditoria_id
        WHERE au.usuario_id = ? AND au.rol_secundario = 'programador'
        ORDER BY a.fecha_solicitud DESC";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result) {
        die("Error executing query: " . $conn->error);
    }
    while ($row = $result->fetch_assoc()) {
        $auditorias[] = $row;
    }
    $stmt->close();
} else {
    die("Error preparing statement: " . $conn->error);
}
$conn->close();

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Auditorías</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4 text-primary">Mis Auditorías</h2>
        <hr class="bg-light mb-4">
        <p class="lead">A continuación se muestran las auditorías en las que estás asignado como programador. En cada una de ellas, puedes consultar los hallazgos de accesibilidad que se han detectado y necesitan tu atención.</p>

        <div class="table-responsive shadow-sm p-3 mb-5 bg-white rounded mt-4 fade-in">
            <h3 class="mb-3 text-primary">Listado de Auditorías</h3>
            <table id="auditoriasTable" class="table table-hover table-bordered">
                <thead class="table-light">
                    <tr>
                        <th class="text-center fw-bold">Atención</th>
                        <th class="fw-bold">Auditoría</th>
                        <th class="text-center fw-bold">Total Hallazgos</th>
                        <th class="text-center fw-bold">En proceso</th>
                        <th class="text-center fw-bold">Resueltos</th>
                        <th class="text-center fw-bold">Progreso</th>
                        <th class="text-center fw-bold">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($auditorias)): ?>
                        <tr>
                            <td colspan="7" class="text-center">No tienes tareas asignadas como programador en ninguna auditoría.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($auditorias as $auditoria):
                            $total_errores = $auditoria['total_errores'];
                            $resueltos = $auditoria['resueltos'];
                            $progreso = ($total_errores > 0) ? (($resueltos + $auditoria['no_aplica']) / $total_errores) * 100 : 0;
                            $color_barra = '';
                            $color_texto = 'black';
                            if ($progreso < 25) {
                                $color_barra = 'bg-danger';
                                $color_texto = 'white';
                            } elseif ($progreso < 75) {
                                $color_barra = 'bg-warning';
                                $color_texto = 'black';
                            } else {
                                $color_barra = 'bg-success';
                                $color_texto = 'white';
                            }

                            // Tooltips
                            $tooltip_total = "Bloqueante: {$auditoria['severidad_bloqueante']}\nGrave: {$auditoria['severidad_grave']}\nModerado: {$auditoria['severidad_moderado']}\nLeve: {$auditoria['severidad_leve']}";
                            $en_proceso_sin_propuesta = $auditoria['en_proceso'] - $auditoria['con_propuesta_enviada'];
                            $tooltip_en_proceso = "Sin propuesta: {$en_proceso_sin_propuesta}\nCon propuesta enviada: {$auditoria['con_propuesta_enviada']}";
                            $tooltip_resueltos = "Verificados: {$auditoria['resueltos']}\nNo Aplica: {$auditoria['no_aplica']}";
                            ?>
                            <tr>
                                <td class="text-center">
                                    <?php if ($auditoria['pendientes'] > 0 || $auditoria['soluciones_rechazadas'] > 0): ?>
                                        <i class="fas fa-flag text-danger" data-bs-toggle="tooltip" title="Nuevos hallazgos o soluciones rechazadas"></i>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></td>
                                <td class="text-center text-danger fw-bold" data-bs-toggle="tooltip" title="<?php echo $tooltip_total; ?>">
                                    <i class="fas fa-exclamation-triangle me-1"></i><?php echo $total_errores; ?>
                                </td>
                                <td class="text-center text-dark fw-bold" data-bs-toggle="tooltip" title="<?php echo $tooltip_en_proceso; ?>">
                                    <i class="fas fa-tasks me-1"></i><?php echo $auditoria['en_proceso']; ?>
                                </td>
                                <td class="text-center text-success fw-bold" data-bs-toggle="tooltip" title="<?php echo $tooltip_resueltos; ?>">
                                    <i class="fas fa-check-circle me-1"></i><?php echo $auditoria['resueltos'] + $auditoria['no_aplica']; ?>
                                </td>
                                <td class="text-center">
                                    <div class="progress" style="height: 22px; font-size: 0.8rem;" title="<?php echo ($resueltos + $auditoria['no_aplica']) . ' de ' . $total_errores . ' tareas completadas'; ?>">
                                        <div class="progress-bar progress-bar-striped progress-bar-animated progress-bar-animated-fill <?php echo $color_barra; ?>" role="progressbar" style="width: <?php echo $progreso; ?>%; color: <?php echo $color_texto; ?>; font-weight: bold;" aria-valuenow="<?php echo $progreso; ?>" aria-valuemin="0" aria-valuemax="100">
                                            <?php echo round($progreso, 2); ?>%
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <a href="programador_ver_errores.php?auditoria_id=<?php echo $auditoria['id']; ?>" class="btn btn-light btn-sm border" title="Consultar Hallazgos">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="text-muted small mt-3">
            <p><strong>Leyenda:</strong></p>
            <ul class="list-unstyled">
                <li><i class="fas fa-flag text-danger"></i>: Indica que hay hallazgos nuevos pendientes de atender o propuestas de solución que han sido rechazadas por el auditor.</li>
                <li><strong>Total Hallazgos:</strong> Número total de errores de accesibilidad detectados en la auditoría.</li>
                <li><strong>En proceso:</strong> Hallazgos que están siendo corregidos actualmente.</li>
                <li><strong>Resueltos:</strong> Hallazgos que han sido corregidos y verificados por el auditor o marcados como 'No Aplica'.</li>
                <li><strong>Progreso:</strong> Porcentaje de hallazgos resueltos respecto al total.</li>
                <li><strong>Acciones:</strong> Pulse en el icono del ojo para ver el listado detallado de hallazgos y gestionarlos.</li>
            </ul>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(function () {
            // Inicializar todos los tooltips en la página
            $('[data-bs-toggle="tooltip"]').tooltip();

            var table = $('#auditoriasTable').DataTable({
                            var table = $('#auditoriasTable').DataTable({
                "language": {
                    "processing": "Procesando...", "lengthMenu": "Mostrar _MENU_ registros", "zeroRecords": "No se encontraron resultados", "emptyTable": "Ningún dato disponible en esta tabla", "infoEmpty": "Mostrando registros del 0 al 0 de un total de 0 registros", "infoFiltered": "(filtrado de un total de _MAX_ registros)", "search": "Buscar:", "infoThousands": ",", "loadingRecords": "Cargando...", "paginate": { "first": "Primero", "last": "Último", "next": "Siguiente", "previous": "Anterior" }, "aria": { "sortAscending": ": Activar para ordenar la columna de manera ascendente", "sortDescending": ": Activar para ordenar la columna de manera descendente" }, "buttons": { "copy": "Copiar", "colvis": "Visibilidad", "collection": "Colección", "colvisRestore": "Restaurar visibilidad", "copyKeys": "Presione ctrl o u2318 + C para copiar los datos de la tabla al portapapeles del sistema.\n\nPara cancelar, haga clic en este mensaje o presione escape.", "copySuccess": { "1": "Copiada 1 fila al portapapeles", "_": "Copiadas %ds fila al portapapeles" }, "copyTitle": "Copiar al portapapeles", "csv": "CSV", "excel": "Excel", "pageLength": { "-1": "Mostrar todas las filas", "_": "Mostrar %d filas" }, "pdf": "PDF", "print": "Imprimir", "renameState": "Cambiar nombre", "updateState": "Actualizar", "createState": "Crear Estado", "removeAllStates": "Remover Estados", "removeState": "Remover", "savedStates": "Estados Guardados", "stateRestore": "Estado %d" }, "autoFill": { "cancel": "Cancelar", "fill": "Rellene todas las celdas con %d", "fillHorizontal": "Rellenar celdas horizontalmente", "fillVertical": "Rellenar celdas verticalmentemente" }, "decimal": ",", "searchBuilder": { "add": "Añadir condición", "button": { "0": "Constructor de búsqueda", "_": "Constructor de búsqueda (%d)" }, "clearAll": "Borrar todo", "condition": "Condición", "conditions": { "date": { "after": "Despues", "before": "Antes", "between": "Entre", "empty": "Vacío", "equals": "Igual a", "notBetween": "No entre", "notEmpty": "No Vacio", "not": "Diferente de" }, "number": { "between": "Entre", "empty": "Vacio", "equals": "Igual a", "gt": "Mayor a", "gte": "Mayor o igual a", "lt": "Menor que", "lte": "Menor o igual que", "notBetween": "No entre", "notEmpty": "No vacío", "not": "Diferente de" }, "string": { "contains": "Contiene", "empty": "Vacío", "endsWith": "Termina en", "equals": "Igual a", "notEmpty": "No Vacio", "startsWith": "Empieza con", "not": "Diferente de", "notContains": "No Contiene", "notStarts": "No empieza con", "notEnds": "No termina con" }, "array": { "not": "Diferente de", "equals": "Igual", "empty": "Vacío", "contains": "Contiene", "notEmpty": "No Vacío", "without": "Sin" } }, "data": "Data", "deleteTitle": "Eliminar regla de filtrado", "leftTitle": "Criterios anulados", "logicAnd": "Y", "logicOr": "O", "rightTitle": "Criterios de sangría", "title": { "0": "Constructor de búsqueda", "_": "Constructor de búsqueda (%d)" }, "value": "Valor" }, "searchPanes": { "clearMessage": "Borrar todo", "collapse": { "0": "Paneles de búsqueda", "_": "Paneles de búsqueda (%d)" }, "count": "{total}", "countFiltered": "{shown} ({total})", "emptyPanes": "Sin paneles de búsqueda", "loadMessage": "Cargando paneles de búsqueda", "title": "Filtros Activos - %d", "showMessage": "Mostrar Todo", "collapseMessage": "Colapsar Todo" }, "select": { "cells": { "1": "1 celda seleccionada", "_": "%d celdas seleccionadas" }, "columns": { "1": "1 columna seleccionada", "_": "%d columnas seleccionadas" }, "rows": { "1": "1 fila seleccionada", "_": "%d filas seleccionadas" } }, "stateRestore": { "creationModal": { "button": "Crear", "name": "Nombre:", "order": "Clasificación", "paging": "Paginación", "search": "Busqueda", "select": "Seleccionar", "columns": { "search": "Búsqueda de Columna", "visible": "Visibilidad de Columna" }, "title": "Crear Nuevo Estado", "toggleLabel": "Incluir:" }, "emptyError": "El nombre no puede estar vacio", "removeConfirm": "¿Seguro que quiere eliminar este %s?", "removeError": "Error al eliminar el registro", "removeJoiner": "y", "removeSubmit": "Eliminar", "renameButton": "Cambiar Nombre", "renameLabel": "Nuevo nombre para %s", "duplicateError": "Ya existe un Estado con este nombre.", "emptyStates": "No hay Estados guardados", "removeTitle": "Remover Estado", "renameTitle": "Cambiar Nombre Estado" } } 
            });

            });
        });
    </script>
</body>
</html>