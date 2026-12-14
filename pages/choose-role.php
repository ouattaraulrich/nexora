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
<?php require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body class="mq-auth-body">
<div class="mq-auth">
    <main class="mq-auth-main">
        <div class="mq-auth-box">
            <div>
                <h1>Bienvenue, <?= e($user['prenom_utilisateur']) ?>.</h1>
                <p class="mq-auth-lead">Dernière étape : dites-nous comment vous allez utiliser <?= e(APP_NAME) ?>. Ce choix est définitif.</p>
            </div>
            <?= flashHtml() ?>
            <form action="../actions/choose_role_action.php" method="POST" class="mq-auth-form">
                <?= csrfField() ?>
                <fieldset class="mq-roles">
                    <legend>Votre profil</legend>
                    <label>
                        <input type="radio" name="role" value="client" required>
                        <strong>Client</strong>
                        <span>Je cherche un prestataire pour un service : coiffure, plomberie, cours…</span>
                    </label>
                    <label>
                        <input type="radio" name="role" value="prestataire" required>
                        <strong>Prestataire</strong>
                        <span>Je propose mes services. Mon profil sera vérifié par l'équipe avant la mise en ligne de mes offres.</span>
                    </label>
                </fieldset>
                <button type="submit" class="mq-btn is-green mq-auth-submit">Continuer vers mon espace</button>
            </form>
        </div>
    </main>
    <?= mqAuthAside('Le bon pro, près de chez vous.', 'Pour avoir les deux profils, il faudra créer un second compte.') ?>
</div>
</body>
</html>
