<?php
require_once __DIR__ . '/functions.php';

/**
 * Lit et valide les champs du formulaire de prestation (création et modification).
 * Retourne [données, message d'erreur ou null].
 */
function readPrestationForm(PDO $db): array {
    $data = [
        'titre'       => trim($_POST['titre_prestation'] ?? ''),
        'description' => trim($_POST['description_prestation'] ?? ''),
        'prix'        => trim((string)($_POST['prix_prestation'] ?? '')),
        'id_service'  => (int)($_POST['id_service'] ?? 0),
        'est_active'  => isset($_POST['est_active']) ? 1 : 0,
    ];

    if ($data['titre'] === '' || !$data['id_service']) {
        return [$data, 'Le titre et le service sont obligatoires.'];
    }
    if (mb_strlen($data['titre']) > 150) {
        return [$data, 'Le titre ne doit pas dépasser 150 caractères.'];
    }
    if (mb_strlen($data['description']) > 5000) {
        return [$data, 'La description ne doit pas dépasser 5000 caractères.'];
    }

    if ($data['prix'] === '') {
        $data['prix'] = null; // prix « sur devis »
    } else {
        $prix = filter_var($data['prix'], FILTER_VALIDATE_FLOAT);
        if ($prix === false || $prix < 0 || $prix > PRIX_MAX) {
            return [$data, 'Le prix doit être un nombre positif.'];
        }
        $data['prix'] = round($prix, 2);
    }

    $s = $db->prepare("SELECT 1 FROM Service WHERE id_service = ?");
    $s->execute([$data['id_service']]);
    if (!$s->fetch()) {
        return [$data, 'Service invalide.'];
    }

    return [$data, null];
}
