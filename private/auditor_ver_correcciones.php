<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();
require_once '../config/database.php';

// Proteger la página: verificar que el usuario ha iniciado sesión y es un auditor
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'auditor') {
    header("location: ../public/login.php");
    exit;
}

$auditoria_id = isset($_GET['auditoria_id']) ? intval($_GET['auditoria_id']) : 0;

// Fetch audit name
$audit_name = "Desconocida"; // Default value
if ($auditoria_id > 0) {
    $sql_audit_name = "SELECT nombre_proyecto FROM auditorias WHERE id = ?";
    if ($stmt_audit_name = $conn->prepare($sql_audit_name)) {
        $stmt_audit_name->bind_param("i", $auditoria_id);
        $stmt_audit_name->execute();
        $result_audit_name = $stmt_audit_name->get_result();
        if ($result_audit_name->num_rows > 0) {
            $audit_row = $result_audit_name->fetch_assoc();
            $audit_name = htmlspecialchars($audit_row['nombre_proyecto']);
        }
        $stmt_audit_name->close();
    }
}

if (!$auditoria_id) {
    // Redirect or show error if audit_id is not provided
    header("location: ver_auditorias.php");
    exit;
}

// Lógica de paginación
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Lógica de ordenación
$sort_by = $_GET['sort_by'] ?? null;
$sort_order = $_GET['sort_order'] ?? 'ASC';
$order_by_clause = "";

if ($sort_by) {
    // Validar columnas permitidas para evitar inyección SQL
    $allowed_sort_columns = ['h.severidad', 'h.estado_hallazgo', 'nombre_criterio', 'sol.fecha_propuesta'];
    if (!in_array($sort_by, $allowed_sort_columns)) {
        $sort_by = null; // Invalidate if not allowed
    }
}

if ($sort_by) {
    // Validar orden permitido
    if (!in_array(strtoupper($sort_order), ['ASC', 'DESC'])) {
        $sort_order = 'ASC';
    }
    $order_by_clause = "ORDER BY " . $sort_by . " " . $sort_order;
} else {
    // Orden por defecto personalizado
    $order_by_clause = "ORDER BY 
        CASE 
            WHEN h.estado_hallazgo IN ('Verificado', 'No Aplica') THEN 2
            WHEN sol.estado_solucion = 'Propuesta' THEN 0
            ELSE 1 
        END ASC, 
        sol.fecha_propuesta ASC";
}

// Obtener el total de hallazgos para la paginación
$total_hallazgos = 0;
$sql_count = "SELECT COUNT(h.id) FROM auditoria_hallazgos h LEFT JOIN hallazgo_soluciones sol ON h.id = sol.hallazgo_id WHERE h.auditoria_id = ?";
if ($stmt_count = $conn->prepare($sql_count)) {
    $stmt_count->bind_param("i", $auditoria_id);
    $stmt_count->execute();
    $stmt_count->bind_result($total_hallazgos);
    $stmt_count->fetch();
    $stmt_count->close();
}
$total_pages = ceil($total_hallazgos / $records_per_page);

// Obtener los hallazgos y sus soluciones
$hallazgos = [];
$sql = "SELECT h.id, h.descripcion_hallazgo, h.estado_hallazgo, h.severidad, h.fecha_creacion,
               SUBSTRING_INDEX(npc.descripcion, ':', 1) AS nombre_criterio,
               sol.id AS solucion_id, sol.propuesta, sol.estado_solucion, sol.fecha_propuesta, sol.comentarios_auditor
        FROM auditoria_hallazgos h
        JOIN normativa_puntos_control npc ON h.punto_control_id = npc.id
        LEFT JOIN hallazgo_soluciones sol ON h.id = sol.hallazgo_id
        WHERE h.auditoria_id = ?
        " . $order_by_clause . "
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
    <title>Revisar Correcciones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Revisar Correcciones de Auditoría para: <?php echo $audit_name; ?></h2>

        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>
                            <a href="?auditoria_id=<?php echo $auditoria_id; ?>&sort_by=nombre_criterio&sort_order=<?php echo ($sort_by == 'nombre_criterio' && $sort_order == 'ASC') ? 'DESC' : 'ASC'; ?>">
                                Nombre del Criterio
                                <?php if ($sort_by == 'nombre_criterio'): ?>
                                    <i class="fas fa-sort-<?php echo strtolower($sort_order); ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        
                        <th>
                            <a href="?auditoria_id=<?php echo $auditoria_id; ?>&sort_by=h.severidad&sort_order=<?php echo ($sort_by == 'h.severidad' && $sort_order == 'ASC') ? 'DESC' : 'ASC'; ?>">
                                Severidad
                                <?php if ($sort_by == 'h.severidad'): ?>
                                    <i class="fas fa-sort-<?php echo strtolower($sort_order); ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?auditoria_id=<?php echo $auditoria_id; ?>&sort_by=h.estado_hallazgo&sort_order=<?php echo ($sort_by == 'h.estado_hallazgo' && $sort_order == 'ASC') ? 'DESC' : 'ASC'; ?>">
                                Estado
                                <?php if ($sort_by == 'h.estado_hallazgo'): ?>
                                    <i class="fas fa-sort-<?php echo strtolower($sort_order); ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        
                        
                        <th>
                            <a href="?auditoria_id=<?php echo $auditoria_id; ?>&sort_by=sol.fecha_propuesta&sort_order=<?php echo ($sort_by == 'sol.fecha_propuesta' && $sort_order == 'ASC') ? 'DESC' : 'ASC'; ?>">
                                Fecha de Propuesta
                                <?php if ($sort_by == 'sol.fecha_propuesta'): ?>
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
                            <td colspan="5" class="text-center">No se han encontrado hallazgos o propuestas de corrección para esta auditoría.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($hallazgos as $hallazgo): ?>
                            <tr>
                                <td><a href="auditor_ver_detalle_error.php?id=<?php echo $hallazgo['id']; ?>" title="Ver Detalles y Revisar Solución"><?php echo htmlspecialchars($hallazgo['nombre_criterio']); ?></a></td>
                                
                                <td><?php echo htmlspecialchars($hallazgo['severidad']); ?></td>
                                <td>
                                    <?php 
                                    if (isset($hallazgo['estado_solucion']) && $hallazgo['estado_solucion'] == 'Propuesta') {
                                        echo '<span class="badge bg-info text-dark">En Revisión</span>';
                                    } else {
                                        echo htmlspecialchars($hallazgo['estado_hallazgo']); 
                                    }
                                    ?>
                                </td>
                                
                                
                                <td><?php echo $hallazgo['fecha_propuesta'] ? htmlspecialchars(date('d/m/Y H:i', strtotime($hallazgo['fecha_propuesta']))) : 'N/A'; ?></td>
                                <td>
                                    <?php if ($hallazgo['estado_solucion'] == 'Propuesta'): ?>
                                        <button class="btn btn-success btn-sm btn-aceptar-solucion" data-solucion-id="<?php echo $hallazgo['solucion_id']; ?>" data-hallazgo-id="<?php echo $hallazgo['id']; ?>" title="Aceptar Solución">
                                            <i class="fas fa-check"></i> Aceptar
                                        </button>
                                        <button class="btn btn-danger btn-sm btn-rechazar-solucion" data-solucion-id="<?php echo $hallazgo['solucion_id']; ?>" title="Rechazar Solución">
                                            <i class="fas fa-times"></i> Rechazar
                                        </button>
                                    <?php elseif ($hallazgo['estado_solucion'] == 'Aceptada'): ?>
                                        <span class="badge bg-success">Aceptada</span>
                                    <?php elseif ($hallazgo['estado_solucion'] == 'Rechazada'): ?>
                                        <span class="badge bg-danger">Rechazada</span>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <nav aria-label="Paginación de hallazgos">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?auditoria_id=<?php echo $auditoria_id; ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>&page=<?php echo $page - 1; ?>">Anterior</a>
                    </li>
                <?php endif; ?>
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                        <a class="page-link" href="?auditoria_id=<?php echo $auditoria_id; ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    </li>
                <?php endfor; // End of pagination loop ?>
                <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?auditoria_id=<?php echo $auditoria_id; ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>&page=<?php echo $page + 1; ?>">Siguiente</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>

        <div class="mt-4">
            <a href="ver_auditorias.php" class="btn btn-secondary">Volver a Mis Auditorías</a>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tableBody = document.querySelector('.table tbody');

            tableBody.addEventListener('click', async function(e) {
                const target = e.target.closest('.btn-aceptar-solucion, .btn-rechazar-solucion');
                if (!target) return;

                const solucionId = target.dataset.solucionId;
                const hallazgoId = target.dataset.hallazgoId;
                let action = '';
                let confirmMessage = '';

                if (target.classList.contains('btn-aceptar-solucion')) {
                    action = 'accept_solution';
                    confirmMessage = '¿Estás seguro de que quieres ACEPTAR esta solución? Esto marcará el hallazgo como Verificado.';
                } else if (target.classList.contains('btn-rechazar-solucion')) {
                    action = 'reject_solution';
                    confirmMessage = '¿Estás seguro de que quieres RECHAZAR esta solución?';
                }

                if (!confirm(confirmMessage)) {
                    return;
                }

                try {
                    const formData = new FormData();
                    formData.append('action', action);
                    formData.append('solucion_id', solucionId);
                    if (hallazgoId) { // Only needed for accept action to update hallazgo status
                        formData.append('hallazgo_id', hallazgoId);
                    }

                    const response = await fetch('ajax_hallazgos.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.success) {
                        alert(result.message);
                        location.reload(); // Reload the page to reflect changes
                    } else {
                        alert('Error: ' + result.message);
                    }
                } catch (error) {
                    console.error('Error:', error);
                    alert('Ocurrió un error de red.');
                }
            });
        });
    </script>
</html>