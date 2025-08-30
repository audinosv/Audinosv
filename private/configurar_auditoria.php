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
$auditoria = null;
$error_message = '';
$csrf_token = generateCsrfToken();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("location: ver_auditorias.php");
    exit;
}

$auditoria_id = (int)$_GET['id'];

$sql_load = "SELECT a.*, u.nombre as nombre_cliente FROM auditorias a JOIN usuarios u ON a.cliente_id = u.id WHERE a.id = ? AND a.creador_id = ?";
if ($stmt_load = $conn->prepare($sql_load)) {
    $stmt_load->bind_param("ii", $auditoria_id, $auditor_id);
    $stmt_load->execute();
    $result = $stmt_load->get_result();
    if ($result->num_rows == 1) {
        $auditoria = $result->fetch_assoc();
    } else {
        $error_message = "Auditoría no encontrada o no tiene permiso para verla.";
    }
    $stmt_load->close();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && $auditoria) {
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $error_message = "Error de seguridad.";
    } else {
        $guia_seleccionada = trim($_POST['guia_accesibilidad']);
        $nivel = isset($_POST['nivel_conformidad']) ? trim($_POST['nivel_conformidad']) : '';
        $normativa_version = isset($_POST['normativa_version']) ? trim($_POST['normativa_version']) : '';
        $guiasSinNivel = ['COGA', 'UAAG', 'WAI-ARIA'];
        $guia_final = $guia_seleccionada;

        if ($guia_seleccionada === 'Otra') {
            $guia_final = trim($_POST['otra_normativa_especificar']);
            $nivel = ''; // No hay nivel para 'Otra'
        } else if (in_array($guia_seleccionada, $guiasSinNivel)) {
            $nivel = ''; // No hay nivel para estas guías
        }

        $esValido = true;
        if (empty($guia_final)) {
            $esValido = false;
            $error_message = "Debe especificar una guía.";
        } else if ($guia_seleccionada !== 'Otra' && !in_array($guia_seleccionada, $guiasSinNivel) && empty($nivel)) {
            $esValido = false;
            $error_message = "Debe seleccionar un nivel de conformidad para la guía " . htmlspecialchars($guia_final);
        }

        if ($esValido) {
            $next_step_page = './gestionar_auditoria.php';
            $estado = 'En Proceso';
            
            // Obtener el estado actual de la auditoría antes de la actualización
            $old_estado_auditoria = null;
            $sql_get_old_status = "SELECT estado_auditoria FROM auditorias WHERE id = ?";
            if ($stmt_get_old = $conn->prepare($sql_get_old_status)) {
                $stmt_get_old->bind_param("i", $auditoria_id);
                $stmt_get_old->execute();
                $stmt_get_old->bind_result($old_estado_auditoria);
                $stmt_get_old->fetch();
                $stmt_get_old->close();
            }

            $sql_update = "UPDATE auditorias SET normativa = ?, nivel_conformidad = ?, normativa_version = ?, estado = ?, estado_auditoria = ?, next_step_page = ? WHERE id = ?";
            if ($stmt_update = $conn->prepare($sql_update)) {
                $stmt_update->bind_param("ssssssi", $guia_final, $nivel, $normativa_version, $estado, $estado, $next_step_page, $auditoria_id);
                if ($stmt_update->execute()) {
                    // Insertar en el historial de estado si el estado ha cambiado
                    if ($old_estado_auditoria !== $estado) {
                        $sql_insert_history = "INSERT INTO auditoria_historial_estado (auditoria_id, estado_anterior, estado_nuevo, usuario_id) VALUES (?, ?, ?, ?)";
                        if ($stmt_history = $conn->prepare($sql_insert_history)) {
                            $stmt_history->bind_param("issi", $auditoria_id, $old_estado_auditoria, $estado, $auditor_id);
                            $stmt_history->execute();
                            $stmt_history->close();
                        }
                    }
                    header("Location: gestionar_auditoria.php?id=" . $auditoria_id . "&status=configured");
                    exit();
                }
                $stmt_update->close();
            }
            $error_message = "Error al guardar la configuración final.";
        }
    }
}

$conn->close();

// Lógica para el label y placeholder dinámico
$label_elemento = 'Elemento';
$placeholder_elemento = 'Describa el elemento';
$tipo_elemento_val = 'Sección';
if ($auditoria) {
    switch ($auditoria['tipo_auditoria']) {
        case 'Web':
            $label_elemento = 'URL de la Página';
            $placeholder_elemento = 'https://ejemplo.com/contacto';
            $tipo_elemento_val = 'URL';
            break;
        case 'Aplicacion':
            $label_elemento = 'Nombre de la Pantalla o Flujo';
            $placeholder_elemento = 'Ej: Pantalla de perfil de usuario';
            $tipo_elemento_val = 'Pantalla';
            break;
        case 'Documental':
            $label_elemento = 'Sección o Número de Página';
            $placeholder_elemento = 'Ej: Capítulo 3, Página 12';
            $tipo_elemento_val = 'Sección';
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurar Plan de Pruebas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <?php if ($error_message): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
                    <a href="ver_auditorias.php" class="btn btn-secondary">Volver</a>
                <?php elseif ($auditoria): ?>
                    <div class="card shadow-sm">
                        <div class="card-header">
                            <h2 class="mb-0">Configurar Plan de Pruebas: <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></h2>
                        </div>
                        <div class="card-body">
                            <form action="configurar_auditoria.php?id=<?php echo $auditoria_id; ?>" method="post" id="form-configuracion-final">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                                <div class="p-3 border rounded mb-4">
                                    <h4><i class="fas fa-file-contract"></i> Paso 1: Seleccionar Guía y Nivel</h4>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="guia_accesibilidad" class="form-label">Guía de Accesibilidad <span class="text-danger">*</span></label>
                                            <select class="form-select" id="guia_accesibilidad" name="guia_accesibilidad" required>
                                                <option value="">Seleccione una...</option>
                                                <option value="WCAG" <?php echo ($auditoria['normativa'] == 'WCAG') ? 'selected' : ''; ?>>WCAG</option>
                                                <option value="ATAG" <?php echo ($auditoria['normativa'] == 'ATAG') ? 'selected' : ''; ?>>ATAG</option>
                                                <option value="COGA" <?php echo ($auditoria['normativa'] == 'COGA') ? 'selected' : ''; ?>>COGA</option>
                                                <option value="UAAG" <?php echo ($auditoria['normativa'] == 'UAAG') ? 'selected' : ''; ?>>UAAG</option>
                                                <option value="WAI-ARIA" <?php echo ($auditoria['normativa'] == 'WAI-ARIA') ? 'selected' : ''; ?>>WAI-ARIA</option>
                                                <option value="Otra" <?php echo ($auditoria['normativa'] && !in_array($auditoria['normativa'], ['WCAG', 'ATAG', 'COGA', 'UAAG', 'WAI-ARIA'])) ? 'selected' : ''; ?>>Otra</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3" id="version-normativa-container" style="display: none;">
                                            <label for="normativa_version" class="form-label">Versión de la Normativa <span class="text-danger">*</span></label>
                                            <select class="form-select" id="normativa_version" name="normativa_version">
                                                <option value="">Seleccione versión...</option>
                                                <option value="2.0" <?php echo ($auditoria['normativa_version'] == '2.0') ? 'selected' : ''; ?>>2.0</option>
                                                <option value="2.1" <?php echo ($auditoria['normativa_version'] == '2.1') ? 'selected' : ''; ?>>2.1</option>
                                                <option value="2.2" <?php echo ($auditoria['normativa_version'] == '2.2') ? 'selected' : ''; ?>>2.2</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3" id="nivel-conformidad-container" style="display: none;">
                                            <label for="nivel_conformidad" class="form-label">Nivel de Conformidad <span class="text-danger">*</span></label>
                                            <select class="form-select" id="nivel_conformidad" name="nivel_conformidad">
                                                <option value="">Seleccione nivel...</option>
                                                <option value="A" <?php echo ($auditoria['nivel_conformidad'] == 'A') ? 'selected' : ''; ?>>A</option>
                                                <option value="AA" <?php echo ($auditoria['nivel_conformidad'] == 'AA') ? 'selected' : ''; ?>>AA</option>
                                                <option value="AAA" <?php echo ($auditoria['nivel_conformidad'] == 'AAA') ? 'selected' : ''; ?>>AAA</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="mb-3" id="otra-normativa-input" style="display: none;">
                                        <label for="otra_normativa_especificar" class="form-label">Especificar Guía</label>
                                        <input type="text" class="form-control" id="otra_normativa_especificar" name="otra_normativa_especificar" placeholder="Ej: ISO 9241-110" value="<?php echo ($auditoria['normativa'] && !in_array($auditoria['normativa'], ['WCAG', 'ATAG', 'COGA', 'UAAG', 'WAI-ARIA'])) ? htmlspecialchars($auditoria['normativa']) : ''; ?>">
                                    </div>
                                </div>

                                <!-- PASO 2: MUESTRA -->
                                <div class="p-3 border rounded mb-4">
                                    <h4><i class="fas fa-vials"></i> Paso 2: Definir la Muestra a Auditar</h4>
                                    <p class="form-text">Añada los elementos específicos (páginas, pantallas, etc.) que formarán parte del alcance de esta auditoría.</p>
                                    
                                    <div id="form-add-item" class="row g-3 align-items-end mb-3">
                                        <div class="col-md-6">
                                            <label for="descripcion_elemento" class="form-label"><?php echo $label_elemento; ?></label>
                                            <input type="text" class="form-control" id="descripcion_elemento" placeholder="<?php echo $placeholder_elemento; ?>">
                                            <input type="hidden" id="tipo_elemento" value="<?php echo $tipo_elemento_val; ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="notas_elemento" class="form-label">Notas (Opcional)</label>
                                            <input type="text" class="form-control" id="notas_elemento" placeholder="Ej: Formulario de contacto complejo">
                                        </div>
                                        <div class="col-md-2">
                                            <button type="button" id="btn-add-item" class="btn btn-success w-100">Añadir</button>
                                        </div>
                                    </div>

                                    <h5>Muestra Actual</h5>
                                    <div id="muestra-container" class="table-responsive">
                                        <p id="muestra-loading" class="text-center">Cargando muestra...</p>
                                    </div>
                                </div>

                                <!-- FINALIZAR -->
                                <div class="d-grid gap-2 mt-4">
                                    <button type="submit" class="btn btn-primary btn-lg">Finalizar Configuración y Empezar Auditoría</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    console.log('Script de configurar_auditoria.php cargado.'); // Debugging inicial
    document.addEventListener('DOMContentLoaded', function() {
        const auditoriaId = <?php echo $auditoria_id; ?>;
        const btnAddItem = document.getElementById('btn-add-item');
        const muestraContainer = document.getElementById('muestra-container');
        const loadingEl = document.getElementById('muestra-loading');
        const guiaSelect = document.getElementById('guia_accesibilidad');
        const nivelConformidadContainer = document.getElementById('nivel-conformidad-container');
        const nivelConformidadSelect = document.getElementById('nivel_conformidad');
        const versionNormativaContainer = document.getElementById('version-normativa-container');
        const versionNormativaSelect = document.getElementById('normativa_version');
        const otraNormativaInputDiv = document.getElementById('otra-normativa-input');
        const otraNormativaEspecificar = document.getElementById('otra_normativa_especificar');

        function toggleInputs() {
            const selectedGuia = guiaSelect.value;
            const guiasConNivel = ['WCAG', 'ATAG'];

            // Reset visibility and required attributes for all dynamic fields
            nivelConformidadContainer.style.display = 'none';
            nivelConformidadSelect.removeAttribute('required');
            versionNormativaContainer.style.display = 'none';
            versionNormativaSelect.removeAttribute('required');
            otraNormativaInputDiv.style.display = 'none';
            otraNormativaEspecificar.removeAttribute('required');

            if (selectedGuia === 'Otra') {
                otraNormativaInputDiv.style.display = 'block';
                otraNormativaEspecificar.setAttribute('required', 'required');
            } else if (selectedGuia === 'WCAG') {
                versionNormativaContainer.style.display = 'block';
                versionNormativaSelect.setAttribute('required', 'required');
                nivelConformidadContainer.style.display = 'block';
                nivelConformidadSelect.setAttribute('required', 'required');
            } else if (guiasConNivel.includes(selectedGuia)) {
                nivelConformidadContainer.style.display = 'block';
                nivelConformidadSelect.setAttribute('required', 'required');
            }
        }

        guiaSelect.addEventListener('change', toggleInputs);
        toggleInputs(); // Call on load

        async function fetchMuestra() {
            try {
                const response = await fetch(`ajax_configuracion_auditoria.php?action=get_items&auditoria_id=${auditoriaId}`);
                const result = await response.json();
                console.log('Datos de la muestra:', result); // Debugging
                loadingEl.style.display = 'none';
                if (result.success) {
                    renderMuestra(result.data);
                } else {
                    muestraContainer.innerHTML = `<div class="alert alert-warning">${result.message}</div>`;
                }
            } catch (error) {
                muestraContainer.innerHTML = `<div class="alert alert-danger">Error de conexión al cargar la muestra.</div>`;
            }
        }

        function renderMuestra(items) {
            if (items.length === 0) {
                muestraContainer.innerHTML = '<div class="alert alert-info">Aún no se han añadido elementos a la muestra.</div>';
                return;
            }
            let html = '<table class="table table-striped table-bordered"><thead><tr><th>Elemento</th><th>Notas</th><th>Acciones</th></tr></thead><tbody>';
            items.forEach(item => {
                html += `
                    <tr id="item-${item.id}">
                        <td>${escapeHTML(item.descripcion_elemento)}</td>
                        <td>${escapeHTML(item.notas || '')}</td>
                        <td><button type="button" class="btn btn-danger btn-sm btn-delete-item" data-item-id="${item.id}"><i class="fas fa-trash"></i></button></td>
                    </tr>`;
            });
            html += '</tbody></table>';
            muestraContainer.innerHTML = html;
        }

        btnAddItem.addEventListener('click', async function() {
            const descEl = document.getElementById('descripcion_elemento');
            const tipoEl = document.getElementById('tipo_elemento');
            const notasEl = document.getElementById('notas_elemento');

            if (!descEl.value.trim()) {
                alert('La descripción del elemento no puede estar vacía.');
                return;
            }

            const response = await fetch('ajax_configuracion_auditoria.php?action=add_item', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    auditoria_id: auditoriaId,
                    tipo_elemento: tipoEl.value,
                    descripcion_elemento: descEl.value,
                    notas: notasEl.value
                })
            });
            const result = await response.json();
            console.log('Respuesta de add_item:', result); // Debugging
            if (result.success) {
                descEl.value = '';
                notasEl.value = '';
                await fetchMuestra(); // Asegurarse de que se espere la recarga
            } else {
                alert(`Error: ${result.message}`);
            }
        });

        // Añadir funcionalidad de teclado para los campos de entrada
        const descEl = document.getElementById('descripcion_elemento');
        const notasEl = document.getElementById('notas_elemento');

        function handleAddItemKeydown(event) {
            if (event.key === 'Enter') {
                event.preventDefault(); // Prevenir el comportamiento por defecto (ej. envío de formulario)
                btnAddItem.click(); // Simular un clic en el botón Añadir
            }
        }

        descEl.addEventListener('keydown', handleAddItemKeydown);
        notasEl.addEventListener('keydown', handleAddItemKeydown);

        muestraContainer.addEventListener('click', async function(e) {
            if (e.target.closest('.btn-delete-item')) {
                const button = e.target.closest('.btn-delete-item');
                const itemId = button.dataset.itemId;
                if (!confirm('¿Está seguro de que desea eliminar este elemento de la muestra?')) return;

                const response = await fetch('ajax_configuracion_auditoria.php?action=delete_item', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ auditoria_id: auditoriaId, item_id: itemId })
                });
                const result = await response.json();
                if (result.success) {
                    document.getElementById(`item-${itemId}`).remove();
                } else {
                    alert(`Error: ${result.message}`);
                }
            }
        });

        function escapeHTML(str) {
            return str.replace(/[&<>"'/]/g, function (s) {
                var entityMap = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;', '/': '&#x2F;' };
                return entityMap[s];
            });
        }

        fetchMuestra();
    });
    </script>
</body>
</html>