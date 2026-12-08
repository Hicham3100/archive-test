/**
 * login.js - Validation formulaire connexion + modal mot de passe oublié
 * Chargé via csp_script_tag() avec nonce automatique
 * Bootstrap JS est chargé depuis CDN via csp_script_tag() dans la vue
 */
(function () {
    'use strict';

    // Validation basique du formulaire de connexion
    function initLoginForm() {
        const form = document.querySelector('form[action*="archive/auth"]');
        if (!form) return;

        form.addEventListener('submit', function (e) {
            const username = document.getElementById('username');
            const password = document.getElementById('password');

            if (username && password && (!username.value || !password.value)) {
                e.preventDefault();
                alert('Veuillez remplir tous les champs');
            }
        });

        // Focus automatique sur le champ username
        const usernameInput = document.getElementById('username');
        if (usernameInput) {
            usernameInput.focus();
        }
    }

    // Gestion du modal de mot de passe oublié
    function initForgotPasswordModal() {
        const forgotPasswordForm = document.getElementById('forgotPasswordForm');
        if (!forgotPasswordForm) return;

        forgotPasswordForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const emailInput = document.getElementById('recoveryEmail');
            const email = emailInput ? emailInput.value : '';

            if (!email) {
                alert('Veuillez entrer votre email ou nom d\'utilisateur');
                return;
            }

            // Simulation d'envoi (à remplacer par une vraie requête AJAX)
            alert('Un email de r\u00e9initialisation a \u00e9t\u00e9 envoy\u00e9 \u00e0 ' + email);

            const modalEl = document.getElementById('forgotPasswordModal');
            if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                const modal = window.bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();
            }
        });
    }

    // Initialisation au chargement du DOM
    document.addEventListener('DOMContentLoaded', function () {
        initLoginForm();
        initForgotPasswordModal();
    });

})();