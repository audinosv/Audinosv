<?php
// No session start here as it's a public page, unless specific public session data is needed.
// For now, assume it's purely static or fetches public data.
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AudinOSV - Accesibilidad en España</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <?php include('../includes/header.php'); ?>

    <main id="main-content" class="my-5">
        <section class="container">
            <h1 class="mb-4">Accesibilidad Digital en España</h1>
            <p>
                En España, la accesibilidad digital está regulada principalmente por la 
                <strong>Ley 34/2002</strong>, de 11 de julio, de servicios de la sociedad de la información y de 
                comercio electrónico (LSSI-CE), y más específicamente por el <strong>Real Decreto 1112/2018</strong>, 
                de 7 de septiembre, sobre accesibilidad de los sitios web y aplicaciones para dispositivos móviles del 
                sector público.
            </p>
            <p>
                Este Real Decreto transpone la <strong>Directiva (UE) 2016/2102</strong> del Parlamento Europeo y 
                del Consejo, y establece los requisitos de accesibilidad que deben cumplir los sitios web y 
                aplicaciones móviles de los organismos del sector público, basándose en la norma europea 
                <strong>EN 301 549</strong>, que a su vez se basa en las WCAG 2.1.
            </p>
            
            <h2>Marco Normativo Completo</h2>
            <h3>Normativa Clave</h3>
            <ul>
                <li>
                    <strong>•	Real Decreto 1112/2018:</strong> Establece los requisitos de accesibilidad para el 
                    sector público.
                </li>
                <li>
                    <strong>UNE-EN 301 549:2020:</strong> Norma técnica que especifica los requisitos de a
                    ccesibilidad para productos y servicios TIC.
                </li>
                <li>
                    <strong>Ley 34/2002 (LSSI-CE):</strong> Marco legal general para los servicios de la sociedad de 
                    la información.
                </li>
                <li>
                    <strong>
                        Ley General de derechos de las personas con discapacidad y de su inclusión social 
                        (Real Decreto Legislativo 1/2013)
                    </strong>: 
                        Establece el marco general de protección de derechos.
                </li>
                <li>
                    <strog>Real Decreto 366/2007</strong>: Sobre condiciones de accesibilidad y no discriminación de 
                    las personas con discapacidad.
                </li>
            </ul>
            <h3>Normativa Complementaria</h3>
            <ul>
                <li>
                    <strong>Real Decreto 1494/2007:</strong> Establece el régimen jurídico de control interno en el sector público estatal, 
                    incluyendo aspectos de accesibilidad.
                </li>
                <li>
                    <strong>Real Decreto 1030/2007:</strong> Regula el régimen jurídico del control interno en el sector público estatal, 
                    incluyendo la accesibilidad de los servicios públicos.
                </li>
                <li>
                    <strong>Real Decreto 1620/2007:</strong> Regula el régimen jurídico del control interno en el sector público estatal, 
                    incluyendo la accesibilidad de los servicios públicos.
                </li>
            </ul>

            <h3>Normativa Europea de Referencia:</h3>
            <ul>
                <li>
                    <strong>Directiva (UE) 2016/2102</strong>: Sobre accesibilidad de sitios web y aplicaciones 
                    móviles del sector público.
                </li>
                <li>
                    <strong>Ley Europea de Accesibilidad (EAA) - Directiva (UE) 2019/882</strong>: Que entró en 
                    vigor para el sector privado en junio de 2025.
                </li>
                <li>
                    <strong>Decisión de Ejecución (UE) 2018/1524</strong>: Que establece el modelo de declaración de 
                    accesibilidad.
                </li>
            </ul>

            <h2>Obligaciones para el Sector Público</h2>
            <p>
                Los organismos del sector público deben cumplir con una serie de requisitos específicos que 
                garanticen el acceso universal a la información y servicios digitales:    
            </p>
            <h3>Requisitos de Conformidad:</h3>
            <ul>
                <li>
                    Alcanzar el nivel AA de conformidad con las WCAG 2.1</strong> en todos los contenidos web y 
                    aplicaciones móviles.
                </li>
                <li>
                    Implementar medidas de accesibilidad desde el diseño inicial de cualquier nuevo desarrollo 
                    digital.
                <li>
                <li>
                    Garantizar que los contenidos multimedia incluyan subtítulos, audiodescripción y transcripciones 
                    cuando sea apropiado.
                </li>
                <li>
                    Proporcionar un mecanismo de feedback accesible para que los usuarios puedan reportar problemas 
                    de accesibilidad.
                </li>
                <li>
                    Publicar una <strong>declaración de accesibilidad</strong> que informe sobre el estado de 
                    accesibilidad del sitio web o aplicación, incluyendo cualquier contenido no accesible y 
                    las excepciones aplicables.
                </li>
                <li>
                    Realizar auditorías periódicas de accesibilidad y actualizar la declaración de accesibilidad 
                    al menos una vez al año.
                </li>
                <li>
                    Formar al personal en prácticas de accesibilidad y garantizar que los nuevos empleados reciban 
                    formación adecuada.
                </li>
            </ul>
            <h3>Documentación Obligatoria:</h3>
            <ul>
                <li>
                    <strong>Declaración de Accesibilidad</strong>: Documento público que detalla el nivel de 
                    conformidad del sitio web o aplicación, las partes no accesibles (si las hay) y la justificación 
                    correspondiente.
                </li>
                <li>
                    <strong>Plan de Mejora</strong>: Cronograma detallado para corregir las deficiencias 
                    identificadas en materia de accesibilidad.
                </li>
                <li>
                    <strong>Registro de Incidencias</strong>: Sistema para documentar y dar seguimiento a las quejas 
                    o sugerencias recibidas de los usuarios.
                </li>
                <li>
                    <strong>Informe de Auditoría</strong>: Informe anual que detalla las auditorías de accesibilidad 
                    realizadas, los problemas identificados y las acciones correctivas implementadas.
                </li>
            </ul>
            <h3>Mecanismos de Comunicación:</h3>
            <ul>
                <li>
                    Disponer de un canal específico para que los ciudadanos puedan comunicar problemas de 
                    accesibilidad.
                </li>
                <li>
                    Disponer de un canal específico para que los ciudadanos puedan comunicar problemas de 
                    accesibilidad.
                </li>
                <li>
                    Establecer procedimientos para responder a las comunicaciones en un plazo máximo de 20 días hábiles.                </li>
                </li>
                <li>
                    Proporcionar información alternativa cuando el contenido no sea completamente accesible.
                </li>
            </ul>
            <h3>Supervisión y Control:</h3>
            <p>
                Los organismos del sector público deben someterse a un régimen de control y supervisión para 
                garantizar el cumplimiento de la normativa de accesibilidad. Esto incluye:
            </p>
            <ul>
                <li>
                    Someterse a revisiones periódicas por parte del organismo competente.
                </li>
                <li>
                    Colaborar con las inspecciones y auditorías de accesibilidad.
                </li>
                <li>
                    Implementar las correcciones requeridas en los plazos establecidos.
                </li>
            </ul>

            <h2>Sector Privado: Normativa Actual y Futura</h2>
            <p>
                Aunque la normativa de accesibilidad digital es más estricta para el sector público, el sector 
                privado también debe cumplir con ciertos estándares de accesibilidad, especialmente si ofrece 
                servicios públicos o si su actividad afecta a un gran número de personas. La Ley General de 
                derechos de las personas con discapacidad y de su inclusión social establece principios generales 
                que también son aplicables al sector privado.
            </p>
            <h3>Situación Actual del Sector Privado:</h3>
            <p>
                Aunque históricamente la legislación española de accesibilidad digital se ha centrado principalmente 
                en el sector público, existen ya algunos marcos normativos que afectan a las empresas privadas:
            </p>
            <h4>Obligaciones Actuales:</h4>
            <ul>
                <li>
                    <strong>Ley General de Derechos de las Personas con Discapacidad</strong>: Establece que las 
                    empresas que presten servicios al público no pueden discriminar por razón de discapacidad, lo 
                    que incluye el acceso a servicios digitales.
                </li>
                <li>
                    <strong>Ley 34/2002 (LSSI-CE)</strong>: 
                    En su artículo 5, prohíbe la discriminación y establece principios de accesibilidad para los 
                    servicios de la sociedad de la información.
                </li>
                <li>
                    <strong>Código Civil y Ley de Consumidores</strong>: Pueden aplicarse en casos de discriminación 
                    o falta de acceso a servicios esenciales.
                </li>
            </ul>
            <p>
                Sin embargo, la aplicación de estas leyes en el ámbito digital ha sido limitada y no se ha 
                implementado de manera uniforme en todo el sector privado.
            </p>
            <h4>Sectores Especialmente Regulados:</h4>
            <ul>
                <li>
                    <strong>Servicios Financieros</strong>: Las entidades bancarias y financieras están sujetas a 
                    normativas específicas que incluyen consideraciones de accesibilidad.
                </li>
                <li>
                    <strong>Transporte</strong>: Las empresas de transporte público y privado deben cumplir con 
                    normativas de accesibilidad que se extienden a sus plataformas digitales.
                </li>
                <li>
                    <strong>Telecomunicaciones</strong>: Las empresas del sector están obligadas a proporcionar 
                    servicios accesibles bajo la regulación sectorial.
                </li>
                <li>
                    <strong>Medios de Comunicación</strong>: Los operadores de televisión y plataformas de streaming 
                    deben incluir subtitulado y audiodescripción.
                </li>
            </ul>
            <h3>Ley Europea de Accesibilidad (EAA) - Impacto desde 2025:</h3>
            <p>
                A partir del 28 de junio de 2025, la Ley Europea de Accesibilidad transformará significativamente el 
                panorama de obligaciones para el sector privado en España:
            </p>
            <h4>Productos y Servicios Afectados:</h4>
            <ul>
                <li>
                    <strong>Comercio Electrónico</strong>: Todas las plataformas de venta online deberán cumplir con 
                    estándares de accesibilidad.
                </li>
                <li>
                    <strong>Servicios Bancarios</strong>: Aplicaciones móviles y sitios web de banca online.
                </li>
                <li>
                    <stron>Libros Electrónicos</strong>: Tanto las plataformas como el contenido deberán ser 
                    accesibles.
                </li>
                <li>
                    <strong>Servicios de Transporte</strong>: Aplicaciones de reserva y sitios web de transporte de 
                    pasajeros.
                </li>
                <li>
                    <strong>Servicios de Comunicación Audiovisual</strong>: Plataformas de streaming y televisión 
                    digital.
                </li>
                <li>
                    <strong>Servicios de Comunicación Electrónica</strong>: Aplicaciones de mensajería y videollamadas 
                    utilizadas por empresas.
                </li>
            </ul>
            <h4>Obligaciones Clave:</h4>
            <p>
                Las empresas privadas deberán cumplir con los siguientes requisitos a partir de la entrada en vigor 
                de la EAA:
            </p>
            <ul>
                <li>
                    Implementar las WCAG 2.1 al menos al nivel AA en todos los sitios web y aplicaciones móviles.
                </li>
                <li>
                    Realizar auditorías de accesibilidad periódicas y corregir cualquier problema identificado.
                </li>
                <li>
                    Proporcionar formación en accesibilidad a los desarrolladores y diseñadores.
                </li>
                <li>
                    Incluir un mecanismo de feedback accesible para que los usuarios puedan reportar problemas 
                    de accesibilidad.
                </li>
                <li>
                    Publicar una declaración de accesibilidad que informe sobre el estado de accesibilidad del 
                    sitio web o aplicación.
                </li>
            </ul>
            <h3>Requisitos de Conformidad para el Sector Privado:</h3>
            <p>
                A partir de 2025, las empresas privadas deberán cumplir con los siguientes requisitos para garantizar 
                la accesibilidad de sus productos y servicios digitales:
            </p>
            <ul>
                <li>
                    Cumplir con las WCAG 2.1 al menos al nivel AA en todos los sitios web y aplicaciones móviles.
                </li>
                <li>
                    Realizar auditorías de accesibilidad periódicas y corregir cualquier problema identificado.
                </li>
                <li>
                    Proporcionar formación en accesibilidad a los desarrolladores y diseñadores.
                </li>
                <li>
                    Incluir un mecanismo de feedback accesible para que los usuarios puedan reportar problemas 
                    de accesibilidad.
                </li>
                <li>
                    Publicar una declaración de accesibilidad que informe sobre el estado de accesibilidad del 
                    sitio web o aplicación.
                </li>
            </ul>
            <h3>Obligaciones Empresariales:</h3>
            <p>
                Las empresas privadas deberán cumplir con las siguientes obligaciones para garantizar la accesibilidad 
                de sus productos y servicios digitales:
            </p>
            <ul>
                <li>
                    <strong>Declaración de Conformidad</strong>: Documentación que certifique el cumplimiento de los requisitos de 
                    accesibilidad.
                </li>
                <li>
                    <stromg>Información al Consumidor</strong>: Proporcionar información clara sobre las características de 
                    accesibilidad de productos y servicios.
                </li>
                <li>
                    <strong>Mantenimiento de la Accesibilidad</strong>: Garantizar que las actualizaciones y modificaciones mantengan 
                    los estándares de accesibilidad.
                </li>
                <li>
                    <strong>Canales de Comunicación</strong>: Establecer mecanismos para recibir y gestionar quejas relacionadas con 
                    la accesibilidad.
                </li>
            </ul>
            <p>
                Aunque la normativa es más estricta para el sector público, se recomienda encarecidamente que las 
                entidades privadas también adopten las mejores prácticas de accesibilidad para garantizar la inclusión 
                y ampliar su audiencia.
            </p>
            <h3>Resumen de Obligaciones para el Sector Privado:</h3>
            <p>
                A partir de 2025, las empresas privadas deberán cumplir con los siguientes requisitos para garantizar 
                la accesibilidad de sus productos y servicios digitales:
            </p>
            <ul>
                <li>
                    Cumplir con las WCAG 2.1 al menos al nivel AA en todos los sitios web y aplicaciones móviles.
                </li>
                <li>
                    Realizar auditorías de accesibilidad periódicas y corregir cualquier problema identificado.
                </li>
                <li>
                    Proporcionar formación en accesibilidad a los desarrolladores y diseñadores.
                </li>
                <li>
                    Incluir un mecanismo de feedback accesible para que los usuarios puedan reportar problemas 
                    de accesibilidad.
                </li>
                <li>
                    Publicar una declaración de accesibilidad que informe sobre el estado de accesibilidad del 
                    sitio web o aplicación.
                </li>
            </ul>
            <h2>Conclusión</h2>
            <p>
                La accesibilidad digital es un derecho fundamental que garantiza la igualdad de oportunidades para 
                todas las personas, independientemente de sus capacidades. En España, la normativa vigente establece 
                un marco claro para el sector público y, a partir de 2025, también para el sector privado. Es esencial 
                que todas las entidades, tanto públicas como privadas, adopten las mejores prácticas de 
                accesibilidad para garantizar que sus servicios digitales sean inclusivos y accesibles para todos. 
                La implementación de estas normativas no solo beneficia a las personas con discapacidad, 
                sino que también mejora la experiencia de usuario para todos, fomentando una sociedad más inclusiva 
                y accesible.
            </p>
        </section>
    </main>

    <?php include('../includes/footer.php'); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>