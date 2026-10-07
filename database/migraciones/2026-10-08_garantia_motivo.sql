-- Instalaciones anteriores al 8/10/2026: añade el motivo de cambio de garantía
ALTER TABLE reparaciones ADD COLUMN garantia_motivo VARCHAR(255) NULL AFTER garantia;
