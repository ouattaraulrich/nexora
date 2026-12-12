<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';

requirePost('/pages/register.php');
verifyCsrf();

$nom         = trim($_POST['nom'] ?? '');
$prenom      = trim($_POST['prenom'] ?? '');
$email       = trim($_POST['email'] ?? '');
$tel         = preg_replace('/[\s.\-]/', '', trim($_POST['telephone'] ?? ''));
$id_quartier = (int)($_POST['id_quartier'] ?? 0);
$password    = $_POST['password'] ?? '';
$confirm     = $_POST['password_confirm'] ?? '';

$erreur = null;
if (!$nom || !$prenom || !$email || !$tel || !$id_quartier || !$password) {
    $erreur = 'Tous les champs sont obligatoires.';
} elseif (mb_strlen($nom) > 50 || mb_strlen($prenom) > 100) {
    $erreur = 'Nom ou prénom trop long.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
    $erreur = 'Adresse email invalide.';
} elseif (!preg_match('/^\+?[0-9]{8,15}$/', $tel)) {
    $erreur = 'Numéro de téléphone invalide (8 à 15 chiffres).';
} elseif (strlen($password) < 8) {
    $erreur = 'Le mot de passe doit contenir au moins 8 caractères.';
} elseif ($password !== $confirm) {
    $erreur = 'Les mots de passe ne correspondent pas.';
} else {
    $q = getDB()->prepare("SELECT 1 FROM Quartier WHERE id_quartier = ?");
    $q->execute([$id_quartier]);
    if (!$q->fetch()) $erreur = 'Quartier invalide.';
}

if ($erreur) {
    setFlash('error', $erreur);
    redirect('/pages/register.php');
}

$result = registerUser([
    'email'       => $email,
    'password'    => $password,
    'nom'         => $nom,
    'prenom'      => $prenom,
    'telephone'   => $tel,
    'id_quartier' => $id_quartier,
]);

if (!$result['success']) {
    setFlash('error', $result['message']);
    redirect('/pages/register.php');
}

loginUser($email, $password);
setFlash('success', 'Bienvenue ! Veuillez sélectionner votre profil.');
redirect('/pages/choose-role.php');
