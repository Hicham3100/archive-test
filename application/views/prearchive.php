<main class="page-content">
<div class="container-fluid mt-2">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h4 class="mb-0">📄 Pré-archives</h4>
        <?php if ($this->session->userdata('role') == 1): ?>
        <a href="<?= site_url('archive/export_prearchives_csv') ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-download"></i> CSV</a>
        <?php endif; ?>
    </div>

    <!-- Filtres compacts -->
    <div class="row g-1 mb-2">
        <div class="col-md-3 col-6"><select id="searchEmetteur" class="form-select form-select-sm"><option value="">Émetteur</option></select></div>
        <div class="col-md-3 col-6"><select id="searchDestinataire" class="form-select form-select-sm"><option value="">Destinataire</option></select></div>
        <div class="col-md-3 col-6"><select id="searchSousNature" class="form-select form-select-sm"><option value="">Sous-nature</option></select></div>
        <?php
            $role = $this->session->userdata('role');
            $grade = $this->session->userdata('grade');
            // GRADES-01 : Admin + Gestionnaire (inclut alias legacy 'Directeur')
            $is_admin_or_gest = ((int)$role === 1) || ((int)$role === 2 && in_array($grade, ['Gestionnaire', 'Directeur'], true));
        ?>
        <?php if ($is_admin_or_gest): ?>
        <div class="col-md-3 col-6"><select id="searchStructure" class="form-select form-select-sm"><option value="">Structure</option></select></div>
        <?php endif; ?>
    </div>
    <div class="row g-1 mb-2">
        <div class="col-md-2 col-6"><input type="date" id="searchDateDebut" class="form-control form-control-sm" placeholder="Date début"></div>
        <div class="col-md-2 col-6"><input type="date" id="searchDateFin" class="form-control form-control-sm" placeholder="Date fin"></div>
        <div class="col-md-2 col-6"><button id="btnReset" class="btn btn-sm btn-outline-secondary w-100">Réinitialiser</button></div>
    </div>

    <div id="resultCount" class="small text-muted mb-1"></div>

    <div class="table-responsive">
        <table class="table table-sm table-striped table-bordered">
            <thead class="table-dark">
                <tr><th>N° boîte</th><th>Émetteur</th><th>Destinataire</th><th>Nature</th><th>Sous-nature</th><th>Structure</th><th>Référence</th><th>Date</th><th>Type</th><th>Créé par</th><th>Validation</th></tr>
            </thead>
            <tbody id="documentsBody"><tr><td colspan="11" class="text-center text-muted py-3">Chargement...</td></tr></tbody>
        </table>
    </div>
    <nav><ul id="paginationLinks" class="pagination pagination-sm justify-content-center"></ul></nav>
</div>

<!-- Modal validation -->
<div class="modal fade" id="validateModal" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form id="validateForm">
                <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                <div class="modal-header bg-success text-white">
                    <h6 class="modal-title">Finaliser la validation</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="document_id" id="document_id">

                    <div class="mb-2">
                        <label class="form-label small">Numéro de boîte *</label>
                        <input type="text" name="numero_boite" id="modal_numero_boite" class="form-control form-control-sm" required>
                    </div>

                    <div class="alert alert-info alert-sm mb-2">
                        <i class="bi bi-info-circle"></i> Le fichier existant sera copié vers l'archive. Vérifiez le PDF ci-dessous.
                    </div>

                    <div class="d-grid gap-2">
                        <a href="#" id="btn-view-pdf" target="_blank" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-file-pdf"></i> Consulter le PDF
                        </a>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-sm btn-success w-100">Confirmer la validation</button>
                </div>
            </form>
        </div>
    </div>
</div>
</main>

<?php
// Configuration pour le JS externalisé (nonce auto via csp_script_tag)
$prearchiveConfig = [
    'siteUrl' => site_url(),
    'baseUrl' => base_url(),
    'userRole' => $this->session->userdata('role'),
    'userGrade' => $this->session->userdata('grade'),
    'isAdminOrGest' => $is_admin_or_gest,
    'canValidate' => ($this->session->userdata('role') == 1 || in_array($this->session->userdata('grade'), ['Gestionnaire', 'Directeur'])),
];
?>

<?= csp_script_tag(base_url('assets/js/vendor/jquery.min.js'), '', ['integrity' => 'sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs']) ?>
<?= csp_script_tag('', 'window.prearchiveConfig = ' . json_encode($prearchiveConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';') ?>
<?= csp_script_tag(base_url('assets/js/prearchive.js')) ?>