-- Importar en promotion_system si la base ya existe. Se puede repetir.
-- Día y hora elegidos al programar una respuesta. Vacío: sale en la próxima pasada automática.
ALTER TABLE `bandejas_campaña` ADD COLUMN IF NOT EXISTS `programada_para` datetime DEFAULT NULL;
