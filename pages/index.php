<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

$user = isLoggedIn() ? currentUser() : null;
$role = $user ? currentRole() : null;
$espaceUrl = APP_URL . ($role === 'admin' ? '/pages/admin/dashboard.php' : ($role === 'nouveau' ? '/pages/choose-role.php' : '/pages/dashboard.php'));

// Données réelles affichées sur l'accueil. Si la base ne répond pas, la page reste lisible.
$categories = [];
try {
    $db = getDB();
    $categories = $db->query("
        SELECT c.id_categorie, c.nom_categorie, c.icone_categorie,
               COUNT(DISTINCT p.id_prestation) AS nb_offres
        FROM Categorie c
        LEFT JOIN Service s    ON s.id_categorie = c.id_categorie
        LEFT JOIN Prestation p ON p.id_service = s.id_service AND p.est_active = 1
        GROUP BY c.id_categorie, c.nom_categorie, c.icone_categorie
        ORDER BY nb_offres DESC, c.id_categorie ASC
        LIMIT 8
    ")->fetchAll();

} catch (Throwable $e) {
    error_log('[Nexora] Accueil : ' . $e->getMessage());
}

$servicesUrl = APP_URL . '/pages/services.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME) ?> : le bon pro, près de chez vous</title>
    <meta name="description" content="Trouvez un prestataire vérifié à Abidjan : coiffure, plomberie, ménage, cours particuliers. Votre paiement reste bloqué jusqu'à la fin du travail.">
<?php require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body class="mq-lp">

<?php require __DIR__ . '/../includes/public_header.php'; ?>

<main>
<section class="mq-lp-hero">
    <div class="mq-lp-floor" aria-hidden="true"></div>
    <div class="mq-lp-wrap">
        <p class="mq-lp-place">Abidjan, Côte d'Ivoire</p>
        <h1>Le bon pro, près de chez vous.</h1>
        <div class="mq-lp-hero-cols">
            <div class="mq-lp-hero-text">
                <p class="mq-lp-lead"><span class="mq-desk">Coiffure, plomberie, ménage, cours particuliers… Réservez un prestataire vérifié dans votre quartier. Votre argent reste bloqué jusqu'à ce que le travail soit terminé.</span><span class="mq-mob">Réservez un prestataire vérifié dans votre quartier. Votre argent reste bloqué jusqu'à la fin du travail.</span></p>
                <form role="search" action="<?= $servicesUrl ?>" method="GET" class="mq-lp-search">
                    <label for="q" class="mq-sr">Ce que vous cherchez</label>
                    <input id="q" name="q" type="search" placeholder="Tresses, fuite d'eau…">
                    <button type="submit" class="mq-btn is-green">Trouver un pro</button>
                </form>
                <ul class="mq-lp-checks mq-desk">
                    <li>Prestataires validés par l'équipe</li>
                    <li>Paiement bloqué jusqu'à la fin</li>
                    <li>Contact direct sur WhatsApp</li>
                </ul>
            </div>
            <div class="mq-lp-stage">
                <div class="mq-lp-tilt">
                    <span class="mq-coin mq-lp-coin" aria-hidden="true">F</span>
                    <span class="mq-lp-float is-a mq-desk">Koffi, profil vérifié</span>
                    <span class="mq-lp-float is-b mq-desk">4,9 sur 5, 32 avis</span>
                    <figure class="mq-lp-ticket">
                        <div class="mq-lp-ticket-top"><span>Exemple de commande</span><small class="mq-desk">CMD-1042</small></div>
                        <div class="mq-lp-ticket-main">
                            <div><strong><span class="mq-desk">Réparation d'une fuite sous l'évier</span><span class="mq-mob">Réparation d'une fuite</span></strong><span>Plomberie, Riviera 3</span></div>
                            <span class="mq-lp-ticket-sum">15 000 <small>FCFA</small></span>
                        </div>
                        <div class="mq-lp-ticket-who mq-desk">
                            <div><span>AK</span>Awa, cliente</div>
                            <div><span class="is-black">15k</span>Séquestre <?= e(APP_NAME) ?></div>
                            <div><span class="is-ring">KB</span>Koffi, plombier</div>
                        </div>
                        <p class="mq-lp-ticket-note mq-desk">Koffi accepte la mission et se déplace à Riviera 3.</p>
                        <ol class="mq-lp-ticket-track">
                            <li><span class="mq-desk">Demande envoyée</span><span class="mq-mob">Envoyée</span></li>
                            <li><span class="mq-desk">15 000 FCFA bloqués</span><span class="mq-mob">Bloqués</span></li>
                            <li><span class="mq-desk">Mission acceptée</span><span class="mq-mob">Acceptée</span></li>
                            <li class="is-last"><span class="mq-desk">Koffi est payé</span><span class="mq-mob">Payé</span></li>
                        </ol>
                    </figure>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="mq-lp-sec mq-lp-services" id="services">
    <div class="mq-lp-wrap mq-lp-split">
        <div class="mq-lp-split-head">
            <h2 class="mq-lp-h2">Les services du quotidien</h2>
            <p>Choisissez une catégorie pour voir les offres et les prix des prestataires.</p>
            <a href="<?= $servicesUrl ?>">Voir tout le catalogue</a>
        </div>
        <ul class="mq-lp-cats">
            <?php foreach ($categories as $c): $n = (int)$c['nb_offres']; ?>
                <li><a href="<?= $servicesUrl ?>?categorie=<?= (int)$c['id_categorie'] ?>"><span><?= e($c['nom_categorie']) ?></span><small><?= $n ? $n . ' offre' . ($n > 1 ? 's' : '') : 'Bientôt' ?></small></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<div class="mq-lp-ribbons" aria-hidden="true">
    <div class="is-black">Paiement protégé <span>✱</span> Pros vérifiés <span>✱</span> Abidjan <span>✱</span> Contact WhatsApp <span>✱</span> Paiement protégé <span>✱</span> Pros vérifiés</div>
    <div class="is-green">Coiffure ✱ Plomberie ✱ Électricité ✱ Ménage ✱ Cours particuliers ✱ Jardinage ✱ Coiffure ✱ Plomberie</div>
</div>

<section class="mq-lp-escrow" id="paiement">
    <div class="mq-lp-wrap">
        <h2 class="mq-lp-h2">Votre argent est protégé du début à la fin</h2>
        <p class="mq-lp-sub">Le prestataire sait que vous pouvez payer. Vous savez qu'il ne sera payé qu'une fois le travail fait.</p>
        <ol class="mq-lp-steps">
            <li><span>1</span><h3>Choisissez votre prestataire</h3><p>Comparez les offres, les prix en FCFA et les notes laissées par les autres clients.</p></li>
            <li><span>2</span><h3>Payez, l'argent est mis de côté</h3><p>Le montant quitte votre portefeuille et reste bloqué. Annulé avant acceptation : vous êtes remboursé.</p></li>
            <li class="is-green"><span>3</span><h3>Travail terminé, le pro est payé</h3><p>La somme est versée au prestataire. Vous pouvez ensuite laisser un avis.</p></li>
        </ol>
    </div>
</section>

<section class="mq-lp-pro" id="prestataires">
    <div class="mq-lp-wrap">
        <div class="mq-lp-pro-text">
            <h2 class="mq-lp-h2">Vous avez un savoir-faire ? Trouvez des clients près de chez vous.</h2>
            <ul>
                <li>Publiez vos offres gratuitement et fixez vos prix.</li>
                <li>Le client paie avant que vous commenciez : l'argent vous attend.</li>
                <li>Votre profil est vérifié par notre équipe.</li>
                <li>Les avis de vos clients construisent votre réputation.</li>
            </ul>
            <a href="<?= $user ? $espaceUrl : APP_URL . '/pages/register.php' ?>" class="mq-btn is-green is-big">Devenir prestataire</a>
        </div>
        <div class="mq-lp-pro-stage" aria-hidden="true">
            <div class="mq-lp-pro-card">
                <div class="mq-lp-pro-who"><span>KB</span><div><strong>Koffi B.</strong>Plombier, Riviera</div><em>Vérifié</em></div>
                <div class="mq-lp-pro-wallet"><span>Portefeuille</span><strong>47 500</strong> <small>FCFA</small></div>
                <ul>
                    <li><b>+15 000</b>Paiement reçu, CMD-1042</li>
                    <li><b>+8 000</b>Paiement reçu, CMD-1031</li>
                    <li><b class="is-black">12 000</b>Bloqué, en cours chez Mariam</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="mq-lp-sec" id="questions">
    <div class="mq-lp-wrap mq-lp-split">
        <h2 class="mq-lp-h2 mq-lp-split-head">Vos questions</h2>
        <div class="mq-lp-faq">
            <details open><summary>Comment fonctionne le paiement sécurisé ?</summary><p>Le montant est retiré de votre portefeuille et mis de côté. Le prestataire le reçoit seulement lorsque la mission est terminée.</p></details>
            <details><summary>Que se passe-t-il si j'annule ?</summary><p>Tant que le prestataire n'a pas accepté, vous pouvez annuler et la somme revient dans votre portefeuille.</p></details>
            <details><summary>Comment devenir prestataire ?</summary><p>Créez un compte, choisissez le profil prestataire, puis publiez vos offres une fois votre profil vérifié.</p></details>
        </div>
    </div>
</section>

<section class="mq-lp-cta-sec">
    <div class="mq-lp-wrap mq-lp-cta">
        <h2>Un service à faire faire ?</h2>
        <p>Inscription gratuite. Vous ne payez que les prestations que vous réservez.</p>
        <div>
            <?php if ($user): ?>
                <a href="<?= $espaceUrl ?>" class="mq-btn is-black is-big">Aller à mon espace</a>
            <?php else: ?>
                <a href="<?= APP_URL ?>/pages/register.php" class="mq-btn is-black is-big">Créer mon compte</a>
                <a href="<?= APP_URL ?>/pages/login.php" class="mq-btn is-outline is-big">J'ai déjà un compte</a>
            <?php endif; ?>
        </div>
    </div>
</section>
</main>

<?php require __DIR__ . '/../includes/public_footer.php'; ?>
</body>
</html>
