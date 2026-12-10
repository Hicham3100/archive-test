<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Helper Rétro-conversion — Fonctions d'affichage pour le module stock antérieur
 */

if (!function_exists('status_badge')) {
    function status_badge($status) {
        return '<span class="badge bg-' . status_badge_class($status) . '">' . status_label($status) . '</span>';
    }
}

if (!function_exists('status_badge_class')) {
    function status_badge_class($status) {
        return match ($status) {
            'en_attente'      => 'secondary',
            'en_cours'        => 'info',
            'scanne'          => 'warning text-dark',
            'classe'          => 'primary',
            'valide'          => 'success',
            'reconditionne'   => 'dark',
            default           => 'secondary',
        };
    }
}

if (!function_exists('status_label')) {
    function status_label($status) {
        return match ($status) {
            'en_attente'      => 'En attente',
            'en_cours'        => 'En cours',
            'scanne'          => 'Scannée',
            'classe'          => 'Classée',
            'valide'          => 'Validée',
            'reconditionne'   => 'Reconditionnée',
            default           => ucfirst($status),
        };
    }
}

if (!function_exists('esc')) {
    function esc($string) {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }
}