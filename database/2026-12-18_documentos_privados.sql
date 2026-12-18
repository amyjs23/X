-- Documentos privados: cuentas con acceso y archivos compartidos
-- Ejecutar sobre la base smart_ia

CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `clave` varchar(255) NOT NULL COMMENT 'password_hash()',
  `fallos` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `bloqueado_hasta` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario` (`usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- El contenido se guarda en application/documentos con el nombre de la columna `archivo`
CREATE TABLE IF NOT EXISTS `documentos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ajuste_id` int(11) DEFAULT NULL COMMENT 'NULL = documento general',
  `usuario_id` int(11) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `archivo` char(32) NOT NULL,
  `tamano` bigint(20) unsigned NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_doc_ajuste` (`ajuste_id`),
  CONSTRAINT `fk_doc_ajuste` FOREIGN KEY (`ajuste_id`) REFERENCES `ajustes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_doc_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
