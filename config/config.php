<?php
/**
 * config.php — Configuration centralisée
 * Priorité : Variables d'environnement (production) → valeurs locales (développement)
 */

// --- Chargement du .env si disponible (dev local sans variables d'env système) ---
$dotEnvPath = __DIR__ . '/../.env';
if (file_exists($dotEnvPath)) {
    $lines = file($dotEnvPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        if (str_contains($line, '=')) {
            [$key, $value] = explode('=', $line, 2);
            $key   = trim($key);
            $value = trim($value, " \t\n\r\0\x0B\"'");
            if (!array_key_exists($key, $_ENV) && !getenv($key)) {
                putenv("$key=$value");
                $_ENV[$key] = $value;
            }
        }
    }
}

// --- Helper : lire une variable d'env avec fallback ---
function env(string $key, mixed $default = null): mixed {
    $val = $_ENV[$key] ?? getenv($key);
    return ($val !== false && $val !== null && $val !== '') ? $val : $default;
}

// --- Base de données ---
define('DB_HOST',    env('DB_HOST',    'localhost'));
define('DB_NAME',    env('DB_NAME',    'service_db'));
define('DB_USER',    env('DB_USER',    'root'));
define('DB_PASS',    env('DB_PASS',    ''));
define('DB_PORT',    env('DB_PORT',    '3306'));
define('DB_CHARSET', env('DB_CHARSET', 'utf8mb4'));
// DB_SSL=1 pour les MySQL hébergés (Aiven, TiDB) qui exigent une connexion chiffrée.
// shortcut: certificat serveur non vérifié (Aiven a sa propre CA), fournir la CA du fournisseur pour vérifier.
define('DB_PDO_SSL', env('DB_SSL', '0') === '1'
    ? [PDO::MYSQL_ATTR_SSL_CA => '/etc/ssl/certs/ca-certificates.crt', PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false]
    : []);

// --- Application ---
define('APP_NAME', env('APP_NAME', 'Nexora'));
define('APP_URL',  env('APP_URL',  'http://localhost/service-marketplace'));

// --- API ---
define('OPENAI_API_KEY', env('OPENAI_API_KEY', ''));

// --- Portefeuille ---
// Tant qu'aucun opérateur de paiement (Orange Money, Wave, ...) n'est branché, la recharge
// crédite le compte sans vrai paiement : c'est un mode démo. Mettre WALLET_DEMO_RECHARGE=0
// pour la désactiver.
define('WALLET_DEMO_RECHARGE', filter_var(env('WALLET_DEMO_RECHARGE', '1'), FILTER_VALIDATE_BOOLEAN));

// --- Upload ---
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', APP_URL . '/uploads/');

// --- Affichage des erreurs (désactivé en production) ---
if (env('APP_ENV', 'local') === 'production') {
    ini_set('display_errors', 0);
    error_reporting(0);
} else {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
}