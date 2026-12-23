/**
 * archive_final.js - Gestion des archives finales (recherche, filtres, pagination, consultation PDF)
 * Chargé via csp_script_tag() avec nonce automatique
 */
(function () {
    'use strict';

    // Configuration injectée par la vue via csp_script_tag('', 'window.archiveFinalConfig = {...}')
    const config = window.archiveFinalConfig || {};
    const csrfConfig = window.csrfConfig || {};

    const siteUrl = config.siteUrl || csrfConfig.siteUrl || '';
    const baseUrl = config.baseUrl || csrfConfig.baseUrl || '';
    const isAdminOrGest = config.isAdminOrGest === true;
    // URL du script courant : document.currentScript n'est fiable qu'au chargement (nul dans les handlers)
    const selfSrc = document.currentScript ? document.currentScript.src : '';

    let currentPage = 1;
    const perPage = 10;

    function escapeHtml(s) {
        return String(s ?? '').replace(/[&<>]/g, function (c) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;'}[c];
        });
    }

    function buildUrl(endpoint) {
        return (siteUrl || baseUrl) + endpoint;
    }

    // Requête JSON tolérante au BOM UTF-8 (réponses serveur parfois préfixées U+FEFF)
    function getJson(url, cb) {
        $.ajax({ url: url, dataType: 'text' }).done(function (text) {
            cb(JSON.parse(String(text).replace(/^\uFEFF/, '')));
        }).fail(function (xhr, status, err) {
            console.error('Erreur chargement ' + url + ' : ' + (err || status || 'inconnu')
                + (xhr && xhr.status ? ' (HTTP ' + xhr.status + ')' : ''));
        });
    }

    function loadFilters() {
        getJson(buildUrl('archive/get_numeroboite'), function (data) {
            let options = '<option value="">Tous</option>';
            data.forEach(function (item) { options += '<option>' + escapeHtml(item) + '</option>'; });
            $('#searchnumeroboite').html(options);
        });

        getJson(buildUrl('archive/get_emetteurs_archives'), function (data) {
            let options = '<option value="">Tous</option>';
            data.forEach(function (item) { options += '<option>' + escapeHtml(item) + '</option>'; });
            $('#searchEmetteur').html(options);
        });

        getJson(buildUrl('archive/get_destinataires_archives'), function (data) {
            let options = '<option value="">Tous</option>';
            data.forEach(function (item) { options += '<option>' + escapeHtml(item) + '</option>'; });
            $('#searchDestinataire').html(options);
        });

        getJson(buildUrl('archive/get_sous_natures_archives'), function (data) {
            let options = '<option value="">Tous</option>';
            data.forEach(function (item) { options += '<option>' + escapeHtml(item) + '</option>'; });
            $('#searchSousNature').html(options);
        });

        if (isAdminOrGest) {
            getJson(buildUrl('archive/get_structures_list'), function (data) {
                let options = '<option value="">Toutes</option>';
                data.forEach(function (item) { options += '<option>' + escapeHtml(item) + '</option>'; });
                $('#searchStructure').html(options);
            });
        }
    }

    function fetchDocuments(page) {
        currentPage = page || 1;

        const data = {
            numero_boite: $('#searchnumeroboite').val(),
            emetteur: $('#searchEmetteur').val(),
            destinataire: $('#searchDestinataire').val(),
            sous_nature: $('#searchSousNature').val(),
            date_debut: $('#searchDateDebut').val(),
            date_fin: $('#searchDateFin').val(),
            mot_cle: $('#searchMotCle').val(),
            page: currentPage,
            per_page: perPage
        };

        if (isAdminOrGest) {
            data.structure = $('#searchStructure').val();
        }

        $.ajax({
            url: buildUrl('archive/search_archives_ajax'),
            type: 'POST',
            data: data,
            dataType: 'text'
        }).done(function (text) {
            const res = JSON.parse(String(text).replace(/^\uFEFF/, ''));
            const docs = res.data || [];
            const total = res.total || 0;
            const totalPages = res.total_pages || 1;

            let tbodyHtml = '';
            if (docs.length) {
                $('#resultCount').html('<span class="badge bg-secondary">' + total + ' r\u00e9sultat(s) - Page ' + currentPage + '/' + totalPages + '</span>');

                docs.forEach(function (doc) {
                    let pdfLink = doc.fichier
                        ? '<button class="btn btn-sm btn-outline-primary archive-file-btn" data-file="' + escapeHtml(encodeURIComponent(doc.fichier)) + '" data-ext="' + escapeHtml(String(doc.fichier).split('.').pop().toLowerCase()) + '" data-name="' + escapeHtml(String(doc.fichier).split('/').pop()) + '" data-id="' + escapeHtml(doc.id) + '"><i class="bi bi-eye"></i> Voir</button>'
                        : '-';

                    tbodyHtml += '<tr>' +
                        '<td>' + escapeHtml(doc.numero_boite) + '</td>' +
                        '<td>' + escapeHtml(doc.emetteur) + '</td>' +
                        '<td>' + escapeHtml(doc.destinataire) + '</td>' +
                        '<td>' + escapeHtml(doc.nature_document) + '</td>' +
                        '<td>' + escapeHtml(doc.sous_nature) + '</td>' +
                        '<td>' + escapeHtml(doc.reference) + '</td>' +
                        '<td>' + escapeHtml(doc.date_creation) + '</td>' +
                        '<td>' + pdfLink + '</td>' +
                        '</tr>';
                });
            } else {
                tbodyHtml = '<tr><td colspan="8" class="text-center">Aucune archive trouv\u00e9e</td></tr>';
                $('#resultCount').html('<span class="badge bg-warning">0 r\u00e9sultat</span>');
            }

            $('#documentsBody').html(tbodyHtml);

            // Pagination
            let paginationHtml = '';
            if (totalPages > 1) {
                paginationHtml += '<li class="page-item ' + (currentPage <= 1 ? 'disabled' : '') + '"><a class="page-link" data-page="' + (currentPage - 1) + '">\u2190</a></li>';
                for (let i = Math.max(1, currentPage - 2); i <= Math.min(totalPages, currentPage + 2); i++) {
                    paginationHtml += '<li class="page-item ' + (i === currentPage ? 'active' : '') + '"><a class="page-link" data-page="' + i + '">' + i + '</a></li>';
                }
                paginationHtml += '<li class="page-item ' + (currentPage >= totalPages ? 'disabled' : '') + '"><a class="page-link" data-page="' + (currentPage + 1) + '">\u2192</a></li>';
            }
            $('#paginationLinks').html(paginationHtml);

            // Handlers pour boutons aperçu (ouverture modale + logging consultation conservé)
            $('.archive-file-btn').off('click').on('click', function () {
                const f = decodeURIComponent($(this).data('file'));
                const t = 'Archives';
                $.post(buildUrl('archive/log_consultation_ajax'), { file: f, type: t, document_id: $(this).data('id') });
                openFilePreview($(this));
            });
        }).fail(function (xhr, status, err) {
            console.error('Erreur recherche archives : ' + (err || status || 'inconnu')
                + (xhr && xhr.status ? ' (HTTP ' + xhr.status + ')' : ''));
        });
    }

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

    // Aperçu fichier dans la modale (pdf.js pour PDF, <img> pour images)
    function openFilePreview(btn) {
        const file = decodeURIComponent(btn.data('file') || '');
        const ext  = btn.data('ext') || '';
        const name = btn.data('name') || '';
        const container = document.getElementById('filePreviewContainer');
        const img   = document.getElementById('filePreviewImg');
        const title = document.getElementById('filePreviewTitle');
        const dlBtn = document.getElementById('fileDownloadBtn');
        const modal = document.getElementById('filePreviewModal');
        if (!modal) return;

        const fileUrl = buildUrl('documents/preview_archive_file?file=' + encodeURIComponent(file));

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
        if (dlBtn) dlBtn.href = buildUrl('documents/download_archive_file?file=' + encodeURIComponent(file));

        const bs = window.bootstrap;
        if (bs && bs.Modal) {
            bs.Modal.getOrCreateInstance(modal).show();
        }
    }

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

    // Initialisation au chargement du DOM
    $(document).ready(function () {
        loadFilters();

        $('#searchnumeroboite, #searchEmetteur, #searchDestinataire, #searchSousNature, #searchDateDebut, #searchDateFin, #searchMotCle').on('change input', function () {
            fetchDocuments(1);
        });

        if (isAdminOrGest) {
            $('#searchStructure').on('change', function () {
                fetchDocuments(1);
            });
        }

        $('#btnReset').on('click', function () {
            $('#searchnumeroboite, #searchEmetteur, #searchDestinataire, #searchSousNature, #searchDateDebut, #searchDateFin, #searchMotCle').val('');
            if (isAdminOrGest) {
                $('#searchStructure').val('');
            }
            fetchDocuments(1);
        });

        fetchDocuments(1);
    });

    // Delegation pour pagination
    $(document).on('click', '#paginationLinks .page-link', function (e) {
        e.preventDefault();
        const page = $(this).data('page');
        if (page && page !== currentPage) {
            fetchDocuments(page);
        }
    });

})();