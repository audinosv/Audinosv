<?php
// No session start here as it's a public page, unless specific public session data is needed.
// For now, assume it's purely static or fetches public data.
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audinosv - Otras Normativas de Accesibilidad</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header.php'); ?>

    <main id="main-content" class="my-5">
        <section class="container">
            <h1 class="mb-4">Otras Normativas y Guías de Accesibilidad</h1>
            <p>
                Además de las ampliamente conocidas WCAG (Web Content Accessibility Guidelines), existen otras 
                normativas, guías y especificaciones que contribuyen a la accesibilidad digital en diferentes ámbitos 
                y contextos específicos.
            </p>
            
            <h2>ATAG (<span lang="en">Authoring Tool Accessibility Guidelines</span>)</h2>
            <p>
                Las ATAG son un conjunto de pautas desarrolladas por el 
                <abbr lang="en" title="World Wide Web Consortium">W3C<abbr> que explican cómo hacer que las 
                herramientas de autor (software que crea contenido web) sean accesibles para personas con 
                discapacidad, y cómo ayudar a los autores a producir contenido web accesible.
            </p>            
            <h3>Estructura de las ATAG:</h3>
            <ul>
                <li>
                    <strong>Parte A:</strong> Hace que la herramienta de autor sea accesible para desarrolladores y 
                    creadores de contenido con discapacidad.
                </li>
                <li>
                    <strong>Parte B:</strong> Ayuda a los autores a producir contenido accesible automáticamente o 
                    mediante orientación.
                </li>
            </ul>
            <p>
                Ejemplos de herramientas cubiertas: Editores de contenido web, sistemas de gestión de contenido 
                (<abbr lang="en" title="Contenr Management System">CMS</abbr>), herramientas de creación de blogs, 
                editores WYSIWYG, y plataformas de comercio electrónico.
            </p>
            <p>
                Beneficios clave: Garantizan que las personas con discapacidad puedan participar como creadoras de 
                contenido digital, no solo como consumidoras.
            </p>
            <h2>UAAG (<span lang=en">User Agent Accessibility Guidelines</abbr>)</h2>
            <p>
                Las UAAG son pautas del W3C que explican cómo hacer que los agentes de usuario (navegadores web, 
                reproductores multimedia y otras aplicaciones que renderizan contenido web) sean accesibles para 
                personas con discapacidad.
            </p>
            <h3>Áreas de aplicación de las UAAG:</h3>
            <ul>
                <li>
                    <strong>Navegadores web:</strong> Deben permitir a los usuarios con discapacidad navegar, 
                    interactuar y personalizar la experiencia de navegación.
                </li>
                <li>
                    <strong>Reproductores multimedia:</strong> Deben ofrecer controles accesibles para reproducir, 
                    pausar y ajustar el volumen del contenido multimedia.
                </li>
                <li>
                    <strong>Lectores de documentos:</strong> Deben permitir a los usuarios acceder y navegar por 
                    documentos digitales de manera accesible.
                </li>
                <li>
                    <strong>Lectores de pantalla:</strong> Deben interpretar correctamente el contenido web y 
                    proporcionar una experiencia de navegación fluida para usuarios ciegos o con baja visión.
                </li>
                <li>
                    <strong>Aplicaciones web:</strong> Deben cumplir con las pautas de accesibilidad para 
                    garantizar que todas las funciones sean utilizables por personas con discapacidad.
                </li>
                <li>
                    <strong>Aplicaciones de escritorio:</strong> Deben cumplir con las pautas de accesibilidad para 
                    garantizar que todas las funciones sean utilizables por personas con discapacidad.
                </li>
                <li>
                    <strong>Aplicaciones móviles:</strong> Deben cumplir con las pautas de accesibilidad para 
                    garantizar una experiencia inclusiva en dispositivos móviles.
                </li>
            </ul>
            <h3>Principios fundamentales:</h3>
            <p>
                 Control del usuario, configurabilidad, compatibilidad con tecnologías de asistencia, y opciones de 
                 personalización de la presentación.
            </p>
            <h3>Beneficios clave de las UAAG:</h3>
            <p>
                Permiten que las personas con discapacidad utilicen agentes de usuario de manera 
                efectiva, mejorando su experiencia en la web.
            </p>

            <h2>WAI-ARIA (Accessible Rich Internet Applications)</h2>
            <p>
                WAI-ARIA es una especificación técnica del W3C que proporciona una forma de hacer que el contenido 
                web dinámico y las interfaces de usuario desarrolladas con AJAX, HTML, JavaScript y tecnologías relacionadas sean más accesibles.
            </p>
            <h3>Componentes principales:</h3>
            <ul>
                <li>
                    <strong>Roles:</strong> Definen el propósito de un elemento en la interfaz de usuario, como un botón, 
                    una barra de progreso o un menú.
                </li>
                <li>
                    <strong>Propiedades:</strong> Proporcionan información adicional sobre un elemento, como su estado 
                    (por ejemplo, si está seleccionado o deshabilitado) o su valor (por ejemplo, el valor actual de un campo de entrada).
                </li>
                <li>
                    <strong>Estados:</strong> Indican el estado actual de un elemento, como si está expandido o colapsado, 
                    o si es visible o no.
                </li>
            </ul>
            <p>
            <h3>Objetivos de WAI-ARIA:</h3>
            <ul>
                <li>
                    Proporcionar roles, propiedades y estados que describan la estructura y el comportamiento de los
                    elementos de la interfaz de usuario, lo que permite a las tecnologías de asistencia interpretar
                    correctamente el contenido dinámico.
                </li>
                <li>
                    Mejorar la accesibilidad de aplicaciones web ricas, como menús desplegables,
                    formularios complejos y controles interactivos, que de otro modo serían difíciles de usar para
                    personas con discapacidad.
                </li>
                <li>
                    Facilitar la creación de aplicaciones web accesibles al proporcionar una forma estandarizada de
                    describir la funcionalidad y el estado de los elementos de la interfaz de usuario.
                </li>
            </ul>
            <p>
                WAI-ARIA es especialmente útil para desarrolladores que crean aplicaciones web interactivas y
                dinámicas, ya que les permite mejorar la accesibilidad sin tener que reescribir todo el código HTML.
            </p>
            <p>
                Al utilizar WAI-ARIA, los desarrolladores pueden asegurarse de que sus aplicaciones sean accesibles para
                personas con discapacidades visuales, auditivas y motoras, lo que contribuye a una experiencia de usuario
                más inclusiva.
            </p>
            <h3>Casos de uso comunes:</h3>
            <ul>
                <li>
                    <strong>Menús desplegables:</strong> Proporcionar roles y estados para indicar si un menú está abierto o cerrado, y qué elementos están seleccionados.
                </li>
                <li>
                        <strong>Formularios complejos:</strong> Utilizar propiedades para describir el propósito de los campos de entrada, como si son obligatorios o tienen un valor predeterminado.
                </li>
                <li>
                    <strong>Controles interactivos:</strong> Definir roles y estados para botones, casillas de verificación y otros elementos interactivos, lo que permite a las tecnologías de asistencia informar
                    a los usuarios sobre su estado y funcionalidad.
                </li>
            </ul>
            <h2>COGA (Cognitive Accessibility Guidance)</h2>
            <p>
                COGA es un grupo de trabajo del W3C enfocado en la accesibilidad cognitiva, desarrollando guías para 
                hacer el contenido web más accesible para personas con discapacidades cognitivas e intelectuales.
            </p>
            <h3>Objetivos de COGA:</h3>
            <ul>
                <li>
                    Proporcionar pautas y recomendaciones para diseñadores y desarrolladores web que faciliten la
                    comprensión y uso del contenido por parte de personas con discapacidades cognitivas.
                </li>
                <li>
                    Promover la creación de contenido web que sea claro, sencillo y fácil de navegar, reduciendo la
                    carga cognitiva para todos los usuarios.
                </li>
                <li>
                    Fomentar la inclusión de personas con discapacidades cognitivas en el diseño y desarrollo de
                    contenido web, asegurando que sus necesidades sean consideradas.
                </li>
            </ul>   
            <p>
                COGA se centra en aspectos como la claridad del lenguaje, la estructura del contenido, la navegación 
                intuitiva y la reducción de la sobrecarga cognitiva, lo que beneficia a todos los usuarios, no solo a 
                aquellos con discapacidades cognitivas.
            </p>
            <h3>Beneficios clave de COGA:</h3>
            <p>
                Facilita la comprensión y uso del contenido web por parte de personas con discapacidades cognitivas, 
                mejorando su experiencia en línea y promoviendo la inclusión digital.
            </p>
            <h2>Otras Normativas y Guías</h2>
            <p>
                Además de las pautas mencionadas, existen otras normativas y guías que abordan la accesibilidad digital en 
                contextos específicos, como la accesibilidad en aplicaciones móviles, videojuegos, y plataformas de 
                aprendizaje en línea. Algunas de estas incluyen:
            </p>
            <ul>
                <li>
                    <strong>ISO/IEC 40500:2012</strong> - Conocida como WCAG 2.0, es una norma internacional que 
                    establece criterios para la accesibilidad del contenido web.
                </li>
                <li>
                    <strong>EN 301 549</strong> - Una norma europea que especifica los requisitos de accesibilidad para 
                    productos y servicios TIC, incluyendo sitios web, aplicaciones móviles y software.
                </li>
                <li>
                    <strong>Section 508</strong> - Una normativa estadounidense que requiere que las agencias 
                    federales aseguren que sus tecnologías de información y comunicación sean accesibles para personas con 
                    discapacidades.
                </li>
                <li>
                    <strong>ADA (Americans with Disabilities Act)</strong> - Aunque no es una normativa específica de 
                    accesibilidad digital, establece principios generales de no discriminación que se aplican a la 
                    accesibilidad en línea.
                </li>
                <li>
                    <strong>Mobile Accessibility Guidelines</strong> - Pautas específicas para garantizar que las 
                    aplicaciones móviles sean accesibles para personas con discapacidades, incluyendo recomendaciones para 
                    el diseño de interfaces táctiles y la navegación por voz.
                </li>
                <li>
                    <strong>Video Game Accessibility Guidelines</strong> - Recomendaciones para diseñadores de videojuegos 
                    que buscan hacer sus juegos accesibles para jugadores con discapacidades, abarcando aspectos como 
                    controles personalizables, subtítulos y opciones de dificultad.
                </li>
                <li>
                    <strong>eLearning Accessibility Guidelines</strong> - Pautas para diseñadores de plataformas de 
                    aprendizaje en línea que buscan garantizar que sus cursos y materiales sean accesibles para estudiantes 
                    con discapacidades, incluyendo recomendaciones para el uso de texto alternativo, subtítulos y 
                    navegación intuitiva.
                </li>
            </ul>
            <p>
                Estas normativas y guías complementarias son esenciales para abordar la accesibilidad digital de manera 
                integral, asegurando que todos los usuarios, independientemente de sus habilidades o discapacidades, 
                puedan acceder y utilizar el contenido digital de manera efectiva.
            </p>
        </section>
        <section class="container mt-5">
            <h2>Conclusión</h2>
            <p>
                La accesibilidad digital es un aspecto fundamental del diseño y desarrollo web que no debe ser 
                subestimado. Las normativas y guías como ATAG, UAAG, WAI-ARIA y COGA, junto con otras 
                normativas complementarias, proporcionan un marco sólido para garantizar que el contenido digital sea accesible para todos, 
                incluyendo personas con discapidades.
            </p>
            <p>                Al seguir estas pautas, los desarrolladores y diseñadores pueden crear experiencias digitales inclusivas
                que beneficien a una amplia audiencia, mejorando la usabilidad y la experiencia del usuario en general.
            </p>
            <p> 
                La implementación de estas normativas no solo es un requisito legal en muchos países, sino que también
                refleja un compromiso ético con la inclusión y la diversidad en el entorno digital.
            </p>
            <p>
                En resumen, la accesibilidad digital es un derecho fundamental que debe ser garantizado para todos los 
                usuarios, y las normativas y guías mencionadas son herramientas clave para lograrlo.
            </p>
            <p>La adopción de estas pautas no solo mejora la experiencia del usuario, sino que también amplía el alcance y la efectividad del contenido digital, 
                permitiendo que más personas se benef
        </section>
        <section>
            <h2>Recursos Adicionales</h2>
            <p>
                Para más información sobre accesibilidad digital y cómo implementarla en tus proyectos, puedes consultar 
                los siguientes recursos:
            </p>
            <ul>
                <li>
                    <a href="https://www.w3.org/WAI/" target="_blank">W3C Web Accessibility Initiative (WAI)</a>
                </li>
                <li>
                    <a href="https://www.w3.org/WAI/standards-guidelines/" target="_blank">Estándares y Guías de WAI</a>
                </li>
                <li>
                    <a href="https://www.w3.org/WAI/tutorials/" target="_blank">Tutoriales de Accesibilidad Web</a>
                </li>
                <li>
                    <a href="https://www.w3.org/WAI/test-evaluate/" target="_blank">Evaluación de Accesibilidad Web</a>
                </li>
            </ul>
            <p>
                Estos recursos ofrecen guías, tutoriales y herramientas para ayudarte a comprender mejor la accesibilidad
                digital y cómo implementarla en tus proyectos web.
            </p>
        </section>
        <section>
            <h2>Referencias</h2>
            <ul>
                <li>
                    <a href="https://www.w3.org/WAI/standards-guidelines/   " target="_blank">W3C WAI Standards and Guidelines</a>
                </li>
                <li>
                    <a href="https://www.w3.org/TR/ATAG20/" target="_blank">ATAG 2.0</a>
                </li>
                <li>
                    <a href="https://www.w3.org/TR/UAAG20/" target="_blank">UAAG 2.0</a>
                </li>
                <li>
                    <a href="https://www.w3.org/TR/wai-aria/" target="_blank">WAI-ARIA</a>
                </li>
                <li>
                    <a href="https://www.w3.org/WAI/coga/" target="_blank">COGA</a>
                </li>
                <li>
                    <a href="https://www.iso.org/standard/58625.html" target="_blank">ISO/IEC 40500:2012 (WCAG 2.0)</a>
                </li>
                <li>
                    <a href="https://www.etsi.org/standards" target="_blank">EN 301 549</a>
                </li>
                <li>
                    <a href="https://www.section508.gov/" target="_blank">Section 508</a>
                </li>
        </section>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>