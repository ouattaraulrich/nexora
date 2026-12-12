<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('client');
requirePost();
verifyCsrf();

$db          = getDB();
$idCommande  = (int)($_POST['id_commande'] ?? 0);
$note        = filter_var($_POST['note'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
$commentaire = trim($_POST['commentaire'] ?? '');
$userId      = (int)$_SESSION['user_id'];

if ($note === false) {
    setFlash('error', 'Choisissez une note entre 1 et 5 étoiles.');
    redirect('/pages/avis.php?id_commande=' . $idCommande);
}
if (mb_strlen($commentaire) > 1000) {
    setFlash('error', 'Le commentaire ne doit pas dépasser 1000 caractères.');
    redirect('/pages/avis.php?id_commande=' . $idCommande);
}

try {
    // Seul le client d'une commande terminée peut la noter, une seule fois
    $check = $db->prepare("SELECT 1 FROM Commande WHERE id_commande = ? AND id_utilisateur = ? AND statut = ?");
    $check->execute([$idCommande, $userId, STATUT_TERMINEE]);

    if ($check->fetch()) {
        $ins = $db->prepare("
            INSERT INTO Avis (note, commentaire, id_commande, id_utilisateur, date_avis)
            SELECT ?, ?, ?, ?, NOW() FROM DUAL
            WHERE NOT EXISTS (SELECT 1 FROM Avis WHERE id_commande = ?)
        ");
        $ins->execute([$note, $commentaire !== '' ? $commentaire : null, $idCommande, $userId, $idCommande]);

        if ($ins->rowCount() > 0) {
            setFlash('success', 'Merci ! Votre avis a été publié.');
        } else {
            setFlash('info', 'Vous avez déjà noté cette commande.');
        }
    } else {
        setFlash('error', 'Action non autorisée.');
    }
} catch (PDOException $e) {
    error_log('[Nexora] save_avis : ' . $e->getMessage());
    setFlash('error', 'Erreur lors de l\'enregistrement de l\'avis.');
}

redirect('/pages/dashboard.php');
