-- Importar en promotion_system si la base ya existe
-- activa: 0=pausada, 1=activa, 2=cerrada, 3=en proceso, 4=en espera
ALTER TABLE `campañas` ADD COLUMN IF NOT EXISTS `programada_para` datetime DEFAULT NULL;

DROP TRIGGER IF EXISTS `trg_campana_estado`;
CREATE TRIGGER `trg_campana_estado` AFTER INSERT ON `enviados` FOR EACH ROW UPDATE campañas c
SET c.activa =
CASE
  WHEN EXISTS (
    SELECT 1 FROM enviados e
    WHERE e.campaña_id = NEW.campaña_id AND e.estado = 0
  ) THEN 3
  ELSE 1
END
WHERE c.id = NEW.campaña_id AND c.activa <> 4;
