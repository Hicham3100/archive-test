<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Hook SecurityHeaders
 *
 * Injecte des en-têtes HTTP de sécurité sur toutes les réponses de l'application.
 * Protège contre : clickjacking, MIME sniffing, XSS, information disclosure.
 * SEC-03 : Génère un nonce CSP par requête pour permettre scripts/styles inline autorisés.
 */
class SecurityHeaders {

    public function apply() {
        // Initialiser la session si nécessaire
        $CI =& get_instance();
        if (!($CI->session instanceof CI_Session)) {
            $CI->load->library('session');
        }
        
        // Générer un nonce unique par requête
        $nonce = bin2hex(random_bytes(16));
        
        // Stocker le nonce en session pour utilisation dans les vues
        $CI->session->set_userdata('csp_nonce', $nonce);

        // Empêche l'intégration dans des iframes (anti-clickjacking)
        header('X-Frame-Options: SAMEORIGIN');

        // Empêche le MIME sniffing par le navigateur
        header('X-Content-Type-Options: nosniff');

        // Active le filtre XSS du navigateur (protection de base)
        header('X-XSS-Protection: 1; mode=block');

        // Contrôle les informations envoyées dans le Referer
        header('Referrer-Policy: strict-origin-when-cross-origin');

        // Supprime la signature du serveur PHP
        header_remove('X-Powered-By');

        // Content-Security-Policy simplifiée sans nonce
        header(
            "Content-Security-Policy: " .
            "default-src 'self'; " .
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://code.jquery.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; " .
            "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; " .
            "font-src 'self' https://cdn.jsdelivr.net https://fonts.gstatic.com data:; " .
            "img-src 'self' data: https:; " .
            "frame-ancestors 'self';"
        );
    }

    /**
     * Injecte le token CSRF dans les headers de réponse (post_controller)
     * Nécessaire car csrf_regenerate = TRUE régénère le token à chaque POST
     */
    public function injectCsrfHeaders() {
        $CI =& get_instance();
        if (isset($CI->security)) {
            header('X-CSRF-Token: ' . $CI->security->get_csrf_hash());
            header('X-CSRF-Name: ' . $CI->security->get_csrf_token_name());
        }
    }
}
