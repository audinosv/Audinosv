<?php
// No session start here as it's a public page, unless specific public session data is needed.
// For now, assume it's purely static or fetches public data.
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AudinOSV - Navegación mediante tECLADO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;900&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="../css/nav.css">
    <link rel="stylesheet" href="../css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <meta name="description" content="Auditoría de Navegación por Tecl
</head>
<body>
    <?php include('../includes/header.php'); ?>

    <div class="container mx-auto p-4 md:p-8">
        
        <header class="text-center mb-12">
            <h1 class="text-4xl md:text-6xl font-black text-[#005082] mb-4">Auditoría de Navegación por Teclado</h1>
            <p class="text-xl md:text-2xl text-[#0077C0] max-w-3xl mx-auto">Una web operable es la base de la inclusión digital. Garantizar el acceso solo con teclado no es una opción, es una necesidad fundamental.</p>
        </header>

        <main class="space-y-12">

            <section class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
                <div class="bg-white rounded-lg shadow-md p-6 md:p-8">
                    <h2 class="text-3xl font-bold text-[#005082] mb-4">¿Por Qué es Crucial?</h2>
                    <p class="text-lg mb-6">La navegación por teclado es esencial para usuarios con discapacidades motoras, usuarios de lectores de pantalla y usuarios avanzados que buscan eficiencia. Una interfaz que no es completamente operable por teclado excluye a una parte significativa de la población.</p>
                    <div class="text-center">
                        <span class="text-6xl md:text-8xl font-black text-[#00A1E4]">100%</span>
                        <p class="text-xl font-bold text-[#0077C0]">de la funcionalidad debe ser operable con teclado. (WCAG 2.1.1)</p>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow-md p-6 md:p-8">
                    <h3 class="text-2xl font-bold text-center text-[#005082] mb-4">Usuarios que dependen del Teclado</h3>
                    <div class="chart-container">
                        <canvas id="userImpactChart"></canvas>
                    </div>
                     <p class="text-center text-sm text-gray-500 mt-4">Visualización conceptual del impacto en distintos grupos de usuarios.</p>
                </div>
            </section>

            <section class="bg-white rounded-lg shadow-md p-6 md:p-8">
                <h2 class="text-3xl font-bold text-[#005082] mb-6 text-center">El Kit de Herramientas del Auditor</h2>
                <p class="text-lg text-center max-w-2xl mx-auto mb-8">Dominar estas teclas es el primer paso para una auditoría manual efectiva. Cada una cumple un rol específico en la simulación de la experiencia de un usuario de teclado.</p>
                <div class="flex flex-wrap justify-center gap-4 md:gap-6">
                    <div class="text-center">
                        <div class="key-char">Tab</div>
                        <p class="mt-2 text-sm">Avanzar Foco</p>
                    </div>
                    <div class="text-center">
                        <div class="key-char">Shift+Tab</div>
                        <p class="mt-2 text-sm">Retroceder Foco</p>
                    </div>
                    <div class="text-center">
                        <div class="key-char">Enter</div>
                        <p class="mt-2 text-sm">Activar Enlaces/Botones</p>
                    </div>
                    <div class="text-center">
                        <div class="key-char">Espacio</div>
                        <p class="mt-2 text-sm">Activar Botones/Checkboxes</p>
                    </div>
                    <div class="text-center">
                        <div class="key-char">← → ↑ ↓</div>
                        <p class="mt-2 text-sm">Navegar en Widgets</p>
                    </div>
                    <div class="text-center">
                        <div class="key-char">Esc</div>
                        <p class="mt-2 text-sm">Cerrar Modales/Menús</p>
                    </div>
                </div>
            </section>
            
            <section class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
                <div class="bg-white rounded-lg shadow-md p-6 md:p-8">
                     <h2 class="text-3xl font-bold text-[#005082] mb-4">Análisis de Criterios WCAG Clave</h2>
                    <p class="text-lg mb-4">No todos los fallos de accesibilidad son iguales. Este gráfico compara los criterios de éxito más relevantes para la navegación por teclado en dos ejes: su <strong class="text-[#0077C0]">criticidad</strong> para el usuario y la <strong class="text-[#0077C0]">frecuencia</strong> con la que se encuentran fallos en las auditorías.</p>
                    <ul class="list-disc list-inside space-y-2 text-base">
                        <li><strong class="text-[#005082]">Teclado (2.1.1):</strong> ¿Funciona todo? Es la base de todo.</li>
                        <li><strong class="text-[#005082]">Sin Trampa de Teclado (2.1.2):</strong> ¿Puedo salir? Un fallo aquí bloquea al usuario.</li>
                        <li><strong class="text-[#005082]">Orden del Foco (2.4.3):</strong> ¿Tiene sentido la ruta? Un orden ilógico desorienta.</li>
                        <li><strong class="text-[#005082]">Foco Visible (2.4.7):</strong> ¿Dónde estoy? Sin indicador, la navegación es a ciegas.</li>
                    </ul>
                </div>
                <div class="bg-white rounded-lg shadow-md p-6 md:p-8">
                     <h3 class="text-2xl font-bold text-center text-[#005082] mb-4">Criticidad vs. Frecuencia de Fallos</h3>
                    <div class="chart-container">
                        <canvas id="criteriaRadarChart"></canvas>
                    </div>
                </div>
            </section>

            <section class="bg-white rounded-lg shadow-md p-6 md:p-8">
                <h2 class="text-3xl font-bold text-[#005082] mb-2 text-center">El Proceso de Auditoría Manual</h2>
                <p class="text-lg text-center max-w-3xl mx-auto mb-10">Una auditoría exitosa sigue un ciclo metódico para garantizar una cobertura completa y hallazgos precisos.</p>
                <div class="flex flex-col md:flex-row justify-center items-center gap-4 md:gap-0">
                    <div class="flow-step rounded-lg p-4 w-60 text-center">
                        <div class="text-4xl font-black text-[#00A1E4]">1</div>
                        <h4 class="text-xl font-bold mt-2">Preparar</h4>
                        <p class="text-sm">Desconectar el ratón. Abrir DevTools.</p>
                    </div>
                    <div class="flow-arrow transform md:-rotate-90">↓</div>
                    <div class="flow-step rounded-lg p-4 w-60 text-center">
                        <div class="text-4xl font-black text-[#00A1E4]">2</div>
                        <h4 class="text-xl font-bold mt-2">Recorrer</h4>
                        <p class="text-sm">Usar `Tab` para navegar toda la página. Evaluar orden y cobertura.</p>
                    </div>
                    <div class="flow-arrow transform md:-rotate-90">↓</div>
                    <div class="flow-step rounded-lg p-4 w-60 text-center">
                        <div class="text-4xl font-black text-[#00A1E4]">3</div>
                        <h4 class="text-xl font-bold mt-2">Interactuar</h4>
                        <p class="text-sm">Activar cada control con `Enter`, `Espacio` y Flechas.</p>
                    </div>
                    <div class="flow-arrow transform md:-rotate-90">↓</div>
                    <div class="flow-step rounded-lg p-4 w-60 text-center">
                        <div class="text-4xl font-black text-[#00A1E4]">4</div>
                        <h4 class="text-xl font-bold mt-2">Documentar</h4>
                        <p class="text-sm">Registrar fallos (trampas, foco, etc.) citando el criterio WCAG.</p>
                    </div>
                </div>
            </section>

            <section>
                 <h2 class="text-3xl font-bold text-[#005082] mb-6 text-center">Focos de Problemas: Componentes Complejos</h2>
                 <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="bg-white rounded-lg shadow-md p-6 border-t-8 border-red-500">
                        <h3 class="text-2xl font-bold text-red-600 mb-4">❌ Modal con Trampa de Teclado</h3>
                        <p class="mb-4">Un error común y crítico. El usuario queda atrapado, sin poder volver a la página principal, lo que rompe la experiencia.</p>
                        <ul class="space-y-2">
                            <li class="flex items-start"><span class="text-red-500 mr-2 font-bold">❌</span> <span>El foco no se mueve al modal al abrirse.</span></li>
                            <li class="flex items-start"><span class="text-red-500 mr-2 font-bold">❌</span> <span>`Tab` se escapa a los elementos del fondo.</span></li>
                            <li class="flex items-start"><span class="text-red-500 mr-2 font-bold">❌</span> <span>La tecla `Esc` no cierra el modal.</span></li>
                            <li class="flex items-start"><span class="text-red-500 mr-2 font-bold">❌</span> <span>Al cerrar, el foco se pierde o va al inicio de la página.</span></li>
                        </ul>
                    </div>
                     <div class="bg-white rounded-lg shadow-md p-6 border-t-8 border-green-500">
                        <h3 class="text-2xl font-bold text-green-600 mb-4">✅ Modal Accesible</h3>
                        <p class="mb-4">Una implementación correcta gestiona el foco de forma precisa para crear una experiencia fluida y sin barreras.</p>
                         <ul class="space-y-2">
                            <li class="flex items-start"><span class="text-green-500 mr-2 font-bold">✅</span> <span>El foco se transfiere al primer elemento del modal.</span></li>
                            <li class="flex items-start"><span class="text-green-500 mr-2 font-bold">✅</span> <span>El foco queda "atrapado" dentro del modal.</span></li>
                            <li class="flex items-start"><span class="text-green-500 mr-2 font-bold">✅</span> <span>La tecla `Esc` cierra el modal.</span></li>
                            <li class="flex items-start"><span class="text-green-500 mr-2 font-bold">✅</span> <span>Al cerrar, el foco vuelve al elemento que lo activó.</span></li>
                        </ul>
                    </div>
                 </div>
            </section>

            <section class="bg-white rounded-lg shadow-md p-6 md:p-8">
                <h2 class="text-3xl font-bold text-[#005082] mb-4 text-center">Guía Esencial: Auditoría Manual de Teclado</h2>
                <p class="text-lg text-center max-w-2xl mx-auto mb-6">Esta guía te ayudará a auditar la accesibilidad de una página web usando solo tu teclado. Para cada paso, hazte las preguntas clave para identificar posibles incumplimientos de los Criterios de Éxito de las WCAG.</p>
                
                <div class="space-y-8">
                    <div class="border-b pb-4 border-gray-200">
                        <h3 class="text-2xl font-bold text-[#0077C0] mb-2">Paso 1: Preparación del Entorno 🛠️</h3>
                        <p class="text-lg mb-2">Antes de empezar, asegúrate de simular la experiencia de un usuario que depende exclusivamente del teclado.</p>
                        <ul class="list-disc list-inside space-y-1 text-base">
                            <li>Desconecta el ratón o no lo uses durante la auditoría.</li>
                            <li>Abre la página web que vas a auditar en tu navegador.</li>
                            <li>Opcional: Abre las herramientas de desarrollo del navegador (F12 o Ctrl+Shift+I) para inspeccionar el DOM y los estilos.</li>
                        </ul>
                        <p class="text-lg mt-4 font-bold text-[#005082]">Pregunta Clave:</p>
                        <ul class="list-disc list-inside space-y-1 text-base">
                            <li>¿Estás realizando la prueba sin usar el ratón en ningún momento?</li>
                        </ul>
                    </div>

                    <div class="border-b pb-4 border-gray-200">
                        <h3 class="text-2xl font-bold text-[#0077C0] mb-2">Paso 2: Navegación Global (TAB y SHIFT+TAB) ➡️⬅️</h3>
                        <p class="text-lg mb-2">Comienza a navegar por toda la página. Esto te ayudará a entender el flujo de interacción.</p>
                        <ul class="list-disc list-inside space-y-1 text-base">
                            <li>Pulsa la tecla `Tab` repetidamente para mover el foco a cada elemento interactivo (enlaces, botones, campos de formulario, etc.).</li>
                            <li>Usa `Shift` + `Tab` para mover el foco hacia atrás.</li>
                        </ul>
                        <p class="text-lg mt-4 font-bold text-[#005082]">Preguntas Clave:</p>
                        <ul class="list-disc list-inside space-y-1 text-base">
                            <li><strong class="text-[#005082]">¿Todos los elementos que permiten una interacción con el usuario (botones, enlaces, campos de formulario) reciben el foco del teclado?</strong> (WCAG 2.1.1 Teclado)</li>
                            <li><strong class="text-[#005082]">¿El orden en que los elementos reciben el foco es lógico y coincide con el orden visual de la página?</strong> (WCAG 2.4.3 Orden del Foco)</li>
                            <li><strong class="text-[#005082]">¿Puedes ver claramente dónde está el foco en todo momento (un contorno, un color de fondo, etc.)?</strong> (WCAG 2.4.7 Foco Visible)</li>
                            <li><strong class="text-[#005082]">Si hay bloques de contenido repetitivo (ej. navegación principal, banners repetidos), ¿existe un enlace visible de "Saltar al contenido principal" o similar al inicio de la página para omitirlos?</strong> (WCAG 2.4.1 Saltar Bloques)</li>
                        </ul>
                    </div>

                    <div class="border-b pb-4 border-gray-200">
                        <h3 class="text-2xl font-bold text-[#0077C0] mb-2">Paso 3: Interacción con Componentes (Enter, Espacio, Flechas, Esc) 🎯</h3>
                        <p class="text-lg mb-2">Una vez que un elemento recibe el foco, intenta interactuar con él usando las teclas apropiadas.</p>
                        <ul class="list-disc list-inside space-y-1 text-base">
                            <li>Para botones y enlaces, pulsa `Enter` o `Espacio` para activarlos.</li>
                            <li>Para campos de formulario, introduce texto, selecciona opciones en desplegables, o marca/desmarca checkboxes con `Espacio`.</li>
                            <li>Para componentes complejos como menús desplegables, sliders, o grupos de botones de radio, utiliza las **teclas de flecha** (arriba, abajo, izquierda, derecha) para navegar internamente entre las opciones.</li>
                            <li>Para cerrar modales, ventanas emergentes, o menús desplegables, intenta pulsar la tecla `Esc`.</li>
                        </ul>
                        <p class="text-lg mt-4 font-bold text-[#005082]">Preguntas Clave:</p>
                        <ul class="list-disc list-inside space-y-1 text-base">
                            <li><strong class="text-[#005082]">¿Puedes activar todas las funcionalidades interactivas (enlaces, botones, campos, etc.) utilizando únicamente las teclas `Enter` o `Espacio`?</strong> (WCAG 2.1.1 Teclado)</li>
                            <li><strong class="text-[#005082]">Si un componente (ej. un modal, un menú) se abre, ¿el foco del teclado se mueve automáticamente a ese componente y te permite interactuar solo dentro de él?</strong> (WCAG 2.1.2 Sin Trampa de Teclado, parte 1)</li>
                            <li><strong class="text-[#005082]">¿Puedes salir de cualquier componente (modal, menú, tooltip) y volver al contenido principal de la página utilizando la tecla `Esc` o `Tab`?</strong> (WCAG 2.1.2 Sin Trampa de Teclado, parte 2)</li>
                            <li><strong class="text-[#005082]">Si cierras un componente (ej. un modal), ¿el foco del teclado regresa automáticamente al elemento que lo activó originalmente en la página?</strong> (WCAG 2.1.2 Sin Trampa de Teclado, parte 3)</li>
                            <li><strong class="text-[#005082]">Para widgets como selectores de fecha, carruseles o grupos de pestañas, ¿puedes navegar entre sus elementos internos usando las teclas de flecha?</strong> (WCAG 2.1.1 Teclado)</li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="text-2xl font-bold text-[#0077C0] mb-2">Paso 4: Documentación de Hallazgos 📝</h3>
                        <p class="text-lg mb-2">Cada problema que encuentres debe ser registrado de forma clara.</p>
                        <ul class="list-disc list-inside space-y-1 text-base">
                            <li>Registra la ubicación exacta del fallo (URL, descripción del componente).</li>
                            <li>Indica el criterio de éxito WCAG que se incumple (ej. 2.1.1 Teclado).</li>
                            <li>Describe el comportamiento esperado y el comportamiento observado.</li>
                            <li>Añade capturas de pantalla o grabaciones si es posible.</li>
                        </ul>
                        <p class="text-lg mt-4 font-bold text-[#005082]">Pregunta Clave:</p>
                        <ul class="list-disc list-inside space-y-1 text-base">
                            <li>¿Tienes un registro claro y detallado de cada problema de accesibilidad por teclado y su impacto en el usuario?</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section class="bg-white rounded-lg shadow-md p-6 md:p-8">
                <h2 class="text-3xl font-bold text-[#005082] mb-4 text-center">Explorador de Componentes Interactivos ✨</h2>
                <p class="text-lg text-center max-w-2xl mx-auto mb-6">Describe cualquier componente web (ej: "menú desplegable", "carrusel de imágenes", "campo de texto con autocompletar") y la IA te explicará su interacción por teclado.</p>
                <div class="flex flex-col items-center gap-4">
                    <textarea id="componentInput" class="w-full md:w-3/4 p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-[#00A1E4] focus:border-transparent text-[#005082] placeholder-gray-400" rows="3" placeholder="Ej: menú de navegación con submenús"></textarea>
                    <button id="generateDescriptionBtn" class="bg-[#00A1E4] text-white font-bold py-3 px-6 rounded-lg shadow-md hover:bg-[#0077C0] transition-colors duration-300">
                        Generar Guía de Teclado
                    </button>
                    <div id="loadingIndicator" class="loading-indicator">Cargando guía...</div>
                    <div id="aiResponse" class="w-full md:w-3/4 p-4 mt-4 bg-[#F2F2F2] border border-gray-200 rounded-md text-[#005082] whitespace-pre-wrap"></div>
                </div>
            </section>

        </main>

        <footer class="text-center mt-12 pt-8 border-t-2 border-[#00A1E4]">
            <p class="text-lg text-[#0077C0]">La auditoría manual no es solo un chequeo técnico, es una evaluación de la experiencia humana. <br> Un sitio web accesible es un sitio web de alta calidad para todos.</p>
        </footer>

    </div>

    <script>
        function wrapLabel(label) {
            const maxLength = 16;
            if (typeof label !== 'string' || label.length <= maxLength) {
                return label;
            }
            const words = label.split(' ');
            const lines = [];
            let currentLine = '';
            for (const word of words) {
                if ((currentLine + ' ' + word).length > maxLength && currentLine.length > 0) {
                    lines.push(currentLine);
                    currentLine = word;
                } else {
                    currentLine = currentLine ? currentLine + ' ' + word : word;
                }
            }
            lines.push(currentLine);
            return lines;
        }

        const tooltipTitleCallback = {
            plugins: {
                tooltip: {
                    callbacks: {
                        title: function(tooltipItems) {
                            const item = tooltipItems[0];
                            let label = item.chart.data.labels[item.dataIndex];
                            if (Array.isArray(label)) {
                              return label.join(' ');
                            }
                            return label;
                        }
                    }
                }
            }
        };

        const userImpactCtx = document.getElementById('userImpactChart').getContext('2d');
        new Chart(userImpactCtx, {
            type: 'doughnut',
            data: {
                labels: ['Discapacidad Motriz', 'Discapacidad Visual', 'Usuarios Avanzados', 'Otros'],
                datasets: [{
                    label: 'Impacto en Usuarios',
                    data: [35, 30, 20, 15],
                    backgroundColor: ['#00A1E4', '#0077C0', '#005082', '#CCCCCC'],
                    borderColor: '#FFFFFF',
                    borderWidth: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#005082',
                            font: {
                                size: 14
                            }
                        }
                    },
                    tooltip: tooltipTitleCallback.plugins.tooltip
                }
            }
        });

        const criteriaRadarCtx = document.getElementById('criteriaRadarChart').getContext('2d');
        const originalLabels = [
            '2.1.1 Teclado', 
            '2.1.2 Sin Trampa de Teclado', 
            '2.4.7 Foco Visible', 
            '2.4.3 Orden del Foco'
        ];
        const wrappedLabels = originalLabels.map(wrapLabel);

        new Chart(criteriaRadarCtx, {
            type: 'radar',
            data: {
                labels: wrappedLabels,
                datasets: [{
                    label: 'Criticidad',
                    data: [10, 9, 8, 7],
                    backgroundColor: 'rgba(0, 122, 192, 0.2)',
                    borderColor: '#007AC0',
                    borderWidth: 2,
                    pointBackgroundColor: '#007AC0'
                }, {
                    label: 'Frecuencia de Fallo',
                    data: [7, 6, 9, 8],
                    backgroundColor: 'rgba(0, 161, 228, 0.2)',
                    borderColor: '#00A1E4',
                    borderWidth: 2,
                    pointBackgroundColor: '#00A1E4'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        angleLines: {
                            color: '#CCCCCC'
                        },
                        grid: {
                            color: '#CCCCCC'
                        },
                        pointLabels: {
                            color: '#005082',
                            font: {
                                size: 12,
                                weight: 'bold'
                            }
                        },
                        ticks: {
                            backdropColor: '#F2F2F2',
                            color: '#0077C0',
                            stepSize: 2
                        },
                        suggestedMin: 0,
                        suggestedMax: 10
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            color: '#005082',
                             font: {
                                size: 14
                            }
                        }
                    },
                    tooltip: tooltipTitleCallback.plugins.tooltip
                }
            }
        });

        const componentInput = document.getElementById('componentInput');
        const generateDescriptionBtn = document.getElementById('generateDescriptionBtn');
        const loadingIndicator = document.getElementById('loadingIndicator');
        const aiResponse = document.getElementById('aiResponse');

        generateDescriptionBtn.addEventListener('click', async () => {
            const userComponent = componentInput.value.trim();
            if (!userComponent) {
                aiResponse.textContent = "Por favor, introduce el nombre de un componente.";
                return;
            }

            loadingIndicator.style.display = 'block';
            aiResponse.textContent = '';
            generateDescriptionBtn.disabled = true;

            let chatHistory = [];
            chatHistory.push({ role: "user", parts: [{ text: `Describe la navegación por teclado para un '${userComponent}' en una aplicación web. Explica qué teclas usar (Tab, Shift+Tab, Enter, Espacio, flechas, Esc) y cómo se comporta el foco, paso a paso.` }] });
            const payload = { contents: chatHistory };
            const apiKey = "";
            const apiUrl = `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-preview-05-20:generateContent?key=${apiKey}`;

            const maxRetries = 3;
            let retries = 0;
            let success = false;

            while (retries < maxRetries && !success) {
                try {
                    const response = await fetch(apiUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload)
                    });
                    const result = await response.json();
                    if (result.candidates && result.candidates.length > 0 &&
                        result.candidates[0].content && result.candidates[0].content.parts &&
                        result.candidates[0].content.parts.length > 0) {
                        aiResponse.textContent = result.candidates[0].content.parts[0].text;
                        success = true;
                    } else {
                        aiResponse.textContent = "Lo siento, no pude generar una descripción. Inténtalo de nuevo.";
                    }
                } catch (error) {
                    retries++;
                    if (retries < maxRetries) {
                        await new Promise(res => setTimeout(res, Math.pow(2, retries) * 1000));
                    } else {
                        aiResponse.textContent = "Error al conectar con la IA. Por favor, inténtalo más tarde.";
                    }
                }
            }

            loadingIndicator.style.display = 'none';
            generateDescriptionBtn.disabled = false;
        });
    </script>
</body>
</html>
