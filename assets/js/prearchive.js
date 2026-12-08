/**
 * prearchive.js - Gestion des pré-archives (recherche, filtres, pagination, validation)
 * Chargé via csp_script_tag() avec nonce automatique
 */
(function () {
    'use strict';

    // Configuration injectée par la vue via csp_script_tag('', 'window.prearchiveConfig = {...}')
    const config = window.prearchiveConfig || {};
    // csrfConfig lu AU MOMENT DU SUBMIT (pas au chargement)

    const siteUrl = config.siteUrl || '';
    const baseUrl = config.baseUrl || '';
    const userRole = config.userRole ?? 0;
    const userGrade = config.userGrade || '';
    const isAdminOrGest = config.isAdminOrGest === true;
    const canValidate = config.canValidate === true;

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

    function loadFilters() {
        $.getJSON(buildUrl('archive/get_emetteurs'), function (data) {
            let options = '<option value="">Tous</option>';
            data.forEach(function (item) { options += '<option>' + escapeHtml(item) + '</option>'; });
            $('#searchEmetteur').html(options);
        });

        $.getJSON(buildUrl('archive/get_destinataires'), function (data) {
            let options = '<option value="">Tous</option>';
            data.forEach(function (item) { options += '<option>' + escapeHtml(item) + '</option>'; });
            $('#searchDestinataire').html(options);
        });

        $.getJSON(buildUrl('archive/get_sous_natures'), function (data) {
            let options = '<option value="">Tous</option>';
            data.forEach(function (item) { options += '<option>' + escapeHtml(item) + '</option>'; });
            $('#searchSousNature').html(options);
        });

        if (isAdminOrGest) {
            $.getJSON(buildUrl('archive/get_structures_list'), function (data) {
                let options = '<option value="">Toutes</option>';
                data.forEach(function (item) { options += '<option>' + escapeHtml(item) + '</option>'; });
                $('#searchStructure').html(options);
            });
        }
    }

    function fetchDocuments(page) {
        currentPage = page || 1;

        const data = {
            emetteur: $('#searchEmetteur').val(),
            destinataire: $('#searchDestinataire').val(),
            sous_nature: $('#searchSousNature').val(),
            date_debut: $('#searchDateDebut').val(),
            date_fin: $('#searchDateFin').val(),
            page: currentPage,
            per_page: perPage
        };

        if (isAdminOrGest) {
            data.structure = $('#searchStructure').val();
        }

        $.post(buildUrl('archive/search_documents_ajax'), data, function (res) {
            const docs = res.data || [];
            const total = res.total || 0;
            const totalPages = res.total_pages || 1;

            let tbodyHtml = '';
            if (docs.length) {
                $('#resultCount').html('<span class="badge bg-secondary">' + total + ' r\u00e9sultat(s) - Page ' + currentPage + '/' + totalPages + '</span>');

                docs.forEach(function (doc) {
                    let valBtn = canValidate
                        ? '<button class="btn btn-sm btn-success btn-validate" data-id="' + escapeHtml(doc.id) + '">Valider</button>'
                        : '-';

                    tbodyHtml += '<tr>' +
                        '<td>' + escapeHtml(doc.numero_boite) + '</td>' +
                        '<td>' + escapeHtml(doc.emetteur) + '</td>' +
                        '<td>' + escapeHtml(doc.destinataire) + '</td>' +
                        '<td>' + escapeHtml(doc.nature_document) + '</td>' +
                        '<td>' + escapeHtml(doc.sous_nature) + '</td>' +
                        '<td>' + escapeHtml(doc.structure_dam) + '</td>' +
                        '<td>' + escapeHtml(doc.reference) + '</td>' +
                        '<td>' + escapeHtml(doc.date_creation) + '</td>' +
                        '<td>' + escapeHtml(doc.type_document) + '</td>' +
                        '<td>' + escapeHtml(doc.created_by) + '</td>' +
                        '<td>' + valBtn + '</td>' +
                        '</tr>';
                });
            } else {
                tbodyHtml = '<tr><td colspan="11" class="text-center">Aucun document</td></tr>';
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

            // Handlers pour boutons Valider
            $('.btn-validate').off('click').on('click', function () {
                const docId = $(this).data('id');
                console.log('DEBUG: Bouton Valider cliqué. docId =', docId);
                $('#document_id').val(docId);

                // Appel AJAX avec gestion d'erreur
                $.get(buildUrl('documents/get_prearchive_document/' + docId))
                    .done(function (doc) {
                        console.log('DEBUG: Réponse AJAX reçue =', doc);
                        if (doc && doc.id) {
                            console.log('DEBUG: Numéro boîte =', doc.numero_boite);
                            $('#modal_numero_boite').val(doc.numero_boite || '');

                            if (doc.fichier) {
                                const pdfUrl = buildUrl('documents/view_pdf_protected?file=' + encodeURIComponent(doc.fichier));
                                console.log('DEBUG: URL PDF =', pdfUrl);
                                $('#btn-view-pdf').attr('href', pdfUrl).show();
                            } else {
                                console.log('DEBUG: Pas de fichier dans le document');
                                $('#btn-view-pdf').hide();
                            }
                        } else {
                            console.error('DEBUG: Document null ou vide. Réponse =', doc);
                            $('#btn-view-pdf').hide();
                        }
                    })
                    .fail(function (xhr, status, error) {
                        console.error('DEBUG: AJAX ÉCHOUÉ');
                        console.error('  Status:', status);
                        console.error('  Error:', error);
                        console.error('  HTTP Code:', xhr.status);
                        console.error('  Response:', xhr.responseText);
                        $('#btn-view-pdf').hide();
                    });

                const modalEl = document.getElementById('validateModal');
                if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                    new window.bootstrap.Modal(modalEl).show();
                }
            });
        }, 'json');
    }

    // Initialisation au chargement du DOM
    $(document).ready(function () {
        loadFilters();

        $('#searchEmetteur, #searchDestinataire, #searchSousNature, #searchDateDebut, #searchDateFin').on('change', function () {
            fetchDocuments(1);
        });

        if (isAdminOrGest) {
            $('#searchStructure').on('change', function () {
                fetchDocuments(1);
            });
        }

        $('#btnReset').on('click', function () {
            $('#searchEmetteur, #searchDestinataire, #searchSousNature, #searchDateDebut, #searchDateFin').val('');
            if (isAdminOrGest) {
                $('#searchStructure').val('');
            }
            fetchDocuments(1);
        });

        $('#validateForm').on('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(this);
            // Ajouter le token CSRF FRAIS (lecture window.csrfConfig au moment du submit)
            const freshCsrfConfig = window.csrfConfig || {};
            if (!formData.has(freshCsrfConfig.tokenName || 'csrf_test_name')) {
                formData.append(freshCsrfConfig.tokenName || 'csrf_test_name', freshCsrfConfig.tokenHash || '');
            }

            $.ajax({
                url: buildUrl('archive/validate_document'),
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                dataType: 'json',
                success: function (res) {
                    if (res.status) {
                        const modalEl = document.getElementById('validateModal');
                        if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                            window.bootstrap.Modal.getInstance(modalEl)?.hide();
                        }
                        fetchDocuments(currentPage);
                    } else {
                        alert(res.message || 'Erreur lors de la validation');
                    }
                },
                error: function () {
                    alert('Erreur de communication avec le serveur');
                }
            });
        });

        fetchDocuments(1);
    });

    // Delegation pour pagination (fonctionne même après rechargement du tbody)
    $(document).on('click', '#paginationLinks .page-link', function (e) {
        e.preventDefault();
        const page = $(this).data('page');
        if (page && page !== currentPage) {
            fetchDocuments(page);
        }
    });

})();