<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Infografía: Color y Contraste</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>
<body class="bg-[#F2F2F2] text-[#005082]">
    <?php include('../../includes/header.php'); ?>

    <div class="container mx-auto p-4 md:p-8">
        <header class="text-center mb-12">
            <h1 class="text-4xl md:text-6xl font-black text-[#005082] mb-4">Infografía: Color y Contraste</h1>
            <p class="text-xl md:text-2xl text-[#0077C0] max-w-3xl mx-auto">La correcta relación de contraste es fundamental para la legibilidad y accesibilidad visual.</p>
        </header>

        <main class="space-y-12">
            <section class="bg-white rounded-lg shadow-md p-6 md:p-8">
                <h2 class="text-3xl font-bold text-[#005082] mb-4">¿Por Qué es Importante el Contraste?</h2>
                <p class="text-lg mb-6">Un contraste insuficiente entre el texto y su fondo puede hacer que el contenido sea ilegible para personas con baja visión, daltonismo o incluso para usuarios en condiciones de iluminación adversas.</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 rounded-md" style="background-color: #F0F0F0; color: #333333;">
                        <p class="font-bold">Buen Contraste (Ejemplo):</p>
                        <p>Este texto es fácil de leer.</p>
                    </div>
                    <div class="p-4 rounded-md" style="background-color: #AAAAAA; color: #DDDDDD;">
                        <p class="font-bold">Mal Contraste (Ejemplo):</p>
                        <p>Este texto es difícil de leer.</p>
                    </div>
                </div>
            </section>

            <section class="bg-white rounded-lg shadow-md p-6 md:p-8">
                <h2 class="text-3xl font-bold text-[#005082] mb-4">Criterios WCAG de Contraste</h2>
                <ul class="list-disc list-inside space-y-2 text-lg">
                    <li><strong>1.4.3 Contraste (Mínimo) (AA):</strong> La relación de contraste visual del texto y de las imágenes de texto es de al menos 4.5:1.</li>
                    <li><strong>1.4.6 Contraste (Mejorado) (AAA):</strong> La relación de contraste visual del texto y de las imágenes de texto es de al menos 7:1.</li>
                    <li><strong>1.4.11 Contraste no textual (AA):</strong> La relación de contraste de los componentes de la interfaz de usuario y los objetos gráficos es de al menos 3:1.</li>
                </ul>
            </section>

            <section class="bg-white rounded-lg shadow-md p-6 md:p-8">
                <h2 class="text-3xl font-bold text-[#005082] mb-4">Herramientas para Medir el Contraste</h2>
                <p class="text-lg mb-6">Existen varias herramientas que te pueden ayudar a verificar las relaciones de contraste en tu sitio web:</p>
                <ul class="list-disc list-inside space-y-2 text-lg">
                    <li>WebAIM Contrast Checker</li>
                    <li>Color Contrast Analyser (The Paciello Group)</li>
                    <li>Extensiones de navegador (ej. Axe, Lighthouse)</li>
                </ul>
            </section>
        </main>

        <footer class="text-center mt-12 pt-8 border-t-2 border-[#00A1E4]">
            <p class="text-lg text-[#0077C0]">Asegurar un buen contraste no solo beneficia a usuarios con discapacidades, sino que mejora la experiencia de todos.</p>
        </footer>
    </div>
</body>
</html>