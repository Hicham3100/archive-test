/**
 * Module Rétro-conversion - JavaScript
 * Gestion de l'upload AJAX, chronomètre, et interactions UI
 */

(function() {
    'use strict';

    // =========================================================
    // CHRONOMÈTRE DE SCAN
    // =========================================================
    let scanTimer = null;
    let scanSeconds = 0;
    let scanStartTime = null;

    window.startScanTimer = function() {
        scanStartTime = Date.now();
        scanTimer = setInterval(updateScanTimer, 1000);
        document.getElementById('scanTimer')?.classList.remove('d-none');
    };

    window.stopScanTimer = function() {
        if (scanTimer) {
            clearInterval(scanTimer);
            scanTimer = null;
        }
        const elapsed = Math.floor((Date.now() - (scanStartTime || Date.now())) / 1000);
        scanSeconds = elapsed;
        document.getElementById('scanTimer')?.classList.add('d-none');
        return elapsed;
    };

    function updateScanTimer() {
        const elapsed = Math.floor((Date.now() - scanStartTime) / 1000);
        const mins = Math.floor(elapsed / 60).toString().padStart(2, '0');
        const secs = (elapsed % 60).toString().padStart(2, '0');
        const elem = document.getElementById('scanTimerValue');
        if (elem) elem.textContent = `${mins}:${secs}`;
    }

    // =========================================================
    // UPLOAD AJAX AVEC PROGRESSION
    // =========================================================
    window.uploadFile = function(file, boxId, metadata, onProgress, onComplete) {
        const formData = new FormData();
        formData.append('file', file);
        formData.append('box_id', boxId);
        formData.append('<?= $this->security->get_csrf_token_name() ?>', '<?= $this->security->get_csrf_hash() ?>');
        
        // Métadonnées
        Object.keys(metadata).forEach(key => {
            formData.append(key, metadata[key]);
        });

        const xhr = new XMLHttpRequest();
        
        xhr.upload.addEventListener('progress', function(e) {
            if (e.lengthComputable && onProgress) {
                const percent = Math.round((e.loaded / e.total) * 100);
                onProgress(percent);
            }
        });

        xhr.addEventListener('load', function() {
            if (xhr.status === 200) {
                try {
                    const result = JSON.parse(xhr.responseText);
                    onComplete(result);
                } catch (e) {
                    onComplete({ status: false, message: 'Réponse invalide du serveur' });
                }
            } else {
                onComplete({ status: false, message: 'Erreur HTTP ' + xhr.status });
            }
        });

        xhr.addEventListener('error', function() {
            onComplete({ status: false, message: 'Erreur réseau' });
        });

        xhr.open('POST', '<?= site_url('retro/upload_doc') ?>', true);
        xhr.send(formData);

        return xhr;
    };

    // =========================================================
    // DRAG & DROP POUR RÉORGANISER LES DOCUMENTS
    // =========================================================
    window.initSortable = function(tableId, onReorder) {
        const table = document.getElementById(tableId);
        if (!table || typeof Sortable === 'undefined') return;

        const tbody = table.querySelector('tbody');
        if (!tbody) return;

        new Sortable(tbody, {
            animation: 150,
            handle: '.drag-handle',
            onEnd: function(evt) {
                const rows = tbody.querySelectorAll('tr[data-doc-id]');
                const order = Array.from(rows).map((row, index) => ({
                    id: row.dataset.docId,
                    position: index + 1
                }));
                if (onReorder) onReorder(order);
            }
        });
    };

    // =========================================================
    // AUTOCOMPLÉTION AVEC DEBOUNCE
    // =========================================================
    window.initAutocomplete = function(inputId, url, minLength = 2) {
        const input = document.getElementById(inputId);
        if (!input) return;

        let debounceTimer = null;
        let currentRequest = null;

        input.addEventListener('input', function() {
            const query = this.value.trim();
            
            clearTimeout(debounceTimer);
            
            if (query.length < minLength) {
                hideSuggestions(inputId);
                return;
            }

            debounceTimer = setTimeout(() => {
                if (currentRequest) currentRequest.abort();
                
                currentRequest = fetch(`${url}?q=${encodeURIComponent(query)}`)
                    .then(r => r.json())
                    .then(data => showSuggestions(inputId, data))
                    .catch(() => {});
            }, 300);
        });

        // Fermer les suggestions en cliquant ailleurs
        document.addEventListener('click', function(e) {
            if (!e.target.closest('#' + inputId) && !e.target.closest('.autocomplete-suggestions')) {
                hideSuggestions(inputId);
            }
        });
    };

    function showSuggestions(inputId, items) {
        const input = document.getElementById(inputId);
        if (!input) return;

        let container = document.getElementById(inputId + '_suggestions');
        if (!container) {
            container = document.createElement('div');
            container.id = inputId + '_suggestions';
            container.className = 'autocomplete-suggestions position-absolute bg-white border rounded shadow-sm';
            container.style.width = input.offsetWidth + 'px';
            container.style.zIndex = '1000';
            container.style.maxHeight = '200px';
            container.style.overflowY = 'auto';
            input.parentNode.style.position = 'relative';
            input.parentNode.appendChild(container);
        }

        container.innerHTML = items.map(item => 
            `<div class="px-3 py-2 hover-bg-light cursor-pointer" data-value="${escapeHtml(item)}">${escapeHtml(item)}</div>`
        ).join('');

        container.querySelectorAll('[data-value]').forEach(el => {
            el.addEventListener('click', function() {
                input.value = this.dataset.value;
                hideSuggestions(inputId);
                input.focus();
            });
        });
    }

    function hideSuggestions(inputId) {
        const container = document.getElementById(inputId + '_suggestions');
        if (container) container.remove();
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // =========================================================
    // VALIDATION FORMULAIRE EN TEMPS RÉEL
    // =========================================================
    window.initFormValidation = function(formId, requiredFields) {
        const form = document.getElementById(formId);
        if (!form) return;

        const inputs = requiredFields.map(f => form.querySelector('[name="' + f + '"]')).filter(Boolean);
        const submitBtn = form.querySelector('button[type="submit"]');

        function checkValidity() {
            let valid = true;
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    input.classList.add('is-invalid');
                    valid = false;
                } else {
                    input.classList.remove('is-invalid');
                }
            });
            if (submitBtn) submitBtn.disabled = !valid;
        }

        inputs.forEach(input => {
            input.addEventListener('input', checkValidity);
            input.addEventListener('change', checkValidity);
        });

        checkValidity();
    };

    // =========================================================
    // NOTIFICATIONS TOAST
    // =========================================================
    window.showToast = function(message, type = 'info') {
        const container = getOrCreateToastContainer();
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-white bg-${type} border-0`;
        toast.setAttribute('role', 'alert');
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">${escapeHtml(message)}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        `;
        container.appendChild(toast);
        const bsToast = new bootstrap.Toast(toast, { delay: 3000 });
        bsToast.show();
        toast.addEventListener('hidden.bs.toast', () => toast.remove());
    };

    function getOrCreateToastContainer() {
        let container = document.getElementById('toastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toastContainer';
            container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            container.style.zIndex = '9999';
            document.body.appendChild(container);
        }
        return container;
    }

    // =========================================================
    // CONFIRMATION MODALE RÉUTILISABLE
    // =========================================================
    window.confirmAction = function(message, onConfirm, onCancel) {
        if (confirm(message)) {
            onConfirm?.();
        } else {
            onCancel?.();
        }
    };

})();