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
$avis = [];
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

    $avis = $db->query("
        SELECT a.note, a.commentaire, u.prenom_utilisateur, u.nom_utilisateur,
               p.titre_prestation, c.nom_categorie
        FROM Avis a
        JOIN Utilisateur u ON u.id_utilisateur = a.id_utilisateur
        JOIN cibler ci     ON ci.id_commande = a.id_commande
        JOIN Prestation p  ON p.id_prestation = ci.id_prestation
        JOIN Service s     ON s.id_service = p.id_service
        JOIN Categorie c   ON c.id_categorie = s.id_categorie
        WHERE a.note >= 4 AND a.commentaire IS NOT NULL AND TRIM(a.commentaire) <> ''
        ORDER BY a.date_avis DESC
        LIMIT 3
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

<?php $extraCss = ['landing.css']; require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body class="lp">

<a class="visually-hidden-focusable lp-skip" href="#contenu">Aller au contenu</a>

<?php require __DIR__ . '/../includes/public_header.php'; ?>

<main id="contenu">

<!-- ============ HERO : fond noir, titre sur toute la largeur ============ -->
<section class="lp-hero" data-scene>
    <div class="lp-floor" aria-hidden="true"></div>
    <div class="container">
        <p class="lp-place lp-enter" style="--d:0ms"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i> Abidjan, Côte d'Ivoire</p>
        <h1 class="lp-title" data-split style="--split-delay:120ms">Le bon pro,<br>près de chez&nbsp;vous.</h1>

        <div class="row g-5 lp-hero-row">
            <div class="col-lg-5">
                <p class="lp-lead lp-enter" style="--d:650ms">
                    Coiffure, plomberie, ménage, cours particuliers… Réservez un prestataire vérifié dans votre quartier.
                    Votre argent reste bloqué jusqu'à ce que le travail soit terminé.
                </p>

                <form class="lp-search lp-enter" style="--d:780ms" action="<?= $servicesUrl ?>" method="GET" role="search">
                    <label class="visually-hidden" for="lpQ">Ce que vous cherchez</label>
                    <i class="bi bi-search lp-search-ico" aria-hidden="true"></i>
                    <input id="lpQ" type="search" name="q" placeholder="Tresses, fuite d'eau…" autocomplete="off">
                    <?php if ($categories): ?>
                        <label class="visually-hidden" for="lpCat">Catégorie</label>
                        <select id="lpCat" name="categorie">
                            <option value="0">Toutes catégories</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int)$c['id_categorie'] ?>"><?= e($c['nom_categorie']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary" data-magnetic>Trouver un pro</button>
                </form>

                <ul class="lp-proofs lp-enter" style="--d:900ms">
                    <li><i class="bi bi-patch-check-fill" aria-hidden="true"></i> Prestataires validés par l'équipe</li>
                    <li><i class="bi bi-shield-lock-fill" aria-hidden="true"></i> Paiement bloqué jusqu'à la fin</li>
                    <li><i class="bi bi-whatsapp" aria-hidden="true"></i> Contact direct sur WhatsApp</li>
                </ul>
            </div>

            <!-- Exemple de commande animé : le trajet de l'argent -->
            <div class="col-lg-7">
                <div class="lp-stage">
                <div class="lp-stage-sway">
                <div class="lp-stage-inner" data-scene-target>
                    <span class="nx-float lp-f1"><span class="c3d" style="--s:78px;--t:10px;--spin:6s"></span></span>
                    <span class="nx-float lp-f2"><span class="c3d is-dark" style="--s:54px;--t:8px;--spin:4.6s"></span></span>
                    <span class="nx-float lp-f3"><span class="c3d" style="--s:34px;--t:5px;--spin:3.4s"></span></span>
                    <div class="lp-chip3d lp-chip-a" aria-hidden="true"><i class="bi bi-patch-check-fill"></i> Koffi, profil vérifié</div>
                    <div class="lp-chip3d lp-chip-b" aria-hidden="true"><i class="bi bi-star-fill"></i> 4,9 sur 5, 32 avis</div>
                <figure class="lp-ticket" id="lpTicket" data-step="0" aria-label="Exemple : le trajet de votre paiement">
                    <div class="lp-ticket-head">
                        <span class="lp-tag">Exemple de commande</span>
                        <span class="lp-ref">CMD-1042</span>
                    </div>

                    <div class="lp-ticket-job">
                        <span class="lp-job-ico" aria-hidden="true"><i class="bi bi-droplet-fill"></i></span>
                        <div>
                            <strong>Réparation d'une fuite sous l'évier</strong>
                            <span>Plomberie, Riviera 3</span>
                        </div>
                        <span class="lp-amount">15&nbsp;000 <small>FCFA</small></span>
                    </div>

                    <div class="lp-flow" aria-hidden="true">
                        <div class="lp-flow-node lp-node-client"><span>AK</span><em>Awa, cliente</em></div>
                        <div class="lp-flow-node lp-node-escrow"><span><i class="bi bi-shield-lock-fill"></i></span><em>Séquestre <?= e(APP_NAME) ?></em></div>
                        <div class="lp-flow-node lp-node-pro"><span>KB</span><em>Koffi, plombier</em></div>
                        <div class="lp-flow-track"><i class="lp-coin"><span class="c3d" style="--s:32px;--t:5px;--spin:1.6s"></span></i></div>
                    </div>

                    <p class="lp-ticket-state" aria-live="polite" id="lpState">Awa envoie sa demande à Koffi.</p>

                    <ol class="lp-steps">
                        <li data-i="1"><i class="bi bi-send-fill" aria-hidden="true"></i> Demande envoyée</li>
                        <li data-i="2"><i class="bi bi-shield-lock-fill" aria-hidden="true"></i> 15 000 FCFA bloqués</li>
                        <li data-i="3"><i class="bi bi-hand-thumbs-up-fill" aria-hidden="true"></i> Mission acceptée</li>
                        <li data-i="4"><i class="bi bi-cash-coin" aria-hidden="true"></i> Koffi est payé</li>
                    </ol>

                    <button type="button" class="lp-replay" id="lpReplay"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Revoir l'exemple</button>
                </figure>
                </div>
                </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ CATÉGORIES : un index, pas des cartes ============ -->
<?php if ($categories): ?>
<section class="lp-section lp-after-hero" id="services">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-4">
                <h2 class="lp-h2">Les services du quotidien</h2>
                <p class="lp-intro" data-reveal>Choisissez une catégorie pour voir les offres et les prix des prestataires.</p>
                <a class="lp-more" data-reveal style="--d:120ms" href="<?= $servicesUrl ?>">Voir tout le catalogue <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="col-lg-8">
                <ul class="lp-index" data-stagger>
                    <?php foreach ($categories as $c): $n = (int)$c['nb_offres']; ?>
                        <li>
                            <a href="<?= $servicesUrl ?>?categorie=<?= (int)$c['id_categorie'] ?>">
                                <span class="lp-index-ico" aria-hidden="true"><i class="bi <?= e($c['icone_categorie'] ?: 'bi-tag') ?>"></i></span>
                                <span class="lp-index-name"><?= e($c['nom_categorie']) ?></span>
                                <span class="lp-index-count"><?= $n > 0 ? $n . ' offre' . ($n > 1 ? 's' : '') : 'Bientôt' ?></span>
                                <i class="bi bi-arrow-up-right lp-index-go" aria-hidden="true"></i>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>


<!-- ============ RUBANS : défilement continu, décoratif ============ -->
<div class="lp-ribbons" aria-hidden="true">
    <div class="lp-ribbon is-black"><div class="lp-ribbon-track"><span>Paiement protégé</span><span class="is-star"><i class="bi bi-asterisk"></i></span><span>Pros vérifiés</span><span class="is-star"><i class="bi bi-asterisk"></i></span><span>Abidjan</span><span class="is-star"><i class="bi bi-asterisk"></i></span><span>Contact WhatsApp</span><span class="is-star"><i class="bi bi-asterisk"></i></span><span>Paiement protégé</span><span class="is-star"><i class="bi bi-asterisk"></i></span><span>Pros vérifiés</span><span class="is-star"><i class="bi bi-asterisk"></i></span><span>Abidjan</span><span class="is-star"><i class="bi bi-asterisk"></i></span><span>Contact WhatsApp</span><span class="is-star"><i class="bi bi-asterisk"></i></span></div></div>
    <div class="lp-ribbon is-green"><div class="lp-ribbon-track"><span><i class="bi bi-scissors"></i> Coiffure</span><span><i class="bi bi-droplet-fill"></i> Plomberie</span><span class="is-coin"><span class="c3d" style="--s:30px;--t:5px;--spin:2.6s"></span></span><span><i class="bi bi-lightning-charge-fill"></i> Électricité</span><span><i class="bi bi-stars"></i> Ménage</span><span class="is-coin"><span class="c3d is-dark" style="--s:30px;--t:5px;--spin:3s"></span></span><span><i class="bi bi-book-fill"></i> Cours particuliers</span><span><i class="bi bi-flower1"></i> Jardinage</span><span><i class="bi bi-scissors"></i> Coiffure</span><span><i class="bi bi-droplet-fill"></i> Plomberie</span><span class="is-coin"><span class="c3d" style="--s:30px;--t:5px;--spin:2.6s"></span></span><span><i class="bi bi-lightning-charge-fill"></i> Électricité</span><span><i class="bi bi-stars"></i> Ménage</span><span class="is-coin"><span class="c3d is-dark" style="--s:30px;--t:5px;--spin:3s"></span></span><span><i class="bi bi-book-fill"></i> Cours particuliers</span><span><i class="bi bi-flower1"></i> Jardinage</span></div></div>
</div>

<!-- ============ PAIEMENT SÉCURISÉ : le trajet en trois segments ============ -->
<section class="lp-section lp-how <?= $categories ? '' : 'lp-after-hero' ?>" id="fonctionnement">
    <div class="container">
        <div class="lp-head">
            <h2 class="lp-h2">Votre argent est protégé du début à la fin</h2>
            <p data-reveal>Le prestataire sait que vous pouvez payer. Vous savez qu'il ne sera payé qu'une fois le travail fait.</p>
        </div>
        <div class="lp-how-track">
        <span class="lp-how-coin" aria-hidden="true"><span class="c3d" style="--s:40px;--t:6px;--spin:1.2s"></span></span>
        <ol class="lp-how-steps" data-stagger>
            <li>
                <span class="lp-how-n">1</span>
                <h3>Choisissez votre prestataire</h3>
                <p>Comparez les offres, les prix en FCFA et les notes laissées par les autres clients.</p>
            </li>
            <li>
                <span class="lp-how-n">2</span>
                <h3>Payez, l'argent est mis de côté</h3>
                <p>Le montant quitte votre portefeuille <?= e(APP_NAME) ?> et reste bloqué. Si la demande est annulée avant d'être acceptée, vous êtes remboursé.</p>
            </li>
            <li>
                <span class="lp-how-n">3</span>
                <h3>Travail terminé, le pro est payé</h3>
                <p>Quand la mission est terminée, la somme est versée au prestataire. Vous pouvez ensuite laisser un avis.</p>
            </li>
        </ol>
        </div>
        <p class="lp-how-more" data-reveal><a class="lp-more" href="<?= APP_URL ?>/pages/comment-ca-marche.php">Voir le guide complet <i class="bi bi-arrow-right" aria-hidden="true"></i></a></p>
    </div>
</section>

<!-- ============ PRESTATAIRES : bande noire ============ -->
<section class="lp-section lp-dark" id="prestataires">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                <h2 class="lp-h2">Vous avez un savoir-faire&nbsp;? Trouvez des clients près de chez vous.</h2>
                <ul class="lp-pro-list" data-stagger="left">
                    <li><i class="bi bi-check-lg" aria-hidden="true"></i> Publiez vos offres gratuitement et fixez vos prix.</li>
                    <li><i class="bi bi-check-lg" aria-hidden="true"></i> Le client paie avant que vous commenciez : l'argent vous attend.</li>
                    <li><i class="bi bi-check-lg" aria-hidden="true"></i> Votre profil est vérifié par notre équipe, un gage de confiance pour vos clients.</li>
                    <li><i class="bi bi-check-lg" aria-hidden="true"></i> Les avis de vos clients construisent votre réputation.</li>
                </ul>
                <a href="<?= APP_URL ?>/pages/register.php" class="btn btn-primary lp-btn-lg" data-magnetic data-reveal style="--d:300ms">Devenir prestataire</a>
            </div>
            <div class="col-lg-6">
                <div class="lp-pro-wrap" data-reveal="right">
                <span class="nx-float lp-pf1"><span class="c3d" style="--s:64px;--t:9px"></span></span>
                <span class="nx-float lp-pf2"><span class="c3d" style="--s:38px;--t:6px;--spin:3.8s"></span></span>
                <div class="lp-pro-card" aria-hidden="true" data-tilt="9">
                    <div class="lp-pro-id">
                        <span class="lp-pro-av">KB</span>
                        <div>
                            <strong>Koffi B.</strong>
                            <span>Plombier, Riviera</span>
                        </div>
                        <span class="lp-pro-ok"><i class="bi bi-patch-check-fill"></i> Vérifié</span>
                    </div>
                    <div class="lp-pro-wallet">
                        <span>Portefeuille</span>
                        <strong data-count>47 500 <small>FCFA</small></strong>
                    </div>
                    <ul class="lp-pro-feed" data-stagger="left" style="--d:500ms">
                        <li><span class="in">+15 000</span> Paiement reçu, CMD-1042</li>
                        <li><span class="in">+8 000</span> Paiement reçu, CMD-1031</li>
                        <li><span class="wait">12 000</span> Bloqué, en cours chez Mariam</li>
                    </ul>
                </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ AVIS RÉELS ============ -->
<?php if ($avis): ?>
<section class="lp-section">
    <div class="container">
        <div class="lp-head">
            <h2 class="lp-h2">Ce que disent les clients</h2>
            <p data-reveal>Avis laissés après des missions terminées sur <?= e(APP_NAME) ?>.</p>
        </div>
        <div class="row g-4" data-stagger="flip">
            <?php foreach ($avis as $a): ?>
                <div class="col-md-4">
                    <blockquote class="lp-quote">
                        <div class="lp-stars" aria-label="<?= (int)$a['note'] ?> sur 5">
                            <?php for ($i = 1; $i <= 5; $i++): ?><i class="bi bi-star<?= $i <= (int)$a['note'] ? '-fill' : '' ?>" aria-hidden="true"></i><?php endfor; ?>
                        </div>
                        <p>« <?= e($a['commentaire']) ?> »</p>
                        <footer><?= e($a['prenom_utilisateur']) ?> <?= e(mb_substr((string)$a['nom_utilisateur'], 0, 1)) ?>., <?= e($a['nom_categorie']) ?></footer>
                    </blockquote>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ============ FAQ ============ -->
<section class="lp-section lp-faq-wrap" id="faq">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-4">
                <h2 class="lp-h2">Vos questions</h2>
                <p class="lp-intro" data-reveal>Une autre question ? Le bouton d'aide en bas à droite vous répond tout de suite.</p>
            </div>
            <div class="col-lg-8">
                <div class="lp-faq" data-stagger>
                    <details open>
                        <summary>Comment fonctionne le paiement sécurisé&nbsp;?</summary>
                        <p>Quand vous payez une commande, le montant est retiré de votre portefeuille et mis de côté. Le prestataire le reçoit seulement lorsque la mission est terminée.</p>
                    </details>
                    <details>
                        <summary>Que se passe-t-il si j'annule&nbsp;?</summary>
                        <p>Tant que le prestataire n'a pas accepté votre demande, vous pouvez l'annuler. Si vous aviez déjà payé, la somme revient dans votre portefeuille.</p>
                    </details>
                    <details>
                        <summary>Comment ajouter de l'argent à mon portefeuille&nbsp;?</summary>
                        <p>Depuis la page Portefeuille de votre espace, choisissez le montant à recharger. Les montants sont en francs CFA.</p>
                    </details>
                    <details>
                        <summary>Comment devenir prestataire&nbsp;?</summary>
                        <p>Créez un compte et choisissez le profil prestataire. Notre équipe vérifie votre profil, puis vous pouvez publier vos offres.</p>
                    </details>
                    <details>
                        <summary>Comment contacter mon prestataire&nbsp;?</summary>
                        <p>Une fois la demande envoyée, un bouton WhatsApp apparaît dans votre tableau de bord pour lui écrire directement.</p>
                    </details>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ APPEL FINAL : bande verte ============ -->
<section class="lp-section pt-0">
    <div class="container">
        <div class="lp-final" data-reveal="zoom">
            <span class="nx-float lp-ff1"><span class="c3d is-dark" style="--s:70px;--t:9px;--spin:7s"></span></span>
            <span class="nx-float lp-ff2"><span class="c3d is-dark" style="--s:44px;--t:6px;--spin:4s"></span></span>
            <span class="nx-float lp-ff3"><span class="c3d" style="--s:52px;--t:7px;--spin:5s"></span></span>
            <span class="nx-float lp-ff4"><span class="c3d is-dark" style="--s:30px;--t:5px;--spin:3s"></span></span>
            <h2 class="lp-h2">Un service à faire faire&nbsp;?</h2>
            <p>Inscription gratuite. Vous ne payez que les prestations que vous réservez.</p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <?php if ($user): ?>
                    <a href="<?= $servicesUrl ?>" class="btn lp-btn-light" data-magnetic>Voir les services</a>
                <?php else: ?>
                    <a href="<?= APP_URL ?>/pages/register.php" class="btn lp-btn-light" data-magnetic>Créer mon compte</a>
                    <a href="<?= APP_URL ?>/pages/login.php" class="btn lp-btn-ghost" data-magnetic>J'ai déjà un compte</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

</main>

<?php require __DIR__ . '/../includes/public_footer.php'; ?>

<!-- ============ ASSISTANT ============ -->
<button type="button" id="botBtn" class="lp-bot-btn" aria-label="Ouvrir l'assistant" aria-expanded="false" aria-controls="botWindow">
    <i class="bi bi-chat-dots-fill" aria-hidden="true"></i>
</button>

<section id="botWindow" class="lp-bot" role="dialog" aria-label="Assistant <?= e(APP_NAME) ?>" hidden>
    <header class="lp-bot-head">
        <span><i class="bi bi-stars" aria-hidden="true"></i> Assistant <?= e(APP_NAME) ?></span>
        <button type="button" class="lp-bot-close" id="botClose" aria-label="Fermer l'assistant"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>
    <div id="chatBody" class="lp-bot-body" aria-live="polite">
        <div class="lp-bubble">Bonjour ! Je réponds à vos questions sur <?= e(APP_NAME) ?> : services, paiement, inscription…</div>
    </div>
    <form class="lp-bot-form" id="botForm">
        <label class="visually-hidden" for="botInput">Votre question</label>
        <input type="text" id="botInput" class="form-control" placeholder="Posez votre question…" maxlength="500" autocomplete="off">
        <button type="submit" class="btn btn-primary" aria-label="Envoyer"><i class="bi bi-send-fill" aria-hidden="true"></i></button>
    </form>
</section>

<script>
/* --- Exemple de commande : le trajet de l'argent, en 4 étapes --- */
(function () {
    const ticket = document.getElementById('lpTicket');
    const state = document.getElementById('lpState');
    const replay = document.getElementById('lpReplay');
    const texts = [
        'Awa envoie sa demande à Koffi.',
        'Demande envoyée à Koffi.',
        'Awa paie : 15 000 FCFA sont bloqués, Koffi ne peut pas encore y toucher.',
        'Koffi accepte la mission et se déplace à Riviera 3.',
        'Fuite réparée : les 15 000 FCFA sont versés à Koffi.'
    ];
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let timer = null;

    function show(step) {
        ticket.dataset.step = step;
        state.textContent = texts[step];
    }
    function play() {
        clearTimeout(timer);
        if (reduce) { show(4); return; }
        let step = 0;
        show(0);
        const next = () => {
            step++;
            show(step);
            if (step < 4) timer = setTimeout(next, 1700);
        };
        timer = setTimeout(next, 900);
    }
    replay.addEventListener('click', play);

    // Démarre quand l'exemple devient visible
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            if (entries[0].isIntersecting) { play(); io.disconnect(); }
        }, { threshold: 0.4 });
        io.observe(ticket);
    } else {
        play();
    }
})();

/* --- Assistant --- */
(function () {
    const win = document.getElementById('botWindow');
    const btn = document.getElementById('botBtn');
    const body = document.getElementById('chatBody');
    const input = document.getElementById('botInput');
    const csrfToken = <?= json_encode(csrfToken()) ?>;

    function toggle(open) {
        const willOpen = open ?? win.hidden;
        win.hidden = !willOpen;
        btn.setAttribute('aria-expanded', String(willOpen));
        if (willOpen) input.focus(); else btn.focus();
    }
    btn.addEventListener('click', () => toggle());
    document.getElementById('botClose').addEventListener('click', () => toggle(false));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !win.hidden) toggle(false); });

    // textContent (et non innerHTML) : le texte n'est jamais interprété comme du HTML
    function addBubble(text, fromUser) {
        const div = document.createElement('div');
        div.className = 'lp-bubble' + (fromUser ? ' is-me' : '');
        div.textContent = text;
        body.appendChild(div);
        body.scrollTop = body.scrollHeight;
        return div;
    }

    document.getElementById('botForm').addEventListener('submit', (e) => {
        e.preventDefault();
        const text = input.value.trim();
        if (!text) return;
        addBubble(text, true);
        input.value = '';
        const wait = addBubble('…', false);
        wait.classList.add('is-wait');

        fetch('<?= APP_URL ?>/actions/bot_engine.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
            body: JSON.stringify({ message: text })
        })
        .then(res => res.json())
        .then(data => { wait.remove(); addBubble(data.reply || 'Pas de réponse pour le moment. Réessayez.', false); })
        .catch(() => { wait.remove(); addBubble('Connexion impossible. Vérifiez votre réseau et réessayez.', false); });
    });
})();
</script>
</body>
</html>
