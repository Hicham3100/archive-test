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
                        ? '<a href="' + buildUrl('archive/view_pdf_protected') + '?file=' + encodeURIComponent(doc.fichier) + '" target="_blank" class="pdf-link" data-file="' + escapeHtml(doc.fichier) + '" data-type="Archives" data-id="' + escapeHtml(doc.id) + '"><i class="bi bi-eye"></i></a>'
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

            // Handlers pour liens PDF (logging consultation)
            $('.pdf-link').off('click').on('click', function () {
                const f = $(this).data('file');
                const t = $(this).data('type');
                const id = $(this).data('id');
                $.post(buildUrl('archive/log_consultation_ajax'), { file: f, type: t, document_id: id });
            });
        }).fail(function (xhr, status, err) {
            console.error('Erreur recherche archives : ' + (err || status || 'inconnu')
                + (xhr && xhr.status ? ' (HTTP ' + xhr.status + ')' : ''));
        });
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