<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$user = isLoggedIn() ? currentUser() : null;
$role = $user ? currentRole() : null;
$espaceUrl = APP_URL . ($role === 'admin' ? '/pages/admin/dashboard.php' : ($role === 'nouveau' ? '/pages/choose-role.php' : '/pages/dashboard.php'));

// Les deux parcours, étape par étape, tels qu'ils fonctionnent sur le site
$parcours = [
    'client' => [
        'label' => 'Je cherche un service',
        'steps' => [
            ['Créez votre compte', "Indiquez votre quartier, puis choisissez le profil client. C'est gratuit."],
            ['Rechargez votre portefeuille', 'Ajoutez le montant de votre choix, en francs CFA, depuis la page Portefeuille.'],
            ['Choisissez une prestation', 'Filtrez par catégorie, comparez les prix et les notes laissées par les autres clients, puis commandez.'],
            ['Payez en sécurité', "Depuis votre tableau de bord, payez la commande : le montant est bloqué. Le prestataire voit que c'est payé, mais ne peut pas encore y toucher."],
            ['Échangez avec le prestataire', "Quand il accepte la mission, contactez-le directement sur WhatsApp pour caler le rendez-vous."],
            ['Mission terminée, donnez votre avis', "Le prestataire déclare la mission terminée et reçoit l'argent bloqué. Vous pouvez alors le noter."],
        ],
        'note' => "Changement de programme ? Tant que le prestataire n'a pas accepté, vous pouvez annuler : si vous aviez payé, l'argent revient dans votre portefeuille.",
    ],
    'prestataire' => [
        'label' => 'Je propose mes services',
        'steps' => [
            ['Créez votre compte', 'Indiquez votre quartier, puis choisissez le profil prestataire.'],
            ['Faites valider votre profil', "Notre équipe vérifie chaque prestataire avant qu'il puisse publier. C'est ce qui rassure vos futurs clients."],
            ['Publiez vos prestations', 'Décrivez ce que vous faites, choisissez la catégorie et fixez votre prix en FCFA.'],
            ['Recevez des demandes', 'Les demandes arrivent dans votre tableau de bord. Acceptez celles qui vous conviennent, refusez les autres.'],
            ['Réalisez la mission', "Avant de vous déplacer, vérifiez que le client a payé : l'argent est déjà bloqué pour vous."],
            ['Soyez payé', 'Déclarez la mission terminée : le montant arrive aussitôt dans votre portefeuille.'],
        ],
        'note' => 'Les avis de vos clients apparaissent sur vos prestations et sur votre page « Mes avis ». Ils construisent votre réputation.',
    ],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comment ça marche — <?= e(APP_NAME) ?></title>
    <meta name="description" content="Le fonctionnement de <?= e(APP_NAME) ?> étape par étape, pour les clients et pour les prestataires.">
<?php require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body class="mq-lp">

<?php require __DIR__ . '/../includes/public_header.php'; ?>

<main>
<section class="mq-lp-hero is-short">
    <div class="mq-lp-floor" aria-hidden="true"></div>
    <div class="mq-lp-wrap">
        <p class="mq-lp-place">Le guide</p>
        <h1>Comment ça marche</h1>
        <p class="mq-lp-lead">Que vous cherchiez un pro ou que vous en soyez un, voici chaque étape, de l'inscription au paiement.</p>
    </div>
</section>

<?php foreach ($parcours as $key => $p): ?>
<section class="mq-lp-sec mq-gd<?= $key === 'prestataire' ? ' is-grey' : '' ?>">
    <div class="mq-lp-wrap mq-lp-split">
        <div class="mq-lp-split-head">
            <h2 class="mq-lp-h2"><?= e($p['label']) ?></h2>
            <p><?= e($p['note']) ?></p>
        </div>
        <ol class="mq-gd-steps">
            <?php foreach ($p['steps'] as $i => [$title, $text]): ?>
                <li><span><?= $i + 1 ?></span><div><h3><?= e($title) ?></h3><p><?= e($text) ?></p></div></li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>
<?php endforeach; ?>

<section class="mq-lp-escrow">
    <div class="mq-lp-wrap">
        <h2 class="mq-lp-h2">Où est l'argent, à chaque étape ?</h2>
        <p class="mq-lp-sub">Annulation avant acceptation : l'argent bloqué revient au client.</p>
        <ol class="mq-lp-steps">
            <li><span>1</span><h3>Dans le portefeuille du client</h3><p>Après la recharge, tant que rien n'est payé.</p></li>
            <li><span>2</span><h3>Bloqué par <?= e(APP_NAME) ?></h3><p>Dès que le client paie la commande, et pendant toute la mission.</p></li>
            <li class="is-green"><span>3</span><h3>Chez le prestataire</h3><p>Quand il déclare la mission terminée.</p></li>
        </ol>
    </div>
</section>

<section class="mq-lp-cta-sec">
    <div class="mq-lp-wrap mq-lp-cta">
        <h2>Prêt à commencer ?</h2>
        <p>L'inscription prend une minute.</p>
        <div>
            <?php if ($user): ?>
                <a href="<?= $espaceUrl ?>" class="mq-btn is-black is-big">Aller à mon espace</a>
            <?php else: ?>
                <a href="<?= APP_URL ?>/pages/register.php" class="mq-btn is-black is-big">Créer mon compte</a>
                <a href="<?= APP_URL ?>/pages/index.php#questions" class="mq-btn is-outline is-big">Lire les questions</a>
            <?php endif; ?>
        </div>
    </div>
</section>
</main>

<?php require __DIR__ . '/../includes/public_footer.php'; ?>
</body>
</html>
