/**
 * classification_plan.js - Drag & drop et déplacement nœuds plan de classement
 * Chargé via csp_script_tag() avec nonce automatique
 */
(function () {
    'use strict';

    // Configuration injectée par la vue via csp_script_tag('', 'window.classificationPlanConfig = {...}')
    const config = window.classificationPlanConfig || {};
    const csrfConfig = window.csrfConfig || {};

    const moveNodeUrl = config.moveNodeUrl || '';
    const csrfTokenName = config.csrfTokenName || csrfConfig.tokenName || 'csrf_test_name';
    const csrfTokenHash = config.csrfTokenHash || csrfConfig.tokenHash || '';

    function initMoveButtons() {
        document.querySelectorAll('.move-node').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const li = btn.closest('.classification-node');
                const nodeIdInput = document.getElementById('moveNodeId');
                const parentIdInput = document.getElementById('moveParentId');
                if (nodeIdInput && li) {
                    nodeIdInput.value = li.dataset.nodeId;
                }
                if (parentIdInput) {
                    parentIdInput.value = '0';
                }
                const modalEl = document.getElementById('classificationMoveModal');
                if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                    new window.bootstrap.Modal(modalEl).show();
                }
            });
        });
    }

    function initDragDrop() {
        document.querySelectorAll('.classification-node').forEach(function (li) {
            li.addEventListener('dragstart', function (e) {
                e.dataTransfer.setData('text/plain', li.dataset.nodeId);
            });

            li.addEventListener('dragover', function (e) {
                e.preventDefault();
            });

            li.addEventListener('drop', function (e) {
                e.preventDefault();
                const nodeId = e.dataTransfer.getData('text/plain');
                const reason = prompt('Motif du d\u00e9placement');
                if (!reason) return;

                const form = new FormData();
                form.append('node_id', nodeId);
                form.append('parent_id', li.dataset.nodeId);
                form.append('ordre', '0');
                form.append('reason', reason);
                form.append(csrfTokenName, csrfTokenHash);

                fetch(moveNodeUrl, {
                    method: 'POST',
                    body: form,
                    credentials: 'same-origin'
                })
                    .then(function (r) { return r.json(); })
                    .then(function (r) {
                        alert(r.message);
                        if (r.status) {
                            location.reload();
                        }
                    })
                    .catch(function () {
                        alert('Erreur de communication avec le serveur');
                    });
            });
        });
    }

    // Initialisation au chargement du DOM
    document.addEventListener('DOMContentLoaded', function () {
        initMoveButtons();
        initDragDrop();
    });

})();