<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
requirePost('/pages/choose-role.php');
verifyCsrf();

// Le rôle se choisit une seule fois, juste après l'inscription
if (currentRole() !== 'nouveau') {
    setFlash('info', 'Votre profil est déjà configuré.');
    redirect('/pages/dashboard.php');
}

$role = $_POST['role'] ?? '';
if (!in_array($role, ['client', 'prestataire'], true)) {
    setFlash('error', 'Choix du rôle invalide.');
    redirect('/pages/choose-role.php');
}

try {
    $sql = $role === 'prestataire'
        ? "UPDATE Utilisateur SET est_prestataire = 1, est_client = 0 WHERE id_utilisateur = ?"
        : "UPDATE Utilisateur SET est_client = 1, est_prestataire = 0 WHERE id_utilisateur = ?";
    getDB()->prepare($sql)->execute([$_SESSION['user_id']]);

    $_SESSION['role'] = $role;
    setFlash('success', $role === 'prestataire'
        ? 'Profil prestataire créé ! Un administrateur doit valider votre compte avant que vous puissiez publier.'
        : 'Votre profil est maintenant configuré !');
    redirect('/pages/dashboard.php');
} catch (PDOException $e) {
    error_log('[Nexora] choose_role : ' . $e->getMessage());
    setFlash('error', 'Erreur technique, réessayez.');
    redirect('/pages/choose-role.php');
}
