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
$jolis = [5 => 'Excellent', 4 => 'Très bien', 3 => 'Satisfaisant', 2 => 'Décevant', 1 => 'À éviter'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes avis — <?= e(APP_NAME) ?></title>
<?php $extraCss = ['app.css']; require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<main class="container ax-main">
    <a href="<?= APP_URL ?>/pages/dashboard.php" class="ax-back"><i class="bi bi-arrow-left" aria-hidden="true"></i> Tableau de bord</a>
    <?= flashHtml() ?>

    <header class="ax-head">
        <div>
            <h1 class="ax-title">Mes avis</h1>
            <p class="ax-sub">Après chaque mission terminée, le client peut vous noter. Ces notes apparaissent sur vos offres dans le catalogue.</p>
        </div>
    </header>

    <?php if (!$nbAvis): ?>
        <div class="ax-panel">
            <div class="ax-empty">
                <div class="ax-empty-ico" aria-hidden="true"><i class="bi bi-star"></i></div>
                <h3>Pas encore d'avis</h3>
                <p>Terminez une première mission : votre client pourra alors laisser une note et un commentaire.</p>
            </div>
        </div>
    <?php else: ?>
        <section class="ax-score" aria-label="Note moyenne">
            <div>
                <div class="ax-score-big"><?= number_format($moyenne, 1, ',', '') ?><small>/5</small></div>
                <div class="ax-stars mt-2" aria-hidden="true">
                    <?php for ($i = 1; $i <= 5; $i++): ?><i class="bi bi-star-fill <?= $i <= round($moyenne) ? '' : 'is-off' ?>"></i><?php endfor; ?>
                </div>
                <div class="ax-hint">Moyenne de <?= $nbAvis ?> avis</div>
            </div>
            <div class="ax-bars">
                <?php for ($n = 5; $n >= 1; $n--): $pct = $nbAvis ? round($repartition[$n] * 100 / $nbAvis) : 0; ?>
                    <div class="ax-bar" title="<?= $repartition[$n] ?> avis à <?= $n ?> étoile<?= $n > 1 ? 's' : '' ?>">
                        <span><?= $n ?> étoile<?= $n > 1 ? 's' : '' ?></span>
                        <span class="ax-bar-track"><span class="ax-bar-fill d-block" style="width: <?= $pct ?>%"></span></span>
                        <span class="text-end"><?= $repartition[$n] ?></span>
                    </div>
                <?php endfor; ?>
            </div>
        </section>

        <div class="ax-reviews">
            <?php foreach ($avisListe as $a): $note = (int)$a['note']; ?>
                <article class="ax-review">
                    <div class="ax-review-head">
                        <span class="ax-av" aria-hidden="true"><?= e(initials($a['prenom_utilisateur'] . ' ' . $a['nom_utilisateur'])) ?></span>
                        <div class="min-w-0">
                            <strong><?= e($a['prenom_utilisateur'] . ' ' . mb_substr((string)$a['nom_utilisateur'], 0, 1)) ?>.</strong>
                            <small>le <?= date('d/m/Y', strtotime($a['date_avis'])) ?></small>
                        </div>
                        <span class="ax-stars" aria-hidden="true">
                            <?php for ($i = 1; $i <= 5; $i++): ?><i class="bi bi-star-fill <?= $i <= $note ? '' : 'is-off' ?>" aria-hidden="true"></i><?php endfor; ?>
                        </span>
                    </div>
                    <div class="ax-review-note"><?= $note ?> sur 5, <?= e($jolis[$note] ?? '') ?></div>
                    <?php if (trim((string)$a['commentaire']) !== ''): ?>
                        <p>« <?= e($a['commentaire']) ?> »</p>
                    <?php else: ?>
                        <p class="text-body-secondary">Note sans commentaire.</p>
                    <?php endif; ?>
                    <div class="ax-review-for"><i class="bi bi-briefcase me-1" aria-hidden="true"></i><?= e($a['titre_prestation']) ?></div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
