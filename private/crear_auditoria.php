<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();
require_once '../config/database.php';
require_once '../includes/csrf.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || ($_SESSION["rol"] !== 'auditor' && $_SESSION["rol"] !== 'cliente')) {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol']; // Definir $user_rol para header_private.php

$auditor_id = $_SESSION['user_id'];
$clientes = [];
$error_message = '';
$success_message = '';
$csrf_token = generateCsrfToken();

$auditoria_id = $_GET['id'] ?? null;
$auditoria_data = [
    'nombre_proyecto' => '',
    'cliente_id' => '',
    'tipo_auditoria' => '',
    'url_objetivo' => '',
    'nombre_artefacto' => '',
    'elementos_a_auditar' => '',
    'elementos_totales' => '',
];

// Cargar datos de la auditoría si se está editando
if ($auditoria_id) {
    $sql_load_auditoria = "SELECT * FROM auditorias WHERE id = ? AND creador_id = ?";
    if ($stmt_load = $conn->prepare($sql_load_auditoria)) {
        $stmt_load->bind_param("ii", $auditoria_id, $auditor_id);
        $stmt_load->execute();
        $result = $stmt_load->get_result();
        if ($result->num_rows == 1) {
            $auditoria_data = $result->fetch_assoc();
        } else {
            $error_message = "Auditoría no encontrada o no tiene permiso para editarla.";
            $auditoria_id = null; // Invalidar ID para evitar intentos de actualización erróneos
        }
        $stmt_load->close();
    }
}

$sql_clientes = "SELECT id, nombre FROM usuarios WHERE rol_id = 1 AND creador_id = ? ORDER BY nombre ASC";
if ($stmt_clientes = $conn->prepare($sql_clientes)) {
    $stmt_clientes->bind_param("i", $auditor_id);
    $stmt_clientes->execute();
    $result = $stmt_clientes->get_result();
    $clientes = $result->fetch_all(MYSQLI_ASSOC);
    $stmt_clientes->close();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $error_message = "Error de seguridad: Token CSRF inválido.";
    } else {
        $nombre_proyecto = trim($_POST['nombre_proyecto']);
        $tipo_auditoria = trim($_POST['tipo_auditoria']);
        $cliente_id = trim($_POST['cliente_id']);
        $url_objetivo = isset($_POST['url_objetivo']) ? trim($_POST['url_objetivo']) : null;
        $nombre_artefacto = isset($_POST['nombre_artefacto']) ? trim($_POST['nombre_artefacto']) : null;
        $elementos_a_auditar = isset($_POST['elementos_a_auditar']) && is_numeric($_POST['elementos_a_auditar']) ? (int)$_POST['elementos_a_auditar'] : null;
        $elementos_totales = isset($_POST['elementos_totales']) && is_numeric($_POST['elementos_totales']) ? (int)$_POST['elementos_totales'] : null;

        if (empty($nombre_proyecto) || empty($tipo_auditoria) || empty($cliente_id)) {
            $error_message = "Los campos Nombre del Proyecto, Tipo de Auditoría y Cliente son obligatorios.";
        } else {
            $next_step_page = 'configurar_auditoria.php';
            
            if ($auditoria_id) { // Modo edición
                $sql_update_audit = "UPDATE auditorias SET nombre_proyecto = ?, tipo_auditoria = ?, cliente_id = ?, url_objetivo = ?, nombre_artefacto = ?, elementos_a_auditar = ?, elementos_totales = ? WHERE id = ? AND creador_id = ?";
                if ($stmt = $conn->prepare($sql_update_audit)) {
                    $stmt->bind_param("ssisssiii", $nombre_proyecto, $tipo_auditoria, $cliente_id, $url_objetivo, $nombre_artefacto, $elementos_a_auditar, $elementos_totales, $auditoria_id, $auditor_id);
                    if ($stmt->execute()) {
                        header("Location: ver_auditorias.php");
                        exit();
                    } else {
                        $error_message = "Error al actualizar la auditoría: " . $stmt->error;
                    }
                    $stmt->close();
                }
            } else { // Modo creación
                $sql_insert_audit = "INSERT INTO auditorias (nombre_proyecto, tipo_auditoria, creador_id, cliente_id, url_objetivo, nombre_artefacto, elementos_a_auditar, elementos_totales, next_step_page, acuerdo_estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                if ($stmt = $conn->prepare($sql_insert_audit)) {
                    $acuerdo_estado_initial = 'no_enviado';
                    $stmt->bind_param("ssiisssiss", $nombre_proyecto, $tipo_auditoria, $auditor_id, $cliente_id, $url_objetivo, $nombre_artefacto, $elementos_a_auditar, $elementos_totales, $next_step_page, $acuerdo_estado_initial);
                    
                    if ($stmt->execute()) {
                        $auditoria_id = $stmt->insert_id;

                        $sql_assign_role = "INSERT INTO auditoria_usuarios (auditoria_id, usuario_id, rol_secundario) VALUES (?, ?, 'auditor')";
                        if ($stmt_assign = $conn->prepare($sql_assign_role)) {
                            $stmt_assign->bind_param("ii", $auditoria_id, $auditor_id);
                            $stmt_assign->execute();
                            $stmt_assign->close();
                        }

                        header("Location: configurar_auditoria.php?id=" . $auditoria_id);
                        exit();
                    } else {
                        $error_message = "Error al crear la auditoría: " . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $error_message = "Error preparando la consulta: " . $conn->error;
                }
            }
        }
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $auditoria_id ? 'Editar Auditoría' : 'Crear Nueva Auditoría'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <div class="row justify-content-center">
            <div class="col-custom-width">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <h2 class="mb-0"><?php echo $auditoria_id ? 'Editar Auditoría' : 'Crear Nueva Auditoría'; ?></h2>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($error_message)): ?>
                            <div class="alert alert-danger" role="alert">
                                <?php echo htmlspecialchars($error_message); ?>
                            </div>
                        <?php endif; ?>

                        <form action="crear_auditoria.php<?php echo $auditoria_id ? '?id=' . $auditoria_id : ''; ?>" method="post" id="form-crear-auditoria">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            
                            <div class="mb-3">
                                <label for="nombre_proyecto" class="form-label">Nombre del Proyecto <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nombre_proyecto" name="nombre_proyecto" value="<?php echo htmlspecialchars($auditoria_data['nombre_proyecto']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="cliente_id" class="form-label">Asignar al Cliente <span class="text-danger">*</span></label>
                                <select class="form-select" id="cliente_id" name="cliente_id" required>
                                    <option value="">Seleccione un cliente</option>
                                    <?php foreach ($clientes as $cliente): ?>
                                        <option value="<?php echo $cliente['id']; ?>" <?php echo ($auditoria_data['cliente_id'] == $cliente['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($cliente['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="tipo_auditoria" class="form-label">Tipo de Auditoría <span class="text-danger">*</span></label>
                                <select class="form-select" id="tipo_auditoria" name="tipo_auditoria" required>
                                    <option value="">Seleccione un tipo</option>
                                    <option value="Web" <?php echo ($auditoria_data['tipo_auditoria'] == 'Web') ? 'selected' : ''; ?>>Web</option>
                                    <option value="Documental" <?php echo ($auditoria_data['tipo_auditoria'] == 'Documental') ? 'selected' : ''; ?>>Documental</option>
                                    <option value="Aplicacion" <?php echo ($auditoria_data['tipo_auditoria'] == 'Aplicacion') ? 'selected' : ''; ?>>Aplicación Móvil</option>
                                </select>
                            </div>

                            <!-- Campos dinámicos -->
                            <div id="campos-dinamicos">
                                <!-- Web -->
                                <div class="dynamic-fields" id="web-fields" style="display:none;">
                                    <div class="mb-3">
                                        <label for="url_objetivo" class="form-label">URL del Sitio Web</label>
                                        <input type="url" class="form-control" id="url_objetivo" name="url_objetivo" placeholder="https://ejemplo.com" value="<?php echo htmlspecialchars($auditoria_data['url_objetivo']); ?>">
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="elementos_a_auditar_web" class="form-label">Nº de Páginas a Auditar</label>
                                            <input type="number" class="form-control" id="elementos_a_auditar_web" name="elementos_a_auditar" value="<?php echo htmlspecialchars($auditoria_data['elementos_a_auditar']); ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="elementos_totales_web" class="form-label">Nº de Páginas Totales</label>
                                            <input type="number" class="form-control" id="elementos_totales_web" name="elementos_totales" value="<?php echo htmlspecialchars($auditoria_data['elementos_totales']); ?>">
                                        </div>
                                    </div>
                                </div>

                                <!-- Documental -->
                                <div class="dynamic-fields" id="documental-fields" style="display:none;">
                                    <div class="mb-3">
                                        <label for="nombre_artefacto_doc" class="form-label">Nombre del Documento</label>
                                        <input type="text" class="form-control" id="nombre_artefacto_doc" name="nombre_artefacto" value="<?php echo htmlspecialchars($auditoria_data['nombre_artefacto']); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label for="elementos_totales_doc" class="form-label">Nº de Páginas Totales</label>
                                        <input type="number" class="form-control" id="elementos_totales_doc" name="elementos_totales" value="<?php echo htmlspecialchars($auditoria_data['elementos_totales']); ?>">
                                    </div>
                                </div>

                                <!-- Aplicación -->
                                <div class="dynamic-fields" id="aplicacion-fields" style="display:none;">
                                    <div class="mb-3">
                                        <label for="nombre_artefacto_app" class="form-label">Nombre de la Aplicación</label>
                                        <input type="text" class="form-control" id="nombre_artefacto_app" name="nombre_artefacto" value="<?php echo htmlspecialchars($auditoria_data['nombre_artefacto']); ?>">
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="elementos_a_auditar_app" class="form-label">Nº de Pantallas a Auditar</label>
                                            <input type="number" class="form-control" id="elementos_a_auditar_app" name="elementos_a_auditar" value="<?php echo htmlspecialchars($auditoria_data['elementos_a_auditar']); ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="elementos_totales_app" class="form-label">Nº de Pantallas Totales</label>
                                            <input type="number" class="form-control" id="elementos_totales_app" name="elementos_totales" value="<?php echo htmlspecialchars($auditoria_data['elementos_totales']); ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100"><?php echo $auditoria_id ? 'Actualizar Auditoría' : 'Crear y Configurar Auditoría'; ?></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tipoAuditoriaSelect = document.getElementById('tipo_auditoria');
            const camposDinamicos = document.getElementById('campos-dinamicos');
            const allDynamicFields = camposDinamicos.querySelectorAll('.dynamic-fields');
            const form = document.getElementById('form-crear-auditoria');

            function toggleDynamicFields() {
                const selectedType = tipoAuditoriaSelect.value;
                
                // Ocultar todos los grupos de campos dinámicos
                allDynamicFields.forEach(field => {
                    field.style.display = 'none';
                    // Deshabilitar inputs para que no se envíen si no están visibles
                    field.querySelectorAll('input, select, textarea').forEach(input => {
                        input.disabled = true;
                        input.required = false;
                    });
                });

                // Mostrar el grupo de campos correspondiente
                if (selectedType) {
                    const fieldsToShow = document.getElementById(selectedType.toLowerCase() + '-fields');
                    if (fieldsToShow) {
                        fieldsToShow.style.display = 'block';
                        // Habilitar los inputs del grupo visible
                        fieldsToShow.querySelectorAll('input, select, textarea').forEach(input => {
                            input.disabled = false;
                            // Aquí podrías añadir lógica para hacerlos requeridos si es necesario
                            // Por ejemplo: if(input.dataset.required) { input.required = true; }
                        });
                    }
                }
            }

            tipoAuditoriaSelect.addEventListener('change', toggleDynamicFields);
            
            // Llamada inicial por si hay un valor preseleccionado (ej. al recargar con error o en edición)
            toggleDynamicFields();
        });
    </script>
</body>
</html>
