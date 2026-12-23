<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Service des Archives</title>

    <?= csp_link_tag(base_url('assets/css/vendor/bootstrap.min.css')) ?>
    <?= csp_link_tag(base_url('assets/css/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>

    <!-- Surcouche Bootstrap 5 personnalisée -->
    <link rel="stylesheet" href="<?= base_url('assets/css/custom.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/login.css') ?>">
</head>
<body>
    <div class="page-header">
        <img src="<?= base_url('assets/pics/asal.png') ?>" alt="ASAL Logo" class="header-logo">
        <h1>Agence Spatiale Algérienne<br>Centre des Techniques Spatiales</h1>
        <img src="<?= base_url('assets/pics/cts.png') ?>" alt="CTS Logo" class="header-logo">
    </div>

    <div class="login-container">
        <div class="login-box">
            <img src="<?= base_url('assets/pics/cts.png') ?>" alt="Logo" class="logo-icon">

            <h2>Service des Archives</h2>

            <?php if (isset($error)): ?>
                <div class="error-message"><?= html_escape($error) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= site_url('auth/auth') ?>">
                <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                <div class="form-floating mb-3">
                    <input type="text" class="form-control" id="username" name="username"
                           placeholder="Nom d'utilisateur" required autofocus>
                    <label for="username">Nom d'utilisateur</label>
                </div>

                <div class="form-floating mb-4">
                    <input type="password" class="form-control" id="password" name="password"
                           placeholder="Mot de passe" required>
                    <label for="password">Mot de passe</label>
                </div>

                <button type="submit" class="btn btn-login">
                    <i class="bi bi-box-arrow-in-right me-2"></i> Connexion
                </button>

                <div class="forgot-password">
                    <a href="#" data-bs-toggle="modal" data-bs-target="#forgotPasswordModal">
                        Mot de passe oublié ?
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Mot de passe oublié -->
    <div class="modal fade" id="forgotPasswordModal" tabindex="-1" aria-labelledby="forgotPasswordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title" id="forgotPasswordModalLabel">
                        <i class="bi bi-shield-lock me-2"></i> Réinitialisation du mot de passe
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <i class="bi bi-envelope-check fs-1 text-primary mb-3"></i>
                        <p>Entrez votre adresse e-mail ou nom d'utilisateur pour recevoir un lien de réinitialisation.</p>
                    </div>

                    <form id="forgotPasswordForm">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="recoveryEmail" placeholder="Email ou username" required>
                            <label for="recoveryEmail">Email ou nom d'utilisateur</label>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send me-2"></i> Envoyer le lien
                            </button>
                        </div>
                    </form>
                </div>
                <div class="modal-footer border-0 pt-0 justify-content-center">
                    <small class="text-muted">Un email vous sera envoyé avec les instructions pour réinitialiser votre mot de passe.</small>
                </div>
            </div>
        </div>
    </div>

    <?= csp_script_tag(base_url('assets/js/vendor/bootstrap.bundle.min.js'), '', ['integrity' => 'sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL']) ?>
<?= csp_script_tag(base_url('assets/js/login.js')) ?>
</body>
</html>