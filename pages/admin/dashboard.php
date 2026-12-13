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
    SELECT u.id_utilisateur, u.prenom_utilisateur, u.nom_utilisateur, u.email_utilisateur, q.nom_quartier
    FROM Utilisateur u
    LEFT JOIN Quartier q ON q.id_quartier = u.id_quartier
    WHERE u.est_prestataire = 1 AND u.est_valide = 0
    ORDER BY u.id_utilisateur ASC LIMIT 5
")->fetchAll();

$mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$aujourdhui = date('j') . ' ' . $mois[(int)date('n') - 1] . ' ' . date('Y');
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
<?php $extraCss = ['app.css']; require __DIR__ . '/../../includes/head_assets.php'; ?>
</head>
<body class="ax-admin">

<?php $adminActive = 'dashboard'; require __DIR__ . '/../../includes/admin_nav.php'; ?>

<main class="main-wrapper">
    <header class="ax-head">
        <div>
            <h1 class="ax-title">Vue d'ensemble</h1>
            <p class="ax-sub">Les comptes à valider, et l'argent qui circule sur <?= e(APP_NAME) ?>.</p>
        </div>
        <span class="ax-pill"><i class="bi bi-calendar3" aria-hidden="true"></i> <?= $aujourdhui ?></span>
    </header>

    <?= flashHtml() ?>

    <div class="row g-3 mb-4">
        <div class="col-xl-5">
            <div class="ax-wallet h-100">
                <div class="ax-wallet-top">
                    <span>Argent en séquestre</span>
                    <i class="bi bi-shield-lock" aria-hidden="true"></i>
                </div>
                <div class="ax-wallet-amount"><?= formatMontant((float)$flux['en_sequestre']) ?><small>FCFA</small></div>
                <div class="ax-wallet-foot">
                    <span class="ax-wallet-note">Payé par les clients, pas encore versé.<br>Déjà versé aux prestataires : <strong class="text-white"><?= formatMontant((float)$flux['verse']) ?> FCFA</strong></span>
                </div>
            </div>
        </div>
        <div class="col-xl-7">
            <div class="ax-stats">
                <a class="ax-stat text-decoration-none" href="users.php?role=client">
                    <div class="ax-stat-top">Clients <span class="ax-stat-ico"><i class="bi bi-people-fill" aria-hidden="true"></i></span></div>
                    <div class="ax-stat-num"><?= (int)$stats['nb_clients'] ?></div>
                </a>
                <a class="ax-stat text-decoration-none" href="users.php?role=prestataire">
                    <div class="ax-stat-top">Prestataires <span class="ax-stat-ico is-done"><i class="bi bi-briefcase-fill" aria-hidden="true"></i></span></div>
                    <div class="ax-stat-num"><?= (int)$stats['nb_prestataires'] ?></div>
                </a>
                <a class="ax-stat text-decoration-none <?= $stats['nb_en_attente'] ? 'is-alert' : '' ?>" href="users.php?role=prestataire&amp;valide=0">
                    <div class="ax-stat-top">À valider <span class="ax-stat-ico is-wait"><i class="bi bi-person-check" aria-hidden="true"></i></span></div>
                    <div class="ax-stat-num"><?= (int)$stats['nb_en_attente'] ?></div>
                </a>
                <div class="ax-stat">
                    <div class="ax-stat-top">Commandes <span class="ax-stat-ico is-run"><i class="bi bi-bag-check" aria-hidden="true"></i></span></div>
                    <div class="ax-stat-num"><?= (int)$stats['nb_commandes'] ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-7">
            <section class="ax-panel h-100">
                <div class="ax-panel-head">
                    <h2 class="ax-panel-title"><i class="bi bi-person-check" aria-hidden="true"></i> Prestataires à valider</h2>
                    <span class="ax-count"><?= (int)$stats['nb_en_attente'] ?></span>
                </div>
                <?php if (!$aValider): ?>
                    <div class="ax-empty">
                        <div class="ax-empty-ico" aria-hidden="true"><i class="bi bi-check2-all"></i></div>
                        <h3>Rien en attente</h3>
                        <p>Chaque nouveau prestataire apparaîtra ici avant de pouvoir publier des offres.</p>
                    </div>
                <?php else: ?>
                    <ul class="ax-orders">
                        <?php foreach ($aValider as $u): ?>
                            <li class="ax-order ax-order-2">
                                <div class="ax-order-main">
                                    <span class="ax-av" aria-hidden="true"><?= e(initials($u['prenom_utilisateur'] . ' ' . $u['nom_utilisateur'])) ?></span>
                                    <div class="min-w-0">
                                        <div class="ax-order-title"><?= e($u['prenom_utilisateur'] . ' ' . $u['nom_utilisateur']) ?></div>
                                        <div class="ax-order-meta text-truncate"><?= e($u['email_utilisateur']) ?><?= $u['nom_quartier'] ? ', ' . e($u['nom_quartier']) : '' ?></div>
                                    </div>
                                </div>
                                <form action="<?= APP_URL ?>/actions/admin/validate_provider.php" method="POST" class="m-0">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="return_query" value="role=prestataire&amp;valide=0">
                                    <input type="hidden" name="user_id" value="<?= (int)$u['id_utilisateur'] ?>">
                                    <button type="submit" class="btn btn-primary ax-act"><i class="bi bi-check-lg" aria-hidden="true"></i> Valider</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($stats['nb_en_attente'] > count($aValider)): ?>
                        <div class="ax-panel-foot"><a href="users.php?role=prestataire&amp;valide=0" class="ax-link">Voir les <?= (int)$stats['nb_en_attente'] ?> comptes en attente</a></div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </div>
        <div class="col-xl-5">
            <section class="ax-panel h-100">
                <div class="ax-panel-head">
                    <h2 class="ax-panel-title"><i class="bi bi-signpost-split" aria-hidden="true"></i> Commandes par étape</h2>
                </div>
                <div class="ax-panel-body">
                    <div class="ax-split" aria-hidden="true">
                        <?php foreach ($etapes as [$label, $n, $cls]): if (!$n) continue; ?>
                            <span class="<?= $cls ?>" style="flex-grow: <?= $n ?>"></span>
                        <?php endforeach; ?>
                    </div>
                    <ul class="ax-split-legend">
                        <?php foreach ($etapes as [$label, $n, $cls]): ?>
                            <li><span class="ax-split-dot <?= $cls ?>"></span><?= $label ?><strong><?= $n ?></strong><small><?= round($n * 100 / $totalCmd) ?> %</small></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </section>
        </div>
    </div>

    <section class="ax-panel">
        <div class="ax-panel-head">
            <h2 class="ax-panel-title"><i class="bi bi-person-plus" aria-hidden="true"></i> Dernières inscriptions</h2>
            <a href="users.php" class="ax-link">Tous les utilisateurs</a>
        </div>
        <div class="table-responsive">
            <table class="ax-table is-stack">
                <thead>
                    <tr><th>Utilisateur</th><th>Rôle</th><th>Quartier</th><th>Statut</th><th class="text-end"><span class="visually-hidden">Ouvrir</span></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recents as $u): ?>
                    <tr>
                        <td>
                            <div class="ax-who">
                                <span class="ax-av <?= $u['est_prestataire'] ? '' : 'is-indigo' ?>" aria-hidden="true"><?= e(initials($u['prenom_utilisateur'] . ' ' . $u['nom_utilisateur'])) ?></span>
                                <div class="min-w-0"><strong><?= e($u['prenom_utilisateur'] . ' ' . $u['nom_utilisateur']) ?></strong><small class="d-block text-truncate"><?= e($u['email_utilisateur']) ?></small></div>
                            </div>
                        </td>
                        <td><?= $u['est_admin'] ? 'Admin' : ($u['est_prestataire'] ? 'Prestataire' : 'Client') ?></td>
                        <td class="text-body-secondary"><?= e($u['nom_quartier'] ?? 'Non précisé') ?></td>
                        <td>
                            <?php if ($u['est_prestataire']): ?>
                                <span class="ax-pill <?= $u['est_valide'] ? 'is-ok' : 'is-wait' ?>"><?= $u['est_valide'] ? 'Validé' : 'À valider' ?></span>
                            <?php else: ?>
                                <span class="ax-pill">Actif</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <a href="users.php?q=<?= urlencode($u['email_utilisateur']) ?>" class="ax-icon-btn" aria-label="Voir <?= e($u['prenom_utilisateur']) ?> dans la liste"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
