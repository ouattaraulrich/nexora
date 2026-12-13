<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/guards.php';

requireRole('client');

$db = getDB();
$id_commande = (int)($_GET['id_commande'] ?? 0);
$userId = (int)$_SESSION['user_id'];

// Sécurité : Commande client terminée (Statut 2)
$stmt = $db->prepare("
    SELECT c.*, p.titre_prestation, u.prenom_utilisateur AS presta_prenom, u.nom_utilisateur AS presta_nom
    FROM Commande c
    JOIN cibler ci ON ci.id_commande = c.id_commande
    JOIN Prestation p ON p.id_prestation = ci.id_prestation
    JOIN Utilisateur u ON u.id_utilisateur = p.id_utilisateur
    WHERE c.id_commande = ? AND c.id_utilisateur = ? AND c.statut = ?
");
$stmt->execute([$id_commande, $userId, STATUT_TERMINEE]);
$commande = $stmt->fetch();

if (!$commande) {
    setFlash('error', 'Accès refusé ou commande non terminée.');
    redirect('/pages/dashboard.php');
}

// Doublon
$checkAvis = $db->prepare("SELECT id_avis FROM Avis WHERE id_commande = ?");
$checkAvis->execute([$id_commande]);
if ($checkAvis->fetch()) {
    setFlash('info', 'Avis déjà enregistré.');
    redirect('/pages/dashboard.php');
}
$presta = $commande['presta_prenom'] . ' ' . mb_substr((string)$commande['presta_nom'], 0, 1) . '.';
$notes  = [5 => 'Excellent', 4 => 'Très bien', 3 => 'Satisfaisant', 2 => 'Décevant', 1 => 'À éviter'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Noter la mission — <?= e(APP_NAME) ?></title>
<?php $extraCss = ['app.css']; require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<main class="container ax-main ax-slim">
    <a href="<?= APP_URL ?>/pages/dashboard.php" class="ax-back"><i class="bi bi-arrow-left" aria-hidden="true"></i> Mes commandes</a>
    <?= flashHtml() ?>

    <header class="ax-head">
        <div>
            <h1 class="ax-title">Comment s'est passée la mission&nbsp;?</h1>
            <p class="ax-sub">Votre note s'affiche sur l'offre de <?= e($presta) ?> et aide les prochains clients à choisir.</p>
        </div>
    </header>

    <div class="ax-panel ax-rate-ticket">
        <div class="ax-order">
            <div class="ax-order-main">
                <span class="ax-av is-indigo" aria-hidden="true"><?= e(initials($commande['presta_prenom'] . ' ' . $commande['presta_nom'])) ?></span>
                <div class="min-w-0">
                    <div class="ax-order-title"><?= e($commande['titre_prestation']) ?></div>
                    <div class="ax-order-meta">avec <?= e($presta) ?>, le <?= date('d/m/Y', strtotime($commande['date_commande'])) ?>, réf. CMD-<?= (int)$commande['id_commande'] ?></div>
                </div>
            </div>
            <ol class="ax-track list-unstyled m-0" aria-label="Suivi : mission terminée">
                <?php foreach (['Demande', 'Payée', 'Acceptée'] as $label): ?>
                    <li class="ax-track-step is-done"><span class="ax-track-dot"><i class="bi bi-check-lg" aria-hidden="true"></i></span><?= $label ?></li>
                <?php endforeach; ?>
                <li class="ax-track-step is-paid"><span class="ax-track-dot"><i class="bi bi-check-lg" aria-hidden="true"></i></span>Versée</li>
            </ol>
            <div class="ax-order-side">
                <div class="ax-order-amount"><?= formatMontant((float)$commande['montant_total']) ?> <small>FCFA</small></div>
            </div>
        </div>
    </div>

    <form action="<?= APP_URL ?>/actions/save_avis.php" method="POST" class="ax-panel ax-form">
        <?= csrfField() ?>
        <input type="hidden" name="id_commande" value="<?= $id_commande ?>">

        <div class="ax-panel-body ax-rate-box text-center" role="radiogroup" aria-labelledby="rateLegend">
            <p class="ax-rate-legend" id="rateLegend">Votre note</p>
            <div class="ax-rate">
                <?php foreach ($notes as $n => $txt): ?>
                    <input type="radio" id="s<?= $n ?>" name="note" value="<?= $n ?>" <?= $n === 5 ? 'required' : '' ?>>
                    <label for="s<?= $n ?>" data-txt="<?= e($txt) ?>" title="<?= e($txt) ?>"><i class="bi bi-star-fill" aria-hidden="true"></i><span class="visually-hidden"><?= $n ?> sur 5, <?= e($txt) ?></span></label>
                <?php endforeach; ?>
            </div>
            <div class="ax-rate-label" id="rating-label" aria-live="polite">Choisissez de 1 à 5 étoiles</div>
        </div>

        <div class="ax-panel-body pt-0">
            <label class="form-label" for="commentaire">Votre commentaire</label>
            <textarea name="commentaire" id="commentaire" class="form-control" maxlength="1000" required
                      placeholder="Ponctualité, qualité du travail, échanges avec <?= e($commande['presta_prenom']) ?>…"></textarea>
            <div class="ax-hint d-flex justify-content-between"><span>Restez factuel : il sera public.</span><span id="count">0 / 1000</span></div>
        </div>

        <div class="ax-form-foot">
            <a href="<?= APP_URL ?>/pages/dashboard.php" class="ax-link">Plus tard</a>
            <button type="submit" class="btn btn-primary ax-btn">Publier mon avis</button>
        </div>
    </form>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    const text = document.getElementById('rating-label');
    const inputs = document.querySelectorAll('.ax-rate input');
    const fallback = text.textContent;
    const show = (el) => {
        text.textContent = el ? el.dataset.txt : fallback;
        text.classList.toggle('is-set', !!el);
    };
    const current = () => {
        const c = document.querySelector('.ax-rate input:checked');
        return c ? document.querySelector('label[for="' + c.id + '"]') : null;
    };
    document.querySelectorAll('.ax-rate label').forEach(l => {
        l.addEventListener('mouseenter', () => show(l));
        l.addEventListener('mouseleave', () => show(current()));
    });
    inputs.forEach(i => i.addEventListener('change', () => show(current())));

    const ta = document.getElementById('commentaire'), count = document.getElementById('count');
    ta.addEventListener('input', () => { count.textContent = ta.value.length + ' / 1000'; });
})();
</script>
</body>
</html>
