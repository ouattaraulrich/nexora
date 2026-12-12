<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';

// Statuts d'une commande (colonne Commande.statut)
const STATUT_EN_ATTENTE = 0;
const STATUT_EN_COURS   = 1;
const STATUT_TERMINEE   = 2;
const STATUT_ANNULEE    = 3;

// Bornes des montants manipulés (F CFA)
const MONTANT_RECHARGE_MIN = 100;
const MONTANT_RECHARGE_MAX = 1000000;
const PRIX_MAX             = 10000000;

function e(?string $v): string {
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Redirige vers une page de l'application (chemin relatif à APP_URL, ex. '/pages/dashboard.php').
 */
function redirect(string $path): never {
    header('Location: ' . APP_URL . $path);
    exit;
}

function initials(string $name): string {
    $parts = explode(' ', trim($name));
    $init  = strtoupper(substr($parts[0] ?? 'U', 0, 1));
    if (isset($parts[1])) $init .= strtoupper(substr($parts[1], 0, 1));
    return $init;
}

function formatDate(string $dt, string $fmt = 'd/m/Y'): string {
    return date($fmt, strtotime($dt));
}

function formatMontant(float|int|string|null $montant): string {
    return number_format((float)$montant, 0, ',', ' ');
}

function timeAgo(string $dt): string {
    $timestamp = strtotime($dt);
    if (!$timestamp) return "Date invalide";
    $d = time() - $timestamp;
    if ($d < 60)    return 'À l\'instant';
    if ($d < 3600)  return floor($d / 60) . ' min';
    if ($d < 86400) return floor($d / 3600) . 'h';
    return date('d/m/Y', $timestamp);
}

function statusBadge(int $s): string {
    $map = [
        STATUT_EN_ATTENTE => ['bg-warning-subtle text-warning-emphasis', 'En attente'],
        STATUT_EN_COURS   => ['bg-primary-subtle text-primary-emphasis', 'En cours'],
        STATUT_TERMINEE   => ['bg-success-subtle text-success-emphasis', 'Terminée'],
        STATUT_ANNULEE    => ['bg-secondary-subtle text-secondary-emphasis', 'Annulée'],
    ];
    [$cls, $label] = $map[$s] ?? ['bg-light text-muted', '—'];
    return "<span class='badge rounded-pill px-3 $cls'>$label</span>";
}

function flashHtml(): string {
    $flash = getFlash();
    if (!$flash) return '';

    $map = [
        'success' => 'alert-success',
        'error'   => 'alert-danger',
        'danger'  => 'alert-danger',
        'warning' => 'alert-warning',
        'info'    => 'alert-info',
    ];
    $cls = $map[$flash['type']] ?? 'alert-info';
    $msg = e($flash['message']);

    return "<div class='alert $cls d-flex align-items-center gap-2 mb-3'>
                <i class='bi bi-info-circle-fill'></i> $msg
            </div>";
}

// ── CSRF ─────────────────────────────────────────────────

function csrfToken(): string {
    if (empty($_SESSION['csrf_token']))
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

/** Champ caché à placer dans chaque formulaire POST. */
function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

function isValidCsrf(?string $token): bool {
    return !empty($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

function verifyCsrf(): void {
    if (!isValidCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        die('Formulaire expiré ou invalide. Revenez en arrière, rechargez la page puis réessayez.');
    }
}

// ── Portefeuille ─────────────────────────────────────────

class SoldeInsuffisantException extends Exception {}

/**
 * Crédite (montant > 0) ou débite (montant < 0) le portefeuille d'un utilisateur
 * et enregistre la ligne d'historique correspondante.
 * Un débit qui rendrait le solde négatif est refusé (SoldeInsuffisantException).
 * À appeler à l'intérieur d'une transaction PDO.
 */
function walletMove(PDO $db, int $userId, float $montant, string $type, string $description, ?int $idCommande = null): void {
    $stmt = $db->prepare("
        UPDATE Utilisateur
        SET solde_portefeuille = solde_portefeuille + ?
        WHERE id_utilisateur = ? AND solde_portefeuille + ? >= 0
    ");
    $stmt->execute([$montant, $userId, $montant]);
    if ($stmt->rowCount() !== 1) {
        throw new SoldeInsuffisantException('Solde insuffisant');
    }

    $db->prepare("
        INSERT INTO `Transaction` (id_utilisateur, montant, type_transaction, description, id_commande)
        VALUES (?, ?, ?, ?, ?)
    ")->execute([$userId, $montant, $type, mb_substr($description, 0, 255), $idCommande]);
}

function getLocationData(): array {
    try {
        $db = getDB();
        return [
            'regions'      => $db->query("SELECT * FROM Region ORDER BY nom_region")->fetchAll(),
            'departements' => $db->query("SELECT * FROM Departement ORDER BY nom_departement")->fetchAll(),
            'villes'       => $db->query("SELECT * FROM Ville ORDER BY nom_ville")->fetchAll(),
            'quartiers'    => $db->query("SELECT * FROM Quartier ORDER BY nom_quartier")->fetchAll(),
        ];
    } catch (Exception $e) {
        return ['regions' => [], 'departements' => [], 'villes' => [], 'quartiers' => []];
    }
}
