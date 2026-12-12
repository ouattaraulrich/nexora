<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/auth.php';

/**
 * Exige un utilisateur connecté. Les données de session sont relues en base à chaque page :
 * un prestataire validé par l'admin, un rôle modifié ou un compte supprimé sont pris en compte
 * immédiatement, sans devoir se reconnecter.
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/pages/login.php');
        exit;
    }

    static $refreshed = false;
    if ($refreshed) return;
    $refreshed = true;

    $stmt = getDB()->prepare("SELECT * FROM Utilisateur WHERE id_utilisateur = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        // Compte supprimé entre-temps
        $_SESSION = [];
        session_regenerate_id(true);
        setFlash('error', 'Votre session a expiré. Veuillez vous reconnecter.');
        header('Location: ' . APP_URL . '/pages/login.php');
        exit;
    }
    storeUserInSession($user);
}

function requireRole(string ...$roles): void {
    requireLogin();
    if (!in_array(currentRole(), $roles, true)) {
        $home = match (currentRole()) {
            'nouveau' => '/pages/choose-role.php',
            'admin'   => '/pages/admin/dashboard.php',
            default   => '/pages/dashboard.php',
        };
        header('Location: ' . APP_URL . $home);
        exit;
    }
}

function requireAdmin(): void {
    requireRole('admin');
}

/**
 * Exige une requête POST (les actions qui modifient des données ne passent jamais par un simple lien).
 */
function requirePost(string $fallback = '/pages/dashboard.php'): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ' . APP_URL . $fallback);
        exit;
    }
}

function redirectIfLoggedIn(): void {
    if (isLoggedIn()) {
        $role = currentRole();
        if ($role === 'admin') {
            header('Location: ' . APP_URL . '/pages/admin/dashboard.php');
        } elseif ($role === 'nouveau') {
            header('Location: ' . APP_URL . '/pages/choose-role.php');
        } else {
            header('Location: ' . APP_URL . '/pages/dashboard.php');
        }
        exit;
    }
}
