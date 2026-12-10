<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Contrôleur Rétro-conversion — Traitement du stock antérieur
 * 
 * Accessible : Admin + Gestionnaire
 * Workflow : création boîte → scan vrac → classement → validation chef
 */
class Retro extends MY_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Retro_model');
        $this->load->model('Archive_model');
        $this->load->helper(['url', 'menu', 'form']);
        $this->load->library('form_validation');
    }

    // =========================================================
    // LISTE DES BOÎTES
    // =========================================================

    /**
     * Liste de toutes les boîtes temporaires
     */
    public function index() {
        $this->_check_login();
        $this->_require_permission('retro', 'consulter');

        $status = $this->input->get('status');
        $boxes = $this->Retro_model->get_all_boxes($status);

        // Ajouter les stats à chaque boîte
        foreach ($boxes as $box) {
            $box->stats = $this->Retro_model->get_box_stats($box->id);
        }

        $data = array_merge($this->data, [
            'user'  => $this->session->userdata(),
            'boxes' => $boxes,
            'status_filter' => $status,
        ]);
        $this->load->view('header', $data);
        $this->load->view('retro/index', $data);
        $this->load->view('footer');
    }

    /**
     * Création d'une nouvelle boîte (POST)
     */
    public function create_box() {
        $this->_check_login();
        $this->_require_permission('retro', 'creer');
        if ($this->input->method() !== 'post') {
            show_error('Méthode non autorisée', 405);
        }

        $this->form_validation->set_rules('temp_code', 'Code temporaire', 'required|max_length[50]');
        $this->form_validation->set_rules('estimated_fonds', 'Fonds estimé', 'max_length[255]');
        $this->form_validation->set_rules('estimated_period', 'Période estimée', 'max_length[100]');

        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('retro');
        }

        $result = $this->Retro_model->create_box([
            'temp_code'        => $this->input->post('temp_code', TRUE),
            'estimated_fonds'  => $this->input->post('estimated_fonds', TRUE),
            'estimated_period' => $this->input->post('estimated_period', TRUE),
            'scanned_by'       => $this->session->userdata('username'),
        ]);

        if ($result[0]) {
            $this->Retro_model->log_audit([
                'retro_box_id' => $result[1],
                'user_id'      => $this->session->userdata('user_id'),
                'action'       => 'creation_boite',
            ]);
            $this->session->set_flashdata('success', 'Boîte créée avec succès.');
        } else {
            $this->session->set_flashdata('error', $result[1]);
        }
        redirect('retro');
    }

    /**
     * Ouvre une boîte pour scan/classement
     */
    public function open_box($id) {
        $this->_check_login();
        $this->_require_permission('retro', 'consulter');

        $box = $this->Retro_model->get_box((int)$id);
        if (!$box) {
            show_404();
        }

        $documents = $this->Retro_model->get_documents_by_box((int)$id);
        $stats = $this->Retro_model->get_box_stats((int)$id);
        $audit = $this->Retro_model->get_audit((int)$id);

        // Structures pour les sélecteurs
        $structures = $this->Archive_model->get_structures_list();

        $data = array_merge($this->data, [
            'user'       => $this->session->userdata(),
            'box'        => $box,
            'documents'  => $documents,
            'stats'      => $stats,
            'audit'      => $audit,
            'structures' => $structures,
        ]);
        $this->load->view('header', $data);
        $this->load->view('retro/scan', $data);
        $this->load->view('footer');
    }

    // =========================================================
    // SCAN / AJOUT DE DOCUMENTS (AJAX)
    // =========================================================

    /**
     * Ajoute un document scanné (AJAX)
     */
    public function upload_doc() {
        $this->_check_login();
        $this->_require_permission('retro', 'scanner');

        $box_id = (int)$this->input->post('box_id');
        $box = $this->Retro_model->get_box($box_id);
        if (!$box) {
            echo json_encode(['status' => false, 'message' => 'Boîte introuvable']);
            return;
        }

        $file_path = null;
        if (!empty($_FILES['file']['name'])) {
            $config['upload_path']   = './uploads/retro/';
            $config['allowed_types'] = 'pdf|jpg|jpeg|png|tiff';
            $config['max_size']      = 20480; // 20 Mo
            $config['encrypt_name']  = TRUE;
            if (!is_dir($config['upload_path'])) {
                mkdir($config['upload_path'], 0755, true);
            }
            $this->load->library('upload', $config);
            if (!$this->upload->do_upload('file')) {
                echo json_encode(['status' => false, 'message' => $this->upload->display_errors()]);
                return;
            }
            $file_path = 'uploads/retro/' . $this->upload->data('file_name');
        }

        $result = $this->Retro_model->create_document([
            'retro_box_id'     => $box_id,
            'title'            => $this->input->post('title', TRUE),
            'doc_type'         => $this->input->post('doc_type', TRUE),
            'nature_document'  => $this->input->post('nature_document', TRUE),
            'sous_nature'      => $this->input->post('sous_nature', TRUE),
            'structure_dam'    => $this->input->post('structure_dam', TRUE),
            'structure_externe'=> $this->input->post('structure_externe', TRUE),
            'doc_date'         => $this->input->post('doc_date', TRUE) ?: null,
            'sender'           => $this->input->post('sender', TRUE),
            'recipient'        => $this->input->post('recipient', TRUE),
            'file_path'        => $file_path,
        ]);

        if ($result[0]) {
            $this->Retro_model->log_audit([
                'retro_box_id' => $box_id,
                'user_id'      => $this->session->userdata('user_id'),
                'action'       => 'ajout_document',
            ]);
            // Mettre à jour le statut de la boîte si "en_attente"
            if ($box->status === 'en_attente') {
                $this->Retro_model->update_box_status($box_id, 'en_cours', ['scanned_by' => $this->session->userdata('username')]);
            }
            echo json_encode(['status' => true, 'id' => $result[1], 'message' => 'Document ajouté']);
        } else {
            echo json_encode(['status' => false, 'message' => $result[1]]);
        }
    }

    /**
     * Met à jour les métadonnées d'un document (classement virtuel)
     */
    public function update_doc() {
        $this->_check_login();
        $this->_require_permission('retro', 'classer');
        if ($this->input->method() !== 'post') {
            echo json_encode(['status' => false, 'message' => 'Méthode non autorisée']);
            return;
        }

        $doc_id = (int)$this->input->post('doc_id');
        $doc = $this->Retro_model->get_document($doc_id);
        if (!$doc) {
            echo json_encode(['status' => false, 'message' => 'Document introuvable']);
            return;
        }

        $data = [
            'title'            => $this->input->post('title', TRUE),
            'doc_type'         => $this->input->post('doc_type', TRUE),
            'nature_document'  => $this->input->post('nature_document', TRUE),
            'sous_nature'      => $this->input->post('sous_nature', TRUE),
            'structure_dam'    => $this->input->post('structure_dam', TRUE),
            'structure_externe'=> $this->input->post('structure_externe', TRUE),
            'doc_date'         => $this->input->post('doc_date', TRUE) ?: null,
            'sender'           => $this->input->post('sender', TRUE),
            'recipient'        => $this->input->post('recipient', TRUE),
        ];

        if ($this->Retro_model->update_document($doc_id, $data)) {
            $this->Retro_model->log_audit([
                'retro_box_id' => $doc->retro_box_id,
                'user_id'      => $this->session->userdata('user_id'),
                'action'       => 'modification_document',
            ]);
            echo json_encode(['status' => true, 'message' => 'Document mis à jour']);
        } else {
            echo json_encode(['status' => false, 'message' => 'Erreur mise à jour']);
        }
    }

    /**
     * Supprime un document
     */
    public function delete_doc() {
        $this->_check_login();
        $this->_require_permission('retro', 'classer');
        if ($this->input->method() !== 'post') {
            echo json_encode(['status' => false, 'message' => 'Méthode non autorisée']);
            return;
        }

        $doc_id = (int)$this->input->post('doc_id');
        $doc = $this->Retro_model->get_document($doc_id);
        if (!$doc) {
            echo json_encode(['status' => false, 'message' => 'Document introuvable']);
            return;
        }

        // Supprimer le fichier physique si existe
        if ($doc->file_path && file_exists(FCPATH . $doc->file_path)) {
            unlink(FCPATH . $doc->file_path);
        }

        if ($this->Retro_model->delete_document($doc_id)) {
            $this->Retro_model->log_audit([
                'retro_box_id' => $doc->retro_box_id,
                'user_id'      => $this->session->userdata('user_id'),
                'action'       => 'suppression_document',
            ]);
            echo json_encode(['status' => true, 'message' => 'Document supprimé']);
        } else {
            echo json_encode(['status' => false, 'message' => 'Erreur suppression']);
        }
    }

    // =========================================================
    // FERMETURE / VALIDATION DE LA BOÎTE
    // =========================================================

    /**
     * Marque la boîte comme "scanne" (fin du scan)
     */
    public function close_scan($id) {
        $this->_check_login();
        $this->_require_permission('retro', 'valider');
        if ($this->input->method() !== 'post') {
            show_error('Méthode non autorisée', 405);
        }

        $box = $this->Retro_model->get_box((int)$id);
        if (!$box) {
            $this->session->set_flashdata('error', 'Boîte introuvable');
            redirect('retro');
        }

        $stats = $this->Retro_model->get_box_stats((int)$id);
        if ($stats['total'] === 0) {
            $this->session->set_flashdata('error', 'Impossible de fermer : aucun document dans la boîte');
            redirect('retro/open_box/' . $id);
        }

        $this->Retro_model->update_box_status((int)$id, 'scanne');
        $this->Retro_model->log_audit([
            'retro_box_id' => (int)$id,
            'user_id'      => $this->session->userdata('user_id'),
            'action'       => 'fermeture_scan',
        ]);
        $this->session->set_flashdata('success', 'Scan terminé. La boîte est prête pour le classement.');
        redirect('retro/open_box/' . $id);
    }

    /**
     * Valide la boîte (chef) → migration vers archives finales
     */
    public function validate_box($id) {
        $this->_check_login();
        $this->_require_permission('retro', 'valider');
        if ($this->input->method() !== 'post') {
            show_error('Méthode non autorisée', 405);
        }

        $box = $this->Retro_model->get_box((int)$id);
        if (!$box) {
            $this->session->set_flashdata('error', 'Boîte introuvable');
            redirect('retro');
        }

        if ($box->status !== 'classe') {
            $this->session->set_flashdata('error', 'La boîte doit être en statut "classée" pour être validée');
            redirect('retro/open_box/' . $id);
        }

        // Migration transactionnelle vers tb_archives
        $documents = $this->Retro_model->get_documents_by_box((int)$id);
        $migrated = 0;
        $errors = [];

        $this->db->trans_start();
        foreach ($documents as $doc) {
            // Générer un numéro de boîte final
            $final_box = 'RETRO-' . str_pad($box->id, 5, '0', STR_PAD_LEFT);

            $archive_data = [
                'numero_boite'      => $final_box,
                'emetteur'          => $doc->sender,
                'destinataire'      => $doc->recipient,
                'nature_document'   => $doc->nature_document,
                'sous_nature'       => $doc->sous_nature,
                'structure_dam'     => $doc->structure_dam,
                'structure_externe' => $doc->structure_externe,
                'reference'         => 'RETRO-' . $doc->id,
                'date_creation'     => $doc->doc_date ?: date('Y-m-d'),
                'type_document'     => $doc->doc_type,
                'description'       => $doc->title,
                'fichier'           => $doc->file_path,
                'created_by'        => $this->session->userdata('username'),
                'created_at'        => date('Y-m-d H:i:s'),
            ];

            if ($this->Archive_model->insert_archive($archive_data)) {
                $archive_id = $this->db->insert_id();
                $this->Retro_model->link_to_final_archive($doc->id, $archive_id);
                $migrated++;
            } else {
                $errors[] = "Document ID {$doc->id}";
            }
        }
        $this->db->trans_complete();

        if ($this->db->trans_status() && empty($errors)) {
            $this->Retro_model->update_box_status((int)$id, 'valide', ['validated_by' => $this->session->userdata('username')]);
            $this->Retro_model->log_audit([
                'retro_box_id' => (int)$id,
                'user_id'      => $this->session->userdata('user_id'),
                'action'       => 'validation_boite',
                'details'      => "Migration de $migrated documents vers archives finales",
            ]);
            $this->session->set_flashdata('success', "Boîte validée ! $migrated documents migrés vers les archives finales.");
        } else {
            $this->Retro_model->log_audit([
                'retro_box_id' => (int)$id,
                'user_id'      => $this->session->userdata('user_id'),
                'action'       => 'validation_boite_echec',
                'details'      => 'Erreurs : ' . implode(', ', $errors),
            ]);
            $this->session->set_flashdata('error', 'Erreur lors de la migration : ' . implode(', ', $errors));
        }
        redirect('retro/open_box/' . $id);
    }

    /**
     * Marque la boîte comme "classée" (fin du classement virtuel)
     */
    public function close_classement($id) {
        $this->_check_login();
        $this->_require_permission('retro', 'classer');
        if ($this->input->method() !== 'post') {
            show_error('Méthode non autorisée', 405);
        }

        $box = $this->Retro_model->get_box((int)$id);
        if (!$box) {
            $this->session->set_flashdata('error', 'Boîte introuvable');
            redirect('retro');
        }

        $stats = $this->Retro_model->get_box_stats((int)$id);
        if ($stats['pending'] > 0) {
            $this->session->set_flashdata('error', 'Tous les documents doivent avoir leurs métadonnées complètes');
            redirect('retro/open_box/' . $id);
        }

        $this->Retro_model->update_box_status((int)$id, 'classe');
        $this->Retro_model->log_audit([
            'retro_box_id' => (int)$id,
            'user_id'      => $this->session->userdata('user_id'),
            'action'       => 'fermeture_classement',
        ]);
        $this->session->set_flashdata('success', 'Classement terminé. La boîte est prête pour validation.');
        redirect('retro/open_box/' . $id);
    }

    /**
     * Supprime une boîte (si en_attente ou en_cours seulement)
     */
    public function delete_box($id) {
        $this->_check_login();
        $this->_require_permission('retro', 'supprimer');
        if ($this->input->method() !== 'post') {
            show_error('Méthode non autorisée', 405);
        }

        $box = $this->Retro_model->get_box((int)$id);
        if (!$box) {
            $this->session->set_flashdata('error', 'Boîte introuvable');
            redirect('retro');
        }

        if (!in_array($box->status, ['en_attente', 'en_cours'])) {
            $this->session->set_flashdata('error', 'Impossible de supprimer une boîte déjà scannée/classée/validée');
            redirect('retro');
        }

        if ($this->Retro_model->delete_box((int)$id)) {
            $this->session->set_flashdata('success', 'Boîte supprimée');
        } else {
            $this->session->set_flashdata('error', 'Erreur suppression');
        }
        redirect('retro');
    }

    /**
     * Autocomplétion pour les champs
     */
    public function get_natures() {
        $this->_check_login();
        $q = $this->input->get('q', TRUE);
        $this->db->select('DISTINCT nature_document')->like('nature_document', $q)->from('tb_documents')->limit(10);
        echo json_encode(array_column($this->db->get()->result_array(), 'nature_document'));
    }

    public function get_sous_natures() {
        $this->_check_login();
        $q = $this->input->get('q', TRUE);
        $this->db->select('DISTINCT sous_nature')->like('sous_nature', $q)->from('tb_documents')->limit(10);
        echo json_encode(array_column($this->db->get()->result_array(), 'sous_nature'));
    }

    public function get_structures() {
        $this->_check_login();
        echo json_encode($this->Archive_model->get_structures_list());
    }
}