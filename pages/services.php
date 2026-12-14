<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../config/config.php';
requireRole('client', 'prestataire');

$user   = currentUser();
$role   = currentRole();
$db     = getDB();
$search = trim($_GET['q'] ?? '');
$catId  = (int)($_GET['categorie'] ?? 0);
$svcId  = (int)($_GET['service'] ?? 0);

// 1. Récupération pour les listes déroulantes
$categories = $db->query("SELECT * FROM Categorie ORDER BY nom_categorie")->fetchAll();
$services   = $db->query("SELECT * FROM Service ORDER BY nom_service")->fetchAll();

if ($role === 'prestataire') {
    $sql  = "SELECT p.*, s.nom_service, c.nom_categorie, c.icone_categorie,
                    u.nom_utilisateur, u.prenom_utilisateur, u.est_valide
             FROM Prestation p
             JOIN Service s    ON s.id_service    = p.id_service
             JOIN Categorie c  ON c.id_categorie  = s.id_categorie
             JOIN Utilisateur u ON u.id_utilisateur = p.id_utilisateur
             WHERE p.id_utilisateur = ?";
    $params = [$user['id_utilisateur']];
    if ($search) { 
        $sql .= " AND (p.titre_prestation LIKE ? OR p.description_prestation LIKE ?)"; 
        $params[] = "%$search%"; $params[] = "%$search%"; 
    }
    if ($catId)  { $sql .= " AND c.id_categorie = ?"; $params[] = $catId; }
    if ($svcId)  { $sql .= " AND s.id_service = ?";   $params[] = $svcId; }
    $sql .= " ORDER BY p.datecrea_prestation DESC";
} else {
    $sql  = "SELECT p.*, s.nom_service, c.nom_categorie, c.icone_categorie,
                    u.nom_utilisateur, u.prenom_utilisateur,
                    q.nom_quartier, v.nom_ville,
                    ROUND(AVG(a.note),1) AS note_moy,
                    COUNT(a.id_avis) AS nb_avis
             FROM Prestation p
             JOIN Service s    ON s.id_service    = p.id_service
             JOIN Categorie c  ON c.id_categorie  = s.id_categorie
             JOIN Utilisateur u ON u.id_utilisateur = p.id_utilisateur AND u.est_valide = 1
             LEFT JOIN Quartier q ON q.id_quartier = u.id_quartier
             LEFT JOIN Ville v    ON v.id_ville    = q.id_ville
             LEFT JOIN cibler ci  ON ci.id_prestation = p.id_prestation
             LEFT JOIN Avis a     ON a.id_commande   = ci.id_commande
             WHERE p.est_active = 1";
    $params = [];
    if ($search) { 
        $sql .= " AND (p.titre_prestation LIKE ? OR p.description_prestation LIKE ?)"; 
        $params[] = "%$search%"; $params[] = "%$search%"; 
    }
    if ($catId)  { $sql .= " AND c.id_categorie = ?"; $params[] = $catId; }
    if ($svcId)  { $sql .= " AND s.id_service = ?";   $params[] = $svcId; }
    $sql .= " GROUP BY p.id_prestation ORDER BY p.datecrea_prestation DESC";
}

$stmt = $db->prepare($sql);
$stmt->execute($params);
$prestations = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $role === 'prestataire' ? 'Mes offres' : 'Trouver un prestataire' ?> — <?= e(APP_NAME) ?></title>
<?php require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body class="mq-app">

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<?php if ($role === 'prestataire'): $nb = count($prestations); ?>
<main class="mq-main">
    <?= flashHtml() ?>

    <div class="mq-head mq-head-row">
        <div>
            <h1 class="mq-h1">Mes offres</h1>
            <p class="mq-lead"><?= $nb ?> prestation<?= $nb > 1 ? 's' : '' ?> publiée<?= $nb > 1 ? 's' : '' ?>.</p>
        </div>
        <?php if (!empty($user['est_valide'])): ?>
            <a href="<?= APP_URL ?>/pages/create_prestation.php" class="mq-btn is-green">Nouvelle offre</a>
        <?php endif; ?>
    </div>

    <?php if (!$prestations): ?>
        <div class="mq-panel mq-empty">
            <strong>Vous n'avez encore publié aucune offre</strong>
            <?= !empty($user['est_valide']) ? 'Publiez votre première prestation : elle apparaîtra dans le catalogue.' : 'Vous pourrez publier dès que votre profil sera validé.' ?>
        </div>
    <?php else: ?>
    <div class="mq-offers">
        <?php foreach ($prestations as $p):
            $on   = !empty($p['est_active']);
            $prix = (float)($p['prix_prestation'] ?? 0); ?>
        <article class="mq-offer<?= $on ? '' : ' is-off' ?>">
            <div class="mq-offer-top">
                <div><strong><?= e($p['nom_categorie']) ?></strong><span><?= e($p['nom_service']) ?></span></div>
                <span class="mq-state<?= $on ? '' : ' is-off' ?>"><?= $on ? 'En ligne' : 'Désactivée' ?></span>
            </div>
            <div>
                <h2><?= e($p['titre_prestation']) ?></h2>
                <?php if (trim((string)$p['description_prestation']) !== ''): ?>
                    <p><?= e(mb_strimwidth($p['description_prestation'], 0, 160, '…')) ?></p>
                <?php endif; ?>
            </div>
            <div class="mq-offer-foot">
                <span class="mq-offer-price"><?= $prix > 0 ? formatMontant($prix) . ' FCFA' : 'Sur devis' ?></span>
                <a href="<?= APP_URL ?>/pages/edit_prestation.php?id=<?= (int)$p['id_prestation'] ?>" class="mq-btn is-outline is-xs">Modifier</a>
                <form action="<?= APP_URL ?>/actions/toggle_service.php" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="prestation_id" value="<?= (int)$p['id_prestation'] ?>">
                    <button type="submit" class="mq-btn is-black is-xs"><?= $on ? 'Masquer' : 'Remettre en ligne' ?></button>
                </form>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</main>

<?php else: ?>
<main class="mq-main mq-cat">
    <?= flashHtml() ?>

    <div class="mq-head is-tight">
        <div>
            <h1 class="mq-h1">Trouver un prestataire</h1>
            <p class="mq-lead">Comparez les offres et les prix, puis envoyez votre demande.<span class="mq-desk"> Vous payez seulement quand vous le décidez.</span></p>
        </div>
    </div>

    <form method="GET" class="mq-search" role="search">
        <?php if ($catId): ?><input type="hidden" name="categorie" value="<?= $catId ?>"><?php endif; ?>
        <label for="cq" class="mq-sr">Rechercher une offre</label>
        <input id="cq" type="search" name="q" value="<?= e($search) ?>" placeholder="Tresses, fuite d'eau, cours de maths…">
        <button type="submit"><span class="mq-desk">Rechercher</span><span class="mq-mob">OK</span></button>
    </form>

    <nav class="mq-cats" aria-label="Filtrer par catégorie">
        <a class="<?= $catId === 0 ? 'is-on' : '' ?>" href="?<?= http_build_query(array_filter(['q' => $search])) ?>"<?= $catId === 0 ? ' aria-current="true"' : '' ?>>Toutes</a>
        <?php foreach ($categories as $c): $on = $catId === (int)$c['id_categorie']; ?>
            <a class="<?= $on ? 'is-on' : '' ?>" href="?<?= http_build_query(array_filter(['q' => $search, 'categorie' => (int)$c['id_categorie']])) ?>"<?= $on ? ' aria-current="true"' : '' ?>><?= e($c['nom_categorie']) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$prestations): ?>
        <div class="mq-panel mq-empty">
            <strong>Aucune offre ne correspond à votre recherche</strong>
            Essayez un autre mot ou une autre catégorie.
            <br><a href="<?= APP_URL ?>/pages/services.php" class="mq-btn is-outline is-sm">Voir toutes les offres</a>
        </div>
    <?php else: ?>
    <div class="mq-cards">
        <?php foreach ($prestations as $p):
            $prix = (float)($p['prix_prestation'] ?? 0);
            $lieu = $p['nom_quartier'] ?? $p['nom_ville'] ?? '';
            $note = !empty($p['nb_avis']) ? str_replace('.', ',', rtrim(rtrim((string)$p['note_moy'], '0'), '.')) . ' sur 5' : 'Nouveau'; ?>
        <article class="mq-card">
            <div class="mq-card-top">
                <span class="mq-tagpill"><?= e($p['nom_categorie']) ?></span>
                <span class="mq-card-rate"><?= e($note) ?></span>
            </div>
            <div>
                <h2><?= e($p['titre_prestation']) ?></h2>
                <p><?= e(shortName($p['prenom_utilisateur'], $p['nom_utilisateur']) . ($lieu ? ', ' . $lieu : '')) ?></p>
            </div>
            <div class="mq-card-foot">
                <?php if ($prix > 0): ?>
                    <span class="mq-card-price"><?= formatMontant($prix) ?> <small>FCFA</small></span>
                    <form action="<?= APP_URL ?>/actions/send_request.php" method="POST"
                          data-titre="<?= e($p['titre_prestation']) ?>"
                          onsubmit="return confirm('Commander : ' + this.dataset.titre + ' ?')">
                        <?= csrfField() ?>
                        <input type="hidden" name="prestation_id" value="<?= (int)$p['id_prestation'] ?>">
                        <button type="submit" class="mq-btn is-green is-buy">Commander</button>
                    </form>
                <?php else: ?>
                    <span class="mq-card-price">Sur devis</span>
                <?php endif; ?>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</main>
<?php endif; ?>

</body>
</html>
