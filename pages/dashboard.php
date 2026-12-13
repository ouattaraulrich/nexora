<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../config/config.php';

requireRole('client', 'prestataire');

$user   = currentUser();
$role   = currentRole(); 
$db     = getDB();
$userId = $user['id_utilisateur'];
$prenom = (string)($user['prenom_utilisateur'] ?? 'Utilisateur');

/**
 * 1. RÉCUPÉRATION DU SOLDE À JOUR
 */
$stmtUser = $db->prepare("SELECT solde_portefeuille FROM Utilisateur WHERE id_utilisateur = ?");
$stmtUser->execute([$userId]);
$userAccount = $stmtUser->fetch();
$solde = $userAccount['solde_portefeuille'] ?? 0;

/**
 * 2. INITIALISATION ET FILTRES SQL
 */
$moyenne = 0; 
$nbAvis  = 0;
$stats = ['total' => 0, 'en_attente' => 0, 'acceptees' => 0, 'terminees' => 0];

if ($role === 'client') {
    $baseSql = "FROM Commande c WHERE c.id_utilisateur = ?";
    $params  = [$userId];
} else {
    $baseSql = "FROM Commande c 
                JOIN cibler ci ON ci.id_commande = c.id_commande 
                JOIN Prestation p ON p.id_prestation = ci.id_prestation 
                WHERE p.id_utilisateur = ? AND c.masquee_prestataire = 0";
    $params  = [$userId];

    $stmtMoyenne = $db->prepare("
        SELECT AVG(a.note) as moyenne, COUNT(a.id_avis) as nb_avis
        FROM Avis a
        JOIN Commande c ON a.id_commande = c.id_commande
        JOIN cibler ci ON ci.id_commande = c.id_commande
        JOIN Prestation p ON p.id_prestation = ci.id_prestation
        WHERE p.id_utilisateur = ?
    ");
    $stmtMoyenne->execute([$userId]);
    $ratingInfo = $stmtMoyenne->fetch();
    $moyenne = round($ratingInfo['moyenne'] ?? 0, 1);
    $nbAvis  = $ratingInfo['nb_avis'] ?? 0;
}

/**
 * 3. RÉCUPÉRATION DES STATISTIQUES
 */
$stmtTotal = $db->prepare("SELECT COUNT(DISTINCT c.id_commande) $baseSql");
$stmtTotal->execute($params);
$stats['total'] = (int)$stmtTotal->fetchColumn();

$stmtWait = $db->prepare("SELECT COUNT(DISTINCT c.id_commande) $baseSql AND c.statut = 0");
$stmtWait->execute($params);
$stats['en_attente'] = (int)$stmtWait->fetchColumn();

$stmtOk = $db->prepare("SELECT COUNT(DISTINCT c.id_commande) $baseSql AND c.statut = 1");
$stmtOk->execute($params);
$stats['acceptees'] = (int)$stmtOk->fetchColumn();

$stmtDone = $db->prepare("SELECT COUNT(DISTINCT c.id_commande) $baseSql AND c.statut = 2");
$stmtDone->execute($params);
$stats['terminees'] = (int)$stmtDone->fetchColumn();

/**
 * 4. RÉCUPÉRATION DE L'HISTORIQUE RÉCENT
 */
if ($role === 'client') {
    $query = "SELECT c.*, p.titre_prestation,
                     u.nom_utilisateur AS partner_nom, u.prenom_utilisateur AS partner_prenom,
                     u.num_utilisateur AS partner_tel,
                     av.id_avis
              FROM Commande c
              JOIN cibler ci ON ci.id_commande = c.id_commande
              JOIN Prestation p ON p.id_prestation = ci.id_prestation
              JOIN Utilisateur u ON u.id_utilisateur = p.id_utilisateur
              LEFT JOIN Avis av ON av.id_commande = c.id_commande
              WHERE c.id_utilisateur = ? AND c.masquee_client = 0
              ORDER BY c.date_commande DESC LIMIT 8";
} else {
    $query = "SELECT c.*, p.titre_prestation,
                     u.nom_utilisateur AS partner_nom, u.prenom_utilisateur AS partner_prenom,
                     u.num_utilisateur AS partner_tel
              FROM Commande c
              JOIN cibler ci ON ci.id_commande = c.id_commande
              JOIN Prestation p ON p.id_prestation = ci.id_prestation
              JOIN Utilisateur u ON u.id_utilisateur = c.id_utilisateur
              WHERE p.id_utilisateur = ? AND c.masquee_prestataire = 0
              ORDER BY c.date_commande DESC LIMIT 8";
}

$recent = $db->prepare($query);
$recent->execute([$userId]);
$recentItems = $recent->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord — <?= e(APP_NAME) ?></title>
<?php $extraCss = ['app.css']; require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body>

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<main class="container ax-main">
    <?= flashHtml() ?>

    <header class="ax-head">
        <div>
            <h1 class="ax-title">Bonjour, <?= e($prenom) ?>.</h1>
            <p class="ax-sub">
                <?php if ($role === 'prestataire'): ?>
                    <?= $stats['en_attente'] ? $stats['en_attente'] . ' demande' . ($stats['en_attente'] > 1 ? 's attendent' : ' attend') . ' votre réponse.' : 'Aucune nouvelle demande pour le moment.' ?>
                <?php else: ?>
                    <?= $stats['acceptees'] ? $stats['acceptees'] . ' mission' . ($stats['acceptees'] > 1 ? 's sont' : ' est') . ' en cours.' : 'Voici où en sont vos commandes.' ?>
                <?php endif; ?>
            </p>
        </div>
        <div class="ax-actions">
            <?php if ($role === 'prestataire'): ?>
                <a href="<?= APP_URL ?>/pages/services.php" class="btn btn-outline-primary ax-btn"><i class="bi bi-grid-1x2" aria-hidden="true"></i> Mes prestations</a>
                <?php if (!empty($user['est_valide'])): ?>
                    <a href="<?= APP_URL ?>/pages/create_prestation.php" class="btn btn-primary ax-btn"><i class="bi bi-plus-lg" aria-hidden="true"></i> Nouvelle prestation</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="<?= APP_URL ?>/pages/services.php" class="btn btn-primary ax-btn"><i class="bi bi-search" aria-hidden="true"></i> Trouver un prestataire</a>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($role === 'prestataire' && empty($user['est_valide'])): ?>
        <div class="alert alert-warning d-flex gap-2 align-items-start mb-4">
            <i class="bi bi-hourglass-split mt-1" aria-hidden="true"></i>
            <div><strong>Profil en cours de vérification.</strong> Vous pourrez publier vos prestations dès que l'équipe l'aura validé.</div>
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-lg-5">
            <div class="ax-wallet">
                <div class="ax-wallet-top">
                    <span>Mon portefeuille</span>
                    <i class="bi bi-wallet2" aria-hidden="true"></i>
                </div>
                <div class="ax-wallet-amount"><?= formatMontant($solde) ?><small>FCFA</small></div>
                <div class="ax-wallet-foot">
                    <a href="<?= APP_URL ?>/pages/wallet.php" class="ax-wallet-btn"><i class="bi bi-plus-lg" aria-hidden="true"></i> Recharger</a>
                    <a href="<?= APP_URL ?>/pages/wallet.php" class="ax-wallet-btn is-ghost">Voir les mouvements</a>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="ax-stats">
                <div class="ax-stat">
                    <div class="ax-stat-top">En attente <span class="ax-stat-ico is-wait"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span></div>
                    <div class="ax-stat-num"><?= $stats['en_attente'] ?></div>
                </div>
                <div class="ax-stat">
                    <div class="ax-stat-top">En cours <span class="ax-stat-ico is-run"><i class="bi bi-lightning-charge-fill" aria-hidden="true"></i></span></div>
                    <div class="ax-stat-num"><?= $stats['acceptees'] ?></div>
                </div>
                <div class="ax-stat">
                    <div class="ax-stat-top">Terminées <span class="ax-stat-ico is-done"><i class="bi bi-check2-all" aria-hidden="true"></i></span></div>
                    <div class="ax-stat-num"><?= $stats['terminees'] ?><small> / <?= $stats['total'] ?></small></div>
                </div>
                <?php if ($role === 'prestataire'): ?>
                    <a class="ax-stat text-decoration-none" href="<?= APP_URL ?>/pages/mes_avis.php">
                        <div class="ax-stat-top">Ma note <span class="ax-stat-ico is-star"><i class="bi bi-star-fill" aria-hidden="true"></i></span></div>
                        <div class="ax-stat-num"><?= $nbAvis ? str_replace('.', ',', (string)$moyenne) : '–' ?><small> / 5, <?= (int)$nbAvis ?> avis</small></div>
                    </a>
                <?php else: ?>
                    <div class="ax-stat">
                        <div class="ax-stat-top">Commandes <span class="ax-stat-ico"><i class="bi bi-bag-check" aria-hidden="true"></i></span></div>
                        <div class="ax-stat-num"><?= $stats['total'] ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <section class="ax-panel">
        <div class="ax-panel-head">
            <h2 class="ax-panel-title"><i class="bi bi-receipt" aria-hidden="true"></i> <?= $role === 'prestataire' ? 'Demandes reçues' : 'Mes commandes' ?></h2>
            <span class="ax-count"><?= count($recentItems) ?> récente<?= count($recentItems) > 1 ? 's' : '' ?></span>
        </div>

        <?php if (empty($recentItems)): ?>
            <div class="ax-empty">
                <div class="ax-empty-ico" aria-hidden="true"><i class="bi bi-receipt"></i></div>
                <?php if ($role === 'prestataire'): ?>
                    <h3>Aucune demande pour l'instant</h3>
                    <p>Les demandes de vos clients apparaîtront ici. Des offres claires, avec un prix, en attirent davantage.</p>
                    <a href="<?= APP_URL ?>/pages/services.php" class="btn btn-primary ax-btn">Voir mes prestations</a>
                <?php else: ?>
                    <h3>Aucune commande pour l'instant</h3>
                    <p>Choisissez un prestataire dans le catalogue : votre commande apparaîtra ici, avec son suivi.</p>
                    <a href="<?= APP_URL ?>/pages/services.php" class="btn btn-primary ax-btn">Trouver un prestataire</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
        <ul class="ax-orders">
            <?php foreach ($recentItems as $r):
                $id      = (int)$r['id_commande'];
                $statut  = (int)$r['statut'];
                $paye    = !empty($r['paiement_securise']);
                $waTel   = preg_replace('/\D/', '', (string)$r['partner_tel']);
                if (strlen($waTel) === 10) $waTel = '225' . $waTel; // numéro ivoirien local
                $annulee = $statut === STATUT_ANNULEE;
                // Étapes du suivi : demande, paiement bloqué, mission acceptée, paiement versé
                $etapes = [
                    ['Demande', true],
                    ['Payée', $paye],
                    ['Acceptée', in_array($statut, [STATUT_EN_COURS, STATUT_TERMINEE], true)],
                    ['Versée', $statut === STATUT_TERMINEE],
                ];
                $courante = 0;
                foreach ($etapes as $i => [, $ok]) { if ($ok) $courante = $i + 1; }
            ?>
            <li class="ax-order">
                <div class="ax-order-main">
                    <span class="ax-av <?= $role === 'prestataire' ? 'is-indigo' : '' ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string)$r['partner_prenom'], 0, 1))) ?></span>
                    <div class="min-w-0">
                        <div class="ax-order-title"><?= e($r['titre_prestation']) ?></div>
                        <div class="ax-order-meta">
                            <?= $role === 'client' ? 'avec' : 'pour' ?> <?= e($r['partner_prenom'] . ' ' . $r['partner_nom']) ?>,
                            le <?= date('d/m/Y', strtotime($r['date_commande'])) ?>, réf. CMD-<?= $id ?>
                        </div>
                    </div>
                </div>

                <div class="ax-order-track">
                    <?php if ($annulee): ?>
                        <div class="ax-track-cancel"><i class="bi bi-x-circle-fill" aria-hidden="true"></i> Commande annulée<?= $paye ? ', client remboursé' : '' ?></div>
                    <?php else: ?>
                        <ol class="ax-track list-unstyled m-0" aria-label="Suivi : étape <?= $courante ?> sur 4">
                            <?php foreach ($etapes as $i => [$label, $ok]):
                                $cls = $ok ? ($i === 3 ? 'is-paid' : 'is-done') : ($i === $courante ? 'is-now' : '');
                            ?>
                                <li class="ax-track-step <?= $cls ?>">
                                    <span class="ax-track-dot"><?= $ok ? '<i class="bi bi-check-lg" aria-hidden="true"></i>' : '' ?></span>
                                    <?= $label ?>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                </div>

                <div class="ax-order-side">
                    <div class="ax-order-amount"><?= formatMontant($r['montant_total']) ?> <small>FCFA</small></div>
                    <div class="ax-order-actions">
                        <?php if (in_array($statut, [STATUT_EN_ATTENTE, STATUT_EN_COURS], true) && $waTel): ?>
                            <a href="https://wa.me/<?= $waTel ?>?text=<?= rawurlencode('Bonjour, je vous contacte au sujet de la commande CMD-' . $id . ' (' . $r['titre_prestation'] . ') sur ' . APP_NAME . '.') ?>"
                               target="_blank" rel="noopener" class="ax-icon-btn is-wa" title="Écrire sur WhatsApp" aria-label="Écrire à <?= e($r['partner_prenom']) ?> sur WhatsApp">
                                <i class="bi bi-whatsapp" aria-hidden="true"></i>
                            </a>
                        <?php endif; ?>

                        <?php if ($role === 'client'): ?>
                            <?php if ($statut === STATUT_EN_ATTENTE): ?>
                                <?php if (!$paye): ?>
                                    <form action="<?= APP_URL ?>/actions/process_escrow.php" method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="id_commande" value="<?= $id ?>">
                                        <button type="submit" class="btn btn-primary ax-act"><i class="bi bi-shield-lock-fill" aria-hidden="true"></i> Payer</button>
                                    </form>
                                <?php else: ?>
                                    <span class="ax-pill is-lock"><i class="bi bi-lock-fill" aria-hidden="true"></i> Fonds sécurisés</span>
                                <?php endif; ?>
                                <form action="<?= APP_URL ?>/actions/cancel_order.php" method="POST"
                                      onsubmit="return confirm('<?= $paye ? 'Annuler la commande ? Le montant payé vous sera remboursé.' : 'Annuler la commande ?' ?>')">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id_commande" value="<?= $id ?>">
                                    <button type="submit" class="ax-icon-btn is-danger" title="Annuler la commande" aria-label="Annuler la commande"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                                </form>
                            <?php elseif ($statut === STATUT_TERMINEE): ?>
                                <?php if (!empty($r['id_avis'])): ?>
                                    <span class="ax-pill"><i class="bi bi-star-fill" aria-hidden="true"></i> Avis laissé</span>
                                <?php else: ?>
                                    <a href="<?= APP_URL ?>/pages/avis.php?id_commande=<?= $id ?>" class="btn btn-outline-primary ax-act"><i class="bi bi-star" aria-hidden="true"></i> Noter</a>
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if ($role === 'prestataire'): ?>
                            <?php if ($statut === STATUT_EN_ATTENTE): ?>
                                <?php if ($paye): ?>
                                    <form action="<?= APP_URL ?>/actions/confirm_order.php" method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="id_commande" value="<?= $id ?>">
                                        <button type="submit" class="btn btn-primary ax-act"><i class="bi bi-check-lg" aria-hidden="true"></i> Accepter</button>
                                    </form>
                                <?php else: ?>
                                    <span class="ax-pill is-wait"><i class="bi bi-hourglass-split" aria-hidden="true"></i> Attend le paiement</span>
                                <?php endif; ?>
                                <form action="<?= APP_URL ?>/actions/cancel_order.php" method="POST"
                                      onsubmit="return confirm('Refuser cette demande ?<?= $paye ? ' Le client sera remboursé.' : '' ?>')">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id_commande" value="<?= $id ?>">
                                    <button type="submit" class="ax-icon-btn is-danger" title="Refuser la demande" aria-label="Refuser la demande"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                                </form>
                            <?php elseif ($statut === STATUT_EN_COURS): ?>
                                <form action="<?= APP_URL ?>/actions/complete_order.php" method="POST" onsubmit="return confirm('Confirmer que la mission est terminée ?')">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id_commande" value="<?= $id ?>">
                                    <button type="submit" class="btn btn-primary ax-act"><i class="bi bi-flag-fill" aria-hidden="true"></i> Mission terminée</button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (in_array($statut, [STATUT_TERMINEE, STATUT_ANNULEE], true)): ?>
                            <form action="<?= APP_URL ?>/actions/hide_order.php" method="POST" onsubmit="return confirm('Masquer cette commande de votre historique ?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="id_commande" value="<?= $id ?>">
                                <button type="submit" class="ax-icon-btn" title="Masquer de l'historique" aria-label="Masquer de l'historique"><i class="bi bi-eye-slash" aria-hidden="true"></i></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
