<?php
/**
 * Navigation de l'espace admin : même coque que l'espace connecté.
 * Grand écran : barre latérale noire. Tablette et mobile : barre du haut et onglets.
 * Avant l'inclusion, définir $adminActive : 'dashboard', 'users' ou 'categories'.
 * Styles : assets/css/nexora.css, section 7.
 */
$adminActive = $adminActive ?? '';
$adminLinks = [
    'dashboard'  => ['dashboard.php',  'bi-grid-1x2', 'Vue d\'ensemble', 'Accueil'],
    'users'      => ['users.php',      'bi-people',   'Utilisateurs',    'Comptes'],
    'categories' => ['categories.php', 'bi-tags',     'Catalogue',       'Catalogue'],
];
$adminFill = ['bi-grid-1x2', 'bi-people', 'bi-tags'];
$logoutUrl = APP_URL . '/actions/logout_action.php?token=' . csrfToken();
$adminUser = currentUser();
$adminName = trim(($adminUser['prenom_utilisateur'] ?? '') . ' ' . ($adminUser['nom_utilisateur'] ?? '')) ?: 'Admin';
?>
<aside class="nx-side" aria-label="Administration">
    <a class="nx-logo" href="<?= APP_URL ?>/pages/admin/dashboard.php">
        <span class="nx-mark" aria-hidden="true"><?= e(mb_substr(APP_NAME, 0, 1)) ?></span><?= e(APP_NAME) ?>
        <span class="nx-side-tag">Admin</span>
    </a>

    <nav class="nx-side-nav" aria-label="Menu admin">
        <p class="nx-side-label">Administration</p>
        <?php foreach ($adminLinks as $key => [$href, $icon, $label]):
            $on = $key === $adminActive; ?>
            <a href="<?= APP_URL ?>/pages/admin/<?= $href ?>" class="nx-side-link <?= $on ? 'is-active' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?>>
                <i class="bi <?= $on && in_array($icon, $adminFill, true) ? $icon . '-fill' : $icon ?>" aria-hidden="true"></i> <?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="nx-side-foot">
        <div class="nx-side-user">
            <span class="nx-avatar" aria-hidden="true"><?= e(initials($adminName)) ?></span>
            <div class="min-w-0">
                <strong><?= e($adminName) ?></strong>
                <small>Administrateur</small>
            </div>
        </div>
        <a href="<?= APP_URL ?>/pages/index.php" class="nx-side-link"><i class="bi bi-house" aria-hidden="true"></i> Site public</a>
        <a href="<?= e($logoutUrl) ?>" class="nx-side-link is-quit"><i class="bi bi-box-arrow-left" aria-hidden="true"></i> Se déconnecter</a>
    </div>
</aside>

<header class="nx-mtop">
    <a class="nx-logo" href="<?= APP_URL ?>/pages/admin/dashboard.php">
        <span class="nx-mark" aria-hidden="true"><?= e(mb_substr(APP_NAME, 0, 1)) ?></span><?= e(APP_NAME) ?>
        <span class="nx-side-tag">Admin</span>
    </a>
    <a href="<?= e($logoutUrl) ?>" class="btn btn-sm btn-outline-light rounded-pill">Se déconnecter</a>
</header>

<nav class="nx-tabs" aria-label="Menu admin">
    <?php foreach ($adminLinks as $key => [$href, $icon, , $short]):
        $on = $key === $adminActive; ?>
        <a href="<?= APP_URL ?>/pages/admin/<?= $href ?>" class="nx-tab <?= $on ? 'is-active' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?>>
            <i class="bi <?= $on && in_array($icon, $adminFill, true) ? $icon . '-fill' : $icon ?>" aria-hidden="true"></i><?= e($short) ?>
        </a>
    <?php endforeach; ?>
</nav>
