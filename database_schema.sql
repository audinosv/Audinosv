-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 29-08-2024 a las 22:58:04
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `audinosv`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditorias`
--

CREATE TABLE `auditorias` (
  `id` int(11) NOT NULL,
  `nombre_auditoria` varchar(255) NOT NULL,
  `cliente_id` int(11) DEFAULT NULL,
  `auditor_id` int(11) DEFAULT NULL,
  `tipo_auditoria` enum('web','movil','documento') NOT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL,
  `estado_auditoria` varchar(50) DEFAULT 'pendiente',
  `normativa` varchar(50) DEFAULT NULL,
  `nivel_conformidad` varchar(10) DEFAULT NULL,
  `porcentaje_conformidad` decimal(5,2) DEFAULT 0.00,
  `elementos_a_auditar` text DEFAULT NULL,
  `alcance` text DEFAULT NULL,
  `active_audit_tab` varchar(255) DEFAULT 'evaluacion_directa',
  `elementos_totales` int(11) DEFAULT NULL,
  `acuerdo_aceptado` tinyint(1) DEFAULT 0,
  `fecha_acuerdo` datetime DEFAULT NULL,
  `hash_acuerdo` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria_hallazgos`
--

CREATE TABLE `auditoria_hallazgos` (
  `id` int(11) NOT NULL,
  `auditoria_id` int(11) NOT NULL,
  `elemento_muestra_id` int(11) DEFAULT NULL,
  `punto_control_id` int(11) DEFAULT NULL,
  `descripcion` text NOT NULL,
  `tipo_error` varchar(255) NOT NULL,
  `severidad` enum('Bloqueante','Grave','Moderado','Leve') NOT NULL,
  `estado_hallazgo` enum('Pendiente','En proceso','Solucionado','No aplica') NOT NULL,
  `comentarios` text DEFAULT NULL,
  `fecha_reporte` timestamp NOT NULL DEFAULT current_timestamp(),
  `programador_id` int(11) DEFAULT NULL,
  `fecha_asignacion` datetime DEFAULT NULL,
  `fecha_solucion` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria_muestra`
--

CREATE TABLE `auditoria_muestra` (
  `id` int(11) NOT NULL,
  `auditoria_id` int(11) NOT NULL,
  `nombre_elemento` varchar(255) NOT NULL,
  `tipo_elemento` enum('url','pantalla','seccion') NOT NULL,
  `descripcion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria_resultados`
--

CREATE TABLE `auditoria_resultados` (
  `id` int(11) NOT NULL,
  `auditoria_id` int(11) NOT NULL,
  `punto_control_id` int(11) NOT NULL,
  `resultado` enum('cumple','no_cumple','no_aplica') NOT NULL,
  `comentarios` text DEFAULT NULL,
  `fecha_evaluacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `muestra_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes`
--

CREATE TABLE `clientes` (
  `id` int(11) NOT NULL,
  `nombre_cliente` varchar(255) NOT NULL,
  `nombre_comercial` varchar(255) DEFAULT NULL,
  `nif` varchar(20) NOT NULL,
  `direccion` text DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `sector` varchar(100) DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `creador_id` int(11) DEFAULT NULL,
  `estado_cliente` enum('activo','inactivo') DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes_contactos`
--

CREATE TABLE `clientes_contactos` (
  `id` int(11) NOT NULL,
  `cliente_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `rol_cliente` varchar(50) DEFAULT NULL,
  `auditoria_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `evaluacion_directa_resultados`
--

CREATE TABLE `evaluacion_directa_resultados` (
  `id` int(11) NOT NULL,
  `auditoria_id` int(11) NOT NULL,
  `punto_control_id` int(11) NOT NULL,
  `resultado` enum('cumple','no_cumple','no_aplica') NOT NULL,
  `comentarios` text DEFAULT NULL,
  `fecha_evaluacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `hallazgo_soluciones`
--

CREATE TABLE `hallazgo_soluciones` (
  `id` int(11) NOT NULL,
  `hallazgo_id` int(11) NOT NULL,
  `programador_id` int(11) NOT NULL,
  `propuesta` text NOT NULL,
  `comentarios_auditor` text DEFAULT NULL,
  `estado_solucion` enum('Propuesta','Aceptada','Rechazada') NOT NULL DEFAULT 'Propuesta',
  `fecha_propuesta` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_revision` datetime DEFAULT NULL,
  `auditor_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mensajes`
--

CREATE TABLE `mensajes` (
  `id` int(11) NOT NULL,
  `remitente_id` int(11) DEFAULT NULL,
  `destinatario_id` int(11) DEFAULT NULL,
  `asunto` varchar(255) DEFAULT NULL,
  `cuerpo` text DEFAULT NULL,
  `fecha_envio` timestamp NOT NULL DEFAULT current_timestamp(),
  `leido` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `normativa_puntos_control`
--

CREATE TABLE `normativa_puntos_control` (
  `id` int(11) NOT NULL,
  `criterio` varchar(10) NOT NULL,
  `nombre` text NOT NULL,
  `descripcion` text NOT NULL,
  `nivel` varchar(5) NOT NULL,
  `normativa_id` int(11) DEFAULT 1,
  `principio` varchar(255) DEFAULT NULL,
  `pauta` varchar(255) DEFAULT NULL,
  `bloque` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `normativas`
--

CREATE TABLE `normativas` (
  `id` int(11) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `version` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notificaciones`
--

CREATE TABLE `notificaciones` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `mensaje` text DEFAULT NULL,
  `leida` tinyint(1) DEFAULT 0,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `enlace` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `nombre_rol` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre_usuario` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `nombre_completo` varchar(100) DEFAULT NULL,
  `rol_id` int(11) DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `telefono` varchar(255) DEFAULT NULL,
  `creador_id` int(11) DEFAULT NULL,
  `foto_perfil` varchar(255) DEFAULT NULL,
  `rol_secundario` varchar(50) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_telefonos`
--

CREATE TABLE `usuario_telefonos` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `telefono` varchar(20) NOT NULL,
  `tipo` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `auditorias`
--
ALTER TABLE `auditorias`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cliente_id` (`cliente_id`),
  ADD KEY `auditor_id` (`auditor_id`);

--
-- Indices de la tabla `auditoria_hallazgos`
--
ALTER TABLE `auditoria_hallazgos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `auditoria_id` (`auditoria_id`),
  ADD KEY `idx_hallazgos_punto_control` (`punto_control_id`),
  ADD KEY `fk_hallazgos_muestra` (`elemento_muestra_id`),
  ADD KEY `fk_programador` (`programador_id`);

--
-- Indices de la tabla `auditoria_muestra`
--
ALTER TABLE `auditoria_muestra`
  ADD PRIMARY KEY (`id`),
  ADD KEY `auditoria_id` (`auditoria_id`);

--
-- Indices de la tabla `auditoria_resultados`
--
ALTER TABLE `auditoria_resultados`
  ADD PRIMARY KEY (`id`),
  ADD KEY `auditoria_id` (`auditoria_id`),
  ADD KEY `punto_control_id` (`punto_control_id`),
  ADD KEY `fk_resultados_muestra` (`muestra_id`);

--
-- Indices de la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre_cliente` (`nombre_cliente`),
  ADD UNIQUE KEY `nif` (`nif`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `creador_id` (`creador_id`);

--
-- Indices de la tabla `clientes_contactos`
--
ALTER TABLE `clientes_contactos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cliente_id` (`cliente_id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `fk_auditoria_contacto` (`auditoria_id`);

--
-- Indices de la tabla `evaluacion_directa_resultados`
--
ALTER TABLE `evaluacion_directa_resultados`
  ADD PRIMARY KEY (`id`),
  ADD KEY `auditoria_id` (`auditoria_id`),
  ADD KEY `punto_control_id` (`punto_control_id`);

--
-- Indices de la tabla `hallazgo_soluciones`
--
ALTER TABLE `hallazgo_soluciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `hallazgo_id` (`hallazgo_id`),
  ADD KEY `programador_id` (`programador_id`),
  ADD KEY `auditor_id` (`auditor_id`);

--
-- Indices de la tabla `mensajes`
--
ALTER TABLE `mensajes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `remitente_id` (`remitente_id`),
  ADD KEY `destinatario_id` (`destinatario_id`);

--
-- Indices de la tabla `normativa_puntos_control`
--
ALTER TABLE `normativa_puntos_control`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_normativa` (`normativa_id`);

--
-- Indices de la tabla `normativas`
--
ALTER TABLE `normativas`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre_rol` (`nombre_rol`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre_usuario` (`nombre_usuario`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `rol_id` (`rol_id`),
  ADD KEY `fk_creador` (`creador_id`);

--
-- Indices de la tabla `usuario_telefonos`
--
ALTER TABLE `usuario_telefonos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `auditorias`
--
ALTER TABLE `auditorias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `auditoria_hallazgos`
--
ALTER TABLE `auditoria_hallazgos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `auditoria_muestra`
--
ALTER TABLE `auditoria_muestra`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `auditoria_resultados`
--
ALTER TABLE `auditoria_resultados`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `clientes_contactos`
--
ALTER TABLE `clientes_contactos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `evaluacion_directa_resultados`
--
ALTER TABLE `evaluacion_directa_resultados`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `hallazgo_soluciones`
--
ALTER TABLE `hallazgo_soluciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `mensajes`
--
ALTER TABLE `mensajes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `normativa_puntos_control`
--
ALTER TABLE `normativa_puntos_control`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `normativas`
--
ALTER TABLE `normativas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuario_telefonos`
--
ALTER TABLE `usuario_telefonos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `auditorias`
--
ALTER TABLE `auditorias`
  ADD CONSTRAINT `auditorias_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  ADD CONSTRAINT `auditorias_ibfk_2` FOREIGN KEY (`auditor_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `auditoria_hallazgos`
--
ALTER TABLE `auditoria_hallazgos`
  ADD CONSTRAINT `auditoria_hallazgos_ibfk_1` FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias` (`id`),
  ADD CONSTRAINT `fk_hallazgos_muestra` FOREIGN KEY (`elemento_muestra_id`) REFERENCES `auditoria_muestra` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_hallazgos_punto_control` FOREIGN KEY (`punto_control_id`) REFERENCES `normativa_puntos_control` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_programador` FOREIGN KEY (`programador_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `auditoria_muestra`
--
ALTER TABLE `auditoria_muestra`
  ADD CONSTRAINT `auditoria_muestra_ibfk_1` FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `auditoria_resultados`
--
ALTER TABLE `auditoria_resultados`
  ADD CONSTRAINT `auditoria_resultados_ibfk_1` FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias` (`id`),
  ADD CONSTRAINT `auditoria_resultados_ibfk_2` FOREIGN KEY (`punto_control_id`) REFERENCES `normativa_puntos_control` (`id`),
  ADD CONSTRAINT `fk_resultados_muestra` FOREIGN KEY (`muestra_id`) REFERENCES `auditoria_muestra` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD CONSTRAINT `clientes_ibfk_1` FOREIGN KEY (`creador_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `clientes_contactos`
--
ALTER TABLE `clientes_contactos`
  ADD CONSTRAINT `clientes_contactos_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  ADD CONSTRAINT `clientes_contactos_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `fk_auditoria_contacto` FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `evaluacion_directa_resultados`
--
ALTER TABLE `evaluacion_directa_resultados`
  ADD CONSTRAINT `evaluacion_directa_resultados_ibfk_1` FOREIGN KEY (`auditoria_id`) REFERENCES `auditorias` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `evaluacion_directa_resultados_ibfk_2` FOREIGN KEY (`punto_control_id`) REFERENCES `normativa_puntos_control` (`id`);

--
-- Filtros para la tabla `hallazgo_soluciones`
--
ALTER TABLE `hallazgo_soluciones`
  ADD CONSTRAINT `hallazgo_soluciones_ibfk_1` FOREIGN KEY (`hallazgo_id`) REFERENCES `auditoria_hallazgos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `hallazgo_soluciones_ibfk_2` FOREIGN KEY (`programador_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `hallazgo_soluciones_ibfk_3` FOREIGN KEY (`auditor_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `mensajes`
--
ALTER TABLE `mensajes`
  ADD CONSTRAINT `mensajes_ibfk_1` FOREIGN KEY (`remitente_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `mensajes_ibfk_2` FOREIGN KEY (`destinatario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `normativa_puntos_control`
--
ALTER TABLE `normativa_puntos_control`
  ADD CONSTRAINT `fk_normativa` FOREIGN KEY (`normativa_id`) REFERENCES `normativas` (`id`);

--
-- Filtros para la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD CONSTRAINT `notificaciones_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_creador` FOREIGN KEY (`creador_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`);

--
-- Filtros para la tabla `usuario_telefonos`
--
ALTER TABLE `usuario_telefonos`
  ADD CONSTRAINT `usuario_telefonos_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;