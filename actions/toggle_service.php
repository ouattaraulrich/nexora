<?php
/**
 * Masque une offre du catalogue, ou la remet en ligne.
 * Seul le prestataire propriétaire de l'offre peut le faire.
 */
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

requireRole('prestataire');
requirePost('/pages/services.php');
verifyCsrf();

$id = (int)($_POST['prestation_id'] ?? 0);
$db = getDB();

$stmt = $db->prepare("SELECT est_active FROM Prestation WHERE id_prestation = ? AND id_utilisateur = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
$actuel = $stmt->fetchColumn();

if ($actuel === false) {
    setFlash('error', 'Offre introuvable.');
    redirect('/pages/services.php');
}

$nouveau = (int)$actuel === 1 ? 0 : 1;
$db->prepare("UPDATE Prestation SET est_active = ? WHERE id_prestation = ? AND id_utilisateur = ?")
   ->execute([$nouveau, $id, $_SESSION['user_id']]);

setFlash('success', $nouveau ? 'Offre remise en ligne : les clients la voient de nouveau.' : 'Offre masquée : elle n\'apparaît plus dans le catalogue.');
redirect('/pages/services.php');
