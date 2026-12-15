-- Detalle de ajustes: notas e historial de cambios
-- Ejecutar sobre la base smart_ia

CREATE TABLE IF NOT EXISTS `ajustes_notas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ajuste_id` int(11) NOT NULL,
  `autor` varchar(100) NOT NULL,
  `nota` text NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notas_ajuste` (`ajuste_id`),
  CONSTRAINT `fk_notas_ajuste` FOREIGN KEY (`ajuste_id`) REFERENCES `ajustes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ajustes_historial` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ajuste_id` int(11) NOT NULL,
  `tipo` enum('creado','cambio','nota') NOT NULL DEFAULT 'cambio',
  `campo` varchar(40) DEFAULT NULL,
  `valor_anterior` text DEFAULT NULL,
  `valor_nuevo` text DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_hist_ajuste` (`ajuste_id`, `creado_en`),
  CONSTRAINT `fk_hist_ajuste` FOREIGN KEY (`ajuste_id`) REFERENCES `ajustes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Los ajustes que ya existían reciben su evento de creación con su fecha original
INSERT INTO `ajustes_historial` (`ajuste_id`, `tipo`, `creado_en`)
SELECT a.`id`, 'creado', a.`creado_en`
FROM `ajustes` a
WHERE NOT EXISTS (SELECT 1 FROM `ajustes_historial` h WHERE h.`ajuste_id` = a.`id` AND h.`tipo` = 'creado');
