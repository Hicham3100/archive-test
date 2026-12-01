<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_backups_integrity extends CI_Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS backups (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            type ENUM('manual','scheduled') NOT NULL DEFAULT 'manual',
            status ENUM('pending','running','completed','failed','corrupted') NOT NULL DEFAULT 'pending',
            primary_path VARCHAR(500) NULL,
            secondary_path VARCHAR(500) NULL,
            zip_sha256 CHAR(64) NULL,
            sql_sha256 CHAR(64) NULL,
            size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
            file_count INT UNSIGNED NOT NULL DEFAULT 0,
            started_at DATETIME NULL,
            completed_at DATETIME NULL,
            error_message VARCHAR(255) NULL,
            actor_user_id INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_backups_status_date (status,created_at),
            KEY idx_backups_actor_date (actor_user_id,created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE IF NOT EXISTS integrity_checks (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            backup_id BIGINT UNSIGNED NULL,
            resource_type VARCHAR(50) NOT NULL,
            resource_id VARCHAR(100) NULL,
            path VARCHAR(500) NULL,
            expected_sha256 CHAR(64) NULL,
            actual_sha256 CHAR(64) NULL,
            status ENUM('ok','corrupted','missing','error') NOT NULL DEFAULT 'ok',
            details TEXT NULL,
            checked_by INT UNSIGNED NULL,
            checked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_integrity_backup_status (backup_id,status),
            KEY idx_integrity_resource (resource_type,resource_id),
            KEY idx_integrity_checked (checked_at),
            CONSTRAINT fk_integrity_backup FOREIGN KEY (backup_id) REFERENCES backups(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE IF NOT EXISTS restore_history (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            backup_id BIGINT UNSIGNED NULL,
            restore_type ENUM('document','database','files','complete') NOT NULL,
            resource_type VARCHAR(50) NULL,
            resource_id VARCHAR(100) NULL,
            status ENUM('pending','confirmed','running','completed','failed','cancelled') NOT NULL DEFAULT 'pending',
            confirmation_text VARCHAR(100) NULL,
            first_confirmation_by INT UNSIGNED NULL,
            first_confirmed_at DATETIME NULL,
            second_confirmation_by INT UNSIGNED NULL,
            second_confirmed_at DATETIME NULL,
            error_message VARCHAR(255) NULL,
            actor_user_id INT UNSIGNED NULL,
            ip_address VARCHAR(45) NULL,
            started_at DATETIME NULL,
            completed_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_restore_backup_status (backup_id,status),
            KEY idx_restore_resource (resource_type,resource_id),
            CONSTRAINT fk_restore_backup FOREIGN KEY (backup_id) REFERENCES backups(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE IF NOT EXISTS backup_errors (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            backup_id BIGINT UNSIGNED NULL,
            error_type VARCHAR(50) NOT NULL,
            message VARCHAR(255) NOT NULL,
            details TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_backup_errors_backup (backup_id,created_at),
            CONSTRAINT fk_backup_errors_backup FOREIGN KEY (backup_id) REFERENCES backups(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down()
    {
        $this->db->query("DROP TABLE IF EXISTS backup_errors");
        $this->db->query("DROP TABLE IF EXISTS restore_history");
        $this->db->query("DROP TABLE IF EXISTS integrity_checks");
        $this->db->query("DROP TABLE IF EXISTS backups");
    }
}
