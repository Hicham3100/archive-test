<main class="page-content">
<div class="container-fluid py-2">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3">
        <div><h4 class="mb-0"><i class="bi bi-speedometer2 me-2"></i>Tableau de bord</h4><p class="text-muted small">Vue d'ensemble</p></div>
        <div class="btn-group btn-group-sm mt-2 mt-md-0">
            <a href="?periode=jour" class="btn btn-sm <?= $periode == 'jour' ? 'btn-primary' : 'btn-outline-primary' ?>">Jour</a>
            <a href="?periode=semaine" class="btn btn-sm <?= $periode == 'semaine' ? 'btn-primary' : 'btn-outline-primary' ?>">7j</a>
            <a href="?periode=mois" class="btn btn-sm <?= $periode == 'mois' ? 'btn-primary' : 'btn-outline-primary' ?>">30j</a>
            <a href="?periode=annee" class="btn btn-sm <?= $periode == 'annee' ? 'btn-primary' : 'btn-outline-primary' ?>">Année</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center p-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary me-3" style="width:56px;height:56px;"><i class="bi bi-file-earmark-pdf fs-4"></i></span>
                    <div><div class="text-muted small">Documents numériques</div><div class="fs-3 fw-bold"><?= (int)($documents_numeriques ?? 0) ?></div></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center p-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success me-3" style="width:56px;height:56px;"><i class="bi bi-box-seam fs-4"></i></span>
                    <div><div class="text-muted small">Dossiers physiques</div><div class="fs-3 fw-bold"><?= (int)($boites_physiques ?? 0) ?></div></div>
                </div>
            </div>
        </div>
        <?php if ($this->session->userdata('role') == 1): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center p-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning me-3" style="width:56px;height:56px;"><i class="bi bi-person-check fs-4"></i></span>
                    <div><div class="text-muted small">Demandes d'accès en attente</div><div class="fs-3 fw-bold"><?= (int)($demandes_acces_attente ?? 0) ?></div></div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center p-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger me-3" style="width:56px;height:56px;"><i class="bi bi-calendar2-exclamation fs-4"></i></span>
                    <div><div class="text-muted small">Documents arrivant à expiration</div><div class="fs-3 fw-bold"><?= (int)($echues_30j ?? 0) ?></div></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-12 col-lg-6"><div class="card border-0 shadow-sm"><div class="card-header bg-white fw-bold small">Évolution mensuelle</div><div class="card-body"><div style="height:220px;"><canvas id="evolutionChart"></canvas></div></div></div></div>
        <div class="col-12 col-lg-6"><div class="card border-0 shadow-sm"><div class="card-header bg-white fw-bold small">Répartition par structure</div><div class="card-body"><div style="height:220px;"><canvas id="structureChart"></canvas></div></div></div></div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-12 col-lg-6"><div class="card border-0 shadow-sm"><div class="card-header bg-white fw-bold small">Top 5 utilisateurs actifs (<?= $periode ?>)</div><div class="card-body p-0"><div class="table-responsive"><table class="table table-sm mb-0"><?php if(!empty($top_users)): foreach($top_users as $u): ?><tr><td><?= html_escape($u['username']) ?></td><td><?= $u['total'] ?></td></tr><?php endforeach; else: ?><tr><td colspan="2" class="text-center">Aucune activité</td></tr><?php endif; ?></table></div></div></div></div>
        <div class="col-12 col-lg-6"><div class="card border-0 shadow-sm"><div class="card-header bg-white fw-bold small">Consultations par utilisateur (<?= $periode ?>)</div><div class="card-body p-0"><div class="table-responsive"><table class="table table-sm mb-0"><?php if(!empty($consultations_par_user)): foreach($consultations_par_user as $c): ?><tr><td><?= html_escape($c['username']) ?></td><td><?= $c['total'] ?></td></tr><?php endforeach; else: ?><tr><td colspan="2" class="text-center">Aucune consultation</td></tr><?php endif; ?></table></div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm"><div class="card-header bg-white fw-bold small">Dernières activités</div><div class="card-body p-0"><div class="table-responsive" style="max-height:250px; overflow-y:auto;"><table class="table table-sm mb-0"><thead class="table-light"><tr><th>Utilisateur</th><th>Action</th><th>Description</th><th>Date</th></tr></thead><tbody><?php if(!empty($dernieres_activites)): foreach($dernieres_activites as $log): ?><tr><td><?= html_escape($log['username']) ?></td><td><?= html_escape($log['action']) ?></td><td><?= html_escape($log['description']) ?></td><td><?= date('d/m/Y H:i', strtotime($log['created_at'])) ?></td></tr><?php endforeach; else: ?><tr><td colspan="4" class="text-center">Aucune activité récente</td></tr><?php endif; ?></tbody></table></div></div></div>
</div>
</main>

<form method="get" class="d-flex gap-2 mt-2 mt-md-0">
    <input type="hidden" name="periode" value="personnalise">
    <input type="date" name="date_debut" value="<?= html_escape($this->input->get('date_debut')) ?>" class="form-control form-control-sm">
    <input type="date" name="date_fin" value="<?= html_escape($this->input->get('date_fin')) ?>" class="form-control form-control-sm">
    <button type="submit" class="btn btn-sm btn-outline-primary">Appliquer</button>
</form>

<?php
// Configuration pour le JS externalisé (nonce auto via csp_script_tag)
$dashboardConfig = [
    'evolutionDocs' => $evolution_docs ?? [],
    'repartitionStructure' => $repartition_structure ?? [],
];
?>

<?= csp_script_tag(base_url('assets/js/vendor/chart.umd.min.js'), '', ['integrity' => 'sha384-e6nUZLBkQ86NJ6TVVKAeSaK8jWa3NhkYWZFomE39AvDbQWeie9PlQqM3pmYW5d1g']) ?>
<?= csp_script_tag('', 'window.dashboardConfig = ' . json_encode($dashboardConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';') ?>
<?= csp_script_tag(base_url('assets/js/dashboard.js')) ?>