-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 10-02-2026 a las 05:14:08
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
-- Base de datos: `promotion_system`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `archivos`
--

CREATE TABLE `archivos` (
  `id` int(11) NOT NULL,
  `campaña_id` int(11) NOT NULL,
  `tipo` enum('audio','video','ficha') NOT NULL,
  `idioma` varchar(10) DEFAULT NULL,
  `url` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bandejas_campaña`
--

CREATE TABLE `bandejas_campaña` (
  `id` int(11) NOT NULL,
  `id_campaña` int(11) NOT NULL,
  `id_contacto` int(11) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `asunto` varchar(255) NOT NULL,
  `idioma` varchar(50) NOT NULL,
  `fecha` datetime NOT NULL,
  `mensaje` text NOT NULL,
  `replica` tinyint(1) DEFAULT 0,
  `estado` tinyint(4) DEFAULT NULL,
  `inc_audio` tinyint(1) DEFAULT 0,
  `inc_video` tinyint(1) DEFAULT 0,
  `inc_ficha` tinyint(1) DEFAULT 0,
  `respuesta_editada` text DEFAULT NULL COMMENT 'Vacío: se usa la plantilla',
  `adjuntos` text DEFAULT NULL COMMENT 'JSON con los archivos por enviar',
  `programada_para` datetime DEFAULT NULL COMMENT 'Vacío: sale en la próxima pasada'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `campañas`
--

CREATE TABLE `campañas` (
  `id` int(11) NOT NULL,
  `artista` varchar(255) DEFAULT NULL,
  `tipo_de_lanzamiento` varchar(100) DEFAULT NULL,
  `nombre_lanzamiento` varchar(255) DEFAULT NULL,
  `enlace` text NOT NULL,
  `music_genre` enum('Jazz','Pop','Rock','World Music','Classical','Prueba') NOT NULL,
  `fecha_creacion` datetime DEFAULT current_timestamp(),
  `activa` tinyint(1) DEFAULT 1 COMMENT '0=pausada, 1=activa, 2=cerrada, 3=en proceso, 4=en espera',
  `ultima_actualizacion_imap` datetime DEFAULT NULL,
  `programada_para` datetime DEFAULT NULL,
  `motivo_pausa` varchar(600) DEFAULT NULL COMMENT 'Vacío: no hubo problema',
  `id_email_account` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `email_accounts`
--

CREATE TABLE `email_accounts` (
  `id` int(11) NOT NULL,
  `sender_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` text NOT NULL,
  `smtp_host` varchar(150) NOT NULL,
  `smtp_port` int(11) NOT NULL,
  `imap_host` varchar(150) NOT NULL,
  `imap_port` int(11) NOT NULL,
  `encryption` varchar(10) NOT NULL DEFAULT 'tls',
  `probada_el` datetime DEFAULT NULL COMMENT 'Última prueba de conexión',
  `prueba_envio` tinyint(1) DEFAULT NULL,
  `prueba_lectura` tinyint(1) DEFAULT NULL,
  `prueba_error` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `enviados`
--

CREATE TABLE `enviados` (
  `id` int(11) NOT NULL,
  `campaña_id` int(11) NOT NULL,
  `id_contacto` int(11) DEFAULT NULL,
  `idioma` varchar(10) DEFAULT NULL,
  `nombre_contacto` varchar(255) DEFAULT NULL,
  `fecha_envio` timestamp NOT NULL DEFAULT current_timestamp(),
  `estado` int(11) NOT NULL DEFAULT 0 COMMENT '0=programado, 1=enviado, 2=fallido',
  `intentos` tinyint(3) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Disparadores `enviados`
--
DELIMITER $$
CREATE TRIGGER `trg_campana_estado` AFTER INSERT ON `enviados` FOR EACH ROW UPDATE campañas c
SET c.activa =
CASE
  WHEN EXISTS (
    SELECT 1 FROM enviados e
    WHERE e.campaña_id = NEW.campaña_id AND e.estado = 0
  ) THEN 3
  ELSE 1
END
WHERE c.id = NEW.campaña_id AND c.activa IN (1, 3)
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_campana_estado_update` AFTER UPDATE ON `enviados` FOR EACH ROW UPDATE campañas c
SET c.activa = 1
WHERE c.id = NEW.campaña_id AND c.activa = 3
  AND OLD.estado = 0 AND NEW.estado <> 0
  AND NOT EXISTS (
    SELECT 1 FROM enviados e
    WHERE e.campaña_id = NEW.campaña_id AND e.estado = 0
  )
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `media_contacts`
--

CREATE TABLE `media_contacts` (
  `id` int(11) NOT NULL,
  `email` varchar(254) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `media_type` varchar(50) DEFAULT NULL,
  `music_genre` enum('Jazz','Pop','Rock','World Music','Classical','Prueba') DEFAULT NULL,
  `country` varchar(50) DEFAULT NULL,
  `language` varchar(30) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `test_email` varchar(254) DEFAULT NULL COMMENT 'Correo de prueba',
  `secondary_language` varchar(30) DEFAULT NULL COMMENT 'Idioma alternativo o segundo idioma'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `respuestas_plantillas`
--

CREATE TABLE `respuestas_plantillas` (
  `id` int(11) NOT NULL,
  `idioma` varchar(3) NOT NULL,
  `prefijo` varchar(10) NOT NULL,
  `respuesta` text NOT NULL,
  `despedida` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Estructura de tabla para la tabla `logs`
--

CREATE TABLE IF NOT EXISTS `logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `tarea` varchar(20) NOT NULL,
  `id_campaña` int(11) DEFAULT NULL,
  `id_contacto` int(11) DEFAULT NULL,
  `resultado` enum('ok','error','ignorado') NOT NULL,
  `detalle` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_logs_fecha` (`fecha`),
  KEY `idx_logs_campaña` (`id_campaña`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Estructura de tabla para la tabla `fichas`
--

CREATE TABLE IF NOT EXISTS `fichas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_campaña` int(11) NOT NULL,
  `idioma` varchar(10) NOT NULL,
  `original` tinyint(1) NOT NULL DEFAULT 0,
  `datos` longtext NOT NULL COMMENT 'Original: los datos. Copia: cada texto con su traducción',
  `aprobada_el` datetime DEFAULT NULL,
  `actualizada_el` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `ficha_idioma` (`id_campaña`, `idioma`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Usuario del panel y sus sesiones
--

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(60) NOT NULL,
  `password` varchar(255) NOT NULL COMMENT 'Solo el hash',
  `email` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `sesiones` (
  `clave` char(64) NOT NULL COMMENT 'Hash de la llave que guarda el navegador',
  `id_usuario` int(11) NOT NULL,
  `vence` datetime NOT NULL,
  PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `intentos_login` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ip_fecha` (`ip`, `fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `archivos`
--
ALTER TABLE `archivos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_archivos_campaña` (`campaña_id`);

--
-- Indices de la tabla `bandejas_campaña`
--
ALTER TABLE `bandejas_campaña`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_campaña` (`id_campaña`),
  ADD KEY `id_contacto` (`id_contacto`);

--
-- Indices de la tabla `campañas`
--
ALTER TABLE `campañas`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `email_accounts`
--
ALTER TABLE `email_accounts`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `enviados`
--
ALTER TABLE `enviados`
  ADD PRIMARY KEY (`id`),
  ADD KEY `campaña_id` (`campaña_id`);

--
-- Indices de la tabla `media_contacts`
--
ALTER TABLE `media_contacts`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `respuestas_plantillas`
--
ALTER TABLE `respuestas_plantillas`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `archivos`
--
ALTER TABLE `archivos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `bandejas_campaña`
--
ALTER TABLE `bandejas_campaña`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `campañas`
--
ALTER TABLE `campañas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `email_accounts`
--
ALTER TABLE `email_accounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `enviados`
--
ALTER TABLE `enviados`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `media_contacts`
--
ALTER TABLE `media_contacts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `respuestas_plantillas`
--
ALTER TABLE `respuestas_plantillas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `archivos`
--
ALTER TABLE `archivos`
  ADD CONSTRAINT `fk_archivos_campaña` FOREIGN KEY (`campaña_id`) REFERENCES `campañas` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `bandejas_campaña`
--
ALTER TABLE `bandejas_campaña`
  ADD CONSTRAINT `bandejas_campaña_ibfk_1` FOREIGN KEY (`id_campaña`) REFERENCES `campañas` (`id`),
  ADD CONSTRAINT `bandejas_campaña_ibfk_2` FOREIGN KEY (`id_contacto`) REFERENCES `media_contacts` (`id`);

--
-- Filtros para la tabla `enviados`
--
ALTER TABLE `enviados`
  ADD CONSTRAINT `fk_enviados_campaña` FOREIGN KEY (`campaña_id`) REFERENCES `campañas` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
