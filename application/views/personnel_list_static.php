<main class="page-content">
<div class="container-fluid mt-2">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h4 class="mb-0">👥 Dossiers du personnel sortant</h4>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#personnelModal" onclick="prepareAdd()"><i class="bi bi-plus"></i> Ajouter</button>
    </div>

    <!-- Alertes flash -->
    <?php if ($this->session->flashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show py-2 mb-2" role="alert">
            <?= html_escape($this->session->flashdata('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($this->session->flashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show py-2 mb-2" role="alert">
            <?= html_escape($this->session->flashdata('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Recherche en mode GET (Server-side) + Filtres -->
    <?php
    $structures_user = is_array($structures ?? null) ? $structures : [];
    $structures_all  = is_array($structures_list ?? null) ? $structures_list : [];
    $selected_struct = $structure_dam ?? $this->input->get('structure_dam');
    // admin/gestionnaire : liste complète ; sinon ses structures
    $struct_options = $structures_user;
    if (($can_write ?? false)) {
        $struct_options = array_values(array_unique(array_merge($structures_user, $structures_all)));
    }
    ?>
    <div class="mb-2">
        <form method="get" action="<?= site_url('personnel/index') ?>" class="d-flex flex-wrap gap-1 align-items-center">
            <div class="input-group input-group-sm" style="max-width: 320px;">
                <input type="text" name="search" class="form-control" placeholder="Nom, prénom, matricule, n° boîte" value="<?= html_escape($search ?? $this->input->get('search')) ?>">
                <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
            </div>
            <select name="motif_sortie" class="form-select form-select-sm" style="width: auto;">
                <option value="">Tous motifs</option>
                <option value="retraite" <?= (($motif_sortie ?? $this->input->get('motif_sortie')) === 'retraite') ? 'selected' : '' ?>>Retraite</option>
                <option value="demission" <?= (($motif_sortie ?? $this->input->get('motif_sortie')) === 'demission') ? 'selected' : '' ?>>Démission</option>
                <option value="autre" <?= (($motif_sortie ?? $this->input->get('motif_sortie')) === 'autre') ? 'selected' : '' ?>>Autre</option>
            </select>
            <select name="structure_dam" class="form-select form-select-sm" style="width: auto;" title="Structure">
                <option value="">Toutes structures</option>
                <?php foreach ($struct_options as $opt): ?>
                <option value="<?= html_escape((string)$opt) ?>" <?= ($selected_struct !== '' && (string)$selected_struct === (string)$opt) ? 'selected' : '' ?>><?= html_escape((string)$opt) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="annee_sortie" class="form-control form-control-sm" style="width: 90px;" placeholder="Année" min="1990" max="<?= date('Y')+5 ?>" value="<?= html_escape($annee_sortie ?? $this->input->get('annee_sortie')) ?>" title="Année de sortie">
            <button class="btn btn-outline-secondary btn-sm" type="submit">Filtrer</button>
            <?php if ($search || ($motif_sortie) || ($annee_sortie) || ($structure_dam)): ?>
            <a href="<?= site_url('personnel/index') ?>" class="btn btn-outline-danger btn-sm"><i class="bi bi-x"></i> Effacer</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Formulaire bordereau (admin/gestionnaire seulement) -->
    <?php if (($can_write ?? false)): ?>
    <form method="post" action="<?= site_url('personnel/bordereau_creer') ?>" id="bordereauForm">
        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
        <textarea name="observations" class="form-control form-control-sm mb-2" rows="2" maxlength="500" placeholder="Observations (optionnel, 500 caractères max)"></textarea>
        <div class="d-flex gap-2 mb-2">
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAllRows()"><i class="bi bi-check-square"></i> Tout cocher</button>
            <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Générer le bordereau pour les documents sélectionnés ?')"><i class="bi bi-file-earmark-arrow-down"></i> Générer le bordereau</button>
        </div>
    </form>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="table table-sm table-striped table-bordered">
            <thead class="table-dark"><tr>
                <th style="width: 30px;"><input type="checkbox" id="selectAllCheck" class="form-check-input"></th>
                <th>Nom</th><th>Prénom</th><th>N° boîte</th>
                <th>Matricule</th><th>Motif</th><th>Date sortie</th><th>Date transmission</th>
                <th>Fichiers</th><th>Actions</th>
            </tr></thead>
            <tbody>
                <?php
                $motif_labels = ['retraite' => 'Retraite', 'demission' => 'Démission', 'autre' => 'Autre'];
                $fmt_date = function ($iso) {
                    if (!$iso) return '-';
                    $ts = strtotime($iso);
                    return $ts ? date('d/m/Y', $ts) : html_escape((string)$iso);
                };
                ?>
                <?php if(!empty($personnel)): ?>
                    <?php foreach($personnel as $p): ?>
                        <tr class="row-selectable">
                            <td><input type="checkbox" name="personnel_ids[]" value="<?= (int)$p['id'] ?>" form="bordereauForm" class="form-check-input"></td>
                            <td><?= html_escape($p['nom']) ?></td>
                            <td><?= html_escape($p['prenom']) ?></td>
                            <td><?= html_escape($p['numero_boite']) ?></td>
                            <td><?= html_escape($p['matricule'] ?? '') ?></td>
                            <td><?= isset($p['motif_sortie']) && $p['motif_sortie'] ? html_escape($motif_labels[$p['motif_sortie']] ?? $p['motif_sortie']) : '-' ?></td>
                            <td><?= $fmt_date($p['date_sortie'] ?? null) ?></td>
                            <td><?= $fmt_date($p['date_transmission'] ?? null) ?></td>
                            <td>
                                <?php
                                $files_html = '-';
                                $collect_files = [];
                                if (!empty($p['fichiers'])) {
                                    $files = json_decode($p['fichiers'], true);
                                    $collect_files = is_array($files) ? $files : [$p['fichiers']];
                                } elseif (!empty($p['fichier'])) {
                                    $collect_files = [$p['fichier']];
                                }
                                if (!empty($collect_files)) {
                                    $files_html = '';
                                    foreach ($collect_files as $i => $f) {
                                        $f     = (string) $f;
                                        $ext   = strtolower(pathinfo($f, PATHINFO_EXTENSION));
                                        $icon  = ($ext === 'pdf') ? 'bi-file-earmark-pdf' : 'bi-image';
                                        $files_html .= '<button class="btn btn-sm btn-outline-primary me-1" '
                                            . 'data-file="' . html_escape(urlencode($f)) . '" '
                                            . 'data-ext="' . html_escape($ext) . '" '
                                            . 'data-name="' . html_escape(basename($f)) . '" '
                                            . 'onclick="openFilePreview(this)">'
                                            . '<i class="bi ' . $icon . '"></i> Voir ' . ((int) $i + 1) . '</button>';
                                    }
                                }
                                echo $files_html;
                                ?>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-warning" onclick="editPersonnel(<?= (int) $p['id'] ?>)"><i class="bi bi-pencil"></i></button>
                                <a href="<?= html_escape(site_url('personnel/supprimer/' . rawurlencode((string) $p['id']))) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer ce dossier ?')"><i class="bi bi-trash"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="10" class="text-center">Aucun dossier</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination (Server-side) -->
    <?= $pagination ?? '' ?>

</div>

<!-- Modal add/edit -->
<div class="modal fade" id="personnelModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="personnelForm" enctype="multipart/form-data" method="post">
            <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Dossier</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="personnel_id">
                    <div class="row">
                        <div class="col-md-6 mb-2"><label class="form-label small">Nom</label><input type="text" name="nom" id="nom" class="form-control form-control-sm" required></div>
                        <div class="col-md-6 mb-2"><label class="form-label small">Prénom</label><input type="text" name="prenom" id="prenom" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-2"><label class="form-label small">Numéro boîte</label><input type="text" name="numero_boite" id="numero_boite" class="form-control form-control-sm" required></div>
                        <div class="col-md-6 mb-2"><label class="form-label small">Matricule</label><input type="text" name="matricule" id="matricule" class="form-control form-control-sm"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <label class="form-label small">Motif de sortie</label>
                            <select name="motif_sortie" id="motif_sortie" class="form-select form-select-sm">
                                <option value="">— Non précisé —</option>
                                <option value="retraite">Retraite</option>
                                <option value="demission">Démission</option>
                                <option value="autre">Autre</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-2"><label class="form-label small">Date de sortie</label><input type="date" name="date_sortie" id="date_sortie" class="form-control form-control-sm"></div>
                        <div class="col-md-4 mb-2"><label class="form-label small">Date de transmission</label><input type="date" name="date_transmission" id="date_transmission" class="form-control form-control-sm"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label small">Structure</label>
                            <select name="structure_dam" id="structure_dam" class="form-select form-select-sm">
                                <option value="">— Non précisée —</option>
                                <?php foreach (($struct_options ?? []) as $sOpt): ?>
                                <option value="<?= html_escape((string)$sOpt) ?>"><?= html_escape((string)$sOpt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2"><label class="form-label small">Fichiers (PDF, images)</label><input type="file" name="fichiers[]" class="form-control form-control-sm" multiple></div>
                    <div id="currentFile" class="small text-muted"></div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-sm btn-primary">Enregistrer</button></div>
            </div>
        </form>
    </div>
</div>

<!-- Modal aperçu fichier -->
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
                <?php if ($is_admin ?? false): ?>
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
$personnelConfig = [
    'siteUrl' => site_url(),
    'baseUrl' => base_url(),
    'isAdmin' => ($is_admin ?? false),
];
?>

<?= csp_script_tag(base_url('assets/js/vendor/pdfjs/pdf.min.js'), '', ['integrity' => 'sha384-/1qUCSGwTur9vjf/z9lmu/eCUYbpOTgSjmpbMQZ1/CtX2v/WcAIKqRv+U1DUCG6e']) ?>
<?= csp_script_tag('', 'window.personnelConfig = ' . json_encode($personnelConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';') ?>
<?= csp_script_tag(base_url('assets/js/personnel_list_static.js')) ?>