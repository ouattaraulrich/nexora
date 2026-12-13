<?php
/** Pied de page des pages publiques. Attend : $user, $espaceUrl. */
$servicesUrl = $servicesUrl ?? APP_URL . '/pages/services.php';
?>
<!-- ============ PIED DE PAGE ============ -->
<footer class="lp-footer">
    <div class="container">
        <div class="row g-4" data-stagger>
            <div class="col-lg-5">
                <a class="lp-logo" href="<?= APP_URL ?>/pages/index.php">
                    <span class="nx-mark" aria-hidden="true"><?= e(mb_substr(APP_NAME, 0, 1)) ?></span>
                    <?= e(APP_NAME) ?>
                </a>
                <p class="mt-3 mb-0">Des prestataires vérifiés près de chez vous, et un paiement protégé jusqu'à la fin du travail.</p>
            </div>
            <div class="col-6 col-lg-3 offset-lg-1">
                <h3 class="lp-foot-h">Découvrir</h3>
                <ul>
                    <li><a href="<?= $servicesUrl ?>">Services</a></li>
                    <li><a href="<?= APP_URL ?>/pages/comment-ca-marche.php">Comment ça marche</a></li>
                    <li><a href="<?= APP_URL ?>/pages/index.php#faq">Questions fréquentes</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h3 class="lp-foot-h">Mon compte</h3>
                <ul>
                    <?php if ($user): ?>
                        <li><a href="<?= $espaceUrl ?>">Mon espace</a></li>
                    <?php else: ?>
                        <li><a href="<?= APP_URL ?>/pages/login.php">Connexion</a></li>
                        <li><a href="<?= APP_URL ?>/pages/register.php">Créer un compte</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <p class="lp-copy">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. Tous droits réservés.</p>
    </div>
</footer>

