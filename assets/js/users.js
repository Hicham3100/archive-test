/**
 * users.js - Gestion du modal utilisateur (ajout/édition, grades, structures)
 * Chargé via csp_script_tag() avec nonce automatique
 */
(function () {
    'use strict';

    // Configuration injectée par la vue via csp_script_tag('', 'window.usersConfig = {...}')
    const config = window.usersConfig || {};
    const csrfConfig = window.csrfConfig || {};

    const siteUrl = config.siteUrl || csrfConfig.siteUrl || '';
    const baseUrl = config.baseUrl || csrfConfig.baseUrl || '';

    // Descriptions des grades pour l'aide contextuelle
    const gradeDescriptions = {
        'Administrateur': 'Acc\u00e8s complet : gestion des utilisateurs, administration, archives, personnel.',
        'Gestionnaire': 'Consultation + ajout/modification des archives. Pas d\'acc\u00e8s \u00e0 l\'administration.',
        'Utilisateur': 'Lecture seule : consultation des archives uniquement.'
    };

    // Helpers DOM
    function $(id) { return document.getElementById(id); }

    function setStructures(csvString) {
        document.querySelectorAll('.structure-cb').forEach(function (cb) { cb.checked = false; });
        if (!csvString) return;
        const parts = csvString.split(',').map(function (s) { return s.trim(); });
        parts.forEach(function (s) {
            const cb = document.getElementById('struct_' + s);
            if (cb) cb.checked = true;
        });
    }

    function buildUrl(endpoint) {
        return (siteUrl || baseUrl) + endpoint;
    }

    // Prépare le modal pour l'ajout d'un nouvel utilisateur
    window.prepareAdd = function () {
        $('userForm').action = buildUrl('users/add');
        $('original_username').value = '';
        $('lname').value = '';
        $('fname').value = '';
        $('username').value = '';
        $('password').value = '';
        $('grade').value = 'Gestionnaire';
        $('status').value = 'enabled';
        $('gradeHelp').textContent = gradeDescriptions['Gestionnaire'] || '';
        $('userModalLabel').textContent = 'Ajouter un utilisateur';
        setStructures('');
        const modalEl = $('userModal');
        if (modalEl && window.bootstrap && window.bootstrap.Modal) {
            new window.bootstrap.Modal(modalEl).show();
        }
    };

    // Prépare le modal pour l'édition d'un utilisateur existant
    window.editUser = function (username) {
        fetch(buildUrl('users/get_details/') + encodeURIComponent(username), { credentials: 'same-origin' })
            .then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function (u) {
                if (!u || u.status === 'error') {
                    alert('Impossible de charger les donn\u00e9es de cet utilisateur.');
                    return;
                }
                $('userForm').action = buildUrl('users/edit');
                $('original_username').value = u.username;
                $('lname').value = u.lname || '';
                $('fname').value = u.fname || '';
                $('username').value = u.username || '';
                $('grade').value = u.grade || 'Utilisateur';
                $('status').value = u.status || 'enabled';
                $('password').value = '';
                $('gradeHelp').textContent = gradeDescriptions[u.grade] || '';
                $('userModalLabel').textContent = 'Modifier : ' + u.username;
                setStructures(u.structures);
                const modalEl = $('userModal');
                if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                    new window.bootstrap.Modal(modalEl).show();
                }
            })
            .catch(function () {
                alert('Impossible de charger les donnees de cet utilisateur.');
            });
    };

    // Cocher / Décocher toutes les structures
    window.toggleAllStructures = function (state) {
        document.querySelectorAll('.structure-cb').forEach(function (cb) { cb.checked = state; });
    };

    // Initialisation au chargement du DOM
    document.addEventListener('DOMContentLoaded', function () {
        // Aide contextuelle grade
        const gradeSelect = $('grade');
        const gradeHelp = $('gradeHelp');
        if (gradeSelect && gradeHelp) {
            gradeSelect.addEventListener('change', function () {
                gradeHelp.textContent = gradeDescriptions[this.value] || '';
            });
            // Initialiser au chargement
            gradeHelp.textContent = gradeDescriptions[gradeSelect.value] || '';
        }
    });

})();