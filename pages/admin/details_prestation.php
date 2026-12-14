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
<?php require __DIR__ . '/../../includes/head_assets.php'; ?>
</head>
<body class="mq-app">

<?php $adminActive = 'categories'; require __DIR__ . '/../../includes/admin_nav.php'; ?>

<main class="mq-main mq-adm mq-pf-page">
    <?= flashHtml() ?>
    <a href="categories.php" class="mq-back">Retour au catalogue</a>

    <div class="mq-head">
        <div>
            <h1 class="mq-h1"><?= e($prestation['titre_prestation']) ?></h1>
            <p class="mq-lead"><?= e($prestation['nom_categorie'] . ', ' . $prestation['nom_service']) ?>. Publiée le <?= $publiee ?>, réf. <?= (int)$prestation['id_prestation'] ?>.</p>
        </div>
        <span class="mq-pill <?= $prestation['est_active'] ? 'is-ok' : '' ?>"><?= $prestation['est_active'] ? 'En ligne' : 'Masquée' ?></span>
    </div>

    <div class="mq-strip mq-dstrip">
        <div><span>Prix</span><strong><?= $prix > 0 ? formatMontant($prix) . ' <small>FCFA</small>' : 'Sur devis' ?></strong></div>
        <div><span>Commandes</span><strong><?= (int)$activite['nb_commandes'] ?></strong></div>
        <div><span>Terminées</span><strong class="is-green"><?= (int)$activite['nb_terminees'] ?></strong></div>
        <div><span>Note</span><strong><?= $activite['nb_avis'] ? number_format((float)$activite['moyenne'], 1, ',', '') . ' <small>/ 5</small>' : '<small class="is-white">Pas d\'avis</small>' ?></strong></div>
    </div>

    <div class="mq-pf-cols">
        <section class="mq-panel mq-pf-form">
            <div class="mq-panel-head"><h2>Description</h2></div>
            <div class="mq-dtext">
                <?php if (trim((string)$prestation['description_prestation']) !== ''): ?>
                    <p><?= nl2br(e($prestation['description_prestation'])) ?></p>
                <?php else: ?>
                    <p class="mq-help">Le prestataire n'a pas écrit de description.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="mq-id mq-pf-side mq-did">
            <div class="mq-id-rings" aria-hidden="true"></div>
            <div class="mq-id-who">
                <span class="mq-id-av is-green" aria-hidden="true"><?= e(initials($nomPresta)) ?></span>
                <div>
                    <h2><?= e($nomPresta) ?></h2>
                    <div class="mq-id-tags">
                        <span>Prestataire</span>
                        <span class="<?= $prestation['est_valide'] ? 'is-green' : '' ?>"><?= $prestation['est_valide'] ? 'Profil vérifié' : 'À valider' ?></span>
                    </div>
                </div>
            </div>
            <div class="mq-id-contact">
                <span><?= e($prestation['email_utilisateur']) ?></span>
                <span><?= e($prestation['num_utilisateur'] ?: 'Téléphone non renseigné') ?></span>
                <span><?= e($prestation['nom_quartier'] ?? 'Quartier non précisé') ?></span>
            </div>
            <a href="<?= APP_URL ?>/pages/admin/users.php?q=<?= rawurlencode($prestation['email_utilisateur']) ?>" class="mq-btn is-green is-sm">Voir le compte</a>
        </section>
    </div>
</main>

</body>
</html>
