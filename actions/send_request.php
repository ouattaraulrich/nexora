<?php
/**
 * Un client commande une prestation depuis le catalogue.
 * Le prix est figé dans la commande (montant_total + cibler.prix_unitaire) :
 * une modification ultérieure du prix par le prestataire ne change pas ce que le client paie.
 */
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('client');
requirePost('/pages/services.php');
verifyCsrf();

$idPrestation = (int)($_POST['prestation_id'] ?? 0);
$userId       = (int)$_SESSION['user_id'];
$user         = currentUser();
$db           = getDB();

$stmt = $db->prepare("
    SELECT p.prix_prestation, p.id_utilisateur
    FROM Prestation p
    JOIN Utilisateur u ON u.id_utilisateur = p.id_utilisateur AND u.est_valide = 1
    WHERE p.id_prestation = ? AND p.est_active = 1
");
$stmt->execute([$idPrestation]);
$prestation = $stmt->fetch();

if (!$prestation) {
    setFlash('error', 'Prestation introuvable ou indisponible.');
    redirect('/pages/services.php');
}
if ((float)$prestation['prix_prestation'] <= 0) {
    setFlash('error', 'Cette prestation n\'a pas encore de prix : contactez le prestataire.');
    redirect('/pages/services.php');
}

$prix = (float)$prestation['prix_prestation'];

try {
    $db->beginTransaction();

    $db->prepare("
        INSERT INTO Commande (date_commande, montant_total, statut, id_quartier, id_utilisateur)
        VALUES (NOW(), ?, ?, ?, ?)
    ")->execute([$prix, STATUT_EN_ATTENTE, $user['id_quartier'], $userId]);
    $idCommande = (int)$db->lastInsertId();

    $db->prepare("
        INSERT INTO cibler (id_prestation, id_commande, prix_unitaire, quantite)
        VALUES (?, ?, ?, 1)
    ")->execute([$idPrestation, $idCommande, $prix]);

    $db->commit();
    setFlash('success', "Commande CMD-$idCommande envoyée ! Payez-la pour que le prestataire puisse l'accepter.");
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('[Nexora] send_request : ' . $e->getMessage());
    setFlash('error', 'La commande n\'a pas pu être créée. Réessayez.');
    redirect('/pages/services.php');
}

redirect('/pages/dashboard.php');
