<?php
/**
 * Coque de l'espace admin, reprise de la maquette.
 * Avant l'inclusion, définir $adminActive : 'dashboard', 'users' ou 'categories'.
 * Styles : assets/css/maquette.css, section « Coque ».
 */
require_once __DIR__ . '/ui.php';

$adminActive = $adminActive ?? '';
$adminLinks = [
    'dashboard'  => ['dashboard.php',  'Vue d\'ensemble', 'grid'],
    'users'      => ['users.php',      'Utilisateurs',    'users'],
    'categories' => ['categories.php', 'Catalogue',       'tag'],
];
$logoutUrl = APP_URL . '/actions/logout_action.php?token=' . csrfToken();
$adminUser = currentUser();
$adminName = trim(($adminUser['prenom_utilisateur'] ?? '') . ' ' . ($adminUser['nom_utilisateur'] ?? '')) ?: 'Admin';
?>
<aside class="mq-side is-admin" aria-label="Administration">
    <div class="mq-side-brand">
        <a class="mq-logo" href="<?= APP_URL ?>/pages/admin/dashboard.php"><span class="mq-mark" aria-hidden="true">N</span><?= e(APP_NAME) ?></a>
        <span class="mq-admin-tag">Admin</span>
    </div>

    <nav class="mq-nav" aria-label="Administration">
        <?php foreach ($adminLinks as $key => [$href, $label]):
            $on = $key === $adminActive; ?>
            <a href="<?= APP_URL ?>/pages/admin/<?= $href ?>"<?= $on ? ' class="is-active" aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="mq-side-foot">
        <div class="mq-side-user">
            <span class="mq-side-av is-green" aria-hidden="true"><?= e(initials($adminName)) ?></span>
            <div><strong><?= e($adminName) ?></strong><span>Administrateur</span></div>
        </div>
        <a href="<?= APP_URL ?>/pages/index.php">Site public</a>
        <a href="<?= e($logoutUrl) ?>">Se déconnecter</a>
    </div>
</aside>

<header class="mq-top">
    <a class="mq-logo" href="<?= APP_URL ?>/pages/admin/dashboard.php"><span class="mq-mark" aria-hidden="true">N</span><?= e(APP_NAME) ?></a>
    <span class="mq-admin-tag">Admin</span>
    <span class="mq-top-fill"></span>
    <a class="mq-top-av" href="<?= e($logoutUrl) ?>" aria-label="Se déconnecter" title="Se déconnecter" onclick="return confirm('Se déconnecter ?')"><?= e(initials($adminName)) ?></a>
</header>

<nav class="mq-tabs" aria-label="Navigation principale">
    <?php foreach ($adminLinks as $key => [$href, $label, $icon]):
        $on = $key === $adminActive; ?>
        <a href="<?= APP_URL ?>/pages/admin/<?= $href ?>"<?= $on ? ' class="is-active" aria-current="page"' : '' ?>><span><?= mqIcon($icon) ?></span><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
