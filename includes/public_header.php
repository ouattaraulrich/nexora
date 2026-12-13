<?php
/**
 * En-tête des pages publiques (accueil, guide).
 * Attend : $user, $espaceUrl. Les liens de section pointent vers l'accueil
 * quand on n'y est pas déjà.
 */
$lpHome = basename($_SERVER['SCRIPT_NAME']) === 'index.php' ? '' : APP_URL . '/pages/index.php';
?>
<!-- ============ EN-TÊTE ============ -->
<div class="nx-progress" aria-hidden="true"></div>
<header class="lp-nav" id="lpNav">
    <div class="container lp-nav-inner">
        <a class="lp-logo" href="<?= APP_URL ?>/pages/index.php" aria-label="<?= e(APP_NAME) ?>, accueil">
            <span class="nx-mark" aria-hidden="true"><?= e(mb_substr(APP_NAME, 0, 1)) ?></span>
            <?= e(APP_NAME) ?>
        </a>

        <nav class="lp-links" aria-label="Sections de la page">
            <a href="<?= $lpHome ?>#services">Services</a>
            <a href="<?= $lpHome ?>#fonctionnement">Paiement sécurisé</a>
            <a href="<?= $lpHome ?>#prestataires">Devenir prestataire</a>
            <a href="<?= $lpHome ?>#faq">Questions</a>
        </nav>

        <div class="lp-nav-actions">
            <?php if ($user): ?>
                <a href="<?= $espaceUrl ?>" class="btn btn-primary lp-btn">Mon espace</a>
            <?php else: ?>
                <a href="<?= APP_URL ?>/pages/login.php" class="lp-login">Connexion</a>
                <a href="<?= APP_URL ?>/pages/register.php" class="btn btn-primary lp-btn" data-magnetic>Créer un compte</a>
            <?php endif; ?>
        </div>
    </div>
</header>

