-- Importar en promotion_system si la base ya existe
-- resultado de la última prueba de conexión de cada cuenta de envío
ALTER TABLE `email_accounts`
  ADD COLUMN IF NOT EXISTS `probada_el` datetime DEFAULT NULL COMMENT 'Última prueba de conexión',
  ADD COLUMN IF NOT EXISTS `prueba_envio` tinyint(1) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `prueba_lectura` tinyint(1) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `prueba_error` varchar(500) DEFAULT NULL;
-- por qué se detuvo una campaña sola
ALTER TABLE `campañas` ADD COLUMN IF NOT EXISTS `motivo_pausa` varchar(600) DEFAULT NULL COMMENT 'Vacío: no hubo problema';
