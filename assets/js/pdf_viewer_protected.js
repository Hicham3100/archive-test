/**
 * pdf_viewer_protected.js - Visionneuse PDF sécurisée (pdf.js)
 * Chargé via csp_script_tag() avec nonce automatique
 * pdf.js est chargé depuis CDN via csp_script_tag() dans la vue
 */
(function () {
    'use strict';

    // Configuration injectée par la vue via csp_script_tag('', 'window.pdfViewerConfig = {...}')
    const config = window.pdfViewerConfig || {};

    const pdfUrl = config.pdfUrl || '';
    const workerSrc = config.workerSrc || new URL('vendor/pdfjs/pdf.worker.min.js', document.currentScript ? document.currentScript.src : location.href).href;

    // Bloquer les actions courantes (clic droit, raccourcis clavier, glisser-déposer)
    function initProtection() {
        document.addEventListener('contextmenu', function (e) {
            e.preventDefault();
            return false;
        });

        // Bloquer glisser-déposer (empêche de glisser le PDF vers le bureau)
        document.addEventListener('dragstart', function (e) {
            e.preventDefault();
            return false;
        });
        document.addEventListener('drop', function (e) {
            e.preventDefault();
            return false;
        });

        document.addEventListener('keydown', function (e) {
            const isCtrl = e.ctrlKey || e.metaKey; // Support Mac (Cmd)
            const isShift = e.shiftKey;
            const key = e.key.toLowerCase();

            // Ctrl/Cmd+S (enregistrer), Ctrl/Cmd+P (imprimer), Ctrl/Cmd+U (source)
            if (isCtrl && (key === 's' || key === 'p' || key === 'u')) {
                e.preventDefault();
                alert("L'impression et le t\u00e9l\u00e9chargement ne sont pas autoris\u00e9s.");
                return false;
            }
            // F12 (devtools)
            if (e.key === 'F12') {
                e.preventDefault();
                alert("L'outil de d\u00e9veloppement est d\u00e9sactiv\u00e9.");
                return false;
            }
            // Ctrl/Cmd+Shift+I, C, J (inspecteur / console)
            if (isCtrl && isShift && (key === 'i' || key === 'c' || key === 'j')) {
                e.preventDefault();
                return false;
            }
            // Ctrl/Cmd+A (sélectionner tout)
            if (isCtrl && key === 'a') {
                e.preventDefault();
                return false;
            }
        });

        // Désactiver le menu contextuel sur les canvas PDF
        document.addEventListener('contextmenu', function (e) {
            if (e.target.tagName === 'CANVAS') {
                e.preventDefault();
                return false;
            }
        }, true);
    }

    // Charger et afficher le PDF via pdf.js
    function loadPdf() {
        if (!pdfUrl) {
            const container = document.getElementById('pdf-container');
            if (container) {
                container.innerHTML = '<p style="color:red; padding:20px;">Erreur : URL PDF manquante.</p>';
            }
            return;
        }

        if (typeof pdfjsLib !== 'undefined') {
            pdfjsLib.GlobalWorkerOptions.workerSrc = workerSrc;
        }

        const container = document.getElementById('pdf-container');
        if (!container) return;

        // Afficher indicateur de chargement
        container.innerHTML = '<p>Chargement du document...</p>';

        if (typeof pdfjsLib === 'undefined') {
            container.innerHTML = '<p style="color:red; padding:20px;">Erreur : pdf.js non charg\u00e9.</p>';
            return;
        }

        pdfjsLib.getDocument(pdfUrl).promise
            .then(function (pdf) {
                container.innerHTML = '';
                const pageCount = pdf.numPages;

                for (let i = 1; i <= pageCount; i++) {
                    pdf.getPage(i).then(function (page) {
                        const scale = 1.2;
                        const viewport = page.getViewport({ scale: scale });
                        const canvas = document.createElement('canvas');
                        canvas.width = viewport.width;
                        canvas.height = viewport.height;
                        const pageDiv = document.createElement('div');
                        const pageLabel = document.createElement('p');
                        pageLabel.className = 'page-number';
                        pageLabel.textContent = 'Page ' + i + ' / ' + pageCount;
                        pageDiv.appendChild(canvas);
                        pageDiv.appendChild(pageLabel);
                        container.appendChild(pageDiv);

                        const ctx = canvas.getContext('2d');
                        page.render({ canvasContext: ctx, viewport: viewport });
                    }).catch(function (error) {
                        console.error('Erreur lors du rendu de la page:', error);
                    });
                }
            })
            .catch(function (error) {
                container.innerHTML = '<p style="color:red; padding:20px;">Erreur de chargement: ' + error + '</p>';
                console.error('Erreur de chargement du PDF:', error);
            });
    }

    // Initialisation au chargement du DOM
    document.addEventListener('DOMContentLoaded', function () {
        initProtection();
        loadPdf();
    });

})();