<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Helper CSP — SEC-03
 *
 * Fonctions utilitaires pour Content-Security-Policy avec nonces.
 */

if (!function_exists('csp_nonce')) {
    /**
     * Retourne le nonce CSP de la requête courante.
     *
     * @return string Nonce hexadécimal (32 chars) ou chaîne vide si non défini
     */
    function csp_nonce() {
        $CI =& get_instance();
        return $CI->session->userdata('csp_nonce') ?: '';
    }
}

if (!function_exists('csp_nonce_attr')) {
    /**
     * Retourne l'attribut nonce complet pour balise script/style.
     *
     * @return string Ex: 'nonce="a1b2c3..."' ou '' si non défini
     */
    function csp_nonce_attr() {
        $nonce = csp_nonce();
        return $nonce ? 'nonce="' . $nonce . '"' : '';
    }
}

if (!function_exists('csp_script_tag')) {
    /**
     * Génère une balise script avec nonce CSP.
     *
     * @param string $src           URL du script (optionnel)
     * @param string $content       Contenu inline (optionnel)
     * @param array  $attributes    Attributs additionnels ['integrity' => '...', 'crossorigin' => 'anonymous', ...]
     * @return string               Balise <script> complète
     */
    function csp_script_tag($src = '', $content = '', $attributes = []) {
        $nonce_attr = csp_nonce_attr();
        $attrs = '';
        if (!empty($attributes)) {
            foreach ($attributes as $key => $value) {
                $attrs .= ' ' . $key . '="' . html_escape($value) . '"';
            }
        }
        if ($src) {
            return '<script src="' . $src . '"' . $attrs . ' ' . $nonce_attr . '></script>';
        }
        return '<script' . $attrs . ' ' . $nonce_attr . '>' . $content . '</script>';
    }
}

if (!function_exists('csp_link_tag')) {
    /**
     * Génère une balise <link rel="stylesheet"> avec nonce CSP.
     *
     * @param string $href URL de la feuille de style
     * @return string Balise <link> complète
     */
    function csp_link_tag($href = '') {
        $nonce_attr = csp_nonce_attr();
        return '<link rel="stylesheet" href="' . $href . '" ' . $nonce_attr . '>';
    }
}

if (!function_exists('csp_style_tag')) {
    /**
     * Génère une balise <style> inline avec nonce CSP.
     *
     * @param string $content Contenu CSS inline
     * @return string Balise <style> complète
     */
    function csp_style_tag($content = '') {
        $nonce_attr = csp_nonce_attr();
        return '<style ' . $nonce_attr . '>' . $content . '</style>';
    }
}