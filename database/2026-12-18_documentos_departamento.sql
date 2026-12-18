-- Documentos organizados por departamento
-- Ejecutar sobre la base smart_ia
-- NULL = archivo general. Los archivos de un ajuste usan siempre el departamento de ese ajuste.

ALTER TABLE `documentos`
  ADD COLUMN IF NOT EXISTS `departamento_id` int(11) DEFAULT NULL AFTER `ajuste_id`,
  ADD INDEX IF NOT EXISTS `idx_doc_departamento` (`departamento_id`),
  ADD CONSTRAINT `fk_doc_departamento` FOREIGN KEY IF NOT EXISTS (`departamento_id`) REFERENCES `departamentos` (`id`) ON DELETE SET NULL;
