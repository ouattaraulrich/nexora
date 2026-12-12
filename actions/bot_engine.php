<?php
/**
 * NexoBot — relais vers l'API OpenAI pour le chat de la page d'accueil.
 * Protections : jeton CSRF (en-tête X-CSRF-Token), message limité en taille,
 * nombre de messages limité par session et par adresse IP.
 */
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

const BOT_MAX_CHARS      = 500;
const BOT_MAX_PER_WINDOW = 15;   // messages autorisés...
const BOT_WINDOW_SECONDS = 600;  // ...par tranche de 10 minutes

function botReply(string $text, int $status = 200): never {
    http_response_code($status);
    echo json_encode(['reply' => $text], JSON_UNESCAPED_UNICODE);
    exit;
}

/** Compteur glissant stocké dans un fichier temporaire (fonctionne sans Redis ni APCu). */
function botRateLimited(string $key): bool {
    $file = sys_get_temp_dir() . '/nexobot_' . hash('sha256', $key);
    $now  = time();
    $fp   = @fopen($file, 'c+');
    if (!$fp) return false;
    flock($fp, LOCK_EX);
    $hits = json_decode(stream_get_contents($fp) ?: '[]', true) ?: [];
    $hits = array_values(array_filter($hits, fn($t) => $t > $now - BOT_WINDOW_SECONDS));
    $limited = count($hits) >= BOT_MAX_PER_WINDOW;
    if (!$limited) $hits[] = $now;
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($hits));
    flock($fp, LOCK_UN);
    fclose($fp);
    return $limited;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    botReply('Méthode non autorisée.', 405);
}
if (!isValidCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    botReply('Session expirée : rechargez la page pour discuter avec NexoBot.', 403);
}

$data        = json_decode(file_get_contents('php://input'), true);
$userMessage = trim((string)($data['message'] ?? ''));

if ($userMessage === '') {
    botReply("Akwaba ! Je n'ai pas bien saisi votre message.");
}
if (mb_strlen($userMessage) > BOT_MAX_CHARS) {
    botReply('Votre message est trop long (' . BOT_MAX_CHARS . ' caractères maximum).');
}

// Derrière le proxy de l'hébergeur, la vraie IP est la dernière ajoutée à X-Forwarded-For
$xff = array_filter(array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')));
$ip  = $xff ? end($xff) : ($_SERVER['REMOTE_ADDR'] ?? 'inconnue');
if (botRateLimited('sess_' . session_id()) || botRateLimited('ip_' . $ip)) {
    botReply('Doucement 🙂 Vous avez envoyé beaucoup de messages. Réessayez dans quelques minutes.', 429);
}

if (OPENAI_API_KEY === '') {
    botReply("NexoBot n'est pas encore configuré sur ce serveur.");
}

$instruction = "Tu es NexoBot, l'assistant IA de la plateforme Nexora en Côte d'Ivoire.
Ton rôle : Aider les utilisateurs (prestataires et clients).
Ton style : Professionnel, chaleureux, avec quelques expressions ivoiriennes.
Paiements : Orange Money, MTN MoMo, Moov Money, Wave.
Réponds en texte simple, sans HTML.";

$payload = [
    'model'       => 'gpt-4o-mini',
    'messages'    => [
        ['role' => 'system', 'content' => $instruction],
        ['role' => 'user',   'content' => $userMessage],
    ],
    'temperature' => 0.7,
    'max_tokens'  => 400,
];

$ch = curl_init('https://api.openai.com/v1/chat/completions');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($payload),
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . OPENAI_API_KEY,
    ],
    CURLOPT_TIMEOUT        => 30,
    // La vérification du certificat reste activée : sans elle, la clé API pourrait être interceptée.
    // Sous XAMPP, si l'appel échoue, renseigner curl.cainfo dans php.ini (fichier cacert.pem).
    CURLOPT_SSL_VERIFYPEER => true,
]);

$response = curl_exec($ch);
$err      = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
unset($ch);

$resData = $err ? null : json_decode($response, true);
$reply   = $resData['choices'][0]['message']['content'] ?? null;

if ($reply === null) {
    // Le détail technique reste dans les logs du serveur
    error_log('[Nexora] bot_engine : ' . ($err ?: ('HTTP ' . $httpCode . ' ' . ($resData['error']['message'] ?? ''))));
    botReply('Désolé, NexoBot est momentanément indisponible. Réessayez un peu plus tard.');
}

botReply($reply);
