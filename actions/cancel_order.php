<?php
/**
 * Annulation d'une commande encore en attente :
 *  - par le client (il change d'avis),
 *  - par le prestataire (il refuse la demande).
 * Si le client avait déjà payé, le montant bloqué lui est intégralement remboursé.
 */
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('client', 'prestataire');
requirePost();
verifyCsrf();

$db         = getDB();
$idCommande = (int)($_POST['id_commande'] ?? 0);
$userId     = (int)$_SESSION['user_id'];
$role       = currentRole();

try {
    $db->beginTransaction();

    if ($role === 'client') {
        $stmt = $db->prepare("
            SELECT c.id_commande, c.id_utilisateur AS id_client, c.montant_total, c.paiement_securise
            FROM Commande c
            WHERE c.id_commande = ? AND c.id_utilisateur = ? AND c.statut = ?
            FOR UPDATE
        ");
    } else {
        $stmt = $db->prepare("
            SELECT c.id_commande, c.id_utilisateur AS id_client, c.montant_total, c.paiement_securise
            FROM Commande c
            JOIN cibler ci    ON ci.id_commande  = c.id_commande
            JOIN Prestation p ON p.id_prestation = ci.id_prestation
            WHERE c.id_commande = ? AND p.id_utilisateur = ? AND c.statut = ?
            LIMIT 1
            FOR UPDATE
        ");
    }
    $stmt->execute([$idCommande, $userId, STATUT_EN_ATTENTE]);
    $commande = $stmt->fetch();

    if (!$commande) {
        $db->rollBack();
        setFlash('warning', 'Seule une commande en attente peut être annulée.');
        redirect('/pages/dashboard.php');
    }

    $db->prepare("UPDATE Commande SET statut = ?, paiement_securise = 0 WHERE id_commande = ?")
       ->execute([STATUT_ANNULEE, $idCommande]);

    $rembourse = 0.0;
    if ($commande['paiement_securise'] && (float)$commande['montant_total'] > 0) {
        $rembourse = (float)$commande['montant_total'];
        walletMove($db, (int)$commande['id_client'], $rembourse, 'remboursement', "Remboursement commande CMD-$idCommande", $idCommande);
    }

    $db->commit();

    $msg = $role === 'client' ? 'Commande annulée.' : 'Demande refusée.';
    if ($rembourse > 0) {
        $msg .= ' ' . formatMontant($rembourse) . ' F ont été remboursés au client.';
    }
    setFlash('success', $msg);
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('[Nexora] cancel_order : ' . $e->getMessage());
    setFlash('error', 'L\'annulation a échoué. Réessayez.');
}

redirect('/pages/dashboard.php');
