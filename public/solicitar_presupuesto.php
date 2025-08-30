<?php
require_once '../config/database.php';
require_once '../includes/csrf.php';

$error_message = '';
$success_message = '';
$csrf_token = generateCsrfToken();

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $error_message = "Error de seguridad: Token CSRF inválido.";
    } else {
        // Get and sanitize form data
        $nombre = htmlspecialchars(trim($_POST["nombre"]));
        $email = filter_var(trim($_POST["email"]), FILTER_SANITIZE_EMAIL);
        $tipo_auditoria = htmlspecialchars(trim($_POST["tipo_auditoria"]));
        $mensaje = htmlspecialchars(trim($_POST["mensaje"]));

        // Validations
        if (empty($nombre) || empty($email) || empty($tipo_auditoria)) {
            $error_message = "Por favor, complete todos los campos obligatorios.";
        } elseif (strlen($nombre) > 100) {
            $error_message = "El nombre es demasiado largo.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "El formato del email no es válido.";
        } elseif (strlen($email) > 100) {
            $error_message = "El email es demasiado largo.";
        } elseif (strlen($tipo_auditoria) > 100) {
            $error_message = "El tipo de auditoría es demasiado largo.";
        } elseif (strlen($mensaje) > 1000) {
            $error_message = "El mensaje es demasiado largo.";
        }

        // Validate allowed audit types
        $allowed_types = ['Web', 'Documental', 'Aplicacion']; // Changed to match options in HTML
        if (!in_array($tipo_auditoria, $allowed_types)) {
            $error_message = "Tipo de auditoría no válido.";
        }

        if (empty($error_message)) {
            // Prepare SQL query to insert data
            $sql = "INSERT INTO presupuestos (nombre, email, tipo_auditoria, mensaje) VALUES (?, ?, ?, ?)";

            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("ssss", $nombre, $email, $tipo_auditoria, $mensaje);

                if ($stmt->execute()) {
                    $success_message = "¡Su solicitud de presupuesto ha sido enviada con éxito! Nos pondremos en contacto con usted pronto.";
                    // Clear form fields after successful submission
                    $nombre = '';
                    $email = '';
                    $tipo_auditoria = '';
                    $mensaje = '';
                } else {
                    $error_message = "Error al enviar su solicitud. Por favor, inténtelo de nuevo más tarde.";
                }
                $stmt->close();
            } else {
                $error_message = "Error interno del servidor. Por favor, inténtelo de nuevo más tarde.";
            }
        }
    }
    $conn->close();
}

// Check for messages from URL parameters (e.g., from index.php redirects)
if (isset($_GET['status']) && $_GET['status'] == 'success') {
    $success_message = "¡Su solicitud de presupuesto ha sido enviada con éxito! Nos pondremos en contacto con usted pronto.";
} elseif (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'csrf_invalid':
            $error_message = "Error de seguridad: Token CSRF inválido.";
            break;
        case 'empty_fields':
            $error_message = "Por favor, complete todos los campos obligados.";
            break;
        case 'invalid_email':
            $error_message = "El formato del email no es válido.";
            break;
        case 'db_insert_failed':
            $error_message = "Error al guardar la solicitud en la base de datos.";
            break;
        default:
            $error_message = "Ha ocurrido un error inesperado.";
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitar Presupuesto - AudinOSV</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header.php'); ?>

    <main id="main-content" class="my-5">
        <div class="row justify-content-center">
            <div class="col-custom-width">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <h2 class="mb-0">Solicitar Presupuesto</h2>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($success_message)): ?>
                            <div class="alert alert-success" role="alert">
                                <?php echo htmlspecialchars($success_message); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($error_message)): ?>
                            <div class="alert alert-danger" role="alert">
                                <?php echo htmlspecialchars($error_message); ?>
                            </div>
                        <?php endif; ?>

                        <form action="solicitar_presupuesto.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            
                            <div class="mb-3">
                                <label for="nombre" class="form-label">Nombre Completo <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nombre" name="nombre" value="<?php echo htmlspecialchars($nombre ?? ''); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Correo Electrónico <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="tipo_auditoria" class="form-label">Tipo de Auditoría Interesada <span class="text-danger">*</span></label>
                                <select class="form-select" id="tipo_auditoria" name="tipo_auditoria" required>
                                    <option value="">Seleccione una opción</option>
                                    <option value="Web" <?php echo (isset($tipo_auditoria) && $tipo_auditoria == 'Web') ? 'selected' : ''; ?>>Auditoría Web</option>
                                    <option value="Documental" <?php echo (isset($tipo_auditoria) && $tipo_auditoria == 'Documental') ? 'selected' : ''; ?>>Auditoría Documental</option>
                                    <option value="Aplicacion" <?php echo (isset($tipo_auditoria) && $tipo_auditoria == 'Aplicacion') ? 'selected' : ''; ?>>Auditoría de Aplicación Móvil</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="mensaje" class="form-label">Mensaje / Detalles Adicionales</label>
                                <textarea class="form-control" id="mensaje" name="mensaje" rows="5"><?php echo htmlspecialchars($mensaje ?? ''); ?></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">Enviar Solicitud</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>