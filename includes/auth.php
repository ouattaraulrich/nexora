<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';

/**
 * Déduit le rôle applicatif à partir des colonnes est_admin / est_prestataire / est_client.
 */
function roleFromUser(array $user): string {
    if (!empty($user['est_admin']))       return 'admin';
    if (!empty($user['est_prestataire'])) return 'prestataire';
    if (!empty($user['est_client']))      return 'client';
    return 'nouveau';
}

/**
 * Place l'utilisateur en session, sans jamais y garder le hash du mot de passe.
 */
function storeUserInSession(array $user): void {
    unset($user['mot_de_passe']);
    $_SESSION['user_id'] = (int)$user['id_utilisateur'];
    $_SESSION['role']    = roleFromUser($user);
    $_SESSION['user']    = $user;
}

function loginUser(string $email, string $password): array {
    try {
        $stmt = getDB()->prepare("SELECT * FROM Utilisateur WHERE email_utilisateur = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['mot_de_passe'])) {
            // Nouvel identifiant de session à chaque connexion (protection contre la fixation de session)
            session_regenerate_id(true);
            storeUserInSession($user);
            return ['success' => true, 'role' => $_SESSION['role']];
        }
        return ['success' => false, 'message' => 'Identifiants incorrects.'];
    } catch (PDOException $e) {
        error_log('[Nexora] loginUser : ' . $e->getMessage());
        return ['success' => false, 'message' => 'Connexion impossible pour le moment. Réessayez plus tard.'];
    }
}

function registerUser(array $data): array {
    try {
        $db = getDB();

        $check = $db->prepare("SELECT id_utilisateur FROM Utilisateur WHERE email_utilisateur = ?");
        $check->execute([$data['email']]);
        if ($check->fetch()) {
            return ['success' => false, 'message' => 'Cet email est déjà utilisé.'];
        }

        $stmt = $db->prepare("
            INSERT INTO Utilisateur (nom_utilisateur, prenom_utilisateur, email_utilisateur, mot_de_passe, num_utilisateur, id_quartier)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['nom'],
            $data['prenom'],
            $data['email'],
            password_hash($data['password'], PASSWORD_DEFAULT),
            $data['telephone'],
            $data['id_quartier'],
        ]);

        return ['success' => true];
    } catch (PDOException $e) {
        error_log('[Nexora] registerUser : ' . $e->getMessage());
        return ['success' => false, 'message' => 'Inscription impossible pour le moment. Vérifiez vos informations et réessayez.'];
    }
}
