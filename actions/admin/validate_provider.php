<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/guards.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();
requirePost('/pages/admin/users.php');
verifyCsrf();

$userId = (int)($_POST['user_id'] ?? 0);
$stmt   = getDB()->prepare("UPDATE Utilisateur SET est_valide = 1 WHERE id_utilisateur = ? AND est_prestataire = 1");
$stmt->execute([$userId]);

if ($stmt->rowCount() > 0) {
    setFlash('success', 'Prestataire validé : il peut maintenant publier des prestations.');
} else {
    setFlash('warning', 'Aucun prestataire à valider pour ce compte.');
}

// Retour sur la liste en conservant les filtres
$back = '/pages/admin/users.php';
if (!empty($_POST['return_query']) && preg_match('/^[\w=&%+.\-]*$/', $_POST['return_query'])) {
    $back .= '?' . $_POST['return_query'];
}
redirect($back);
