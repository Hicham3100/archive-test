ALTER TABLE tb_personnel_sortant
  ADD COLUMN matricule VARCHAR(50) NULL AFTER id,
  ADD COLUMN motif_sortie ENUM('retraite','demission','autre') NULL AFTER numero_boite,
  ADD COLUMN date_sortie DATE NULL AFTER motif_sortie,
  ADD COLUMN date_transmission DATE NULL AFTER date_sortie,
  ADD KEY idx_personnel_matricule (matricule),
  ADD KEY idx_personnel_motif (motif_sortie);
