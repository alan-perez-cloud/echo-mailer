-- Importar en promotion_system si la base ya existe
-- texto escrito en la bandeja; si está vacío se usa la plantilla del idioma
ALTER TABLE `bandejas_campaña` ADD COLUMN IF NOT EXISTS `respuesta_editada` text DEFAULT NULL COMMENT 'Vacío: se usa la plantilla';
