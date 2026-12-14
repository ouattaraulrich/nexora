<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/guards.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../config/config.php';

requireAdmin(); 

$db = getDB();

// 1. Récupération des compteurs pour les statistiques
$stats = $db->query("
    SELECT 
        (SELECT COUNT(*) FROM Utilisateur WHERE est_prestataire=0 AND est_admin=0) AS nb_clients,
        (SELECT COUNT(*) FROM Utilisateur WHERE est_prestataire=1) AS nb_prestataires,
        (SELECT COUNT(*) FROM Utilisateur WHERE est_prestataire=1 AND est_valide=0) AS nb_en_attente,
        (SELECT COUNT(*) FROM Commande) AS nb_commandes
")->fetch();

// 2. Derniers inscrits pour le tableau
$recents = $db->query("
    SELECT u.*, q.nom_quartier 
    FROM Utilisateur u
    LEFT JOIN Quartier q ON q.id_quartier = u.id_quartier
    ORDER BY u.id_utilisateur DESC LIMIT 6
")->fetchAll();

// 3. L'argent sur la plateforme et les commandes, par étape
$flux = $db->query("
    SELECT
        COALESCE(SUM(CASE WHEN paiement_securise = 1 AND statut IN (" . STATUT_EN_ATTENTE . ", " . STATUT_EN_COURS . ") THEN montant_total END), 0) AS en_sequestre,
        COALESCE(SUM(CASE WHEN statut = " . STATUT_TERMINEE . " THEN montant_total END), 0) AS verse,
        COALESCE(SUM(statut = " . STATUT_EN_ATTENTE . "), 0) AS nb_attente,
        COALESCE(SUM(statut = " . STATUT_EN_COURS . "), 0)   AS nb_cours,
        COALESCE(SUM(statut = " . STATUT_TERMINEE . "), 0)   AS nb_terminees,
        COALESCE(SUM(statut = " . STATUT_ANNULEE . "), 0)    AS nb_annulees
    FROM Commande
")->fetch();

// 4. Prestataires qui attendent une validation
$aValider = $db->query("
    SELECT u.id_utilisateur, u.prenom_utilisateur, u.nom_utilisateur, u.email_utilisateur, q.nom_quartier,
           (SELECT s.nom_service FROM Prestation p JOIN Service s ON s.id_service = p.id_service
            WHERE p.id_utilisateur = u.id_utilisateur ORDER BY p.id_prestation LIMIT 1) AS metier
    FROM Utilisateur u
    LEFT JOIN Quartier q ON q.id_quartier = u.id_quartier
    WHERE u.est_prestataire = 1 AND u.est_valide = 0
    ORDER BY u.id_utilisateur ASC LIMIT 5
")->fetchAll();

$nbAttente = (int)$stats['nb_en_attente'];
$intro = match (true) {
    $nbAttente > 1  => $nbAttente . ' prestataires attendent votre validation avant de pouvoir publier.',
    $nbAttente == 1 => 'Un prestataire attend votre validation avant de pouvoir publier.',
    default         => 'Aucun prestataire n\'attend de validation.',
};
$etapes = [
    ['En attente', (int)$flux['nb_attente'],   'is-wait'],
    ['En cours',   (int)$flux['nb_cours'],     'is-run'],
    ['Terminées',  (int)$flux['nb_terminees'], 'is-done'],
    ['Annulées',   (int)$flux['nb_annulees'],  'is-off'],
];
$totalCmd = max(1, array_sum(array_column($etapes, 1)));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration — <?= e(APP_NAME) ?></title>
<?php require __DIR__ . '/../../includes/head_assets.php'; ?>
</head>
<body class="mq-app">

<?php $adminActive = 'dashboard'; require __DIR__ . '/../../includes/admin_nav.php'; ?>

<main class="mq-main mq-adm">
    <?= flashHtml() ?>

    <div class="mq-head">
        <div>
            <h1 class="mq-h1">Vue d'ensemble</h1>
            <p class="mq-lead"><?= e($intro) ?></p>
        </div>
    </div>

    <div class="mq-strip">
        <a href="users.php?role=client"><span>Clients</span><strong><?= (int)$stats['nb_clients'] ?></strong></a>
        <a href="users.php?role=prestataire"><span>Prestataires</span><strong><?= (int)$stats['nb_prestataires'] ?></strong></a>
        <a href="users.php?role=prestataire&amp;valide=0" class="is-hl"><span>À valider</span><strong class="is-green"><?= $nbAttente ?></strong></a>
        <div><span>Commandes</span><strong><?= (int)$stats['nb_commandes'] ?></strong></div>
    </div>

    <div class="mq-adm-cols">
        <section class="mq-panel is-adm mq-pend">
            <div class="mq-panel-head"><h2>Prestataires à valider</h2><span class="mq-badge"><?= $nbAttente ?></span></div>
            <?php if (!$aValider): ?>
                <p class="mq-empty"><strong>Rien en attente</strong>Chaque nouveau prestataire apparaîtra ici avant de pouvoir publier des offres.</p>
            <?php endif; ?>
            <?php foreach ($aValider as $u):
                $meta = implode(', ', array_filter([$u['metier'], $u['nom_quartier']])) ?: $u['email_utilisateur']; ?>
                <div class="mq-pend-row">
                    <span class="mq-av" aria-hidden="true"><?= e(initials($u['prenom_utilisateur'] . ' ' . $u['nom_utilisateur'])) ?></span>
                    <div><strong><?= e($u['prenom_utilisateur'] . ' ' . $u['nom_utilisateur']) ?></strong><span><?= e($meta) ?></span></div>
                    <form action="<?= APP_URL ?>/actions/admin/validate_provider.php" method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="return_query" value="role=prestataire&amp;valide=0">
                        <input type="hidden" name="user_id" value="<?= (int)$u['id_utilisateur'] ?>">
                        <button type="submit" class="mq-btn is-green">Valider</button>
                    </form>
                </div>
            <?php endforeach; ?>
            <a href="users.php" class="mq-pend-all mq-mob">Voir tous les utilisateurs</a>
        </section>

        <section class="mq-panel is-adm mq-steps">
            <div class="mq-panel-head"><h2>Commandes par étape</h2></div>
            <div class="mq-steps-body">
                <div class="mq-steps-bar" aria-hidden="true">
                    <?php foreach ($etapes as [$label, $n, $cls]): if (!$n) continue; ?>
                        <span class="<?= $cls ?>" style="flex-grow: <?= $n ?>"></span>
                    <?php endforeach; ?>
                </div>
                <ul>
                    <?php foreach ($etapes as [$label, $n, $cls]): ?>
                        <li><i class="<?= $cls ?>" aria-hidden="true"></i><span><?= $label ?></span><strong class="<?= $cls ?>"><?= $n ?></strong><small><?= round($n * 100 / $totalCmd) ?> %</small></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    </div>

    <section class="mq-panel is-adm mq-desk">
        <div class="mq-panel-head"><h2>Dernières inscriptions</h2><a href="users.php">Tous les utilisateurs</a></div>
        <div class="mq-table-wrap">
            <table class="mq-table">
                <thead><tr><th scope="col" style="width:34%">Utilisateur</th><th scope="col" style="width:20%">Rôle</th><th scope="col" style="width:22%">Quartier</th><th scope="col" style="width:24%">Statut</th></tr></thead>
                <tbody>
                    <?php foreach ($recents as $u): ?>
                    <tr>
                        <th scope="row"><?= e($u['prenom_utilisateur'] . ' ' . $u['nom_utilisateur']) ?></th>
                        <td><?= $u['est_admin'] ? 'Administrateur' : ($u['est_prestataire'] ? 'Prestataire' : 'Client') ?></td>
                        <td><?= e($u['nom_quartier'] ?? 'Non précisé') ?></td>
                        <td>
                            <?php if ($u['est_prestataire'] && !$u['est_valide']): ?>
                                <span class="mq-pill">À valider</span>
                            <?php elseif ($u['est_prestataire']): ?>
                                <span class="mq-pill is-ok">Vérifié</span>
                            <?php else: ?>
                                <span class="mq-pill is-ok">Actif</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

</body>
</html>
