/**
 * physical_archives.js - Gestion impression étiquettes QR (archives physiques)
 * Chargé via csp_script_tag() avec nonce automatique
 */
(function () {
    'use strict';

    // Configuration injectée par la vue via csp_script_tag('', 'window.physicalArchivesConfig = {...}')
    const config = window.physicalArchivesConfig || {};

    const labelsPdfUrl = config.labelsPdfUrl || '';

    function initPrintLabels() {
        const btn = document.getElementById('printLabels');
        if (!btn) return;

        btn.addEventListener('click', function () {
            const checked = document.querySelectorAll('.box-select:checked');
            const ids = Array.from(checked).map(function (x) { return x.value; });

            if (!ids.length) {
                alert('S\u00e9lectionnez au moins une bo\u00eete');
                return;
            }

            if (labelsPdfUrl) {
                window.open(labelsPdfUrl + '?ids=' + encodeURIComponent(ids.join(',')));
            }
        });
    }

    // Initialisation au chargement du DOM
    document.addEventListener('DOMContentLoaded', initPrintLabels);

})();