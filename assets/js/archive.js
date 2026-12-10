/**
 * archive.js - Gestion du formulaire d'enregistrement d'archive (modal)
 * Chargé via csp_script_tag() avec nonce automatique
 */
(function () {
    'use strict';

    // Cache des options de structure pour restauration
    let allStructureOptions = [];

    // Initialisation au chargement du DOM
    document.addEventListener('DOMContentLoaded', function () {
        const structureSelect = document.getElementById('structure_dam');
        if (structureSelect) {
            for (let i = 0; i < structureSelect.options.length; i++) {
                allStructureOptions.push({
                    value: structureSelect.options[i].value,
                    text: structureSelect.options[i].text
                });
            }
        }

        // S'assurer que le modal est initialisé correctement
        const modalEl = document.getElementById('documentModal');
        if (modalEl) {
            modalEl.addEventListener('shown.bs.modal', function () {
                // Réinitialiser les champs quand le modal s'ouvre
                if (document.getElementById('nature_document')) {
                    document.getElementById('nature_document').value = '';
                }
                // Appeler toggleDAM avec l'état initial
                resetSousNatureOptions();
                resetStructureOptions();
            });
        }
    });

    // Exposition des fonctions au scope global (appelées via onchange inline dans le HTML)
    window.toggleDAM = function () {
        const nature = document.getElementById('nature_document').value;
        const sousNature = document.getElementById('sous_nature');
        const structureDAM = document.getElementById('structure_dam');
        const structureExterne = document.getElementById('structure_externe');

        if (nature === 'Interne') {
            // Reset et activer le dropdown Sous-nature
            resetSousNatureOptions();
            sousNature.disabled = false;
            structureExterne.disabled = true;
            structureExterne.value = '';
            structureDAM.disabled = true;
            structureDAM.value = '';
        } else if (nature === 'Externe') {
            sousNature.disabled = true;
            resetSousNatureOptions();
            structureDAM.disabled = true;
            structureDAM.value = '';
            structureExterne.disabled = false;
        } else {
            sousNature.disabled = true;
            resetSousNatureOptions();
            structureDAM.disabled = true;
            structureDAM.value = '';
            structureExterne.disabled = true;
            structureExterne.value = '';
        }
        resetStructureOptions();
    };

    window.toggleStructureDAM = function () {
        const sousNature = document.getElementById('sous_nature').value;
        const structureDAM = document.getElementById('structure_dam');

        if (sousNature === 'D.A.M') {
            structureDAM.disabled = false;
            const allowedValues = ['Direction', 'SRH', 'SFC', 'SMG'];

            structureDAM.innerHTML = '';
            const emptyOpt = document.createElement('option');
            emptyOpt.value = '';
            emptyOpt.text = '-- Choisir --';
            structureDAM.appendChild(emptyOpt);

            allStructureOptions.forEach(function (opt) {
                if (allowedValues.indexOf(opt.value) !== -1) {
                    const option = document.createElement('option');
                    option.value = opt.value;
                    option.text = opt.text;
                    structureDAM.appendChild(option);
                }
            });
        } else {
            structureDAM.disabled = true;
            structureDAM.value = '';
            resetStructureOptions();
        }
        // Toujours réinitialiser les options structure quand sous_nature change
        resetStructureOptions();
    };

    function resetSousNatureOptions() {
        const sousNature = document.getElementById('sous_nature');
        if (!sousNature) return;
        // Ne pas effacer les options - elles sont déjà dans le HTML
        // Juste réinitialiser la valeur si le dropdown est désactivé
        if (sousNature.disabled) {
            sousNature.value = '';
        }
    }

    function resetStructureOptions() {
        const structureDAM = document.getElementById('structure_dam');
        if (!structureDAM) return;
        structureDAM.innerHTML = '';
        const emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        emptyOpt.text = '-- Choisir --';
        structureDAM.appendChild(emptyOpt);
        allStructureOptions.forEach(function (opt) {
            if (opt.value !== '') {
                const option = document.createElement('option');
                option.value = opt.value;
                option.text = opt.text;
                structureDAM.appendChild(option);
            }
        });
    }

})();