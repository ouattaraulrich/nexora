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
    <title>Catalogue — <?= e(APP_NAME) ?></title>
<?php require __DIR__ . '/../../includes/head_assets.php'; ?>
</head>
<body class="mq-app">

<?php $adminActive = 'categories'; require __DIR__ . '/../../includes/admin_nav.php'; ?>

<main class="mq-main mq-adm mq-catadm">
    <?= flashHtml() ?>

    <div class="mq-head is-tight">
        <div>
            <h1 class="mq-h1"><span class="mq-desk">Catégories et services</span><span class="mq-mob">Catalogue</span></h1>
            <p class="mq-lead">Organisez le catalogue et surveillez les offres publiées par les prestataires.</p>
        </div>
    </div>

    <div class="mq-adm-cols">
        <section class="mq-panel is-adm mq-cbox">
            <div class="mq-panel-head"><h2>Catégories</h2><span class="mq-chip"><?= count($categories) ?></span></div>
            <form action="<?= APP_URL ?>/actions/admin/manage_categorie.php" method="POST" class="mq-cform">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add">
                <label for="nomCat">Nouvelle catégorie</label>
                <div class="mq-cform-row">
                    <input type="text" name="nom_categorie" id="nomCat" placeholder="Nouvelle catégorie" required maxlength="100">
                    <button type="submit" class="mq-btn is-green">Ajouter</button>
                </div>
            </form>
            <div class="mq-ctags">
                <?php foreach ($categories as $c): ?>
                    <span class="mq-ctag"><?= e($c['nom_categorie']) ?>
                        <form action="<?= APP_URL ?>/actions/admin/manage_categorie.php" method="POST" data-nom="<?= e($c['nom_categorie']) ?>"
                              onsubmit="return confirm('Supprimer la catégorie ' + this.dataset.nom + ' ?')">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id_categorie" value="<?= (int)$c['id_categorie'] ?>">
                            <button type="submit" aria-label="Supprimer la catégorie <?= e($c['nom_categorie']) ?>">×</button>
                        </form>
                    </span>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="mq-panel is-adm mq-cbox">
            <div class="mq-panel-head"><h2>Types de service</h2></div>
            <form action="<?= APP_URL ?>/actions/admin/manage_categorie.php" method="POST" class="mq-cform is-svc">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add_service">
                <div class="mq-cf"><label for="nomSvc">Nouveau type de service</label><input type="text" name="nom_service" id="nomSvc" placeholder="Ex. : Tresses" required maxlength="100"></div>
                <div class="mq-cform-row">
                    <div class="mq-cf"><label for="catSvc">Catégorie</label>
                        <select name="id_categorie" id="catSvc" required>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int)$c['id_categorie'] ?>"><?= e($c['nom_categorie']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="mq-btn is-green">Ajouter</button>
                </div>
            </form>
            <ul class="mq-svcs">
                <?php foreach ($services as $sv): ?>
                    <li><strong><?= e($sv['nom_service']) ?></strong><span><?= e($sv['nom_categorie']) ?></span>
                        <form action="<?= APP_URL ?>/actions/admin/manage_categorie.php" method="POST" data-nom="<?= e($sv['nom_service']) ?>"
                              onsubmit="return confirm('Supprimer le service ' + this.dataset.nom + ' ?')">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete_service">
                            <input type="hidden" name="id_service" value="<?= (int)$sv['id_service'] ?>">
                            <button type="submit" aria-label="Supprimer le service <?= e($sv['nom_service']) ?>">×</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

    <section class="mq-panel is-adm mq-coffers">
        <div class="mq-panel-head"><h2>Dernières offres publiées</h2></div>
        <?php if (!$offres): ?>
            <p class="mq-empty"><strong>Aucune offre</strong>Les offres des prestataires apparaîtront ici.</p>
        <?php else: ?>
        <div class="mq-table-wrap">
            <table class="mq-table">
                <thead><tr>
                    <th scope="col" style="width:34%">Offre</th><th scope="col" style="width:22%">Prestataire</th>
                    <th scope="col" style="width:14%" class="is-end">Prix</th><th scope="col" style="width:14%">État</th>
                    <th scope="col" style="width:16%"><span class="mq-sr">Détail</span></th>
                </tr></thead>
                <tbody>
                <?php foreach ($offres as $o): $prix = (float)($o['prix_prestation'] ?? 0); ?>
                    <tr>
                        <th scope="row"><div><?= e($o['titre_prestation']) ?></div><span class="mq-usub mq-mob"><?= e($o['prenom_utilisateur'] . ' ' . $o['nom_utilisateur']) ?></span>
                            <span class="mq-pill <?= $o['est_active'] ? 'is-ok' : '' ?> mq-mob"><?= $o['est_active'] ? 'En ligne' : 'Masquée' ?></span></th>
                        <td class="mq-desk"><?= e($o['prenom_utilisateur'] . ' ' . $o['nom_utilisateur']) ?></td>
                        <td class="mq-cprice"><?= $prix > 0 ? formatMontant($prix) . ' FCFA' : 'Sur devis' ?></td>
                        <td class="mq-desk"><span class="mq-pill <?= $o['est_active'] ? 'is-ok' : '' ?>"><?= $o['est_active'] ? 'En ligne' : 'Masquée' ?></span></td>
                        <td class="mq-clink"><a href="details_prestation.php?id=<?= (int)$o['id_prestation'] ?>">Voir le détail</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
</main>

</body>
</html>
