-- Detalle de reuniones: método, temas, transcripción, participantes y asignaciones
-- Ejecutar sobre la base smart_ia

ALTER TABLE `reuniones`
  ADD COLUMN IF NOT EXISTS `modalidad` enum('presencial','online') DEFAULT NULL AFTER `hora`,
  MODIFY COLUMN `lugar` varchar(500) DEFAULT NULL COMMENT 'Lugar o enlace de la reunión',
  ADD COLUMN IF NOT EXISTS `temas` text DEFAULT NULL COMMENT 'Un tema por línea' AFTER `notas`,
  ADD COLUMN IF NOT EXISTS `transcripcion` mediumtext DEFAULT NULL AFTER `temas`;

-- Personas con las que se hace la reunión (departamento NULL = el mismo de la reunión)
CREATE TABLE IF NOT EXISTS `reuniones_participantes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reunion_id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `departamento` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_part_reunion` (`reunion_id`),
  CONSTRAINT `fk_part_reunion` FOREIGN KEY (`reunion_id`) REFERENCES `reuniones` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Asignaciones que salen de la reunión (frase = texto de la transcripción que la originó)
CREATE TABLE IF NOT EXISTS `reuniones_asignaciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reunion_id` int(11) NOT NULL,
  `descripcion` varchar(500) NOT NULL,
  `responsable` varchar(100) DEFAULT NULL,
  `fecha_limite` date DEFAULT NULL,
  `frase` varchar(500) DEFAULT NULL,
  `completada` tinyint(1) NOT NULL DEFAULT 0,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_asig_reunion` (`reunion_id`),
  CONSTRAINT `fk_asig_reunion` FOREIGN KEY (`reunion_id`) REFERENCES `reuniones` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Las reuniones que ya existían reciben su método cuando el lugar lo deja claro
UPDATE `reuniones` SET `modalidad` = 'online'     WHERE `modalidad` IS NULL AND `lugar` REGEXP 'teams|zoom|meet';
UPDATE `reuniones` SET `modalidad` = 'presencial' WHERE `modalidad` IS NULL AND `lugar` LIKE 'sala%';
