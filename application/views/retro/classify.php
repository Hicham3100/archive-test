<main class="page-content">
<div class="container-fluid mt-2">
    <!-- En-tête boîte -->
    <div class="card mb-2 shadow-sm">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h5 class="mb-0"><i class="bi bi-tag"></i> Classement &mdash; <?= html_escape($box->temp_code) ?></h5>
                <small class="text-light">
                    Fonds: <?= html_escape($box->estimated_fonds ?? 'Non défini') ?> |
                    Période: <?= html_escape($box->estimated_period ?? 'Non définie') ?> |
                    Statut: <span class="badge bg-<?= status_badge_class($box->status) ?>"><?= status_label($box->status) ?></span>
                </small>
            </div>
            <div class="mt-2 mt-md-0">
                <a href="<?= site_url('retro/open_box/' . $box->id) ?>" class="btn btn-sm btn-outline-light me-2">
                    <i class="bi bi-arrow-left"></i> Retour au scan
                </a>
                <?php if ($box->status === 'scanne'): ?>
                    <form action="<?= site_url('retro/close_classement/' . $box->id) ?>" method="post" class="d-inline">
                        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                        <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Tous les documents doivent être classés. Confirmer la fin du classement ?')">
                            <i class="bi bi-check-circle"></i> Fin du classement
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body py-2">
            <div class="row g-2">
                <div class="col-md-3">
                    <div class="small text-muted">Documents totaux</div>
                    <div class="fw-bold fs-5"><?= count($documents) ?></div>
                </div>
                <div class="col-md-3">
                    <div class="small text-muted">Classés</div>
                    <div class="fw-bold fs-5 text-success" id="statsClassified">0</div>
                </div>
                <div class="col-md-3">
                    <div class="small text-muted">À classer</div>
                    <div class="fw-bold fs-5 text-warning" id="statsPending"><?= count($documents) ?></div>
                </div>
                <div class="col-md-3">
                    <div class="small text-muted">Document sélectionné</div>
                    <div class="fw-bold fs-5" id="selectedDocTitle">-</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3" id="classifyLayout">
        <!-- Colonne gauche : Documents à classer -->
        <div class="col-lg-5">
            <div class="card h-100 shadow-sm">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="bi bi-file-earmark-text"></i> Documents scannés</h6>
                    <span class="badge bg-secondary" id="docCount"><?= count($documents) ?></span>
                </div>
                <div class="card-body p-0" style="max-height: 60vh; overflow-y: auto;">
                    <?php if (empty($documents)): ?>
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-inbox fs-1"></i>
                            <p class="mt-2">Aucun document à classer</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush" id="documentsList">
                            <?php foreach ($documents as $doc): ?>
                                <div class="list-group-item doc-item py-2"
                                     data-doc-id="<?= $doc->id ?>"
                                     data-classified="<?= $doc->classification_node_id ? 'true' : 'false' ?>"
                                     onclick="selectDocument(this, <?= $doc->id ?>)">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="fw-semibold small"><?= html_escape($doc->title) ?></div>
                                            <div class="text-muted small">
                                                <?php if ($doc->doc_type): ?>
                                                    <span class="badge bg-light text-dark me-1"><?= html_escape($doc->doc_type) ?></span>
                                                <?php endif; ?>
                                                <?php if ($doc->nature_document): ?>
                                                    <span class="badge bg-light text-dark me-1"><?= html_escape($doc->nature_document) ?></span>
                                                <?php endif; ?>
                                                <?php if ($doc->doc_date): ?>
                                                    <span class="text-muted"><?= date('d/m/Y', strtotime($doc->doc_date)) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($doc->classification_node_id): ?>
                                                <div class="mt-1">
                                                    <span class="badge bg-success">
                                                        <i class="bi bi-check-circle"></i> Classé
                                                    </span>
                                                </div>
                                            <?php else: ?>
                                                <div class="mt-1">
                                                    <span class="badge bg-warning text-dark">
                                                        <i class="bi bi-hourglass"></i> À classer
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input doc-checkbox" type="checkbox" value="<?= $doc->id ?>"
                                                   id="docCheck<?= $doc->id ?>" onchange="toggleDocCheckbox(<?= $doc->id ?>, this); event.stopPropagation();">
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-light">
                    <div class="btn-group btn-group-sm w-100" role="group">
                        <button type="button" class="btn btn-outline-primary" onclick="selectAllDocuments()">
                            <i class="bi bi-check-all"></i> Tout sélectionner
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="clearDocumentSelection()">
                            <i class="bi bi-x-circle"></i> Désélectionner
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Colonne droite : Arborescence de classification -->
        <div class="col-lg-7">
            <div class="card h-100 shadow-sm">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="bi bi-diagram-3"></i> Plan de classement &mdash; Fonds RETRO</h6>
                    <small class="text-muted">Cliquez sur "Classer ici" pour assigner les documents sélectionnés</small>
                </div>
                <div class="card-body p-0" style="max-height: 60vh; overflow-y: auto;">
                    <div class="p-3" id="classificationTree">
                        <?php
                        $renderTree = function($nodes, $depth = 0) use (&$renderTree) {
                            if (empty($nodes)) return;
                            echo '<ul class="list-unstyled ms-' . min($depth * 3, 10) . '">';
                            foreach ($nodes as $node) {
                                $hasChildren = !empty($node['children']);
                                $icon = $hasChildren ? 'bi-chevron-right' : 'bi-tag';
                                $typeBadge = [
                                    'fonds' => 'bg-primary',
                                    'sous_fonds' => 'bg-info',
                                    'serie' => 'bg-success',
                                    'sous_serie' => 'bg-warning text-dark',
                                    'dossier' => 'bg-secondary',
                                    'piece' => 'bg-light text-dark border'
                                ];
                                $badgeClass = $typeBadge[$node['type']] ?? 'bg-secondary';

                                echo '<li class="classification-node mb-1" data-node-id="' . (int)$node['id'] . '">';
                                echo '<div class="d-flex align-items-center gap-2 py-1 px-2 rounded bg-light border">';
                                if ($hasChildren) {
                                    echo '<button type="button" class="btn btn-sm btn-link p-0 toggle-node" onclick="toggleNode(this)" title="Déplier/Replier"><i class="bi ' . $icon . '"></i></button>';
                                } else {
                                    echo '<span class="text-muted" style="width: 24px;"><i class="bi bi-tag"></i></span>';
                                }
                                echo '<span class="fw-semibold small flex-grow-1">' . html_escape($node['libelle']) . '</span>';
                                if (!empty($node['cote'])) {
                                    echo '<code class="small text-muted me-2">' . html_escape($node['cote']) . '</code>';
                                }
                                echo '<span class="badge ' . $badgeClass . ' small">' . html_escape($node['type']) . '</span>';
                                echo '<button type="button" class="btn btn-sm btn-primary classify-btn" onclick="assignSelectedToNode(' . (int)$node['id'] . ', this)" title="Classer les documents sélectionnés ici">
                                    <i class="bi bi-arrow-right-circle"></i> Classer ici
                                </button>';
                                echo '</div>';

                                if ($hasChildren) {
                                    echo '<ul class="node-children list-unstyled ms-3" style="display: none;">';
                                    $renderTree($node['children'], $depth + 1);
                                    echo '</ul>';
                                }
                                echo '</li>';
                            }
                            echo '</ul>';
                        };
                        $renderTree($tree);
                        ?>
                    </div>
                    <?php if (empty($tree)): ?>
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-diagram-3 fs-1"></i>
                            <p class="mt-2">Aucun plan de classement défini pour ce fonds</p>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="collapseAllNodes()">
                            <i class="bi bi-chevron-double-up"></i> Tout replier
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="expandAllNodes()">
                            <i class="bi bi-chevron-double-down"></i> Tout déplier
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Aide / Instructions -->
    <div class="card mt-2 shadow-sm">
        <div class="card-header bg-light">
            <h6 class="mb-0"><i class="bi bi-info-circle"></i> Mode d'emploi</h6>
        </div>
        <div class="card-body">
            <ol class="mb-0 small">
                <li>Sélectionnez un ou plusieurs documents dans la liste de <strong>gauche</strong> (clic ou cases à cocher).</li>
                <li>Dans l'arborescence de <strong>droite</strong>, naviguez jusqu'au nœud souhaité.</li>
                <li>Cliquez sur <strong>"Classer ici"</strong> sur le nœud cible.</li>
                <li>Les documents sélectionnés seront assignés à ce nœud (badge vert "Classé").</li>
                <li>Une fois tous les documents classés, cliquez sur <strong>"Fin du classement"</strong>.</li>
            </ol>
        </div>
    </div>
</div>
</main>

<script>
// État de l'interface
let selectedDocIds = [];
let lastSelectedDocEl = null;

document.addEventListener('DOMContentLoaded', function() {
    updateStats();
});

// Sélection d'un document unique (clic)
function selectDocument(el, docId) {
    // Clic simple : sélectionne uniquement ce document
    if (!event.ctrlKey && !event.shiftKey) {
        clearDocumentSelection();
    }

    el.classList.add('active');
    el.querySelector('.doc-checkbox').checked = true;
    selectedDocIds = [docId];
    lastSelectedDocEl = el;

    // Mettre à jour le titre du document sélectionné
    const title = el.querySelector('.fw-semibold').textContent;
    document.getElementById('selectedDocTitle').textContent = title;
    document.getElementById('selectedDocTitle').classList.remove('text-muted');
    document.getElementById('selectedDocTitle').classList.add('text-primary');

    updateStats();
}

// Sélection via checkbox (multi-sélection)
function toggleDocCheckbox(docId, checkbox) {
    const el = checkbox.closest('.doc-item');
    if (checkbox.checked) {
        el.classList.add('active');
        if (!selectedDocIds.includes(docId)) selectedDocIds.push(docId);
    } else {
        el.classList.remove('active');
        selectedDocIds = selectedDocIds.filter(id => id !== docId);
    }
    updateStats();
}

// Tout sélectionner
function selectAllDocuments() {
    document.querySelectorAll('.doc-checkbox').forEach(cb => {
        cb.checked = true;
        cb.closest('.doc-item').classList.add('active');
    });
    selectedDocIds = Array.from(document.querySelectorAll('.doc-checkbox')).map(cb => parseInt(cb.value));
    updateStats();
}

// Désélectionner tout
function clearDocumentSelection() {
    document.querySelectorAll('.doc-checkbox').forEach(cb => {
        cb.checked = false;
        cb.closest('.doc-item').classList.remove('active');
    });
    selectedDocIds = [];
    document.getElementById('selectedDocTitle').textContent = '-';
    document.getElementById('selectedDocTitle').classList.add('text-muted');
    document.getElementById('selectedDocTitle').classList.remove('text-primary');
    updateStats();
}

// Mise à jour des stats
function updateStats() {
    const total = document.querySelectorAll('.doc-item').length;
    const classified = document.querySelectorAll('.doc-item[data-classified="true"]').length;
    const selected = selectedDocIds.length;

    document.getElementById('statsClassified').textContent = classified;
    document.getElementById('statsPending').textContent = total - classified;
    document.getElementById('docCount').textContent = total;

    // Activer/désactiver les boutons "Classer ici"
    document.querySelectorAll('.classify-btn').forEach(btn => {
        btn.disabled = selectedDocIds.length === 0;
    });
}

// Assigner les documents sélectionnés à un nœud
async function assignSelectedToNode(nodeId, btn) {
    if (selectedDocIds.length === 0) return;

    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

    const csrfName = '<?= $this->security->get_csrf_token_name() ?>';
    const csrfHash = '<?= $this->security->get_csrf_hash() ?>';

    try {
        for (const docId of selectedDocIds) {
            const formData = new FormData();
            formData.append(csrfName, csrfHash);
            formData.append('doc_id', docId);
            formData.append('node_id', nodeId);

            const response = await fetch('<?= site_url('retro/assign_classif') ?>', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (!result.status) {
                console.error('Erreur classement doc ' + docId, result.message);
            } else {
                // Mettre à jour l'UI
                const docEl = document.querySelector('.doc-item[data-doc-id="' + docId + '"]');
                if (docEl) {
                    docEl.dataset.classified = 'true';
                    const badge = docEl.querySelector('.badge');
                    if (badge) {
                        badge.className = 'badge bg-success';
                        badge.innerHTML = '<i class="bi bi-check-circle"></i> Classé (' + result.node_cote + ')';
                    }
                }
            }
        }

        // Désélectionner après classement
        clearDocumentSelection();

        // Feedback visuel
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-success');
        btn.innerHTML = '<i class="bi bi-check"></i> Classé !';
        setTimeout(() => {
            btn.classList.remove('btn-success');
            btn.classList.add('btn-primary');
            btn.innerHTML = originalHtml;
            btn.disabled = false;
        }, 1500);

    } catch (e) {
        alert('Erreur: ' + e.message);
        btn.disabled = false;
        btn.innerHTML = originalHtml;
    }
}

// Arborescence : déplier/replier
function toggleNode(btn) {
    const li = btn.closest('.classification-node');
    const children = li.querySelector('.node-children');
    const icon = btn.querySelector('i');

    if (children.style.display === 'none') {
        children.style.display = 'block';
        icon.classList.remove('bi-chevron-right');
        icon.classList.add('bi-chevron-down');
    } else {
        children.style.display = 'none';
        icon.classList.remove('bi-chevron-down');
        icon.classList.add('bi-chevron-right');
    }
}

function expandAllNodes() {
    document.querySelectorAll('.node-children').forEach(ul => ul.style.display = 'block');
    document.querySelectorAll('.toggle-node i').forEach(i => {
        i.classList.remove('bi-chevron-right');
        i.classList.add('bi-chevron-down');
    });
}

function collapseAllNodes() {
    document.querySelectorAll('.node-children').forEach(ul => ul.style.display = 'none');
    document.querySelectorAll('.toggle-node i').forEach(i => {
        i.classList.remove('bi-chevron-down');
        i.classList.add('bi-chevron-right');
    });
}
</script>