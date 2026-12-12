<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('client', 'prestataire');
requirePost('/pages/wallet.php');
verifyCsrf();

if (!WALLET_DEMO_RECHARGE) {
    setFlash('warning', 'La recharge en ligne n\'est pas encore disponible.');
    redirect('/pages/wallet.php');
}

$userId    = (int)$_SESSION['user_id'];
$montant   = filter_var($_POST['montant'] ?? null, FILTER_VALIDATE_INT);
$operateurs = ['orange' => 'Orange Money', 'mtn' => 'MTN MoMo', 'wave' => 'Wave', 'moov' => 'Moov Money'];
$methode   = $_POST['methode'] ?? '';

if ($montant === false || $montant < MONTANT_RECHARGE_MIN || $montant > MONTANT_RECHARGE_MAX) {
    setFlash('error', 'Le montant doit être compris entre ' . formatMontant(MONTANT_RECHARGE_MIN) . ' et ' . formatMontant(MONTANT_RECHARGE_MAX) . ' F.');
    redirect('/pages/wallet.php');
}
if (!isset($operateurs[$methode])) {
    setFlash('error', 'Choisissez un opérateur de paiement.');
    redirect('/pages/wallet.php');
}

$db = getDB();
try {
    $db->beginTransaction();
    walletMove($db, $userId, $montant, 'rechargement', 'Rechargement ' . $operateurs[$methode]);
    $db->commit();
    setFlash('success', 'Compte rechargé de ' . formatMontant($montant) . ' F.');
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('[Nexora] process_recharge : ' . $e->getMessage());
    setFlash('error', 'Le rechargement a échoué. Réessayez.');
}

redirect('/pages/wallet.php');
