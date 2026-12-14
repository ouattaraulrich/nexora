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
<?php require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body class="mq-auth-body">
<div class="mq-auth">
    <main class="mq-auth-main">
        <div class="mq-auth-box">
            <a href="<?= APP_URL ?>/pages/index.php" class="mq-auth-back">Retour à l'accueil</a>
            <div>
                <h1>Content de vous revoir</h1>
                <p class="mq-auth-lead">Connectez-vous pour suivre vos commandes et votre portefeuille.</p>
            </div>
            <?= flashHtml() ?>
            <form action="../actions/login_action.php" method="POST" class="mq-auth-form">
                <?= csrfField() ?>
                <div class="mq-field">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" name="email" id="email" placeholder="nom@exemple.com" required autocomplete="email" value="<?= e($_GET['email'] ?? '') ?>">
                </div>
                <div class="mq-field">
                    <label for="pwd">Mot de passe</label>
                    <input type="password" name="password" id="pwd" placeholder="Votre mot de passe" required autocomplete="current-password">
                </div>
                <button type="submit" class="mq-btn is-green mq-auth-submit">Se connecter</button>
            </form>
            <p class="mq-auth-switch">Pas encore de compte ? <a href="register.php">Créer un compte</a></p>
        </div>
    </main>
    <?= mqAuthAside('Le bon pro, près de chez vous.', 'Retrouvez vos demandes, vos paiements protégés et vos prestataires de confiance.') ?>
</div>
</body>
</html>
