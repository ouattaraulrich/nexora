<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/guards.php';

requireRole('prestataire');
$db = getDB();
$userId = (int)$_SESSION['user_id'];

// Récupérer tous les avis destinés à ce prestataire
$query = "SELECT a.*, c.date_commande, p.titre_prestation, u.nom_utilisateur, u.prenom_utilisateur
          FROM Avis a
          JOIN Commande c ON a.id_commande = c.id_commande
          JOIN cibler ci ON ci.id_commande = c.id_commande
          JOIN Prestation p ON p.id_prestation = ci.id_prestation
          JOIN Utilisateur u ON u.id_utilisateur = a.id_utilisateur
          WHERE p.id_utilisateur = ?
          ORDER BY a.date_avis DESC";

$stmt = $db->prepare($query);
$stmt->execute([$userId]);
$avisListe = $stmt->fetchAll();

$nbAvis = count($avisListe);
$repartition = array_fill(1, 5, 0);
foreach ($avisListe as $a) {
    $n = max(1, min(5, (int)$a['note']));
    $repartition[$n]++;
}
$moyenne = $nbAvis ? array_sum(array_column($avisListe, 'note')) / $nbAvis : 0;

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes avis — <?= e(APP_NAME) ?></title>
<?php require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body class="mq-app">
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<main class="mq-main mq-revs-page">
    <?= flashHtml() ?>

    <div class="mq-head">
        <div>
            <h1 class="mq-h1">Mes avis</h1>
            <p class="mq-lead mq-lead-wide">Après chaque mission terminée, le client peut vous noter. Ces notes apparaissent sur vos offres<span class="mq-desk"> dans le catalogue</span>.</p>
        </div>
    </div>

    <section class="mq-score" aria-label="Note moyenne">
        <div>
            <div class="mq-score-big"><?= $nbAvis ? number_format($moyenne, 1, ',', '') : '–' ?><small>/5</small></div>
            <p><?= $nbAvis ? 'Moyenne de ' . $nbAvis . ' avis' : 'Pas encore d\'avis' ?></p>
        </div>
        <ul>
            <?php for ($n = 5; $n >= 1; $n--): $pct = $nbAvis ? round($repartition[$n] * 100 / $nbAvis) : 0; ?>
                <li><span><?= $n ?> étoile<?= $n > 1 ? 's' : '' ?></span><span class="mq-bar"><?php if ($pct): ?><span class="<?= $n === 5 ? 'is-green' : '' ?>" style="width: <?= $pct ?>%"></span><?php endif; ?></span><span><?= $repartition[$n] ?></span></li>
            <?php endfor; ?>
        </ul>
    </section>

    <?php if (!$nbAvis): ?>
        <div class="mq-panel mq-empty"><strong>Pas encore d'avis</strong>Terminez une première mission : votre client pourra alors laisser une note et un commentaire.</div>
    <?php else: ?>
    <div class="mq-revs">
        <?php foreach ($avisListe as $a): $note = (int)$a['note']; ?>
            <blockquote class="mq-rev">
                <div><strong><?= $note ?> sur 5, <?= e(MQ_NOTES[$note] ?? '') ?></strong><span><?= date('d/m/Y', strtotime($a['date_avis'])) ?></span></div>
                <?php if (trim((string)$a['commentaire']) !== ''): ?>
                    <p>« <?= e($a['commentaire']) ?> »</p>
                <?php endif; ?>
                <footer><?= e(shortName($a['prenom_utilisateur'], $a['nom_utilisateur'])) ?>, <?= e($a['titre_prestation']) ?></footer>
            </blockquote>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</main>

</body>
</html>
