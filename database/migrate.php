<?php
/**
 * migrate.php — Met la base de données en accord avec le code.
 *
 * Usage (ligne de commande uniquement) :  php database/migrate.php
 *
 * - Base vide       : importe database/database.sql (schéma + données de départ).
 * - Base existante  : ajoute ce qui manque (colonnes, tables) sans rien supprimer.
 * Le script peut être relancé sans risque : chaque étape vérifie d'abord l'état de la base.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';

function out(string $msg): void { fwrite(STDOUT, $msg . PHP_EOL); }

// --- Connexion (avec quelques tentatives : la base peut démarrer après l'application) ---
$pdo = null;
$tries = (int)($argv[1] ?? 10);
for ($i = 1; $i <= $tries; $i++) {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
            DB_USER, DB_PASS,
            DB_PDO_SSL + [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        break;
    } catch (PDOException $e) {
        out("   [$i/$tries] Base non joignable (" . DB_HOST . ":" . DB_PORT . ", ssl=" . (DB_PDO_SSL ? "oui" : "non") . ") : " . $e->getMessage());
        sleep(3);
    }
}
if (!$pdo) {
    out("❌ Impossible de se connecter à la base " . DB_NAME . " sur " . DB_HOST);
    exit(1);
}

function tableExists(PDO $pdo, string $table): bool {
    $s = $pdo->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND LOWER(table_name) = LOWER(?)");
    $s->execute([$table]);
    return (bool)$s->fetchColumn();
}

function columnExists(PDO $pdo, string $table, string $column): bool {
    $s = $pdo->prepare("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND LOWER(table_name) = LOWER(?) AND column_name = ?");
    $s->execute([$table, $column]);
    return (bool)$s->fetchColumn();
}

function addColumn(PDO $pdo, string $table, string $column, string $definition): bool {
    if (columnExists($pdo, $table, $column)) return false;
    $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    out("   + $table.$column");
    return true;
}

// --- 1. Base vide : import complet ---
$nbTables = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()")->fetchColumn();
if ($nbTables === 0) {
    out("📦 Base vide : import de database.sql...");
    $sql = file_get_contents(__DIR__ . '/database.sql');
    // Découpe sur les « ; » de fin de ligne (le fichier n'en contient pas dans les chaînes)
    foreach (preg_split('/;\s*(\r?\n|$)/', $sql) as $statement) {
        $statement = trim(preg_replace('/^\s*--.*$/m', '', $statement));
        if ($statement !== '') $pdo->exec($statement);
    }
    out("✅ Schéma importé.");
    exit(0);
}

// --- 2. Base existante : mise à niveau ---
out("🔧 Mise à niveau du schéma...");

// Portefeuille : le solde est porté par Utilisateur
if (addColumn($pdo, 'Utilisateur', 'solde_portefeuille', "DECIMAL(12,2) NOT NULL DEFAULT 0.00")
    && tableExists($pdo, 'Portefeuille')) {
    // Reprise des soldes de l'ancienne table Portefeuille, si elle a servi
    $pdo->exec("UPDATE Utilisateur u JOIN (SELECT id_utilisateur, SUM(solde) AS s FROM Portefeuille GROUP BY id_utilisateur) p
                ON p.id_utilisateur = u.id_utilisateur SET u.solde_portefeuille = p.s");
    out("   ↳ soldes repris depuis Portefeuille");
}

// Commande : séquestre et masquage
addColumn($pdo, 'Commande', 'paiement_securise',   "TINYINT(1) NOT NULL DEFAULT 0");
addColumn($pdo, 'Commande', 'masquee_client',      "TINYINT(1) NOT NULL DEFAULT 0");
addColumn($pdo, 'Commande', 'masquee_prestataire', "TINYINT(1) NOT NULL DEFAULT 0");

// Historique du portefeuille
if (!tableExists($pdo, 'Transaction')) {
    $pdo->exec("CREATE TABLE `Transaction` (
        id_transaction   INT AUTO_INCREMENT,
        id_utilisateur   INT NOT NULL,
        montant          DECIMAL(12,2) NOT NULL,
        type_transaction VARCHAR(20) NOT NULL,
        description      VARCHAR(255) NOT NULL DEFAULT '',
        id_commande      INT NULL,
        date_transaction DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id_transaction),
        KEY (id_utilisateur, date_transaction),
        FOREIGN KEY (id_utilisateur) REFERENCES Utilisateur(id_utilisateur) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    out("   + table Transaction");
} else {
    addColumn($pdo, 'Transaction', 'id_commande', "INT NULL");
}

// Avis
if (!tableExists($pdo, 'Avis')) {
    $pdo->exec("CREATE TABLE Avis (
        id_avis        INT AUTO_INCREMENT,
        note           TINYINT UNSIGNED NOT NULL,
        commentaire    TEXT NULL,
        id_commande    INT NOT NULL,
        id_utilisateur INT NOT NULL,
        date_avis      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id_avis),
        UNIQUE KEY (id_commande),
        FOREIGN KEY (id_commande)    REFERENCES Commande(id_commande) ON DELETE CASCADE,
        FOREIGN KEY (id_utilisateur) REFERENCES Utilisateur(id_utilisateur) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    out("   + table Avis");
}

// Reprise des anciennes notes stockées dans cibler.evaluation (ancien système d'avis)
if (columnExists($pdo, 'cibler', 'evaluation')) {
    $n = $pdo->exec("INSERT INTO Avis (note, commentaire, id_commande, id_utilisateur, date_avis)
                     SELECT LEAST(GREATEST(ci.evaluation, 1), 5), ci.commentaire, c.id_commande, c.id_utilisateur, c.date_commande
                     FROM cibler ci JOIN Commande c ON c.id_commande = ci.id_commande
                     WHERE ci.evaluation IS NOT NULL
                       AND NOT EXISTS (SELECT 1 FROM Avis a WHERE a.id_commande = c.id_commande)");
    if ($n) out("   ↳ $n ancien(s) avis repris depuis cibler");
}

out("✅ Schéma à jour.");
