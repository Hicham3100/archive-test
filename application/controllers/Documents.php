<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Contrôleur Documents — Gestion des pré-archives, archives finales et PDF
 *
 * P3/ARCHI-04 : Extrait du God Class Archive.php
 * Responsabilités :
 *   - Page d'accueil post-login
 *   - Pré-archives (enregistrement, recherche AJAX, validation)
 *   - Archives finales (consultation, recherche AJAX)
 *   - Service PDF sécurisé (token + serve)
 *   - Journalisation des consultations
 *   - Autocomplétions (émetteurs, destinataires, structures, etc.)
 */
class Documents extends MY_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Archive_model');
        $this->load->helper(['url', 'menu']);
        $this->load->library('form_validation');

        // Construction des menus si connecté
        if ($this->session->userdata('role')) {
            $role      = $this->session->userdata('role');
            $grade     = $this->session->userdata('grade');
            $username  = $this->session->userdata('username');
            $structures = $this->Archive_model->get_user_structures($username);
            $this->data['menus'] = build_navigation_menus($role, $grade, in_array('SRH', $structures));
        } else {
            $this->data['menus'] = [];
        }
    }

    // ========== ACCUEIL ==========

    /** Page d'accueil après connexion */
    public function index() {
        $this->_check_login();
        $data = array_merge($this->data, ['user' => $this->session->userdata()]);
        $this->load->view('header', $data);
        $this->load->view('archive', $data);
        $this->load->view('footer');
    }

    // ========== PRÉ-ARCHIVES ==========

    /** Affiche la liste des pré-archives selon les droits de l'utilisateur */
    public function prearchive() {
        $this->_check_login();
        $this->_require_permission('prearchives', 'consulter');
        $structures = $this->_get_current_user_structures();
        $data = array_merge($this->data, [
            'user'      => $this->session->userdata(),
            'documents' => $this->Archive_model->get_documents($structures),
        ]);
        $this->load->view('header', $data);
        $this->load->view('prearchive', $data);
        $this->load->view('footer');
    }

    /** Enregistre un nouveau document en pré-archive */
    public function save_document() {
        $this->_check_login();
        $this->_require_permission('prearchives', 'ajouter');
        $this->form_validation->set_rules('numero_boite', 'Numéro de boîte', 'required');
        $this->form_validation->set_rules('emetteur', 'Émetteur', 'required');
        $this->form_validation->set_rules('destinataire', 'Destinataire', 'required');
        $this->form_validation->set_rules('nature_document', 'Nature du document', 'required');
        if ($this->form_validation->run() == FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('documents/index');
        }
        $fichier_path = NULL;
        if (!empty($_FILES['fichier']['name'])) {
            $config['upload_path']   = './uploads/documents/';
            $config['allowed_types'] = 'pdf|doc|docx|xls|xlsx|jpg|png';
            $config['max_size']      = 10240;
            $config['encrypt_name']  = TRUE;
            $this->load->library('upload', $config);
            if (!$this->upload->do_upload('fichier')) {
                $this->session->set_flashdata('error', $this->upload->display_errors());
                redirect('documents/index');
            } else {
                $fichier_path = 'uploads/documents/' . $this->upload->data('file_name');
            }
        }
        
        $data = [
            'numero_boite'      => $this->input->post('numero_boite', TRUE),
            'emetteur'          => $this->input->post('emetteur', TRUE),
            'destinataire'      => $this->input->post('destinataire', TRUE),
            'nature_document'   => $this->input->post('nature_document', TRUE),
            'sous_nature'       => $this->input->post('sous_nature', TRUE),
            'structure_dam'     => $this->input->post('structure_dam', TRUE),
            'structure_externe' => $this->input->post('structure_externe', TRUE),
            'reference'         => $this->input->post('reference', TRUE),
            'date_creation'     => $this->input->post('date_creation', TRUE),
            'type_document'     => $this->input->post('type_document', TRUE),
            'description'       => $this->input->post('description', TRUE),
            'fichier'           => $fichier_path,
            'created_by'        => $this->session->userdata('username'),
            'created_at'        => date('Y-m-d H:i:s'),
        ];
        if ($this->Archive_model->insert_document($data)) {
            $this->Archive_model->log_activity($this->session->userdata('username'), 'Création document', 'Boîte n°' . $data['numero_boite']);
            $this->session->set_flashdata('success', 'Document enregistré.');
        } else {
            $this->session->set_flashdata('error', 'Erreur lors de l\'enregistrement.');
        }
        redirect('documents/index');
    }

    /** Recherche AJAX sur les pré-archives (pagination côté serveur) */
    public function search_documents_ajax() {
        $this->_check_login();
        if (!$this->_can_see_prearchive()) { echo json_encode([]); return; }
        $structures = $this->_get_current_user_structures();
        $role       = $this->session->userdata('role');
        $grade      = $this->session->userdata('grade');
        $page       = max(1, (int) $this->input->post('page'));
        $per_page   = min(100, max(5, (int) ($this->input->post('per_page') ?: 10)));
        $offset     = ($page - 1) * $per_page;
        $emetteur     = $this->input->post('emetteur', TRUE);
        $destinataire = $this->input->post('destinataire', TRUE);
        $sous_nature  = $this->input->post('sous_nature', TRUE);
        $annee        = $this->input->post('annee', TRUE);
        $date_debut   = $this->input->post('date_debut', TRUE);
        $date_fin     = $this->input->post('date_fin', TRUE);
        if ($role == 1 || $grade == 'Gestionnaire') {
            $structure_filter = $this->input->post('structure', TRUE);
            $structures = !empty($structure_filter) ? [$structure_filter] : [];
        }
        $total = $this->Archive_model->count_documents_search($emetteur, $destinataire, $sous_nature, $annee, $structures, $date_debut, $date_fin);
        $docs  = $this->Archive_model->search_documents($emetteur, $destinataire, $sous_nature, $annee, $structures, $date_debut, $date_fin, $per_page, $offset);
        header('Content-Type: application/json');
        echo json_encode([
            'data'        => $docs,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $per_page,
            'total_pages' => (int) ceil($total / $per_page),
        ]);
    }

    /** Valide un document et le déplace vers les archives finales (TRANSACTION ATOMIQUE) */
    public function validate_document() {
        $this->_check_login();
        if (!$this->_can_validate()) { echo json_encode(['status' => false]); return; }
        $document_id  = $this->input->post('document_id');
        $numero_boite = $this->input->post('numero_boite');
        $document     = $this->Archive_model->get_document_by_id($document_id);
        if (!$document) {
            echo json_encode(['status' => false, 'message' => 'Document introuvable.']);
            return;
        }
        // Utiliser le fichier existant du document pré-archive
        $file_path = $document->fichier;
        if (empty($file_path) || !file_exists(FCPATH . $file_path)) {
            echo json_encode(['status' => false, 'message' => 'Fichier source manquant sur le disque.']);
            return;
        }
        // Copier le fichier vers assets/archives/ (structure par boîte)
        $folder_name = str_pad($numero_boite, 7, '0', STR_PAD_LEFT);
        $upload_path = FCPATH . 'assets/archives/' . $folder_name . '/';
        if (!is_dir($upload_path)) mkdir($upload_path, 0755, true);
        $file_name   = basename($file_path);
        $dest_path   = $upload_path . $file_name;
        if (!copy(FCPATH . $file_path, $dest_path)) {
            echo json_encode(['status' => false, 'message' => 'Échec copie fichier.']);
            return;
        }
        $archive_file_path = 'assets/archives/' . $folder_name . '/' . $file_name;
        $data = [
            'numero_boite'      => $document->numero_boite,
            'emetteur'          => $document->emetteur,
            'destinataire'      => $document->destinataire,
            'nature_document'   => $document->nature_document,
            'sous_nature'       => $document->sous_nature,
            'structure_dam'     => $document->structure_dam,
            'structure_externe' => $document->structure_externe,
            'reference'         => $document->reference,
            'date_creation'     => $document->date_creation,
            'type_document'     => $document->type_document,
            'description'       => $document->description,
            'fichier'           => $archive_file_path,
            'created_by'        => $this->session->userdata('username'),
            'created_at'        => date('Y-m-d H:i:s'),
        ];

        // === TRANSACTION ATOMIQUE ===
        $this->db->trans_start();
        $insert_ok = $this->Archive_model->insert_archive($data);
        $delete_ok = $this->Archive_model->delete_document($document_id);
        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE || !$insert_ok || !$delete_ok) {
            // Rollback automatique : le document reste en pré-archive
            echo json_encode(['status' => false, 'message' => 'Erreur lors de la validation. Veuillez réessayer.']);
            return;
        }

        $this->Archive_model->log_activity($this->session->userdata('username'), 'Validation archive', 'Document ID ' . $document_id . ' archivé boîte ' . $numero_boite);
        echo json_encode(['status' => true, 'message' => 'Document archivé avec succès.']);
    }

    // ========== ARCHIVES FINALES ==========

    /** Affiche les archives finales selon les droits */
    public function archive_final() {
        $this->_check_login();
        $structures = $this->_get_current_user_structures();
        $data = array_merge($this->data, [
            'user'      => $this->session->userdata(),
            'documents' => $this->Archive_model->get_archives($structures),
        ]);
        $this->load->view('header', $data);
        $this->load->view('archive_final', $data);
        $this->load->view('footer');
    }

    /** Recherche AJAX sur les archives finales */
    public function search_archives_ajax() {
        $this->_check_login();
        $structures = $this->_get_current_user_structures();
        $role       = $this->session->userdata('role');
        $grade      = $this->session->userdata('grade');
        $page       = max(1, (int) $this->input->post('page'));
        $per_page   = min(100, max(5, (int) ($this->input->post('per_page') ?: 10)));
        $offset     = ($page - 1) * $per_page;
        $numero_boite = $this->input->post('numero_boite', TRUE);
        $emetteur     = $this->input->post('emetteur', TRUE);
        $destinataire = $this->input->post('destinataire', TRUE);
        $sous_nature  = $this->input->post('sous_nature', TRUE);
        $date_debut   = $this->input->post('date_debut', TRUE);
        $date_fin     = $this->input->post('date_fin', TRUE);
        $mot_cle      = $this->input->post('mot_cle', TRUE);
        if ($role == 1 || $grade == 'Gestionnaire') {
            $structure_filter = $this->input->post('structure', TRUE);
            $structures = !empty($structure_filter) ? [$structure_filter] : [];
        }
        $total    = $this->Archive_model->count_archives_search($numero_boite, $emetteur, $destinataire, $sous_nature, '', $structures, $date_debut, $date_fin, $mot_cle);
        $archives = $this->Archive_model->search_archives($numero_boite, $emetteur, $destinataire, $sous_nature, '', $structures, $date_debut, $date_fin, $mot_cle, $per_page, $offset);
        header('Content-Type: application/json');
        echo json_encode([
            'data'        => $archives,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $per_page,
            'total_pages' => (int) ceil($total / $per_page),
        ]);
    }

    // ========== PROTECTION PDF ==========

    /**
     * Génère un token sécurisé et redirige vers la visionneuse PDF.
     * SEC-03 : Token random_bytes(32) à usage unique stocké en session.
     * IDOR-FIX : Vérification des droits d'accès selon la structure de l'utilisateur.
     */
    public function view_pdf_protected() {
        $this->_check_login();
        
        $file = $this->input->get('file');
        if (empty($file)) show_404();

        $file_path = FCPATH . $file;
        $real_path = realpath($file_path);
        $allowed_dirs = [
            rtrim(FCPATH . 'assets/archives/', '/\\') . DIRECTORY_SEPARATOR,
            rtrim(FCPATH . 'uploads/', '/\\') . DIRECTORY_SEPARATOR,
            rtrim(FCPATH . 'uploads/documents/', '/\\') . DIRECTORY_SEPARATOR,
        ];
        $is_valid = false;
        foreach ($allowed_dirs as $dir) {
            $norm_real = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $real_path);
            $norm_dir  = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $dir);
            if ($real_path !== false && strpos($norm_real, $norm_dir) === 0) {
                $is_valid = true; break;
            }
        }
        if (!$is_valid || !preg_match('/\.pdf$/i', $file) || !file_exists($file_path)) show_404();

        // === VÉRIFICATION DES DROITS D'ACCÈS (CORRECTION IDOR) ===
        // Admin (role=1) et Gestionnaire (grade='Gestionnaire') ont accès à tout
        if (!$this->_is_admin() && !$this->_is_gestionnaire()) {
            $user_structures = $this->_get_current_user_structures();
            $access_granted = false;

            // 1. Chercher dans tb_archives
            $archive = $this->Archive_model->get_archive_by_file($file);
            if ($archive && !empty($archive['structure_dam'])) {
                $access_granted = in_array($archive['structure_dam'], $user_structures);
            }
            // 2. Chercher dans tb_documents (pré-archives)
            elseif ($document = $this->Archive_model->get_document_by_file($file)) {
                if (!empty($document['structure_dam'])) {
                    $access_granted = in_array($document['structure_dam'], $user_structures);
                }
            }
            // 3. Chercher dans digital_documents
            else {
                $this->load->model('Digital_model');
                $digital = $this->Digital_model->get_document_by_storage_path($file);
                if ($digital && !empty($digital['producer_service'])) {
                    $access_granted = in_array($digital['producer_service'], $user_structures);
                }
            }

            // Fichier orphelin (non trouvé dans aucune table) ou structure non autorisée -> 404
            if (!$access_granted) {
                show_404();
            }
        }

        $token = bin2hex(random_bytes(32)); // SEC-03
        $this->session->set_userdata('pdf_token_' . $token, $file_path);
        $data['pdf_url'] = site_url('documents/serve_protected_pdf?token=' . $token);
        $this->load->view('pdf_viewer_protected', $data);
    }

    /** Sert le fichier PDF via le token de session (consommé après usage) */
    public function serve_protected_pdf() {
        $this->_check_login();
        $token     = $this->input->get('token');
        if (!$token) show_404();
        $file_path = $this->session->userdata('pdf_token_' . $token);
        if (!$file_path || !file_exists($file_path)) show_404();
        $this->session->unset_userdata('pdf_token_' . $token);
        if (ob_get_level()) ob_end_clean();
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($file_path) . '"');
        header('Content-Length: ' . filesize($file_path));
        header('X-Content-Type-Options: nosniff');
        readfile($file_path);
        exit;
    }

    /** Sert un fichier du dossier personnel (PDF/image) de manière sécurisée */
    public function serve_personnel_file() {
        $this->_check_login();
        $this->_check_personnel_access();
        $file      = $this->input->get('file');
        if (empty($file)) show_404();

        // Non-admin : la visionneuse modale (aperçu + filigrane) est utilisée à la place
        if (!$this->_is_admin()) {
            redirect('personnel/preview_file?file=' . rawurlencode($file));
        }

        $file_path   = FCPATH . $file;
        $real_path   = realpath($file_path);
        $allowed_dir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'dossiers_personnel' . DIRECTORY_SEPARATOR;
        $norm_real = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $real_path);
        $norm_dir  = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $allowed_dir);
        if ($real_path !== false && strpos($norm_real, $norm_dir) === 0 && file_exists($file_path)) {
            // Journalisation consultation (ne bloque jamais l'ouverture)
            if ($this->db->table_exists('consultation_log')) {
                try {
                    $this->db->insert('consultation_log', [
                        'username'      => $this->session->userdata('username'),
                        'document_type' => 'personnel',
                        'document_id'   => 0,
                        'fichier'       => $file,
                        'ip_address'    => $this->input->ip_address(),
                        'created_at'    => date('Y-m-d H:i:s'),
                    ]);
                } catch (Exception $e) {
                    // silencieux : l'ouverture du PDF prime
                }
            }

            $mime_types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
            $ext          = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
            $content_type = $mime_types[$ext] ?? 'application/octet-stream';
            if (ob_get_level()) ob_end_clean();
            header('Content-Type: ' . $content_type);
            header('Content-Disposition: inline; filename="' . basename($file_path) . '"');
            header('Content-Length: ' . filesize($file_path));
            header('X-Content-Type-Options: nosniff');
            readfile($file_path);
            exit;
        }
        show_404();
    }

    // ========== APERÇU / TÉLÉCHARGEMENT ARCHIVES FINALES ==========

    /**
     * Résout un fichier d'archive finale : chemin normalisé, realpath confiné,
     * extension autorisée, correspondance EXACTE à tb_archives.fichier,
     * restriction structure_dam pour un utilisateur non admin/gestionnaire.
     *
     * @param string $file Chemin relatif demandé (ex: 'uploads/retro/x.pdf')
     * @return array|false ['file_path'=>chemin absolu, 'mime'=>type, 'document_id'=>int] ou false
     */
    protected function _resolve_archive_file($file) {
        if (!is_string($file) || $file === '' || strpos($file, '..') !== false || strpos($file, '\\') !== false) {
            return false;
        }

        $mime_types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!isset($mime_types[$ext])) {
            return false;
        }

        $file_path = FCPATH . $file;
        $real_path = realpath($file_path);
        if ($real_path === false || !is_file($real_path)) {
            return false;
        }
        $allowed_dirs = [
            FCPATH . 'uploads' . DIRECTORY_SEPARATOR,
            FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'archives' . DIRECTORY_SEPARATOR,
        ];
        $norm_real = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $real_path);
        $contained = false;
        foreach ($allowed_dirs as $dir) {
            $norm_dir = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $dir);
            if (strpos($norm_real, $norm_dir) === 0) {
                $contained = true; break;
            }
        }
        if (!$contained) {
            return false;
        }

        // Correspondance EXACTE avec tb_archives.fichier
        if (!$this->db->table_exists('tb_archives')) {
            return false;
        }
        $row = $this->db->get_where('tb_archives', ['fichier' => $file])->row_array();
        if (!$row) {
            return false;
        }

        // Non admin/gestionnaire : structure_dam de la ligne dans ses structures (UNIQUEMENT structure_dam)
        $role  = $this->session->userdata('role');
        $grade = $this->session->userdata('grade');
        if ($role != 1 && !in_array($grade, ['Gestionnaire', 'Directeur'])) {
            $structures = $this->_get_current_user_structures();
            if (empty($row['structure_dam']) || !in_array($row['structure_dam'], $structures, true)) {
                return false;
            }
        }

        return ['file_path' => $real_path, 'mime' => $mime_types[$ext], 'document_id' => (int) $row['id']];
    }

    /** Aperçu inline d'un fichier d'archive finale (non admin restreint à ses structures) */
    public function preview_archive_file() {
        $this->_check_login();
        $file = $this->input->get('file');
        $resolved = $this->_resolve_archive_file($file);
        if ($resolved === false) {
            show_404();
        }

        if ($this->db->table_exists('consultation_log')) {
            try {
                $this->db->insert('consultation_log', [
                    'username'      => $this->session->userdata('username'),
                    'document_type' => 'archive',
                    'document_id'   => $resolved['document_id'],
                    'fichier'       => $file,
                    'ip_address'    => $this->input->ip_address(),
                    'created_at'    => date('Y-m-d H:i:s'),
                ]);
            } catch (\Exception $e) {
                log_message('error', 'Echec consultation_log preview_archive_file: ' . $e->getMessage());
            }
        }

        if (ob_get_level()) ob_end_clean();
        header('Content-Type: ' . $resolved['mime']);
        header('Content-Disposition: inline; filename="' . basename($resolved['file_path']) . '"');
        header('Content-Length: ' . filesize($resolved['file_path']));
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($resolved['file_path']);
        exit;
    }

    /** Téléchargement d'un fichier d'archive finale (admin uniquement) */
    public function download_archive_file() {
        $this->_check_login();
        if (!$this->_is_admin()) {
            show_error('Accès refusé.', 403);
        }
        $file = $this->input->get('file');
        $resolved = $this->_resolve_archive_file($file);
        if ($resolved === false) {
            show_404();
        }

        if ($this->db->table_exists('consultation_log')) {
            try {
                $this->db->insert('consultation_log', [
                    'username'      => $this->session->userdata('username'),
                    'document_type' => 'archive_download',
                    'document_id'   => $resolved['document_id'],
                    'fichier'       => $file,
                    'ip_address'    => $this->input->ip_address(),
                    'created_at'    => date('Y-m-d H:i:s'),
                ]);
            } catch (\Exception $e) {
                log_message('error', 'Echec consultation_log download_archive_file: ' . $e->getMessage());
            }
        }

        if (ob_get_level()) ob_end_clean();
        header('Content-Type: ' . $resolved['mime']);
        header('Content-Disposition: attachment; filename="' . basename($resolved['file_path']) . '"');
        header('Content-Length: ' . filesize($resolved['file_path']));
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($resolved['file_path']);
        exit;
    }

    // ========== JOURNALISATION CONSULTATION ==========

    /** Enregistre une consultation de document (appelé en AJAX) */
    public function log_consultation_ajax() {
        $this->_check_login();
        $this->db->insert('consultation_log', [
            'username'      => $this->session->userdata('username'),
            'document_type' => $this->input->post('type'),
            'document_id'   => $this->input->post('document_id'),
            'fichier'       => $this->input->post('file'),
            'ip_address'    => $this->input->ip_address(), // POST-03
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        echo json_encode(['status' => 'success']);
    }

    // ========== AUTOCOMPLÉTIONS ==========

    public function get_numeroboite() {
        $this->_check_login();
        $q = $this->input->get('q', TRUE);
        $this->db->distinct()->select('numero_boite')->like('numero_boite', $q)->from('tb_archives')->limit(10);
        echo json_encode(array_column($this->db->get()->result_array(), 'numero_boite'));
    }

    public function get_emetteurs() {
        $this->_check_login();
        $q = $this->input->get('q', TRUE);
        $this->db->distinct()->select('emetteur')->like('emetteur', $q)->from('tb_documents')->limit(10);
        echo json_encode(array_column($this->db->get()->result_array(), 'emetteur'));
    }

    public function get_destinataires() {
        $this->_check_login();
        $q = $this->input->get('q', TRUE);
        $this->db->distinct()->select('destinataire')->like('destinataire', $q)->from('tb_documents')->limit(10);
        echo json_encode(array_column($this->db->get()->result_array(), 'destinataire'));
    }

    public function get_sous_natures() {
        $this->_check_login();
        $q = $this->input->get('q', TRUE);
        $this->db->distinct()->select('sous_nature')->like('sous_nature', $q)->from('tb_documents')->limit(10);
        echo json_encode(array_column($this->db->get()->result_array(), 'sous_nature'));
    }

    // ========== FILTRES ARCHIVES FINALES (tb_archives) ==========
    // Distincts de get_emetteurs/get_destinataires/get_sous_natures (tb_documents, prearchive).
    // Restriction par structure : non admin/gestionnaire limité à ses structures.

    private function _restrict_archive_filters($q, $col) {
        $role     = $this->session->userdata('role');
        $grade    = $this->session->userdata('grade');
        $is_ag    = ($role == 1 || $grade == 'Gestionnaire');
        $structures = $is_ag ? [] : $this->_get_current_user_structures();
        $this->db->distinct()->select($col)
            ->where($col . ' IS NOT NULL')
            ->where($col . " <> ''", NULL, FALSE)
            ->like($col, $q)
            ->from('tb_archives')->limit(10);
        if (!empty($structures)) {
            $this->db->group_start();
            foreach ($structures as $s) {
                $this->db->or_where('structure_dam', $s);
                $this->db->or_where('sous_nature', $s);
            }
            $this->db->group_end();
        }
        return array_column($this->db->get()->result_array(), $col);
    }

    public function get_emetteurs_archives() {
        $this->_check_login();
        echo json_encode($this->_restrict_archive_filters($this->input->get('q', TRUE), 'emetteur'));
    }

    public function get_destinataires_archives() {
        $this->_check_login();
        echo json_encode($this->_restrict_archive_filters($this->input->get('q', TRUE), 'destinataire'));
    }

    public function get_sous_natures_archives() {
        $this->_check_login();
        echo json_encode($this->_restrict_archive_filters($this->input->get('q', TRUE), 'sous_nature'));
    }

    public function get_structures_list() {
        $this->_check_login();
        echo json_encode($this->Archive_model->get_structures_list());
    }

    /**
     * Retourne les informations d'un document de pré-archive (AJAX)
     * Utilisé par la modale de validation pour afficher le document
     */
    public function get_prearchive_document($id) {
        $this->_check_login();
        header('Content-Type: application/json');
        if (!$this->_can_see_prearchive()) {
            echo json_encode(null);
            return;
        }
        $doc = $this->db->get_where('tb_documents', ['id' => (int)$id])->row();
        if (!$doc) {
            echo json_encode(null);
            return;
        }
        echo json_encode([
            'id'              => $doc->id,
            'numero_boite'    => $doc->numero_boite,
            'reference'       => $doc->reference,
            'emetteur'        => $doc->emetteur,
            'destinataire'    => $doc->destinataire,
            'fichier'         => $doc->fichier,
        ]);
    }
}
