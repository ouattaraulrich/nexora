<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
requirePost('/pages/profile.php');
verifyCsrf();

$userId  = (int)$_SESSION['user_id'];
$nom     = trim($_POST['nom'] ?? '');
$prenom  = trim($_POST['prenom'] ?? '');
$email   = trim($_POST['email'] ?? '');
$tel     = preg_replace('/[\s.\-]/', '', trim($_POST['telephone'] ?? ''));
$newPwd  = $_POST['new_password'] ?? '';
$db      = getDB();

$erreur = null;
if (!$nom || !$prenom || !$email || !$tel) {
    $erreur = 'Nom, prénom, email et téléphone sont obligatoires.';
} elseif (mb_strlen($nom) > 50 || mb_strlen($prenom) > 100) {
    $erreur = 'Nom ou prénom trop long.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
    $erreur = 'Adresse email invalide.';
} elseif (!preg_match('/^\+?[0-9]{8,15}$/', $tel)) {
    $erreur = 'Numéro de téléphone invalide (8 à 15 chiffres).';
} elseif ($newPwd !== '' && strlen($newPwd) < 8) {
    $erreur = 'Le mot de passe doit contenir au moins 8 caractères.';
} else {
    $dup = $db->prepare("SELECT 1 FROM Utilisateur WHERE email_utilisateur = ? AND id_utilisateur <> ?");
    $dup->execute([$email, $userId]);
    if ($dup->fetch()) $erreur = 'Cet email est déjà utilisé par un autre compte.';
}

if ($erreur) {
    setFlash('error', $erreur);
    redirect('/pages/profile.php');
}

$params = [$nom, $prenom, $email, $tel];
$sql    = "UPDATE Utilisateur SET nom_utilisateur = ?, prenom_utilisateur = ?, email_utilisateur = ?, num_utilisateur = ?";
if ($newPwd !== '') {
    $sql     .= ", mot_de_passe = ?";
    $params[] = password_hash($newPwd, PASSWORD_DEFAULT);
}
$sql     .= " WHERE id_utilisateur = ?";
$params[] = $userId;

try {
    $db->prepare($sql)->execute($params);
    setFlash('success', 'Profil mis à jour.');
} catch (PDOException $e) {
    error_log('[Nexora] update_profile : ' . $e->getMessage());
    setFlash('error', 'La mise à jour a échoué. Réessayez.');
}

redirect('/pages/profile.php');
