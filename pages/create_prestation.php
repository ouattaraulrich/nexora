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
    <title>Nouvelle offre — <?= e(APP_NAME) ?></title>
<?php require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body class="mq-app">
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<main class="mq-main mq-po-page">
    <?= flashHtml() ?>
    <a href="<?= APP_URL ?>/pages/services.php" class="mq-back">Retour à mes offres</a>
    <div class="mq-head">
        <div>
            <h1 class="mq-h1">Nouvelle offre</h1>
            <p class="mq-lead">Trois informations suffisent. La carte montre ce que les clients verront dans le catalogue.</p>
        </div>
    </div>
<?php
$form = ['action' => APP_URL . '/actions/create_service.php', 'submit' => "Publier l'offre", 'p' => []];
require __DIR__ . '/../includes/prestation_form.php';
?>
</main>

</body>
</html>
