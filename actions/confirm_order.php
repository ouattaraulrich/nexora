<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';

// Seul le prestataire concerné peut accepter une commande, et seulement une fois payée
requireRole('prestataire');
requirePost();
verifyCsrf();

$db            = getDB();
$idCommande    = (int)($_POST['id_commande'] ?? 0);
$idPrestataire = (int)$_SESSION['user_id'];

try {
    $stmt = $db->prepare("
        UPDATE Commande c
        JOIN cibler ci    ON ci.id_commande  = c.id_commande
        JOIN Prestation p ON p.id_prestation = ci.id_prestation
        SET c.statut = ?
        WHERE c.id_commande = ? AND p.id_utilisateur = ? AND c.statut = ? AND c.paiement_securise = 1
    ");
    $stmt->execute([STATUT_EN_COURS, $idCommande, $idPrestataire, STATUT_EN_ATTENTE]);

    if ($stmt->rowCount() > 0) {
        setFlash('success', 'Commande acceptée. Vous pouvez commencer la mission.');
    } else {
        setFlash('warning', 'Action impossible : commande déjà traitée ou paiement non sécurisé.');
    }
} catch (PDOException $e) {
    error_log('[Nexora] confirm_order : ' . $e->getMessage());
    setFlash('error', 'Erreur lors de la confirmation. Réessayez.');
}

redirect('/pages/dashboard.php');
