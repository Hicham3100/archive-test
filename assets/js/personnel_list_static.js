/**
 * personnel_list_static.js - Gestion modal personnel (ajout/édition)
 * Chargé via csp_script_tag() avec nonce automatique
 */
(function () {
    'use strict';

    // Configuration injectée par la vue via csp_script_tag('', 'window.personnelConfig = {...}')
    const config = window.personnelConfig || {};
    const csrfConfig = window.csrfConfig || {};

    const siteUrl = config.siteUrl || csrfConfig.siteUrl || '';
    const baseUrl = config.baseUrl || csrfConfig.baseUrl || '';
    // URL du script courant : document.currentScript n'est fiable qu'au chargement (nul dans les handlers)
    const selfSrc = document.currentScript ? document.currentScript.src : '';

    function buildUrl(endpoint) {
        return (siteUrl || baseUrl) + endpoint;
    }

    // Prépare le modal pour l'ajout d'un nouveau dossier
    window.prepareAdd = function () {
        const form = document.getElementById('personnelForm');
        if (form) form.action = buildUrl('personnel/ajouter');

        const idInput = document.getElementById('personnel_id');
        if (idInput) idInput.value = '';

        ['nom', 'prenom', 'numero_boite', 'matricule'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });

        ['motif_sortie'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });

        ['date_sortie', 'date_transmission'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });

        const currentFile = document.getElementById('currentFile');
        if (currentFile) currentFile.textContent = '';
    };

    // Prépare le modal pour l'édition d'un dossier existant
    window.editPersonnel = function (id) {
        $.getJSON(buildUrl('personnel/get_details/') + encodeURIComponent(id), function (res) {
            if (res.status === 'success') {
                const p = res.data;

                const form = document.getElementById('personnelForm');
                if (form) form.action = buildUrl('personnel/modifier');

                const idInput = document.getElementById('personnel_id');
                if (idInput) idInput.value = p.id;

                const nom = document.getElementById('nom');
                if (nom) nom.value = p.nom || '';

                const prenom = document.getElementById('prenom');
                if (prenom) prenom.value = p.prenom || '';

                const numeroBoite = document.getElementById('numero_boite');
                if (numeroBoite) numeroBoite.value = p.numero_boite || '';

                const matricule = document.getElementById('matricule');
                if (matricule) matricule.value = p.matricule || '';

                const motifSortie = document.getElementById('motif_sortie');
                if (motifSortie) motifSortie.value = p.motif_sortie || '';

                const dateSortie = document.getElementById('date_sortie');
                if (dateSortie) dateSortie.value = p.date_sortie || '';

                const dateTransmission = document.getElementById('date_transmission');
                if (dateTransmission) dateTransmission.value = p.date_transmission || '';

                let displayFiles = '';
                if (p.fichiers) {
                    try {
                        const fileArr = JSON.parse(p.fichiers);
                        if (Array.isArray(fileArr)) {
                            displayFiles = 'Fichier(s) actuel(s) : ' + fileArr.map(function (f) { return f.split('/').pop(); }).join(', ');
                        } else {
                            displayFiles = 'Fichier actuel : ' + p.fichiers.split('/').pop();
                        }
                    } catch (e) {
                        displayFiles = 'Fichier actuel : ' + p.fichiers.split('/').pop();
                    }
                } else if (p.fichier) {
                    displayFiles = 'Fichier actuel : ' + p.fichier.split('/').pop();
                }

                const currentFile = document.getElementById('currentFile');
                if (currentFile) currentFile.textContent = displayFiles;

                const modalEl = document.getElementById('personnelModal');
                if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                    new window.bootstrap.Modal(modalEl).show();
                }
            } else {
                alert('Impossible de charger les d\u00e9tails du dossier.');
            }
        });
    };

    // Sélection multiple pour bordereau
    window.selectAllRows = function () {
        const checkboxes = document.querySelectorAll('.row-selectable input[type="checkbox"]');
        const allChecked = Array.from(checkboxes).every(cb => cb.checked);
        checkboxes.forEach(cb => cb.checked = !allChecked);
        const selectAll = document.getElementById('selectAllCheck');
        if (selectAll) selectAll.checked = !allChecked;
    };

    // Rendu PDF en page (pdf.js), dans un conteneur donné
    let currentPdfDoc = null;

    function destroyPdf() {
        if (currentPdfDoc) {
            currentPdfDoc.destroy();
            currentPdfDoc = null;
        }
        const container = document.getElementById('filePreviewContainer');
        if (container) container.innerHTML = '';
    }

    function renderPdf(url, container) {
        if (typeof pdfjsLib === 'undefined') {
            container.innerHTML = '<div class="pv-page-label" style="color:#dc3545">Impossible de charger le lecteur PDF (pdf.js indisponible).</div>';
            return;
        }
        if (!pdfjsLib.GlobalWorkerOptions.workerSrc) {
            pdfjsLib.GlobalWorkerOptions.workerSrc = new URL(
                'vendor/pdfjs/pdf.worker.min.js',
                selfSrc || location.href
            ).href;
        }
        destroyPdf();
        container.innerHTML = '<div class="pv-page-label">Chargement du PDF…</div>';
        pdfjsLib.getDocument(url).promise.then(function (pdfDoc) {
            currentPdfDoc = pdfDoc;
            const numPages = pdfDoc.numPages;
            let p = 0;
            function renderNext() {
                pdfDoc.getPage(p + 1).then(function (page) {
                    const containerWidth = container.clientWidth - 20;
                    const scale = Math.min(1.5, containerWidth > 0 ? containerWidth / page.getViewport({ scale: 1 }).width : 1.5);
                    const viewport = page.getViewport({ scale: scale });
                    const canvas = document.createElement('canvas');
                    const ctx = canvas.getContext('2d');
                    canvas.width = viewport.width;
                    canvas.height = viewport.height;
                    container.appendChild(canvas);
                    const label = document.createElement('div');
                    label.className = 'pv-page-label';
                    label.textContent = 'Page ' + (p + 1) + ' / ' + numPages;
                    container.appendChild(label);
                    page.render({ canvasContext: ctx, viewport: viewport }).then(function () {
                        p += 1;
                        if (p < numPages) renderNext();
                    });
                });
            }
            renderNext();
        }).catch(function () {
            container.innerHTML = '<div class="pv-page-label" style="color:#dc3545">Erreur lors de l’affichage du PDF.</div>';
        });
    }

    // Aperçu fichier dans une modale (pdf.js pour PDF, <img> pour images)
    window.openFilePreview = function (btn) {
        const file = decodeURIComponent(btn.dataset.file || '');
        const ext  = btn.dataset.ext || '';
        const name = btn.dataset.name || '';
        const container = document.getElementById('filePreviewContainer');
        const img   = document.getElementById('filePreviewImg');
        const title = document.getElementById('filePreviewTitle');
        const dlBtn = document.getElementById('fileDownloadBtn');
        const modal = document.getElementById('filePreviewModal');
        if (!modal) return;

        const fileUrl = (config.siteUrl || config.baseUrl) + 'personnel/preview_file?file=' + encodeURIComponent(file);

        if (title) title.textContent = 'Aperçu : ' + name;
        if (img) img.style.display = 'none';
        if (container) {
            if (ext === 'jpg' || ext === 'png') {
                destroyPdf();
                container.innerHTML = '';
                if (img) {
                    img.src = fileUrl;
                    img.style.display = 'block';
                }
            } else {
                renderPdf(fileUrl, container);
            }
        }
        if (dlBtn) dlBtn.href = (config.siteUrl || config.baseUrl) + 'personnel/download_file?file=' + encodeURIComponent(file);

        const bs = window.bootstrap;
        if (bs && bs.Modal) {
            const inst = bs.Modal.getOrCreateInstance(modal);
            inst.show();
        }
    };

    // À la fermeture de la modale d'aperçu : détruit le document PDF et vide l'image
    const previewModalEl = document.getElementById('filePreviewModal');
    if (previewModalEl) {
        previewModalEl.addEventListener('hidden.bs.modal', function () {
            destroyPdf();
            const img = document.getElementById('filePreviewImg');
            if (img) img.src = '';
        });
        // contextmenu / dragstart désactivés UNIQUEMENT dans la modale d'aperçu
        previewModalEl.addEventListener('contextmenu', function (e) { e.preventDefault(); });
        previewModalEl.addEventListener('dragstart', function (e) { e.preventDefault(); });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const selectAll = document.getElementById('selectAllCheck');
        if (selectAll) {
            selectAll.addEventListener('change', function () {
                const checkboxes = document.querySelectorAll('.row-selectable input[type="checkbox"]');
                checkboxes.forEach(cb => cb.checked = this.checked);
            });
        }
    });

})();