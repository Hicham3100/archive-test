CREATE TABLE IF NOT EXISTS personnel_bordereaux (
  id INT NOT NULL AUTO_INCREMENT,
  reference VARCHAR(30) NULL,
  nb_dossiers INT NOT NULL DEFAULT 0,
  observations VARCHAR(500) NULL,
  created_by VARCHAR(50) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bordereau_reference (reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS personnel_bordereau_items (
  bordereau_id INT NOT NULL,
  personnel_id INT NOT NULL,
  PRIMARY KEY (bordereau_id, personnel_id),
  KEY idx_items_personnel (personnel_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
