-- Importar en promotion_system si la base ya existe
ALTER TABLE `logs` MODIFY `tarea` enum('envio','imap','clasificacion','respuesta','ficha','archivo') NOT NULL;
