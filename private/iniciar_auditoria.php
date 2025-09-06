<?php
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: no-referrer-when-downgrade");

session_start();
require_once '../config/database.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["rol"] !== 'auditor') {
    header("location: ../public/login.php");
    exit;
}

$user_rol = $_SESSION['rol']; // Definir $user_rol para header_private.php

$auditor_id = $_SESSION['user_id'];
$error_message = '';
$success_message = '';

$is_modification = isset($_GET['action']) && $_GET['action'] === 'modify_agreement';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("location: ver_auditorias.php");
    exit;
}

$auditoria_id = (int)$_GET['id'];

// Cargar datos de la auditoría
$sql_load = "SELECT * FROM auditorias WHERE id = ? AND creador_id = ?";
if ($stmt_load = $conn->prepare($sql_load)) {
    $stmt_load->bind_param("ii", $auditoria_id, $auditor_id);
    $stmt_load->execute();
    $result = $stmt_load->get_result();
    if ($result->num_rows == 1) {
        $auditoria = $result->fetch_assoc();
    } else {
        die("Auditoría no encontrada o no tiene permiso para acceder a ella.");
    }
    $stmt_load->close();
} else {
    die("Error al cargar la auditoría.");
}

// Check if page descriptions exist for this audit
$has_page_descriptions = false;
$sql_check_descriptions = "SELECT COUNT(*) FROM auditoria_paginas_descripcion WHERE auditoria_id = ?";
if ($stmt_check_descriptions = $conn->prepare($sql_check_descriptions)) {
    $stmt_check_descriptions->bind_param("i", $auditoria_id);
    $stmt_check_descriptions->execute();
    $stmt_check_descriptions->bind_result($count);
    $stmt_check_descriptions->fetch();
    if ($count > 0) {
        $has_page_descriptions = true;
    }
    $stmt_check_descriptions->close();
}

// Procesar el formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn->begin_transaction();
    try {
        // 1. Actualizar la tabla auditorias
        $entorno_navegador = $_POST['entorno_navegador'] ?? NULL;
        $entorno_editor = $_POST['entorno_editor'] ?? NULL;
        $entorno_dispositivo_app = $_POST['entorno_dispositivo_app'] ?? NULL;
        $entorno_nombre_navegador_editor = $_POST['entorno_nombre_navegador_editor'] ?? NULL;
        $entorno_version_navegador_editor = $_POST['entorno_version_navegador_editor'] ?? NULL;
        $entorno_detalles_pantalla = $_POST['entorno_detalles_pantalla'] ?? NULL;

        $alcance_estandar = $_POST['alcance_estandar'] ?? NULL;
        $alcance_version = $_POST['alcance_version'] ?? NULL;
        $alcance_nivel_conformidad = $_POST['alcance_nivel_conformidad'] ?? NULL;
        $alcance_normativas = $_POST['alcance_normativas'] ?? NULL;
        $alcance_tipo_analisis = isset($_POST['alcance_tipo_analisis']) ? json_encode($_POST['alcance_tipo_analisis']) : '[]';

        $documentacion_entregable = isset($_POST['documentacion_entregable']) ? json_encode($_POST['documentacion_entregable']) : '[]';

        $cronologia_inicio = $_POST['cronologia_inicio'] ?? NULL;
        $cronologia_entrega_provisional = $_POST['cronologia_entrega_provisional'] ?? NULL;
        $cronologia_entrega_definitiva = $_POST['cronologia_entrega_definitiva'] ?? NULL;

        // Determinar el nuevo estado del acuerdo
        $nuevo_acuerdo_estado = $is_modification ? 'modificado' : 'pendiente';

        $sql_update_auditoria = "UPDATE auditorias SET 
            entorno_navegador = ?, entorno_editor = ?, entorno_dispositivo_app = ?, entorno_nombre_navegador_editor = ?, entorno_version_navegador_editor = ?, entorno_detalles_pantalla = ?, 
            alcance_estandar = ?, alcance_version = ?, alcance_nivel_conformidad_adicional = ?, alcance_normativas = ?, alcance_tipo_analisis = ?, 
            documentacion_entregable = ?, cronologia_inicio = ?, cronologia_entrega_provisional = ?, cronologia_entrega_definitiva = ?,
            acuerdo_estado = ? -- Actualizar estado del acuerdo
            WHERE id = ? AND creador_id = ?";
        
        $stmt_update = $conn->prepare($sql_update_auditoria);
        $stmt_update->bind_param(
            "ssssssssssssssssii", 
            $entorno_navegador, $entorno_editor, $entorno_dispositivo_app, $entorno_nombre_navegador_editor, $entorno_version_navegador_editor, $entorno_detalles_pantalla,
            $alcance_estandar, $alcance_version, $alcance_nivel_conformidad, $alcance_normativas, $alcance_tipo_analisis,
            $documentacion_entregable, $cronologia_inicio, $cronologia_entrega_provisional, $cronologia_entrega_definitiva,
            $nuevo_acuerdo_estado, // Bindeamos el nuevo estado
            $auditoria_id, $auditor_id
        );
        $stmt_update->execute();

        // 2. Guardar tecnologías de asistencia
        // Primero, eliminar las existentes para esta auditoría
        $sql_delete_tecnologias = "DELETE FROM auditoria_entorno_tecnologia WHERE auditoria_id = ?";
        $stmt_delete_tecnologias = $conn->prepare($sql_delete_tecnologias);
        $stmt_delete_tecnologias->bind_param("i", $auditoria_id);
        $stmt_delete_tecnologias->execute();

        if (isset($_POST['tecnologia_tipo'])) {
            $sql_insert_tecnologia = "INSERT INTO auditoria_entorno_tecnologia (auditoria_id, tipo_tecnologia, nombre_tecnologia, version_tecnologia) VALUES (?, ?, ?, ?)";
            $stmt_insert_tecnologia = $conn->prepare($sql_insert_tecnologia);
            foreach ($_POST['tecnologia_tipo'] as $key => $tipo) {
                $nombre = $_POST['tecnologia_nombre'][$key] ?? NULL;
                $version = $_POST['tecnologia_version'][$key] ?? NULL;
                if ($tipo === 'Otra') {
                    $tipo = $_POST['tecnologia_especificar'][$key] ?? 'Otra (no especificado)';
                }
                $stmt_insert_tecnologia->bind_param("isss", $auditoria_id, $tipo, $nombre, $version);
                $stmt_insert_tecnologia->execute();
            }
        }

        // 3. Guardar dispositivos
        // Primero, eliminar los existentes para esta auditoría
        $sql_delete_dispositivos = "DELETE FROM auditoria_entorno_dispositivos WHERE auditoria_id = ?";
        $stmt_delete_dispositivos = $conn->prepare($sql_delete_dispositivos);
        $stmt_delete_dispositivos->bind_param("i", $auditoria_id);
        $stmt_delete_dispositivos->execute();

        if (isset($_POST['dispositivo_tipo'])) {
            $sql_insert_dispositivo = "INSERT INTO auditoria_entorno_dispositivos (auditoria_id, tipo_dispositivo, sistema_operativo, version_so) VALUES (?, ?, ?, ?)";
            $stmt_insert_dispositivo = $conn->prepare($sql_insert_dispositivo);
            foreach ($_POST['dispositivo_tipo'] as $key => $tipo) {
                $so = $_POST['dispositivo_so'][$key] ?? NULL;
                $version_so = $_POST['dispositivo_version_so'][$key] ?? NULL;
                $stmt_insert_dispositivo->bind_param("isss", $auditoria_id, $tipo, $so, $version_so);
                $stmt_insert_dispositivo->execute();
            }
        }

        // 4. Registrar en el historial del acuerdo
        $historial_decision = $is_modification ? 'modificado' : 'creado';
        $historial_comentario = $is_modification ? 'El auditor ha modificado el acuerdo y lo ha enviado para su revisión.' : 'El auditor ha creado el acuerdo inicial y lo ha enviado para su revisión.';
        $sql_historial = "INSERT INTO auditoria_acuerdo_historial (auditoria_id, usuario_id, decision, comentarios) VALUES (?, ?, ?, ?)";
        $stmt_historial = $conn->prepare($sql_historial);
        $stmt_historial->bind_param("iiss", $auditoria_id, $auditor_id, $historial_decision, $historial_comentario);
        $stmt_historial->execute();

        // 5. Enviar notificación al cliente
        $mensaje_notificacion = $is_modification ? 
            "Se ha modificado el acuerdo de auditoría para '{$auditoria['nombre_proyecto']}'. Por favor, revíselo y tome una decisión."
            : "El acuerdo de auditoría para '{$auditoria['nombre_proyecto']}' está listo para su revisión. Por favor, acceda para aceptarlo o rechazarlo.";
        $sql_mensaje = "INSERT INTO mensajes_auditoria (auditoria_id, remitente_id, mensaje) VALUES (?, ?, ?)";
        $stmt_mensaje = $conn->prepare($sql_mensaje);
        $stmt_mensaje->bind_param("iis", $auditoria_id, $auditor_id, $mensaje_notificacion);
        $stmt_mensaje->execute();
        $stmt_mensaje->close();

        // 6. Crear notificación para el cliente
        $cliente_id = $auditoria['cliente_id'];
        $notificacion_mensaje_cliente = $is_modification ? 
            "El acuerdo para '{$auditoria['nombre_proyecto']}' ha sido modificado y requiere su revisión."
            : "Tiene un nuevo acuerdo de auditoría para '{$auditoria['nombre_proyecto']}' pendiente de revisión.";
        $notificacion_enlace_cliente = "/audinosv/private/cliente_revisar_acuerdo.php?id={$auditoria_id}&notif_id=";
        $sql_notif_cliente = "INSERT INTO notificaciones (usuario_id, auditoria_id, mensaje, enlace) VALUES (?, ?, ?, ?)";
        $stmt_notif_cliente = $conn->prepare($sql_notif_cliente);
        $stmt_notif_cliente->bind_param("iiss", $cliente_id, $auditoria_id, $notificacion_mensaje_cliente, $notificacion_enlace_cliente);
        $stmt_notif_cliente->execute();
        $notif_id_cliente = $stmt_notif_cliente->insert_id;

        // Actualizar el enlace con el ID de la notificación
        $notificacion_enlace_final_cliente = $notificacion_enlace_cliente . $notif_id_cliente;
        $sql_update_enlace_cliente = "UPDATE notificaciones SET enlace = ? WHERE id = ?";
        $stmt_update_enlace_cliente = $conn->prepare($sql_update_enlace_cliente);
        $stmt_update_enlace_cliente->bind_param("si", $notificacion_enlace_final_cliente, $notif_id_cliente);
        $stmt_update_enlace_cliente->execute();
        $stmt_update_enlace_cliente->close();

        $conn->commit();
        $success_message = "Configuración de auditoría guardada y enviada al cliente para su revisión.";

    } catch (Exception $e) {
        $conn->rollback();
        $error_message = "Error al guardar la configuración: " . $e->getMessage();
    }

    // Redirigir después de procesar el formulario
    header("location: ver_auditorias.php?status=agreement_sent");
    exit;
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Configuración de Auditoría</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <h2>Configuración de la Auditoría: <?php echo htmlspecialchars($auditoria['nombre_proyecto']); ?></h2>
        <p>Rellene los siguientes campos para establecer el marco de la auditoría.</p>

        <form action="iniciar_auditoria.php?id=<?php echo $auditoria_id; ?>" method="post" id="form-configuracion-auditoria">
            
            <!-- Objetivo y Entorno de la auditoría -->
            <fieldset class="mb-4 p-3 border rounded">
                <legend class="w-auto px-2">Objetivo y Entorno de la Auditoría</legend>
                
                <div class="mb-3">
                    <label class="form-label">Activo a Auditar:</label>
                    <p class="form-control-plaintext"><strong><?php echo htmlspecialchars($auditoria['tipo_auditoria']); ?>:</strong> <?php echo htmlspecialchars($auditoria['url_objetivo'] ?: $auditoria['nombre_artefacto']); ?></p>
                </div>
                <div class="mb-3">
                    <a href="auditoria_descripcion_paginas.php?id=<?php echo $auditoria_id; ?>" class="btn btn-info"><i class="fas fa-cog"></i> Configuración páginas</a>
                </div>

                <!-- Campos condicionales basados en el tipo de auditoría -->
                <?php if ($auditoria['tipo_auditoria'] === 'web'): ?>
                <div class="mb-3">
                    <label for="entorno_navegador" class="form-label">Navegador Web</label>
                    <input type="text" class="form-control" id="entorno_navegador" name="entorno_navegador">
                </div>
                <?php elseif ($auditoria['tipo_auditoria'] === 'documento'): ?>
                <div class="mb-3">
                    <label for="entorno_editor" class="form-label">Editor</label>
                    <input type="text" class="form-control" id="entorno_editor" name="entorno_editor">
                </div>
                <?php elseif ($auditoria['tipo_auditoria'] === 'aplicacion'): ?>
                <div class="mb-3">
                    <label for="entorno_dispositivo_app" class="form-label">Dispositivo</label>
                    <input type="text" class="form-control" id="entorno_dispositivo_app" name="entorno_dispositivo_app">
                </div>
                <?php endif; ?>

                <div class="mb-3">
                    <label for="entorno_nombre_navegador_editor" class="form-label">Nombre del Navegador/Editor</label>
                    <input type="text" class="form-control" id="entorno_nombre_navegador_editor" name="entorno_nombre_navegador_editor" value="<?php echo htmlspecialchars($auditoria['entorno_nombre_navegador_editor'] ?? ''); ?>">
                </div>
                <div class="mb-3">
                    <label for="entorno_version_navegador_editor" class="form-label">Versión del Navegador/Editor</label>
                    <input type="text" class="form-control" id="entorno_version_navegador_editor" name="entorno_version_navegador_editor" value="<?php echo htmlspecialchars($auditoria['entorno_version_navegador_editor'] ?? ''); ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Tecnología de Asistencia Utilizada</label>
                    <div id="tecnologias-asistencia-container"></div>
                    <button type="button" class="btn btn-sm btn-outline-primary mt-2" id="add-tecnologia">Añadir Tecnología</button>
                </div>

                <div class="mb-3">
                    <label class="form-label">Tipo de Dispositivo</label>
                    <div id="tipos-dispositivo-container"></div>
                    <button type="button" class="btn btn-sm btn-outline-primary mt-2" id="add-dispositivo">Añadir Dispositivo</button>
                </div>

                <div class="mb-3">
                    <label for="entorno_detalles_pantalla" class="form-label">Detalles de la Pantalla</label>
                    <textarea class="form-control" id="entorno_detalles_pantalla" name="entorno_detalles_pantalla" rows="3"></textarea>
                </div>
            </fieldset>

            <?php if ($has_page_descriptions): ?>
            <!-- Alcance de la auditoría -->
            <fieldset class="mb-4 p-3 border rounded">
                <legend class="w-auto px-2">Alcance de la Auditoría</legend>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="alcance_estandar" class="form-label">Estándar</label>
                        <select class="form-select" id="alcance_estandar" name="alcance_estandar">
                            <option value="WCAG">WCAG</option>
                            <option value="COGA">COGA</option>
                            <option value="ATAG">ATAG</option>
                            <option value="UAAG">UAAG</option>
                            <option value="WAI-ARIA">WAI-ARIA</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="alcance_version" class="form-label">Versión</label>
                        <input type="text" class="form-control" id="alcance_version" name="alcance_version">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="alcance_nivel_conformidad" class="form-label">Nivel de Conformidad</label>
                        <select class="form-select" id="alcance_nivel_conformidad" name="alcance_nivel_conformidad">
                            <option value="A">A</option>
                            <option value="AA">AA</option>
                            <option value="AAA">AAA</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="alcance_normativas" class="form-label">Normativa (ej. EN 301 549)</label>
                    <input type="text" class="form-control" id="alcance_normativas" name="alcance_normativas">
                </div>
                <div class="mb-3">
                    <label class="form-label">Tipo de Análisis</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="Analisis tecnico" id="analisis_tecnico" name="alcance_tipo_analisis[]">
                        <label class="form-check-label" for="analisis_tecnico">Análisis técnico</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="Evaluacion de Experiencia de Usuario" id="eval_ux" name="alcance_tipo_analisis[]">
                        <label class="form-check-label" for="eval_ux">Evaluación de Experiencia de Usuario</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="Revision de la Experiencia de Usuario" id="rev_ux" name="alcance_tipo_analisis[]">
                        <label class="form-check-label" for="rev_ux">Revisión de la Experiencia de Usuario</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="Evaluacion de Flujos clave" id="eval_flujos" name="alcance_tipo_analisis[]">
                        <label class="form-check-label" for="eval_flujos">Evaluación de Flujos clave</label>
                    </div>
                </div>
            </fieldset>

            <!-- Documentacion a entregar -->
            <fieldset class="mb-4 p-3 border rounded">
                <legend class="w-auto px-2">Documentación a Entregar</legend>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" value="VPAT" id="doc_vpat" name="documentacion_entregable[]">
                    <label class="form-check-label" for="doc_vpat">VPAT</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" value="Declaracion de Accesibilidad" id="doc_declaracion" name="documentacion_entregable[]">
                    <label class="form-check-label" for="doc_declaracion">Declaración de Accesibilidad</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" value="Informe" id="doc_informe" name="documentacion_entregable[]">
                    <label class="form-check-label" for="doc_informe">Informe</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" value="Posibles correcciones" id="doc_correcciones" name="documentacion_entregable[]">
                    <label class="form-check-label" for="doc_correcciones">Posibles correcciones</label>
                </div>
            </fieldset>

            <!-- Cronología -->
            <fieldset class="mb-4 p-3 border rounded">
                <legend class="w-auto px-2">Cronología</legend>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="cronologia_inicio" class="form-label">Fecha de Inicio</label>
                        <input type="date" class="form-control" id="cronologia_inicio" name="cronologia_inicio">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="cronologia_entrega_provisional" class="form-label">Fecha de Entrega Provisional</label>
                        <input type="date" class="form-control" id="cronologia_entrega_provisional" name="cronologia_entrega_provisional">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="cronologia_entrega_definitiva" class="form-label">Fecha de Entrega Definitiva</label>
                        <input type="date" class="form-control" id="cronologia_entrega_definitiva" name="cronologia_entrega_definitiva">
                    </div>
                </div>
            </fieldset>
            <?php else: ?>
                <div class="alert alert-warning mt-4">
                    Para continuar con la configuración de la auditoría, primero debe rellenar la "Descripción de Páginas".
                    <a href="auditoria_descripcion_paginas.php?id=<?php echo $auditoria_id; ?>" class="btn btn-warning ms-3"><i class="fas fa-cog"></i> Ir a Descripción de Páginas</a>
                </div>
            <?php endif; ?>
            <div class="d-flex justify-content-end">
                <a href="gestionar_auditoria.php?id=<?php echo $auditoria_id; ?>" class="btn btn-secondary me-2">Cancelar</a>
                <button type="submit" class="btn btn-primary"><?php echo $is_modification ? 'Guardar y Solicitar' : 'Guardar Configuración'; ?></button>
            </div>
        </form>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tecnologiasContainer = document.getElementById('tecnologias-asistencia-container');
            if (!tecnologiasContainer) {
                console.error('Error: #tecnologias-asistencia-container no encontrado!');
                return; // Detener la ejecución si el contenedor no se encuentra
            }
            const addTecnologiaBtn = document.getElementById('add-tecnologia');
            let tecnologiaCount = 0;

            function addTecnologiaField(tipo = '', nombre = '', version = '', especificar = '') {
                console.log('addTecnologiaField llamada.'); // Debugging
                const newId = tecnologiaCount++;
                const div = document.createElement('div');
                div.classList.add('row', 'mb-3', 'tecnologia-item');
                div.innerHTML = `
                    <div class="col-md-3">
                        <select class="form-select tipo-tecnologia" name="tecnologia_tipo[${newId}]" required>
                            <option value="">Seleccione tipo</option>
                            <option value="Lector de pantalla" ${tipo === 'Lector de pantalla' ? 'selected' : ''}>Lector de pantalla</option>
                            <option value="Magnificador de pantalla" ${tipo === 'Magnificador de pantalla' ? 'selected' : ''}>Magnificador de pantalla</option>
                            <option value="Otra" ${tipo === 'Otra' ? 'selected' : ''}>Otra</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="text" class="form-control nombre-tecnologia" name="tecnologia_nombre[${newId}]" placeholder="Nombre" value="${nombre}">
                    </div>
                    <div class="col-md-3">
                        <input type="text" class="form-control version-tecnologia" name="tecnologia_version[${newId}]" placeholder="Versión" value="${version}">
                    </div>
                    <div class="col-md-2 especificar-container" style="display: ${tipo === 'Otra' ? 'block' : 'none'}">
                        <input type="text" class="form-control especificar-tecnologia" name="tecnologia_especificar[${newId}]" placeholder="Especificar" value="${especificar}">
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-danger btn-sm remove-tecnologia"><i class="fas fa-trash"></i></button>
                    </div>
                `;
                console.log('Div creado:', div); // Debugging
                tecnologiasContainer.appendChild(div);
                console.log('Div añadido al contenedor.'); // Debugging

                div.querySelector('.remove-tecnologia').addEventListener('click', function() {
                    div.remove();
                });

                div.querySelector('.tipo-tecnologia').addEventListener('change', function() {
                    const especificarDiv = div.querySelector('.especificar-container');
                    if (this.value === 'Otra') {
                        especificarDiv.style.display = 'block';
                        div.querySelector('.especificar-tecnologia').setAttribute('required', 'required');
                    } else {
                        especificarDiv.style.display = 'none';
                        div.querySelector('.especificar-tecnologia').removeAttribute('required');
                    }
                });
            }

            addTecnologiaBtn.addEventListener('click', () => addTecnologiaField());

            // Dispositivos
            const dispositivosContainer = document.getElementById('tipos-dispositivo-container');
            const addDispositivoBtn = document.getElementById('add-dispositivo');
            let dispositivoCount = 0;

            function addDispositivoField(tipo = '', so = '', versionSo = '') {
                const newId = dispositivoCount++;
                const div = document.createElement('div');
                div.classList.add('row', 'mb-3', 'dispositivo-item');
                div.innerHTML = `
                    <div class="col-md-3">
                        <select class="form-select tipo-dispositivo" name="dispositivo_tipo[${newId}]" required>
                            <option value="">Seleccione tipo</option>
                            <option value="Ordenador de sobremesa" ${tipo === 'Ordenador de sobremesa' ? 'selected' : ''}>Ordenador de sobremesa</option>
                            <option value="Portatil" ${tipo === 'Portatil' ? 'selected' : ''}>Portátil</option>
                            <option value="Tablet" ${tipo === 'Tablet' ? 'selected' : ''}>Tablet</option>
                            <option value="Smartphone" ${tipo === 'Smartphone' ? 'selected' : ''}>Smartphone</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="text" class="form-control sistema-operativo" name="dispositivo_so[${newId}]" placeholder="Sistema Operativo" value="${so}">
                    </div>
                    <div class="col-md-4">
                        <input type="text" class="form-control version-so" name="dispositivo_version_so[${newId}]" placeholder="Versión SO" value="${versionSo}">
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-danger btn-sm remove-dispositivo"><i class="fas fa-trash"></i></button>
                    </div>
                `;
                dispositivosContainer.appendChild(div);

                div.querySelector('.remove-dispositivo').addEventListener('click', function() {
                    div.remove();
                });
            }

            addDispositivoBtn.addEventListener('click', () => addDispositivoField());

            // Cargar datos existentes si los hay (para edición)
            <?php if (!empty($auditoria['entorno_navegador']) || !empty($auditoria['entorno_editor']) || !empty($auditoria['entorno_dispositivo_app'])): ?>
                document.getElementById('entorno_navegador').value = "<?php echo htmlspecialchars($auditoria['entorno_navegador'] ?? ''); ?>";
                document.getElementById('entorno_editor').value = "<?php echo htmlspecialchars($auditoria['entorno_editor'] ?? ''); ?>";
                document.getElementById('entorno_dispositivo_app').value = "<?php echo htmlspecialchars($auditoria['entorno_dispositivo_app'] ?? ''); ?>";
                document.getElementById('entorno_version_navegador_editor').value = "<?php echo htmlspecialchars($auditoria['entorno_version_navegador_editor'] ?? ''); ?>";
                document.getElementById('entorno_detalles_pantalla').value = "<?php echo htmlspecialchars($auditoria['entorno_detalles_pantalla'] ?? ''); ?>";

                document.getElementById('alcance_estandar').value = "<?php echo htmlspecialchars($auditoria['alcance_estandar'] ?? ''); ?>";
                document.getElementById('alcance_version').value = "<?php echo htmlspecialchars($auditoria['alcance_version'] ?? ''); ?>";
                document.getElementById('alcance_nivel_conformidad').value = "<?php echo htmlspecialchars($auditoria['alcance_nivel_conformidad_adicional'] ?? ''); ?>";
                document.getElementById('alcance_normativas').value = "<?php echo htmlspecialchars($auditoria['alcance_normativas'] ?? ''); ?>";

                // Checkboxes de tipo de análisis
                const tipoAnalisis = JSON.parse("<?php echo addslashes($auditoria['alcance_tipo_analisis'] ?? '[]'); ?>");
                tipoAnalisis.forEach(val => {
                    const checkbox = document.querySelector(`input[name="alcance_tipo_analisis[]"][value="${val}"]`);
                    if (checkbox) checkbox.checked = true;
                });

                // Checkboxes de documentación entregable
                const documentacionEntregable = JSON.parse("<?php echo addslashes($auditoria['documentacion_entregable'] ?? '[]'); ?>");
                documentacionEntregable.forEach(val => {
                    const checkbox = document.querySelector(`input[name="documentacion_entregable[]"][value="${val}"]`);
                    if (checkbox) checkbox.checked = true;
                });

                document.getElementById('cronologia_inicio').value = "<?php echo htmlspecialchars($auditoria['cronologia_inicio'] ?? ''); ?>";
                document.getElementById('cronologia_entrega_provisional').value = "<?php echo htmlspecialchars($auditoria['cronologia_entrega_provisional'] ?? ''); ?>";
                document.getElementById('cronologia_entrega_definitiva').value = "<?php echo htmlspecialchars($auditoria['cronologia_entrega_definitiva'] ?? ''); ?>";

                // Cargar tecnologías de asistencia existentes
                fetch(`ajax_auditoria_data.php?action=get_tecnologias&auditoria_id=<?php echo $auditoria_id; ?>`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.data.length > 0) {
                            data.data.forEach(tech => {
                                addTecnologiaField(tech.tipo_tecnologia, tech.nombre_tecnologia, tech.version_tecnologia, tech.especificar_otra);
                            });
                        } else {
                            addTecnologiaField(); // Añadir un campo vacío si no hay datos
                        }
                    });
                
                // Cargar dispositivos existentes
                fetch(`ajax_auditoria_data.php?action=get_dispositivos&auditoria_id=<?php echo $auditoria_id; ?>`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.data.length > 0) {
                            data.data.forEach(dev => {
                                addDispositivoField(dev.tipo_dispositivo, dev.sistema_operativo, dev.version_so);
                            });
                        } else {
                            addDispositivoField(); // Añadir un campo vacío si no hay datos
                        }
                    });

            <?php else: ?>
                addTecnologiaField(); // Añadir un campo vacío si es una nueva configuración
                addDispositivoField(); // Añadir un campo vacío si es una nueva configuración
            <?php endif; ?>
        });
    </script>
</body>
</html>