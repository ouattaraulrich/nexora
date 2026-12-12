<?php
/**
 * Paiement en séquestre : le montant de la commande est débité du portefeuille du client
 * et reste bloqué jusqu'à la fin de la mission (complete_order) ou l'annulation (cancel_order).
 */
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('client');
requirePost();
verifyCsrf();

$db         = getDB();
$idCommande = (int)($_POST['id_commande'] ?? 0);
$userId     = (int)$_SESSION['user_id'];

try {
    $db->beginTransaction();

    // Verrouille la commande pour éviter un double paiement (double clic, deux onglets)
    $stmt = $db->prepare("
        SELECT id_commande, montant_total FROM Commande
        WHERE id_commande = ? AND id_utilisateur = ? AND statut = ? AND paiement_securise = 0
        FOR UPDATE
    ");
    $stmt->execute([$idCommande, $userId, STATUT_EN_ATTENTE]);
    $commande = $stmt->fetch();

    if (!$commande || (float)$commande['montant_total'] <= 0) {
        $db->rollBack();
        setFlash('warning', 'Cette commande ne peut pas être payée (déjà payée, annulée ou introuvable).');
        redirect('/pages/dashboard.php');
    }

    $montant = (float)$commande['montant_total'];
    walletMove($db, $userId, -$montant, 'sequestre', "Paiement sécurisé commande CMD-$idCommande", $idCommande);

    $db->prepare("UPDATE Commande SET paiement_securise = 1 WHERE id_commande = ?")->execute([$idCommande]);
    $db->commit();

    setFlash('success', 'Fonds sécurisés : ' . formatMontant($montant) . ' F sont bloqués jusqu\'à la fin de la mission. Le prestataire peut confirmer la commande.');
} catch (SoldeInsuffisantException $e) {
    if ($db->inTransaction()) $db->rollBack();
    setFlash('warning', 'Solde insuffisant : rechargez votre portefeuille pour payer cette commande.');
    redirect('/pages/wallet.php');
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('[Nexora] process_escrow : ' . $e->getMessage());
    setFlash('error', 'Le paiement a échoué. Aucun montant n\'a été débité.');
}

redirect('/pages/dashboard.php');
