<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_search_keyword_indexes extends CI_Migration
{
    private function index_exists($table, $index)
    {
        $table = $this->db->escape_str($table);
        $index = $this->db->escape_str($index);
        $row = $this->db->query(
            "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.STATISTICS " .
            "WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$table}' AND INDEX_NAME = '{$index}'"
        )->row_array();
        return (int) ($row['total'] ?? 0) > 0;
    }

    public function up()
    {
        $indexes = [
            ['tb_documents', 'idx_documents_structure_date', 'ADD INDEX idx_documents_structure_date (structure_dam, date_creation)'],
            ['tb_archives', 'idx_archives_structure_date', 'ADD INDEX idx_archives_structure_date (structure_dam, date_creation)'],
            ['digital_documents', 'idx_digital_service_status_date', 'ADD INDEX idx_digital_service_status_date (producer_service, status, deleted_at, created_at)'],
        ];

        foreach ($indexes as $definition) {
            list($table, $name, $sql) = $definition;
            if ($this->db->table_exists($table) && !$this->index_exists($table, $name)) {
                $this->db->query("ALTER TABLE {$table} {$sql}");
            }
        }

        $fulltext_indexes = [
            ['tb_documents', 'ft_documents_keyword', 'ADD FULLTEXT INDEX ft_documents_keyword (reference, emetteur, destinataire, description)'],
            ['tb_archives', 'ft_archives_keyword', 'ADD FULLTEXT INDEX ft_archives_keyword (reference, emetteur, destinataire, description)'],
            ['digital_documents', 'ft_digital_documents_keyword', 'ADD FULLTEXT INDEX ft_digital_documents_keyword (title, original_name)'],
        ];

        foreach ($fulltext_indexes as $definition) {
            list($table, $name, $sql) = $definition;
            if ($this->db->table_exists($table) && !$this->index_exists($table, $name)) {
                $this->db->query("ALTER TABLE {$table} {$sql}");
            }
        }
    }

    public function down()
    {
        $indexes = [
            ['tb_documents', 'idx_documents_structure_date'],
            ['tb_documents', 'ft_documents_keyword'],
            ['tb_archives', 'idx_archives_structure_date'],
            ['tb_archives', 'ft_archives_keyword'],
            ['digital_documents', 'idx_digital_service_status_date'],
            ['digital_documents', 'ft_digital_documents_keyword'],
        ];

        foreach ($indexes as $definition) {
            list($table, $name) = $definition;
            if ($this->db->table_exists($table) && $this->index_exists($table, $name)) {
                $this->db->query("ALTER TABLE {$table} DROP INDEX {$name}");
            }
        }
    }
}
