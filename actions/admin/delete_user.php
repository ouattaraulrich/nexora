<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/guards.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();
requirePost('/pages/admin/users.php');
verifyCsrf();

$userId = (int)($_POST['user_id'] ?? 0);
$db     = getDB();

if ($userId === (int)$_SESSION['user_id']) {
    setFlash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
    redirect('/pages/admin/users.php');
}

// Un compte qui a des commandes ou de l'argent en jeu ne doit pas disparaître : on garde l'historique
$check = $db->prepare("
    SELECT u.est_admin, u.solde_portefeuille,
           (SELECT COUNT(*) FROM Commande c WHERE c.id_utilisateur = u.id_utilisateur) AS nb_commandes_client,
           (SELECT COUNT(*) FROM cibler ci JOIN Prestation p ON p.id_prestation = ci.id_prestation
             WHERE p.id_utilisateur = u.id_utilisateur) AS nb_commandes_prestataire
    FROM Utilisateur u WHERE u.id_utilisateur = ?
");
$check->execute([$userId]);
$u = $check->fetch();

if (!$u) {
    setFlash('error', 'Utilisateur introuvable.');
} elseif ($u['est_admin']) {
    setFlash('error', 'Un compte administrateur ne peut pas être supprimé ici.');
} elseif ($u['nb_commandes_client'] > 0 || $u['nb_commandes_prestataire'] > 0 || (float)$u['solde_portefeuille'] != 0.0) {
    setFlash('warning', 'Suppression impossible : ce compte a des commandes ou un solde. Son historique doit être conservé.');
} else {
    try {
        $db->prepare("DELETE FROM Utilisateur WHERE id_utilisateur = ?")->execute([$userId]);
        setFlash('success', 'Utilisateur supprimé.');
    } catch (PDOException $e) {
        error_log('[Nexora] delete_user : ' . $e->getMessage());
        setFlash('error', 'Suppression impossible : des données sont encore liées à ce compte.');
    }
}

redirect('/pages/admin/users.php');
