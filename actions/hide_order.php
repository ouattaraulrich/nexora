<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';

// Masque une commande terminée ou annulée de l'historique de l'utilisateur (sans la supprimer)
requireRole('client', 'prestataire');
requirePost();
verifyCsrf();

$db         = getDB();
$idCommande = (int)($_POST['id_commande'] ?? 0);
$userId     = (int)$_SESSION['user_id'];

try {
    if (currentRole() === 'prestataire') {
        $stmt = $db->prepare("
            UPDATE Commande c
            JOIN cibler ci    ON ci.id_commande  = c.id_commande
            JOIN Prestation p ON p.id_prestation = ci.id_prestation
            SET c.masquee_prestataire = 1
            WHERE c.id_commande = ? AND p.id_utilisateur = ? AND c.statut IN (?, ?)
        ");
    } else {
        $stmt = $db->prepare("
            UPDATE Commande c
            SET c.masquee_client = 1
            WHERE c.id_commande = ? AND c.id_utilisateur = ? AND c.statut IN (?, ?)
        ");
    }
    $stmt->execute([$idCommande, $userId, STATUT_TERMINEE, STATUT_ANNULEE]);

    if ($stmt->rowCount() > 0) {
        setFlash('info', 'Commande masquée de votre historique.');
    } else {
        setFlash('warning', 'Seule une commande terminée ou annulée peut être masquée.');
    }
} catch (PDOException $e) {
    error_log('[Nexora] hide_order : ' . $e->getMessage());
    setFlash('error', 'Erreur lors de l\'opération.');
}

redirect('/pages/dashboard.php');
