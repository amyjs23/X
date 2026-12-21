-- Tipo de reunión "Otro", para eventos de departamento y demás
-- Ejecutar sobre la base smart_ia. Se puede repetir sin problema

ALTER TABLE `reuniones`
  MODIFY `tipo` enum('levantamiento','seguimiento','capacitacion','otro') NOT NULL;
