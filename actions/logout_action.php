<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';

// Le jeton empêche un site tiers de déconnecter l'utilisateur à son insu
if (isLoggedIn() && !isValidCsrf($_POST['csrf_token'] ?? $_GET['token'] ?? null)) {
    redirect('/pages/dashboard.php');
}

$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $p["path"], $p["domain"], $p["secure"], $p["httponly"]
    );
}
session_destroy();

$dest = $_GET['dest'] ?? 'login';
redirect($dest === 'register' ? '/pages/register.php' : '/pages/login.php');
