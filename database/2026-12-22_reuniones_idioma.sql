-- Idioma de la reunión, para transcribir en español o en inglés
-- Ejecutar sobre la base smart_ia. Se puede repetir sin problema

ALTER TABLE `reuniones`
  ADD COLUMN IF NOT EXISTS `idioma` enum('es','en') NOT NULL DEFAULT 'es';
