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
        'icon'  => 'bi-search',
        'steps' => [
            ['bi-person-plus-fill', 'Créez votre compte', "Indiquez votre quartier, puis choisissez le profil client. C'est gratuit."],
            ['bi-wallet2', 'Rechargez votre portefeuille', 'Ajoutez le montant de votre choix, en francs CFA, depuis la page Portefeuille.'],
            ['bi-grid-1x2-fill', 'Choisissez une prestation', 'Filtrez par catégorie, comparez les prix et les notes laissées par les autres clients, puis commandez.'],
            ['bi-shield-lock-fill', 'Payez en sécurité', "Depuis votre tableau de bord, payez la commande : le montant est bloqué. Le prestataire voit que c'est payé, mais ne peut pas encore y toucher."],
            ['bi-whatsapp', 'Échangez avec le prestataire', "Quand il accepte la mission, contactez-le directement sur WhatsApp pour caler le rendez-vous."],
            ['bi-star-fill', 'Mission terminée, donnez votre avis', "Le prestataire déclare la mission terminée et reçoit l'argent bloqué. Vous pouvez alors le noter."],
        ],
        'note' => "Changement de programme ? Tant que le prestataire n'a pas accepté, vous pouvez annuler : si vous aviez payé, l'argent revient dans votre portefeuille.",
    ],
    'prestataire' => [
        'label' => 'Je propose mes services',
        'icon'  => 'bi-tools',
        'steps' => [
            ['bi-person-plus-fill', 'Créez votre compte', 'Indiquez votre quartier, puis choisissez le profil prestataire.'],
            ['bi-patch-check-fill', 'Faites valider votre profil', "Notre équipe vérifie chaque prestataire avant qu'il puisse publier. C'est ce qui rassure vos futurs clients."],
            ['bi-plus-square-fill', 'Publiez vos prestations', 'Décrivez ce que vous faites, choisissez la catégorie et fixez votre prix en FCFA.'],
            ['bi-bell-fill', 'Recevez des demandes', 'Les demandes arrivent dans votre tableau de bord. Acceptez celles qui vous conviennent, refusez les autres.'],
            ['bi-tools', 'Réalisez la mission', "Avant de vous déplacer, vérifiez que le client a payé : l'argent est déjà bloqué pour vous."],
            ['bi-cash-coin', 'Soyez payé', 'Déclarez la mission terminée : le montant arrive aussitôt dans votre portefeuille.'],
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
    <meta name="theme-color" content="#4f46e5">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,500..900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/nexora.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/landing.css">
</head>
<body class="lp">

<a class="visually-hidden-focusable lp-skip" href="#contenu">Aller au contenu</a>

<?php require __DIR__ . '/../includes/public_header.php'; ?>

<main id="contenu">

<section class="lp-hero gd-hero">
    <div class="lp-hero-glow" aria-hidden="true"></div>
    <div class="container">
        <h1 class="lp-title gd-title">Comment ça marche</h1>
        <p class="lp-lead">Que vous cherchiez un pro ou que vous en soyez un, voici chaque étape, de l'inscription au paiement.</p>

        <div class="gd-tabs" role="tablist" aria-label="Choisir un parcours">
            <?php $first = true; foreach ($parcours as $key => $p): ?>
                <button class="gd-tab <?= $first ? 'active' : '' ?>" id="tab-<?= $key ?>" data-bs-toggle="tab" data-bs-target="#pane-<?= $key ?>"
                        type="button" role="tab" aria-controls="pane-<?= $key ?>" aria-selected="<?= $first ? 'true' : 'false' ?>">
                    <i class="bi <?= $p['icon'] ?>" aria-hidden="true"></i> <?= e($p['label']) ?>
                </button>
            <?php $first = false; endforeach; ?>
        </div>
    </div>
</section>

<section class="gd-body">
    <div class="container">
        <div class="row g-5">
        <div class="col-lg-7">
        <div class="tab-content">
            <?php $first = true; foreach ($parcours as $key => $p): ?>
                <div class="tab-pane fade <?= $first ? 'show active' : '' ?>" id="pane-<?= $key ?>" role="tabpanel" aria-labelledby="tab-<?= $key ?>" tabindex="0">
                    <ol class="gd-steps">
                        <?php foreach ($p['steps'] as $i => [$icon, $title, $text]): ?>
                            <li class="gd-step">
                                <span class="gd-num" aria-hidden="true"><?= $i + 1 ?></span>
                                <div class="gd-card">
                                    <span class="gd-ico" aria-hidden="true"><i class="bi <?= $icon ?>"></i></span>
                                    <div>
                                        <h2><?= e($title) ?></h2>
                                        <p><?= e($text) ?></p>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                    <p class="gd-note"><i class="bi bi-info-circle-fill" aria-hidden="true"></i> <?= e($p['note']) ?></p>
                </div>
            <?php $first = false; endforeach; ?>
        </div>
        </div>

        <aside class="col-lg-5">
            <div class="gd-money">
                <h2>Où est l'argent, à chaque étape&nbsp;?</h2>
                <ol>
                    <li>
                        <span class="gd-money-ico" aria-hidden="true"><i class="bi bi-wallet2"></i></span>
                        <div><strong>Dans le portefeuille du client</strong>Après la recharge, tant que rien n'est payé.</div>
                    </li>
                    <li>
                        <span class="gd-money-ico is-lock" aria-hidden="true"><i class="bi bi-shield-lock-fill"></i></span>
                        <div><strong>Bloqué par <?= e(APP_NAME) ?></strong>Dès que le client paie la commande, et pendant toute la mission.</div>
                    </li>
                    <li>
                        <span class="gd-money-ico is-paid" aria-hidden="true"><i class="bi bi-cash-coin"></i></span>
                        <div><strong>Chez le prestataire</strong>Quand il déclare la mission terminée.</div>
                    </li>
                </ol>
                <p>Annulation avant acceptation : l'argent bloqué revient au client.</p>
            </div>
        </aside>
        </div>
    </div>
</section>

<section class="lp-section pt-0">
    <div class="container">
        <div class="lp-final">
            <h2 class="lp-h2">Prêt à commencer&nbsp;?</h2>
            <p>L'inscription prend une minute.</p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <?php if ($user): ?>
                    <a href="<?= $espaceUrl ?>" class="btn lp-btn-light">Aller à mon espace</a>
                <?php else: ?>
                    <a href="<?= APP_URL ?>/pages/register.php" class="btn lp-btn-light">Créer mon compte</a>
                    <a href="<?= APP_URL ?>/pages/index.php#faq" class="btn lp-btn-ghost">Lire les questions fréquentes</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

</main>

<?php require __DIR__ . '/../includes/public_footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    const nav = document.getElementById('lpNav');
    const onScroll = () => nav.classList.toggle('is-scrolled', window.scrollY > 8);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
})();
</script>
</body>
</html>
