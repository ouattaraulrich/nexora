<?php
/**
 * Navigation de l'espace admin : barre latérale sur grand écran,
 * barre horizontale en haut sur tablette et mobile.
 * Avant l'inclusion, définir $adminActive : 'dashboard', 'users' ou 'categories'.
 * Styles : assets/css/nexora.css, section 6.
 */
$adminActive = $adminActive ?? '';
$adminLinks = [
    'dashboard'  => ['dashboard.php',  'bi-speedometer2', 'Tableau de bord'],
    'users'      => ['users.php',      'bi-people',       'Utilisateurs'],
    'categories' => ['categories.php', 'bi-tags',         'Catégories'],
];
$logoutUrl = APP_URL . '/actions/logout_action.php?token=' . csrfToken();

$renderAdminLinks = function () use ($adminLinks, $adminActive, $logoutUrl): void {
    foreach ($adminLinks as $key => [$href, $icon, $label]) {
        $isActive = $key === $adminActive;
        printf(
            '<a href="%s" class="nav-link%s"%s><i class="bi %s" aria-hidden="true"></i> %s</a>',
            APP_URL . '/pages/admin/' . $href,
            $isActive ? ' active' : '',
            $isActive ? ' aria-current="page"' : '',
            $icon,
            e($label)
        );
    }
    printf(
        '<a href="%s" class="nav-link nx-admin-logout"><i class="bi bi-box-arrow-left" aria-hidden="true"></i> Déconnexion</a>',
        e($logoutUrl)
    );
};
?>
<nav class="nx-admin-sidebar" aria-label="Administration">
    <a href="<?= APP_URL ?>/pages/admin/dashboard.php" class="nx-admin-brand"><?= e(APP_NAME) ?> <span>Admin</span></a>
    <?php $renderAdminLinks(); ?>
</nav>
<nav class="nx-admin-topbar" aria-label="Administration">
    <a href="<?= APP_URL ?>/pages/admin/dashboard.php" class="nx-admin-brand"><?= e(APP_NAME) ?> <span>Admin</span></a>
    <?php $renderAdminLinks(); ?>
</nav>
