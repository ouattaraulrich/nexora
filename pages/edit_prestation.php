<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../config/config.php';

// Sécurité : Seul un prestataire peut accéder à cette page
requireRole('prestataire');

$user = currentUser();
$db   = getDB();
$id   = (int)($_GET['id'] ?? 0);

// Récupération de la prestation avec sa catégorie actuelle
$stmt = $db->prepare("
    SELECT p.*, s.id_categorie FROM Prestation p
    JOIN Service s ON s.id_service = p.id_service
    WHERE p.id_prestation = ? AND p.id_utilisateur = ?
");
$stmt->execute([$id, $user['id_utilisateur']]);
$prestation = $stmt->fetch();

if (!$prestation) {
    setFlash('error', 'Prestation introuvable.');
    header('Location: ' . APP_URL . '/pages/services.php'); 
    exit;
}

// Données pour les listes déroulantes
$categories = $db->query("SELECT * FROM Categorie ORDER BY nom_categorie")->fetchAll();
$services   = $db->query("SELECT * FROM Service ORDER BY nom_service")->fetchAll();

// Groupage des services par catégorie pour le JavaScript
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
    <title>Modifier une prestation — <?= e(APP_NAME) ?></title>
<?php $extraCss = ['app.css']; require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<main class="container ax-main">
    <a href="<?= APP_URL ?>/pages/services.php" class="ax-back"><i class="bi bi-arrow-left" aria-hidden="true"></i> Mes prestations</a>
    <?= flashHtml() ?>

    <header class="ax-head">
        <div>
            <h1 class="ax-title">Modifier l'offre</h1>
            <p class="ax-sub">Un nouveau prix ne s'applique qu'aux prochaines commandes : celles déjà passées gardent leur montant.</p>
        </div>
    </header>

<?php
$form = ['action' => APP_URL . '/actions/update_service.php', 'submit' => 'Enregistrer les modifications', 'p' => $prestation];
require __DIR__ . '/../includes/prestation_form.php';
?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
