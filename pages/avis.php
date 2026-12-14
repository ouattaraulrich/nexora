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
<?php require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body class="mq-app">
<?php include __DIR__ . '/../includes/navbar.php';
$prestaNom = trim($commande['presta_prenom'] . ' ' . $commande['presta_nom']);
$star = 'M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5-4.8-4.6 6.6-.9z';
?>

<main class="mq-main is-client mq-rate-page">
    <div class="mq-narrow">
        <a href="<?= APP_URL ?>/pages/dashboard.php" class="mq-back">Retour à mes commandes</a>
        <?= flashHtml() ?>

        <div class="mq-head is-tight">
            <div>
                <h1 class="mq-h1">Comment s'est passée la mission ?</h1>
                <p class="mq-lead">Votre note s'affiche sur l'offre de <?= e($commande['presta_prenom']) ?><span class="mq-desk"> et aide les autres clients à choisir</span>.</p>
            </div>
        </div>

        <div class="mq-ticket">
            <span class="mq-av" aria-hidden="true"><?= e(initials($prestaNom)) ?></span>
            <div class="mq-order-text"><strong><?= e($commande['titre_prestation']) ?></strong><span>avec <?= e($prestaNom) ?><span class="mq-desk">, le <?= date('d/m/Y', strtotime($commande['date_commande'])) ?></span>, réf. CMD-<?= (int)$commande['id_commande'] ?></span></div>
            <ol class="mq-track" aria-label="Suivi : mission terminée">
                <li class="is-on">Demande</li><li class="is-on">Payée</li><li class="is-on">Acceptée</li><li class="is-paid">Versée</li>
            </ol>
            <span class="mq-amount"><?= formatMontant((float)$commande['montant_total']) ?> <small class="mq-desk">FCFA</small></span>
        </div>

        <form action="<?= APP_URL ?>/actions/save_avis.php" method="POST" class="mq-rate-form">
            <?= csrfField() ?>
            <input type="hidden" name="id_commande" value="<?= $id_commande ?>">
            <fieldset>
                <legend>Votre note</legend>
                <div class="mq-rate-row">
                    <div class="mq-stars">
                        <?php for ($n = 1; $n <= 5; $n++): ?>
                            <input type="radio" class="mq-sr" id="s<?= $n ?>" name="note" value="<?= $n ?>" <?= $n === 5 ? 'checked' : '' ?> required>
                            <label for="s<?= $n ?>" data-n="<?= $n ?>"><svg aria-hidden="true" viewBox="0 0 24 24" stroke="#000" stroke-width="1.5" stroke-linejoin="round"><path d="<?= $star ?>"/></svg><span class="mq-sr"><?= $n ?> sur 5, <?= e($notes[$n]) ?></span></label>
                        <?php endfor; ?>
                    </div>
                    <strong id="rateText" aria-live="polite">5 sur 5, <?= e($notes[5]) ?></strong>
                </div>
            </fieldset>
            <div class="mq-field">
                <label for="commentaire">Votre commentaire</label>
                <textarea name="commentaire" id="commentaire" rows="4" maxlength="1000" required
                          placeholder="Ponctualité, qualité du travail, échanges avec <?= e($commande['presta_prenom']) ?>…"></textarea>
            </div>
            <button type="submit" class="mq-btn is-green is-big">Publier mon avis</button>
        </form>
    </div>
</main>

<script>
(function () {
    var labels = <?= json_encode($notes, JSON_UNESCAPED_UNICODE) ?>;
    var stars = document.querySelectorAll('.mq-stars label');
    var text = document.getElementById('rateText');
    function paint(n) { stars.forEach(function (l) { l.classList.toggle('is-on', +l.dataset.n <= n); }); }
    function current() { var c = document.querySelector('.mq-stars input:checked'); return c ? +c.value : 0; }
    function show(n) { paint(n); text.textContent = n + ' sur 5, ' + labels[n]; }
    stars.forEach(function (l) {
        l.addEventListener('mouseenter', function () { show(+l.dataset.n); });
        l.addEventListener('mouseleave', function () { show(current()); });
    });
    document.querySelectorAll('.mq-stars input').forEach(function (i) { i.addEventListener('change', function () { show(current()); }); });
    show(current());
})();
</script>
</body>
</html>
