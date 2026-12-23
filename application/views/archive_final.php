<main class="page-content">
<div class="container-fluid mt-2">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h4 class="mb-0">📦 Archives finales</h4>
        <?php if ($this->session->userdata('role') == 1): ?>
        <a href="<?= site_url('archive/export_archives_csv') ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-download"></i> CSV</a>
        <?php endif; ?>
    </div>

    <div class="row g-1 mb-2">
        <div class="col-md-2 col-6"><select id="searchnumeroboite" class="form-select form-select-sm"><option value="">N° boîte</option></select></div>
        <div class="col-md-2 col-6"><select id="searchEmetteur" class="form-select form-select-sm"><option value="">Émetteur</option></select></div>
        <div class="col-md-2 col-6"><select id="searchDestinataire" class="form-select form-select-sm"><option value="">Destinataire</option></select></div>
        <div class="col-md-2 col-6"><select id="searchSousNature" class="form-select form-select-sm"><option value="">Sous-nature</option></select></div>
        <?php
            $role = $this->session->userdata('role');
            $grade = $this->session->userdata('grade');
            // GRADES-01 : Admin + Gestionnaire (inclut alias legacy 'Directeur')
            $is_admin_or_gest = ((int)$role === 1) || ((int)$role === 2 && in_array($grade, ['Gestionnaire', 'Directeur'], true));
        ?>
        <?php if ($is_admin_or_gest): ?>
        <div class="col-md-2 col-6"><select id="searchStructure" class="form-select form-select-sm"><option value="">Structure</option></select></div>
        <?php endif; ?>
        <div class="col-md-2 col-6"><input type="text" id="searchMotCle" class="form-control form-control-sm" placeholder="Recherche"></div>
    </div>
    <div class="row g-1 mb-2">
        <div class="col-md-2 col-6"><input type="date" id="searchDateDebut" class="form-control form-control-sm"></div>
        <div class="col-md-2 col-6"><input type="date" id="searchDateFin" class="form-control form-control-sm"></div>
        <div class="col-md-2 col-6"><button id="btnReset" class="btn btn-sm btn-outline-secondary w-100">Réinitialiser</button></div>
    </div>

    <div id="resultCount" class="small text-muted mb-1"></div>
    <div class="table-responsive">
        <table class="table table-sm table-striped table-bordered">
            <thead class="table-dark"><tr><th>N° boîte</th><th>Émetteur</th><th>Destinataire</th><th>Nature</th><th>Sous-nature</th><th>Référence</th><th>Date</th><th>Fichier</th></tr></thead>
            <tbody id="documentsBody"><tr><td colspan="8" class="text-center">Chargement...</td></tr></tbody>
        </table>
    </div>
    <nav><ul id="paginationLinks" class="pagination pagination-sm justify-content-center"></ul></nav>
</div>

<!-- Modal aperçu fichier (reprise de personnel_list_static.php) -->
<style>
    .pv-wrap { max-height: 75vh; overflow: auto; position: relative; background: #f8f9fa; padding: 10px; }
    .pv-wrap canvas { display: block; margin: 10px auto; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2); }
    .pv-page-label { color: #6c757d; margin: 10px 0; font-size: 14px; text-align: center; }
    #filePreviewModal { user-select: none; -webkit-user-select: none; }
    .pv-wm { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-25deg); font-size: 32px; font-weight: bold; color: rgba(220, 53, 69, 0.15); pointer-events: none; white-space: nowrap; z-index: 20; }
    @media print { #filePreviewModal { display: none !important; } }
</style>
<div class="modal fade" id="filePreviewModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="filePreviewTitle">Aperçu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="filePreviewContainer" class="pv-wrap"></div>
                <div class="pv-wm"><?= html_escape($this->session->userdata('username')) ?> - <?= $_SERVER['REMOTE_ADDR'] ?? '' ?> - <?= date('d/m/Y H:i') ?></div>
                <img id="filePreviewImg" src="" alt="" style="display: none; max-width: 100%; max-height: 75vh;">
            </div>
            <div class="modal-footer">
                <?php $is_admin = ($this->session->userdata('role') == 1); ?>
                <?php if ($is_admin): ?>
                <a id="fileDownloadBtn" href="#" class="btn btn-sm btn-success" target="_blank"><i class="bi bi-download"></i> Télécharger</a>
                <?php endif; ?>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

</main>

<?php
// Configuration pour le JS externalisé (nonce auto via csp_script_tag)
$archiveFinalConfig = [
    'siteUrl' => site_url(),
    'baseUrl' => base_url(),
    'isAdminOrGest' => $is_admin_or_gest,
    'isAdmin' => ($this->session->userdata('role') == 1),
];

// Configuration CSRF (variables lues par csrf.js / archive_final.js) — reproduit prearchive.php
$csrfConfig = [
    'tokenName' => $this->security->get_csrf_token_name(),
    'hash'      => $this->security->get_csrf_hash(),
    'siteUrl'   => site_url(),
    'baseUrl'   => base_url(),
];
?>

<?php
// jQuery chargé ici (avant archive_final.js) ; footer.php recharge la même version avec SRI
// (jQuery UMD : re-exécution inoffensive, aucune double instance)
?>
<?= csp_script_tag(base_url('assets/js/vendor/jquery.min.js'), '', ['integrity' => 'sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs']) ?>
<?= csp_script_tag('', 'window.csrfConfig = { tokenName: "' . $csrfConfig['tokenName'] . '", hash: "' . $csrfConfig['hash'] . '", siteUrl: "' . $csrfConfig['siteUrl'] . '", baseUrl: "' . $csrfConfig['baseUrl'] . '" };') ?>
<?= csp_script_tag(base_url('assets/js/vendor/pdfjs/pdf.min.js'), '', ['integrity' => 'sha384-/1qUCSGwTur9vjf/z9lmu/eCUYbpOTgSjmpbMQZ1/CtX2v/WcAIKqRv+U1DUCG6e']) ?>
<?= csp_script_tag('', 'window.archiveFinalConfig = ' . json_encode($archiveFinalConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';') ?>
<?= csp_script_tag(base_url('assets/js/archive_final.js')) ?>