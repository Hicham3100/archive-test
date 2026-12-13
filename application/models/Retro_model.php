<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Modèle Rétro-conversion — Gestion du stock antérieur
 * 
 * Tables : retro_boxes, retro_documents, retro_audit
 * Workflow : création boîte → scan vrac → classement virtuel → validation chef → migration archives finales
 */
class Retro_model extends CI_Model {

    public function __construct() {
        parent::__construct();
    }

    // =========================================================
    // BOÎTES TEMPORAIRES (retro_boxes)
    // =========================================================

    /**
     * Crée une nouvelle boîte temporaire
     * 
     * @param array $data ['temp_code', 'estimated_fonds', 'estimated_period', 'scanned_by']
     * @return array [bool, int|string] (succès, id_ou_erreur)
     */
    public function create_box($data) {
        $insert_data = [
            'temp_code'         => $data['temp_code'],
            'estimated_fonds'   => $data['estimated_fonds'] ?? null,
            'estimated_period'  => $data['estimated_period'] ?? null,
            'status'            => 'en_attente',
            'scanned_by'        => $data['scanned_by'] ?? null,
            'started_at'        => date('Y-m-d H:i:s'),
            'created_at'        => date('Y-m-d H:i:s'),
        ];
        if ($this->db->insert('retro_boxes', $insert_data)) {
            return [true, $this->db->insert_id()];
        }
        return [false, 'Erreur insertion boîte'];
    }

    /**
     * Récupère une boîte par son ID
     * 
     * @param int $id
     * @return object|null
     */
    public function get_box($id) {
        return $this->db->get_where('retro_boxes', ['id' => (int)$id])->row();
    }

    /**
     * Récupère toutes les boîtes (optionnellement filtrées par statut)
     * 
     * @param string|null $status
     * @return array
     */
    public function get_all_boxes($status = null) {
        if ($status) {
            $this->db->where('status', $status);
        }
        $this->db->order_by('created_at', 'DESC');
        return $this->db->get('retro_boxes')->result();
    }

    /**
     * Met à jour le statut d'une boîte
     * 
     * @param int $id
     * @param string $status
     * @param array $extra_data Données additionnelles (validated_by, finished_at, etc.)
     * @return bool
     */
    public function update_box_status($id, $status, $extra_data = []) {
        $data = array_merge(['status' => $status], $extra_data);
        if (in_array($status, ['scanne', 'classe', 'valide', 'reconditionne'])) {
            $data['finished_at'] = date('Y-m-d H:i:s');
        }
        return $this->db->where('id', (int)$id)->update('retro_boxes', $data);
    }

    /**
     * Supprime une boîte et ses documents (cascade)
     * 
     * @param int $id
     * @return bool
     */
    public function delete_box($id) {
        $this->db->trans_start();
        $this->db->delete('retro_documents', ['retro_box_id' => (int)$id]);
        $this->db->delete('retro_audit', ['retro_box_id' => (int)$id]);
        $this->db->delete('retro_boxes', ['id' => (int)$id]);
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    // =========================================================
    // DOCUMENTS SCANNÉS (retro_documents)
    // =========================================================

    /**
     * Crée un document scanné rattaché à une boîte
     * 
     * @param array $data
     * @return array [bool, int|string]
     */
    public function create_document($data) {
        $insert_data = [
            'retro_box_id'     => (int)$data['retro_box_id'],
            'title'            => $data['title'],
            'doc_type'         => $data['doc_type'] ?? null,
            'nature_document'  => $data['nature_document'] ?? null,
            'sous_nature'      => $data['sous_nature'] ?? null,
            'structure_dam'    => $data['structure_dam'] ?? null,
            'structure_externe'=> $data['structure_externe'] ?? null,
            'doc_date'         => $data['doc_date'] ?? null,
            'sender'           => $data['sender'] ?? null,
            'recipient'        => $data['recipient'] ?? null,
            'file_path'        => $data['file_path'] ?? null,
            'created_at'       => date('Y-m-d H:i:s'),
        ];
        if ($this->db->insert('retro_documents', $insert_data)) {
            return [true, $this->db->insert_id()];
        }
        return [false, 'Erreur insertion document'];
    }

    /**
     * Récupère tous les documents d'une boîte
     * 
     * @param int $box_id
     * @return array
     */
    public function get_documents_by_box($box_id) {
        return $this->db->where('retro_box_id', (int)$box_id)
            ->order_by('id', 'ASC')
            ->get('retro_documents')
            ->result();
    }

    /**
     * Récupère un document par son ID
     * 
     * @param int $doc_id
     * @return object|null
     */
    public function get_document($doc_id) {
        return $this->db->get_where('retro_documents', ['id' => (int)$doc_id])->row();
    }

    /**
     * Met à jour les métadonnées d'un document (classement virtuel)
     * 
     * @param int $doc_id
     * @param array $data
     * @return bool
     */
    public function update_document($doc_id, $data) {
        return $this->db->where('id', (int)$doc_id)->update('retro_documents', $data);
    }

    /**
     * Supprime un document
     * 
     * @param int $doc_id
     * @return bool
     */
    public function delete_document($doc_id) {
        return $this->db->delete('retro_documents', ['id' => (int)$doc_id]);
    }

    /**
     * Lie un document rétro à son archive finale créée
     * 
     * @param int $doc_id
     * @param int $archive_id
     * @return bool
     */
    public function link_to_final_archive($doc_id, $archive_id) {
        return $this->db->where('id', (int)$doc_id)
            ->update('retro_documents', ['final_archive_id' => (int)$archive_id]);
    }

    // =========================================================
    // AUDIT (retro_audit)
    // =========================================================

    /**
     * Enregistre une action dans l'audit
     * 
     * @param array $data ['retro_box_id', 'user_id', 'action', 'duration_seconds']
     * @return bool
     */
    public function log_audit($data) {
        $insert_data = [
            'retro_box_id'      => (int)$data['retro_box_id'],
            'user_id'           => (int)$data['user_id'],
            'action'            => $data['action'],
            'duration_seconds'  => $data['duration_seconds'] ?? null,
            'created_at'        => date('Y-m-d H:i:s'),
        ];
        return $this->db->insert('retro_audit', $insert_data);
    }

    /**
     * Récupère l'historique d'audit d'une boîte
     * 
     * @param int $box_id
     * @return array
     */
    public function get_audit($box_id) {
        return $this->db->where('retro_box_id', (int)$box_id)
            ->order_by('created_at', 'ASC')
            ->get('retro_audit')
            ->result();
    }

    /**
     * Récupère les statistiques d'une boîte (compteurs)
     *
     * @param int $box_id
     * @return array
     */
    public function get_box_stats($box_id) {
        $total = $this->db->where('retro_box_id', (int)$box_id)->count_all_results('retro_documents');
        $with_file = $this->db->where('retro_box_id', (int)$box_id)
            ->where('file_path IS NOT NULL')->where('file_path !=', '')
            ->count_all_results('retro_documents');
        $linked = $this->db->where('retro_box_id', (int)$box_id)
            ->where('final_archive_id IS NOT NULL')
            ->count_all_results('retro_documents');
        return [
            'total' => $total,
            'with_file' => $with_file,
            'linked' => $linked,
            'pending' => $total - $with_file,
        ];
    }

    // =========================================================
    // VALIDATION & MIGRATION
    // =========================================================

    /**
     * Récupère les boîtes prêtes pour validation (statut 'classe')
     *
     * @return array
     */
    public function get_boxes_for_validation() {
        $this->db->where('status', 'classe');
        $this->db->order_by('finished_at', 'ASC');
        return $this->db->get('retro_boxes')->result();
    }

    /**
     * Compte les documents non classés d'une boîte
     *
     * @param int $box_id
     * @return int
     */
    public function count_unclassified_docs($box_id) {
        return $this->db->where('retro_box_id', (int)$box_id)
            ->where('(classification_node_id IS NULL OR classification_node_id = 0)', NULL, FALSE)
            ->count_all_results('retro_documents');
    }

    /**
     * Génère un numéro de boîte définitif séquentiel : DEF-RETRO-YYYY-NNN
     *
     * @return string
     */
    public function generate_final_box_number() {
        $year = date('Y');
        $prefix = "DEF-RETRO-$year-";

        // Trouver le dernier numéro utilisé pour cette année
        $this->db->select_max('final_box_number');
        $this->db->like('final_box_number', $prefix, 'after');
        $result = $this->db->get('retro_boxes')->row();

        if ($result && $result->final_box_number) {
            // Extraire le numéro séquentiel
            $last_num = (int) substr($result->final_box_number, strlen($prefix));
            $next_num = $last_num + 1;
        } else {
            $next_num = 1;
        }

        return $prefix . str_pad($next_num, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Récupère les boîtes par statut
     *
     * @param string $status
     * @return array
     */
    public function get_boxes_by_status($status) {
        $this->db->where('status', $status);
        $this->db->order_by('finished_at', 'DESC');
        return $this->db->get('retro_boxes')->result();
    }
}