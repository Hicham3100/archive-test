<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Consultation sécurisée du document PDF</title>
    <?= csp_link_tag(base_url('assets/css/vendor/bootstrap.min.css')) ?>
    <?= csp_script_tag(base_url('assets/js/vendor/pdfjs/pdf.min.js'), '', ['integrity' => 'sha384-/1qUCSGwTur9vjf/z9lmu/eCUYbpOTgSjmpbMQZ1/CtX2v/WcAIKqRv+U1DUCG6e']) ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }
        body {
            background-color: #f8f9fa;
            font-family: Arial, sans-serif;
            display: flex;
            flex-direction: column;
            height: 100vh;
        }
        .toolbar {
            background-color: #323639;
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
            z-index: 1000;
        }
        .toolbar button {
            background-color: #4a4d51;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            margin-left: 10px;
        }
        .toolbar button:hover {
            background-color: #5a5d61;
        }
        #pdf-container {
            flex: 1;
            overflow: auto;
            background-color: #f8f9fa;
            padding: 20px;
            position: relative;
        }
        /* Watermark dynamique anti-copie */
        #pdf-container::before {
            content: "<?= html_escape($this->session->userdata('username')) ?> - <?= $_SERVER['REMOTE_ADDR'] ?? 'IP' ?> - <?= date('Y-m-d H:i') ?>";
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-25deg);
            font-size: 36px;
            color: rgba(220, 53, 69, 0.12);
            pointer-events: none;
            z-index: 9999;
            white-space: nowrap;
            font-weight: bold;
        }
        canvas {
            display: block;
            margin: 10px auto;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }
        .page-number {
            color: #6c757d;
            margin: 10px 0;
            font-size: 14px;
            text-align: center;
        }
        .user-info {
            background-color: #e9ecef;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 5px;
        }
        .user-info h5 {
            margin-bottom: 5px;
            color: #212529;
        }
        .alert {
            margin-bottom: 15px;
            padding: 10px;
            border-radius: 5px;
        }
        .alert-info {
            background-color: #d1ecf1;
            border-color: #bee5eb;
        }
        .alert-warning {
            background-color: #fff3cd;
            border-color: #ffeeba;
        }

        /* PROTECTION IMPRESSION - Masquer tout contenu à l'impression */
        @media print {
            body, .toolbar, .user-info, .alert, #pdf-container, canvas {
                display: none !important;
                visibility: hidden !important;
            }
            body::after {
                content: "⛔ Ce document est protégé - Impression strictement interdite";
                display: block !important;
                visibility: visible !important;
                text-align: center;
                padding: 100px;
                font-size: 24px;
                color: #dc3545;
                font-weight: bold;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="user-info">
            <h5>Consultation en cours</h5>
            <p>Utilisateur: <?= html_escape($this->session->userdata('username')) ?></p>
            <p>IP: <?= $_SERVER['REMOTE_ADDR'] ?? 'Non disponible' ?></p>
            <p>Date: <?= date('d/m/Y H:i:s') ?></p>
        </div>

        <div class="alert alert-info">
            <strong>Attention:</strong> Ce document est protégé. Toute tentative de téléchargement ou d'impression sera tracée.
        </div>

        <div class="toolbar">
            <h3>🔒 Consultation sécurisée</h3>
            <button onclick="window.close()">Fermer</button>
        </div>

        <div id="pdf-container">
            <p>Chargement du document...</p>
        </div>

        <div class="alert alert-warning">
            <strong>Remarque:</strong> Les actions de consultation sont enregistrées dans le journal des activités.
        </div>
    </div>


<?php
// Configuration pour le JS externalisé (nonce auto via csp_script_tag)
$pdfViewerConfig = [
    'pdfUrl' => $pdf_url ?? '',
    'workerSrc' => base_url('assets/js/vendor/pdfjs/pdf.worker.min.js'),
];
?>

<?= csp_script_tag('', 'window.pdfViewerConfig = ' . json_encode($pdfViewerConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';') ?>
<?= csp_script_tag(base_url('assets/js/pdf_viewer_protected.js')) ?>
</body>
</html>