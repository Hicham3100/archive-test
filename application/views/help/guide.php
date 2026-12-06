<main class="container py-4" dir="<?= html_escape($help_direction ?? 'ltr') ?>" lang="<?= html_escape($help_language ?? 'fr') ?>">
    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <h4 class="mb-1"><i class="bi bi-journal-text me-2"></i><?= html_escape($this->lang->line('help_guide_title')) ?></h4>
            <p class="text-muted mb-0"><?= html_escape($this->lang->line('help_guide_description')) ?></p>
        </div>
        <a href="<?= site_url('aide') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-2"></i><?= html_escape($this->lang->line('help_back')) ?>
        </a>
    </div>

    <div class="accordion" id="helpGuideAccordion">
        <section class="accordion-item">
            <h2 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#chapter1" aria-expanded="true"><span class="fw-bold me-2">1.</span><?= html_escape($this->lang->line('help_ch1_title')) ?></button></h2>
            <div id="chapter1" class="accordion-collapse collapse show" data-bs-parent="#helpGuideAccordion"><div class="accordion-body">
                <h5><?= html_escape($this->lang->line('help_ch1_login_title')) ?></h5><ol><li><?= html_escape($this->lang->line('help_ch1_login_step1')) ?></li><li><?= html_escape($this->lang->line('help_ch1_login_step2')) ?></li><li><?= html_escape($this->lang->line('help_ch1_login_step3')) ?></li></ol>
                <h5><?= html_escape($this->lang->line('help_ch1_profile_title')) ?></h5><ol><li><?= html_escape($this->lang->line('help_ch1_profile_step1')) ?></li><li><?= html_escape($this->lang->line('help_ch1_profile_step2')) ?></li><li><?= html_escape($this->lang->line('help_ch1_profile_step3')) ?></li></ol>
                <div class="alert alert-info"><strong><?= html_escape($this->lang->line('help_info')) ?> :</strong> <?= html_escape($this->lang->line('help_ch1_session_info')) ?></div>
                <div class="alert alert-warning mb-0"><strong><?= html_escape($this->lang->line('help_warning')) ?> :</strong> <?= html_escape($this->lang->line('help_ch1_password_warning')) ?></div>
            </div></div>
        </section>

        <section class="accordion-item">
            <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#chapter2"><span class="fw-bold me-2">2.</span><?= html_escape($this->lang->line('help_ch2_title')) ?></button></h2>
            <div id="chapter2" class="accordion-collapse collapse" data-bs-parent="#helpGuideAccordion"><div class="accordion-body">
                <h5><?= html_escape($this->lang->line('help_ch2_simple_title')) ?></h5><ol><li><?= html_escape($this->lang->line('help_ch2_simple_step1')) ?></li><li><?= html_escape($this->lang->line('help_ch2_simple_step2')) ?></li><li><?= html_escape($this->lang->line('help_ch2_simple_step3')) ?></li></ol>
                <h5><?= html_escape($this->lang->line('help_ch2_advanced_title')) ?></h5><ol><li><?= html_escape($this->lang->line('help_ch2_advanced_step1')) ?></li><li><?= html_escape($this->lang->line('help_ch2_advanced_step2')) ?></li><li><?= html_escape($this->lang->line('help_ch2_advanced_step3')) ?></li></ol>
                <div class="alert alert-info"><strong><?= html_escape($this->lang->line('help_tip')) ?> :</strong> <?= html_escape($this->lang->line('help_ch2_tip')) ?></div>
                <div class="alert alert-warning mb-0"><strong><?= html_escape($this->lang->line('help_warning')) ?> :</strong> <?= html_escape($this->lang->line('help_ch2_access_warning')) ?></div>
            </div></div>
        </section>

        <section class="accordion-item">
            <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#chapter3"><span class="fw-bold me-2">3.</span><?= html_escape($this->lang->line('help_ch3_title')) ?></button></h2>
            <div id="chapter3" class="accordion-collapse collapse" data-bs-parent="#helpGuideAccordion"><div class="accordion-body">
                <h5><?= html_escape($this->lang->line('help_ch3_allowed_title')) ?></h5><p><?= html_escape($this->lang->line('help_ch3_allowed_text')) ?></p>
                <h5><?= html_escape($this->lang->line('help_ch3_steps_title')) ?></h5><ol><li><?= html_escape($this->lang->line('help_ch3_step1')) ?></li><li><?= html_escape($this->lang->line('help_ch3_step2')) ?></li><li><?= html_escape($this->lang->line('help_ch3_step3')) ?></li><li><?= html_escape($this->lang->line('help_ch3_step4')) ?></li><li><?= html_escape($this->lang->line('help_ch3_step5')) ?></li></ol>
                <h5><?= html_escape($this->lang->line('help_ch3_validate_title')) ?></h5><p><?= html_escape($this->lang->line('help_ch3_validate_text')) ?></p>
                <div class="alert alert-warning mb-0"><strong><?= html_escape($this->lang->line('help_warning')) ?> :</strong> <?= html_escape($this->lang->line('help_ch3_warning')) ?></div>
            </div></div>
        </section>

        <section class="accordion-item">
            <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#chapter4"><span class="fw-bold me-2">4.</span><?= html_escape($this->lang->line('help_ch4_title')) ?></button></h2>
            <div id="chapter4" class="accordion-collapse collapse" data-bs-parent="#helpGuideAccordion"><div class="accordion-body">
                <h5><?= html_escape($this->lang->line('help_ch4_admin_title')) ?></h5><p><?= html_escape($this->lang->line('help_ch4_admin_text')) ?></p>
                <h5><?= html_escape($this->lang->line('help_ch4_store_title')) ?></h5><p><?= html_escape($this->lang->line('help_ch4_store_text')) ?></p>
                <h5><?= html_escape($this->lang->line('help_ch4_historic_title')) ?></h5><p><?= html_escape($this->lang->line('help_ch4_historic_text')) ?></p>
                <h5><?= html_escape($this->lang->line('help_ch4_sort_title')) ?></h5><p><?= html_escape($this->lang->line('help_ch4_sort_text')) ?></p>
                <h5><?= html_escape($this->lang->line('help_ch4_workflow_title')) ?></h5><ul><li><?= html_escape($this->lang->line('help_ch4_workflow1')) ?></li><li><?= html_escape($this->lang->line('help_ch4_workflow2')) ?></li><li><?= html_escape($this->lang->line('help_ch4_workflow3')) ?></li></ul>
                <div class="alert alert-danger mb-0"><strong><?= html_escape($this->lang->line('help_warning')) ?> :</strong> <?= html_escape($this->lang->line('help_ch4_warning')) ?></div>
            </div></div>
        </section>
    </div>
</main>
