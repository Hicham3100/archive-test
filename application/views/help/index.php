<main class="container py-4" dir="<?= html_escape($help_direction ?? 'ltr') ?>">
    <section class="mb-4" lang="<?= html_escape($help_language ?? 'fr') ?>">
        <h4 class="mb-2">
            <i class="bi bi-question-circle-fill me-2"></i>
            <?= html_escape($this->lang->line('help_welcome_title')) ?>
        </h4>
        <p class="text-muted mb-0">
            <?= html_escape($this->lang->line('help_welcome_text')) ?>
        </p>
    </section>

    <div class="card border-0 shadow-sm mb-4 overflow-hidden">
        <div class="row g-0 align-items-center">
            <div class="col-md-3 text-center p-4 bg-danger-subtle">
                <i class="bi bi-file-earmark-pdf-fill text-danger" style="font-size:5rem;"></i>
            </div>
            <div class="col-md-9">
                <div class="card-body p-4 p-lg-5">
                    <h5 class="card-title mb-2">
                        <?= html_escape($this->lang->line('help_manual_title')) ?>
                    </h5>
                    <p class="card-text text-muted mb-4">
                        <?= html_escape($this->lang->line('help_manual_description')) ?>
                    </p>
                    <?php if (!empty($pdf_available)): ?>
                        <a href="<?= site_url('aide/telecharger') ?>" class="btn btn-danger btn-lg px-4">
                            <i class="bi bi-download me-2"></i>
                            <?= html_escape($this->lang->line('help_download_button')) ?>
                        </a>
                    <?php else: ?>
                        <div class="alert alert-warning mb-0" role="alert">
                            <?= html_escape($this->lang->line('help_manual_unavailable')) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex align-items-center mb-3">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary me-3" style="width:48px;height:48px;">
                    <i class="bi bi-book fs-4"></i>
                </span>
                <div>
                    <h5 class="mb-1"><?= html_escape($this->lang->line('help_guide_title')) ?></h5>
                    <p class="text-muted mb-0"><?= html_escape($this->lang->line('help_guide_description')) ?></p>
                </div>
            </div>
            <a href="<?= site_url('aide/guide') ?>" class="btn btn-primary">
                <i class="bi bi-journal-text me-2"></i>
                <?= html_escape($this->lang->line('help_guide_button')) ?>
            </a>
        </div>
    </div>
</main>
