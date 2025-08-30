-- Base de datos: `AudinOSV`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id`, `nombre`) VALUES
(1, 'cliente'),
(2, 'auditor'),
(3, 'admin');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `apellidos` varchar(100) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol_id` int(11) NOT NULL,
  `persona_contacto` varchar(100) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `creador_id` int(11) DEFAULT NULL,
  `estado_cliente` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  `foto_perfil` VARCHAR(255) DEFAULT NULL,
  `nombre_empresa` VARCHAR(255) DEFAULT NULL,
  `logo_empresa` VARCHAR(255) DEFAULT NULL,
  `descripcion_auditor` TEXT DEFAULT NULL,
  `experiencia_auditor` TEXT DEFAULT NULL,
  `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `rol_id` (`rol_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_telefonos`
--

CREATE TABLE `usuario_telefonos` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `usuario_id` INT NOT NULL,
  `telefono` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditorias`
--

CREATE TABLE `auditorias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_proyecto` varchar(255) NOT NULL,
  `tipo_auditoria` varchar(100) NOT NULL,
  `fecha_solicitud` timestamp NOT NULL DEFAULT current_timestamp(),
  `creador_id` int(11) NOT NULL,
  `cliente_id` int(11) NOT NULL,
  `estado` enum('Pendiente','En Proceso','Revisión','Completada','Cancelada') NOT NULL DEFAULT 'Pendiente',
  `fecha_finalizacion` timestamp NULL DEFAULT NULL,
  `estado_auditoria` enum('Pendiente','En Proceso','Revisión','Completada','Cancelada') NOT NULL DEFAULT 'Pendiente',
  `normativa` VARCHAR(255) DEFAULT NULL,
  `normativa_version` VARCHAR(50) DEFAULT NULL,
  `nivel_conformidad` VARCHAR(100) DEFAULT NULL,
  `porcentaje_conformidad` DECIMAL(5,2) DEFAULT NULL,
  `porcentaje_progreso` DECIMAL(5,2) DEFAULT 0.00,
  `next_step_page` VARCHAR(255) DEFAULT NULL,
  `url_objetivo` varchar(255) DEFAULT NULL,
  `nombre_artefacto` varchar(255) DEFAULT NULL,
  `elementos_a_auditar` int(11) DEFAULT NULL,
  `elementos_totales` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `creador_id` (`creador_id`),
  KEY `cliente_id` (`cliente_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria_usuarios`
--

CREATE TABLE `auditoria_usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `auditoria_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `rol_secundario` enum('auditor','colaborador','programador','cliente') NOT NULL,
  PRIMARY KEY (`id`),
  KEY `auditoria_id` (`auditoria_id`),
  KEY `usuario_id` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `presupuestos`
--

CREATE TABLE `presupuestos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `tipo_auditoria` varchar(100) NOT NULL,
  `mensaje` text DEFAULT NULL,
  `fecha_solicitud` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(100) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `comentarios_auditoria`
--

CREATE TABLE `comentarios_auditoria` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `auditoria_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `comentario` text NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `auditoria_id` (`auditoria_id`),
  KEY `usuario_id` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `documentos_auditoria`
--

CREATE TABLE `documentos_auditoria` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `auditoria_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `nombre_archivo` varchar(255) NOT NULL,
  `ruta_archivo` varchar(255) NOT NULL,
  `tipo_mime` varchar(100) NOT NULL,
  `tamano_bytes` int(11) NOT NULL,
  `fecha_subida` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `auditoria_id` (`auditoria_id`),
  KEY `usuario_id` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mensajes_auditoria`
--

CREATE TABLE `mensajes_auditoria` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `auditoria_id` int(11) NOT NULL,
  `remitente_id` int(11) NOT NULL,
  `parent_message_id` int(11) DEFAULT NULL,
  `mensaje` text NOT NULL,
  `fecha_envio` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `auditoria_id` (`auditoria_id`),
  KEY `remitente_id` (`remitente_id`),
  KEY `parent_message_id` (`parent_message_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`);

--
-- Filtros para la tabla `auditorias`
--
ALTER TABLE `auditorias`
  ADD CONSTRAINT `auditorias_ibfk_1` FOREIGN KEY (`creador_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `auditorias_ibfk_2` FOREIGN KEY (`cliente_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `auditoria_usuarios`
--
ALTER TABLE `auditoria_usuarios`
  ADD CONSTRAINT `auditoria_usuarios_ibfk_1` FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `auditoria_usuarios_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `comentarios_auditoria`
--
ALTER TABLE `comentarios_auditoria`
  ADD CONSTRAINT `comentarios_auditoria_ibfk_1` FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comentarios_auditoria_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `documentos_auditoria`
--
ALTER TABLE `documentos_auditoria`
  ADD CONSTRAINT `documentos_auditoria_ibfk_1` FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `documentos_auditoria_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `mensajes_auditoria`
--
ALTER TABLE `mensajes_auditoria`
  ADD CONSTRAINT `mensajes_auditoria_ibfk_1` FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `mensajes_auditoria_ibfk_2` FOREIGN KEY (`remitente_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `mensajes_auditoria_ibfk_3` FOREIGN KEY (`parent_message_id`) REFERENCES `mensajes_auditoria` (`id`) ON DELETE CASCADE;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `normativa_puntos_control`
--

CREATE TABLE `normativa_puntos_control` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `normativa_nombre` varchar(50) NOT NULL,
  `normativa_version` varchar(50) NOT NULL,
  `punto_control_ref` varchar(20) NOT NULL,
  `descripcion` text NOT NULL,
  `nivel_conformidad` varchar(10) NOT NULL,
  `principio` varchar(100) DEFAULT NULL,
  `pauta` varchar(100) DEFAULT NULL,
  `bloque` varchar(100) DEFAULT NULL,
  `visual` BOOLEAN DEFAULT FALSE,
  `habla` BOOLEAN DEFAULT FALSE,
  `motriz` BOOLEAN DEFAULT FALSE,
  `cognitiva` BOOLEAN DEFAULT FALSE,
  `auditiva` BOOLEAN DEFAULT FALSE,
  PRIMARY KEY (`id`),
  KEY `normativa_nombre` (`normativa_nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `normativa_puntos_control`
--

INSERT INTO `normativa_puntos_control` (`normativa_nombre`, `normativa_version`, `punto_control_ref`, `descripcion`, `nivel_conformidad`, `principio`, `pauta`, `visual`,`habla`, `motriz`, `cognitiva`, `auditiva`) VALUES
('WCAG', '2.1', '1.1.1', 'Contenido no textual: Todo el contenido no textual que se presenta al usuario tiene una alternativa textual que cumple el mismo propósito.', 'A', 'Perceptible', 'Alternativas textuales', TRUE, FALSE, FALSE, FALSE, FALSE),
('WCAG', '2.1', '1.2.1', 'Solo audio y solo vídeo (pregrabado): Para los medios de solo audio y solo vídeo grabados, se proporciona una alternativa para los medios tempodependientes que presenta información equivalente.', 'A', 'Perceptible', 'Contenido multimedia tempodependiente', FALSE, FALSE, FALSE, FALSE, TRUE),
('WCAG', '2.1', '1.2.2', 'Subtítulos (grabados): Se proporcionan subtítulos para todo el contenido de audio grabado en medios sincronizados.', 'A', 'Perceptible','Contenido multimedia tempodependiente', FALSE, FALSE, FALSE, FALSE, TRUE),
('WCAG', '2.1', '1.2.3', 'Audiodescripción o Medio Alternativo (grabado): Se proporciona una alternativa para los medios tempodependientes o una audiodescripción del contenido de vídeo grabado para los medios sincronizados.', 'A', 'Perceptible', 'Contenido multimedia tempodependiente', TRUE, FALSE, FALSE, FALSE, FALSE),
('WCAG', '2.1', '1.2.4', 'Subtítulos (en vivo): El contenido multimedia en directo debe disponer de subtítulos sincronizados con la presentación multimedia donde se incluya toda la información auditiva relevante para su comprensión.', 'AA', 'Perceptible', 'Contenido multimedia tempodependiente', TRUE, FALSE, FALSE, FALSE, TRUE),
('WCAG', '2.1', '1.2.5', 'Audiodescripción (pregrabado): El contenido multimedia grabado (no en directo) debe disponer de una descripción en audio de toda la información visual relevante para su comprensión.', 'AA', 'Perceptible', 'Contenido multimedia tempodependiente', TRUE, FALSE, FALSE, FALSE, TRUE),
('WCAG', '2.1', '1.2.6', 'Lengua e signos (pregrabado): Se debe proporcionar una audiodescripción para todo el contenido de video pregrabado.', 'AAA', 'Perceptible','Contenido multimedia tempodependiente', TRUE, FALSE, FALSE, FALSE, TRUE),
('WCAG', '2.1', '1.2.7', 'Audiodescripción extendida (pregrabado): Se proporciona una audiodescripción extendida para todo el contenido de vídeo grabado en medios sincronizados cuando la pausa entre el diálogo o la narración es insuficiente para permitir que las audiodescripciones transmitan el sentido del vídeo.', 'AAA', 'Perceptible','Contenido multimedia tempodependiente', TRUE, FALSE, FALSE, FALSE, FALSE),
('WCAG', '2.1', '1.2.8', 'Alternativa de medios (pregrabado): Se proporciona una alternativa de medios para el contenido multimedia sincronizado grabado y para el contenido de vídeo grabado solo en vídeo.', 'AAA', 'Perceptible', 'Contenido multimedia tempodependiente', TRUE, FALSE, FALSE, TRUE, TRUE),
('WCAG', '2.1', '1.2.9', 'Solo audio (en vivo): Se proporciona una alternativa de medios para todo el contenido de audio en vivo.', 'AAA', 'Perceptible', 'Contenido multimedia tempodependiente', FALSE, FALSE, FALSE, FALSE, TRUE),
('WCAG', '2.1', '1.3.1', 'Información y relaciones: La información, la estructura y las relaciones transmitidas a través de la presentación pueden ser determinadas por software o están disponibles como texto.', 'A', 'Perceptible', 'Adaptable', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '1.3.2', 'Secuencia dignificativa: Cualquiera que sea el método de interacción, la presentación de información en la pantalla siempre debe tener una secuencia lógica.', 'A', 'Perceptible', 'Adaptable', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '1.3.3', 'Caracteres de entrada: Los caracteres de entrada que son parte de un componente de la interfaz de usuario tienen un nombre que puede ser determinado programáticamente, y el nombre es el mismo que el texto presentado visualmente.', 'A', 'Perceptible', 'Adaptable', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '1.3.4', 'Orientación: El contenido no restringe su vista y operación a una sola orientación de pantalla, como vertical u horizontal, a menos que una orientación de pantalla específica sea esencial.', 'AA', 'Perceptible', 'Adaptable', TRUE, FALSE, TRUE, FALSE, FALSE),
('WCAG', '2.1', '1.3.5', 'Identificar el propósito de la entrada: El propósito de cada campo de entrada que recopila información sobre el usuario puede ser determinado programáticamente cuando: El campo de entrada sirve a un propósito identificado en la sección Propósitos de entrada para componentes de la interfaz de usuario; y El contenido se implementa utilizando tecnologías que admiten la identificación del significado previsto de los datos de entrada del formulario.', 'AA', 'Perceptible', 'Adaptable', TRUE,FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '1.3.6', 'Identificar el propósito: El uso de símbolos y elementos fácilmente identificables en una interfaz es un comienzo, pero no garantiza que todos comprendan la información. Habilitar personalizaciones (ejemplo: una persona que cierra un anuncio o reduce la cantidad de información en la pantalla) aumenta la capacidad cognitiva de algunas personas (consulte los criterios completos).', 'AAA', 'Perceptible', 'Adaptable', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '1.4.1', 'Uso del color: El color no se utiliza como único medio visual para transmitir información, indicar una acción, solicitar una respuesta o distinguir un elemento visual.', 'A', 'Perceptible', 'Distinguible', TRUE, FALSE, FALSE, FALSE, FALSE),
('WCAG', '2.1', '1.4.2', 'Control del audio: Si cualquier audio en una página web se reproduce automáticamente durante más de 3 segundos, existe un mecanismo para pausarlo o detenerlo, o un mecanismo para controlar el volumen del sistema independientemente del nivel de volumen general del sistema.', 'A', 'Perceptible', 'Distinguible', FALSE,FALSE, FALSE, FALSE, TRUE),
('WCAG', '2.1', '1.4.3', 'Contraste (mínimo): La presentación visual de texto e imágenes de texto tiene una relación de contraste de al menos 4.5:1.', 'AA', 'Perceptible','Distinguible', TRUE, FALSE, FALSE, FALSE, FALSE),
('WCAG', '2.1', '1.4.4', 'Cambio de tamaño del texto: El texto se puede cambiar de tamaño sin tecnología de asistencia hasta un 200 por ciento sin pérdida de contenido o funcionalidad.', 'AA', 'Perceptible', 'Distinguible', TRUE, FALSE, FALSE, FALSE, FALSE),
('WCAG', '2.1', '1.4.5', 'Imágenes de texto: Si se utilizan imágenes de texto, se proporciona una alternativa textual que cumple el mismo propósito.', 'AA', 'Perceptible','Distinguible', TRUE, FALSE, FALSE, FALSE, FALSE),
('WCAG', '2.1', '1.4.6', 'Contraste (mejorado): La presentación visual de texto e imágenes de texto tiene una relación de contraste de al menos 7:1, excepto para texto grande, texto incidental y logotipos.', 'AAA', 'Perceptible', 'Distinguible', TRUE, FALSE, FALSE, FALSE, FALSE),
('WCAG', '2.1', '1.4.7', 'Contraste (texto grande): El texto grande tiene una relación de contraste de al menos 3:1 con los colores adyacentes.', 'AA', 'Perceptible','Distinguible', TRUE, FALSE, FALSE, FALSE, FALSE),
('WCAG', '2.1', '1.4.8', 'Texto visualmente oculto: El contenido visualmente oculto no es visible para los usuarios que no utilizan tecnologías de asistencia.', 'AAA','Perceptible', 'Distinguible', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '1.4.9', 'Uso del color (Mejorado): El color no se utiliza como único medio visual para transmitir información, indicar una acción o distinguir un elemento visual.', 'AAA', 'Perceptible', 'Distinguible', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '1.4.10', 'Reajuste: El contenido puede presentarse sin pérdida de información o funcionalidad, y sin requerir desplazamiento en dos dimensiones para el contenido de desplazamiento vertical a un ancho equivalente a 320 píxeles CSS o para el contenido de desplazamiento horizontal a una altura equivalente a 256 píxeles CSS.','AA', 'Perceptible', 'Distinguible', TRUE, FALSE, FALSE, FALSE, FALSE),
('WCAG', '2.1', '1.4.11', 'Contraste no textual: La presentación visual de lo siguiente tiene una relación de contraste de al menos 3:1 con los colores adyacentes: componentes de la interfaz de usuario, objetos gráficos.', 'AA', 'Perceptible', 'Distinguible', TRUE, FALSE, FALSE, FALSE, FALSE),
('WCAG', '2.1', '1.4.12', 'Espaciado del texto: En el contenido implementado utilizando lenguajes de marcado que admiten las siguientes propiedades de estilo de texto, no se produce pérdida de contenido o funcionalidad al establecer todas las siguientes y al no cambiar ninguna otra propiedad de estilo: Altura de línea (interlineado) a al menos 1.5 veces el tamaño de la fuente; Espaciado después de los párrafos a al menos 2 veces el tamaño de la fuente; Espaciado entre letras (tracking) a al menos 0.12 veces el tamaño de la fuente; Espaciado entre palabras a al menos 0.16 veces el tamaño de la fuente.', 'AA', 'Perceptible', 'Distinguible', TRUE, FALSE, FALSE, FALSE, FALSE),
('WCAG', '2.1', '1.4.13', 'Contenido al pasar el ratón o al enfocar: Cuando al recibir y luego eliminar el puntero del ratón o el foco del teclado se activa contenido adicional para que se vuelva visible y luego se oculte, se cumplen las siguientes condiciones: Descartable, Flotante, Persistente.', 'AA', 'Perceptible', 'Distinguible', TRUE,FALSE, FALSE, FALSE, FALSE),
('WCAG', '2.1', '2.1.1', 'Teclado: Toda la funcionalidad del contenido es operable a través de una interfaz de teclado sin requerir tiempos específicos para las pulsaciones de teclas individuales.', 'A', 'Operable', 'Accesible por teclado', FALSE, FALSE, TRUE, FALSE, FALSE),
('WCAG', '2.1', '2.1.2', 'Sin trampa teclado: Al interactuar a través del teclado, la navegación a través de todos los elementos en los que se puede hacer clic debe ocurrir sin ningún bloqueo o interrupción.', 'A', 'Operable', 'Accesible por teclado', TRUE, FALSE, TRUE, TRUE, FALSE),
('WCAG', '2.1', '2.1.3', 'Teclado (Sin excepciones): odas las funciones deben activarse a través del teclado, sin excepción.', 'AAA', 'Operable', 'Accesible por teclado',TRUE, FALSE, TRUE, FALSE, FALSE),
('WCAG', '2.1', '2.1.4', 'Atajos de teclado de caracteres: Si se implementa un atajo de teclado usando solo caracteres (mayúsculas y minúsculas), puntuación, números o símbolos, entonces al menos una de las siguientes es verdadera: Desactivar, Reasignar o Interfaz de usuario.', 'A', 'Operable', 'Accesible por teclado', FALSE, FALSE, TRUE,TRUE, FALSE),
('WCAG', '2.1', '2.2.1', 'Tiempo ajustable: Si se proporciona un límite de tiempo para completar una tarea, el usuario tiene la opción de desactivar el límite de tiempo, extenderlo o recibir una advertencia antes de que se aplique el límite.', 'A', 'Operable', 'Tiempo ajustable', FALSE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.2.2', 'Pausar, detener, ocultar: Para los contenidos que parpadean o se mueven automáticamente, el usuario puede pausar, detener o ocultar el contenido.', 'A', 'Operable', 'Tiempo ajustable', FALSE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.2.3', 'Sin límite de tiempo: Ninguna funcionalidad en pantalla debe tener ningún tipo de ejecución tras su cumplimiento en un cierto período de tiempo.', 'AAA', 'Operable', 'Tiempo ajustable', TRUE, FALSE, TRUE, TRUE, FALSE),
('WCAG', '2.1', '2.2.4', 'Interrupciones: Cualquier tipo de interrupción (ejemplo: mensajes de alerta en un chat) que pueda confundir a alguien, debe tener una opción que permita su desconexión o postergación, salvo que se trate de una emergencia que preserve la salud, seguridad o propiedad de la persona.', 'AAA', 'Operable', 'Tiempo ajustable', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.2.5', 'Nueva autentificación: Cuando caduca una sesión autenticada, cualquier persona que haya iniciado sesión debe poder continuar con su actividad, sin pérdida de datos, al realizar una nueva autenticación en el entorno.', 'AAA', 'Operable', 'Tiempo ajustable', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.2.6', 'Límites de tiempo: Si hay inactividad (menos de 20 horas) y esto da como resultado la pérdida de datos previamente llenados, se debe enviar un mensaje en la pantalla informando a la persona que estos datos se perderán.', 'AAA', 'Operable', 'Tiempo ajustable', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.3.1', 'Tres destellos o por debajo del límite: Ningún contenido de la página debe parpadear más de 3 veces por segundo, a menos que los flashes tengan poco contraste o poco rojo (consulte los criterios completos)..', 'A', 'Operable', 'Evitar convulsiones y reacciones físicas adversas', FALSE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.3.2', 'Tres destellos: Ningún contenido de la página debe parpadear más de 3 veces por segundo, sin excepción.', 'AAA', 'Operable', 'Evitar convulsiones y reacciones físicas adversas', FALSE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.3.3', 'Animaciones de interacción: Cualquier tipo de animación interactiva (no imprescindible) y desencadenada por la persona (ejemplo: scroll con efecto de paralaje) debe tener una forma sencilla de desactivarse.', 'AAA', 'Operable', 'Evitar convulsiones y reacciones físicas adversas', FALSE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.4.1', 'Ignorar bloques: Se debe proporcionar un tipo de control para que las personas puedan ignorar cierto contenido repetitivo (ejemplo: un menú de navegación).', 'A', 'Operable', 'Navegable', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.4.2', 'Título de página: Todas las pantallas deben tener un título principal y describir claramente su propósito..', 'A', 'Operable', 'Navegable', TRUE,FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.4.3', 'Ordeb dek foco: La interacción de los elementos enfocables en la pantalla debe ser siempre secuencial y lógica según el contenido presentado.','A', 'Operable', 'Navegable', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.4.4', 'Propósito de los enlaces (en contexto): El propósito de cada enlace se puede determinar a partir del texto del enlace por sí solo o del texto del enlace junto con su contexto determinado por software, excepto cuando el propósito del enlace sería ambiguo para los usuarios en general.', 'A', 'Operable', 'Navegable', TRUE,FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.4.5', 'Múltuples vías: Las personas siempre deben tener más de una opción para encontrar un contenido en particular.', 'AA', 'Operable', 'Navegable',TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.4.6', 'Encabezados y etiquetas: Todos los títulos (diferentes niveles) y etiquetas (campos de formularios) deben describir claramente el propósito de los contenidos o agrupaciones en los elementos de la pantalla, sin ambigüedad en su comprensión.', 'AA', 'Operable', 'Navegable', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.4.7', 'Foco visible: Al interactuar con el teclado, cualquier persona debería poder identificar su ubicación espacial en la pantalla a través de un enfoque (visible) que identifique su ubicación.', 'AA', 'Operable', 'Navegable', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.4.8', 'Ubicación: Cualquiera debería poder ubicarse u orientarse fácilmente en cualquier parte de la pantalla o en un conjunto de pantallas.', 'AAA','Operable', 'Navegable', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.4.9', 'Propósito del enlace (solo enlace): El propósito de un enlace debe determinarse a partir del texto del propio enlace.', 'AAA', 'Operable','Navegable', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.4.10', 'Encabezados de sección: Siempre que el contenido de la pantalla se divida en secciones, estas deben tener títulos claros, con niveles de jerarquía bien definidos, que faciliten la identificación de áreas.', 'AAA', 'Operable', 'Navegable', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.2', '2.4.11', 'Enfoque no oculto (Mínimo): Cuando un componente de la interfaz de usuario recibe el foco del teclado, al menos una parte del indicador de foco no está oculta por el contenido creado por el autor.', 'AA', 'Operable', 'Navegable', TRUE, FALSE, TRUE, TRUE, FALSE),
('WCAG', '2.2', '2.4.12', 'Enfoque no oculto (Mejorado): Cuando un componente de la interfaz de usuario recibe el foco del teclado, ninguna parte del indicador de foco está oculta por el contenido creado por el autor.', 'AAA', 'Operable', 'Navegable', TRUE, FALSE, TRUE, TRUE, FALSE),
('WCAG', '2.2', '2.4.13', 'Apariencia del foco: Cuando el indicador de foco del teclado es visible, un área del indicador de foco cumple con todo lo siguiente: es al menos tan grande como el área de un perímetro de 2 píxeles CSS de grosor del componente o subcomponente sin foco, y tiene una relación de contraste de al menos 3:1 entre los mismos píxeles en los estados con y sin foco.', 'AAA', 'Operable', 'Navegable', TRUE, FALSE, TRUE, TRUE, FALSE),
('WCAG', '2.1', '2.5.1', 'Gestos de puntero: Toda la funcionalidad que utiliza gestos multipunto o basados en rutas para su operación puede ser operada con un solo puntero sin un gesto basado en rutas, a menos que un gesto multipunto o basado en rutas sea esencial.', 'A', 'Operable', 'Modalidades de entrada', FALSE, FALSE, TRUE, FALSE, FALSE),
('WCAG', '2.1', '2.5.2', 'Cancelación de puntero: Para la funcionalidad que puede ser operada usando un solo puntero, al menos una de las siguientes es verdadera: Sin evento de bajada, Abortar o Deshacer, o Esencial.', 'A', 'Operable', 'Modalidades de entrada', FALSE, FALSE, TRUE, FALSE, FALSE),
('WCAG', '2.1', '2.5.3', 'Etiqueta en el nombre: Para los componentes de la interfaz de usuario con etiquetas que incluyen texto o imágenes de texto, el nombre contiene el texto que se presenta visualmente.', 'A', 'Operable', 'Modalidades de entrada', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '2.5.4', 'Activación por movimiento: La funcionalidad que puede ser operada por el movimiento del dispositivo o el movimiento del usuario también puede ser operada por componentes de la interfaz de usuario, y la activación por movimiento puede ser deshabilitada para prevenir la activación accidental, excepto cuando: La interfaz está deshabilitada, o Esencial.', 'A', 'Operable', 'Modalidades de entrada', FALSE, FALSE, TRUE, FALSE, FALSE),
('WCAG', '2.1', '2.5.5', 'Tamaño del objetivo: El tamaño del objetivo para las entradas de puntero es de al menos 44 por 44 píxeles CSS, excepto cuando: Equivalente, En línea, Control del agente de usuario o Esencial.', 'AAA', 'Operable', 'Modalidades de entrada', FALSE, FALSE, TRUE, FALSE, FALSE),
('WCAG', '2.1', '2.5.6', 'Mecanismos de entrada concurrentes: El contenido web no restringe el uso de las modalidades de entrada disponibles en la plataforma de un usuario, excepto cuando la restricción es esencial, o para garantizar la seguridad del contenido, o para respetar la configuración del usuario.', 'AAA', 'Operable','Modalidades de entrada', FALSE, FALSE, TRUE, FALSE, FALSE),
('WCAG', '2.2', '2.5.7', 'Movimiento de arrastre: Cualquier funcionalidad que dependa de un movimiento de arrastrar y soltar también debe recibir un método de uso alternativo para que la operación también se lleve a cabo haciendo clic o tocando.', 'AAA', 'Operable', 'Modalidades de entrada', TRUE, FALSE, TRUE, TRUE, FALSE),
('WCAG', '2.2', '2.5.8', 'Tamaño del objetivo (mínimo): El tamaño del objetivo para las entradas de puntero es de al menos 24 por 24 píxeles CSS, excepto cuando: Espaciado, Equivalente o En línea.', 'AA', 'Operable', 'Modalidades de entrada', TRUE, FALSE, TRUE, FALSE, FALSE),
('WCAG', '2.1', '3.1.1', 'Idioma de la página: Declarar correctamente el idioma de la pantalla hace que los lectores de pantalla usen una entonación correcta para citar el contenido. Declararlos siempre.', 'A', 'Comprensible', 'Legible', TRUE, FALSE, TRUE, FALSE, FALSE),
('WCAG', '2.1', '3.1.2', 'Idioma de las partes: El idioma de una palabra o frase en particular que contenga un idioma diferente al original en la pantalla, debe estar definido e identificado correctamente para que también se produzca la entonación correcta y la pronunciación adecuada a través de lectores de pantalla.', 'AA', 'Comprensible','Legible', TRUE, FALSE, TRUE, FALSE, FALSE),
('WCAG', '2.1', '3.1.3', 'Palabras inusuales: El uso de jerga, metáforas y figuras retóricas puede ser un obstáculo para la comprensión de la información, en este sentido se debe proporcionar una forma de traducción o explicación de la información (ejemplo: enlace para acceder a un glosario).', 'AAA', 'Comprensible', 'Legible', TRUE, FALSE,TRUE, FALSE, FALSE),
('WCAG', '2.1', '3.1.4', 'Abreviaturas: Una abreviatura o acrónimo no siempre es comprensible para todas las personas, en este sentido, se debe proporcionar una forma de identificar su significado real (ejemplo: enlace para acceder a una tabla \'desde-hasta\').', 'AAA', 'Comprensible', 'Legible', TRUE, FALSE, TRUE, FALSE, FALSE),
('WCAG', '2.1', '3.1.5', 'Nivel de lectura: Si un determinado contenido es tan complejo que una persona con educación primaria completa * no es capaz de entenderlo, será necesario revisarlo o utilizar contenido complementario que facilite su comprensión.', 'AAA', 'Comprensible', 'Legible', TRUE, FALSE, TRUE, FALSE, FALSE),
('WCAG', '2.1', '3.1.6', 'Pronunciació: Las palabras regionales específicas y los nombres propios a menudo tienen promociones específicas. Debe proporcionarse una forma que permita la correcta comprensión de la pronunciación en algunos casos.', 'AAA', 'Comprensible', 'Legible', TRUE, FALSE, TRUE, FALSE, FALSE),
('WCAG', '2.1', '3.2.1', 'Al recibir el foco: Cuando cualquier componente recibe el foco, no inicia un cambio de contexto.', 'A', 'Comprensible', 'Predecible', FALSE,FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '3.2.2', 'Al introducir datos: Cambiar la configuración de cualquier componente de la interfaz de usuario no causa automáticamente un cambio de contexto a menos que el usuario haya sido advertido del comportamiento antes de usar el componente.', 'A', 'Comprensible', 'Predecible', FALSE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '3.2.3', 'Navegación consistente: Los mecanismos de navegación que se repiten en varias páginas web dentro de un conjunto de páginas web aparecen en el mismo orden relativo cada vez que se repiten, a menos que el usuario inicie un cambio.', 'AA', 'Comprensible', 'Predecible', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '3.2.4', 'Identificación consistente: Los componentes que tienen la misma funcionalidad dentro de un conjunto de páginas web se identifican de manera consistente.', 'AA', 'Comprensible', 'Predecible', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '3.2.5', 'Cambio bajo solicitud: Cualquier cambio de contexto que pueda desorientar a las personas, solo debe ocurrir cuando lo solicite la persona que lo utiliza (ejemplo: un botón para confirmar una acción).', 'AAA', 'Comprensible', 'Predecible', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '3.2.6', 'Ayuda Consistente: Si se proporcionan algunas opciones de ayuda en una pantalla (ejemplo: datos de contacto humano), este mismo formato debe ser el mismo en todas las demás pantallas donde se proporciona ayuda.', 'A', 'Comprensible', 'Predecible', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '3.3.1', 'Identificación de errores: Si se detecta automáticamente un error de entrada, el elemento que está en error se identifica y el error se describe al usuario en texto.', 'A', 'Comprensible', 'Ayuda en la entrada', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '3.3.2', 'Etiquetas o instrucciones: Se proporcionan etiquetas o instrucciones cuando el contenido requiere la entrada del usuario.', 'A', 'Comprensible','Ayuda en la entrada', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '3.3.3', 'Sugerencia de error: Si se detecta automáticamente un error de entrada y se conocen sugerencias para la corrección, se proporcionan las sugerencias al usuario, a menos que ponga en peligro la seguridad o el propósito del contenido.', 'AA', 'Comprensible', 'Ayuda en la entrada', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '3.3.4', 'Prevención de errores (Legal, Financiero, Datos): Para las páginas web que requieren que el usuario envíe compromisos legales o transacciones financieras, datos controlables por el usuario, o para eliminar o modificar datos controlables por el usuario, al menos una de las siguientes es verdadera: Las presentaciones son reversibles; Los datos introducidos por el usuario se comprueban en busca de errores de entrada y se le da al usuario la oportunidad de corregirlos; Hay un mecanismo disponible para revisar, confirmar y corregir la información antes de la presentación final.', 'AA', 'Comprensible', 'Ayuda en la entrada', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '3.3.5', 'Ayuda: La ayuda sensible al contexto está disponible.', 'AAA', 'Comprensible', 'Ayuda en la entrada', TRUE, FALSE, TRUE, TRUE, FALSE),
('WCAG', '2.2', '3.3.6', 'Prevención de errores (todos): Se debe proporcionar un formulario de confirmación de datos o la posibilidad de cancelar el envío, siempre que los campos del formulario requieran el llenado de datos (cualquier tipo de datos).', 'AAA', 'Comprensible', 'Ayuda en la entrada', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.2', '3.3.7', 'Entrada redundante: Al completar un formulario dividido en etapas, los datos ingresados ​​deben solicitarse solo una vez durante el proceso, a menos que sea imprescindible (ejemplo: volver a ingresar una contraseña para su confirmación).','A', 'Comprensible', 'Ayuda en la entrada', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.2', '3.3.8', 'Autentificación accesible (mínimo):  Las funciones que facilitan la escritura de contraseñas en los campos de inicio de sesión (ejemplo: posibilidad de copiar y pegar) no deben eliminarse sin que exista una justificación coherente para su eliminación.', 'AA', 'Comprensible', 'Ayuda en la entrada', TRUE, FALSE,TRUE, TRUE, FALSE),
('WCAG', '2.2', '3.3.9', 'Autentificación accesible (mejorado):  El criterio 3.3.8 permite algunas excepciones. En este caso, no hay excepciones.', 'AAA', 'Comprensible','Ayuda en la entrada', TRUE, FALSE, TRUE, TRUE, FALSE),
('WCAG', '2.2', '3.3.7', 'Entrada redundante: La información introducida previamente por el usuario o proporcionada a este que se requiere que se introduzca de nuevo en el mismo proceso se rellena automáticamente o está disponible para que el usuario la seleccione, excepto cuando volver a introducirla es esencial.', 'A', 'Comprensible', 'Ayuda en la entrada', FALSE, FALSE, TRUE, TRUE, FALSE),
('WCAG', '2.2', '3.3.8', 'Autenticación accesible (Mínimo): No se requiere una prueba de función cognitiva (por ejemplo, recordar una contraseña, resolver un rompecabezas) para la autenticación a menos que haya un método de autenticación alternativo disponible que no dependa de una prueba de función cognitiva, o un mecanismo disponible para ayudar al usuario a completar la prueba de función cognitiva.', 'AA', 'Comprensible', 'Ayuda en la entrada', FALSE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.2', '3.3.9', 'Autenticación accesible (Mejorado): No se requiere una prueba de función cognitiva para la autenticación a menos que haya un método de autenticación alternativo disponible que no dependa de una prueba de función cognitiva, o un mecanismo disponible para ayudar al usuario a completar la prueba de función cognitiva, y la prueba de función cognitiva no se requiere para la reautenticación.', 'AAA', 'Comprensible', 'Ayuda en la entrada', FALSE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '4.1.1', 'Análisis de nombre, rol, valor: Los componentes de la interfaz de usuario tienen un nombre que puede ser determinado programáticamente, y el nombre es el mismo que el texto presentado visualmente.', 'A', 'Robusto', 'Compatible', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '4.1.2', 'Nombre, rol, valor (sin excepciones): Todos los componentes de la interfaz de usuario tienen un nombre que puede ser determinado programáticamente, y el nombre es el mismo que el texto presentado visualmente.', 'AA', 'Robusto', 'Compatible', TRUE, FALSE, FALSE, TRUE, FALSE),
('WCAG', '2.1', '4.1.3', 'Mensajes de estado: En el contenido implementado utilizando lenguajes de marcado, los mensajes de estado pueden ser determinados programáticamente a través de roles o propiedades de tal manera que puedan presentarse al usuario mediante tecnologías de asistencia sin recibir el foco.', 'AA', 'Robusto','Compatible', TRUE, FALSE, FALSE, TRUE, FALSE);


-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria_muestra`
--

CREATE TABLE `auditoria_muestra` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `auditoria_id` int(11) NOT NULL,
  `tipo_elemento` enum('URL','Pantalla','Sección') NOT NULL,
  `descripcion_elemento` varchar(255) NOT NULL,
  `notas` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `auditoria_id` (`auditoria_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Filtros para la tabla `auditoria_muestra`
--
ALTER TABLE `auditoria_muestra`
  ADD CONSTRAINT `auditoria_muestra_ibfk_1` FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias` (`id`) ON DELETE CASCADE;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria_resultados`
--

CREATE TABLE `auditoria_resultados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `auditoria_id` int(11) NOT NULL,
  `punto_control_id` int(11) NOT NULL,
  `muestra_id` int(11) NOT NULL,
  `resultado` enum('No Evaluado','Cumple','No Cumple','No Aplica','No Seguro','Pendiente') NOT NULL DEFAULT 'No Evaluado',
  `observaciones` text DEFAULT NULL,
  `fecha_evaluacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `auditoria_punto_muestra_unico` (`auditoria_id`,`punto_control_id`,`muestra_id`),
  KEY `punto_control_id` (`punto_control_id`),
  KEY `muestra_id` (`muestra_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes_contactos`
--

CREATE TABLE `clientes_contactos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) NOT NULL,
  `auditor_id` int(11) DEFAULT NULL,
  `usuario_asociado_id` int(11) DEFAULT NULL,
  `nombre_contacto` varchar(255) NOT NULL,
  `email_contacto` varchar(255) DEFAULT NULL,
  `telefono_contacto` varchar(20) DEFAULT NULL,
  `cargo_contacto` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `auditor_id` (`auditor_id`),
  KEY `usuario_asociado_id` (`usuario_asociado_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Filtros para la tabla `clientes_contactos`
--
ALTER TABLE `clientes_contactos`
  ADD CONSTRAINT `clientes_contactos_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `clientes_contactos_ibfk_2` FOREIGN KEY (`auditor_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `clientes_contactos_ibfk_3` FOREIGN KEY (`usuario_asociado_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `auditoria_resultados`
--
ALTER TABLE `auditoria_resultados`
  ADD CONSTRAINT `auditoria_resultados_ibfk_1` FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `auditoria_resultados_ibfk_2` FOREIGN KEY (`punto_control_id`) REFERENCES `normativa_puntos_control` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `auditoria_resultados_ibfk_3` FOREIGN KEY (`muestra_id`) REFERENCES `auditoria_muestra` (`id`) ON DELETE CASCADE;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria_hallazgos`
--

CREATE TABLE `auditoria_hallazgos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `auditoria_id` int(11) NOT NULL,
  `muestra_id` int(11) NOT NULL,
  `punto_control_id` int(11) NOT NULL,
  `criterio_resultado_id` int(11) DEFAULT NULL,
  `Criterio_exito` varchar(255) DEFAULT NULL,
  `descripcion_hallazgo` text NOT NULL,
  `pasos_reproducir` text DEFAULT NULL,
  `resultado_actual` text DEFAULT NULL,
  `resultado_esperado` text DEFAULT NULL,
  `tipo_evidencia` varchar(50) DEFAULT NULL,
  `ruta_evidencia` varchar(255) DEFAULT NULL,
  `impacto_funcional` text DEFAULT NULL,
  `severidad` enum('Baja','Media','Alta','Crítica') NOT NULL DEFAULT 'Media',
  `discapacidades_afectadas` text DEFAULT NULL,
  `recomendacion` text DEFAULT NULL,
  `prioridad` enum('Baja','Media','Alta','Crítica') NOT NULL DEFAULT 'Media',
  `estado_hallazgo` enum('Pendiente','En Corrección','Verificado') NOT NULL DEFAULT 'Pendiente',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `auditoria_id` (`auditoria_id`),
  KEY `muestra_id` (`muestra_id`),
  KEY `punto_control_id` (`punto_control_id`),
  KEY `criterio_resultado_id` (`criterio_resultado_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `auditorias`
  ADD `entorno_navegador` VARCHAR(100) DEFAULT NULL,
  ADD `entorno_editor` VARCHAR(100) DEFAULT NULL,
  ADD `entorno_dispositivo_app` VARCHAR(100) DEFAULT NULL,
  ADD `entorno_nombre_navegador_editor` VARCHAR(100) DEFAULT NULL,
  ADD `entorno_version_navegador_editor` VARCHAR(50) DEFAULT NULL,
  ADD `entorno_detalles_pantalla` TEXT DEFAULT NULL,
  ADD `alcance_estandar` VARCHAR(50) DEFAULT NULL,
  ADD `alcance_version` VARCHAR(50) DEFAULT NULL,
  ADD `alcance_nivel_conformidad_adicional` VARCHAR(10) DEFAULT NULL,
  ADD `alcance_normativas` TEXT DEFAULT NULL,
  ADD `alcance_tipo_analisis` TEXT DEFAULT NULL,
  ADD `documentacion_entregable` TEXT DEFAULT NULL,
  ADD `cronologia_inicio` DATE DEFAULT NULL,
  ADD `cronologia_entrega_provisional` DATE DEFAULT NULL,
  ADD `cronologia_entrega_definitiva` DATE DEFAULT NULL,
  ADD `active_audit_tab` VARCHAR(50) DEFAULT NULL,
  ADD `acuerdo_estado` ENUM('no_enviado', 'pendiente', 'aceptado', 'rechazado', 'modificado') NOT NULL DEFAULT 'no_enviado';

CREATE TABLE `auditoria_entorno_tecnologia` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `auditoria_id` INT(11) NOT NULL,
  `tipo_tecnologia` VARCHAR(100) NOT NULL,
  `nombre_tecnologia` VARCHAR(100) DEFAULT NULL,
  `version_tecnologia` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `auditoria_entorno_dispositivos` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `auditoria_id` INT(11) NOT NULL,
  `tipo_dispositivo` VARCHAR(100) NOT NULL,
  `sistema_operativo` VARCHAR(100) DEFAULT NULL,
  `version_so` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Filtros para la tabla `auditoria_hallazgos`
--
ALTER TABLE `auditoria_hallazgos`
  ADD CONSTRAINT `auditoria_hallazgos_ibfk_1` FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `auditoria_hallazgos_ibfk_2` FOREIGN KEY (`muestra_id`) REFERENCES `auditoria_muestra` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `auditoria_hallazgos_ibfk_3` FOREIGN KEY (`punto_control_id`) REFERENCES `normativa_puntos_control` (`id`) ON DELETE CASCADE;

CREATE TABLE `auditoria_historial_estado` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `auditoria_id` int(11) NOT NULL,
  `estado_anterior` enum('Pendiente','En Proceso','Revisión','Completada','Cancelada') DEFAULT NULL,
  `estado_nuevo` enum('Pendiente','En Proceso','Revisión','Completada','Cancelada') NOT NULL,
  `fecha_cambio` timestamp NOT NULL DEFAULT current_timestamp(),
  `usuario_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `auditoria_id` (`auditoria_id`),
  KEY `usuario_id` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `auditoria_historial_estado`
  ADD CONSTRAINT `auditoria_historial_estado_ibfk_1` FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `auditoria_historial_estado_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

CREATE TABLE `notificaciones` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` INT(11) NOT NULL,
  `auditoria_id` INT(11) NOT NULL,
  `mensaje` VARCHAR(255) NOT NULL,
  `enlace` VARCHAR(255) NOT NULL,
  `leida` BOOLEAN NOT NULL DEFAULT FALSE,
  `fecha_creacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `auditoria_id` (`auditoria_id`),
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `auditoria_acuerdo_historial` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `auditoria_id` INT(11) NOT NULL,
  `usuario_id` INT(11) NOT NULL,
  `decision` ENUM('aceptado', 'rechazado') NOT NULL,
  `comentarios` TEXT DEFAULT NULL,
  `fecha_decision` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `evaluacion_directa_resultados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `auditoria_id` int(11) NOT NULL,
  `punto_control_id` int(11) NOT NULL,
  `resultado` enum('No Evaluado','Cumple','No Cumple','No Aplica','No Seguro') NOT NULL DEFAULT 'No Evaluado',
  `comentarios` text DEFAULT NULL,
  `fecha_evaluacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `auditoria_punto_control_unico` (`auditoria_id`,`punto_control_id`),
  KEY `punto_control_id` (`punto_control_id`),
  CONSTRAINT `evaluacion_directa_resultados_ibfk_1` FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias` (`id`) ON DELETE CASCADE,
  CONSTRAINT `evaluacion_directa_resultados_ibfk_2` FOREIGN KEY (`punto_control_id`) REFERENCES `normativa_puntos_control` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


