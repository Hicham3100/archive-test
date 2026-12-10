<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * MY_Controller — Contrôleur de base de l'application
 *
 * ARCHI-01 : Centralise tous les guards de sécurité.
 * GRADES-01 : Trois niveaux de permission :
 *   - Administrateur  : role=1 — accès total
 *   - Gestionnaire    : role=2, grade='Gestionnaire' — CRUD archives + corbeille + personnel
 *   - Utilisateur     : role=2, grade='Utilisateur'  — lecture seule
 */
class MY_Controller extends CI_Controller {

    /** @var array Données partagées entre le contrôleur et les vues */
    protected $data = [];

    public function __construct() {
        parent::__construct();

        // Timeout d’inactivité centralisé : 30 minutes
        if ($this->session->userdata('logged_in')) {
            $now = time();
            $last_activity = (int) $this->session->userdata('last_activity');

            if ($last_activity > 0 && ($now - $last_activity) > 1800) {
                $this->session->unset_userdata([
                    'logged_in', 'user_id', 'username', 'role', 'grade',
                    'lname', 'fname', 'last_activity'
                ]);
                session_regenerate_id(true);
                $this->session->set_flashdata(
                    'error',
                    'Votre session a expiré après 30 minutes d’inactivité.'
                );
                redirect('auth/login');
                return;
            }

            $this->session->set_userdata('last_activity', $now);
        }
    }

    // =========================================================
    // HELPERS DE DÉTECTION DE GRADE
    // =========================================================

    /** @return bool Vrai si l'utilisateur est Administrateur (role == 1) */
    protected function _is_admin() {
        return $this->session->userdata('role') == 1;
    }

    /**
     * Vrai si l'utilisateur est Gestionnaire (inclut l'alias legacy 'Directeur').
     * Ne retourne pas vrai pour un admin.
     *
     * @return bool
     */
    protected function _is_gestionnaire() {
        if ($this->_is_admin()) return false;
        $grade = $this->session->userdata('grade');
        return in_array($grade, ['Gestionnaire', 'Directeur']); // Directeur = alias legacy
    }

    /**
     * Vrai si l'utilisateur est simple Utilisateur (lecture seule).
     *
     * @return bool
     */
    protected function _is_utilisateur() {
        return !$this->_is_admin() && !$this->_is_gestionnaire();
    }

    // =========================================================
    // GUARDS D'AUTHENTIFICATION
    // =========================================================

    /** Redirige vers le login si non connecté */
    protected function _check_login() {
        if (!$this->session->userdata('logged_in')) {
            redirect('auth/login');
        }
    }

    /**
     * Arrête l'exécution avec une erreur 403 si l'utilisateur n'est pas admin.
     */
    protected function _require_admin() {
        if (!$this->_is_admin()) {
            show_error("Accès réservé à l'administrateur.", 403);
        }
    }

    /**
     * Redirige avec un message flash si l'utilisateur n'est pas admin.
     *
     * @param string $redirect_to Route de redirection
     */
    protected function _require_admin_redirect($redirect_to = 'documents/index') {
        if (!$this->_is_admin()) {
            $this->session->set_flashdata('error', "Accès réservé à l'administrateur.");
            redirect($redirect_to);
        }
    }

    /**
     * Guard : Administrateur OU Gestionnaire requis (erreur 403 sinon).
     * Utilisé pour les opérations d'écriture : add, modify, soft-delete.
     */
    protected function _require_write_access() {
        if ($this->_is_utilisateur()) {
            show_error("Accès refusé. Opération réservée aux Gestionnaires et Administrateurs.", 403);
        }
    }

    /**
     * Guard : Administrateur OU Gestionnaire — avec redirection.
     *
     * @param string $redirect_to
     */
    protected function _require_write_access_redirect($redirect_to = 'documents/index') {
        if ($this->_is_utilisateur()) {
            $this->session->set_flashdata('error', "Accès refusé. Opération réservée aux Gestionnaires.");
            redirect($redirect_to);
        }
    }

    /**
     * Vérifie l'accès Personnel (admin, Gestionnaire, ou structure SRH).
     * GRADES-01 : Gestionnaire autorisé + SRH (décision Q5).
     */
    protected function _check_personnel_access() {
        if ($this->_is_admin() || $this->_is_gestionnaire()) return;
        // Vérification structure SRH pour les Utilisateurs
        $structures = $this->Archive_model->get_user_structures(
            $this->session->userdata('username')
        );
        if (!in_array('SRH', $structures)) {
            $this->session->set_flashdata('error', 'Accès réservé au service SRH.');
            redirect('documents/index');
        }
    }

    // =========================================================
    // HELPERS DE PERMISSIONS MÉTIER
    // =========================================================

    /**
     * L'utilisateur peut-il enregistrer des documents ?
     * Admin + Gestionnaire.
     *
     * @return bool
     */
    protected function _can_register() {
        return $this->_is_admin() || $this->_is_gestionnaire();
    }

    /**
     * L'utilisateur peut-il valider un document (pré-archive → archive finale) ?
     * Admin + Gestionnaire (décision Q3).
     *
     * @return bool
     */
    protected function _can_validate() {
        return $this->_is_admin() || $this->_is_gestionnaire();
    }

    /**
     * L'utilisateur peut-il voir les pré-archives ?
     * Admin + Gestionnaire.
     *
     * @return bool
     */
    protected function _can_see_prearchive() {
        return $this->_is_admin() || $this->_is_gestionnaire();
    }

    /**
     * L'utilisateur peut-il déplacer en corbeille (soft-delete) ?
     * Admin + Gestionnaire (décision Q4).
     * La suppression définitive reste réservée à l'Admin.
     *
     * @return bool
     */
    protected function _can_soft_delete() {
        return $this->_is_admin() || $this->_is_gestionnaire();
    }

    // =========================================================
    // HELPERS CONTEXTUELS
    // =========================================================

    /** @return string|null Grade de l'utilisateur connecté */
    protected function _get_current_user_grade() {
        return $this->session->userdata('grade');
    }

    /**
     * Structures de l'utilisateur connecté.
     * Admin/Gestionnaire → [] (accès universel, filtre ignoré).
     * Utilisateur → structures de sa fiche BD.
     *
     * @return array
     */
    protected function _get_current_user_structures() {
        if ($this->_is_admin() || $this->_is_gestionnaire()) return [];
        return $this->Archive_model->get_user_structures(
            $this->session->userdata('username')
        );
    }

    /**
     * Date de début d'une période pour les statistiques.
     *
     * @param  string $periode  'jour' | 'semaine' | 'mois' | 'annee'
     * @return string           Date Y-m-d H:i:s
     */
    protected function _period_start($periode) {
        switch ($periode) {
            case 'semaine': return date('Y-m-d H:i:s', strtotime('-7 days'));
            case 'mois':    return date('Y-m-d H:i:s', strtotime('-30 days'));
            case 'annee':   return date('Y-m-d H:i:s', strtotime('-365 days'));
            default:        return date('Y-m-d 00:00:00');
        }
    }

    /**
     * Envoie un fichier CSV en téléchargement.
     *
     * @param string $filename  Nom du fichier
     * @param array  $headers   ['colonne_db' => 'Libellé']
     * @param array  $rows      result_array()
     */
    protected function _download_csv($filename, $headers, $rows) {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8
        fputcsv($out, $headers, ';');
        foreach ($rows as $row) {
            $line = [];
            foreach ($headers as $key => $label) {
                $line[] = isset($row[$key]) ? $row[$key] : '';
            }
            fputcsv($out, $line, ';');
        }
        fclose($out);
        exit;
    }

    // =========================================================
    // PERMISSIONS RBAC
    // =========================================================

    /**
     * Vérifie si l'utilisateur a la permission d'effectuer une action donnée sur un module.
     *
     * @param string $module  Le module
     * @param string $action  L'action (ex: 'ajouter', 'modifier', 'supprimer', 'consulter', 'telecharger')
     * @param string|null $service  Service optionnel (pour les permissions spécifiques à un service)
     * @param string|null $fund  Fond optionnel (pour les permissions spécifiques à un fond)
     * @return bool          Vrai si l'utilisateur a la permission
     */
    protected function _has_permission($module, $action, $service = null, $fund = null) {
        $this->load->model('Rbac_model');
        $user_id = (int) $this->session->userdata('user_id');
        if ($user_id <= 0) return false;

        // 1. RBAC (source de vérité)
        if ($this->Rbac_model->has_permission($user_id, $module, $action, $service, $fund)) {
            return true;
        }

<<<<<<< HEAD
        // Compatibilité temporaire pendant la migration : anciens rôles uniquement.
        $role = (int) $this->session->userdata('role');
        $grade = $this->session->userdata('grade');
        $is_admin = ($role === 1);
        $is_gestionnaire = !$is_admin && in_array($grade, ['Gestionnaire', 'Directeur']);

        $retro_actions = ['creer','scanner','classer','valider'];
        $common_actions = ['consulter','ajouter','modifier','supprimer','telecharger'];
        $allowed_actions = array_merge($common_actions, $retro_actions);

        if ($is_admin || $is_gestionnaire) {
            return in_array($action, $allowed_actions, true);
=======
        $role  = (int) $this->session->userdata('role');
        $grade = $this->session->userdata('grade');

        // 2. Fallback legacy Admin (role=1)
        if ($role === 1) {
            return in_array($action, ['consulter','ajouter','modifier','supprimer','telecharger'], true);
>>>>>>> 71373487676c980b51911e329c7158f4dcd7b804
        }

        // 3. Fallback legacy Gestionnaire (role=2, grade=Gestionnaire/Directeur)
        if ($role === 2 && in_array($grade, ['Gestionnaire', 'Directeur'], true)) {
            return in_array($action, ['consulter', 'ajouter', 'modifier', 'telecharger'], true);
        }

        return false;
    }

    /**
     * Vérifie et impose la permission pour une action donnée sur un module.
     * Arrête l'exécution avec une erreur 403 si la permission est manquante.
     *
     * @param string $module  Le module
     * @param string $action  L'action
     * @param string|null $service  Service optionnel
     * @param string|null $fund  Fond optionnel
     */
    protected function _require_permission($module, $action, $service = null, $fund = null) {
        if (!$this->_has_permission($module, $action, $service, $fund)) {
            show_error('Accès refusé pour cette action.', 403);
        }
    }

    /**
     * Vérifie et impose la permission pour une action donnée sur un module.
     * Redirige avec un message flash en cas de permission manquante.
     *
     * @param string $module  Le module
     * @param string $action  L'action
     * @param string $redirect_to  Route de redirection
     * @param string|null $service  Service optionnel
     * @param string|null $fund  Fond optionnel
     */
    protected function _require_permission_redirect($module, $action, $redirect_to, $service = null, $fund = null) {
        if (!$this->_has_permission($module, $action, $service, $fund)) {
            $this->session->set_flashdata('error', 'Accès refusé pour cette action.');
            redirect($redirect_to);
        }
    }
}
