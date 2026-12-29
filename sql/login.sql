-- Importar en promotion_system si la base ya existe
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(60) NOT NULL,
  `password` varchar(255) NOT NULL COMMENT 'Solo el hash',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `users`
  MODIFY `password` varchar(255) NOT NULL COMMENT 'Solo el hash',
  ADD COLUMN IF NOT EXISTS `email` varchar(150) DEFAULT NULL;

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

-- cualquier parte del programa puede anotar en el registro
ALTER TABLE `logs` MODIFY `tarea` varchar(20) NOT NULL;
