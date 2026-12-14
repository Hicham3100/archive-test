<div class="container-fluid py-3">
    <h4 class="mb-3">Recherche avancée</h4>

    <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= html_escape($this->session->flashdata('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form method="get" action="<?= site_url('global_search/index') ?>" class="card border-0 shadow-sm p-3 mb-3">
        <div class="row g-2">
            <!-- Mot-clé -->
            <div class="col-md-4">
                <label class="form-label small">Mot-clé</label>
                <input type="text" name="term" value="<?= html_escape($term ?? '') ?>" class="form-control form-control-sm" placeholder="N° boîte, référence, émetteur, destinataire, description">
            </div>

            <!-- Source -->
            <div class="col-md-2">
                <label class="form-label small">Source</label>
                <select name="source" id="form_source" class="form-select form-select-sm">
                    <option value="archives" <?= ($source === 'archives' ? 'selected' : '') ?>>Archives finales</option>
                    <option value="prearchives" <?= ($source === 'prearchives' ? 'selected' : '') ?>>Pré-archives</option>
                    <option value="all" <?= ($source === 'all' ? 'selected' : '') ?>>Toutes (si autorisé)</option>
                </select>
            </div>

            <!-- Date début -->
            <div class="col-md-2">
                <label class="form-label small">Date début</label>
                <input type="date" name="date_start" value="<?= html_escape($filters['date_start'] ?? '') ?>" class="form-control form-control-sm">
            </div>

            <!-- Date fin -->
            <div class="col-md-2">
                <label class="form-label small">Date fin</label>
                <input type="date" name="date_end" value="<?= html_escape($filters['date_end'] ?? '') ?>" class="form-control form-control-sm">
            </div>

            <!-- Type de document -->
            <div class="col-md-2">
                <label class="form-label small">Type de document</label>
                <input type="text" name="type_document" value="<?= html_escape($filters['type_document'] ?? '') ?>" class="form-control form-control-sm" placeholder="Lettre, Rapport, etc.">
            </div>

            <!-- Nature -->
            <div class="col-md-2">
                <label class="form-label small">Nature</label>
                <select name="nature_document" id="form_nature" class="form-select form-select-sm">
                    <option value="">-- Choisir --</option>
                    <option value="Interne" <?= (($filters['nature_document'] ?? '') === 'Interne' ? 'selected' : '') ?>>Interne</option>
                    <option value="Externe" <?= (($filters['nature_document'] ?? '') === 'Externe' ? 'selected' : '') ?>>Externe</option>
                </select>
            </div>

            <!-- Sous-nature -->
            <div class="col-md-2">
                <label class="form-label small">Sous-nature</label>
                <select name="sous_nature" id="form_sous_nature" class="form-select form-select-sm" disabled>
                    <option value="">-- Choisir --</option>
                    <option value="D.A.M" <?= (($filters['sous_nature'] ?? '') === 'D.A.M' ? 'selected' : '') ?>>D.A.M</option>
                    <option value="D.I.D.A" <?= (($filters['sous_nature'] ?? '') === 'D.I.D.A' ? 'selected' : '') ?>>D.I.D.A</option>
                    <option value="D.S.P.P" <?= (($filters['sous_nature'] ?? '') === 'D.S.P.P' ? 'selected' : '') ?>>D.S.P.P</option>
                    <option value="D.R.I" <?= (($filters['sous_nature'] ?? '') === 'D.R.I' ? 'selected' : '') ?>>D.R.I</option>
                    <option value="D.S.I.R.S" <?= (($filters['sous_nature'] ?? '') === 'D.S.I.R.S' ? 'selected' : '') ?>>D.S.I.R.S</option>
                    <option value="D.G.S" <?= (($filters['sous_nature'] ?? '') === 'D.G.S' ? 'selected' : '') ?>>D.G.S</option>
                    <option value="D.O.T" <?= (($filters['sous_nature'] ?? '') === 'D.O.T' ? 'selected' : '') ?>>D.O.T</option>
                    <option value="D.E.G.P" <?= (($filters['sous_nature'] ?? '') === 'D.E.G.P' ? 'selected' : '') ?>>D.E.G.P</option>
                </select>
            </div>

            <!-- Structure DAM -->
            <div class="col-md-2">
                <label class="form-label small">Structure DAM</label>
                <select name="structure_dam" id="form_structure_dam" class="form-select form-select-sm" disabled>
                    <option value="">-- Choisir --</option>
                    <option value="Direction" <?= (($filters['structure_dam'] ?? '') === 'Direction' ? 'selected' : '') ?>>Direction</option>
                    <option value="SRH" <?= (($filters['structure_dam'] ?? '') === 'SRH' ? 'selected' : '') ?>>SRH</option>
                    <option value="SFC" <?= (($filters['structure_dam'] ?? '') === 'SFC' ? 'selected' : '') ?>>SFC</option>
                    <option value="SMG" <?= (($filters['structure_dam'] ?? '') === 'SMG' ? 'selected' : '') ?>>SMG</option>
                </select>
            </div>

            <!-- Structure externe -->
            <div class="col-md-2">
                <label class="form-label small">Structure externe</label>
                <input type="text" name="structure_externe" id="form_structure_externe" value="<?= html_escape($filters['structure_externe'] ?? '') ?>" class="form-control form-control-sm" disabled placeholder="Nom de la structure">
            </div>

            <!-- Boutons -->
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Rechercher</button>
                <a href="<?= site_url('global_search/index') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-circle"></i> Réinitialiser</a>
            </div>
        </div>
    </form>

    <!-- Résultats -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
            <span><?= count($rows ?? []) ?> résultat(s)</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-striped table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Source</th>
                            <th>N° boîte</th>
                            <th>Référence</th>
                            <th>Type</th>
                            <th>Nature / Sous-nature</th>
                            <th>Structure</th>
                            <th>Date</th>
                            <th>Émetteur → Destinataire</th>
                            <th style="width:120px">Fichier</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="9" class="text-center text-muted py-4">Aucun résultat</td></tr>
                        <?php else: ?>
                            <?php foreach ($rows as $row): ?>
                                <tr>
                                    <td><?= html_escape($row['source'] ?? '') ?></td>
                                    <td><?= html_escape($row['numero_boite'] ?? '') ?></td>
                                    <td><?= html_escape($row['reference'] ?? '') ?></td>
                                    <td><?= html_escape($row['type_document'] ?? '') ?></td>
                                    <td>
                                        <small><?= html_escape($row['nature_document'] ?? '-') ?>
                                        <?php if (!empty($row['sous_nature'])): ?> / <?= html_escape($row['sous_nature']) ?><?php endif; ?></small>
                                    </td>
                                    <td>
                                        <?php if (!empty($row['structure_dam'])): ?>
                                            <span class="badge bg-info"><?= html_escape($row['structure_dam']) ?></span>
                                        <?php elseif (!empty($row['structure_externe'])): ?>
                                            <span class="badge bg-secondary"><?= html_escape($row['structure_externe']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $row['date_creation'] ? date('d/m/Y', strtotime($row['date_creation'])) : '-' ?></td>
                                    <td>
                                        <small><?= html_escape($row['emetteur'] ?? '-') ?>
                                        <?php if (!empty($row['destinataire'])): ?> → <?= html_escape($row['destinataire']) ?><?php endif; ?></small>
                                    </td>
                                    <td>
                                        <?php if (!empty($row['fichier'])): ?>
                                            <a href="<?= site_url('documents/view_pdf_protected?file=' . urlencode($row['fichier'])) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary" title="Voir le PDF">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Sans fichier</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recherches enregistrées / Historique (si tables existantes) -->
    <?php if (!empty($saved) || !empty($history)): ?>
    <div class="row g-3 mt-3">
        <?php if (!empty($saved)): ?>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Recherches enregistrées</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <?php foreach ($saved as $s): ?>
                                <tr>
                                    <td><?= html_escape($s['name']) ?></td>
                                    <td><?= html_escape($s['term']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <?php if (!empty($history)): ?>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Historique récent</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <?php foreach ($history as $h): ?>
                                <tr>
                                    <td><?= html_escape($h['created_at']) ?></td>
                                    <td><?= html_escape($h['term']) ?></td>
                                    <td><?= (int)$h['result_count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<script>
// Logique de dépendance des champs (même que retro/scan.php)
function updateSearchFields(keep) {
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

document.addEventListener('DOMContentLoaded', function() {
    var formNature = document.getElementById('form_nature');
    var formSousNature = document.getElementById('form_sous_nature');

    if (formNature) {
        formNature.addEventListener('change', function() { updateSearchFields(false); });
        // État initial selon la valeur déjà sélectionnée
        updateSearchFields(true);
    }
    if (formSousNature) {
        formSousNature.addEventListener('change', function() { updateSearchFields(false); });
    }
});
</script>