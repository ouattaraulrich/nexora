<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';

requirePost('/pages/login.php');
verifyCsrf();

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

$result = loginUser($email, $password);

if (!$result['success']) {
    setFlash('error', $result['message']);
    redirect('/pages/login.php');
}

// Redirection selon le rôle
redirectIfLoggedIn();
