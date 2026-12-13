<main class="page-content">
<div class="container-fluid mt-2">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h4 class="mb-0">📦 Stock Antérieur (Rétro-conversion)</h4>
        <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#createBoxModal">
            <i class="bi bi-plus-circle"></i> Nouvelle boîte
        </button>
    </div>

    <!-- Filtres -->
    <div class="row g-1 mb-2">
        <div class="col-md-3">
            <select id="statusFilter" class="form-select form-select-sm" onchange="applyFilter()">
                <option value="">Tous les statuts</option>
                <option value="en_attente" <?= $status_filter === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                <option value="en_cours" <?= $status_filter === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                <option value="scanne" <?= $status_filter === 'scanne' ? 'selected' : '' ?>>Scannée</option>
                <option value="classe" <?= $status_filter === 'classe' ? 'selected' : '' ?>>Classée</option>
                <option value="valide" <?= $status_filter === 'valide' ? 'selected' : '' ?>>Validée</option>
                <option value="reconditionne" <?= $status_filter === 'reconditionne' ? 'selected' : '' ?>>Reconditionnée</option>
            </select>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-striped table-bordered" id="retroTable">
            <thead class="table-dark">
                <tr>
                    <th>Code</th>
                    <th>Fonds estimé</th>
                    <th>Période</th>
                    <th>Statut</th>
                    <th>Documents</th>
                    <th>Avec fichiers</th>
                    <th>Migrés</th>
                    <th>Créée le</th>
                    <th>Créée par</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($boxes)): ?>
                    <tr><td colspan="10" class="text-center text-muted py-3">Aucune boîte temporaire</td></tr>
                <?php else: ?>
                    <?php foreach ($boxes as $box): ?>
                        <tr>
                            <td><strong><?= html_escape($box->temp_code) ?></strong></td>
                            <td><?= html_escape($box->estimated_fonds ?? '-') ?></td>
                            <td><?= html_escape($box->estimated_period ?? '-') ?></td>
                            <td><?= status_badge($box->status) ?></td>
                            <td><span class="badge bg-secondary"><?= $box->stats['total'] ?></span></td>
                            <td><span class="badge bg-info"><?= $box->stats['with_file'] ?></span></td>
                            <td><span class="badge bg-success"><?= $box->stats['linked'] ?></span></td>
                            <td><?= date('d/m/Y H:i', strtotime($box->created_at)) ?></td>
                            <td><?= html_escape($box->scanned_by ?? '-') ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= site_url('retro/open_box/' . $box->id) ?>" class="btn btn-outline-primary" title="Ouvrir">
                                        <i class="bi bi-box"></i>
                                    </a>
                                    <?php if (in_array($box->status, ['en_attente', 'en_cours'])): ?>
                                        <button class="btn btn-outline-danger" onclick="deleteBox(<?= $box->id ?>, '<?= html_escape($box->temp_code) ?>')" title="Supprimer">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Création Boîte -->
<div class="modal fade" id="createBoxModal" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="<?= site_url('retro/create_box') ?>" method="post">
                <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                <div class="modal-header bg-success text-white">
                    <h6 class="modal-title">Nouvelle boîte temporaire</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label small">Code temporaire *</label>
                        <input type="text" name="temp_code" class="form-control form-control-sm" required placeholder="Ex: Boîte 145, Lot RH-1995, etc.">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Fonds estimé</label>
                        <input type="text" name="estimated_fonds" class="form-control form-control-sm" placeholder="Ex: Direction RH, Service Comptabilité...">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Période estimée</label>
                        <input type="text" name="estimated_period" class="form-control form-control-sm" placeholder="Ex: 1990-2000, 2010...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-sm btn-success">Créer</button>
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Annuler</button>
                </div>
            </form>
        </div>
    </div>
</div>
</main>

<script>
function applyFilter() {
    const status = document.getElementById('statusFilter').value;
    const url = new URL(window.location.href);
    if (status) {
        url.searchParams.set('status', status);
    } else {
        url.searchParams.delete('status');
    }
    window.location.href = url.toString();
}

function deleteBox(id, code) {
    if (!confirm(`Supprimer la boîte "${code}" ? Cette action est irréversible.`)) return;
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '<?= site_url('retro/delete_box/') ?>' + id;
    form.innerHTML = '<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">';
    document.body.appendChild(form);
    form.submit();
}
</script>