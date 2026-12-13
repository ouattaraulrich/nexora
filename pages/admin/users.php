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
    $sql .= " AND (u.nom_utilisateur LIKE ? OR u.prenom_utilisateur LIKE ? OR u.email_utilisateur LIKE ?)";
    $params = array_merge($params, ["%$search%","%$search%","%$search%"]); 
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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilisateurs — <?= e(APP_NAME) ?></title>
<?php $extraCss = ['app.css']; require __DIR__ . '/../../includes/head_assets.php'; ?>
</head>
<body class="ax-admin">

<?php $adminActive = 'users'; require __DIR__ . '/../../includes/admin_nav.php'; ?>

<main class="main-wrapper">
    <header class="ax-head">
        <div>
            <h1 class="ax-title">Utilisateurs</h1>
            <p class="ax-sub"><?= $nb ?> compte<?= $nb > 1 ? 's' : '' ?><?= $filtre ? ' correspondant' . ($nb > 1 ? 's' : '') . ' aux filtres' : ' au total' ?>.</p>
        </div>
    </header>

    <?= flashHtml() ?>

    <section class="ax-panel">
        <form method="GET" class="ax-filters" role="search">
            <div class="ax-grow position-relative">
                <label for="q" class="visually-hidden">Rechercher</label>
                <input type="search" name="q" id="q" class="form-control" placeholder="Nom, prénom ou e-mail" value="<?= e($search) ?>">
            </div>
            <div class="ax-fixed">
                <label for="role" class="visually-hidden">Rôle</label>
                <select name="role" id="role" class="form-select">
                    <option value="">Tous les rôles</option>
                    <option value="client" <?= $rRole === 'client' ? 'selected' : '' ?>>Clients</option>
                    <option value="prestataire" <?= $rRole === 'prestataire' ? 'selected' : '' ?>>Prestataires</option>
                </select>
            </div>
            <div class="ax-fixed">
                <label for="valide" class="visually-hidden">Statut</label>
                <select name="valide" id="valide" class="form-select">
                    <option value="-1">Tous les statuts</option>
                    <option value="0" <?= $valide === 0 ? 'selected' : '' ?>>À valider</option>
                    <option value="1" <?= $valide === 1 ? 'selected' : '' ?>>Validés</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary ax-btn">Filtrer</button>
            <?php if ($filtre): ?><a href="users.php" class="ax-link align-self-center">Effacer</a><?php endif; ?>
        </form>

        <?php if (!$users): ?>
            <div class="ax-empty">
                <div class="ax-empty-ico" aria-hidden="true"><i class="bi bi-search"></i></div>
                <h3>Aucun compte trouvé</h3>
                <p>Essayez un autre nom ou retirez un filtre.</p>
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="ax-table is-stack">
                <thead>
                    <tr><th>Utilisateur</th><th>Contact</th><th>Rôle</th><th>Statut</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): $nom = $u['prenom_utilisateur'] . ' ' . $u['nom_utilisateur']; ?>
                    <tr>
                        <td>
                            <div class="ax-who">
                                <span class="ax-av <?= $u['est_prestataire'] ? '' : 'is-indigo' ?>" aria-hidden="true"><?= e(initials($nom)) ?></span>
                                <div class="min-w-0"><strong><?= e($nom) ?></strong><small>n° <?= (int)$u['id_utilisateur'] ?><?= !empty($u['nom_quartier']) ? ', ' . e($u['nom_quartier']) : '' ?></small></div>
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold text-break"><?= e($u['email_utilisateur']) ?></div>
                            <small class="text-body-secondary"><?= e($u['num_utilisateur'] ?: 'Pas de téléphone') ?></small>
                        </td>
                        <td><?= $u['est_admin'] ? '<span class="ax-pill is-night">Admin</span>' : ($u['est_prestataire'] ? 'Prestataire' : 'Client') ?></td>
                        <td>
                            <?php if ($u['est_prestataire']): ?>
                                <span class="ax-pill <?= $u['est_valide'] ? 'is-ok' : 'is-wait' ?>"><i class="bi <?= $u['est_valide'] ? 'bi-patch-check-fill' : 'bi-hourglass-split' ?>" aria-hidden="true"></i> <?= $u['est_valide'] ? 'Validé' : 'À valider' ?></span>
                            <?php else: ?>
                                <span class="ax-pill">Actif</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex justify-content-end gap-2">
                                <?php if ($u['est_prestataire'] && !$u['est_valide']): ?>
                                    <form action="<?= APP_URL ?>/actions/admin/validate_provider.php" method="POST" class="m-0">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id_utilisateur'] ?>">
                                        <button type="submit" class="btn btn-primary ax-act"><i class="bi bi-check-lg" aria-hidden="true"></i> Valider</button>
                                    </form>
                                <?php endif; ?>
                                <?php if (!$u['est_admin']): ?>
                                    <form action="<?= APP_URL ?>/actions/admin/delete_user.php" method="POST" class="m-0" onsubmit="return confirm('Supprimer le compte de <?= e(addslashes($nom)) ?> ? Cette action est définitive.')">
                                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id_utilisateur'] ?>">
                                        <button type="submit" class="ax-icon-btn is-danger" aria-label="Supprimer le compte de <?= e($nom) ?>"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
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
