<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/guards.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../config/config.php';

requireAdmin();
$db = getDB();

$id_prestation = (int)($_GET['id'] ?? 0);

if (!$id_prestation) {
    redirect('/pages/admin/categories.php');
    exit;
}

$stmt = $db->prepare("
    SELECT p.*, s.nom_service, c.nom_categorie, c.icone_categorie, 
           u.nom_utilisateur, u.prenom_utilisateur, u.email_utilisateur, u.num_utilisateur, u.est_valide,
           q.nom_quartier
    FROM Prestation p
    JOIN Service s ON s.id_service = p.id_service
    JOIN Categorie c ON c.id_categorie = s.id_categorie
    JOIN Utilisateur u ON u.id_utilisateur = p.id_utilisateur
    LEFT JOIN Quartier q ON q.id_quartier = u.id_quartier
    WHERE p.id_prestation = ?
");
$stmt->execute([$id_prestation]);
$prestation = $stmt->fetch();

if (!$prestation) {
    setFlash('error', 'Prestation introuvable.');
    redirect('/pages/admin/categories.php');
}

// Activité de l'offre : commandes et avis
$act = $db->prepare("
    SELECT COUNT(c.id_commande) AS nb_commandes,
           COALESCE(SUM(c.statut = " . STATUT_TERMINEE . "), 0) AS nb_terminees,
           AVG(a.note) AS moyenne, COUNT(a.id_avis) AS nb_avis
    FROM cibler ci
    JOIN Commande c ON c.id_commande = ci.id_commande
    LEFT JOIN Avis a ON a.id_commande = c.id_commande
    WHERE ci.id_prestation = ?
");
$act->execute([$id_prestation]);
$activite = $act->fetch();

$mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$ts = strtotime($prestation['datecrea_prestation']);
$publiee = date('j', $ts) . ' ' . $mois[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
$prix = (float)($prestation['prix_prestation'] ?? 0);
$nomPresta = $prestation['prenom_utilisateur'] . ' ' . $prestation['nom_utilisateur'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($prestation['titre_prestation']) ?> — <?= e(APP_NAME) ?></title>
<?php $extraCss = ['app.css']; require __DIR__ . '/../../includes/head_assets.php'; ?>
</head>
<body class="ax-admin">

<?php $adminActive = 'categories'; require __DIR__ . '/../../includes/admin_nav.php'; ?>

<main class="main-wrapper">
    <a href="categories.php" class="ax-back"><i class="bi bi-arrow-left" aria-hidden="true"></i> Catégories et offres</a>
    <?= flashHtml() ?>

    <div class="row g-3 align-items-start">
        <div class="col-xl-8">
            <article class="ax-panel">
                <div class="ax-offer-head">
                    <div class="sv-card-top mb-0">
                        <span class="sv-ico" aria-hidden="true"><i class="bi <?= e($prestation['icone_categorie'] ?: 'bi-tag') ?>"></i></span>
                        <div class="sv-cat"><?= e($prestation['nom_categorie']) ?><small><?= e($prestation['nom_service']) ?></small></div>
                        <span class="ax-pill ms-auto <?= $prestation['est_active'] ? 'is-ok' : '' ?>"><?= $prestation['est_active'] ? 'En ligne' : 'Hors ligne' ?></span>
                    </div>
                    <h1 class="ax-title mt-3 mb-2"><?= e($prestation['titre_prestation']) ?></h1>
                    <p class="ax-sub m-0">Publiée le <?= $publiee ?>, réf. <?= (int)$prestation['id_prestation'] ?></p>
                </div>
                <div class="ax-panel-body">
                    <h2 class="ax-label">Description</h2>
                    <?php if (trim((string)$prestation['description_prestation']) !== ''): ?>
                        <p class="ax-prose"><?= nl2br(e($prestation['description_prestation'])) ?></p>
                    <?php else: ?>
                        <p class="text-body-secondary fst-italic">Le prestataire n'a pas écrit de description.</p>
                    <?php endif; ?>
                </div>
                <dl class="ax-facts">
                    <div><dt>Prix</dt><dd class="ax-facts-price"><?= $prix > 0 ? formatMontant($prix) . ' <small>FCFA</small>' : 'Sur devis' ?></dd></div>
                    <div><dt>Commandes</dt><dd><?= (int)$activite['nb_commandes'] ?> <small>dont <?= (int)$activite['nb_terminees'] ?> terminée<?= $activite['nb_terminees'] > 1 ? 's' : '' ?></small></dd></div>
                    <div><dt>Note</dt><dd><?= $activite['nb_avis'] ? number_format((float)$activite['moyenne'], 1, ',', '') . ' <small>/ 5, ' . (int)$activite['nb_avis'] . ' avis</small>' : '<small>Pas encore d\'avis</small>' ?></dd></div>
                </dl>
            </article>
        </div>

        <aside class="col-xl-4">
            <section class="ax-id ax-id-compact">
                <span class="ax-id-av" aria-hidden="true"><?= e(initials($nomPresta)) ?></span>
                <div class="min-w-0">
                    <h2 class="ax-id-name"><?= e($nomPresta) ?></h2>
                    <div class="ax-id-tags">
                        <span class="ax-id-tag">Prestataire</span>
                        <span class="ax-id-tag <?= $prestation['est_valide'] ? 'is-ok' : 'is-wait' ?>"><?= $prestation['est_valide'] ? 'Compte validé' : 'À valider' ?></span>
                    </div>
                </div>
                <div class="ax-id-contact">
                    <span class="text-break"><i class="bi bi-envelope" aria-hidden="true"></i><?= e($prestation['email_utilisateur']) ?></span>
                    <span><i class="bi bi-telephone" aria-hidden="true"></i><?= e($prestation['num_utilisateur'] ?: 'Non renseigné') ?></span>
                    <span><i class="bi bi-geo-alt" aria-hidden="true"></i><?= e($prestation['nom_quartier'] ?? 'Quartier non précisé') ?></span>
                </div>
                <a href="<?= APP_URL ?>/pages/admin/users.php?q=<?= rawurlencode($prestation['email_utilisateur']) ?>" class="ax-wallet-btn">Voir le compte <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </section>
        </aside>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
