-- Cambios de etapa de las iniciativas: el informe de un mes muestra la etapa que tenían al cierre de ese mes
-- Ejecutar sobre la base smart_ia, después de 2026-12-18_iniciativas.sql

CREATE TABLE IF NOT EXISTS `iniciativas_etapas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `iniciativa_id` int(11) NOT NULL,
  `valor_anterior` varchar(20) NOT NULL,
  `valor_nuevo` varchar(20) NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_etapas_iniciativa` (`iniciativa_id`,`creado_en`),
  CONSTRAINT `fk_etapas_iniciativa` FOREIGN KEY (`iniciativa_id`) REFERENCES `iniciativas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
