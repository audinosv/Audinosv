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
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol_id` int(11) NOT NULL,
  `persona_contacto` varchar(100) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `creador_id` int(11) DEFAULT NULL,
  `estado_cliente` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `rol_id` (`rol_id`)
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
  `nivel_conformidad` VARCHAR(100) DEFAULT NULL,
  `porcentaje_conformidad` DECIMAL(5,2) DEFAULT NULL,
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
  `mensaje` text NOT NULL,
  `fecha_envio` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `auditoria_id` (`auditoria_id`),
  KEY `remitente_id` (`remitente_id`)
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
  ADD CONSTRAINT `mensajes_auditoria_ibfk_2` FOREIGN KEY (`remitente_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `normativa_puntos_control`
--

CREATE TABLE `normativa_puntos_control` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `normativa_nombre` varchar(255) NOT NULL,
  `punto_control_ref` varchar(20) NOT NULL,
  `descripcion` text NOT NULL,
  `nivel_conformidad` varchar(10) NOT NULL,
  `categoria` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `normativa_nombre` (`normativa_nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `normativa_puntos_control`
--

INSERT INTO `normativa_puntos_control` (`normativa_nombre`, `punto_control_ref`, `descripcion`, `nivel_conformidad`, `categoria`) VALUES
('WCAG 2.1 AA', '1.1.1', 'Contenido no textual: Todo el contenido no textual que se presenta al usuario tiene una alternativa textual que cumple el mismo propósito.', 'A', 'Perceptible'),
('WCAG 2.1 AA', '1.2.1', 'Solo audio y solo vídeo (grabado): Para los medios de solo audio y solo vídeo grabados, se proporciona una alternativa para los medios tempodependientes que presenta información equivalente.', 'A', 'Perceptible'),
('WCAG 2.1 AA', '1.2.2', 'Subtítulos (grabados): Se proporcionan subtítulos para todo el contenido de audio grabado en medios sincronizados.', 'A', 'Perceptible'),
('WCAG 2.1 AA', '1.2.3', 'Audiodescripción o Medio Alternativo (grabado): Se proporciona una alternativa para los medios tempodependientes o una audiodescripción del contenido de vídeo grabado para los medios sincronizados.', 'A', 'Perceptible'),
('WCAG 2.1 AA', '1.3.1', 'Información y relaciones: La información, la estructura y las relaciones transmitidas a través de la presentación pueden ser determinadas por software o están disponibles como texto.', 'A', 'Perceptible'),
('WCAG 2.1 AA', '1.4.1', 'Uso del color: El color no se utiliza como único medio visual para transmitir información, indicar una acción, solicitar una respuesta o distinguir un elemento visual.', 'A', 'Perceptible'),
('WCAG 2.1 AA', '1.4.2', 'Control del audio: Si cualquier audio en una página web se reproduce automáticamente durante más de 3 segundos, existe un mecanismo para pausarlo o detenerlo, o un mecanismo para controlar el volumen del sistema independientemente del nivel de volumen general del sistema.', 'A', 'Perceptible'),
('WCAG 2.1 AA', '1.4.3', 'Contraste (mínimo): La presentación visual de texto e imágenes de texto tiene una relación de contraste de al menos 4.5:1.', 'AA', 'Perceptible'),
('WCAG 2.1 AA', '1.4.4', 'Cambio de tamaño del texto: El texto se puede cambiar de tamaño sin tecnología de asistencia hasta un 200 por ciento sin pérdida de contenido o funcionalidad.', 'AA', 'Perceptible'),
('WCAG 2.1 AA', '2.1.1', 'Teclado: Toda la funcionalidad del contenido es operable a través de una interfaz de teclado sin requerir tiempos específicos para las pulsaciones de teclas individuales.', 'A', 'Operable'),
('WCAG 2.1 AA', '2.4.4', 'Propósito de los enlaces (en contexto): El propósito de cada enlace se puede determinar a partir del texto del enlace por sí solo o del texto del enlace junto con su contexto determinado por software, excepto cuando el propósito del enlace sería ambiguo para los usuarios en general.', 'A', 'Operable'),
('WCAG 2.1 AA', '3.3.2', 'Etiquetas o instrucciones: Se proporcionan etiquetas o instrucciones cuando el contenido requiere la entrada del usuario.', 'A', 'Comprensible');



-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria_resultados`
--

CREATE TABLE `auditoria_resultados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `auditoria_id` int(11) NOT NULL,
  `punto_control_id` int(11) NOT NULL,
  `muestra_id` int(11) NOT NULL,
  `resultado` enum('Cumple','No Cumple','No Aplica','No Seguro','Pendiente') NOT NULL DEFAULT 'Pendiente',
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
  `nombre_contacto` varchar(255) NOT NULL,
  `email_contacto` varchar(255) DEFAULT NULL,
  `telefono_contacto` varchar(20) DEFAULT NULL,
  `cargo_contacto` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `auditor_id` (`auditor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Filtros para la tabla `clientes_contactos`
--
ALTER TABLE `clientes_contactos`
  ADD CONSTRAINT `clientes_contactos_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `clientes_contactos_ibfk_2` FOREIGN KEY (`auditor_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `auditoria_resultados`
--
ALTER TABLE `auditoria_resultados`
  ADD CONSTRAINT `auditoria_resultados_ibfk_1` FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `auditoria_resultados_ibfk_2` FOREIGN KEY (`punto_control_id`) REFERENCES `normativa_puntos_control` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `auditoria_resultados_ibfk_3` FOREIGN KEY (`muestra_id`) REFERENCES `auditoria_muestra` (`id`) ON DELETE CASCADE;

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
-- Estructura de tabla para la tabla `auditoria_hallazgos`
--

CREATE TABLE `auditoria_hallazgos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `auditoria_id` int(11) NOT NULL,
  `muestra_id` int(11) NOT NULL,
  `punto_control_id` int(11) NOT NULL,
  `descripcion_hallazgo` text NOT NULL,
  `recomendacion` text DEFAULT NULL,
  `prioridad` enum('Baja','Media','Alta','Crítica') NOT NULL DEFAULT 'Media',
  `estado_hallazgo` enum('Pendiente','En Corrección','Verificado') NOT NULL DEFAULT 'Pendiente',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `auditoria_id` (`auditoria_id`),
  KEY `muestra_id` (`muestra_id`),
  KEY `punto_control_id` (`punto_control_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `auditorias`
  ADD `entorno_navegador` VARCHAR(100) DEFAULT NULL,
  ADD `entorno_editor` VARCHAR(100) DEFAULT NULL,
  ADD `entorno_dispositivo_app` VARCHAR(100) DEFAULT NULL,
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
  ADD `cronologia_entrega_definitiva` DATE DEFAULT NULL;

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