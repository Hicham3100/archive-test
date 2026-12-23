<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Archive_model extends CI_Model {

    public function __construct() {
        parent::__construct();
    }

    // ========== AUTHENTIFICATION ==========
    public function login($username) {
        return $this->db->where('username', $username)->limit(1)->get('tb_authentification')->row();
    }

    public function get_user_by_username($username) {
        return $this->db->get_where('tb_authentification', ['username' => $username])->row_array();
    }

    // ========== UTILISATEURS ==========
    public function get_users() {
        $this->db->select('id, username, lname, fname, grade, status, structures, role');
        return $this->db->get('tb_authentification')->result_array();
    }

    public function count_users() {
        $this->db->select('COUNT(*) as total');
        return $this->db->get('tb_authentification')->row()->total;
    }

    public function get_menus_by_role($role) {
        // Vérifier si la table existe
        if (!$this->db->table_exists('tb_menus')) {
            // Menu par défaut pour tous les utilisateurs connectés
            $menus = [
                ['title' => 'Accueil', 'url' => 'archive', 'icone' => 'fas fa-home', 'min_role' => 1, 'ordre' => 1],
                ['title' => 'Pré-archives', 'url' => 'prearchive', 'icone' => 'fas fa-file-alt', 'min_role' => 1, 'ordre' => 2],
                ['title' => 'Archives finales', 'url' => 'archive_final', 'icone' => 'fas fa-archive', 'min_role' => 1, 'ordre' => 3],
            ];

            // Ajouter les menus d'administration si l'utilisateur est admin (role == 1)
            if ($role == 1) {
                $adminMenus = [
                    ['title' => 'Tableau de bord', 'url' => 'dashboard', 'icone' => 'fas fa-chart-line', 'min_role' => 1, 'ordre' => 4],
                    ['title' => 'Gestion des utilisateurs', 'url' => 'users', 'icone' => 'fas fa-users', 'min_role' => 1, 'ordre' => 5],
                    ['title' => 'Journal d\'activité', 'url' => 'activity_log', 'icone' => 'fas fa-history', 'min_role' => 1, 'ordre' => 6],
                    ['title' => 'Consultations', 'url' => 'consultations', 'icone' => 'fas fa-eye', 'min_role' => 1, 'ordre' => 7],
                    ['title' => 'Historique des connexions', 'url' => 'login_history', 'icone' => 'fas fa-key', 'min_role' => 1, 'ordre' => 8],
                    ['title' => 'Corbeille', 'url' => 'trash', 'icone' => 'fas fa-trash', 'min_role' => 1, 'ordre' => 9],
                ];
                $menus = array_merge($menus, $adminMenus);
            }
            return $menus;
        }

        // Si la table tb_menus existe (installation avancée)
        $results = $this->db
            ->where('min_role >=', $role)
            ->order_by('id_menu', 'ASC')
            ->get('tb_menus')
            ->result_array();

        $adaptedResults = [];
        foreach ($results as $item) {
            $adaptedResults[] = [
                'title' => $item['menu'] ?? $item['title'] ?? '',
                'url' => $item['lien'] ?? $item['url'] ?? '',
                'icone' => $item['icone'] ?? '',
                'min_role' => $item['min_role'] ?? 1,
                'ordre' => $item['ordre'] ?? 0
            ];
        }
        return $adaptedResults;
    }

    public function get_users_paginated($limit, $offset) {
        $this->db->select('id, username, lname, fname, grade, status, structures, role');
        $this->db->limit($limit, $offset);
        return $this->db->get('tb_authentification')->result_array();
    }

    public function get_user_structures($username) {
        $row = $this->db->select('structures')->get_where('tb_authentification', ['username' => $username])->row();
        if ($row && !empty($row->structures)) {
            $parts = explode(',', $row->structures);
            return array_map('trim', $parts);
        }
        return [];
    }

    public function update_user_structures($username, $structures) {
        return $this->db->where('username', $username)->update('tb_authentification', [
            'structures' => implode(',', $structures)
        ]);
    }

    // ========== DOCUMENTS (PRÉ-ARCHIVES) ==========
    private function _apply_structure_filter($structures = []) {
        if (!empty($structures)) {
            $this->db->group_start();
            foreach ($structures as $s) {
                $this->db->or_where('structure_dam', $s);
            }
            $this->db->group_end();
        }
    }

    public function insert_document($data) {
        return $this->db->insert('tb_documents', $data);
    }

    public function get_documents($structures = []) {
        $this->_apply_structure_filter($structures);
        return $this->db->get('tb_documents')->result_array();
    }

    private function _apply_document_search_filters($emetteur = '', $destinataire = '', $sous_nature = '', $annee = '', $structures = [], $date_debut = '', $date_fin = '') {
        if (!empty($emetteur)) $this->db->like('emetteur', $emetteur);
        if (!empty($destinataire)) $this->db->like('destinataire', $destinataire);
        if (!empty($sous_nature)) $this->db->like('sous_nature', $sous_nature);
        if (!empty($annee)) $this->db->like('date_creation', $annee);
        if (!empty($date_debut)) $this->db->where('date_creation >=', $date_debut);
        if (!empty($date_fin)) $this->db->where('date_creation <=', $date_fin);
        $this->_apply_structure_filter($structures);
    }

    public function search_documents($emetteur = '', $destinataire = '', $sous_nature = '', $annee = '', $structures = [], $date_debut = '', $date_fin = '', $limit = null, $offset = 0) {
        $this->_apply_document_search_filters($emetteur, $destinataire, $sous_nature, $annee, $structures, $date_debut, $date_fin);
        $this->db->order_by('id', 'DESC');
        if ($limit !== null) $this->db->limit((int) $limit, (int) $offset);
        return $this->db->get('tb_documents')->result_array();
    }

    public function count_documents_search($emetteur = '', $destinataire = '', $sous_nature = '', $annee = '', $structures = [], $date_debut = '', $date_fin = '') {
        $this->_apply_document_search_filters($emetteur, $destinataire, $sous_nature, $annee, $structures, $date_debut, $date_fin);
        return $this->db->count_all_results('tb_documents');
    }

    public function get_document_by_id($id) {
        return $this->db->get_where('tb_documents', ['id' => $id])->row();
    }

    public function delete_document($id) {
        return $this->db->delete('tb_documents', ['id' => $id]);
    }

    // ========== ARCHIVES FINALES ==========
    public function insert_archive($data) {
        return $this->db->insert('tb_archives', $data);
    }

    public function get_archives($structures = []) {
        $this->_apply_structure_filter($structures);
        return $this->db->get('tb_archives')->result_array();
    }

    private function _apply_archive_search_filters($numero_boite = '', $emetteur = '', $destinataire = '', $sous_nature = '', $annee = '', $structures = [], $date_debut = '', $date_fin = '', $mot_cle = '') {
        if (!empty($numero_boite)) $this->db->like('numero_boite', $numero_boite);
        if (!empty($emetteur)) $this->db->like('emetteur', $emetteur);
        if (!empty($destinataire)) $this->db->like('destinataire', $destinataire);
        if (!empty($sous_nature)) $this->db->like('sous_nature', $sous_nature);
        if (!empty($annee)) $this->db->like('date_creation', $annee);
        if (!empty($date_debut)) $this->db->where('date_creation >=', $date_debut);
        if (!empty($date_fin)) $this->db->where('date_creation <=', $date_fin);
        
        if (!empty($mot_cle)) {
            $this->db->group_start();
            $this->db->like('reference', $mot_cle);
            $this->db->or_like('emetteur', $mot_cle);
            $this->db->or_like('destinataire', $mot_cle);
            $this->db->or_like('description', $mot_cle);
            $this->db->group_end();
        }
        
        $this->_apply_structure_filter($structures);
    }

    public function search_archives($numero_boite = '', $emetteur = '', $destinataire = '', $sous_nature = '', $annee = '', $structures = [], $date_debut = '', $date_fin = '', $mot_cle = '', $limit = null, $offset = 0) {
        $this->_apply_archive_search_filters($numero_boite, $emetteur, $destinataire, $sous_nature, $annee, $structures, $date_debut, $date_fin, $mot_cle);
        $this->db->order_by('id', 'DESC');
        if ($limit !== null) $this->db->limit((int) $limit, (int) $offset);
        return $this->db->get('tb_archives')->result_array();
    }

    public function count_archives_search($numero_boite = '', $emetteur = '', $destinataire = '', $sous_nature = '', $annee = '', $structures = [], $date_debut = '', $date_fin = '', $mot_cle = '') {
        $this->_apply_archive_search_filters($numero_boite, $emetteur, $destinataire, $sous_nature, $annee, $structures, $date_debut, $date_fin, $mot_cle);
        return $this->db->count_all_results('tb_archives');
    }

    public function get_archive_by_file($file_path) {
        return $this->db->get_where('tb_archives', ['fichier' => $file_path])->row_array();
    }

    public function get_document_by_file($file_path) {
        return $this->db->get_where('tb_documents', ['fichier' => $file_path])->row_array();
    }

    // ========== AUTOCOMPLÉTIONS ==========
    public function get_emetteurs() {
        $this->db->distinct(); $this->db->select('emetteur');
        return array_column($this->db->get('tb_documents')->result_array(), 'emetteur');
    }
    public function get_destinataires() {
        $this->db->distinct(); $this->db->select('destinataire');
        return array_column($this->db->get('tb_documents')->result_array(), 'destinataire');
    }
    public function get_sous_natures() {
        $this->db->distinct(); $this->db->select('sous_nature');
        $this->db->where('sous_nature IS NOT NULL');
        return array_column($this->db->get('tb_documents')->result_array(), 'sous_nature');
    }
    public function get_numeroboite() {
        $this->db->distinct(); $this->db->select('numero_boite');
        return array_column($this->db->get('tb_archives')->result_array(), 'numero_boite');
    }

    // ========== JOURNAL D'ACTIVITÉ ==========
    public function log_activity($username, $action, $description = '') {
        return $this->db->insert('activity_log', [
            'username'    => $username,
            'action'      => $action,
            'description' => $description,
            'created_at'  => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * PERF-01 : limite configurable pour éviter de charger tout le journal en mémoire.
     *
     * @param int $limit Nombre maximum d'entrées (défaut 200)
     */
    public function get_activity_logs($limit = 200) {
        return $this->db->order_by('id', 'DESC')->limit($limit)->get('activity_log')->result_array();
    }

    // ========== TABLEAU DE BORD (ARCHI-02) ==========
    /**
     * Regroupe toutes les requêtes du dashboard en une seule méthode modèle.
     * Évite d'avoir 8 appels directs à $this->db dans le contrôleur.
     *
     * @param  string $date_debut  Date ISO de début de période
     * @return array               Toutes les statistiques pour la vue dashboard
     */
    public function get_dashboard_stats($date_debut) {
        $stats = [];

        // Compteurs globaux
        $stats['total_documents'] = $this->db->count_all('tb_documents');
        $stats['total_archives']  = $this->db->count_all('tb_archives');
        $stats['total_personnel'] = $this->db->table_exists('tb_personnel_sortant') ? $this->db->count_all('tb_personnel_sortant') : 0;
        $stats['total_users']     = $this->db->count_all('tb_authentification');

        // Activité par utilisateur sur la période
        $stats['activite_par_user'] = $this->db
            ->select('username, COUNT(*) as total_actions')
            ->from('activity_log')
            ->where('created_at >=', $date_debut)
            ->group_by('username')
            ->order_by('total_actions', 'DESC')
            ->get()->result_array();

        // Actions par type sur la période
        $stats['actions_par_type'] = $this->db
            ->select('action, COUNT(*) as total')
            ->from('activity_log')
            ->where('created_at >=', $date_debut)
            ->group_by('action')
            ->order_by('total', 'DESC')
            ->get()->result_array();

        // Dernières activités (5 max)
        $stats['dernieres_activites'] = $this->db
            ->order_by('id', 'DESC')
            ->limit(5)
            ->get('activity_log')->result_array();

        // Documents par structure
        $stats['docs_par_structure'] = $this->db
            ->select('structure_dam, COUNT(*) as total')
            ->from('tb_archives')
            ->group_by('structure_dam')
            ->order_by('total', 'DESC')
            ->get()->result_array();

        // Consultations par utilisateur sur la période
        $stats['consultations_par_user'] = $this->db
            ->select('username, COUNT(*) as total')
            ->from('consultation_log')
            ->where('created_at >=', $date_debut)
            ->group_by('username')
            ->order_by('total', 'DESC')
            ->get()->result_array();

        // Évolution mensuelle des documents
        $stats['evolution_docs'] = $this->db
            ->select("DATE_FORMAT(created_at, '%Y-%m') as mois, COUNT(*) as total")
            ->from('tb_documents')
            ->group_by('mois')
            ->order_by('mois', 'ASC')
            ->get()->result_array();

        // Répartition par structure (pour le graphique camembert)
        $stats['repartition_structure'] = $this->db
            ->select('structure_dam, COUNT(*) as total')
            ->from('tb_archives')
            ->group_by('structure_dam')
            ->order_by('total', 'DESC')
            ->get()->result_array();

        // Top 5 utilisateurs actifs
        $stats['top_users'] = $this->db
            ->select('username, COUNT(*) as total')
            ->from('activity_log')
            ->where('created_at >=', $date_debut)
            ->group_by('username')
            ->order_by('total', 'DESC')
            ->limit(5)
            ->get()->result_array();

        return $stats;
    }

    public function get_module_n_stats($date_debut = null, $date_fin = null) {
        $stats = [];
        $stats['fonds'] = $this->db->table_exists('fonds') ? $this->db->where('deleted_at IS NULL')->count_all_results('fonds') : 0;
        $stats['dossiers'] = $this->db->table_exists('tb_personnel_sortant') ? $this->db->count_all('tb_personnel_sortant') : 0;
        $stats['documents_numeriques'] = $this->db->table_exists('digital_documents') ? $this->db->where('deleted_at IS NULL')->where('status','active')->count_all_results('digital_documents') : 0;
        $stats['boites_physiques'] = $this->db->table_exists('archive_boxes') ? $this->db->where('deleted_at IS NULL')->where('status','active')->count_all_results('archive_boxes') : 0;
        $stats['versements'] = $this->db->table_exists('deposit_registers') ? $this->db->count_all('deposit_registers') : 0;
        $stats['prets_en_cours'] = $this->db->table_exists('loans') ? $this->db->where_in('status',['valide','sorti','en_retard'])->count_all_results('loans') : 0;
        $stats['prets_en_retard'] = $this->db->table_exists('loans') ? $this->db->where('status','en_retard')->count_all_results('loans') : 0;
        $stats['versements_attente'] = $this->db->table_exists('deposit_registers') ? $this->db->where_in('status',['brouillon','soumis'])->count_all_results('deposit_registers') : 0;
        $stats['demandes_acces_attente'] = $this->db->table_exists('loans') ? $this->db->where('status','demande')->count_all_results('loans') : 0;
        $stats['echues_30j'] = $this->db->table_exists('retention_items') ? $this->db->where('lifecycle_status','eliminable')->where('suspended',0)->where('elimination_date >=',date('Y-m-d'))->where('elimination_date <=',date('Y-m-d',strtotime('+30 days')))->count_all_results('retention_items') : 0;

        $stats['fonds_par_service'] = $this->db->table_exists('archive_boxes') ? $this->db->select('producer_service,COUNT(*) AS total')->from('archive_boxes')->where('deleted_at IS NULL')->group_by('producer_service')->get()->result_array() : [];
        $stats['documents_par_annee'] = $this->db->table_exists('digital_documents') ? $this->db->select("YEAR(created_at) AS annee,COUNT(*) AS total")->from('digital_documents')->where('deleted_at IS NULL')->group_by('YEAR(created_at)')->order_by('annee','DESC')->get()->result_array() : [];
        $stats['archives_par_annee'] = $this->db->table_exists('tb_archives') ? $this->db->select("YEAR(created_at) AS annee,COUNT(*) AS total")->from('tb_archives')->group_by('YEAR(created_at)')->order_by('annee','DESC')->get()->result_array() : [];

        $volume=0;foreach(['C:\archive-ged-private','C:\xampp\htdocs\archive-test\uploads','C:\xampp\htdocs\archive-test\assets\archives','C:\GED-Sauvegardes'] as $dir){if(is_dir($dir)){foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir,FilesystemIterator::SKIP_DOTS)) as $file){if($file->isFile())$volume+=(int)$file->getSize();}}}
        $stats['volume_stockage']= $volume;
        $stats['volume_stockage_human']= $this->format_bytes($volume);
        return $stats;
    }

    private function format_bytes($bytes) {
        $units=['B','KB','MB','GB','TB'];$i=0;$value=(float)$bytes;while($value>=1024&&$i<count($units)-1){$value/=1024;$i++;}return round($value,2).' '.$units[$i];
    }



    // ========== JOURNAL DE CONSULTATION ==========
    public function log_consultation($username, $type, $document_id, $fichier) {
        return $this->db->insert('consultation_log', [
            'username' => $username,
            'document_type' => $type,
            'document_id' => $document_id,
            'fichier' => $fichier,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }

    public function get_consultation_logs($date_debut = null) {
        if ($date_debut) $this->db->where('created_at >=', $date_debut);
        return $this->db->order_by('id', 'DESC')->get('consultation_log')->result_array();
    }
    public function get_consultation_stats($date_debut = null) {
        if ($date_debut) $this->db->where('created_at >=', $date_debut);
        $this->db->select('username, document_type, COUNT(*) as total');
        $this->db->group_by(['username', 'document_type']);
        return $this->db->order_by('total', 'DESC')->get('consultation_log')->result_array();
    }

    // ========== HISTORIQUE DE CONNEXION ==========
    public function log_login($username, $status = 'success') {
        return $this->db->insert('login_history', [
            'username' => $username,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'status' => $status,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
    public function get_login_history($limit = 50) {
        return $this->db->order_by('id', 'DESC')->limit($limit)->get('login_history')->result_array();
    }

    // ========== CORBEILLE ==========
    public function move_to_trash($table, $id, $deleted_by) {
        $record = $this->db->where('id', $id)->get($table)->row_array();
        if (!$record) return false;
        $this->db->insert('trash', [
            'table_name' => $table,
            'record_id' => $id,
            'data' => json_encode($record),
            'deleted_by' => $deleted_by,
            'deleted_at' => date('Y-m-d H:i:s')
        ]);
        $this->db->where('id', $id)->delete($table);
        return true;
    }
    public function get_trash() {
        return $this->db->order_by('id', 'DESC')->get('trash')->result_array();
    }
    public function restore_from_trash($trash_id) {
        $trash = $this->db->where('id', $trash_id)->get('trash')->row();
        if (!$trash) return false;

        // Garde : la table cible doit exister (sinon INSERT invalide)
        if (!$this->db->table_exists($trash->table_name)) {
            return false;
        }

        $data = json_decode($trash->data, true);
        // Garde : JSON corrompu -> on refuse, entree trash conservee
        if (!is_array($data)) {
            return false;
        }

        // Conserver l'id d'origine si libre ; repli auto-incrémenté en collision
        $original_id = isset($data['id']) ? $data['id'] : null;
        if ($original_id !== null) {
            $collision = $this->db->where('id', $original_id)
                ->get($trash->table_name)->row();
            if ($collision) {
                unset($data['id']);
                log_message('error', 'restore_from_trash ' . $trash_id
                    . ' : collision id=' . $original_id . ' sur table ' . $trash->table_name
                    . ' - repli sur auto-increment');
            }
        }

        // Insert + purge dans une transaction : si l'insert echoue,
        // l'entree trash est conservee (rollback) - pas de perte definitive
        $this->db->trans_start();
        $this->db->insert($trash->table_name, $data);
        $this->db->where('id', $trash_id)->delete('trash');
        if (!$this->db->trans_complete()) {
            $err      = $this->db->error();
            $errMsg   = (is_array($err) && isset($err['message'])) ? $err['message'] : 'erreur inconnue';
            $detail   = 'restore_from_trash ' . $trash_id
                . ' : echec transaction sur ' . $trash->table_name
                . ' (' . $errMsg . ') - entree trash conservee';
            log_message('error', $detail);
            return false;
        }
        return true;
    }    public function delete_permanently($trash_id) {
        return $this->db->where('id', $trash_id)->delete('trash');
    }
    public function clean_trash() {
        $date_limit = date('Y-m-d H:i:s', strtotime('-30 days'));
        return $this->db->where('deleted_at <=', $date_limit)->delete('trash');
    }

    // ========== PERSONNEL SORTANT ==========
    public function get_personnel($search = null, $filters = []) {
        if (!$this->db->table_exists('tb_personnel_sortant')) { return []; }
        $this->db->from('tb_personnel_sortant');
        if (!empty($search)) {
            $this->db->group_start()
                ->like('nom', $search)
                ->or_like('prenom', $search)
                ->or_like('matricule', $search)
                ->or_like('numero_boite', $search)
                ->group_end();
        }
        if (!empty($filters['motif_sortie'])) {
            $this->db->where('motif_sortie', $filters['motif_sortie']);
        }
        if (!empty($filters['annee_sortie'])) {
            $this->db->where('YEAR(date_sortie)', $filters['annee_sortie']);
        }
        return $this->db->order_by('nom', 'ASC')->get()->result_array();
    }
    public function get_personnel_paginated($limit, $offset) {
        if (!$this->db->table_exists('tb_personnel_sortant')) { return []; }
        return $this->db->order_by('nom', 'ASC')->get('tb_personnel_sortant', $limit, $offset)->result_array();
    }
    public function get_personnel_paginated_search($limit, $offset, $search, $filters = []) {
        if (!$this->db->table_exists('tb_personnel_sortant')) { return []; }
        $this->db->from('tb_personnel_sortant');
        if (!empty($search)) {
            $this->db->group_start()
                ->like('nom', $search)
                ->or_like('prenom', $search)
                ->or_like('matricule', $search)
                ->or_like('numero_boite', $search)
                ->group_end();
        }
        if (!empty($filters['motif_sortie'])) {
            $this->db->where('motif_sortie', $filters['motif_sortie']);
        }
        if (!empty($filters['annee_sortie'])) {
            $this->db->where('YEAR(date_sortie)', $filters['annee_sortie']);
        }
        if (!empty($filters['structure_dam'])) {
            $this->db->where('structure_dam', $filters['structure_dam']);
        }
        return $this->db->order_by('nom', 'ASC')->get('', $limit, $offset)->result_array();
    }
    public function get_personnel_by_id($id) {
        if (!$this->db->table_exists('tb_personnel_sortant')) { return null; }
        return $this->db->get_where('tb_personnel_sortant', ['id' => $id])->row_array();
    }
    public function get_personnel_by_file($file_path) {
        if (!$this->db->table_exists('tb_personnel_sortant')) { return null; }
        return $this->db->get_where('tb_personnel_sortant', ['fichiers LIKE' => '%"' . $this->db->escape_like_str($file_path) . '"%'])->row_array();
    }
    public function insert_personnel($data) {
        if (!$this->db->table_exists('tb_personnel_sortant')) { return false; }
        return $this->db->insert('tb_personnel_sortant', $data);
    }
    public function update_personnel($id, $data) {
        if (!$this->db->table_exists('tb_personnel_sortant')) { return false; }
        return $this->db->where('id', $id)->update('tb_personnel_sortant', $data);
    }
    public function delete_personnel($id) {
        if (!$this->db->table_exists('tb_personnel_sortant')) { return false; }
        $row = $this->get_personnel_by_id($id);
        if ($row && !empty($row['fichiers'])) {
            $files = json_decode($row['fichiers'], true);
            if (is_array($files)) {
                foreach ($files as $f) {
                    $filepath = FCPATH . $f;
                    if (file_exists($filepath)) unlink($filepath);
                }
            }
        }
        $this->db->where('id', $id)->delete('tb_personnel_sortant');
        return true;
    }
    public function search_personnel($term) {
        // Alias de get_personnel() — conservé pour compatibilité
        return $this->get_personnel($term);
    }

    /**
     * PERF-02 — Comptage simple sans chargement des données.
     * Remplace count($this->get_personnel()) dans le contrôleur.
     *
     * @return int
     */
    public function count_personnel() {
        if (!$this->db->table_exists('tb_personnel_sortant')) { return 0; }
        return $this->db->count_all('tb_personnel_sortant');
    }

    /**
     * PERF-02 — Comptage des résultats de recherche sans charger les données.
     *
     * @param  string $search  Terme de recherche
     * @param  array  $filters Filtres optionnels (motif_sortie, annee_sortie)
     * @return int
     */
    public function count_personnel_search($search, $filters = []) {
        if (!$this->db->table_exists('tb_personnel_sortant')) { return 0; }
        $this->db->from('tb_personnel_sortant');
        if (!empty($search)) {
            $this->db->group_start()
                ->like('nom', $search)
                ->or_like('prenom', $search)
                ->or_like('matricule', $search)
                ->or_like('numero_boite', $search)
                ->group_end();
        }
        if (!empty($filters['motif_sortie'])) {
            $this->db->where('motif_sortie', $filters['motif_sortie']);
        }
        if (!empty($filters['annee_sortie'])) {
            $this->db->where('YEAR(date_sortie)', $filters['annee_sortie']);
        }
        if (!empty($filters['structure_dam'])) {
            $this->db->where('structure_dam', $filters['structure_dam']);
        }
        return $this->db->count_all_results();
    }

    // ========== BORDEREAUX PERSONNEL ==========

    /**
     * Crée un nouveau bordereau de transmission avec les documents sélectionnés.
     *
     * @param array $ids_personnel Liste d'IDs de tb_personnel_sortant (1-200 max)
     * @param string $observations Observations max 500 caractères
     * @return int|false ID du bordereau créé, ou false sur erreur
     */
    public function create_bordereau($ids_personnel = [], $observations = '') {
        if (!$this->db->table_exists('personnel_bordereaux')) return false;
        if (!$this->db->table_exists('tb_personnel_sortant')) return false;

        $ids = array_filter(array_map('intval', (array)$ids_personnel));
        if (empty($ids) || count($ids) > 200) return false;

        $count = $this->db->where_in('id', $ids)->count_all_results('tb_personnel_sortant');
        if ($count !== count($ids)) return false;

        $this->db->trans_start();

        $insert = $this->db->insert('personnel_bordereaux', [
            'created_by' => $this->session->userdata('username'),
            'observations' => substr($observations, 0, 500),
            'created_at' => date('Y-m-d H:i:s')
        ]);

        $bordereau_id = $this->db->insert_id();

        if (!$bordereau_id) {
            $this->db->trans_rollback();
            return false;
        }

        $reference = 'BT-' . date('Y') . '-' . str_pad($bordereau_id, 5, '0', STR_PAD_LEFT);
        $this->db->where('id', $bordereau_id)->update('personnel_bordereaux', [
            'reference'  => $reference,
            'nb_dossiers' => count($ids)
        ]);

        foreach ($ids as $perso_id) {
            $this->db->insert('personnel_bordereau_items', [
                'bordereau_id' => $bordereau_id,
                'personnel_id' => $perso_id
            ]);
        }

        $this->db->trans_complete();

        return $this->db->trans_status() ? $bordereau_id : false;
    }

    /**
     * Récupère un bordereau par son ID.
     *
     * @param int $id
     * @return array|null
     */
    public function get_bordereau($id) {
        if (!$this->db->table_exists('personnel_bordereaux')) return null;
        return $this->db->get_where('personnel_bordereaux', ['id' => (int)$id])->row_array();
    }

    /**
     * Récupère les items d'un bordereau avec jointure sur tb_personnel_sortant
     * et calcul du nombre de fichiers en PHP.
     *
     * @param int $bordereau_id
     * @return array
     */
    public function get_bordereau_items($bordereau_id) {
        if (!$this->db->table_exists('personnel_bordereau_items')) return [];
        if (!$this->db->table_exists('tb_personnel_sortant')) return [];

        $items = $this->db->select('bi.bordereau_id, bi.personnel_id, ps.nom, ps.prenom, ps.matricule,
                                    ps.motif_sortie, ps.date_sortie, ps.date_transmission, ps.numero_boite, ps.fichiers')
            ->from('personnel_bordereau_items bi')
            ->join('tb_personnel_sortant ps', 'bi.personnel_id = ps.id')
            ->where('bi.bordereau_id', (int)$bordereau_id)
            ->order_by('bi.bordereau_id', 'ASC')
            ->get()
            ->result_array();

        // Calculer le nombre de fichiers en PHP (json_decode)
        foreach ($items as &$item) {
            if (!empty($item['fichiers'])) {
                $decoded = json_decode($item['fichiers'], true);
                $item['fichiers_count'] = is_array($decoded) ? count($decoded) : 0;
            } else {
                $item['fichiers_count'] = 0;
            }
        }

        return $items;
    }

    /**
     * Retourne la liste des structures DAM disponibles
     * Utilisée pour les listes déroulantes (formulaires)
     */
    public function get_structures_list()
    {
        // Liste codée en dur (à adapter selon votre organigramme réel)
        return [
            'Direction',
            'SRH',
            'SFC',
            'SMG',
            'D.A.G',
            'D.I.D.A',
            'D.S.P.P',
            'D.R.I',
            'D.S.I.R.S',
            'D.G.S',
            'D.O.T',
            'D.E.G.P'
        ];
    }
}
