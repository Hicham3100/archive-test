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