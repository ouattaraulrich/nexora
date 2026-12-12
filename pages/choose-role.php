<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/config.php';

requireLogin();
$user = currentUser();

// Sécurité : Si l'utilisateur a déjà un rôle, on le dégage vers le dashboard
if (!empty(currentRole()) && currentRole() !== 'nouveau') {
    header('Location: ' . APP_URL . '/pages/dashboard.php'); 
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Choisir mon profil — <?= e(APP_NAME) ?></title>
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
            <h2>Bienvenue, <?= e($user['prenom_utilisateur']) ?>.</h2>
            <p>Dernière étape : dites-nous comment vous allez utiliser <?= e(APP_NAME) ?>.</p>
        </div>
        <p class="auth-place mb-0"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i> Abidjan, Côte d'Ivoire</p>
    </aside>

    <main class="auth-main">
        <div class="auth-form auth-form-wide">
            <h1 class="auth-title">Choisissez votre profil</h1>
            <p class="auth-sub">Ce choix est définitif. Pour avoir les deux profils, il faudra créer un second compte.</p>

            <?= flashHtml() ?>

            <form action="../actions/choose_role_action.php" method="POST" id="roleForm">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                <fieldset class="role-pick">
                    <legend class="visually-hidden">Profil</legend>
                    <label class="role-card">
                        <input type="radio" name="role" value="client" required>
                        <span class="role-ico" aria-hidden="true"><i class="bi bi-search"></i></span>
                        <span class="role-text">
                            <strong>Client</strong>
                            <span>Je cherche un prestataire pour un service : coiffure, plomberie, cours…</span>
                        </span>
                        <i class="bi bi-check-circle-fill role-check" aria-hidden="true"></i>
                    </label>
                    <label class="role-card">
                        <input type="radio" name="role" value="prestataire" required>
                        <span class="role-ico" aria-hidden="true"><i class="bi bi-tools"></i></span>
                        <span class="role-text">
                            <strong>Prestataire</strong>
                            <span>Je propose mes services et je veux trouver des clients. Mon profil sera vérifié par l'équipe.</span>
                        </span>
                        <i class="bi bi-check-circle-fill role-check" aria-hidden="true"></i>
                    </label>
                </fieldset>

                <button type="submit" class="btn btn-primary auth-submit mt-4">Continuer vers mon espace <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            </form>
        </div>
    </main>
</div>
</body>
</html>
