<!-- BUG-02 corrigé : le modal #validateModal est défini dans prearchive.php uniquement -->


</main>

<!--------------- Footer --------------->
<footer class="archive-footer mt-5">
    <hr>
    <p class="text-center mb-0">
        Agence Spatiale Algérienne - Centre des Techniques Spatiales
    </p>
    <p class="text-center mb-0">
        © 
        <?php
            $annee_creation = 2025;
            $annee_courante = date('Y');
            echo ($annee_creation == $annee_courante) ? $annee_creation : $annee_creation . ' - ' . $annee_courante;
        ?>
        — Services des Archives. Tous droits réservés.
    </p>
</footer>

<!-- 1. jQuery 3.7.1 — SEC-07 : SRI + mise à jour vers version récente -->
<?= csp_script_tag('https://code.jquery.com/jquery-3.7.1.min.js', '', [
    'integrity' => 'sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=',
    'crossorigin' => 'anonymous'
]) ?>

<!-- 2. Bootstrap JS — SEC-07 : SRI ajouté -->
<?= csp_script_tag('https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js', '', [
    'integrity' => 'sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL',
    'crossorigin' => 'anonymous'
]) ?>

<!-- 3. archive.js chargé SAUF si le contrôleur le désactive (POST-05) -->
<?php if (empty($skip_archive_js)): ?>
    <?= csp_script_tag(base_url('assets/js/archive.js')) ?>
<?php endif; ?>

<!-- 4. Configuration CSRF + script externe csrf.js (SEC-03 : nonce CSP) -->
<?= csp_script_tag('', 'window.csrfConfig = { tokenName: "' . $this->security->get_csrf_token_name() . '", hash: "' . $this->security->get_csrf_hash() . '", siteUrl: "' . site_url() . '", baseUrl: "' . base_url() . '" };') ?>
<?= csp_script_tag(base_url('assets/js/csrf.js')) ?>

<!-- 5. Script modal archive (inline avec nonce CSP compartimenté) -->
<?= csp_script_tag('', '
var allStructureOptions = [];
$(document).ready(function() {
    var structureSelect = $("#structure_dam");
    if (structureSelect.length) {
        structureSelect.find("option").each(function() {
            allStructureOptions.push({ value: $(this).val(), text: $(this).text() });
        });
    }
});
window.toggleDAM = function() {
    var nature = $("#nature_document").val();
    var $sousNature = $("#sous_nature");
    var $structureDAM = $("#structure_dam");
    var $structureExterne = $("#structure_externe");
    if (nature === "Interne") {
        $sousNature.prop("disabled", false);
        $structureExterne.prop("disabled", true).val("");
        $structureDAM.prop("disabled", true).val("");
    } else if (nature === "Externe") {
        $sousNature.prop("disabled", true).val("");
        $structureDAM.prop("disabled", true).val("");
        $structureExterne.prop("disabled", false);
    } else {
        $sousNature.prop("disabled", true).val("");
        $structureDAM.prop("disabled", true).val("");
        $structureExterne.prop("disabled", true).val("");
    }
    resetStructureOptions();
};
window.toggleStructureDAM = function() {
    var sousNature = $("#sous_nature").val();
    var $structureDAM = $("#structure_dam");
    if (sousNature === "D.A.M") {
        $structureDAM.prop("disabled", false).empty();
        $structureDAM.append($("<option>", { value: "", text: "-- Choisir --" }));
        $.each(allStructureOptions, function(i, opt) {
            if (["Direction", "SRH", "SFC", "SMG"].indexOf(opt.value) !== -1) {
                $structureDAM.append($("<option>", { value: opt.value, text: opt.text }));
            }
        });
    } else {
        $structureDAM.prop("disabled", true).val("");
    }
    resetStructureOptions();
};
window.resetStructureOptions = function() {
    var $s = $("#structure_dam");
    if ($s.length) {
        $s.empty();
        $s.append($("<option>", { value: "", text: "-- Choisir --" }));
        $.each(allStructureOptions, function(i, opt) {
            if (opt.value !== "") {
                $s.append($("<option>", { value: opt.value, text: opt.text }));
            }
        });
    }
};
$(document).on("change", "#nature_document", toggleDAM);
$(document).on("change", "#sous_nature", toggleStructureDAM);
') ?>
</body>
</html>