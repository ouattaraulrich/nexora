<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// On ne redirige plus automatiquement pour laisser l'utilisateur se connecter
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,500..900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/nexora.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/auth.css">
</head>
<body>
<div class="auth">
    <aside class="auth-brand">
        <a class="auth-logo" href="<?= APP_URL ?>/pages/index.php">
            <span class="auth-logo-mark" aria-hidden="true"><i class="bi bi-lightning-charge-fill"></i></span>
            <?= e(APP_NAME) ?>
        </a>
        <div class="auth-pitch">
            <h2>Le bon pro, près de chez vous.</h2>
            <p>Retrouvez vos demandes, vos paiements protégés et vos prestataires de confiance.</p>
            <ol class="auth-trail">
                <li><span><i class="bi bi-send-fill" aria-hidden="true"></i></span><div>Vous envoyez votre demande<small>au prestataire de votre choix</small></div></li>
                <li><span><i class="bi bi-shield-lock-fill" aria-hidden="true"></i></span><div>Votre paiement est bloqué<small>personne n'y touche pendant la mission</small></div></li>
                <li><span><i class="bi bi-cash-coin" aria-hidden="true"></i></span><div>Travail fini, le pro est payé<small>et vous pouvez laisser un avis</small></div></li>
            </ol>
        </div>
        <p class="auth-place mb-0"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i> Abidjan, Côte d'Ivoire</p>
    </aside>

    <main class="auth-main">
        <div class="auth-form">
            <a class="auth-back" href="<?= APP_URL ?>/pages/index.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Retour à l'accueil</a>
            <h1 class="auth-title">Content de vous revoir</h1>
            <p class="auth-sub">Connectez-vous pour suivre vos commandes et votre portefeuille.</p>

            <?= flashHtml() ?>

            <form action="../actions/login_action.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                <div class="mb-3">
                    <label class="form-label" for="email">Adresse e-mail</label>
                    <div class="auth-field">
                        <i class="bi bi-envelope" aria-hidden="true"></i>
                        <input type="email" name="email" id="email" class="form-control"
                               placeholder="nom@exemple.com" required autocomplete="email"
                               value="<?= e($_GET['email'] ?? '') ?>">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label" for="pwd">Mot de passe</label>
                    <div class="auth-field">
                        <i class="bi bi-lock" aria-hidden="true"></i>
                        <input type="password" name="password" id="pwd" class="form-control has-toggle"
                               placeholder="Votre mot de passe" required autocomplete="current-password">
                        <button type="button" class="auth-eye" onclick="togglePwd()" aria-label="Afficher le mot de passe" aria-controls="pwd">
                            <i class="bi bi-eye" id="eyeIcon" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary auth-submit">Se connecter <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            </form>

            <p class="auth-switch">Pas encore de compte ? <a href="register.php">Créer un compte</a></p>
        </div>
    </main>
</div>
<script>
function togglePwd() {
    const p = document.getElementById('pwd'), i = document.getElementById('eyeIcon');
    const show = p.type === 'password';
    p.type = show ? 'text' : 'password';
    i.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    i.parentElement.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
}
</script>
</body>
</html>
