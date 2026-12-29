-- Importar en promotion_system si la base ya existe
-- fichas del artista: la original y sus copias en otros idiomas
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

ALTER TABLE `logs` MODIFY `tarea` enum('envio','imap','clasificacion','respuesta','ficha','archivo') NOT NULL;
