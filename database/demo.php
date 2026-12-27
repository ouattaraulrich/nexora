<?php
/**
 * demo.php — Prestations d'exemple pour présenter le catalogue.
 *
 * Usage (ligne de commande uniquement) :
 *   php database/demo.php            ajoute les exemples manquants
 *   php database/demo.php --retirer  les enlève
 *
 * Les prestataires portent la mention « (exemple) », n'ont pas de téléphone et personne ne peut
 * se connecter à leur compte. Aucun avis n'est inventé : les offres s'affichent « Nouveau ».
 * Le script peut être relancé sans risque : une offre déjà présente n'est jamais modifiée.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';

// Le domaine .invalid est réservé : aucun e-mail réel ne peut y correspondre.
const DEMO_DOMAINE = '@demo.invalid';

// prénom => [[service, titre, description, prix en FCFA], ...]
const DEMO_OFFRES = [
    'Awa' => [
        ['Coupe et coiffage', 'Tresses africaines à domicile', 'Tresses, nattes collées ou vanilles, chez vous. Les mèches ne sont pas comprises.', 10000],
        ['Coupe et coiffage', 'Coupe et brushing', 'Shampoing, coupe et brushing à domicile.', 6000],
    ],
    'Koffi' => [
        ['Réparation fuite', "Réparation d'une fuite sous l'évier", 'Recherche de la fuite, remplacement des joints et essai. Pièces en supplément.', 15000],
        ['Dépannage électrique', 'Remplacement de prises et interrupteurs', "Jusqu'à trois points électriques, avec vérification du tableau.", 12000],
    ],
    'Mariam' => [
        ['Ménage complet', "Ménage complet d'un appartement", 'Sols, cuisine, salle de bain et poussières, pour un deux ou trois pièces.', 12000],
        ['Lavage linge', 'Lavage et repassage du linge', "Jusqu'à 7 kg de linge lavé, repassé et plié.", 5000],
        ['Garde domicile', "Garde d'enfants en soirée", 'De 18 h à 22 h à votre domicile, jusqu\'à deux enfants.', 8000],
    ],
    'Yao' => [
        ['Cours de maths', 'Cours de maths, niveau collège', 'Une séance de deux heures : reprise du cours et exercices corrigés.', 7000],
        ['Entretien jardin', 'Tonte et entretien du jardin', "Tonte, taille des haies et évacuation des déchets verts, jusqu'à 200 m².", 15000],
    ],
];

function demoRetirer(PDO $db): void {
    $comptes = "SELECT id_utilisateur FROM Utilisateur WHERE email_utilisateur LIKE '%" . DEMO_DOMAINE . "'";
    // Une offre déjà commandée est masquée et non supprimée, pour garder l'historique du client.
    $masquees   = $db->exec("UPDATE Prestation SET est_active = 0 WHERE id_utilisateur IN ($comptes)
                             AND id_prestation IN (SELECT id_prestation FROM cibler)");
    $supprimees = $db->exec("DELETE FROM Prestation WHERE id_utilisateur IN ($comptes)
                             AND id_prestation NOT IN (SELECT id_prestation FROM cibler)");
    $db->exec("DELETE FROM Utilisateur WHERE email_utilisateur LIKE '%" . DEMO_DOMAINE . "'
               AND id_utilisateur NOT IN (SELECT id_utilisateur FROM Prestation)");
    echo "✅ Exemples retirés : $supprimees supprimé(s), $masquees masqué(s) car déjà commandé(s)." . PHP_EOL;
}

function demoAjouter(PDO $db): void {
    $quartier = $db->query("SELECT MIN(id_quartier) FROM Quartier")->fetchColumn();
    if (!$quartier) throw new RuntimeException('aucun quartier en base');

    $trouveCompte  = $db->prepare("SELECT id_utilisateur FROM Utilisateur WHERE email_utilisateur = ?");
    $ajouteCompte  = $db->prepare("INSERT INTO Utilisateur
        (email_utilisateur, mot_de_passe, est_prestataire, est_valide, nom_utilisateur, prenom_utilisateur, num_utilisateur, id_quartier)
        VALUES (?, ?, 1, 1, '', ?, '', ?)");
    $trouveService = $db->prepare("SELECT id_service FROM Service WHERE nom_service = ? LIMIT 1");
    $trouveOffre   = $db->prepare("SELECT 1 FROM Prestation WHERE id_utilisateur = ? AND titre_prestation = ?");
    $ajouteOffre   = $db->prepare("INSERT INTO Prestation
        (titre_prestation, description_prestation, prix_prestation, id_service, id_utilisateur) VALUES (?, ?, ?, ?, ?)");

    $ajoutees = 0;
    foreach (DEMO_OFFRES as $prenom => $offres) {
        $email = strtolower($prenom) . DEMO_DOMAINE;
        $trouveCompte->execute([$email]);
        $compte = $trouveCompte->fetchColumn();
        if (!$compte) {
            // Mot de passe aléatoire, jamais affiché ni conservé.
            $ajouteCompte->execute([$email, password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), "$prenom (exemple)", $quartier]);
            $compte = $db->lastInsertId();
        }
        foreach ($offres as [$service, $titre, $description, $prix]) {
            $trouveService->execute([$service]);
            $idService = $trouveService->fetchColumn();
            if (!$idService) {
                echo "   - « $titre » ignorée : service « $service » absent." . PHP_EOL;
                continue;
            }
            $trouveOffre->execute([$compte, $titre]);
            if ($trouveOffre->fetchColumn()) continue;
            $ajouteOffre->execute([$titre, $description, $prix, $idService, $compte]);
            $ajoutees++;
        }
    }
    echo "✅ Prestations d'exemple : $ajoutees ajoutée(s)." . PHP_EOL;
}

$db = getDB();
try {
    $db->beginTransaction();
    in_array('--retirer', $argv, true) ? demoRetirer($db) : demoAjouter($db);
    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    fwrite(STDERR, '❌ Données d\'exemple : ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
