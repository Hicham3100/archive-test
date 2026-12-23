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

        $role = (int) $this->session->userdata('role');
        $grade = $this->session->userdata('grade');
        $username = $this->session->userdata('username');
        $structures = $username ? $this->Archive_model->get_user_structures($username) : [];
        $this->data['menus'] = build_navigation_menus($role, $grade, in_array('SRH', $structures, true));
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

    // =========================================================
    // CLASSEMENT VIRTUEL
    // =========================================================

    /**
     * Interface de classement (documents à gauche, arborescence à droite)
     */
    public function classify($id) {
        $this->_check_login();
        $this->_require_permission('retro', 'classer');

        $box = $this->Retro_model->get_box((int)$id);
        if (!$box) {
            show_404();
        }

        // Vérifier que le scan est terminé
        if (!in_array($box->status, ['scanne', 'classe', 'valide'])) {
            $this->session->set_flashdata('error', 'Le scan doit être terminé avant de classer.');
            redirect('retro/open_box/' . $id);
        }

        $documents = $this->Retro_model->get_documents_by_box((int)$id);

        // Récupérer l'arborescence du fonds RETRO (id=1)
        $this->load->model('Classification_model');
        $classification_tree = $this->Classification_model->get_tree(1);

        $data = array_merge($this->data, [
            'user'       => $this->session->userdata(),
            'box'        => $box,
            'documents'  => $documents,
            'tree'       => $classification_tree,
        ]);
        $this->load->view('header', $data);
        $this->load->view('retro/classify', $data);
        $this->load->view('footer');
    }

    /**
     * Assigner un nœud de classification à un document (AJAX)
     */
    public function assign_classif() {
        $this->_check_login();
        $this->_require_permission('retro', 'classer');

        if ($this->input->method() !== 'post') {
            echo json_encode(['status' => false, 'message' => 'Méthode non autorisée']);
            return;
        }

        $doc_id = (int)$this->input->post('doc_id');
        $node_id = (int)$this->input->post('node_id');

        $doc = $this->Retro_model->get_document($doc_id);
        if (!$doc) {
            echo json_encode(['status' => false, 'message' => 'Document introuvable']);
            return;
        }

        // Vérifier que le nœud existe
        $this->load->model('Classification_model');
        $node = $this->Classification_model->get_node($node_id);
        if (!$node) {
            echo json_encode(['status' => false, 'message' => 'Nœud de classification introuvable']);
            return;
        }

        // Mettre à jour le document
        if ($this->Retro_model->update_document($doc_id, ['classification_node_id' => $node_id])) {
            $this->Retro_model->log_audit([
                'retro_box_id' => $doc->retro_box_id,
                'user_id'      => $this->session->userdata('user_id'),
                'action'       => 'classement_document',
                'details'      => "Document {$doc_id} classé dans le nœud {$node['cote']} - {$node['libelle']}",
            ]);
            echo json_encode(['status' => true, 'message' => 'Document classé', 'node_cote' => $node['cote'], 'node_libelle' => $node['libelle']]);
        } else {
            echo json_encode(['status' => false, 'message' => 'Erreur lors du classement']);
        }
    }

    /**
     * Fermer le classement (passer en statut 'classe')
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

        // Vérifier que tous les documents sont classés
        $documents = $this->Retro_model->get_documents_by_box((int)$id);
        $unclassified = array_filter($documents, function($d) { return empty($d->classification_node_id); });

        if (!empty($unclassified)) {
            $this->session->set_flashdata('error', 'Tous les documents doivent être classés avant de fermer le classement.');
            redirect('retro/classify/' . $id);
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
     * Liste des boîtes prêtes pour validation (statut 'classe')
     */
    public function validate_list() {
        $this->_check_login();
        $this->_require_permission('retro', 'valider');

        $boxes = $this->Retro_model->get_boxes_for_validation();

        // Ajouter les stats à chaque boîte
        foreach ($boxes as $box) {
            $box->stats = $this->Retro_model->get_box_stats($box->id);
            $box->unclassified_count = $this->Retro_model->count_unclassified_docs($box->id);
        }

        $data = array_merge($this->data, [
            'user'  => $this->session->userdata(),
            'boxes' => $boxes,
        ]);
        $this->load->view('header', $data);
        $this->load->view('retro/validate_list', $data);
        $this->load->view('footer');
    }

    /**
     * Valide la boîte (chef) → migration vers archives finales
     * Génère un numéro de boîte définitif au format DEF-RETRO-YYYY-NNN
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

        // Vérifier que TOUS les documents sont classés (ont classification_node_id)
        $unclassified_count = $this->Retro_model->count_unclassified_docs((int)$id);
        if ($unclassified_count > 0) {
            $this->session->set_flashdata('error', "Impossible de valider : $unclassified_count document(s) ne sont pas encore classés.");
            redirect('retro/open_box/' . $id);
        }

        // Générer le numéro de boîte définitif séquentiel : DEF-RETRO-YYYY-NNN
        $final_box_number = $this->Retro_model->generate_final_box_number();

        // ===== COPIE PHYSIQUE VERS uploads/archives_finales (AVANT toute insertion) =====
        $documents    = $this->Retro_model->get_documents_by_box((int)$id);
        $copied_files = []; // index du document => chemin absolu de la copie
        $copied_rel   = []; // index du document => chemin relatif (slashs avants)
        $copy_failed  = false;

        $box_dir    = date('Y') . '/' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string)$final_box_number);
        $retro_dir  = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'retro' . DIRECTORY_SEPARATOR;
        $arch_root  = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'archives_finales' . DIRECTORY_SEPARATOR;
        $htaccess   = $arch_root . '.htaccess';

        foreach ($documents as $key => $doc) {
            $rel_src = trim((string) $doc->file_path);
            if ($rel_src === '') {
                continue;
            }

            // realpath confiné à uploads/retro/
            $real_src   = realpath(FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $rel_src));
            $norm_src   = $real_src !== false ? str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $real_src) : '';
            $norm_retro = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $retro_dir);
            if ($real_src === false || !is_file($real_src) || strpos($norm_src, $norm_retro) !== 0) {
                $copy_failed = true;
                break;
            }

            $ext      = strtolower(pathinfo($rel_src, PATHINFO_EXTENSION));
            $rel_dest = 'uploads/archives_finales/' . $box_dir . '/' . bin2hex(random_bytes(8)) . ($ext !== '' ? '.' . $ext : '');
            $dest     = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $rel_dest);

            $dest_dir = dirname($dest);
            if (!is_dir($dest_dir) && !mkdir($dest_dir, 0755, true)) {
                $copy_failed = true;
                break;
            }

            // .htaccess de protection (Require all denied) créé si absent
            if (!file_exists($htaccess)) {
                @file_put_contents($htaccess, "Require all denied\n");
            }

            clearstatcache(true, $real_src);
            $ok = copy($real_src, $dest) && is_file($dest);
            if ($ok && function_exists('hash_file')) {
                $ok = hash_file('sha256', $real_src) === hash_file('sha256', $dest);
                if (!$ok) {
                    log_message('error', 'validate_box ' . $id . ' : integrite SHA-256 echouee pour ' . $rel_dest);
                }
            } elseif ($ok) {
                // retombée si hash_file indisponible : on se rabat sur la taille
                $ok = filesize($real_src) === filesize($dest);
            }
            if (!$ok) { $copy_failed = true; break; }

            $copied_files[$key] = $dest;
            $copied_rel[$key]   = $rel_dest;
        }

        if ($copy_failed) {
            // Échec : supprime les copies déjà créées pendant cet appel, statut inchangé
            foreach ($copied_files as $orphan) {
                @unlink($orphan);
            }
            log_message('error', 'validate_box ' . $id . ' : echec de la copie vers archives finales (' . $box_dir . '), boite non modifiee');
            $this->session->set_flashdata('error', 'Erreur : impossible de copier le(s) fichier(s) vers les archives finales. La boîte n\'a pas été validée.');
            redirect('retro/validate_list');
        }

        // ===== MIGRATION TRANSACTIONNELLE VERS tb_archives (chemin = nouvelle copie) =====
        $migrated = 0;
        $errors = [];

        $this->db->trans_start();
        foreach ($documents as $key => $doc) {
            // Retombée défensive : jamais vers l'original de uploads/retro/ (purgeable)
            $fichier_doc = isset($copied_rel[$key]) ? $copied_rel[$key] : '';
            if ($fichier_doc === '' && !empty($doc->file_path)) {
                log_message('error', 'validate_box ' . $id . " : document " . $doc->id . " sans copie (cas defensif) : fichier d'archive vide au lieu de pointer vers l'original");
            }

            $archive_data = [
                'numero_boite'      => $final_box_number,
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
                'fichier'           => $fichier_doc,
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
        // Mise à jour du statut DANS la transaction
        $this->Retro_model->update_box_status((int)$id, 'valide', [
            'validated_by' => $this->session->userdata('username'),
            'final_box_number' => $final_box_number,
        ]);
        $this->db->trans_complete();

        if ($this->db->trans_status() && empty($errors)) {
            $this->Retro_model->log_audit([
                'retro_box_id' => (int)$id,
                'user_id'      => $this->session->userdata('user_id'),
                'action'       => 'validation_boite',
                'details'      => "Migration de $migrated documents vers archives finales (Boîte définitive: $final_box_number), fichiers copiés dans uploads/archives_finales/",
            ]);
            $this->session->set_flashdata('success', "Boîte validée ! $migrated documents migrés vers les archives finales (Boîte: $final_box_number).");
        } else {
            // Rollback : supprime les copies créées, statut inchangé
            foreach ($copied_files as $orphan) {
                @unlink($orphan);
            }
            log_message('error', 'validate_box ' . $id . ' : echec de la transaction, copies supprimees : ' . implode(', ', $errors));
            $this->Retro_model->log_audit([
                'retro_box_id' => (int)$id,
                'user_id'      => $this->session->userdata('user_id'),
                'action'       => 'validation_boite_echec',
                'details'      => 'Erreurs : ' . implode(', ', $errors),
            ]);
            $this->session->set_flashdata('error', 'Erreur lors de la migration : ' . implode(', ', $errors));
        }
        // Les originaux de uploads/retro/ sont conservés (jamais supprimés ici)
        redirect('retro/validate_list');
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
        $this->db->distinct()->select('nature_document')->like('nature_document', $q)->from('tb_documents')->limit(10);
        echo json_encode(array_column($this->db->get()->result_array(), 'nature_document'));
    }

    public function get_sous_natures() {
        $this->_check_login();
        $q = $this->input->get('q', TRUE);
        $this->db->distinct()->select('sous_nature')->like('sous_nature', $q)->from('tb_documents')->limit(10);
        echo json_encode(array_column($this->db->get()->result_array(), 'sous_nature'));
    }

    public function get_structures() {
        $this->_check_login();
        echo json_encode($this->Archive_model->get_structures_list());
    }
}