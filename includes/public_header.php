<?php
/**
 * En-tête des pages publiques (accueil, guide), repris de la maquette.
 * Attend : $user, $espaceUrl.
 */
$lpHome = basename($_SERVER['SCRIPT_NAME']) === 'index.php' ? '' : APP_URL . '/pages/index.php';
?>
<header class="mq-lp-top">
    <nav aria-label="Navigation principale">
        <a class="mq-logo" href="<?= APP_URL ?>/pages/index.php"><span class="mq-mark" aria-hidden="true">N</span><?= e(APP_NAME) ?></a>
        <div class="mq-lp-links">
            <a href="<?= $lpHome ?>#services">Services</a>
            <a href="<?= $lpHome ?>#paiement">Paiement sécurisé</a>
            <a href="<?= $lpHome ?>#prestataires">Devenir prestataire</a>
            <a href="<?= $lpHome ?>#questions">Questions</a>
        </div>
        <div class="mq-lp-acts">
            <?php if ($user): ?>
                <a href="<?= $espaceUrl ?>" class="mq-btn is-green">Mon espace</a>
            <?php else: ?>
                <a href="<?= APP_URL ?>/pages/login.php" class="mq-lp-login">Connexion</a>
                <a href="<?= APP_URL ?>/pages/register.php" class="mq-btn is-green">Créer un compte</a>
            <?php endif; ?>
        </div>
    </nav>
</header>
