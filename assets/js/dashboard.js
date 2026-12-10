/**
 * dashboard.js - Initialisation des graphiques Chart.js pour le tableau de bord
 * Chargé via csp_script_tag() avec nonce automatique
 * Chart.js est chargé depuis CDN via csp_script_tag() dans la vue
 */
(function () {
    'use strict';

    // Configuration injectée par la vue via csp_script_tag('', 'window.dashboardConfig = {...}')
    const config = window.dashboardConfig || {};

    const evolutionData = config.evolutionDocs || [];
    const repartitionData = config.repartitionStructure || [];

    function initCharts() {
        // Graphique évolution mensuelle
        const evoCtx = document.getElementById('evolutionChart')?.getContext('2d');
        if (evoCtx && window.Chart) {
            new window.Chart(evoCtx, {
                type: 'line',
                data: {
                    labels: evolutionData.map(function (i) { return i.mois; }),
                    datasets: [{
                        label: 'Documents',
                        data: evolutionData.map(function (i) { return i.total; }),
                        borderColor: '#0d6efd',
                        backgroundColor: 'rgba(13,110,253,0.1)',
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { position: 'top' }
                    }
                }
            });
        }

        // Graphique répartition par structure
        const structCtx = document.getElementById('structureChart')?.getContext('2d');
        if (structCtx && window.Chart) {
            const bgColors = ['#0d6efd', '#198754', '#ffc107', '#dc3545', '#6f42c1', '#fd7e14', '#20c997'];
            new window.Chart(structCtx, {
                type: 'pie',
                data: {
                    labels: repartitionData.map(function (i) { return i.structure_dam || 'Non d\u00e9fini'; }),
                    datasets: [{
                        data: repartitionData.map(function (i) { return i.total; }),
                        backgroundColor: bgColors
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: { boxWidth: 10, font: { size: 10 } }
                        }
                    }
                }
            });
        }
    }

    // Initialisation au chargement du DOM
    document.addEventListener('DOMContentLoaded', initCharts);

})();