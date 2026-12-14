<?php
/** Pied de page des pages publiques. Attend : $user, $espaceUrl. */
$servicesUrl = $servicesUrl ?? APP_URL . '/pages/services.php';
?>
<footer class="mq-lp-foot">
    <div class="mq-lp-wrap">
        <p><strong><?= e(APP_NAME) ?></strong><br>Des prestataires vérifiés près de chez vous, et un paiement protégé jusqu'à la fin du travail.</p>
        <nav aria-label="Pied de page">
            <a href="<?= $servicesUrl ?>">Services</a>
            <a href="<?= APP_URL ?>/pages/comment-ca-marche.php">Comment ça marche</a>
            <?php if ($user): ?>
                <a href="<?= $espaceUrl ?>">Mon espace</a>
            <?php else: ?>
                <a href="<?= APP_URL ?>/pages/login.php">Connexion</a>
            <?php endif; ?>
        </nav>
    </div>
</footer>
