-- Los documentos ya no piden iniciar sesión: se eliminan las cuentas y quién subió cada archivo
-- Ejecutar sobre la base smart_ia, después de 2026-12-18_documentos_departamento.sql

ALTER TABLE `documentos` DROP FOREIGN KEY IF EXISTS `fk_doc_usuario`;
ALTER TABLE `documentos` DROP INDEX IF EXISTS `fk_doc_usuario`;
ALTER TABLE `documentos` DROP COLUMN IF EXISTS `usuario_id`;
DROP TABLE IF EXISTS `usuarios`;
