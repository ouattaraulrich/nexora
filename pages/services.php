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
    <title>Catalogue Services — <?= APP_NAME ?></title>
<?php $extraCss = ['app.css']; require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body>

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<main class="container ax-main">
    <?= flashHtml() ?>

    <div class="sv-head">
        <div>
            <h1><?= $role === 'prestataire' ? 'Mes offres' : 'Trouver un prestataire' ?></h1>
            <p><?php if ($role === 'prestataire'): ?><?= count($prestations) ?> prestation<?= count($prestations) > 1 ? 's' : '' ?> publiée<?= count($prestations) > 1 ? 's' : '' ?>.<?php else: ?>Comparez les offres et les prix, puis commandez. Votre paiement reste protégé.<?php endif; ?></p>
        </div>
        <?php if ($role === 'prestataire'): ?>
            <?php if (!empty($user['est_valide'])): ?>
                <a href="<?= APP_URL ?>/pages/create_prestation.php" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Nouvelle offre
                </a>
            <?php else: ?>
                <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-2">
                    <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i> Compte en attente de validation
                </span>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if ($role !== 'prestataire'): ?>
    <form method="GET" class="sv-search" role="search">
        <?php if ($catId): ?><input type="hidden" name="categorie" value="<?= $catId ?>"><?php endif; ?>
        <i class="bi bi-search" aria-hidden="true"></i>
        <label class="visually-hidden" for="svQ">Rechercher une prestation</label>
        <input type="search" id="svQ" name="q" placeholder="Tresses, fuite d'eau, cours de maths…" value="<?= e($search) ?>">
        <button type="submit" class="btn btn-primary"><i class="bi bi-search d-sm-none" aria-hidden="true"></i><span>Rechercher</span></button>
    </form>

    <nav class="sv-chips" aria-label="Filtrer par catégorie">
        <a class="sv-chip <?= $catId === 0 ? 'is-active' : '' ?>" href="?<?= http_build_query(array_filter(['q' => $search])) ?>" <?= $catId === 0 ? 'aria-current="true"' : '' ?>>Toutes</a>
        <?php foreach ($categories as $c): $on = $catId === (int)$c['id_categorie']; ?>
            <a class="sv-chip <?= $on ? 'is-active' : '' ?>" href="?<?= http_build_query(array_filter(['q' => $search, 'categorie' => (int)$c['id_categorie']])) ?>" <?= $on ? 'aria-current="true"' : '' ?>>
                <i class="bi <?= e($c['icone_categorie'] ?: 'bi-tag') ?>" aria-hidden="true"></i> <?= e($c['nom_categorie']) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>

    <?php if ($prestations): ?>
    <div class="sv-grid">
        <?php foreach ($prestations as $p): $prix = (float)($p['prix_prestation'] ?? 0); ?>
        <article class="sv-card<?= $role === 'prestataire' && empty($p['est_active']) ? ' is-off' : '' ?>">
            <div class="sv-card-top">
                <span class="sv-ico" aria-hidden="true"><i class="bi <?= e($p['icone_categorie'] ?: 'bi-tag') ?>"></i></span>
                <div class="sv-cat"><?= e($p['nom_categorie']) ?><small><?= e($p['nom_service']) ?></small></div>
                <?php if ($role === 'prestataire'): ?>
                    <span class="sv-state <?= empty($p['est_active']) ? 'is-off' : '' ?>"><?= empty($p['est_active']) ? 'Masquée' : 'En ligne' ?></span>
                <?php endif; ?>
            </div>

            <h2><?= e($p['titre_prestation']) ?></h2>
            <?php if (!empty($p['description_prestation'])): ?>
                <p class="sv-desc"><?= e(mb_strimwidth($p['description_prestation'], 0, 140, '…')) ?></p>
            <?php endif; ?>

            <div class="sv-who">
                <?php if ($role !== 'prestataire'): ?>
                    <span class="d-inline-flex align-items-center gap-2">
                        <span class="sv-av" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string)$p['prenom_utilisateur'], 0, 1))) ?></span>
                        <?= e($p['prenom_utilisateur']) ?>
                    </span>
                    <span><i class="bi bi-geo-alt me-1" aria-hidden="true"></i><?= e($p['nom_quartier'] ?? $p['nom_ville'] ?? 'Côte d\'Ivoire') ?></span>
                <?php endif; ?>
                <?php if (!empty($p['nb_avis'])): ?>
                    <span class="sv-rate"><i class="bi bi-star-fill me-1" aria-hidden="true"></i><?= e($p['note_moy']) ?>/5 <span>(<?= (int)$p['nb_avis'] ?> avis)</span></span>
                <?php elseif ($role !== 'prestataire'): ?>
                    <span class="text-muted fw-500">Nouveau</span>
                <?php endif; ?>
            </div>

            <div class="sv-foot">
                <?php if ($prix > 0): ?>
                    <div class="sv-price"><?= formatMontant($prix) ?> <small>FCFA</small></div>
                <?php else: ?>
                    <div class="sv-price is-quote">Prix sur devis</div>
                <?php endif; ?>

                <?php if ($role === 'client' && $prix > 0): ?>
                    <form action="<?= APP_URL ?>/actions/send_request.php" method="POST"
                          data-titre="<?= e($p['titre_prestation']) ?>"
                          onsubmit="return confirm('Commander : ' + this.dataset.titre + ' ?')">
                        <?= csrfField() ?>
                        <input type="hidden" name="prestation_id" value="<?= (int)$p['id_prestation'] ?>">
                        <button type="submit" class="btn btn-primary">Commander</button>
                    </form>
                <?php elseif ($role === 'prestataire'): ?>
                    <div class="sv-actions">
                        <a href="<?= APP_URL ?>/pages/edit_prestation.php?id=<?= (int)$p['id_prestation'] ?>" class="btn btn-outline-primary">Modifier</a>
                        <form action="<?= APP_URL ?>/actions/toggle_service.php" method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="prestation_id" value="<?= (int)$p['id_prestation'] ?>">
                            <button type="submit" class="btn btn-dark"><?= empty($p['est_active']) ? 'Remettre en ligne' : 'Masquer' ?></button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
        <div class="sv-empty">
            <i class="bi bi-search" aria-hidden="true"></i>
            <?php if ($role === 'prestataire'): ?>
                <p class="mb-3">Vous n'avez encore publié aucune prestation.</p>
                <?php if (!empty($user['est_valide'])): ?><a href="<?= APP_URL ?>/pages/create_prestation.php" class="btn btn-primary">Publier ma première prestation</a><?php endif; ?>
            <?php else: ?>
                <p class="mb-3">Aucune prestation ne correspond à votre recherche.</p>
                <a href="<?= APP_URL ?>/pages/services.php" class="btn btn-outline-primary">Voir toutes les prestations</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>