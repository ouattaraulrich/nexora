<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/guards.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../config/config.php';

requireAdmin();

$db     = getDB();
$search = trim($_GET['q'] ?? '');
$rRole  = $_GET['role'] ?? '';
$valide = isset($_GET['valide']) ? (int)$_GET['valide'] : -1;

$sql = "SELECT u.*, q.nom_quartier, v.nom_ville
        FROM Utilisateur u
        LEFT JOIN Quartier q ON q.id_quartier = u.id_quartier
        LEFT JOIN Ville v ON v.id_ville = q.id_ville
        WHERE 1";
$params = [];

if ($search) { 
    $sql .= " AND (u.nom_utilisateur LIKE ? OR u.prenom_utilisateur LIKE ? OR u.email_utilisateur LIKE ? OR u.num_utilisateur LIKE ?)";
    $params = array_merge($params, ["%$search%","%$search%","%$search%","%$search%"]);
}
if ($rRole === 'prestataire') { $sql .= " AND u.est_prestataire = 1"; }
if ($rRole === 'client')      { $sql .= " AND u.est_prestataire = 0 AND u.est_admin = 0"; }
if ($valide === 0)            { $sql .= " AND u.est_prestataire = 1 AND u.est_valide = 0"; }
if ($valide === 1)            { $sql .= " AND u.est_valide = 1"; }

$sql .= " ORDER BY u.id_utilisateur DESC";
$stmt = $db->prepare($sql); 
$stmt->execute($params);
$users = $stmt->fetchAll();
$nb = count($users);
$filtre = $search !== '' || $rRole !== '' || $valide !== -1;
$returnQuery = $_SERVER['QUERY_STRING'] ?? '';
$chips = ['' => 'Tous', 'client' => 'Clients', 'prestataire' => 'Prestataires'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilisateurs — <?= e(APP_NAME) ?></title>
<?php require __DIR__ . '/../../includes/head_assets.php'; ?>
</head>
<body class="mq-app">

<?php $adminActive = 'users'; require __DIR__ . '/../../includes/admin_nav.php'; ?>

<main class="mq-main mq-adm mq-users">
    <?= flashHtml() ?>

    <div class="mq-head is-tight">
        <div>
            <h1 class="mq-h1">Utilisateurs</h1>
            <p class="mq-lead">Validez les prestataires, supprimez un compte ou retrouvez un client.</p>
        </div>
    </div>

    <form role="search" method="GET" class="mq-ufilter">
        <label for="q">Rechercher</label>
        <input type="search" name="q" id="q" placeholder="Nom, e-mail ou téléphone" value="<?= e($search) ?>">
        <label for="role" class="mq-sr">Rôle</label>
        <select name="role" id="role">
            <option value="">Tous les rôles</option>
            <option value="client" <?= $rRole === 'client' ? 'selected' : '' ?>>Clients</option>
            <option value="prestataire" <?= $rRole === 'prestataire' ? 'selected' : '' ?>>Prestataires</option>
        </select>
        <label for="valide" class="mq-sr">Statut</label>
        <select name="valide" id="valide">
            <option value="-1">Tous les statuts</option>
            <option value="0" <?= $valide === 0 ? 'selected' : '' ?>>À valider</option>
            <option value="1" <?= $valide === 1 ? 'selected' : '' ?>>Validés</option>
        </select>
        <button type="submit" class="mq-btn is-black">Filtrer</button>
    </form>

    <nav class="mq-uchips mq-mob" aria-label="Filtrer par rôle">
        <?php foreach ($chips as $k => $label):
            $qs = http_build_query(array_filter(['q' => $search, 'role' => $k])); ?>
            <a href="users.php<?= $qs ? '?' . e($qs) : '' ?>"<?= $rRole === $k && $valide === -1 ? ' class="is-on" aria-current="true"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$users): ?>
        <div class="mq-panel"><p class="mq-empty"><strong>Aucun utilisateur trouvé</strong><?= $filtre ? 'Essayez un autre nom ou retirez un filtre.' : 'Les comptes apparaîtront ici dès les premières inscriptions.' ?></p></div>
    <?php else: ?>
    <section class="mq-panel mq-utable">
        <table class="mq-table">
            <thead><tr>
                <th scope="col" style="width:28%">Utilisateur</th>
                <th scope="col" style="width:28%">Contact</th>
                <th scope="col" style="width:14%">Rôle</th>
                <th scope="col" style="width:14%">Statut</th>
                <th scope="col" style="width:16%" class="is-end">Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach ($users as $u):
                $nom  = $u['prenom_utilisateur'] . ' ' . $u['nom_utilisateur'];
                $role = $u['est_admin'] ? 'Administrateur' : ($u['est_prestataire'] ? 'Prestataire' : 'Client');
                $aValider = $u['est_prestataire'] && !$u['est_valide'];
                [$stTxt, $stCls] = $aValider ? ['À valider', ''] : ($u['est_prestataire'] ? ['Vérifié', 'is-ok'] : ['Actif', 'is-ok']); ?>
                <tr>
                    <th scope="row">
                        <span class="mq-av" aria-hidden="true"><?= e(initials($nom)) ?></span>
                        <div><div class="mq-uname"><?= e($nom) ?></div><div class="mq-usub"><span class="mq-mob"><?= $role ?>, </span><?= e($u['nom_quartier'] ?? 'Non précisé') ?></div></div>
                        <span class="mq-pill <?= $stCls ?> mq-mob"><?= $stTxt ?></span>
                    </th>
                    <td class="mq-ucontact"><div><?= e($u['email_utilisateur']) ?></div><div class="mq-usub"><?= e($u['num_utilisateur'] ?: 'Pas de téléphone') ?></div></td>
                    <td class="mq-desk"><?= $role ?></td>
                    <td class="mq-desk"><span class="mq-pill <?= $stCls ?>"><?= $stTxt ?></span></td>
                    <td class="mq-uacts">
                        <?php if ($aValider): ?>
                            <form action="<?= APP_URL ?>/actions/admin/validate_provider.php" method="POST">
                                <?= csrfField() ?>
                                <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
                                <input type="hidden" name="user_id" value="<?= (int)$u['id_utilisateur'] ?>">
                                <button type="submit" class="mq-btn is-green is-xs">Valider</button>
                            </form>
                        <?php endif; ?>
                        <?php if (!$u['est_admin']): ?>
                            <form action="<?= APP_URL ?>/actions/admin/delete_user.php" method="POST" data-nom="<?= e($nom) ?>"
                                  onsubmit="return confirm('Supprimer le compte de ' + this.dataset.nom + ' ? Cette action est définitive.')">
                                <?= csrfField() ?>
                                <input type="hidden" name="user_id" value="<?= (int)$u['id_utilisateur'] ?>">
                                <button type="submit" class="mq-btn is-outline is-xs">Supprimer</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <?php endif; ?>
</main>

</body>
</html>
