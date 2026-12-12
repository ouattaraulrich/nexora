<?php
$user = currentUser();
$role = currentRole();
$current_page = basename($_SERVER['SCRIPT_NAME']);
$solde = (float)($user['solde_portefeuille'] ?? 0);
?>

<!-- Barre du haut : la marque et le solde, toujours visibles -->
<div class="nx-app-glow" aria-hidden="true"></div>
<header class="nx-topbar">
    <div class="container nx-topbar-inner">
        <a class="nx-brand" href="<?= APP_URL ?>/pages/dashboard.php" aria-label="<?= e(APP_NAME) ?>, mon tableau de bord">
            <span class="nx-brand-mark" aria-hidden="true"><i class="bi bi-lightning-charge-fill"></i></span>
            <?= e(APP_NAME) ?>
        </a>
        <div class="nx-topbar-right">
            <a class="nx-balance <?= $current_page === 'wallet.php' ? 'is-active' : '' ?>" href="<?= APP_URL ?>/pages/wallet.php" aria-label="Mon portefeuille : <?= formatMontant($solde) ?> FCFA">
                <i class="bi bi-wallet2" aria-hidden="true"></i>
                <strong><?= formatMontant($solde) ?></strong> <span>FCFA</span>
            </a>
            <span class="nx-role"><?= e(ucfirst((string)$role)) ?></span>
        </div>
    </div>
</header>

<div class="glass-dock-wrapper">
    <nav class="glass-dock" aria-label="Navigation principale">
        <a href="<?= APP_URL ?>/pages/index.php" class="dock-item <?= ($current_page == 'index.php') ? 'active' : '' ?>" data-tooltip="Accueil" aria-label="Accueil">
            <i class="bi bi-house-door-fill" aria-hidden="true"></i>
        </a>

        <div class="dock-separator" aria-hidden="true"></div>

        <?php if ($role === 'prestataire'): ?>
            <a href="<?= APP_URL ?>/pages/services.php" class="dock-item <?= ($current_page == 'services.php') ? 'active' : '' ?>" data-tooltip="Mes Services" aria-label="Mes Services">
                <i class="bi bi-grid-1x2" aria-hidden="true"></i>
            </a>
            <a href="<?= APP_URL ?>/pages/create_prestation.php" class="dock-item <?= ($current_page == 'create_prestation.php') ? 'active' : '' ?>" data-tooltip="Publier" aria-label="Publier">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
            </a>
        <?php else: ?>
            <a href="<?= APP_URL ?>/pages/services.php" class="dock-item <?= ($current_page == 'services.php') ? 'active' : '' ?>" data-tooltip="Explorer" aria-label="Explorer">
                <i class="bi bi-compass" aria-hidden="true"></i>
            </a>
        <?php endif; ?>

        <div class="dock-separator" aria-hidden="true"></div>

        <div class="dropup">
            <a href="#" class="dock-item user-avatar-item" role="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Mon compte">
                <div class="dock-avatar">
                    <?= strtoupper(substr($user['prenom_utilisateur'] ?? 'U', 0, 1)) ?>
                </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-end dock-menu mb-3">
                <li><div class="dropdown-header small"><?= e($user['prenom_utilisateur'] ?? '') ?> (<?= e(ucfirst((string)$role)) ?>)</div></li>
                <li><a class="dropdown-item py-2" href="<?= APP_URL ?>/pages/profile.php"><i class="bi bi-person-circle me-2"></i> Profil</a></li>
                <li><a class="dropdown-item py-2" href="<?= APP_URL ?>/pages/dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a></li>
                <li><a class="dropdown-item py-2" href="<?= APP_URL ?>/pages/wallet.php"><i class="bi bi-wallet2 me-2"></i> Portefeuille</a></li>
                <?php if ($role === 'prestataire'): ?>
                <li><a class="dropdown-item py-2" href="<?= APP_URL ?>/pages/mes_avis.php"><i class="bi bi-star me-2"></i> Mes avis</a></li>
                <?php endif; ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item py-2 text-danger" href="<?= APP_URL ?>/actions/logout_action.php?token=<?= csrfToken() ?>"><i class="bi bi-power me-2"></i> Quitter</a></li>
            </ul>
        </div>
    </nav>
</div>
