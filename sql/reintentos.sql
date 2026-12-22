-- Importar en promotion_system si la base ya existe
-- enviados.estado: 0=programado, 1=enviado, 2=fallido
ALTER TABLE `enviados` ADD COLUMN IF NOT EXISTS `intentos` tinyint(3) UNSIGNED NOT NULL DEFAULT 0;

-- agregar medios a una campaña pausada, cerrada o en espera no la lanza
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
WHERE c.id = NEW.campaña_id AND c.activa IN (1, 3);

-- pasa a activa cuando ya no queda nada pendiente, también si lo último falló
DROP TRIGGER IF EXISTS `trg_campana_estado_update`;
CREATE TRIGGER `trg_campana_estado_update` AFTER UPDATE ON `enviados` FOR EACH ROW UPDATE campañas c
SET c.activa = 1
WHERE c.id = NEW.campaña_id AND c.activa = 3
  AND OLD.estado = 0 AND NEW.estado <> 0
  AND NOT EXISTS (
    SELECT 1 FROM enviados e
    WHERE e.campaña_id = NEW.campaña_id AND e.estado = 0
  );
