-- Se quita la transcripción de las reuniones: la plataforma de reuniones ya tiene su propio agente de IA
-- Ejecutar sobre la base smart_ia. Se puede repetir sin problema

ALTER TABLE `reuniones`
  DROP COLUMN IF EXISTS `transcripcion`,
  DROP COLUMN IF EXISTS `idioma`;

ALTER TABLE `reuniones_asignaciones`
  DROP COLUMN IF EXISTS `frase`;
