<?php
/**
 * Fin de mission : la commande passe à « terminée » et le montant bloqué en séquestre
 * est versé au prestataire.
 */
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('prestataire');
requirePost();
verifyCsrf();

$db            = getDB();
$idCommande    = (int)($_POST['id_commande'] ?? 0);
$idPrestataire = (int)$_SESSION['user_id'];

try {
    $db->beginTransaction();

    $stmt = $db->prepare("
        SELECT c.id_commande, c.montant_total, p.titre_prestation
        FROM Commande c
        JOIN cibler ci    ON ci.id_commande  = c.id_commande
        JOIN Prestation p ON p.id_prestation = ci.id_prestation
        WHERE c.id_commande = ? AND p.id_utilisateur = ? AND c.statut = ? AND c.paiement_securise = 1
        LIMIT 1
        FOR UPDATE
    ");
    $stmt->execute([$idCommande, $idPrestataire, STATUT_EN_COURS]);
    $commande = $stmt->fetch();

    if (!$commande) {
        $db->rollBack();
        setFlash('warning', 'Impossible de terminer : la commande doit être en cours et payée.');
        redirect('/pages/dashboard.php');
    }

    // Le prestataire reçoit exactement ce que le client a payé (montant figé à la commande)
    $montant = (float)$commande['montant_total'];

    $db->prepare("UPDATE Commande SET statut = ? WHERE id_commande = ?")->execute([STATUT_TERMINEE, $idCommande]);
    walletMove($db, $idPrestataire, $montant, 'gain',
        'Gain mission : ' . $commande['titre_prestation'] . " (CMD-$idCommande)", $idCommande);

    $db->commit();
    setFlash('success', 'Mission terminée ! ' . formatMontant($montant) . ' F ont été ajoutés à votre portefeuille.');
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('[Nexora] complete_order : ' . $e->getMessage());
    setFlash('error', 'Erreur lors de la finalisation. Réessayez.');
}

redirect('/pages/dashboard.php');
