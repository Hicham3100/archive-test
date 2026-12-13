<main class="page-content">
<div class="container-fluid mt-2">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h4 class="mb-0">✅ Validation des boîtes classées</h4>
        <a href="<?= site_url('retro') ?>" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Retour à la liste
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-light">
            <h6 class="mb-0"><i class="bi bi-list-check"></i> Boîtes en attente de validation (statut: <span class="badge bg-primary">Classée</span>)</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-striped table-hover mb-0" id="validateTable">
                    <thead class="table-dark">
                        <tr>
                            <th>Code temporaire</th>
                            <th>Boîte définitive</th>
                            <th>Fonds estimé</th>
                            <th>Période</th>
                            <th>Documents</th>
                            <th>Classés</th>
                            <th>Avec fichiers</th>
                            <th>Créée le</th>
                            <th>Créée par</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($boxes)): ?>
                            <tr><td colspan="10" class="text-center text-muted py-4">Aucune boîte en attente de validation</td></tr>
                        <?php else: ?>
                            <?php foreach ($boxes as $box): ?>
                                <tr>
                                    <td><strong><?= html_escape($box->temp_code) ?></strong></td>
                                    <td>
                                        <?php if ($box->final_box_number): ?>
                                            <span class="badge bg-success fs-6"><?= html_escape($box->final_box_number) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= html_escape($box->estimated_fonds ?? '-') ?></td>
                                    <td><?= html_escape($box->estimated_period ?? '-') ?></td>
                                    <td><span class="badge bg-secondary"><?= $box->stats['total'] ?></span></td>
                                    <td>
                                        <?php if ($box->unclassified_count > 0): ?>
                                            <span class="badge bg-warning text-dark"><?= $box->unclassified_count ?> non classés</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Tous classés</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge bg-info"><?= $box->stats['with_file'] ?></span></td>
                                    <td><?= date('d/m/Y H:i', strtotime($box->created_at)) ?></td>
                                    <td><?= html_escape($box->scanned_by ?? '-') ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="<?= site_url('retro/open_box/' . $box->id) ?>" class="btn btn-outline-primary" title="Voir détails">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <?php if ($box->unclassified_count === 0): ?>
                                                <form action="<?= site_url('retro/validate_box/' . $box->id) ?>" method="post" class="d-inline">
                                                    <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                                                    <button type="submit" class="btn btn-success" onclick="return confirm('Valider cette boîte pour migration vers les archives finales ? Un numéro de boîte définitif sera généré (format DEF-RETRO-YYYY-NNN). Cette action est irréversible.')">
                                                        <i class="bi bi-archive"></i> Valider & Migrer
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <button class="btn btn-outline-secondary" disabled title="Tous les documents doivent être classés avant validation">
                                                    <i class="bi bi-lock"></i> Bloquée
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
    </div>

    <!-- Boîtes déjà validées (historique) -->
    <div class="card mt-2 shadow-sm">
        <div class="card-header bg-light">
            <h6 class="mb-0"><i class="bi bi-archive"></i> Boîtes validées (historique)</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-striped table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Code temporaire</th>
                            <th>Boîte définitive</th>
                            <th>Fonds estimé</th>
                            <th>Documents migrés</th>
                            <th>Validée le</th>
                            <th>Validée par</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $validated_boxes = $this->Retro_model->get_boxes_by_status('valide');
                        if (empty($validated_boxes)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">Aucune boîte validée</td></tr>
                        <?php else: ?>
                            <?php foreach ($validated_boxes as $box):
                                $stats = $this->Retro_model->get_box_stats($box->id);
                            ?>
                                <tr>
                                    <td><?= html_escape($box->temp_code) ?></td>
                                    <td><strong class="text-success"><?= html_escape($box->final_box_number ?? '-') ?></strong></td>
                                    <td><?= html_escape($box->estimated_fonds ?? '-') ?></td>
                                    <td><span class="badge bg-success"><?= $stats['linked'] ?></span></td>
                                    <td><?= $box->finished_at ? date('d/m/Y H:i', strtotime($box->finished_at)) : '-' ?></td>
                                    <td><?= html_escape($box->validated_by ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</main>

<script>
// Pas de JS spécifique nécessaire pour cette vue
</script>