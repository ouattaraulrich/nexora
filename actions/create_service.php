<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/prestation.php';

requireRole('prestataire');
requirePost('/pages/create_prestation.php');
verifyCsrf();

if (empty(currentUser()['est_valide'])) {
    setFlash('warning', 'Votre compte doit être validé par un administrateur avant de créer des prestations.');
    redirect('/pages/dashboard.php');
}

$db = getDB();
[$p, $erreur] = readPrestationForm($db);
if ($erreur) {
    setFlash('error', $erreur);
    redirect('/pages/create_prestation.php');
}

$db->prepare("
    INSERT INTO Prestation (titre_prestation, description_prestation, prix_prestation,
                            id_service, id_utilisateur, est_active, datecrea_prestation)
    VALUES (?, ?, ?, ?, ?, ?, NOW())
")->execute([$p['titre'], $p['description'], $p['prix'], $p['id_service'], $_SESSION['user_id'], $p['est_active']]);

setFlash('success', 'Prestation créée avec succès.');
redirect('/pages/services.php');
