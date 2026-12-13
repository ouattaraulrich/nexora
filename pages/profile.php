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
<?php $extraCss = ['app.css']; require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body>

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<main class="container ax-main ax-narrow">
    <?= flashHtml() ?>

    <section class="ax-id">
        <div class="ax-id-av" aria-hidden="true"><?= initials($user['prenom_utilisateur'] . ' ' . $user['nom_utilisateur']) ?></div>
        <div>
            <h1><?= e($user['prenom_utilisateur'] . ' ' . $user['nom_utilisateur']) ?></h1>
            <div class="ax-id-tags">
                <span class="ax-id-tag"><?= $role === 'admin' ? 'Administrateur' : ($role === 'prestataire' ? 'Prestataire' : 'Client') ?></span>
                <?php if ($role === 'prestataire'): ?>
                    <span class="ax-id-tag <?= $user['est_valide'] ? 'is-ok' : 'is-wait' ?>">
                        <i class="bi <?= $user['est_valide'] ? 'bi-patch-check-fill' : 'bi-hourglass-split' ?>" aria-hidden="true"></i>
                        <?= $user['est_valide'] ? 'Profil vérifié' : 'Vérification en cours' ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
        <div class="ax-id-contact">
            <span><i class="bi bi-envelope" aria-hidden="true"></i> <?= e($user['email_utilisateur']) ?></span>
            <span><i class="bi bi-phone" aria-hidden="true"></i> <?= e($user['num_utilisateur']) ?></span>
            <?php if (!empty($user['nom_quartier'])): ?>
                <span><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= e($user['nom_quartier'] . ', ' . $user['nom_ville']) ?></span>
            <?php endif; ?>
        </div>
    </section>

    <section class="ax-panel">
        <div class="ax-panel-head">
            <h2 class="ax-panel-title"><i class="bi bi-person-gear" aria-hidden="true"></i> Mes informations</h2>
        </div>
        <form action="<?= APP_URL ?>/actions/update_profile.php" method="POST" class="ax-form">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <div class="ax-panel-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="prenom">Prénom</label>
                        <input type="text" name="prenom" id="prenom" class="form-control" value="<?= e($user['prenom_utilisateur']) ?>" required autocomplete="given-name">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="nom">Nom</label>
                        <input type="text" name="nom" id="nom" class="form-control" value="<?= e($user['nom_utilisateur']) ?>" required autocomplete="family-name">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">Adresse e-mail</label>
                        <input type="email" name="email" id="email" class="form-control" value="<?= e($user['email_utilisateur']) ?>" required autocomplete="email">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="telephone">Téléphone</label>
                        <input type="tel" name="telephone" id="telephone" class="form-control" value="<?= e($user['num_utilisateur']) ?>" required autocomplete="tel">
                        <p class="ax-hint">Utilisé pour le contact WhatsApp.</p>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="new_password">Nouveau mot de passe</label>
                        <input type="password" name="new_password" id="new_password" class="form-control" placeholder="Laisser vide pour garder l'actuel" minlength="8" autocomplete="new-password">
                    </div>
                </div>
            </div>
            <div class="ax-form-foot">
                <button type="submit" class="btn btn-primary ax-btn">Enregistrer les modifications</button>
            </div>
        </form>
    </section>

    <?php if ($role === 'prestataire'): ?>
    <section class="ax-panel">
        <div class="ax-panel-head">
            <h2 class="ax-panel-title"><i class="bi bi-star-fill" aria-hidden="true" style="color:var(--nx-orange)"></i> Derniers avis reçus</h2>
            <a href="<?= APP_URL ?>/pages/mes_avis.php" class="ax-link">Tous mes avis</a>
        </div>
        <?php if (empty($avis)): ?>
            <div class="ax-empty">
                <div class="ax-empty-ico" aria-hidden="true"><i class="bi bi-star"></i></div>
                <h3>Pas encore d'avis</h3>
                <p>Vos clients pourront vous noter après chaque mission terminée.</p>
            </div>
        <?php else: ?>
            <div class="ax-panel-body">
                <div class="ax-reviews">
                    <?php foreach (array_slice($avis, 0, 4) as $av): ?>
                        <article class="ax-review">
                            <div class="ax-review-head">
                                <span class="ax-av" aria-hidden="true"><?= initials($av['prenom_utilisateur'] . ' ' . $av['nom_utilisateur']) ?></span>
                                <div>
                                    <strong><?= e($av['prenom_utilisateur'] . ' ' . mb_substr((string)$av['nom_utilisateur'], 0, 1)) ?>.</strong>
                                    <small><?= date('d/m/Y', strtotime($av['date_commande'])) ?></small>
                                </div>
                                <span class="ax-stars" aria-label="<?= (int)$av['evaluation'] ?> sur 5">
                                    <?php for ($i = 1; $i <= 5; $i++): ?><i class="bi bi-star-fill <?= $i <= (int)$av['evaluation'] ? '' : 'is-off' ?>" aria-hidden="true"></i><?php endfor; ?>
                                </span>
                            </div>
                            <?php if (!empty($av['commentaire'])): ?><p>« <?= e($av['commentaire']) ?> »</p><?php endif; ?>
                            <div class="ax-review-for"><?= e($av['titre_prestation']) ?></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
