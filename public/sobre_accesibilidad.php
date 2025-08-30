<?php
// No session start here as it's a public page, unless specific public session data is needed.
// For now, assume it's purely static or fetches public data.
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AudinOSV - Sobre Accesibilidad</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header.php'); ?>

    <main id="main-content" class="my-5">
        <section class="container">
            <h1 class="mb-4">Sobre Accesibilidad Digital</h1>
            <p>La accesibilidad digital es la práctica de diseñar y desarrollar sitios web, aplicaciones móviles y otras tecnologías digitales para que puedan ser utilizadas por personas con la más amplia gama de habilidades y discapacidades.</p>
            <p>Esto incluye a personas con discapacidades visuales, auditivas, motoras, cognitivas y neurológicas. Un diseño accesible beneficia a todos, mejorando la usabilidad para usuarios con conexiones lentas, dispositivos móviles o aquellos en situaciones donde el acceso tradicional es difícil.</p>
            
            <h2>Principios de la Accesibilidad (WCAG)</h2>
            <p>Las Pautas de Accesibilidad al Contenido Web (WCAG) son un conjunto de recomendaciones técnicas publicadas por el World Wide Web Consortium (W3C). Se basan en cuatro principios fundamentales:</p>
            
            <ul>
                <li><strong>Perceptible:</strong> La información y los componentes de la interfaz de usuario deben presentarse a los usuarios de manera que puedan percibirlos.</li>
                <li><strong>Operable:</strong> Los componentes de la interfaz de usuario y la navegación deben ser operables.</li>
                <li><strong>Comprensible:</strong> La información y el funcionamiento de la interfaz de usuario deben ser comprensibles.</li>
                <li><strong>Robusto:</strong> El contenido debe ser lo suficientemente robusto como para ser interpretado de forma fiable por una amplia variedad de agentes de usuario, incluidas las tecnologías de asistencia.</li>
            </ul>

            <h2>Beneficios de la Accesibilidad</h2>
            <ul>
                <li><strong>Mayor Alcance:</strong> Permite que más personas accedan a tu contenido y servicios.</li>
                <li><strong>Mejor SEO:</strong> Muchas prácticas de accesibilidad coinciden con las mejores prácticas de optimización para motores de búsqueda.</li>
                <li><strong>Mejor Usabilidad:</strong> Un sitio accesible es a menudo un sitio más fácil de usar para todos.</li>
                <li><strong>Cumplimiento Legal:</strong> Evita posibles demandas y cumple con las leyes y regulaciones de accesibilidad.</li>
                <li><strong>Reputación de Marca:</strong> Demuestra un compromiso con la inclusión y la responsabilidad social.</li>
            </ul>

            <p>En AudinOSV, nos dedicamos a ayudar a las organizaciones a alcanzar y mantener altos estándares de accesibilidad digital a través de auditorías exhaustivas y recomendaciones prácticas.</p>
        </section>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>