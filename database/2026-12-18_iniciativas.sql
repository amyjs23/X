-- Iniciativas: proyectos que agrupan ajustes, reuniones y archivos
-- y enlace entre una asignación de reunión y el ajuste que salió de ella
-- Ejecutar sobre la base smart_ia, después de 2026-12-18_documentos_sin_cuentas.sql

CREATE TABLE `iniciativas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(160) NOT NULL,
  `departamento_id` int(11) DEFAULT NULL COMMENT 'NULL = varios departamentos',
  `etapa` enum('idea','analisis','desarrollo','piloto','en_uso') NOT NULL DEFAULT 'idea',
  `responsable` varchar(100) DEFAULT NULL,
  `objetivo` text DEFAULT NULL,
  `beneficio` text DEFAULT NULL COMMENT 'Beneficio esperado, se muestra en el informe mensual',
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ini_departamento` (`departamento_id`),
  CONSTRAINT `fk_ini_departamento` FOREIGN KEY (`departamento_id`) REFERENCES `departamentos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Al eliminar una iniciativa su contenido se conserva, solo queda sin iniciativa
ALTER TABLE `ajustes`
  ADD COLUMN `iniciativa_id` int(11) DEFAULT NULL AFTER `id`,
  ADD KEY `idx_aj_iniciativa` (`iniciativa_id`),
  ADD CONSTRAINT `fk_aj_iniciativa` FOREIGN KEY (`iniciativa_id`) REFERENCES `iniciativas` (`id`) ON DELETE SET NULL;

ALTER TABLE `reuniones`
  ADD COLUMN `iniciativa_id` int(11) DEFAULT NULL AFTER `id`,
  ADD KEY `idx_reu_iniciativa` (`iniciativa_id`),
  ADD CONSTRAINT `fk_reu_iniciativa` FOREIGN KEY (`iniciativa_id`) REFERENCES `iniciativas` (`id`) ON DELETE SET NULL;

ALTER TABLE `documentos`
  ADD COLUMN `iniciativa_id` int(11) DEFAULT NULL AFTER `id`,
  ADD KEY `idx_doc_iniciativa` (`iniciativa_id`),
  ADD CONSTRAINT `fk_doc_iniciativa` FOREIGN KEY (`iniciativa_id`) REFERENCES `iniciativas` (`id`) ON DELETE SET NULL;

ALTER TABLE `reuniones_asignaciones`
  ADD COLUMN `ajuste_id` int(11) DEFAULT NULL COMMENT 'Ajuste creado a partir de esta asignación' AFTER `reunion_id`,
  ADD KEY `idx_asig_ajuste` (`ajuste_id`),
  ADD CONSTRAINT `fk_asig_ajuste` FOREIGN KEY (`ajuste_id`) REFERENCES `ajustes` (`id`) ON DELETE SET NULL;
