-- Instalaciones anteriores al 8/10/2026: trazabilidad de correcciones en intervenciones
ALTER TABLE intervenciones
  ADD COLUMN modificado_por INT UNSIGNED NULL AFTER descripcion,
  ADD COLUMN modificado_en DATETIME NULL AFTER modificado_por,
  ADD FOREIGN KEY (modificado_por) REFERENCES usuarios(id);
