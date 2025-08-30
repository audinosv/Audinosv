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

if (!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_GET['bloque'])) {
    header("location: ver_auditorias.php");
    exit;
}

$auditoria_id = (int)$_GET['id'];
$bloque_nombre = urldecode($_GET['bloque']);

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

require_once 'wcag_criteria.php';
$criterios_bloque = $wcag_criteria[$bloque_nombre] ?? [];

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluar Bloque: <?php echo htmlspecialchars($bloque_nombre); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/custom.css">
</head>
<body>
    <?php include('../includes/header_private.php'); ?>

    <main id="main-content" class="my-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">Evaluar Bloque: <?php echo htmlspecialchars($bloque_nombre); ?></h2>
                <a href="auditoria_bloques.php?id=<?php echo $auditoria_id; ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver a Bloques</a>
            </div>

            <?php if ($error_message): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
            <?php elseif ($auditoria): ?>
                <div class="accordion" id="accordionCriterios">
                    <?php foreach ($criterios_bloque as $punto_ref => $descripcion_completa): ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="heading-<?php echo $punto_ref; ?>">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-<?php echo $punto_ref; ?>" aria-expanded="false" aria-controls="collapse-<?php echo $punto_ref; ?>">
                                    <?php echo htmlspecialchars($punto_ref . ": " . $descripcion_completa); ?>
                                </button>
                            </h2>
                            <div id="collapse-<?php echo $punto_ref; ?>" class="accordion-collapse collapse" aria-labelledby="heading-<?php echo $punto_ref; ?>" data-bs-parent="#accordionCriterios">
                                <div class="accordion-body">
                                    <form class="form-evaluacion" data-punto-ref="<?php echo $punto_ref; ?>">
                                        <div class="btn-group mb-3" role="group" aria-label="Evaluación del punto de control">
                                            <input type="radio" class="btn-check" name="resultado-<?php echo $punto_ref; ?>" id="res-cumple-<?php echo $punto_ref; ?>" value="Cumple">
                                            <label class="btn btn-outline-success" for="res-cumple-<?php echo $punto_ref; ?>">Cumple</label>

                                            <input type="radio" class="btn-check" name="resultado-<?php echo $punto_ref; ?>" id="res-no-cumple-<?php echo $punto_ref; ?>" value="No Cumple">
                                            <label class="btn btn-outline-danger" for="res-no-cumple-<?php echo $punto_ref; ?>">No Cumple</label>

                                            <input type="radio" class="btn-check" name="resultado-<?php echo $punto_ref; ?>" id="res-no-aplica-<?php echo $punto_ref; ?>" value="No Aplica">
                                            <label class="btn btn-outline-secondary" for="res-no-aplica-<?php echo $punto_ref; ?>">No Aplica</label>
                                        </div>
                                        <div class="mb-3">
                                            <label for="observaciones-<?php echo $punto_ref; ?>" class="form-label">Observaciones</label>
                                            <textarea class="form-control" id="observaciones-<?php echo $punto_ref; ?>" name="observaciones" rows="3"></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-primary">Guardar</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const forms = document.querySelectorAll('.form-evaluacion');
        forms.forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                const puntoRef = this.dataset.puntoRef;
                const resultado = this.querySelector(`input[name="resultado-${puntoRef}"]:checked`);
                const observaciones = this.querySelector('textarea[name="observaciones"]').value;

                if (!resultado) {
                    alert('Por favor, seleccione un resultado.');
                    return;
                }

                const formData = new FormData();
                formData.append('action', 'save_evaluacion_bloque');
                formData.append('auditoria_id', <?php echo $auditoria_id; ?>);
                formData.append('bloque', '<?php echo $bloque_nombre; ?>');
                formData.append('punto_ref', puntoRef);
                formData.append('resultado', resultado.value);
                formData.append('observaciones', observaciones);

                fetch('ajax_evaluacion.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Evaluación guardada con éxito.');
                    } else {
                        alert('Error al guardar la evaluación: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Ocurrió un error al guardar la evaluación.');
                });
            });
        });
    });
    </script>
</body>
</html>
