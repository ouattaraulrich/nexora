<?php
/**
 * Navigation de l'espace connecté (client et prestataire).
 * Grand écran : barre latérale noire avec libellés et solde.
 * Tablette et mobile : barre du haut (logo, solde, compte) et onglets en bas.
 * Styles : assets/css/nexora.css, section 7.
 */
$user = currentUser();
$role = currentRole();
$current_page = basename($_SERVER['SCRIPT_NAME']);
$solde = (float)($user['solde_portefeuille'] ?? 0);
$prenomNav = (string)($user['prenom_utilisateur'] ?? '');
$nomNav = trim($prenomNav . ' ' . ($user['nom_utilisateur'] ?? ''));
$logoutUrl = APP_URL . '/actions/logout_action.php?token=' . csrfToken();

// [fichier, icône, libellé, libellé court pour les onglets mobiles]
if ($role === 'prestataire') {
    $navLinks = [
        ['dashboard.php',         'bi-grid-1x2',       'Tableau de bord', 'Accueil'],
        ['services.php',          'bi-collection',     'Mes offres',      'Offres'],
        ['create_prestation.php', 'bi-plus-square',    'Publier une offre', 'Publier'],
        ['mes_avis.php',          'bi-star',           'Mes avis',        'Avis'],
        ['wallet.php',            'bi-wallet2',        'Portefeuille',    null],
        ['profile.php',           'bi-person',         'Profil',          'Profil'],
    ];
} else {
    $navLinks = [
        ['dashboard.php', 'bi-grid-1x2', 'Mes commandes',         'Commandes'],
        ['services.php',  'bi-search',   'Trouver un prestataire', 'Explorer'],
        ['wallet.php',    'bi-wallet2',  'Portefeuille',           'Argent'],
        ['profile.php',   'bi-person',   'Profil',                 'Profil'],
    ];
}
// La page d'édition d'une offre appartient à « Mes offres »
$activePage = $current_page === 'edit_prestation.php' ? 'services.php' : $current_page;
// Icône pleine pour la page active, quand Bootstrap Icons en propose une
$navIcon = function (string $icon, bool $on): string {
    $pleines = ['bi-grid-1x2', 'bi-collection', 'bi-plus-square', 'bi-star', 'bi-person', 'bi-house'];
    return $on && in_array($icon, $pleines, true) ? $icon . '-fill' : $icon;
};
?>
<aside class="nx-side" aria-label="Navigation">
    <a class="nx-logo" href="<?= APP_URL ?>/pages/dashboard.php" aria-label="<?= e(APP_NAME) ?>, tableau de bord">
        <span class="nx-mark" aria-hidden="true"><?= e(mb_substr(APP_NAME, 0, 1)) ?></span><?= e(APP_NAME) ?>
    </a>

    <div class="nx-side-wallet <?= $activePage === 'wallet.php' ? 'is-active' : '' ?>">
        <a class="nx-side-wallet-main" href="<?= APP_URL ?>/pages/wallet.php">
            <span>Solde disponible <i class="bi bi-arrow-up-right" aria-hidden="true"></i></span>
            <strong><?= formatMontant($solde) ?> <small>FCFA</small></strong>
        </a>
        <?php if (WALLET_DEMO_RECHARGE): ?>
            <a class="nx-side-wallet-add" href="<?= APP_URL ?>/pages/wallet.php#recharger"><i class="bi bi-plus-lg" aria-hidden="true"></i> Recharger</a>
        <?php endif; ?>
    </div>

    <nav class="nx-side-nav" aria-label="Menu principal">
        <p class="nx-side-label"><?= $role === 'prestataire' ? 'Espace prestataire' : 'Espace client' ?></p>
        <?php foreach ($navLinks as [$file, $icon, $label]):
            if ($file === 'wallet.php') continue; // déjà accessible par le solde
            $on = $activePage === $file; ?>
            <a href="<?= APP_URL ?>/pages/<?= $file ?>" class="nx-side-link <?= $on ? 'is-active' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?>>
                <i class="bi <?= $navIcon($icon, $on) ?>" aria-hidden="true"></i> <?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="nx-side-foot">
        <div class="nx-side-user">
            <span class="nx-avatar" aria-hidden="true"><?= e(initials($nomNav ?: 'U')) ?></span>
            <div class="min-w-0">
                <strong><?= e($nomNav) ?></strong>
                <small><?= e(ucfirst((string)$role)) ?></small>
            </div>
        </div>
        <a href="<?= APP_URL ?>/pages/index.php" class="nx-side-link"><i class="bi bi-house" aria-hidden="true"></i> Site public</a>
        <a href="<?= e($logoutUrl) ?>" class="nx-side-link is-quit"><i class="bi bi-box-arrow-left" aria-hidden="true"></i> Se déconnecter</a>
    </div>
</aside>

<header class="nx-mtop">
    <a class="nx-logo" href="<?= APP_URL ?>/pages/dashboard.php" aria-label="<?= e(APP_NAME) ?>, tableau de bord">
        <span class="nx-mark" aria-hidden="true"><?= e(mb_substr(APP_NAME, 0, 1)) ?></span><?= e(APP_NAME) ?>
    </a>
    <div class="nx-mtop-right">
        <a class="nx-mtop-balance" href="<?= APP_URL ?>/pages/wallet.php" aria-label="Portefeuille : <?= formatMontant($solde) ?> FCFA">
            <?= formatMontant($solde) ?> <small>FCFA</small>
        </a>
        <div class="dropdown">
            <button type="button" class="btn p-0 dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Mon compte">
                <span class="nx-avatar"><?= e(initials($nomNav ?: 'U')) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><div class="dropdown-header"><?= e($nomNav) ?>, <?= e((string)$role) ?></div></li>
                <li><a class="dropdown-item" href="<?= APP_URL ?>/pages/wallet.php"><i class="bi bi-wallet2 me-2" aria-hidden="true"></i>Portefeuille</a></li>
                <li><a class="dropdown-item" href="<?= APP_URL ?>/pages/index.php"><i class="bi bi-house me-2" aria-hidden="true"></i>Site public</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="<?= e($logoutUrl) ?>"><i class="bi bi-box-arrow-left me-2" aria-hidden="true"></i>Se déconnecter</a></li>
            </ul>
        </div>
    </div>
</header>

<nav class="nx-tabs" aria-label="Menu principal">
    <?php foreach ($navLinks as [$file, $icon, , $short]):
        if ($short === null) continue;
        $on = $activePage === $file; ?>
        <a href="<?= APP_URL ?>/pages/<?= $file ?>" class="nx-tab <?= $on ? 'is-active' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?>>
            <i class="bi <?= $navIcon($icon, $on) ?>" aria-hidden="true"></i><?= e($short) ?>
        </a>
    <?php endforeach; ?>
</nav>
