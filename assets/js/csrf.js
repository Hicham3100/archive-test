/**
 * CSRF Protection — Auto-injection du token CSRF dans les requêtes AJAX POST
 * SEC-03 : Chargé avec nonce CSP via csp_script_tag()
 */
(function($) {
    'use strict';

    // Récupérer les variables globales injectées par PHP (window.csrfConfig)
    var csrfConfig = window.csrfConfig || {};
    var csrfTokenName = csrfConfig.tokenName || 'csrf_test_name';
    var csrfHash = csrfConfig.hash || '';

    if (!csrfTokenName || !csrfHash) {
        console.warn('CSRF config missing — tokenName or hash not set');
        return;
    }

    $.ajaxPrefilter(function(options, originalOptions, jqXHR) {
        // Ne traiter que les requêtes POST
        if (options.type.toLowerCase() !== 'post') {
            return;
        }

        // Ne pas modifier les FormData (upload fichiers)
        if (options.data instanceof FormData) {
            return;
        }

        var data = options.data;

        // Si data est une string (query string)
        if (typeof data === 'string') {
            if (data.indexOf(csrfTokenName) === -1) {
                options.data = data + (data.length > 0 ? '&' : '') + csrfTokenName + '=' + encodeURIComponent(csrfHash);
            }
        }
        // Si data est un objet (pas FormData)
        else if (typeof data === 'object' && data !== null) {
            if (!data.hasOwnProperty(csrfTokenName)) {
                data[csrfTokenName] = csrfHash;
            }
        }

        // Intercepter la réponse pour mettre à jour window.csrfConfig depuis les headers
        var originalComplete = options.complete;
        options.complete = function(jqXHR, textStatus) {
            var newToken = jqXHR.getResponseHeader('X-CSRF-Token');
            var newName  = jqXHR.getResponseHeader('X-CSRF-Name');
            if (newToken) {
                window.csrfConfig = window.csrfConfig || {};
                window.csrfConfig.tokenHash = newToken;
                if (newName) window.csrfConfig.tokenName = newName;
            }
            if (typeof originalComplete === 'function') {
                originalComplete.apply(this, arguments);
            }
        };
    });
})(jQuery);