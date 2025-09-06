<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: ../public/login.php");
    exit;
}

require_once '../config/database.php';

$auditoria_id = $_GET['auditoria_id'] ?? null;

// Lógica de paginación
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Lógica de ordenación
$sort_by = $_GET['sort_by'] ?? 'fecha_creacion'; // Columna por defecto
$sort_order = $_GET['sort_order'] ?? 'DESC'; // Orden por defecto

// Validar columnas permitidas para evitar inyección SQL
$allowed_sort_columns = ['severidad', 'estado_hallazgo', 'fecha_creacion'];
if (!in_array($sort_by, $allowed_sort_columns)) {
    $sort_by = 'fecha_creacion';
}

// Validar orden permitido
if (!in_array(strtoupper($sort_order), ['ASC', 'DESC'])) {
    $sort_order = 'DESC';
}

if (!$auditoria_id) {
    header("location: programador_auditorias.php");
    exit;
}

// Obtener el total de hallazgos para la paginación
$total_hallazgos = 0;
$sql_count = "SELECT COUNT(*) FROM auditoria_hallazgos WHERE auditoria_id = ?";
if ($stmt_count = $conn->prepare($sql_count)) {
    $stmt_count->bind_param("i", $auditoria_id);
    $stmt_count->execute();
    $stmt_count->bind_result($total_hallazgos);
    $stmt_count->fetch();
    $stmt_count->close();
}
$total_pages = ceil($total_hallazgos / $records_per_page);

// Obtener el nombre de la auditoría para el título
$auditoria_nombre = '';
if ($stmt_audit = $conn->prepare("SELECT nombre_proyecto FROM auditorias WHERE id = ?")) {
    $stmt_audit->bind_param("i", $auditoria_id);
    $stmt_audit->execute();
    $stmt_audit->bind_result($auditoria_nombre);
    $stmt_audit->fetch();
    $stmt_audit->close();
}

// Obtener los hallazgos (errores) de la auditoría
$hallazgos = [];
$sql = "SELECT h.id, h.descripcion_hallazgo, h.estado_hallazgo, h.severidad, h.fecha_creacion, npc.punto_control_ref AS criterio, SUBSTRING_INDEX(npc.descripcion, ':', 1) AS nombre_criterio, sol.estado_solucion
        FROM auditoria_hallazgos h
        JOIN normativa_puntos_control npc ON h.punto_control_id = npc.id
        LEFT JOIN (SELECT hallazgo_id, estado_solucion FROM hallazgo_soluciones WHERE id IN (SELECT MAX(id) FROM hallazgo_soluciones GROUP BY hallazgo_id)) sol ON h.id = sol.hallazgo_id
        WHERE h.auditoria_id = ?
        ORDER BY " . $sort_by . " " . $sort_order . "
        LIMIT " . $records_per_page . " OFFSET " . $offset;

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $auditoria_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $hallazgos = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
$conn->close();

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Errores de la Auditoría</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Errores de: <?php echo htmlspecialchars($auditoria_nombre); ?></h2>

        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Nombre del Criterio</th>
                        <th>
                            <a href="?auditoria_id=<?php echo $auditoria_id; ?>&sort_by=severidad&sort_order=<?php echo ($sort_by == 'severidad' && $sort_order == 'ASC') ? 'DESC' : 'ASC'; ?>">
                                Severidad
                                <?php if ($sort_by == 'severidad'): ?>
                                    <i class="fas fa-sort-<?php echo strtolower($sort_order); ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?auditoria_id=<?php echo $auditoria_id; ?>&sort_by=estado_hallazgo&sort_order=<?php echo ($sort_by == 'estado_hallazgo' && $sort_order == 'ASC') ? 'DESC' : 'ASC'; ?>">
                                Estado
                                <?php if ($sort_by == 'estado_hallazgo'): ?>
                                    <i class="fas fa-sort-<?php echo strtolower($sort_order); ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?auditoria_id=<?php echo $auditoria_id; ?>&sort_by=fecha_creacion&sort_order=<?php echo ($sort_by == 'fecha_creacion' && $sort_order == 'ASC') ? 'DESC' : 'ASC'; ?>">
                                Fecha de Detección
                                <?php if ($sort_by == 'fecha_creacion'): ?>
                                    <i class="fas fa-sort-<?php echo strtolower($sort_order); ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($hallazgos)): ?>
                        <tr>
                            <td colspan="5" class="text-center">No se han encontrado errores para esta auditoría.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($hallazgos as $hallazgo): ?>
                            <tr>
                                <td><a href="programador_ver_detalle_error.php?id=<?php echo $hallazgo['id']; ?>" title="Ver Detalles del Error"><?php echo htmlspecialchars($hallazgo['nombre_criterio']); ?></a></td>
                                <td><?php echo htmlspecialchars($hallazgo['severidad']); ?></td>
                                <td class="estado-hallazgo-cell">
                                    <?php 
                                    if (isset($hallazgo['estado_solucion']) && $hallazgo['estado_solucion'] == 'Propuesta') {
                                        echo '<span class="badge bg-info text-dark">En Revisión</span>';
                                    } else {
                                        echo htmlspecialchars($hallazgo['estado_hallazgo']); 
                                    }
                                    ?>
                                </td>
                                <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($hallazgo['fecha_creacion']))); ?></td>
                                <td class="text-nowrap actions-cell">
                                    <a href="programador_ver_detalle_error.php?id=<?php echo $hallazgo['id']; ?>" class="btn btn-primary btn-sm" title="Descripción Completa" data-bs-toggle="popover" data-bs-trigger="hover focus" data-bs-placement="top" data-bs-content="<?php echo htmlspecialchars($hallazgo['descripcion_hallazgo']); ?>">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php
                                    $es_accionable = in_array($hallazgo['estado_hallazgo'], ['En Corrección', 'Pendiente']);
                                    $tiene_propuesta_pendiente = isset($hallazgo['estado_solucion']) && $hallazgo['estado_solucion'] == 'Propuesta';

                                    if ($es_accionable && !$tiene_propuesta_pendiente):
                                    ?>
                                        <a href="programador_ver_detalle_error.php?id=<?php echo $hallazgo['id']; ?>#form-propuesta" class="btn btn-success btn-sm" title="Proponer Solución">
                                            <i class="fas fa-lightbulb"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!in_array($hallazgo['estado_hallazgo'], ['Verificado', 'No Aplica'])) : ?>
                                        <button class="btn btn-secondary btn-sm btn-no-aplica" data-hallazgo-id="<?php echo $hallazgo['id']; ?>" title="Marcar como No Aplica">
                                            <i class="fas fa-ban"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <nav aria-label="Paginación de errores">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?auditoria_id=<?php echo $auditoria_id; ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>&page=<?php echo $page - 1; ?>">Anterior</a>
                    </li>
                <?php endif; ?>
                <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?auditoria_id=<?php echo $auditoria_id; ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>&page=<?php echo $page + 1; ?>">Siguiente</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>

        <div class="mt-4">
            <a href="programador_auditorias.php" class="btn btn-secondary">Volver al listado de auditorías</a>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'))
            var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
                return new bootstrap.Popover(popoverTriggerEl)
            });

            const tableBody = document.querySelector('.table tbody');
            tableBody.addEventListener('click', async function(e) {
                if (e.target.closest('.btn-no-aplica')) {
                    const button = e.target.closest('.btn-no-aplica');
                    const hallazgoId = button.dataset.hallazgoId;
                    
                    if (!confirm('¿Estás seguro de que quieres marcar este error como No Aplica?')) {
                        return;
                    }

                    const formData = new FormData();
                    formData.append('action', 'update_status_simple');
                    formData.append('hallazgo_id', hallazgoId);
                    formData.append('status', 'No Aplica');

                    try {
                        const response = await fetch('ajax_hallazgos.php', {
                            method: 'POST',
                            body: formData
                        });
                        const result = await response.json();

                        if (result.success) {
                            const row = button.closest('tr');
                            row.querySelector('.estado-hallazgo-cell').innerHTML = '<span class="badge bg-secondary">No Aplica</span>';
                            row.querySelector('.actions-cell').innerHTML = ''; // Limpiar botones de acción
                        } else {
                            alert('Error al actualizar el estado: ' + result.message);
                        }
                    } catch (error) {
                        alert('Ocurrió un error de red.');
                    }
                }
            });
        })
    </script>
</body>
</html>