<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/guards.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../config/config.php';

requireAdmin();
$db = getDB();

// Données
$categories = $db->query("SELECT c.*, COUNT(s.id_service) AS nb_services FROM Categorie c LEFT JOIN Service s ON s.id_categorie = c.id_categorie GROUP BY c.id_categorie ORDER BY c.nom_categorie ASC")->fetchAll();
$services = $db->query("SELECT s.*, c.nom_categorie FROM Service s JOIN Categorie c ON c.id_categorie = s.id_categorie ORDER BY c.nom_categorie ASC, s.nom_service ASC")->fetchAll();
$offres = $db->query("SELECT p.*, s.nom_service, u.nom_utilisateur, u.prenom_utilisateur FROM Prestation p JOIN Service s ON s.id_service = p.id_service JOIN Utilisateur u ON u.id_utilisateur = p.id_utilisateur ORDER BY p.id_prestation DESC LIMIT 10")->fetchAll();
$nbEnLigne = (int)$db->query("SELECT COUNT(*) FROM Prestation WHERE est_active = 1")->fetchColumn();
$svcParCat = [];
foreach ($services as $sv) { $svcParCat[$sv['nom_categorie']][] = $sv; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catégories et services — <?= e(APP_NAME) ?></title>
<?php $extraCss = ['app.css']; require __DIR__ . '/../../includes/head_assets.php'; ?>
</head>
<body class="ax-admin">

<?php $adminActive = 'categories'; require __DIR__ . '/../../includes/admin_nav.php'; ?>

<main class="main-wrapper">
    <header class="ax-head">
        <div>
            <h1 class="ax-title">Catégories et services</h1>
            <p class="ax-sub">Le classement que voient les clients dans le catalogue, et que choisissent les prestataires pour leurs offres.</p>
        </div>
    </header>

    <?= flashHtml() ?>

    <div class="ax-stats ax-stats-3 mb-4">
        <div class="ax-stat">
            <div class="ax-stat-top">Catégories <span class="ax-stat-ico"><i class="bi bi-grid-fill" aria-hidden="true"></i></span></div>
            <div class="ax-stat-num"><?= count($categories) ?></div>
        </div>
        <div class="ax-stat">
            <div class="ax-stat-top">Types de service <span class="ax-stat-ico is-run"><i class="bi bi-layers-half" aria-hidden="true"></i></span></div>
            <div class="ax-stat-num"><?= count($services) ?></div>
        </div>
        <div class="ax-stat">
            <div class="ax-stat-top">Offres en ligne <span class="ax-stat-ico is-done"><i class="bi bi-megaphone" aria-hidden="true"></i></span></div>
            <div class="ax-stat-num"><?= $nbEnLigne ?></div>
        </div>
    </div>

    <div class="row g-3 mb-4 align-items-start">
        <div class="col-xl-5">
            <section class="ax-panel">
                <div class="ax-panel-head">
                    <h2 class="ax-panel-title"><i class="bi bi-grid" aria-hidden="true"></i> Catégories</h2>
                    <span class="ax-count"><?= count($categories) ?></span>
                </div>
                <form action="<?= APP_URL ?>/actions/admin/manage_categorie.php" method="POST" class="ax-inline-form ax-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add">
                    <span class="ax-icon-preview" aria-hidden="true"><i class="bi bi-tag" id="iconPreview"></i></span>
                    <div class="flex-grow-1 min-w-0">
                        <label class="visually-hidden" for="nomCat">Nom de la catégorie</label>
                        <input type="text" name="nom_categorie" id="nomCat" class="form-control" placeholder="Nouvelle catégorie" required>
                    </div>
                    <div class="ax-icon-field">
                        <label class="visually-hidden" for="iconeCat">Icône Bootstrap</label>
                        <input type="text" name="icone_categorie" id="iconeCat" class="form-control" placeholder="bi-house" pattern="bi-[a-z0-9\-]{1,40}">
                    </div>
                    <button type="submit" class="btn btn-primary ax-act">Ajouter</button>
                </form>
                <p class="ax-hint px-4 pb-2 m-0">Icône : un nom de <a href="https://icons.getbootstrap.com/" target="_blank" rel="noopener">Bootstrap Icons</a>, par exemple bi-house ou bi-truck.</p>
                <ul class="ax-list">
                    <?php foreach ($categories as $c): $n = (int)$c['nb_services']; ?>
                    <li>
                        <span class="sv-ico" aria-hidden="true"><i class="bi <?= e($c['icone_categorie'] ?: 'bi-tag') ?>"></i></span>
                        <div class="min-w-0 flex-grow-1">
                            <strong><?= e($c['nom_categorie']) ?></strong>
                            <small><?= $n ?> service<?= $n > 1 ? 's' : '' ?></small>
                        </div>
                        <form action="<?= APP_URL ?>/actions/admin/manage_categorie.php" method="POST" class="m-0" onsubmit="return confirm('Supprimer la catégorie <?= e(addslashes($c['nom_categorie'])) ?> ?')">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id_categorie" value="<?= (int)$c['id_categorie'] ?>">
                            <button type="submit" class="ax-icon-btn is-danger" aria-label="Supprimer la catégorie <?= e($c['nom_categorie']) ?>"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                        </form>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        </div>

        <div class="col-xl-7">
            <section class="ax-panel">
                <div class="ax-panel-head">
                    <h2 class="ax-panel-title"><i class="bi bi-layers" aria-hidden="true"></i> Types de service</h2>
                    <span class="ax-count"><?= count($services) ?></span>
                </div>
                <form action="<?= APP_URL ?>/actions/admin/manage_categorie.php" method="POST" class="ax-inline-form ax-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add_service">
                    <div class="ax-fixed-cat">
                        <label class="visually-hidden" for="catSvc">Catégorie</label>
                        <select name="id_categorie" id="catSvc" class="form-select" required>
                            <option value="">Catégorie</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int)$c['id_categorie'] ?>"><?= e($c['nom_categorie']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <label class="visually-hidden" for="nomSvc">Nom du service</label>
                        <input type="text" name="nom_service" id="nomSvc" class="form-control" placeholder="Nouveau type de service" required>
                    </div>
                    <button type="submit" class="btn btn-primary ax-act">Ajouter</button>
                </form>
                <div class="ax-svc-groups">
                    <?php foreach ($svcParCat as $cat => $items): ?>
                        <div class="ax-svc-group">
                            <h3><?= e($cat) ?></h3>
                            <ul>
                                <?php foreach ($items as $sv): ?>
                                <li class="ax-tag">
                                    <?= e($sv['nom_service']) ?>
                                    <form action="<?= APP_URL ?>/actions/admin/manage_categorie.php" method="POST" class="d-inline m-0" onsubmit="return confirm('Supprimer le service <?= e(addslashes($sv['nom_service'])) ?> ?')">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete_service">
                                        <input type="hidden" name="id_service" value="<?= (int)$sv['id_service'] ?>">
                                        <button type="submit" aria-label="Supprimer le service <?= e($sv['nom_service']) ?>"><i class="bi bi-x" aria-hidden="true"></i></button>
                                    </form>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
    </div>

    <section class="ax-panel">
        <div class="ax-panel-head">
            <h2 class="ax-panel-title"><i class="bi bi-megaphone" aria-hidden="true"></i> Dernières offres publiées</h2>
        </div>
        <div class="table-responsive">
            <table class="ax-table is-stack">
                <thead>
                    <tr><th>Offre</th><th>Prestataire</th><th>Prix</th><th>État</th><th class="text-end"><span class="visually-hidden">Détails</span></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($offres as $o): $prix = (float)($o['prix_prestation'] ?? 0); ?>
                    <tr>
                        <td><strong class="d-block text-dark"><?= e($o['titre_prestation']) ?></strong><small class="text-body-secondary"><?= e($o['nom_service']) ?></small></td>
                        <td>
                            <div class="ax-who">
                                <span class="ax-av" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string)$o['prenom_utilisateur'], 0, 1))) ?></span>
                                <span class="fw-semibold"><?= e($o['prenom_utilisateur'] . ' ' . $o['nom_utilisateur']) ?></span>
                            </div>
                        </td>
                        <td class="text-nowrap"><?= $prix > 0 ? '<strong>' . formatMontant($prix) . '</strong> <small class="text-body-secondary">FCFA</small>' : '<span class="text-body-secondary">Sur devis</span>' ?></td>
                        <td><span class="ax-pill <?= $o['est_active'] ? 'is-ok' : '' ?>"><?= $o['est_active'] ? 'En ligne' : 'Hors ligne' ?></span></td>
                        <td class="text-end"><a href="details_prestation.php?id=<?= (int)$o['id_prestation'] ?>" class="btn btn-light ax-act border">Voir</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<script>
(function () {
    const input = document.getElementById('iconeCat'), preview = document.getElementById('iconPreview');
    input.addEventListener('input', () => {
        const v = input.value.trim();
        preview.className = 'bi ' + (/^bi-[a-z0-9-]{1,40}$/.test(v) ? v : 'bi-tag');
    });
})();
</script>
</body>
</html>
