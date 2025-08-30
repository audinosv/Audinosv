<?php
// No session start here as it's a public page, unless specific public session data is needed.
// For now, assume it's purely static or fetches public data.
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AudinOSV - Gestión de Auditorías de Accesibilidad</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header.php'); ?>

    <main id="main-content" class="my-5">
        <!-- Hero Section -->
        <section class="jumbotron text-center bg-light p-5 rounded mb-5">
            <div class="container">
                <h1 class="jumbotron-heading">Audinosv: Simplifica tus Auditorías de Accesibilidad</h1>
                <p class="lead text-muted">La plataforma integral para auditores y empresas que buscan gestionar y mejorar la accesibilidad digital de sus productos y servicios.</p>
                <p>
                    <a href="login.php" class="btn btn-primary my-2 me-2">Iniciar Sesión</a>
                    <a href="register.php" class="btn btn-secondary my-2">Registrarse como auditor</a>
                </p>
            </div>
        </section>

        <!-- Features Section -->
        <section class="container mb-5">
            <div class="row">
                <div class="col-md-4">
                    <div class="card mb-4 shadow-sm">
                        <div class="card-body text-center">
                            <i class="fas fa-clipboard-check fa-4x mb-3 text-primary"></i>
                            <h5 class="card-title">Gestión Centralizada</h5>
                            <p class="card-text">Organiza todas tus auditorías en un solo lugar, desde la planificación hasta el informe final.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card mb-4 shadow-sm">
                        <div class="card-body text-center">
                            <i class="fas fa-chart-line fa-4x mb-3 text-success"></i>
                            <h5 class="card-title">Seguimiento de Progreso</h5>
                            <p class="card-text">Visualiza el avance de cada auditoría y el nivel de conformidad con las normativas.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card mb-4 shadow-sm">
                        <div class="card-body text-center">
                            <i class="fas fa-bug fa-4x mb-3 text-danger"></i>
                            <h5 class="card-title">Gestión de No Conformidades</h5>
                            <p class="card-text">Registra y gestiona hallazgos y no conformidades de manera eficiente.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Call to Action Section -->
        <section class="text-center bg-info text-dark p-5 rounded">
            <div class="container">
                <h2>¿Necesitas una Auditoría de Accesibilidad?</h2>
                <p class="lead">Contáctanos para solicitar un presupuesto personalizado y asegura la accesibilidad de tus plataformas.</p>
                <a href="solicitar_presupuesto.php" class="btn btn-light btn-lg">Solicitar Presupuesto</a>
            </div>
        </section>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>