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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,500..900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/nexora.css">
    
    <style>
        /* En-tête de page */
        .sv-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; margin-bottom: 2rem; }
        .sv-head h1 { font-size: clamp(2rem, 4vw, 3rem); color: var(--nx-night); margin-bottom: .35rem; }
        .sv-head p { color: var(--nx-muted); margin: 0; }

        /* Recherche */
        .sv-search {
            display: flex; align-items: center; gap: .5rem;
            padding: .5rem; margin-bottom: 1.25rem;
            background: #fff; border: 1px solid var(--nx-border); border-radius: 18px;
            box-shadow: 0 20px 40px -28px rgba(22, 19, 58, .35);
        }
        .sv-search:focus-within { border-color: var(--nx-primary-border); box-shadow: 0 20px 40px -28px rgba(22, 19, 58, .35), var(--nx-ring); }
        .sv-search i { margin-left: .85rem; color: var(--nx-subtle); }
        .sv-search input { flex: 1; min-width: 0; border: 0; outline: 0; background: transparent; padding: .7rem .25rem; font: inherit; }
        .sv-search .btn { border-radius: 13px; padding: .7rem 1.3rem; }

        /* Filtre par catégorie, en pastilles */
        .sv-chips { display: flex; gap: .5rem; overflow-x: auto; padding-bottom: .5rem; margin-bottom: 2rem; scrollbar-width: thin; }
        .sv-chip {
            flex: none; display: inline-flex; align-items: center; gap: .4rem;
            padding: .5rem .95rem; border-radius: 999px;
            background: #fff; border: 1px solid var(--nx-border);
            color: var(--nx-text); font-weight: 600; font-size: .9rem; text-decoration: none;
            transition: border-color .15s ease, background-color .15s ease, color .15s ease;
        }
        .sv-chip:hover { border-color: var(--nx-primary-border); color: var(--nx-primary-dark); }
        .sv-chip.is-active { background: var(--nx-night); border-color: var(--nx-night); color: #fff; }
        .sv-chip i { color: var(--nx-primary); }
        .sv-chip.is-active i { color: #a5b4fc; }

        /* Cartes d'offres */
        .sv-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 1.25rem; }
        .sv-card {
            display: flex; flex-direction: column;
            padding: 1.4rem;
            background: #fff; border: 1px solid var(--nx-border); border-radius: 22px;
            transition: border-color .2s ease, box-shadow .2s ease;
        }
        .sv-card:hover { border-color: var(--nx-primary-border); box-shadow: 0 22px 40px -28px rgba(var(--nx-primary-rgb), .6); }
        .sv-card-top { display: flex; align-items: center; gap: .75rem; margin-bottom: 1rem; }
        .sv-ico {
            flex: none; display: grid; place-items: center;
            width: 44px; height: 44px; border-radius: 13px;
            background: var(--nx-primary-soft); color: var(--nx-primary); font-size: 1.2rem;
        }
        .sv-cat { font-size: .82rem; font-weight: 700; color: var(--nx-primary-dark); line-height: 1.2; }
        .sv-cat small { display: block; font-weight: 500; color: var(--nx-muted); font-size: .8rem; }
        .sv-off { margin-left: auto; }
        .sv-card h2 { font-family: var(--nx-font); font-size: 1.15rem; font-weight: 800; letter-spacing: -.01em; color: var(--nx-night); margin-bottom: .4rem; }
        .sv-desc { color: var(--nx-muted); font-size: .92rem; line-height: 1.55; margin-bottom: 1rem; }
        .sv-who { display: flex; align-items: center; flex-wrap: wrap; gap: .4rem .9rem; margin-top: auto; font-size: .87rem; font-weight: 600; color: var(--nx-text); }
        .sv-av {
            display: grid; place-items: center; width: 28px; height: 28px; border-radius: 50%;
            background: #fff7ed; color: var(--nx-orange-ink); font-size: .75rem; font-weight: 800;
        }
        .sv-who .bi-geo-alt { color: var(--nx-subtle); }
        .sv-rate { color: var(--nx-orange-ink); }
        .sv-rate i { color: var(--nx-orange); }
        .sv-rate span { color: var(--nx-muted); font-weight: 500; }
        .sv-foot {
            display: flex; align-items: center; justify-content: space-between; gap: 1rem;
            margin-top: 1.1rem; padding-top: 1.1rem; border-top: 2px dashed var(--nx-border);
        }
        .sv-price { font-family: var(--nx-display); font-stretch: 112%; font-weight: 850; font-size: 1.5rem; color: var(--nx-night); letter-spacing: -.02em; line-height: 1; }
        .sv-price small { font-family: var(--nx-font); font-size: .75rem; font-weight: 700; color: var(--nx-muted); letter-spacing: 0; }
        .sv-price.is-quote { font-family: var(--nx-font); font-size: .95rem; font-weight: 700; color: var(--nx-muted); }
        .sv-foot .btn { border-radius: 12px; padding: .6rem 1.1rem; white-space: nowrap; }

        .sv-empty { text-align: center; padding: 4rem 1rem; background: #fff; border: 1px dashed var(--nx-border); border-radius: 22px; color: var(--nx-muted); }
        .sv-empty i { font-size: 2.2rem; color: var(--nx-primary); display: block; margin-bottom: .75rem; }

        @media (max-width: 575.98px) {
            .sv-grid { grid-template-columns: 1fr; }
            .sv-search .btn span { display: none; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<main class="container py-5">
    <?= flashHtml() ?>

    <div class="sv-head">
        <div>
            <h1><?= $role === 'prestataire' ? 'Mes prestations' : 'Trouver un prestataire' ?></h1>
            <p><?php if ($role === 'prestataire'): ?><?= count($prestations) ?> prestation<?= count($prestations) > 1 ? 's' : '' ?> publiée<?= count($prestations) > 1 ? 's' : '' ?>.<?php else: ?>Comparez les offres et les prix, puis commandez. Votre paiement reste protégé.<?php endif; ?></p>
        </div>
        <?php if ($role === 'prestataire'): ?>
            <?php if (!empty($user['est_valide'])): ?>
                <a href="<?= APP_URL ?>/pages/create_prestation.php" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Nouvelle prestation
                </a>
            <?php else: ?>
                <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-2">
                    <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i> Compte en attente de validation
                </span>
            <?php endif; ?>
        <?php endif; ?>
    </div>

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

    <?php if ($prestations): ?>
    <div class="sv-grid">
        <?php foreach ($prestations as $p): $prix = (float)($p['prix_prestation'] ?? 0); ?>
        <article class="sv-card">
            <div class="sv-card-top">
                <span class="sv-ico" aria-hidden="true"><i class="bi <?= e($p['icone_categorie'] ?: 'bi-tag') ?>"></i></span>
                <div class="sv-cat"><?= e($p['nom_categorie']) ?><small><?= e($p['nom_service']) ?></small></div>
                <?php if ($role === 'prestataire' && empty($p['est_active'])): ?>
                    <span class="badge bg-secondary-subtle text-secondary-emphasis sv-off">Désactivée</span>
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
                    <a href="<?= APP_URL ?>/pages/edit_prestation.php?id=<?= (int)$p['id_prestation'] ?>" class="btn btn-outline-primary">Modifier</a>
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