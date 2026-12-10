<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| Hooks
| -------------------------------------------------------------------------
| Ajout d'en-têtes HTTP de sécurité sur toutes les réponses.
| Ces en-têtes protègent contre : clickjacking, MIME sniffing, XSS réfléchi.
*/

// Hook post_controller_constructor : injecte les en-têtes sécurité
$hook['post_controller_constructor'][] = [
    'class'    => 'SecurityHeaders',
    'function' => 'apply',
    'filename' => 'SecurityHeaders.php',
    'filepath' => 'hooks',
    'params'   => []
];

// Hook post_controller : injecte le token CSRF régénéré dans les headers de réponse
$hook['post_controller'][] = [
    'class'    => 'SecurityHeaders',
    'function' => 'injectCsrfHeaders',
    'filename' => 'SecurityHeaders.php',
    'filepath' => 'hooks',
    'params'   => []
];
