<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../config/config.php';
requireLogin();

$user = currentUser();
$role = currentRole();
$db   = getDB();
$loc  = getLocationData();

// Quartier et ville, pour la carte d'identité
$stmt = $db->prepare("
    SELECT q.nom_quartier, v.nom_ville
    FROM Utilisateur u
    LEFT JOIN Quartier q ON q.id_quartier = u.id_quartier
    LEFT JOIN Ville v    ON v.id_ville    = q.id_ville
    WHERE u.id_utilisateur = ?
");
$stmt->execute([$user['id_utilisateur']]);
$lieu = $stmt->fetch() ?: [];
$lieuTxt = implode(', ', array_filter([$lieu['nom_quartier'] ?? '', $lieu['nom_ville'] ?? '']));


// Avis donnés, et missions terminées encore à noter (client)
$avisDonnes = [];
$aNoter = [];
if ($role === 'client') {
    $stmt = $db->prepare("
        SELECT a.note, a.commentaire, a.date_avis, p.titre_prestation,
               u.prenom_utilisateur, u.nom_utilisateur
        FROM Avis a
        JOIN cibler ci     ON ci.id_commande  = a.id_commande
        JOIN Prestation p  ON p.id_prestation = ci.id_prestation
        JOIN Utilisateur u ON u.id_utilisateur = p.id_utilisateur
        WHERE a.id_utilisateur = ?
        ORDER BY a.date_avis DESC LIMIT 4
    ");
    $stmt->execute([$user['id_utilisateur']]);
    $avisDonnes = $stmt->fetchAll();

    $stmt = $db->prepare("
        SELECT c.id_commande, p.titre_prestation, u.prenom_utilisateur, u.nom_utilisateur
        FROM Commande c
        JOIN cibler ci     ON ci.id_commande  = c.id_commande
        JOIN Prestation p  ON p.id_prestation = ci.id_prestation
        JOIN Utilisateur u ON u.id_utilisateur = p.id_utilisateur
        LEFT JOIN Avis a   ON a.id_commande   = c.id_commande
        WHERE c.id_utilisateur = ? AND c.statut = ? AND a.id_avis IS NULL
        ORDER BY c.date_commande DESC LIMIT 3
    ");
    $stmt->execute([$user['id_utilisateur'], STATUT_TERMINEE]);
    $aNoter = $stmt->fetchAll();
}

// Avis reçus (prestataire)
$avis = [];
if ($role === 'prestataire') {
    $stmt = $db->prepare("
        SELECT a.note AS evaluation, a.commentaire, a.date_avis AS date_commande,
               u.nom_utilisateur, u.prenom_utilisateur,
               p.titre_prestation, s.nom_service
        FROM Avis a
        JOIN Commande c    ON c.id_commande   = a.id_commande
        JOIN cibler ci     ON ci.id_commande  = c.id_commande
        JOIN Prestation p  ON p.id_prestation = ci.id_prestation
        JOIN Service s     ON s.id_service    = p.id_service
        JOIN Utilisateur u ON u.id_utilisateur = a.id_utilisateur
        WHERE p.id_utilisateur = ?
        ORDER BY a.date_avis DESC LIMIT 10
    ");
    $stmt->execute([$user['id_utilisateur']]);
    $avis = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil — <?= e(APP_NAME) ?></title>
<?php require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body class="mq-app">

<?php include __DIR__ . '/../includes/navbar.php';
$nomComplet = trim($user['prenom_utilisateur'] . ' ' . $user['nom_utilisateur']);
?>

<main class="mq-main mq-pf-page">
    <?= flashHtml() ?>

    <div class="mq-head">
        <div>
            <h1 class="mq-h1">Mon profil</h1>
            <p class="mq-lead mq-desk"><?= $role === 'prestataire'
                ? 'Ces informations permettent à vos clients de vous reconnaître et de vous contacter.'
                : 'Vos prestataires utilisent ces informations pour vous contacter et venir chez vous.' ?></p>
        </div>
    </div>

    <section class="mq-id">
        <div class="mq-id-rings" aria-hidden="true"></div>
        <div class="mq-id-who">
            <span class="mq-id-av<?= $role === 'prestataire' ? ' is-green' : '' ?>" aria-hidden="true"><?= e(initials($nomComplet)) ?></span>
            <div>
                <h2><?= e($nomComplet) ?></h2>
                <div class="mq-id-tags">
                    <span><?= $role === 'prestataire' ? 'Prestataire' : 'Client' ?></span>
                    <?php if ($role === 'prestataire'): ?>
                        <span class="<?= $user['est_valide'] ? 'is-green' : '' ?>"><?= $user['est_valide'] ? 'Profil vérifié' : 'Vérification en cours' ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="mq-id-contact">
            <span><?= e($user['email_utilisateur']) ?></span>
            <span><?= e($user['num_utilisateur']) ?></span>
            <?php if ($lieuTxt !== ''): ?><span><?= e($lieuTxt) ?></span><?php endif; ?>
        </div>
    </section>

    <div class="mq-pf-cols">
        <section class="mq-panel mq-pf-form">
            <div class="mq-panel-head"><h2>Mes informations</h2></div>
            <form action="<?= APP_URL ?>/actions/update_profile.php" method="POST">
                <?= csrfField() ?>
                <div class="mq-field"><label for="prenom">Prénom</label><input type="text" name="prenom" id="prenom" value="<?= e($user['prenom_utilisateur']) ?>" required autocomplete="given-name"></div>
                <div class="mq-field"><label for="nom">Nom</label><input type="text" name="nom" id="nom" value="<?= e($user['nom_utilisateur']) ?>" required autocomplete="family-name"></div>
                <div class="mq-field"><label for="email">Adresse e-mail</label><input type="email" name="email" id="email" value="<?= e($user['email_utilisateur']) ?>" required autocomplete="email"></div>
                <div class="mq-field"><label for="telephone">Téléphone</label><input type="tel" name="telephone" id="telephone" value="<?= e($user['num_utilisateur']) ?>" required autocomplete="tel"></div>
                <div class="mq-field is-full"><label for="new_password">Nouveau mot de passe</label><input type="password" name="new_password" id="new_password" placeholder="Laisser vide pour garder l'actuel" minlength="8" autocomplete="new-password"></div>
                <button type="submit" class="mq-btn is-green">Enregistrer les modifications</button>
            </form>
        </section>

        <section class="mq-panel mq-pf-side">
            <?php if ($role === 'prestataire'): ?>
                <div class="mq-panel-head"><h2>Derniers avis reçus</h2><a href="<?= APP_URL ?>/pages/mes_avis.php">Tout voir</a></div>
                <div class="mq-pf-list">
                    <?php if (empty($avis)): ?>
                        <p class="mq-pf-wait">Vos clients pourront vous noter après chaque mission terminée.</p>
                    <?php endif; ?>
                    <?php foreach (array_slice($avis, 0, 2) as $i => $av): $n = (int)$av['evaluation']; ?>
                        <div class="mq-pf-item<?= $i > 0 ? ' mq-desk' : '' ?>">
                            <div><?= $n ?> sur 5, <?= e(MQ_NOTES[$n] ?? '') ?></div>
                            <?php if (!empty($av['commentaire'])): ?><p>« <?= e($av['commentaire']) ?> »</p><?php endif; ?>
                            <span><?= e(shortName($av['prenom_utilisateur'], $av['nom_utilisateur'])) ?>, <?= e($av['titre_prestation']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="mq-panel-head"><h2>Mes avis donnés</h2></div>
                <div class="mq-pf-list">
                    <?php foreach (array_slice($avisDonnes, 0, 3) as $av): $n = (int)$av['note']; ?>
                        <div class="mq-pf-item">
                            <div><?= $n ?> sur 5, <?= e(MQ_NOTES[$n] ?? '') ?></div>
                            <?php if (!empty($av['commentaire'])): ?><p>« <?= e($av['commentaire']) ?> »</p><?php endif; ?>
                            <span>Pour <?= e(shortName($av['prenom_utilisateur'], $av['nom_utilisateur'])) ?>, <?= e($av['titre_prestation']) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <?php if ($aNoter): $c = $aNoter[0]; ?>
                        <div class="mq-pf-todo">
                            <p><?= count($aNoter) > 1 ? count($aNoter) . ' missions terminées attendent votre note.' : 'Une mission terminée attend votre note.' ?></p>
                            <a href="<?= APP_URL ?>/pages/avis.php?id_commande=<?= (int)$c['id_commande'] ?>" class="mq-btn is-outline is-sm">Noter la mission</a>
                        </div>
                    <?php elseif (!$avisDonnes): ?>
                        <p class="mq-pf-wait">Après une mission terminée, vous pourrez noter votre prestataire.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <a href="<?= e(APP_URL . '/actions/logout_action.php?token=' . csrfToken()) ?>" class="mq-btn is-outline mq-mob mq-logout">Se déconnecter</a>
</main>

</body>
</html>
