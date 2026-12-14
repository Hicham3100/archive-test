<main class="page-content">
<div class="container-fluid mt-2">
    <!-- En-tête boîte -->
    <div class="card mb-2 shadow-sm">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0"><i class="bi bi-box-seam"></i> <?= html_escape($box->temp_code) ?></h5>
                <small class="text-light">
                    Fonds: <?= html_escape($box->estimated_fonds ?? 'Non défini') ?> |
                    Période: <?= html_escape($box->estimated_period ?? 'Non définie') ?> |
                    Créée le: <?= date('d/m/Y H:i', strtotime($box->created_at)) ?>
                </small>
            </div>
            <div>
                <span class="badge bg-<?= status_badge_class($box->status) ?> fs-6 px-3 py-2">
                    <?= status_label($box->status) ?>
                </span>
            </div>
        </div>
        <div class="card-body py-2">
            <div class="row g-2">
                <div class="col-md-3">
                    <div class="small text-muted">Documents totaux</div>
                    <div class="fw-bold fs-5"><?= $stats['total'] ?></div>
                </div>
                <div class="col-md-3">
                    <div class="small text-muted">Avec fichier</div>
                    <div class="fw-bold fs-5 text-info"><?= $stats['with_file'] ?></div>
                </div>
                <div class="col-md-3">
                    <div class="small text-muted">Migrés</div>
                    <div class="fw-bold fs-5 text-success"><?= $stats['linked'] ?></div>
                </div>
                <div class="col-md-3">
                    <div class="small text-muted">En attente</div>
                    <div class="fw-bold fs-5 text-warning"><?= $stats['pending'] ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Barre d'actions selon le statut -->
    <div class="card mb-2 shadow-sm">
        <div class="card-body py-2">
            <div class="btn-group btn-group-sm" role="group">
                <a href="<?= site_url('retro') ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Liste
                </a>

                <?php if ($box->status === 'en_attente' || $box->status === 'en_cours'): ?>
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addDocModal">
                        <i class="bi bi-plus"></i> Scanner document
                    </button>
                    <form action="<?= site_url('retro/close_scan/' . $box->id) ?>" method="post" class="d-inline ms-2">
                        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                        <button type="submit" class="btn btn-primary" onclick="return confirm('Fermer le scan ? Tous les documents doivent être ajoutés.')">
                            <i class="bi bi-check-circle"></i> Fin du scan
                        </button>
                    </form>
                <?php endif; ?>

                <?php if ($box->status === 'scanne'): ?>
                    <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#addDocModal">
                        <i class="bi bi-plus"></i> Ajouter document
                    </button>
                    <a href="<?= site_url('retro/classify/' . $box->id) ?>" class="btn btn-info ms-2">
                        <i class="bi bi-tag"></i> Classer
                    </a>
                    <form action="<?= site_url('retro/close_classement/' . $box->id) ?>" method="post" class="d-inline ms-2">
                        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                        <button type="submit" class="btn btn-primary" onclick="return confirm('Fermer le classement ? Tous les documents doivent être complétés.')">
                            <i class="bi bi-check-circle"></i> Fin du classement
                        </button>
                    </form>
                <?php endif; ?>

                <?php if ($box->status === 'classe'): ?>
                    <form action="<?= site_url('retro/validate_box/' . $box->id) ?>" method="post" class="d-inline ms-2">
                        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                        <button type="submit" class="btn btn-success" onclick="return confirm('Valider la boîte pour migration vers les archives finales ? Cette action est irréversible.')">
                            <i class="bi bi-archive"></i> Valider & Migrer
                        </button>
                    </form>
                <?php endif; ?>

                <?php if (in_array($box->status, ['en_attente', 'en_cours'])): ?>
                    <form action="<?= site_url('retro/delete_box/' . $box->id) ?>" method="post" class="d-inline ms-2">
                        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                        <button type="submit" class="btn btn-outline-danger" onclick="return confirm('Supprimer définitivement cette boîte et tous ses documents ?')">
                            <i class="bi bi-trash"></i> Supprimer
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Tableau des documents -->
    <div class="card shadow-sm">
        <div class="card-header bg-light">
            <h6 class="mb-0"><i class="bi bi-list-ul"></i> Documents de la boîte</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0" id="docsTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width:40px">#</th>
                            <th>Titre</th>
                            <th>Type</th>
                            <th>Nature / Sous-nature</th>
                            <th>Structure</th>
                            <th>Date</th>
                            <th>Émetteur / Destinataire</th>
                            <th style="width:80px">Fichier</th>
                            <th style="width:120px">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($documents)): ?>
                            <tr><td colspan="9" class="text-center text-muted py-4">Aucun document. Cliquez sur "Scanner document" pour commencer.</td></tr>
                        <?php else: ?>
                            <?php foreach ($documents as $i => $doc): ?>
                                <tr data-doc-id="<?= $doc->id ?>">
                                    <td><?= $i + 1 ?></td>
                                    <td><?= html_escape($doc->title) ?></td>
                                    <td><span class="badge bg-secondary"><?= html_escape($doc->doc_type ?? '-') ?></span></td>
                                    <td>
                                        <small><?= html_escape($doc->nature_document ?? '-') ?>
                                        <?php if ($doc->sous_nature): ?> / <?= html_escape($doc->sous_nature) ?><?php endif; ?></small>
                                    </td>
                                    <td><span class="badge bg-info"><?= html_escape($doc->structure_dam ?? '-') ?></span></td>
                                    <td><?= $doc->doc_date ? date('d/m/Y', strtotime($doc->doc_date)) : '-' ?></td>
                                    <td>
                                        <small><?= html_escape($doc->sender ?? '-') ?>
                                        <?php if ($doc->recipient): ?> → <?= html_escape($doc->recipient) ?><?php endif; ?></small>
                                    </td>
                                    <td>
                                        <?php if ($doc->file_path): ?>
                                            <a href="<?= site_url('documents/view_pdf_protected?file=' . urlencode($doc->file_path)) ?>" target="_blank" class="btn btn-sm btn-outline-primary" title="Voir">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Sans fichier</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary btn-edit" title="Modifier" onclick='editDoc(<?= json_encode($doc) ?>)'>
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-outline-danger btn-delete" title="Supprimer" onclick="deleteDoc(<?= $doc->id ?>)">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Historique d'audit -->
    <div class="card mt-2 shadow-sm">
        <div class="card-header bg-light">
            <h6 class="mb-0"><i class="bi bi-clock-history"></i> Historique d'audit</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Durée (s)</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($audit)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Aucune entrée</td></tr>
                        <?php else: ?>
                            <?php foreach ($audit as $log): ?>
                                <tr>
                                    <td><?= date('d/m/Y H:i:s', strtotime($log->created_at)) ?></td>
                                    <td><?= html_escape($log->user_id) ?></td>
                                    <td><span class="badge bg-secondary"><?= html_escape($log->action) ?></span></td>
                                    <td><?= $log->duration_seconds ? $log->duration_seconds . 's' : '-' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Datalists pour autocomplétion (conservées pour compatibilité) -->
<datalist id="docTypes">
    <?php foreach (['Lettre', 'Rapport', 'Procès-verbal', 'Note', 'Facture', 'Contrat', 'Décret', 'Arrêté', 'Circulaire', 'Autre'] as $t): ?>
        <option value="<?= $t ?>">
    <?php endforeach; ?>
</datalist>
<datalist id="natures">
    <?php foreach (['Administratif', 'Financier', 'Juridique', 'Ressources Humaines', 'Technique', 'Correspondance', 'Autre'] as $n): ?>
        <option value="<?= $n ?>">
    <?php endforeach; ?>
</datalist>
<datalist id="sousNatures">
    <?php foreach (['Entrant', 'Sortant', 'Interne', 'Externe', 'Confidentiel', 'Public', 'Autre'] as $s): ?>
        <option value="<?= $s ?>">
    <?php endforeach; ?>
</datalist>
<datalist id="structures">
    <?php foreach ($structures as $s): ?>
        <option value="<?= html_escape($s) ?>">
    <?php endforeach; ?>
</datalist>

<!-- Modal Scanner/Ajouter un document -->
<div class="modal fade" id="addDocModal" tabindex="-1" aria-labelledby="addDocModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="addDocModalLabel">
                    <i class="bi bi-file-earmark-plus"></i> <span id="modalTitle">Scanner / Ajouter un document</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <form id="docForm" enctype="multipart/form-data">
                    <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                    <input type="hidden" name="box_id" id="form_box_id" value="<?= $box->id ?>">
                    <input type="hidden" name="doc_id" id="form_doc_id" value="">

                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label small">Titre *</label>
                            <input type="text" name="title" id="form_title" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Type doc.</label>
                            <input type="text" name="doc_type" id="form_doc_type" class="form-control form-control-sm" list="docTypes">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Nature</label>
                            <select name="nature_document" id="form_nature" class="form-select form-select-sm">
                                <option value="">-- Choisir --</option>
                                <option value="Interne">Interne</option>
                                <option value="Externe">Externe</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Sous-nature</label>
                            <select name="sous_nature" id="form_sous_nature" class="form-select form-select-sm" disabled>
                                <option value="">-- Choisir --</option>
                                <option value="D.A.M">D.A.M</option>
                                <option value="D.I.D.A">D.I.D.A</option>
                                <option value="D.S.P.P">D.S.P.P</option>
                                <option value="D.R.I">D.R.I</option>
                                <option value="D.S.I.R.S">D.S.I.R.S</option>
                                <option value="D.G.S">D.G.S</option>
                                <option value="D.O.T">D.O.T</option>
                                <option value="D.E.G.P">D.E.G.P</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Date doc.</label>
                            <input type="date" name="doc_date" id="form_doc_date" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="row g-2 mt-1">
                        <div class="col-md-3">
                            <label class="form-label small">Structure DAM</label>
                            <select name="structure_dam" id="form_structure_dam" class="form-select form-select-sm" disabled>
                                <option value="">-- Choisir --</option>
                                <option value="Direction">Direction</option>
                                <option value="SRH">SRH</option>
                                <option value="SFC">SFC</option>
                                <option value="SMG">SMG</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Structure externe</label>
                            <input type="text" name="structure_externe" id="form_structure_externe" class="form-control form-control-sm" disabled>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Émetteur</label>
                            <input type="text" name="sender" id="form_sender" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Destinataire</label>
                            <input type="text" name="recipient" id="form_recipient" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="row g-2 mt-1">
                        <div class="col-md-4">
                            <label class="form-label small">Fichier (PDF/Image)</label>
                            <input type="file" name="file" id="form_file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.tiff">
                            <div id="currentFile" class="form-text"></div>
                        </div>
                        <div class="col-md-8 d-flex align-items-end">
                            <button type="submit" class="btn btn-sm btn-success me-2" id="btnSaveDoc"><i class="bi bi-save"></i> Enregistrer</button>
                            <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal"><i class="bi bi-x"></i> Annuler</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</main>

<script>
// Variables globales
let currentDocId = null;
let editMode = false;
let bsModal = null;

// Initialiser le modal Bootstrap
document.addEventListener('DOMContentLoaded', function() {
    const modalEl = document.getElementById('addDocModal');
    if (modalEl) {
        bsModal = new bootstrap.Modal(modalEl);

        // Réinitialiser le formulaire à la fermeture du modal
        modalEl.addEventListener('hidden.bs.modal', function() {
            resetForm();
        });
    }
});

function updateNatureFields(keep) {
    var nature = document.getElementById('form_nature').value;
    var sous = document.getElementById('form_sous_nature');
    var dam = document.getElementById('form_structure_dam');
    var ext = document.getElementById('form_structure_externe');
    sous.disabled = (nature !== 'Interne');
    if (sous.disabled && !keep) sous.value = '';
    ext.disabled = (nature !== 'Externe');
    if (ext.disabled && !keep) ext.value = '';
    var damOk = (nature === 'Interne' && sous.value === 'D.A.M');
    dam.disabled = !damOk;
    if (dam.disabled && !keep) dam.value = '';
}

function ensureOption(selectId, value) {
    if (!value) return;
    var select = document.getElementById(selectId);
    var exists = Array.from(select.options).some(function(opt) { return opt.value === value; });
    if (!exists) {
        var opt = document.createElement('option');
        opt.value = value;
        opt.textContent = value + ' (existant)';
        select.appendChild(opt);
    }
}

function resetForm() {
    editMode = false;
    currentDocId = null;
    document.getElementById('docForm').reset();
    document.getElementById('form_doc_id').value = '';
    document.getElementById('currentFile').textContent = '';
    document.getElementById('modalTitle').textContent = 'Scanner / Ajouter un document';
    document.getElementById('btnSaveDoc').innerHTML = '<i class="bi bi-save"></i> Enregistrer';
    updateNatureFields(false);
}

function showDocForm(doc = null) {
    editMode = !!doc;
    currentDocId = doc?.id || null;

    document.getElementById('modalTitle').textContent = editMode
        ? 'Modifier le document'
        : 'Scanner / Ajouter un document';
    document.getElementById('btnSaveDoc').innerHTML = editMode
        ? '<i class="bi bi-save"></i> Mettre à jour'
        : '<i class="bi bi-save"></i> Enregistrer';

    // Reset form
    document.getElementById('docForm').reset();
    document.getElementById('form_doc_id').value = editMode ? doc.id : '';
    document.getElementById('currentFile').textContent = '';

    if (editMode && doc) {
        document.getElementById('form_title').value = doc.title || '';
        document.getElementById('form_doc_type').value = doc.doc_type || '';

        ensureOption('form_nature', doc.nature_document);
        document.getElementById('form_nature').value = doc.nature_document || '';
        updateNatureFields(true);
        ensureOption('form_sous_nature', doc.sous_nature);
        document.getElementById('form_sous_nature').value = doc.sous_nature || '';
        updateNatureFields(true);
        ensureOption('form_structure_dam', doc.structure_dam);
        document.getElementById('form_structure_dam').value = doc.structure_dam || '';
        document.getElementById('form_structure_externe').value = doc.structure_externe || '';

        document.getElementById('form_doc_date').value = doc.doc_date || '';
        document.getElementById('form_sender').value = doc.sender || '';
        document.getElementById('form_recipient').value = doc.recipient || '';

        if (doc.file_path) {
            document.getElementById('currentFile').innerHTML =
                'Fichier actuel: <a href="<?= site_url('documents/view_pdf_protected?file=') ?>' + encodeURIComponent(doc.file_path) + '" target="_blank">' + doc.file_path.split('/').pop() + '</a>';
        }
    } else {
        // Mode ajout : état initial
        updateNatureFields(false);
    }

    // Ouvrir le modal Bootstrap
    if (bsModal) {
        bsModal.show();
    }
}

function editDoc(doc) {
    showDocForm(doc);
}

async function deleteDoc(docId) {
    if (!confirm('Supprimer ce document ?')) return;

    const formData = new FormData();
    formData.append('<?= $this->security->get_csrf_token_name() ?>', '<?= $this->security->get_csrf_hash() ?>');
    formData.append('doc_id', docId);

    try {
        const response = await fetch('<?= site_url('retro/delete_doc') ?>', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        if (result.status) {
            location.reload();
        } else {
            alert(result.message);
        }
    } catch (e) {
        alert('Erreur: ' + e.message);
    }
}

// Écouteurs pour mise à jour dynamique
document.addEventListener('DOMContentLoaded', function() {
    var formNature = document.getElementById('form_nature');
    var formSousNature = document.getElementById('form_sous_nature');
    if (formNature) {
        formNature.addEventListener('change', function() { updateNatureFields(false); });
    }
    if (formSousNature) {
        formSousNature.addEventListener('change', function() { updateNatureFields(false); });
    }
});

// Gestion du formulaire
document.getElementById('docForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    const url = editMode
        ? '<?= site_url('retro/update_doc') ?>'
        : '<?= site_url('retro/upload_doc') ?>';

    const btn = document.getElementById('btnSaveDoc');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> ...';

    try {
        const response = await fetch(url, {
            method: 'POST',
            body: formData
        });
        const result = await response.json();

        if (result.status) {
            // Fermer le modal Bootstrap
            if (bsModal) {
                bsModal.hide();
            }
            location.reload();
        } else {
            alert(result.message);
        }
    } catch (e) {
        alert('Erreur: ' + e.message);
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
});

// Raccourci clavier : Échap pour fermer le modal
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && bsModal && document.getElementById('addDocModal').classList.contains('show')) {
        bsModal.hide();
    }
});
</script>