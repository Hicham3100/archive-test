-- 004 : Colonne structure_dam sur tb_personnel_sortant
-- Autorise le filtre/recherche par structure et l'enregistrement de la structure
-- associée au dossier du personnel sortant.
-- Idempotent : n'ajoute la colonne que si elle est absente.

SET @col_exists := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'tb_personnel_sortant'
      AND column_name = 'structure_dam'
);

SET @sql := IF(@col_exists = 0,
    'ALTER TABLE tb_personnel_sortant ADD COLUMN structure_dam VARCHAR(50) NULL AFTER numero_boite, ADD KEY idx_personnel_structure (structure_dam)',
    'SELECT ''structure_dam already exists on tb_personnel_sortant'' AS msg');

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
