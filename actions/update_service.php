<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/prestation.php';

requireRole('prestataire');
requirePost('/pages/services.php');
verifyCsrf();

$id = (int)($_POST['prestation_id'] ?? 0);
$db = getDB();

[$p, $erreur] = readPrestationForm($db);
if ($erreur) {
    setFlash('error', $erreur);
    redirect('/pages/edit_prestation.php?id=' . $id);
}

// Le changement de prix ne s'applique qu'aux nouvelles commandes (le montant des commandes existantes est figé)
$stmt = $db->prepare("
    UPDATE Prestation
    SET titre_prestation = ?, description_prestation = ?,
        prix_prestation  = ?, id_service = ?, est_active = ?
    WHERE id_prestation = ? AND id_utilisateur = ?
");
$stmt->execute([$p['titre'], $p['description'], $p['prix'], $p['id_service'], $p['est_active'], $id, $_SESSION['user_id']]);

setFlash('success', 'Prestation mise à jour.');
redirect('/pages/services.php');
