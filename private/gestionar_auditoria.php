<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();
require_once '../config/database.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || ($_SESSION["rol"] !== 'auditor' && $_SESSION["rol"] !== 'cliente')) {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol']; // Definir $user_rol para header_private.php

$auditor_id = $_SESSION['user_id'];
$auditoria = null;
$error_message = '';
$success_message = '';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("location: ver_auditorias.php");
    exit;
}

$auditoria_id = (int)$_GET['id'];

$has_hallazgos = false; // Variable para controlar si hay hallazgos
$sql_check_hallazgos = "SELECT id FROM auditoria_hallazgos WHERE auditoria_id = ? LIMIT 1";
if ($stmt_check = $conn->prepare($sql_check_hallazgos)) {
    $stmt_check->bind_param("i", $auditoria_id);
    $stmt_check->execute();
    $stmt_check->store_result();
    if ($stmt_check->num_rows > 0) {
        $has_hallazgos = true;
    }
    $stmt_check->close();
}

$sql_load = "SELECT a.*, u.nombre as nombre_cliente FROM auditorias a JOIN usuarios u ON a.cliente_id = u.id WHERE a.id = ? AND a.creador_id = ?";
if ($stmt_load = $conn->prepare($sql_load)) {
    $stmt_load->bind_param("ii", $auditoria_id, $auditor_id);
    $stmt_load->execute();
    $result = $stmt_load->get_result();
    if ($result->num_rows == 1) {
        $auditoria = $result->fetch_assoc();
    } else {
        $error_message = "Auditoría no encontrada o no tiene permiso para gestionarla.";
    }
    $stmt_load->close();
} else {
    $error_message = "Error al preparar la consulta para cargar la auditoría.";
}

// Cargar el último comentario si el acuerdo fue rechazado
$comentario_cliente = null;
if ($auditoria && $auditoria['acuerdo_estado'] === 'rechazado') {
    $sql_historial = "SELECT comentarios FROM auditoria_acuerdo_historial WHERE auditoria_id = ? AND decision = 'rechazado' ORDER BY fecha_decision DESC LIMIT 1";
    if ($stmt_historial = $conn->prepare($sql_historial)) {
        $stmt_historial->bind_param("i", $auditoria_id);
        $stmt_historial->execute();
        $result_historial = $stmt_historial->get_result();
        if ($row = $result_historial->fetch_assoc()) {
            $comentario_cliente = $row['comentarios'];
        }
        $stmt_historial->close();
    }
}

if (isset($_GET['status'])) {
    if ($_GET['status'] == 'configured') {
        $success_message = "¡Plan de pruebas configurado!";
    } elseif ($_GET['status'] == 'agreement_accepted') {
        $success_message = "¡Acuerdo de Auditoría aceptado y validado! Ya puedes empezar a auditar.";
    }
}

$fecha_inicio_formateada = '';
if ($auditoria && !empty($auditoria['cronologia_inicio'])) {
    try {
        $fecha_inicio = new DateTime($auditoria['cronologia_inicio']);
        $fecha_inicio_formateada = $fecha_inicio->format('d/m/Y');
    } catch (Exception $e) {
        // Manejar error de fecha inválida si es necesario
    }
}

if (isset($_GET['notif_id']) && is_numeric($_GET['notif_id'])) {
    $notif_id = (int)$_GET['notif_id'];
    $sql_mark_read = "UPDATE notificaciones SET leida = 1 WHERE id = ? AND usuario_id = ?";
    if ($stmt_mark_read = $conn->prepare($sql_mark_read)) {
        $stmt_mark_read->bind_param("ii", $notif_id, $auditor_id);
        $stmt_mark_read->execute();
        $stmt_mark_read->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Auditoría</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/custom.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <div aria-live="polite" aria-atomic="true" class="position-relative">
        <div id="toast-container" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1100">
            <!-- Las notificaciones (toasts) se insertarán aquí -->
        </div>
    </div>

    <main id="main-content" class="my-5">
        <?php if ($error_message): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
            <a href="ver_auditorias.php" class="btn btn-secondary">Volver</a>
        <?php elseif ($auditoria): ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">Gestionar: <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></h2>
                <div>
                    <?php if ($auditoria['acuerdo_estado'] === 'aceptado'): ?>
                        <a href="iniciar_auditoria.php?id=<?php echo $auditoria_id; ?>&action=modify_agreement" class="btn btn-info me-2"><i class="fas fa-edit"></i> Solicitar Modificación de Acuerdo</a>
                    <?php else: ?>
                        <a href="iniciar_auditoria.php?id=<?php echo $auditoria_id; ?>" class="btn btn-primary me-2"><i class="fas fa-file-contract"></i> Acuerdo Auditoría</a>
                    <?php endif; ?>
                    <?php if ($auditoria['acuerdo_estado'] === 'aceptado'): ?>
                        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalIniciarAuditoria"><i class="fas fa-play"></i> Método para Auditar</button>
                    <?php endif; ?>
                    
                    <?php 
                    if ($has_hallazgos && !empty($auditoria['active_audit_tab'])) {
                        $continue_url = $auditoria['active_audit_tab'] . '.php?id=' . $auditoria_id;
                        echo '<a href="' . htmlspecialchars($continue_url) . '" class="btn btn-primary ms-2"><i class="fas fa-forward"></i> Continuar auditoría</a>';
                    }
                    ?>
                </div>
            </div>

            <span id="tab-status" class="visually-hidden" aria-live="polite"></span>

            <?php if ($success_message): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>

            <?php if ($has_hallazgos && !empty($fecha_inicio_formateada)): ?>
                <div class="alert alert-info"><i class="fas fa-info-circle"></i> Auditoría iniciada el <?php echo $fecha_inicio_formateada; ?></div>
            <?php endif; ?>

            <!-- Bloque de Estado del Acuerdo -->
            <div class="card bg-light mb-4">
                <div class="card-body">
                    <h5 class="card-title">Estado del Acuerdo de Auditoría</h5>
                    <?php 
                        $acuerdo_estado = $auditoria['acuerdo_estado'];
                        if ($acuerdo_estado === 'no_enviado'):
                    ?>
                        <p class="card-text">Aún no se ha enviado el acuerdo de auditoría al cliente. Por favor, configure y envíe el acuerdo para continuar.</p>
                        <p>Puede hacerlo desde el botón "Acuerdo Auditoría" en la parte superior.</p>
                    <?php elseif ($acuerdo_estado === 'pendiente' || $acuerdo_estado === 'modificado'): 
                    ?>
                        <p class="card-text">El acuerdo ha sido enviado al cliente y está <span class="badge bg-warning text-dark">Pendiente de Revisión</span>.</p>
                        <p class="text-muted">Las funciones de auditoría se activarán cuando el cliente acepte el acuerdo.</p>
                    <?php elseif ($acuerdo_estado === 'aceptado'): ?>
                        <p class="card-text">El cliente ha <span class="badge bg-success">Aceptado</span> el acuerdo de auditoría.</p>
                        <p>Ya puede proceder con la auditoría utilizando las pestañas de abajo.</p>
                    <?php elseif ($acuerdo_estado === 'rechazado'): ?>
                        <p class="card-text">El cliente ha <span class="badge bg-danger">Rechazado</span> el acuerdo con los siguientes comentarios:</p>
                        <blockquote class="blockquote">
                            <p class="mb-0 fst-italic">"<?php echo nl2br(htmlspecialchars($comentario_cliente ?? 'Sin comentarios.')); ?>"</p>
                        </blockquote>
                        <p>Por favor, modifique el acuerdo según las indicaciones del cliente y vuelva a enviarlo para su revisión.</p>
                        <a href="iniciar_auditoria.php?id=<?php echo $auditoria_id; ?>&action=modify_agreement" class="btn btn-warning"><i class="fas fa-edit"></i> Modificar Acuerdo y Reenviar</a>
                    <?php endif; ?>
                </div>
            </div>

            <?php $is_agreement_accepted = $auditoria['acuerdo_estado'] === 'aceptado'; ?>

            <ul class="nav nav-tabs mb-4" id="gestionTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="resumen-tab" data-bs-toggle="tab" data-bs-target="#resumen" type="button" role="tab" aria-controls="resumen" aria-selected="true"><i class="fas fa-tachometer-alt"></i> Resumen</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="auditoria-por-hallazgos-tab" data-bs-toggle="tab" data-bs-target="#auditoria-por-hallazgos" type="button" role="tab" aria-controls="auditoria-por-hallazgos" aria-selected="false"><i class="fas fa-search-plus"></i> Auditoría por Hallazgos</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="documentos-tab" data-bs-toggle="tab" data-bs-target="#documentos" type="button" role="tab" aria-controls="documentos" aria-selected="false"><i class="fas fa-file-alt"></i> Documentos</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="comunicacion-tab" data-bs-toggle="tab" data-bs-target="#comunicacion" type="button" role="tab" aria-controls="comunicacion" aria-selected="false"><i class="fas fa-comments"></i> Comunicación</button>
                </li>
            </ul>

            <div class="tab-content" id="gestionTabContent">
                <div class="tab-pane fade show active" id="resumen" role="tabpanel" aria-labelledby="resumen-tab">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-info-circle"></i> Detalles de la Auditoría</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Cliente:</strong> <?php echo htmlspecialchars($auditoria['nombre_cliente']); ?></p>
                                    <p><strong>Normativa:</strong> <?php echo htmlspecialchars($auditoria['normativa']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Nivel de Conformidad:</strong> <?php echo htmlspecialchars($auditoria['nivel_conformidad']); ?></p>
                                    <p><strong>Estado:</strong> <span class="badge bg-info"><?php echo htmlspecialchars(ucfirst($auditoria['estado_auditoria'])); ?></span></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h5 class="card-title"><i class="fas fa-tasks"></i> Progreso de Evaluación</h5>
                                            <canvas id="chartResultados"></canvas>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h5 class="card-title"><i class="fas fa-exclamation-triangle"></i> Hallazgos por Prioridad</h5>
                                            <canvas id="chartHallazgos"></canvas>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h5 class="card-title"><i class="fas fa-search-plus"></i> Hallazgos por Principio</h5>
                                            <canvas id="chartHallazgosPrincipio"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="card mb-4">
                                <div class="card-body">
                                    <h5 class="card-title"><i class="fas fa-chart-pie"></i> Estadísticas Clave</h5>
                                    <p class="card-text"><strong>Progreso Total:</strong> <span id="stat-progreso">-</span></p>
                                    <p class="card-text"><strong>Nivel de Conformidad:</strong> <span id="stat-conformidad">-</span></p>
                                    <p class="card-text"><strong>Total Hallazgos:</strong> <span id="stat-total-hallazgos">-</span></p>
                                </div>
                            </div>
                            <div class="card mb-4">
                                <div class="card-body">
                                    <h5 class="card-title"><i class="fas fa-history"></i> Historial de Evolución</h5>
                                    <div id="historial-container" style="max-height: 300px; overflow-y: auto;">
                                        <p>Cargando historial...</p>
                                    </div>
                                </div>
                            </div>
                             <div class="d-grid gap-2">
                                <button id="btn-generar-informe" class="btn btn-info mb-2"><i class="fas fa-file-pdf"></i> Generar Informe PDF</button>
                                <a href="../public/informe_interactivo.php?id=<?php echo $auditoria_id; ?>" target="_blank" class="btn btn-secondary"><i class="fas fa-chart-line"></i> Ver Informe Interactivo</a>
                            </div>
                        </div>
                    </div>
                    <form id="form-informe" action="generar_informe.php?id=<?php echo $auditoria_id; ?>" method="POST" target="_blank" style="display: none;">
                        <input type="hidden" name="chartResultadosData" id="chartResultadosData">
                        <input type="hidden" name="chartHallazgosData" id="chartHallazgosData">
                    </form>
                </div>
                
                <div class="tab-pane fade" id="auditoria-por-hallazgos" role="tabpanel" aria-labelledby="auditoria-por-hallazgos-tab">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Gestión de Hallazgos</h5>
                        </div>
                        <div class="card-body">
                            <button type="button" class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modal-crear-hallazgo-directo">
                                <i class="fas fa-plus"></i> Registrar Nuevo Hallazgo
                            </button>
                            <div id="hallazgos-container">
                                <p>Cargando hallazgos...</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="documentos" role="tabpanel" aria-labelledby="documentos-tab">
                    <h5>Generar Documentos</h5>
                    <div class="mb-4">
                        <a href="generar_acuerdo_pdf.php?id=<?php echo $auditoria_id; ?>" target="_blank" class="btn btn-info me-2"><i class="fas fa-file-contract"></i> Generar Acuerdo de Auditoría</a>
                    </div>
                    <hr>
                    <h5>Subir Nuevo Documento</h5>
                    <form id="form-subir-documento" enctype="multipart/form-data" class="mb-4">
                        <div class="input-group">
                            <input type="file" class="form-control" id="fichero-documento" name="fichero_documento" required>
                            <button class="btn btn-primary" type="submit" id="btn-subir-documento">
                                <i class="fas fa-upload"></i> Subir
                            </button>
                        </div>
                        <div class="form-text">Tamaño máximo: 2MB. Tipos permitidos: PDF, DOC, DOCX, XLS, XLSX, JPG, PNG.</div>
                    </form>
                    <hr>
                    <h5>Documentos Adjuntos</h5>
                    <div id="lista-documentos-container">
                        <p>Cargando documentos...</p>
                    </div>
                </div>

                <div class="tab-pane fade" id="comunicacion" role="tabpanel" aria-labelledby="comunicacion-tab">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Canal de Comunicación</h5>
                        </div>
                        <div class="card-body" id="mensajes-container" style="height: 400px; overflow-y: auto;">
                            <p>Cargando mensajes...</p>
                        </div>
                        <div class="card-footer">
                            <form id="form-enviar-mensaje">
                                <div class="input-group">
                                    <input type="hidden" id="parent-message-id" name="parent_message_id">
                                    <textarea class="form-control" id="mensaje-texto" rows="2" placeholder="Escribe tu mensaje..." required></textarea>
                                    <button class="btn btn-primary" type="submit" id="btn-enviar-mensaje">
                                        <i class="fas fa-paper-plane"></i> Enviar
                                    </button>
                                </div>
                                <div id="replying-to" class="mt-2" style="display:none;">
                                    Respondiendo a: <span class="fw-bold" id="reply-to-text"></span>
                                    <button type="button" class="btn btn-sm btn-outline-secondary ms-2" id="cancel-reply"><i class="fas fa-times"></i> Cancelar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <!-- Modal para Generales y de Comprensión -->
    <div class="modal fade" id="modal-generales-comprension" tabindex="-1" aria-labelledby="modal-generales-comprension-label" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-generales-comprension-label">Generales y de Comprensión</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="modal-body-generales-comprension"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Temporización y Límites de Tiempo -->
    <div class="modal fade" id="modal-temporizacion-limites" tabindex="-1" aria-labelledby="modal-temporizacion-limites-label" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-temporizacion-limites-label">Temporización y Límites de Tiempo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="modal-body-temporizacion-limites"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Contenido Dinámico y ARIA -->
    <div class="modal fade" id="modal-contenido-dinamico-aria" tabindex="-1" aria-labelledby="modal-contenido-dinamico-aria-label" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-contenido-dinamico-aria-label">Contenido Dinámico y ARIA</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="modal-body-contenido-dinamico-aria"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Diseño Visual y Contraste -->
    <div class="modal fade" id="modal-diseno-visual-contraste" tabindex="-1" aria-labelledby="modal-diseno-visual-contraste-label" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-diseno-visual-contraste-label">Diseño Visual y Contraste</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="modal-body-diseno-visual-contraste"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Multimedia y Alternativas -->
    <div class="modal fade" id="modal-multimedia-alternativas" tabindex="-1" aria-labelledby="modal-multimedia-alternativas-label" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-multimedia-alternativas-label">Multimedia y Alternativas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="modal-body-multimedia-alternativas"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Formularios y Componentes Interactivos -->
    <div class="modal fade" id="modal-formularios-interactivos" tabindex="-1" aria-labelledby="modal-formularios-interactivos-label" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-formularios-interactivos-label">Formularios y Componentes Interactivos</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="modal-body-formularios-interactivos"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Contenido y Estructura -->
    <div class="modal fade" id="modal-contenido-estructura" tabindex="-1" aria-labelledby="modal-contenido-estructura-label" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-contenido-estructura-label">Contenido y Estructura</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="modal-body-contenido-estructura"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Navegación y Teclado -->
    <div class="modal fade" id="modal-navegacion-teclado" tabindex="-1" aria-labelledby="modal-navegacion-teclado-label" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-navegacion-teclado-label">Navegación y Teclado</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="modal-body-navegacion-teclado"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para crear hallazgo -->
    <div class="modal fade" id="modal-crear-hallazgo" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Crear Nueva No Conformidad</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="form-crear-hallazgo">
                        <input type="hidden" id="hallazgo-muestra-id">
                        <input type="hidden" id="hallazgo-punto-control-id">
                        <div class="mb-3">
                            <label class="form-label">Punto de Control:</label>
                            <p id="hallazgo-punto-control-desc" class="fw-bold"></p>
                        </div>
                        <div class="mb-3">
                            <label for="hallazgo-descripcion" class="form-label">Descripción Detallada</label>
                            <textarea class="form-control" id="hallazgo-descripcion" rows="4" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Guardar Hallazgo</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para crear hallazgo directo -->
    <div class="modal fade" id="modal-crear-hallazgo-directo" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Registrar Nuevo Hallazgo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="form-crear-hallazgo-directo">
                        <div class="mb-3">
                            <label for="hallazgo-muestra-select" class="form-label">Elemento de la Muestra Afectado</label>
                            <select id="hallazgo-muestra-select" class="form-select" required></select>
                        </div>
                        <div class="mb-3">
                            <label for="hallazgo-punto-control-select" class="form-label">Punto de Control Incumplido</label>
                            <select id="hallazgo-punto-control-select" class="form-select" required></select>
                        </div>
                        <div class="mb-3">
                            <label for="hallazgo-descripcion-directo" class="form-label">Descripción Detallada</label>
                            <textarea id="hallazgo-descripcion-directo" class="form-control" rows="4" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="hallazgo-recomendacion-directo" class="form-label">Recomendación</label>
                            <textarea id="hallazgo-recomendacion-directo" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="hallazgo-prioridad-select" class="form-label">Prioridad</label>
                            <select id="hallazgo-prioridad-select" class="form-select">
                                <option value="Baja">Baja</option>
                                <option value="Media" selected>Media</option>
                                <option value="Alta">Alta</option>
                                <option value="Crítica">Crítica</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar Hallazgo</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para editar hallazgo -->
    <div class="modal fade" id="modal-editar-hallazgo" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar No Conformidad</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="form-editar-hallazgo">
                        <input type="hidden" id="edit-hallazgo-id">
                        <div class="mb-3">
                            <label for="edit-hallazgo-muestra-select" class="form-label">Elemento de la Muestra Afectado</label>
                            <select id="edit-hallazgo-muestra-select" class="form-select" required></select>
                        </div>
                        <div class="mb-3">
                            <label for="edit-hallazgo-punto-control-select" class="form-label">Punto de Control Incumplido</label>
                            <select id="edit-hallazgo-punto-control-select" class="form-select" required></select>
                        </div>
                        <div class="mb-3">
                            <label for="edit-hallazgo-descripcion" class="form-label">Descripción Detallada</label>
                            <textarea id="edit-hallazgo-descripcion" class="form-control" rows="4" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="edit-hallazgo-recomendacion" class="form-label">Recomendación</label>
                            <textarea id="edit-hallazgo-recomendacion" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="edit-hallazgo-prioridad-select" class="form-label">Prioridad</label>
                            <select id="edit-hallazgo-prioridad-select" class="form-select">
                                <option value="Baja">Baja</option>
                                <option value="Media">Media</option>
                                <option value="Alta">Alta</option>
                                <option value="Crítica">Crítica</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar Cambios</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    

    <!-- Modal para Iniciar Auditoría -->
    <div class="modal fade" id="modalIniciarAuditoria" tabindex="-1" aria-labelledby="modalIniciarAuditoriaLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalIniciarAuditoriaLabel">Seleccionar Tipo de Auditoría</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>¿Qué tipo de auditoría desea iniciar?</p>
                    <div class="list-group">
                        <div class="list-group-item list-group-item-action select-audit-method" data-method="auditoria_puntos_control" data-page="auditoria_puntos_control.php">Auditoría por Puntos de Control</div>
                        <div class="list-group-item list-group-item-action select-audit-method" data-method="auditoria_hallazgos" data-page="auditoria_hallazgos.php">Auditoría por Hallazgos</div>
                        <div class="list-group-item list-group-item-action select-audit-method" data-method="evaluacion_directa" data-page="evaluacion_directa.php">Evaluación Directa</div>
                        <div class="list-group-item list-group-item-action select-audit-method" data-method="auditoria_bloques" data-page="auditoria_bloques.php">Auditar por Bloques</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function showToast(message, type = 'success') {
        const toastContainer = document.getElementById('toast-container');
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-white bg-${type} border-0`
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'assertive');
        toast.setAttribute('aria-atomic', 'true');
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        `;
        toastContainer.appendChild(toast);
        const bsToast = new bootstrap.Toast(toast);
        bsToast.show();
    }
    </script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const auditoriaId = <?php echo $auditoria_id; ?>;

        document.querySelectorAll('.select-audit-method').forEach(item => {
            item.addEventListener('click', async function() {
                const method = this.dataset.method;
                const page = this.dataset.page;

                console.log('Enviando solicitud AJAX...', { auditoriaId, method });
                try {
                    const response = await fetch('ajax_update_audit_method.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `auditoria_id=${auditoriaId}&method=${method}`
                    });
                    console.log('Respuesta recibida del servidor:', response);
                    const result = await response.json();
                    console.log('Resultado parseado:', result);

                    if (result.success) {
                        console.log('Redirigiendo a:', `${page}?id=${auditoriaId}`);
                        window.location.href = `${page}?id=${auditoriaId}`;
                    } else {
                        console.error('La operación no tuvo éxito:', result.message);
                        showToast('Error al guardar el método de auditoría: ' + result.message, 'danger');
                    }
                } catch (error) {
                    console.error('Error en la solicitud AJAX:', error);
                    showToast('Error de red al guardar el método de auditoría.', 'danger');
                }
            });
        });
        let generalMuestraId = null;
        const userRole = '<?php echo $_SESSION['rol']; ?>';
        const currentUserId = <?php echo $_SESSION['user_id']; ?>;
        const auditoriaNormativa = "<?php echo htmlspecialchars($auditoria['normativa'] ?? ''); ?>";
        const auditoriaNivelConformidad = "<?php echo htmlspecialchars($auditoria['nivel_conformidad'] ?? ''); ?>";
        const initialActiveTab = "<?php echo htmlspecialchars($auditoria['active_audit_tab'] ?? ''); ?>";

        const documentosTab = document.getElementById('documentos-tab');
        const comunicacionTab = document.getElementById('comunicacion-tab');
        const selectMuestra = document.getElementById('select-muestra-elemento');
        const puntosContainer = document.getElementById('puntos-control-container');
        const hallazgosContainer = document.getElementById('hallazgos-container');
        const documentosContainer = document.getElementById('lista-documentos-container');
        const mensajesContainer = document.getElementById('mensajes-container');
        
        const modalCrearEl = document.getElementById('modal-crear-hallazgo');
        const modalCrear = new bootstrap.Modal(modalCrearEl);
        const modalEditarEl = document.getElementById('modal-editar-hallazgo');
        const modalEditar = new bootstrap.Modal(modalEditarEl);

        const formCrearHallazgo = document.getElementById('form-crear-hallazgo');
        const formEditarHallazgo = document.getElementById('form-editar-hallazgo');
        const formSubirDocumento = document.getElementById('form-subir-documento');
        const formEnviarMensaje = document.getElementById('form-enviar-mensaje');
        const tabStatus = document.getElementById('tab-status');
        let muestraLoaded = false;
        let documentosLoaded = false;
        let mensajesLoaded = false;
        let hallazgosLoaded = false;
        let mensajePollingInterval;

        const tabButtons = document.querySelectorAll('[role="tab"]');
        tabButtons.forEach(button => {
            button.addEventListener('shown.bs.tab', event => {
                const tabName = event.target.textContent.trim();
                tabStatus.textContent = `Pestaña ${tabName} seleccionada.`;
            });
        });

        const filtroBloque = document.getElementById('filtro-bloque-puntos-control');

        async function loadFiltroBloques() {
            try {
                const response = await fetch(`ajax_puntos_control.php?action=get_bloques`);
                const result = await response.json();
                if (result.success) {
                    const bloques = result.data;
                    filtroBloque.innerHTML = '<option value="all">Todos los Bloques</option>';
                    bloques.forEach(bloque => {
                        filtroBloque.innerHTML += `<option value="${bloque}">${bloque}</option>`;
                    });
                } else {
                    console.error('Error al cargar los bloques de WCAG.');
                }
            } catch (error) {
                console.error('Error de red al cargar los bloques de WCAG:', error);
            }
        }

        if (filtroBloque) {
            filtroBloque.addEventListener('change', () => {
                const selectedMuestra = document.querySelector('#muestra-container-puntos-control .list-group-item.active');
                if (selectedMuestra) {
                    loadPuntosDeControl(selectedMuestra.dataset.id);
                }
            });
        }

        async function loadMuestraParaPuntosControl() {
            muestraLoaded = true;
            const container = document.getElementById('muestra-container-puntos-control');
            container.innerHTML = '<p>Cargando muestra...</p>';
            try {
                const response = await fetch(`ajax_configuracion_auditoria.php?action=get_muestra&auditoria_id=${auditoriaId}`);
                const muestra = await response.json();
                if (muestra.success) {
                    let html = '<div class="list-group">';
                    if(muestra.data.length > 0) {
                        muestra.data.forEach(item => {
                            html += `<a href="#" class="list-group-item list-group-item-action" data-id="${item.id}">${item.tipo_elemento}: ${item.descripcion_elemento}</a>`;
                        });
                    } else {
                        html = '<div class="alert alert-info">No hay elementos en la muestra. Vaya a la configuración de la auditoría para añadirlos.</div>';
                    }
                    html += '</div>';
                    container.innerHTML = html;

                    container.querySelectorAll('.list-group-item').forEach(item => {
                        item.addEventListener('click', e => {
                            e.preventDefault();
                            document.querySelectorAll('.list-group-item').forEach(i => i.classList.remove('active'));
                            item.classList.add('active');
                            loadPuntosDeControl(item.dataset.id);
                        });
                    });
                } else {
                    throw new Error(muestra.message);
                }
            } catch (error) {
                container.innerHTML = `<div class="alert alert-danger">${error.message}</div>`;
            }
        }

        async function loadPuntosDeControl(muestraId) {
            const container = document.getElementById('puntos-control-container');
            container.innerHTML = '<div class="text-center"><div class="spinner-border" role="status"><span class="visually-hidden">Cargando...</span></div></div>';
            try {
                const response = await fetch(`ajax_puntos_control.php?action=get_puntos&auditoria_id=${auditoriaId}&muestra_id=${muestraId}`);
                const result = await response.json();
                if (result.success) {
                    let html = '';
                    if(result.data.length > 0) {
                        const puntosPorBloque = result.data.reduce((acc, punto) => {
                            const bloque = punto.bloque || 'Sin Bloque';
                            if (!acc[bloque]) {
                                acc[bloque] = [];
                            }
                            acc[bloque].push(punto);
                            return acc;
                        }, {});

                        for (const bloque in puntosPorBloque) {
                            html += `<h5 class="mt-4">${bloque}</h5>`;
                            html += '<div class="accordion" id="accordion-' + bloque.replace(/\s+/g, '-') + '">';
                            puntosPorBloque[bloque].forEach((punto, index) => {
                                let hallazgosHtml = '<div class="mt-3"><h6><i class="fas fa-search-plus"></i> Hallazgos Registrados</h6>';
                                if(punto.hallazgos && punto.hallazgos.length > 0) {
                                    hallazgosHtml += '<ul class="list-group list-group-flush">';
                                    punto.hallazgos.forEach(h => {
                                        const hallazgoData = encodeURIComponent(JSON.stringify(h));
                                        hallazgosHtml += `
                                        <li class="list-group-item d-flex justify-content-between align-items-start">
                                            <div>
                                                <p class="mb-1"><strong>${h.prioridad}:</strong> ${h.descripcion_hallazgo}</p>
                                                <small class="text-muted">Recomendación: ${h.recomendacion || 'N/A'}</small>
                                            </div>
                                            <div class="btn-group ms-2">
                                                <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-hallazgo" data-hallazgo='${hallazgoData}'><i class="fas fa-edit"></i></button>
                                                <button type="button" class="btn btn-sm btn-outline-danger btn-delete-hallazgo" data-id="${h.id}"><i class="fas fa-trash"></i></button>
                                            </div>
                                        </li>`;
                                    });
                                    hallazgosHtml += '</ul>';
                                } else {
                                    hallazgosHtml += '<p class="text-muted small">No hay hallazgos para este punto.</p>';
                                }
                                hallazgosHtml += '</div>';

                                html += `
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="heading-${punto.id}">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-${punto.id}" aria-expanded="false" aria-controls="collapse-${punto.id}">
                                        <strong>${punto.punto_control_ref}</strong>: ${punto.descripcion.substring(0, 80)}...
                                    </button>
                                </h2>
                                <div id="collapse-${punto.id}" class="accordion-collapse collapse" aria-labelledby="heading-${punto.id}" data-bs-parent="#accordion-${bloque.replace(/\s+/g, '-')}">
                                    <div class="accordion-body">
                                        <p>${punto.descripcion}</p>
                                        <p><strong>Nivel:</strong> ${punto.nivel_conformidad} | <strong>Principio:</strong> ${punto.principio} | <strong>Pauta:</strong> ${punto.pauta}</p>
                                        <div class="btn-group" role="group" aria-label="Evaluación del punto de control">
                                            <input type="radio" class="btn-check" name="resultado-${punto.id}" id="res-cumple-${punto.id}" value="Cumple" ${punto.resultado === 'Cumple' ? 'checked' : ''} data-punto-id="${punto.id}" data-muestra-id="${muestraId}">
                                            <label class="btn btn-outline-success" for="res-cumple-${punto.id}">Cumple</label>

                                            <input type="radio" class="btn-check" name="resultado-${punto.id}" id="res-no-cumple-${punto.id}" value="No Cumple" ${punto.resultado === 'No Cumple' ? 'checked' : ''} data-punto-id="${punto.id}" data-muestra-id="${muestraId}">
                                            <label class="btn btn-outline-danger" for="res-no-cumple-${punto.id}">No Cumple</label>

                                            <input type="radio" class="btn-check" name="resultado-${punto.id}" id="res-no-aplica-${punto.id}" value="No Aplica" ${punto.resultado === 'No Aplica' ? 'checked' : ''} data-punto-id="${punto.id}" data-muestra-id="${muestraId}">
                                            <label class="btn btn-outline-secondary" for="res-no-aplica-${punto.id}">No Aplica</label>
                                        </div>
                                        <button class="btn btn-warning btn-sm ms-3 btn-add-hallazgo" data-punto-id="${punto.id}" data-muestra-id="${muestraId}" style="display: ${punto.resultado === 'No Cumple' ? 'inline-block' : 'none'};">
                                            <i class="fas fa-plus"></i> Añadir Hallazgo
                                        </button>
                                        ${hallazgosHtml}
                                    </div>
                                </div>
                            </div>`;
                            });
                            html += '</div>';
                        }
                    } else {
                        html = '<div class="alert alert-info">No hay puntos de control para la normativa de esta auditoría.</div>';
                    }
                    container.innerHTML = html;

                    container.querySelectorAll('.btn-check').forEach(radio => {
                        radio.addEventListener('change', async (e) => {
                            const puntoId = e.target.dataset.puntoId;
                            const muestraId = e.target.dataset.muestraId;
                            const resultado = e.target.value;
                            const addHallazgoBtn = e.target.closest('.accordion-body').querySelector('.btn-add-hallazgo');

                            if (resultado === 'No Cumple') {
                                addHallazgoBtn.style.display = 'inline-block';
                            } else {
                                addHallazgoBtn.style.display = 'none';
                            }
                            
                            const formData = new FormData();
                            formData.append('auditoria_id', auditoriaId);
                            formData.append('punto_control_id', puntoId);
                            formData.append('muestra_id', muestraId);
                            formData.append('resultado', resultado);

                            try {
                                const response = await fetch('ajax_puntos_control.php?action=save_resultado', {
                                    method: 'POST',
                                    body: formData
                                });
                                const result = await response.json();
                                if (result.success) {
                                    showToast('Resultado guardado.');
                                    const body = e.target.closest('.accordion-body');
                                    body.classList.add('flash-success');
                                    setTimeout(() => body.classList.remove('flash-success'), 1500);
                                } else {
                                    showToast('Error al guardar el resultado: ' + result.message, 'danger');
                                }
                            } catch (error) {
                                showToast('Error de red al guardar el resultado.', 'danger');
                            }
                        });
                    });

                    container.querySelectorAll('.btn-add-hallazgo').forEach(btn => {
                        btn.addEventListener('click', (e) => {
                            const puntoId = e.currentTarget.dataset.puntoId;
                            const muestraId = e.currentTarget.dataset.muestraId;
                            window.location.href = `auditoria_hallazgos.php?id=${auditoriaId}&punto_control_id=${puntoId}&muestra_id=${muestraId}`;
                        });
                    });

                } else {
                    throw new Error(result.message);
                }
            } catch (error) {
                container.innerHTML = `<div class="alert alert-danger">${error.message}</div>`;
            }
        }

        documentosTab.addEventListener('show.bs.tab', () => { if(!documentosLoaded) loadDocumentos(); });

        const hallazgosTab = document.getElementById('auditoria-por-hallazgos-tab');

        hallazgosTab.addEventListener('show.bs.tab', () => {
            if (!hallazgosLoaded) {
                loadHallazgos();
                hallazgosLoaded = true;
            }
        });

        async function loadHallazgos() {
            const container = document.getElementById('hallazgos-container');
            container.innerHTML = '<p>Cargando hallazgos...</p>';
            try {
                const response = await fetch(`ajax_hallazgos.php?action=list&auditoria_id=${auditoriaId}`);
                const result = await response.json();
                if (result.success) {
                    let html = '<div class="list-group">';
                    if (result.data.length > 0) {
                        result.data.forEach(h => {
                            const detailUrl = (userRole === 'auditor' || userRole === 'administrador') 
                                ? `auditor_ver_detalle_error.php?id=${h.id}` 
                                : `programador_ver_detalle_error.php?id=${h.id}`; // Fallback for other roles if they can see this

                            let statusBadge = '';
                            switch(h.estado_hallazgo) {
                                case 'Pendiente': statusBadge = '<span class="badge bg-secondary">Pendiente</span>'; break;
                                case 'En proceso': statusBadge = '<span class="badge bg-warning text-dark">En proceso</span>'; break;
                                case 'Solucionado': statusBadge = '<span class="badge bg-success">Solucionado</span>'; break;
                                case 'No aplica': statusBadge = '<span class="badge bg-info">No aplica</span>'; break;
                            }

                            html += `
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h5 class="mb-1">${h.punto_control_ref} - ${h.muestra_descripcion || 'General'}</h5>
                                        <div>
                                            <small class="me-3">Prioridad: ${h.prioridad}</small>
                                            ${statusBadge}
                                        </div>
                                    </div>
                                    <p class="mb-1">${h.descripcion_hallazgo}</p>
                                    <small class="text-muted">Asignado a: ${h.programador_nombre || 'Sin asignar'}</small>
                                    <div class="mt-2">
                                        <a href="${detailUrl}" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i> Consultar / Revisar</a>
                                    </div>
                                </div>`;
                        });
                    } else {
                        html = '<div class="alert alert-info">No se han registrado hallazgos para esta auditoría.</div>';
                    }
                    html += '</div>';
                    container.innerHTML = html;
                } else {
                    throw new Error(result.message);
                }
            } catch (error) {
                container.innerHTML = `<div class="alert alert-danger">Error al cargar hallazgos: ${error.message}</div>`;
            }
        }

        comunicacionTab.addEventListener('show.bs.tab', () => {
            if (!mensajesLoaded) {
                loadMensajes();
                mensajesLoaded = true;
            }
            mensajePollingInterval = setInterval(loadMensajes, 5000);
        });
        comunicacionTab.addEventListener('hide.bs.tab', () => {
            clearInterval(mensajePollingInterval);
        });

        if (selectMuestra) {
            selectMuestra.addEventListener('change', () => { if (selectMuestra.value) loadPuntosDeControl(selectMuestra.value); });
        }

        async function loadDocumentos() {
            documentosLoaded = true;
            documentosContainer.innerHTML = '<p>Cargando documentos...</p>';
            try {
                const response = await fetch(`ajax_documentos.php?action=list&auditoria_id=${auditoriaId}`);
                if (!response.ok) throw new Error('Error al cargar los documentos.');
                const documentos = await response.json();
                let html = '<table class="table table-striped"><thead><tr><th>Nombre</th><th>Subido por</th><th>Fecha</th><th>Acciones</th></tr></thead><tbody>';
                if (documentos.length > 0) {
                    documentos.forEach(doc => {
                        html += `<tr id="doc-${doc.id}"><td><a href="../${doc.ruta_archivo}" target="_blank">${doc.nombre_archivo}</a></td><td>${doc.usuario_nombre}</td><td>${new Date(doc.fecha_subida).toLocaleString()}</td><td><button class="btn btn-danger btn-sm btn-delete-doc" data-doc-id="${doc.id}"><i class="fas fa-trash"></i></button></td></tr>`;
                    });
                } else {
                    html += '<tr><td colspan="4">No hay documentos adjuntos.</td></tr>';
                }
                html += '</tbody></table>';
                documentosContainer.innerHTML = html;
            } catch (error) {
                documentosContainer.innerHTML = `<div class="alert alert-danger">${error.message}</div>`;
            }
        }

        async function loadMensajes() {
            try {
                const response = await fetch(`ajax_mensajes.php?action=list&auditoria_id=${auditoriaId}`);
                if (!response.ok) throw new Error('Error al cargar los mensajes.');
                const mensajes = await response.json();
                let html = '';

                // Build a map for quick access to messages by ID and to store replies
                const messageMap = new Map(mensajes.map(msg => [msg.id, { ...msg, replies: [] }]));

                // Organize messages into threads
                const rootMessages = [];
                messageMap.forEach(msg => {
                    if (msg.parent_message_id) {
                        const parent = messageMap.get(parseInt(msg.parent_message_id));
                        if (parent) {
                            parent.replies.push(msg);
                        } else {
                            // If parent not found (e.g., parent was deleted), treat as root message
                            rootMessages.push(msg);
                        }
                    } else {
                        rootMessages.push(msg);
                    }
                });

                // Sort root messages and their replies by date (most recent first)
                rootMessages.sort((a, b) => new Date(b.fecha_envio) - new Date(a.fecha_envio));
                rootMessages.forEach(msg => {
                    msg.replies.sort((a, b) => new Date(b.fecha_envio) - new Date(a.fecha_envio));
                });

                function renderMessage(msg, indentLevel = 0) {
                    const isCurrentUser = msg.remitente_id == currentUserId;
                    const messageClass = isCurrentUser ? 'text-end bg-light' : 'text-start';
                    const indentStyle = `margin-left: ${indentLevel * 20}px;`;
                    const senderName = isCurrentUser ? 'Tú' : msg.remitente_nombre;
                    
                    let messageHtml = `
                        <div class="mb-3 ${messageClass} p-2 rounded" style="${indentStyle}">
                            <p class="mb-1"><strong>${senderName}</strong> <small class="text-muted">(${new Date(msg.fecha_envio).toLocaleString()})</small></p>
                            <p class="mb-0">${msg.mensaje.replace(/\n/g, '<br>')}</p>
                            <button type="button" class="btn btn-sm btn-link reply-btn" data-message-id="${msg.id}" data-sender-name="${senderName}" data-message-text="${msg.mensaje}">Responder</button>
                        </div>
                    `;
                    if (msg.replies && msg.replies.length > 0) {
                        msg.replies.forEach(reply => {
                            messageHtml += renderMessage(reply, indentLevel + 1);
                        });
                    }
                    return messageHtml;
                }

                if (rootMessages.length > 0) {
                    rootMessages.forEach(msg => {
                        html += renderMessage(msg);
                    });
                } else {
                    html = '<p class="text-center text-muted">Aún no hay mensajes. ¡Inicia la conversación!</p>';
                }

                const shouldScroll = (mensajesContainer.scrollTop + mensajesContainer.clientHeight) === mensajesContainer.scrollHeight;
                mensajesContainer.innerHTML = html;
                if(shouldScroll || !mensajesLoaded) {
                     mensajesContainer.scrollTop = mensajesContainer.scrollHeight;
                }

                // Add event listeners for reply buttons
                document.querySelectorAll('.reply-btn').forEach(button => {
                    button.addEventListener('click', (e) => {
                        const messageId = e.target.dataset.messageId;
                        const senderName = e.target.dataset.senderName;
                        const messageText = e.target.dataset.messageText;
                        document.getElementById('parent-message-id').value = messageId;
                        document.getElementById('reply-to-text').textContent = `${senderName}: "${messageText.substring(0, 50)}..."`;
                        document.getElementById('replying-to').style.display = 'block';
                        document.getElementById('mensaje-texto').focus();
                    });
                });

                document.getElementById('cancel-reply').addEventListener('click', () => {
                    document.getElementById('parent-message-id').value = '';
                    document.getElementById('reply-to-text').textContent = '';
                    document.getElementById('replying-to').style.display = 'none';
                });

            } catch (error) {
                mensajesContainer.innerHTML = `<div class="alert alert-danger">${error.message}</div>`;
            }
        }

        formSubirDocumento.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fileInput = document.getElementById('fichero-documento');
            const file = fileInput.files[0];
            if (!file) { alert('Por favor, selecciona un fichero.'); return; }
            const formData = new FormData();
            formData.append('auditoria_id', auditoriaId);
            formData.append('fichero_documento', file);
            const btn = document.getElementById('btn-subir-documento');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Subiendo...';
            try {
                const response = await fetch('ajax_documentos.php?action=upload', { method: 'POST', body: formData });
                const result = await response.json();
                if (result.success) {
                    fileInput.value = '';
                    loadDocumentos();
                    showToast('Documento subido con éxito.');
                    const formCard = document.getElementById('form-subir-documento').closest('.mb-4');
                    if (formCard) {
                        formCard.classList.add('flash-success');
                        setTimeout(() => formCard.classList.remove('flash-success'), 1500);
                    }
                } else {
                    showToast('Error al subir el fichero: ' + result.message, 'danger');
                }
            } catch (error) {
                showToast('Ha ocurrido un error de red.', 'danger');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-upload"></i> Subir';
            }
        });
        
        documentosContainer.addEventListener('click', async (e) => {
            if (e.target.closest('.btn-delete-doc')) {
                const btn = e.target.closest('.btn-delete-doc');
                const docId = btn.dataset.docId;
                if (confirm('¿Estás seguro de que quieres eliminar este documento?')) {
                    try {
                        const response = await fetch(`ajax_documentos.php?action=delete&doc_id=${docId}`, { method: 'POST' });
                        const result = await response.json();
                        if (result.success) {
                            const deletedRow = document.getElementById(`doc-${docId}`);
                            if (deletedRow) {
                                deletedRow.classList.add('flash-success');
                                setTimeout(() => deletedRow.remove(), 500);
                            }
                            showToast('Documento eliminado.');
                        } else {
                            showToast('Error al eliminar: ' + result.message, 'danger');
                        }
                    } catch (error) {
                        showToast('Error de red al intentar eliminar el documento.', 'danger');
                    }
                }
            }
        });

        formEnviarMensaje.addEventListener('submit', async (e) => {
            e.preventDefault();
            const mensajeTextarea = document.getElementById('mensaje-texto');
            const mensaje = mensajeTextarea.value.trim();
            if (!mensaje) return;
            const btn = document.getElementById('btn-enviar-mensaje');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
            try {
                const formData = new FormData();
                formData.append('auditoria_id', auditoriaId);
                formData.append('mensaje', mensaje);
                const parentId = document.getElementById('parent-message-id').value;
                if (parentId) {
                    formData.append('parent_message_id', parentId);
                }
                const response = await fetch('ajax_mensajes.php?action=send', { method: 'POST', body: formData });
                const result = await response.json();
                if (result.success) {
                    mensajeTextarea.value = '';
                    document.getElementById('parent-message-id').value = '';
                    document.getElementById('replying-to').style.display = 'none';
                    await loadMensajes();
                    mensajesContainer.scrollTop = mensajesContainer.scrollHeight;
                } else {
                    showToast('Error al enviar el mensaje: ' + result.message, 'danger');
                }
            } catch (error) {
                showToast('Error de red al enviar el mensaje.', 'danger');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Enviar';
            }
        });

        formCrearHallazgo.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData();
            formData.append('auditoria_id', auditoriaId);
            formData.append('muestra_id', document.getElementById('hallazgo-muestra-id').value);
            formData.append('punto_control_id', document.getElementById('hallazgo-punto-control-id').value);
            formData.append('descripcion_hallazgo', document.getElementById('hallazgo-descripcion').value);

            try {
                const response = await fetch('ajax_hallazgos.php?action=create', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                if (result.success) {
                    showToast('Hallazgo guardado con éxito.');
                    modalCrear.hide();
                    formCrearHallazgo.reset();
                    // Optionally, refresh the findings list if it's visible
                    if (document.getElementById('hallazgos-container').offsetParent !== null) {
                        loadHallazgos();
                    }
                } else {
                    showToast('Error: ' + result.message, 'danger');
                }
            } catch (error) {
                showToast('Error de red al guardar el hallazgo.', 'danger');
            }
        });

        const modalCrearDirectoEl = document.getElementById('modal-crear-hallazgo-directo');
        const modalCrearDirecto = new bootstrap.Modal(modalCrearDirectoEl);
        const formCrearHallazgoDirecto = document.getElementById('form-crear-hallazgo-directo');

        modalCrearDirectoEl.addEventListener('show.bs.modal', async () => {
            await loadMuestraParaSelect('hallazgo-muestra-select');
            await loadPuntosControlParaSelect('hallazgo-punto-control-select');
        });

        formCrearHallazgoDirecto.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(formCrearHallazgoDirecto);
            formData.append('auditoria_id', auditoriaId);
            formData.append('muestra_id', document.getElementById('hallazgo-muestra-select').value);
            formData.append('punto_control_id', document.getElementById('hallazgo-punto-control-select').value);
            formData.append('descripcion_hallazgo', document.getElementById('hallazgo-descripcion-directo').value);
            formData.append('recomendacion', document.getElementById('hallazgo-recomendacion-directo').value);
            formData.append('prioridad', document.getElementById('hallazgo-prioridad-select').value);

            try {
                const response = await fetch('ajax_hallazgos.php?action=create', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                if (result.success) {
                    showToast(result.message || 'Hallazgo guardado con éxito.');
                    modalCrearDirecto.hide();
                    formCrearHallazgoDirecto.reset();
                    loadHallazgos(); // Refresh the list
                } else {
                    showToast('Error: ' + result.message, 'danger');
                }
            } catch (error) {
                showToast('Error de red al guardar el hallazgo.', 'danger');
            }
        });

        async function loadMuestraParaSelect(selectId) {
            const select = document.getElementById(selectId);
            select.innerHTML = '<option>Cargando...</option>';
            try {
                const response = await fetch(`ajax_configuracion_auditoria.php?action=get_muestra&auditoria_id=${auditoriaId}`);
                const result = await response.json();
                if (result.success) {
                    select.innerHTML = '<option value="">Seleccione un elemento</option>';
                    result.data.forEach(item => {
                        select.innerHTML += `<option value="${item.id}">${item.tipo_elemento}: ${item.descripcion_elemento}</option>`;
                    });
                } else {
                    select.innerHTML = '<option>Error al cargar</option>';
                }
            } catch (error) {
                select.innerHTML = '<option>Error de red</option>';
            }
        }

        async function loadPuntosControlParaSelect(selectId) {
            const select = document.getElementById(selectId);
            select.innerHTML = '<option>Cargando...</option>';
            try {
                const response = await fetch(`ajax_puntos_control.php?action=get_puntos_flat&auditoria_id=${auditoriaId}`);
                const result = await response.json();
                if (result.success) {
                    select.innerHTML = '<option value="">Seleccione un punto de control</option>';
                    result.data.forEach(punto => {
                        select.innerHTML += `<option value="${punto.id}">${punto.punto_control_ref} - ${punto.descripcion.substring(0, 100)}...</option>`;
                    });
                } else {
                    select.innerHTML = '<option>Error al cargar</option>';
                } 
            } catch (error) {
                select.innerHTML = '<option>Error de red</option>';
            }
        }

        // --- Pestaña de Resumen ---
        const resumenTab = document.getElementById('resumen-tab');
        let chartResultados = null;
        let chartHallazgosPrioridad = null;
        let chartHallazgosPrincipio = null;

        async function loadResumenData() {
            try {
                const response = await fetch(`ajax_auditoria_data.php?action=get_summary_stats&auditoria_id=${auditoriaId}`);
                const result = await response.json();

                if (result.success) {
                    const data = result.data;
                    updateStatsCards(data);
                    renderResultadosChart(data.resultados, data.total_puntos_control);
                    renderHallazgosPrioridadChart(data.hallazgos_prioridad);
                    renderHallazgosPrincipioChart(data.hallazgos_principio);
                } else {
                    throw new Error(result.message);
                }
            } catch (error) {
                console.error("Error al cargar el resumen:", error);
                document.getElementById('resumen').innerHTML = `<div class="alert alert-danger">Error al cargar el resumen: ${error.message}</div>`;
            }
        }

        function updateStatsCards(data) {
            document.getElementById('stat-progreso').textContent = `${parseFloat(data.progreso_total).toFixed(1)}%`;

            const conformes = data.resultados.Cumple;
            const noConformes = data.resultados['No Cumple'];
            const baseConformidad = conformes + noConformes;
            const conformidad = baseConformidad > 0 ? (conformes / baseConformidad) * 100 : 0;
            document.getElementById('stat-conformidad').textContent = `${conformidad.toFixed(1)}%`;

            const totalHallazgos = Object.values(data.hallazgos_prioridad).reduce((a, b) => a + b, 0);
            document.getElementById('stat-total-hallazgos').textContent = totalHallazgos;
        }

        function renderResultadosChart(resultados, total) {
            const ctx = document.getElementById('chartResultados').getContext('2d');
            const evaluados = resultados.Cumple + resultados['No Cumple'] + resultados['No Aplica'] + resultados['No Seguro'];
            const noEvaluados = total - evaluados;

            if (chartResultados) chartResultados.destroy();
            chartResultados = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Cumple', 'No Cumple', 'No Aplica', 'No Seguro', 'Sin Evaluar'],
                    datasets: [{
                        label: 'Criterios de Éxito',
                        data: [resultados.Cumple, resultados['No Cumple'], resultados['No Aplica'], resultados['No Seguro'], noEvaluados],
                        backgroundColor: ['#2ecc71', '#e74c3c', '#95a5a6', '#f39c12', '#ecf0f1'],
                        borderColor: ['#27ae60', '#c0392b', '#7f8c8d', '#f1c40f', '#bdc3c7'],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    devicePixelRatio: 3,
                    plugins: {
                        legend: { position: 'top' },
                        title: { display: true, text: 'Estudio de Principios de Éxito' }
                    }
                }
            });
        }

        function renderHallazgosPrioridadChart(hallazgos) {
            const ctx = document.getElementById('chartHallazgos').getContext('2d');
            if (chartHallazgosPrioridad) chartHallazgosPrioridad.destroy();
            chartHallazgosPrioridad = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Crítica', 'Alta', 'Media', 'Baja'],
                    datasets: [{
                        label: 'Nº de Hallazgos',
                        data: [hallazgos.Crítica, hallazgos.Alta, hallazgos.Media, hallazgos.Baja],
                        backgroundColor: ['#c0392b', '#e67e22', '#3498db', '#7f8c8d']
                    }]
                },
                options: {
                    responsive: true,
                    devicePixelRatio: 3,
                    indexAxis: 'y',
                    plugins: {
                        legend: { display: false },
                        title: { display: true, text: 'Hallazgos por Prioridad' }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: { stepSize: 1 }
                        }
                    }
                }
            });
        }

        function renderHallazgosPrincipioChart(hallazgosPrincipio) {
            const ctx = document.getElementById('chartHallazgosPrincipio').getContext('2d');
            const labels = hallazgosPrincipio.map(item => item.principio);
            const data = hallazgosPrincipio.map(item => item.count);

            if (chartHallazgosPrincipio) chartHallazgosPrincipio.destroy();
            chartHallazgosPrincipio = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Nº de Hallazgos',
                        data: data,
                        backgroundColor: '#ffc107' // Color para este gráfico
                    }]
                },
                options: {
                    responsive: true,
                    devicePixelRatio: 3,
                    indexAxis: 'y',
                    plugins: {
                        legend: { display: false },
                        title: { display: true, text: 'Hallazgos por Principio' }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: { stepSize: 1 }
                        }
                    }
                }
            });
        }

        resumenTab.addEventListener('shown.bs.tab', loadResumenData);

        // Carga inicial si la pestaña de resumen es la activa por defecto
        if (resumenTab.classList.contains('active')) {
            loadResumenData();
        }
    });
    </script>
</body>
</html>