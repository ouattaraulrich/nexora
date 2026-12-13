<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../config/config.php';
requireRole('prestataire');

$user = currentUser();
if (!$user['est_valide']) {
    setFlash('warning', 'Votre compte doit être validé par un administrateur avant de créer des prestations.');
    header('Location: ' . APP_URL . '/pages/dashboard.php'); exit;
}

$db         = getDB();
$categories = $db->query("SELECT * FROM Categorie ORDER BY nom_categorie")->fetchAll();
$services   = $db->query("SELECT * FROM Service ORDER BY nom_service")->fetchAll();

$svcByCat = [];
foreach ($services as $sv) {
    $svcByCat[$sv['id_categorie']][] = $sv;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer une prestation — <?= e(APP_NAME) ?></title>
<?php $extraCss = ['app.css']; require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<main class="container ax-main">
    <a href="<?= APP_URL ?>/pages/services.php" class="ax-back"><i class="bi bi-arrow-left" aria-hidden="true"></i> Mes prestations</a>
    <?= flashHtml() ?>

    <header class="ax-head">
        <div>
            <h1 class="ax-title">Nouvelle offre</h1>
            <p class="ax-sub">Trois informations suffisent. La carte montre ce que les clients verront dans le catalogue.</p>
        </div>
    </header>

<?php
$form = ['action' => APP_URL . '/actions/create_service.php', 'submit' => "Publier l'offre", 'p' => []];
require __DIR__ . '/../includes/prestation_form.php';
?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
