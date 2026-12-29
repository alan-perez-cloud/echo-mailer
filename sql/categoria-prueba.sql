-- Importar en promotion_system si la base ya existe
-- Agrega la categoría Prueba. Los contactos y campañas que ya existen conservan la suya.
ALTER TABLE `media_contacts` MODIFY `music_genre` enum('Jazz','Pop','Rock','World Music','Classical','Prueba') DEFAULT NULL;
ALTER TABLE `campañas` MODIFY `music_genre` enum('Jazz','Pop','Rock','World Music','Classical','Prueba') NOT NULL;
