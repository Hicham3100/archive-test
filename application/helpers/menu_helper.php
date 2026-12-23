<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Helper Menu — ARCHI-03 / GRADES-01
 *
 * Construit dynamiquement la navigation selon le grade de l'utilisateur.
 *
 * Règles (décision validée) :
 *   Administrateur (role=1)  → tout visible
 *   Gestionnaire             → pré-archives, stock antérieur, archives finales, personnel, prêts, admin
 *   Utilisateur              → accueil + archives finales uniquement
 *   Lecteur (SRH)            → + personnel sortant
 *
 * @param  int    $role     1 = Administrateur, autre = role standard
 * @param  string $grade    'Gestionnaire', 'Utilisateur', 'Directeur' (legacy)...
 * @param  bool   $has_srh  Vrai si l'utilisateur est dans la structure SRH
 * @return array
 */
if (!function_exists('build_navigation_menus')) {
    function build_navigation_menus($role, $grade, $has_srh) {

        $is_admin = ((int)$role === 1);
        $is_gestionnaire = ((int)$role === 2) && in_array($grade, ['Gestionnaire', 'Directeur'], true);
        // Utilisateur = ni admin ni gestionnaire

        // Charger config modules_actifs
        $CI =& get_instance();
        $CI->config->load('modules', TRUE, TRUE);
        $modules = $CI->config->item('modules_actifs', 'modules') ?: [];

        $menus = [];

        // ---- Accueil : TOUS ----
        $menus[] = [
            'title'  => 'Accueil',
            'url'    => 'documents/index',
            'icone'  => 'bi bi-house-fill',
            'ordre'  => 1,
        ];

        // ---- Pré-archives : Admin + Gestionnaire ----
        if ($is_admin || $is_gestionnaire) {
            $menus[] = [
                'title'  => 'Pré-archives',
                'url'    => 'documents/prearchive',
                'icone'  => 'bi bi-file-earmark-text',
                'ordre'  => 2,
            ];
        }

        // ---- Stock Antérieur (Rétro) : Admin + Gestionnaire ----
        if ($is_admin || $is_gestionnaire) {
            $menus[] = [
                'title'  => 'Stock Antérieur',
                'url'    => 'retro/index',
                'icone'  => 'bi bi-box-seam',
                'ordre'  => 3,
            ];
        }

        // ---- Archives finales : TOUS (ordre différent selon rôle) ----
        $menus[] = [
            'title'  => 'Archives finales',
            'url'    => 'documents/archive_final',
            'icone'  => 'bi bi-archive-fill',
            'ordre'  => ($is_admin || $is_gestionnaire) ? 4 : 2,
        ];

        // ---- Personnel sortant : Admin + Gestionnaire + SRH ----
        if ($is_admin || $is_gestionnaire || $has_srh) {
            $menus[] = [
                'title'  => 'Personnels sortant',
                'url'    => 'personnel/index',
                'icone'  => 'bi bi-people-fill',
                'ordre'  => ($is_admin || $is_gestionnaire) ? 5 : 3,
                'module' => 'personnel',
            ];
        }

        // ---- Administration : Administrateur uniquement ----
        if ($is_admin) {
            $submenus = [
                ['title' => 'Tableau de bord',     'url' => 'admin/dashboard',    'icone' => 'bi bi-speedometer2'],
                ['title' => 'Utilisateurs',         'url' => 'users/index',        'icone' => 'bi bi-people'],
                ['title' => 'Rôles et permissions', 'url' => 'rbac/index',        'icone' => 'bi bi-shield-lock'],
                ['title' => 'Plan de classement',   'url' => 'classification/index','icone' => 'bi bi-diagram-3'],
                ['title' => 'Archives physiques',   'url' => 'physical/index','icone' => 'bi bi-box-seam', 'module' => 'physical'],
                ['title' => "Journal d'activité",   'url' => 'admin/activity_log', 'icone' => 'bi bi-journal-text'],
                ['title' => 'Consultations',        'url' => 'admin/consultations','icone' => 'bi bi-eye'],
                ['title' => 'Connexions',           'url' => 'admin/login_history','icone' => 'bi bi-key'],
                ['title' => 'Corbeille',            'url' => 'admin/trash',        'icone' => 'bi bi-trash'],
                ['title' => 'Archives numériques', 'url' => 'digital/index','icone' => 'bi bi-file-earmark-pdf', 'module' => 'digital'],
                ['title' => 'Métadonnées dynamiques', 'url' => 'metadata/index','icone' => 'bi bi-sliders', 'module' => 'metadata'],
                ['title' => 'Versements', 'url' => 'deposits/index','icone' => 'bi bi-box-arrow-in-down', 'module' => 'deposits'],
                ['title' => 'Conservation & cycle', 'url' => 'retention/index','icone' => 'bi bi-calendar2-check', 'module' => 'retention'],
                ['title' => 'Élimination / transferts', 'url' => 'disposal/index','icone' => 'bi bi-trash3', 'module' => 'disposal'],
            ];

            // Filtrer les sous-menus selon modules_actifs
            $submenus = array_filter($submenus, function ($sm) use ($modules) {
                if (empty($sm['module'])) return true;
                return ($modules[$sm['module']] ?? false) === true;
            });

            $menus[] = [
                'title'    => 'Administration',
                'url'      => '#',
                'icone'    => 'bi bi-gear-fill',
                'ordre'    => 6,
                'submenus' => array_values($submenus),
            ];
        }

        // ---- Prêts physiques : Admin + Gestionnaire ----
        if ($is_admin || $is_gestionnaire) {
            $menus[] = [
                'title'  => 'Prêts & consultations',
                'url'    => 'loans/index',
                'icone'  => 'bi bi-box-arrow-right',
                'ordre'  => $is_admin ? 7 : 6,
                'module' => 'loans',
            ];
        }

        // ---- Sauvegardes et intégrité : Admin uniquement ----
        if ($is_admin) {
            $menus[] = [
                'title'  => 'Sauvegardes & intégrité',
                'url'    => 'backups/index',
                'icone'  => 'bi bi-shield-check',
                'ordre'  => 8,
                'module' => 'backups',
            ];
        }

        // ---- Recherche avancée : Tous les utilisateurs ----
        $menus[] = [
            'title'  => 'Recherche avancée',
            'url'    => 'global_search/index',
            'icone'  => 'bi bi-search',
            'ordre'  => $is_admin ? 9 : ($is_gestionnaire ? 7 : 4),
        ];

        // ---- Aide et documentation : Tous les utilisateurs connectés ----
        $menus[] = [
            'title'  => 'Aide & documentation',
            'url'    => 'help/index',
            'icone'  => 'bi bi-question-circle-fill',
            'ordre'  => $is_admin ? 10 : ($is_gestionnaire ? 8 : 5),
        ];

        usort($menus, function ($a, $b) {
            return ($a['ordre'] ?? 99) <=> ($b['ordre'] ?? 99);
        });

        // Filtrer les menus principaux selon modules_actifs
        $menus = array_filter($menus, function ($m) use ($modules) {
            if (empty($m['module'])) return true;
            return ($modules[$m['module']] ?? false) === true;
        });

        return array_values($menus);
    }
}