-- Importar en promotion_system si la base ya existe
CREATE TABLE IF NOT EXISTS `logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `tarea` enum('envio','imap','clasificacion','respuesta','ficha','archivo') NOT NULL,
  `id_campaña` int(11) DEFAULT NULL,
  `id_contacto` int(11) DEFAULT NULL,
  `resultado` enum('ok','error','ignorado') NOT NULL,
  `detalle` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_logs_fecha` (`fecha`),
  KEY `idx_logs_campaña` (`id_campaña`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
