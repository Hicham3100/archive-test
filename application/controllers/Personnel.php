<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Contrôleur Personnel — Gestion du personnel sortant
 *
 * P3/ARCHI-04 : Extrait du God Class Archive.php
 * BUG-04 : Remplace l'ancien Personnel.php (redirigait sans logique).
 * Responsabilités : liste paginée, ajout, modification, suppression, AJAX.
 * Accès réservé : admin, Directeur, ou utilisateur de la structure SRH.
 */
class Personnel extends MY_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Archive_model');
        $this->load->helper(['url', 'menu']);
        $this->load->library(['form_validation', 'pagination']);

        if ($this->session->userdata('role')) {
            $role       = $this->session->userdata('role');
            $grade      = $this->session->userdata('grade');
            $username   = $this->session->userdata('username');
            $structures = $this->Archive_model->get_user_structures($username);
            $this->data['menus'] = build_navigation_menus($role, $grade, in_array('SRH', $structures));
        } else {
            $this->data['menus'] = [];
        }
    }

    // ========== LISTE PAGINÉE ==========

    /** Affiche la liste paginée du personnel sortant avec recherche et filtres */
    public function index() {
        $this->_check_login();
        $this->_check_personnel_access(); // Admin, Directeur ou SRH uniquement

        $search          = $this->input->get('search') ?: null;
        $motif_sortie    = $this->input->get('motif_sortie') ?: null;
        $annee_sortie    = $this->input->get('annee_sortie') ?: null;
        $structure_dam   = $this->input->get('structure_dam') ?: null;
        $filters         = array_filter([
            'motif_sortie'  => $motif_sortie,
            'annee_sortie'  => $annee_sortie,
            'structure_dam' => $structure_dam,
        ]);

        $config['base_url']      = site_url('personnel/index');
        $config['total_rows']    = $search || $filters
            ? $this->Archive_model->count_personnel_search($search, $filters)
            : $this->Archive_model->count_personnel();
        $config['per_page']      = 10;
        $config['uri_segment']   = 2;
        $config['full_tag_open'] = '<ul class="pagination justify-content-center">';
        $config['full_tag_close']= '</ul>';
        $config['attributes']    = ['class' => 'page-link'];
        $config['cur_tag_open']  = '<li class="page-item active"><a class="page-link" href="#">';
        $config['cur_tag_close'] = '</a></li>';
        // Conserver les filtres dans la pagination
        $config['reuse_query_string'] = TRUE;
        $this->pagination->initialize($config);

        $page = (int) ($this->uri->segment(2) ?: 0);
        $data = array_merge($this->data, [
            'user'            => $this->session->userdata(),
            'personnel'       => $search || $filters
                ? $this->Archive_model->get_personnel_paginated_search($config['per_page'], $page, $search, $filters)
                : $this->Archive_model->get_personnel_paginated($config['per_page'], $page),
            'pagination'      => $this->pagination->create_links(),
            'search'          => $search,
            'motif_sortie'    => $motif_sortie,
            'annee_sortie'    => $annee_sortie,
            'structure_dam'   => $structure_dam,
            'structures'      => $this->Archive_model->get_user_structures($this->session->userdata('username')),
            'structures_list' => $this->Archive_model->get_structures_list(),
            'is_admin'       => $this->_is_admin(),
            'can_write'      => ($this->_is_admin() || $this->_is_gestionnaire()),
            'skip_archive_js' => true, // POST-05
        ]);
        $this->load->view('header', $data);
        $this->load->view('personnel_list_static', $data);
        $this->load->view('footer');
    }

    // ========== AJOUT ==========

    /** Enregistre un nouveau dossier personnel avec fichiers joints */
    public function ajouter() {
        $this->_check_login();
        $this->_check_personnel_access(); // SEC-05 : Admin + Gestionnaire + SRH
        $this->_require_write_access();   // GRADES-01 : bloquer les Utilisateurs SRH en lecture seule
        if ($this->input->method() !== 'post') show_error('Méthode non autorisée', 405);

        $this->form_validation->set_rules('nom', 'Nom', 'required');
        $this->form_validation->set_rules('prenom', 'Prénom', 'required');
        $this->form_validation->set_rules('numero_boite', 'Numéro de boîte', 'required');
        if ($this->form_validation->run() == FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('personnel/index');
        }

        $uploaded_files = [];
        if (!empty($_FILES['fichiers']['name'][0])) {
            $config['upload_path']   = FCPATH . 'uploads/dossiers_personnel/';
            $config['allowed_types'] = 'pdf|jpg|jpeg|png';
            $config['max_size']      = 204800;
            $config['encrypt_name']  = TRUE;
            if (!is_dir($config['upload_path'])) mkdir($config['upload_path'], 0755, true);
            $this->load->library('upload', $config);
            $files = $_FILES['fichiers'];
            $count = count($files['name']);
            for ($i = 0; $i < $count; $i++) {
                $_FILES['file'] = [
                    'name'     => $files['name'][$i],
                    'type'     => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error'    => $files['error'][$i],
                    'size'     => $files['size'][$i],
                ];
                if ($this->upload->do_upload('file')) {
                    $uploaded_files[] = 'uploads/dossiers_personnel/' . $this->upload->data()['file_name'];
                }
            }
            unset($_FILES['file']);
        }

        $data = [
            'nom'          => $this->input->post('nom', TRUE),
            'prenom'       => $this->input->post('prenom', TRUE),
            'numero_boite' => $this->input->post('numero_boite', TRUE),
            'structure_dam' => $this->input->post('structure_dam', TRUE),
            'matricule'    => $this->input->post('matricule', TRUE) ?: null,
            'motif_sortie' => $this->input->post('motif_sortie', TRUE),
            'date_sortie'  => $this->input->post('date_sortie', TRUE),
            'date_transmission' => $this->input->post('date_transmission', TRUE),
            'fichiers'     => !empty($uploaded_files) ? json_encode($uploaded_files) : null,
            'created_at'   => date('Y-m-d H:i:s'),
        ];
        $data = $this->_sanitize_personnel_fields($data);
        if ($this->Archive_model->insert_personnel($data)) {
            $this->Archive_model->log_activity($this->session->userdata('username'), 'Ajout personnel', $data['nom'] . ' ' . $data['prenom']);
            $this->session->set_flashdata('success', 'Dossier ajouté avec ' . count($uploaded_files) . ' fichier(s).');
        } else {
            $this->session->set_flashdata('error', "Erreur lors de l'enregistrement.");
        }
        redirect('personnel/index');
    }

    // ========== SUPPRESSION ==========

    /** Déplace un dossier personnel dans la corbeille */
    public function supprimer($id) {
        $this->_check_login();
        $this->_require_admin_redirect('personnel/index'); // Seul l'admin supprime
        $this->Archive_model->move_to_trash('tb_personnel_sortant', $id, $this->session->userdata('username'));
        $this->Archive_model->log_activity($this->session->userdata('username'), 'Suppression personnel (corbeille)', 'ID: ' . $id);
        $this->session->set_flashdata('success', 'Dossier déplacé dans la corbeille.');
        redirect('personnel/index');
    }

    // ========== MODIFICATION ==========

    /** Modifie un dossier personnel existant (POST) */
    public function modifier() {
        $this->_check_login();
        $this->_check_personnel_access();   // Admin + Gestionnaire + SRH
        $this->_require_write_access();     // GRADES-01 : Utilisateurs SRH en lecture seule
        if ($this->input->method() !== 'post') show_error('Méthode non autorisée', 405);

        $id = $this->input->post('id', TRUE);
        $this->form_validation->set_rules('nom', 'Nom', 'required');
        $this->form_validation->set_rules('prenom', 'Prénom', 'required');
        $this->form_validation->set_rules('numero_boite', 'Numéro de boîte', 'required');
        if ($this->form_validation->run() == FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('personnel/index');
        }

        $data = [
            'nom'          => $this->input->post('nom', TRUE),
            'prenom'       => $this->input->post('prenom', TRUE),
            'numero_boite' => $this->input->post('numero_boite', TRUE),
            'structure_dam' => $this->input->post('structure_dam', TRUE),
            'matricule'    => $this->input->post('matricule', TRUE) ?: null,
            'motif_sortie' => $this->input->post('motif_sortie', TRUE),
            'date_sortie'  => $this->input->post('date_sortie', TRUE),
            'date_transmission' => $this->input->post('date_transmission', TRUE),
            'updated_at'   => date('Y-m-d H:i:s'),
        ];

        // Gérer l'ajout de nouveaux fichiers aux existants
        $existing_files = [];
        $old = $this->Archive_model->get_personnel_by_id($id);
        if ($old && !empty($old['fichiers'])) {
            $existing_files = json_decode($old['fichiers'], true);
        }
        if (!empty($_FILES['fichiers']['name'][0])) {
            $upload_config['upload_path']   = FCPATH . 'uploads/dossiers_personnel/';
            $upload_config['allowed_types'] = 'pdf|jpg|jpeg|png';
            $upload_config['max_size']      = 204800;
            $upload_config['encrypt_name']  = TRUE;
            if (!is_dir($upload_config['upload_path'])) mkdir($upload_config['upload_path'], 0755, true);
            $this->load->library('upload', $upload_config);
            $files = $_FILES['fichiers'];
            $count = count($files['name']);
            for ($i = 0; $i < $count; $i++) {
                $_FILES['file'] = [
                    'name'     => $files['name'][$i],
                    'type'     => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error'    => $files['error'][$i],
                    'size'     => $files['size'][$i],
                ];
                if ($this->upload->do_upload('file')) {
                    $existing_files[] = 'uploads/dossiers_personnel/' . $this->upload->data()['file_name'];
                }
            }
            unset($_FILES['file']);
            $data['fichiers'] = json_encode($existing_files);
        }

        $data = $this->_sanitize_personnel_fields($data);
        $this->Archive_model->update_personnel($id, $data);
        $this->session->set_flashdata('success', 'Fiche mise à jour.');
        redirect('personnel/index');
    }

    // ========== AJAX ==========

    /** Retourne les détails d'un dossier personnel en JSON */
    public function get_details($id) {
        $this->_check_login();
        $this->_check_personnel_access();
        $p = $this->Archive_model->get_personnel_by_id($id);
        echo json_encode($p ? ['status' => 'success', 'data' => $p] : ['status' => 'error']);
    }

    /** Recherche AJAX sur le personnel */
    public function search_ajax() {
        $this->_check_login();
        $this->_check_personnel_access();
        $term    = $this->input->post('term', TRUE);
        $results = $this->Archive_model->search_personnel($term);
        echo json_encode($results);
    }

    // ========== BORDEREAUX ==========

    /**
     * Crée un nouveau bordereau de transmission avec les documents sélectionnés.
     */
    public function bordereau_creer() {
        $this->_check_login();
        $this->_check_personnel_access();
        $this->_require_write_access();

        if ($this->input->method() !== 'post') show_error('Méthode non autorisée', 405);

        $ids = $this->input->post('personnel_ids', TRUE);
        $observations = $this->input->post('observations', TRUE);

        $ids = array_filter(array_map('intval', (array)$ids));

        $bordereau_id = $this->Archive_model->create_bordereau($ids, $observations);

        if ($bordereau_id) {
            $this->session->set_flashdata('success', 'Bordereau créé avec succès.');
            redirect('personnel/bordereau_pdf/' . $bordereau_id);
        } else {
            $this->session->set_flashdata('error', 'Erreur lors de la création du bordereau.');
            redirect('personnel/index');
        }
    }

    /**
     * Génère et affiche le PDF du bordereau de transmission.
     */
    public function bordereau_pdf($id) {
        $this->_check_login();
        $this->_check_personnel_access();

        $bordereau = $this->Archive_model->get_bordereau($id);
        $items = $this->Archive_model->get_bordereau_items($id);

        if (!$bordereau) show_404();

        // Journalisation consultation (ne bloque jamais le PDF)
        if ($this->db->table_exists('consultation_log')) {
            try {
                $this->db->insert('consultation_log', [
                    'username' => $this->session->userdata('username'),
                    'document_type' => 'bordereau',
                    'document_id' => (int)$id,
                    'fichier' => $bordereau['reference'],
                    'ip_address' => $this->input->ip_address(),
                ]);
            } catch (Exception $e) {}
        }

        $data = [
            'bordereau' => $bordereau,
            'items' => $items,
            'observations' => $bordereau['observations'] ?? '',
            'total' => count($items)
        ];

        $this->load->library('pdf_report');
        $this->pdf_report->generate('pdf/bordereau_transmission', $data,
            'bordereau_' . $bordereau['reference'] . '.pdf');
    }

    // ========== APERÇU / TÉLÉCHARGEMENT DE FICHIERS ==========

    /**
     * Résout et valide un chemin de fichier d'une fiche personnel :
     * confiné à uploads/dossiers_personnel/, extension autorisée,
     * et le chemin doit apparaître dans la colonne fichiers/fichier d'une fiche.
     *
     * @param string $file Chemin relatif (tels que stocké en base)
     * @return array|false ['file_path' => chemin absolu, 'mime' => type] ou false
     */
    protected function _resolve_personnel_file($file) {
        if ($file === '' || $file !== ltrim(str_replace(['\\', '../', '..\\'], '/', (string)$file), '/')) {
            return false;
        }

        $file_path = FCPATH . $file;
        $real_path = realpath($file_path);
        $allowed_dir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'dossiers_personnel' . DIRECTORY_SEPARATOR;
        $norm_real = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $real_path);
        $norm_dir  = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $allowed_dir);
        if ($real_path === false || strpos($norm_real, $norm_dir) !== 0 || !is_file($real_path)) {
            return false;
        }

        $mime_types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        $ext = strtolower(pathinfo($real_path, PATHINFO_EXTENSION));
        if (!isset($mime_types[$ext])) {
            return false;
        }

        // Le chemin doit exister dans la colonne fichiers (ou fichier) d'une fiche
        if (!$this->db->table_exists('tb_personnel_sortant')) {
            return false;
        }
        $rows = $this->db->select('fichiers, fichier')
            ->like('fichiers', basename($file))
            ->or_where('fichier', $file)
            ->get('tb_personnel_sortant')
            ->result_array();

        $authorized = false;
        foreach ($rows as $row) {
            $liste = $row['fichiers'] ? json_decode($row['fichiers'], true) : [];
            if ((is_array($liste) && in_array($file, $liste, true))
                || $row['fichier'] === $file) {
                $authorized = true;
                break;
            }
        }
        if (!$authorized) {
            return false;
        }

        return ['file_path' => $real_path, 'mime' => $mime_types[$ext]];
    }

    /**
     * Affiche un fichier d'une fiche (inline) ; un PDF est filigrané si possible.
     */
    public function preview_file() {
        $this->_check_login();
        $this->_check_personnel_access();

        $file = $this->input->get('file');
        $resolved = $this->_resolve_personnel_file($file);
        if (!$resolved) show_404();

        $send_path = $resolved['file_path'];

        // Pour un PDF, tente le filigrane (fichier temporaire, supprimé après envoi) ;
        // tout échec renvoie à l'envoi du fichier original
        if ($resolved['mime'] === 'application/pdf') {
            $tmp = null;
            try {
                $tmp = APPPATH . 'cache' . DIRECTORY_SEPARATOR . 'bw_' . bin2hex(random_bytes(16));
                $this->load->library('pdf_watermark');
                $this->pdf_watermark->add_watermark($resolved['file_path'], $tmp,
                    $this->session->userdata('username'), date('d/m/Y H:i'));
                $send_path = $tmp;
            } catch (\Throwable $e) {
                log_message('error', 'Echec filigrane preview_file: ' . $e->getMessage()
                    . ' at ' . $e->getFile() . ':' . $e->getLine());
                if ($tmp !== null && file_exists($tmp)) @unlink($tmp);
                $send_path = $resolved['file_path'];
            }
        }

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
            } catch (Exception $e) {}
        }

        if (ob_get_level()) ob_end_clean();
        header('Content-Type: ' . $resolved['mime']);
        header('Content-Disposition: inline; filename="' . basename($send_path) . '"');
        header('Content-Length: ' . filesize($send_path));
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($send_path);
        if ($send_path !== $resolved['file_path'] && file_exists($send_path)) {
            @unlink($send_path);
        }
        exit;
    }

    /**
     * Téléchargement d'un fichier d'une fiche (admin uniquement).
     */
    public function download_file() {
        $this->_check_login();
        $this->_check_personnel_access();
        if (!$this->_is_admin()) show_error('Accès refusé.', 403);

        $file = $this->input->get('file');
        $resolved = $this->_resolve_personnel_file($file);
        if (!$resolved) show_404();

        // Journalisation téléchargement (ne bloque jamais l'ouverture)
        if ($this->db->table_exists('consultation_log')) {
            try {
                $this->db->insert('consultation_log', [
                    'username'      => $this->session->userdata('username'),
                    'document_type' => 'personnel_download',
                    'document_id'   => 0,
                    'fichier'       => $file,
                    'ip_address'    => $this->input->ip_address(),
                    'created_at'    => date('Y-m-d H:i:s'),
                ]);
            } catch (Exception $e) {}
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

    // ========== HELPERS PRIVÉS ==========

    /**
     * Nettoie les nouveaux champs optionnels du personnel sortant.
     * - structure_dam : chaîne non vide bornée à 50, sinon NULL
     * - matricule : chaîne non vide, sinon NULL
     * - motif_sortie : doit être dans [retraite, demission, autre], sinon NULL
     * - date_sortie : format Y-m-d valide, sinon NULL
     * - date_transmission : format Y-m-d valide, sinon NULL
     */
    protected function _sanitize_personnel_fields(array $data) {
        // structure_dam : chaîne non vide bornée à 50, sinon NULL
        if (isset($data['structure_dam'])) {
            $structure = trim((string) $data['structure_dam']);
            $structure = mb_substr($structure, 0, 50);
            $data['structure_dam'] = ($structure !== '') ? $structure : null;
        }

        // matricule : chaîne ou NULL
        if (isset($data['matricule'])) {
            $matricule = trim((string) $data['matricule']);
            $data['matricule'] = ($matricule !== '') ? $matricule : null;
        }

        // motif_sortie : enum validé
        if (isset($data['motif_sortie'])) {
            $motif = trim((string) $data['motif_sortie']);
            $valid = ['retraite', 'demission', 'autre'];
            $data['motif_sortie'] = in_array($motif, $valid, true) ? $motif : null;
        }

        // date_sortie : format Y-m-d valide
        if (isset($data['date_sortie'])) {
            $date = trim((string) $data['date_sortie']);
            if ($date !== '' && date('Y-m-d', strtotime($date)) === $date) {
                $data['date_sortie'] = $date;
            } else {
                $data['date_sortie'] = null;
            }
        }

        // date_transmission : format Y-m-d valide
        if (isset($data['date_transmission'])) {
            $date = trim((string) $data['date_transmission']);
            if ($date !== '' && date('Y-m-d', strtotime($date)) === $date) {
                $data['date_transmission'] = $date;
            } else {
                $data['date_transmission'] = null;
            }
        }

        return $data;
    }
}