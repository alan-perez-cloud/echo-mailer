-- Tres medios de la categoría Prueba.
-- No escribir los correos en este archivo: copiar todo, pegarlo en la pestaña SQL de phpMyAdmin
-- (dentro de promotion_system) y cambiar ahí los tres correos. Tienen que ser distintos entre sí
-- y distintos de la cuenta que envía.
SET NAMES utf8mb4;
SET @correo_espanol = 'CORREO 1';
SET @correo_ingles  = 'CORREO 2';
SET @correo_frances = 'CORREO 3';

-- El mismo correo va en email y en test_email: con el modo de prueba o sin él, solo llega ahí.
-- Si un correo no se cambió, o ya está en la categoría Prueba, no se agrega.
INSERT INTO `media_contacts` (`name`, `email`, `test_email`, `media_type`, `music_genre`, `country`, `language`, `secondary_language`)
SELECT p.nombre, p.correo, p.correo, 'Radio', 'Prueba', p.pais, p.idioma, p.idioma
FROM (
  SELECT 'Prueba Español' AS nombre, @correo_espanol AS correo, 'Peru' AS pais, 'Spanish' AS idioma
  UNION ALL SELECT 'Prueba Inglés', @correo_ingles, 'United Kingdom', 'English'
  UNION ALL SELECT 'Prueba Francés', @correo_frances, 'France', 'French'
) p
WHERE p.correo LIKE '%@%'
  AND NOT EXISTS (
    SELECT 1 FROM `media_contacts` m
    WHERE m.`music_genre` = 'Prueba' AND CONVERT(m.`email` USING utf8mb4) = CONVERT(p.correo USING utf8mb4) COLLATE utf8mb4_general_ci
  );

SELECT `name`, `email`, `test_email`, `secondary_language` FROM `media_contacts` WHERE `music_genre` = 'Prueba';
