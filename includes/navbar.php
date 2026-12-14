<?php
/**
 * Coque de l'espace connecté (client et prestataire), reprise de la maquette.
 * Grand écran : barre latérale noire. Mobile : barre du haut et onglets en bas.
 * Styles : assets/css/maquette.css, section « Coque ».
 */
require_once __DIR__ . '/ui.php';

$user = currentUser();
$role = currentRole();
$current_page = basename($_SERVER['SCRIPT_NAME']);
$prenomNav = (string)($user['prenom_utilisateur'] ?? '');
$nomNav = trim($prenomNav . ' ' . ($user['nom_utilisateur'] ?? ''));
$logoutUrl = APP_URL . '/actions/logout_action.php?token=' . csrfToken();

// Solde à jour (la session peut être en retard d'une opération)
$stmtSolde = getDB()->prepare("SELECT solde_portefeuille FROM Utilisateur WHERE id_utilisateur = ?");
$stmtSolde->execute([$user['id_utilisateur'] ?? 0]);
$solde = (float)($stmtSolde->fetchColumn() ?: 0);

// [fichier, libellé du menu, libellé de l'onglet mobile, icône de l'onglet]
if ($role === 'prestataire') {
    $navLinks = [
        ['dashboard.php',         'Tableau de bord',   'Accueil', 'grid'],
        ['services.php',          'Mes offres',        'Offres',  'list'],
        ['create_prestation.php', 'Publier une offre', 'Publier', 'plus'],
        ['mes_avis.php',          'Mes avis',          'Avis',    'star'],
        ['profile.php',           'Profil',            'Profil',  'user'],
    ];
} else {
    $navLinks = [
        ['dashboard.php', 'Mes commandes',          'Commandes',    'receipt'],
        ['services.php',  'Trouver un prestataire', 'Trouver',      'search'],
        ['wallet.php',    null,                     'Portefeuille', 'wallet'],
        ['profile.php',   'Profil',                 'Profil',       'user'],
    ];
}
$activePage = match ($current_page) {
    'edit_prestation.php' => 'services.php',
    'avis.php'            => 'dashboard.php',
    default               => $current_page,
};
?>
<aside class="mq-side" aria-label="Navigation">
    <a class="mq-logo" href="<?= APP_URL ?>/pages/dashboard.php"><span class="mq-mark" aria-hidden="true">N</span><?= e(APP_NAME) ?></a>

    <div class="mq-wallet">
        <span>Solde disponible</span>
        <a class="mq-wallet-sum" href="<?= APP_URL ?>/pages/wallet.php"><strong><?= formatMontant($solde) ?></strong> <small>FCFA</small></a>
        <a class="mq-wallet-add" href="<?= APP_URL ?>/pages/wallet.php<?= WALLET_DEMO_RECHARGE ? '#recharger' : '' ?>">Recharger</a>
    </div>

    <nav class="mq-nav" aria-label="<?= $role === 'prestataire' ? 'Espace prestataire' : 'Espace client' ?>">
        <span><?= $role === 'prestataire' ? 'Espace prestataire' : 'Espace client' ?></span>
        <?php foreach ($navLinks as [$file, $label]):
            if ($label === null) continue;
            $on = $activePage === $file; ?>
            <a href="<?= APP_URL ?>/pages/<?= $file ?>"<?= $on ? ' class="is-active" aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="mq-side-foot">
        <div class="mq-side-user">
            <span class="mq-side-av" aria-hidden="true"><?= e(initials($nomNav ?: 'U')) ?></span>
            <div><strong><?= e($nomNav) ?></strong><span><?= $role === 'prestataire' ? 'Prestataire' : 'Client' ?></span></div>
        </div>
        <a href="<?= e($logoutUrl) ?>">Se déconnecter</a>
    </div>
</aside>

<header class="mq-top">
    <a class="mq-logo" href="<?= APP_URL ?>/pages/dashboard.php"><span class="mq-mark" aria-hidden="true">N</span><?= e(APP_NAME) ?></a>
    <span class="mq-top-fill"></span>
    <a class="mq-top-sum" href="<?= APP_URL ?>/pages/wallet.php"><?= formatMontant($solde) ?> FCFA</a>
    <a class="mq-top-av" href="<?= APP_URL ?>/pages/profile.php" aria-label="Mon profil"><?= e(initials($nomNav ?: 'U')) ?></a>
</header>

<nav class="mq-tabs" aria-label="Navigation principale">
    <?php foreach ($navLinks as [$file, , $short, $icon]):
        $on = $activePage === $file; ?>
        <a href="<?= APP_URL ?>/pages/<?= $file ?>"<?= $on ? ' class="is-active" aria-current="page"' : '' ?>><span><?= mqIcon($icon) ?></span><?= e($short) ?></a>
    <?php endforeach; ?>
</nav>
