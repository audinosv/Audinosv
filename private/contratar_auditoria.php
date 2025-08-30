<?php
session_start();
require_once '../config/database.php';
require_once '../includes/csrf.php';

// Proteger la página: verificar que el usuario ha iniciado sesión y es un cliente
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'cliente') {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol']; // Definir $user_rol para header_private.php
$cliente_id = $_SESSION['user_id'];
$error_message = '';
$success_message = '';
$csrf_token = generateCsrfToken();

$auditores_disponibles = [];

// Obtener auditores disponibles (aquellos con rol 'auditor')
$sql_auditores = "SELECT id, nombre FROM usuarios WHERE rol_id = 2 ORDER BY nombre ASC";
if ($stmt_auditores = $conn->prepare($sql_auditores)) {
    $stmt_auditores->execute();
    $result_auditores = $stmt_auditores->get_result();
    $auditores_disponibles = $result_auditores->fetch_all(MYSQLI_ASSOC);
    $stmt_auditores->close();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validar token CSRF
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $error_message = "Error de seguridad: Token CSRF inválido.";
    } else {
        $nombre_proyecto = trim($_POST['nombre_proyecto']);
        $tipo_auditoria = trim($_POST['tipo_auditoria']);
        $url_objetivo = isset($_POST['url_objetivo']) ? trim($_POST['url_objetivo']) : null;
        $nombre_artefacto = isset($_POST['nombre_artefacto']) ? trim($_POST['nombre_artefacto']) : null;
        $elementos_a_auditar = isset($_POST['elementos_a_auditar']) && is_numeric($_POST['elementos_a_auditar']) ? (int)$_POST['elementos_a_auditar'] : null;
        $elementos_totales = isset($_POST['elementos_totales']) && is_numeric($_POST['elementos_totales']) ? (int)$_POST['elementos_totales'] : null;
        $auditor_seleccionado_id = $_POST['auditor_seleccionado'] ?? null;
        $comentarios_cliente = trim($_POST['comentarios_cliente']);

        if (empty($nombre_proyecto) || empty($tipo_auditoria) || empty($comentarios_cliente)) {
            $error_message = "Por favor, complete todos los campos obligatorios.";
        } else {
            $conn->begin_transaction();
            try {
                // Insertar la solicitud de auditoría en la tabla 'auditorias'
                $sql_insert_auditoria = "INSERT INTO auditorias (
                    nombre_proyecto, tipo_auditoria, creador_id, cliente_id, 
                    url_objetivo, nombre_artefacto, elementos_a_auditar, elementos_totales, 
                    estado, acuerdo_estado, fecha_solicitud
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

                $stmt_insert_auditoria = $conn->prepare($sql_insert_auditoria);
                $estado_auditoria = 'Solicitud Pendiente';
                $acuerdo_estado = 'no_aplica'; // El acuerdo se gestionará después de la asignación
                $creador_id_auditoria = $auditor_seleccionado_id; // El auditor seleccionado será el creador inicial

                $stmt_insert_auditoria->bind_param(
                    "ssiissssis", 
                    $nombre_proyecto, $tipo_auditoria, $creador_id_auditoria, $cliente_id,
                    $url_objetivo, $nombre_artefacto, $elementos_a_auditar, $elementos_totales,
                    $estado_auditoria, $acuerdo_estado
                );
                
                if (!$stmt_insert_auditoria->execute()) {
                    throw new Exception("Error al registrar la solicitud de auditoría: " . $stmt_insert_auditoria->error);
                }
                $nueva_auditoria_id = $stmt_insert_auditoria->insert_id;

                // Asignar el auditor seleccionado a la auditoría
                if ($auditor_seleccionado_id) {
                    $sql_assign_auditor = "INSERT INTO auditoria_usuarios (auditoria_id, usuario_id, rol_secundario) VALUES (?, ?, 'auditor')";
                    $stmt_assign_auditor = $conn->prepare($sql_assign_auditor);
                    $stmt_assign_auditor->bind_param("ii", $nueva_auditoria_id, $auditor_seleccionado_id);
                    if (!$stmt_assign_auditor->execute()) {
                        throw new Exception("Error al asignar el auditor a la auditoría: " . $stmt_assign_auditor->error);
                    }
                    $stmt_assign_auditor->close();
                }

                // Registrar el comentario del cliente
                $sql_insert_comentario = "INSERT INTO comentarios_auditoria (auditoria_id, usuario_id, comentario) VALUES (?, ?, ?)";
                $stmt_insert_comentario = $conn->prepare($sql_insert_comentario);
                $stmt_insert_comentario->bind_param("iis", $nueva_auditoria_id, $cliente_id, $comentarios_cliente);
                if (!$stmt_insert_comentario->execute()) {
                    throw new Exception("Error al guardar los comentarios del cliente: " . $stmt_insert_comentario->error);
                }
                $stmt_insert_comentario->close();

                // Notificar al auditor seleccionado (si hay uno)
                if ($auditor_seleccionado_id) {
                    $mensaje_notificacion = "El cliente " . htmlspecialchars($_SESSION['nombre']) . " ha solicitado una nueva auditoría: " . htmlspecialchars($nombre_proyecto) . ". Por favor, revise la solicitud.";
                    $enlace_notificacion = "/audinosv/private/gestionar_auditoria.php?id=" . $nueva_auditoria_id;
                    $sql_notif = "INSERT INTO notificaciones (usuario_id, auditoria_id, mensaje, enlace) VALUES (?, ?, ?, ?)";
                    $stmt_notif = $conn->prepare($sql_notif);
                    $stmt_notif->bind_param("iiss", $auditor_seleccionado_id, $nueva_auditoria_id, $mensaje_notificacion, $enlace_notificacion);
                    if (!$stmt_notif->execute()) {
                        throw new Exception("Error al crear la notificación para el auditor: " . $stmt_notif->error);
                    }
                    $stmt_notif->close();
                }

                $conn->commit();
                $success_message = "Su solicitud de auditoría ha sido enviada con éxito.";
                // Redirigir a una página de confirmación o a mis auditorías
                header("Location: cliente_ver_auditorias.php?status=solicitud_enviada");
                exit();

            } catch (Exception $e) {
                $conn->rollback();
                $error_message = "Error al procesar su solicitud: " . $e->getMessage();
            }
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contratar Auditoría</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2 class="mb-4">Solicitar Presupuesto de Auditoría</h2>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success" role="alert">
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>

        <form action="contratar_auditoria.php" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            
            <div class="mb-3">
                <label for="nombre_proyecto" class="form-label">Nombre del Proyecto / Título de la Auditoría <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="nombre_proyecto" name="nombre_proyecto" required>
            </div>

            <div class="mb-3">
                <label for="tipo_auditoria" class="form-label">Tipo de Auditoría <span class="text-danger">*</span></label>
                <select class="form-select" id="tipo_auditoria" name="tipo_auditoria" required>
                    <option value="">Seleccione un tipo</option>
                    <option value="Web">Web</option>
                    <option value="Documental">Documental</option>
                    <option value="Aplicacion">Aplicación Móvil</option>
                </select>
            </div>

            <!-- Campos dinámicos basados en el tipo de auditoría -->
            <div id="campos-dinamicos">
                <!-- Web -->
                <div class="dynamic-fields" id="web-fields" style="display:none;">
                    <div class="mb-3">
                        <label for="url_objetivo" class="form-label">URL del Sitio Web</label>
                        <input type="url" class="form-control" id="url_objetivo" name="url_objetivo" placeholder="https://ejemplo.com">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="elementos_a_auditar_web" class="form-label">Nº de Páginas a Auditar</label>
                            <input type="number" class="form-control" id="elementos_a_auditar_web" name="elementos_a_auditar">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="elementos_totales_web" class="form-label">Nº de Páginas Totales</label>
                            <input type="number" class="form-control" id="elementos_totales_web" name="elementos_totales">
                        </div>
                    </div>
                </div>

                <!-- Documental -->
                <div class="dynamic-fields" id="documental-fields" style="display:none;">
                    <div class="mb-3">
                        <label for="nombre_artefacto_doc" class="form-label">Nombre del Documento</label>
                        <input type="text" class="form-control" id="nombre_artefacto_doc" name="nombre_artefacto">
                    </div>
                    <div class="mb-3">
                        <label for="elementos_totales_doc" class="form-label">Nº de Páginas Totales</label>
                        <input type="number" class="form-control" id="elementos_totales_doc" name="elementos_totales">
                    </div>
                </div>

                <!-- Aplicación -->
                <div class="dynamic-fields" id="aplicacion-fields" style="display:none;">
                    <div class="mb-3">
                        <label for="nombre_artefacto_app" class="form-label">Nombre de la Aplicación</label>
                        <input type="text" class="form-control" id="nombre_artefacto_app" name="nombre_artefacto">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="elementos_a_auditar_app" class="form-label">Nº de Pantallas a Auditar</label>
                            <input type="number" class="form-control" id="elementos_a_auditar_app" name="elementos_a_auditar">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="elementos_totales_app" class="form-label">Nº de Pantallas Totales</label>
                            <input type="number" class="form-control" id="elementos_totales_app" name="elementos_totales">
                        </div>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label for="auditor_seleccionado" class="form-label">Auditor Preferido (Opcional)</label>
                <select class="form-select" id="auditor_seleccionado" name="auditor_seleccionado">
                    <option value="">Cualquier Auditor Disponible</option>
                    <?php foreach ($auditores_disponibles as $auditor): ?>
                        <option value="<?php echo htmlspecialchars($auditor['id']); ?>"><?php echo htmlspecialchars($auditor['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label for="comentarios_cliente" class="form-label">Comentarios / Requisitos Adicionales <span class="text-danger">*</span></label>
                <textarea class="form-control" id="comentarios_cliente" name="comentarios_cliente" rows="5" required placeholder="Describa brevemente el alcance deseado, normativas específicas, plazos, etc."></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Enviar Solicitud de Presupuesto</button>
        </form>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tipoAuditoriaSelect = document.getElementById('tipo_auditoria');
            const camposDinamicos = document.getElementById('campos-dinamicos');
            const allDynamicFields = camposDinamicos.querySelectorAll('.dynamic-fields');

            function toggleDynamicFields() {
                const selectedType = tipoAuditoriaSelect.value;
                
                allDynamicFields.forEach(field => {
                    field.style.display = 'none';
                    field.querySelectorAll('input, select, textarea').forEach(input => {
                        input.disabled = true;
                        input.required = false;
                    });
                });

                if (selectedType) {
                    const fieldsToShow = document.getElementById(selectedType.toLowerCase() + '-fields');
                    if (fieldsToShow) {
                        fieldsToShow.style.display = 'block';
                        fieldsToShow.querySelectorAll('input, select, textarea').forEach(input => {
                            input.disabled = false;
                        });
                    }
                }
            }

            tipoAuditoriaSelect.addEventListener('change', toggleDynamicFields);
            toggleDynamicFields(); // Call on load
        });
    </script>
</body>
</html>