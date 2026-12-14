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
                     u.num_utilisateur AS partner_tel, q.nom_quartier
              FROM Commande c
              JOIN cibler ci ON ci.id_commande = c.id_commande
              JOIN Prestation p ON p.id_prestation = ci.id_prestation
              JOIN Utilisateur u ON u.id_utilisateur = c.id_utilisateur
              LEFT JOIN Quartier q ON q.id_quartier = c.id_quartier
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
<?php require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body class="mq-app">

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<main class="mq-main <?= $role === 'client' ? 'is-client' : '' ?>">
    <?= flashHtml() ?>

    <div class="mq-head">
        <div>
            <h1 class="mq-h1">Bonjour, <?= e($prenom) ?>.</h1>
            <p class="mq-lead">
                <?php if ($role === 'prestataire'): ?>
                    <?php if (empty($user['est_valide'])): ?>
                        Profil en cours de vérification : vous pourrez publier dès qu'il sera validé.
                    <?php else: ?>
                        <?= $stats['en_attente'] ? ($stats['en_attente'] > 1 ? $stats['en_attente'] . ' nouvelles demandes attendent' : 'Une nouvelle demande attend') . ' votre réponse.' : 'Aucune nouvelle demande pour le moment.' ?>
                    <?php endif; ?>
                <?php else: ?>
                    <?= $stats['acceptees'] ? $stats['acceptees'] . ' mission' . ($stats['acceptees'] > 1 ? 's sont' : ' est') . ' en cours.' : 'Voici où en sont vos commandes.' ?>
                <?php endif; ?>
            </p>
        </div>
        <?php if ($role === 'prestataire'): ?>
            <div class="mq-head-acts mq-mob">
                <a href="<?= APP_URL ?>/pages/services.php" class="mq-btn is-outline">Mes offres</a>
                <?php if (!empty($user['est_valide'])): ?><a href="<?= APP_URL ?>/pages/create_prestation.php" class="mq-btn is-green">Nouvelle offre</a><?php endif; ?>
            </div>
            <a href="<?= APP_URL ?>/pages/services.php" class="mq-btn is-outline mq-desk">Mes offres</a>
            <?php if (!empty($user['est_valide'])): ?><a href="<?= APP_URL ?>/pages/create_prestation.php" class="mq-btn is-green mq-desk">Nouvelle offre</a><?php endif; ?>
        <?php else: ?>
            <a href="<?= APP_URL ?>/pages/services.php" class="mq-btn is-green mq-desk">Trouver un prestataire</a>
        <?php endif; ?>
    </div>

    <div class="mq-strip">
        <div><span>En attente</span><strong><?= $stats['en_attente'] ?></strong></div>
        <div><span>En cours</span><strong><?= $stats['acceptees'] ?></strong></div>
        <?php if ($role === 'prestataire'): ?>
            <div><span>Payées</span><strong class="is-green"><?= $stats['terminees'] ?></strong></div>
            <a href="<?= APP_URL ?>/pages/mes_avis.php"><span>Ma note</span><strong><?= $nbAvis ? str_replace('.', ',', (string)$moyenne) : '–' ?> <small>/ 5</small></strong></a>
        <?php else: ?>
            <div><span>Terminées</span><strong><?= $stats['terminees'] ?></strong></div>
            <a href="<?= APP_URL ?>/pages/wallet.php"><span>Solde</span><strong class="is-green"><?= formatMontant($solde) ?> <small class="is-white mq-desk">FCFA</small></strong></a>
        <?php endif; ?>
    </div>

    <section class="mq-panel mq-orders">
        <div class="mq-panel-head">
            <h2><?= $role === 'prestataire' ? 'Demandes reçues' : 'Mes commandes' ?></h2>
            <span class="mq-chip"><?= count($recentItems) ?> récente<?= count($recentItems) > 1 ? 's' : '' ?></span>
        </div>

        <?php if (empty($recentItems)): ?>
            <div class="mq-empty">
                <?php if ($role === 'prestataire'): ?>
                    <strong>Aucune demande pour l'instant</strong>
                    Les demandes de vos clients apparaîtront ici.
                <?php else: ?>
                    <strong>Aucune commande pour l'instant</strong>
                    Choisissez un prestataire dans le catalogue : votre commande apparaîtra ici, avec son suivi.
                    <br><a href="<?= APP_URL ?>/pages/services.php" class="mq-btn is-green">Trouver un prestataire</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php foreach ($recentItems as $r):
            $id      = (int)$r['id_commande'];
            $statut  = (int)$r['statut'];
            $paye    = !empty($r['paiement_securise']);
            $annulee = $statut === STATUT_ANNULEE;
            $waTel   = preg_replace('/\D/', '', (string)$r['partner_tel']);
            if (strlen($waTel) === 10) $waTel = '225' . $waTel; // numéro ivoirien local
            $accepte = in_array($statut, [STATUT_EN_COURS, STATUT_TERMINEE], true);
            $verse   = $statut === STATUT_TERMINEE;
            $nomPartner = shortName($r['partner_prenom'], $r['partner_nom']);
            if ($role === 'client') {
                $ini  = initials($r['partner_prenom'] . ' ' . $r['partner_nom']);
                $meta = 'avec ' . $nomPartner . ', le ' . date('d/m/Y', strtotime($r['date_commande'])) . ', réf. CMD-' . $id;
            } else {
                $ini  = mb_strtoupper(mb_substr((string)$r['partner_prenom'], 0, 1));
                $meta = 'pour ' . $nomPartner . (!empty($r['nom_quartier']) ? ', ' . $r['nom_quartier'] : '') . ', réf. CMD-' . $id;
            }
            // Couleur des libellés : côté client, une étape non atteinte est grisée
            $dim = $role === 'client' ? ' is-dim' : '';
        ?>
        <div class="mq-order">
            <span class="mq-av" aria-hidden="true"><?= e($ini) ?></span>
            <div class="mq-order-text"><strong><?= e($r['titre_prestation']) ?></strong><span><?= e($meta) ?></span></div>
            <?php if ($annulee): ?>
                <p class="mq-order-cancel">Commande annulée<?= $paye ? ', montant remboursé' : '' ?></p>
            <?php else: ?>
                <ol class="mq-track" aria-label="Suivi de la commande">
                    <li class="is-on">Demande</li>
                    <li class="<?= $paye ? 'is-on' : $dim ?>">Payée</li>
                    <li class="<?= $accepte ? 'is-on' : $dim ?>">Acceptée</li>
                    <li class="<?= $verse ? 'is-paid' : 'is-dim' ?>">Versée</li>
                </ol>
            <?php endif; ?>
            <span class="mq-amount"><?= formatMontant($r['montant_total']) ?> <small>FCFA</small></span>
            <div class="mq-order-acts">
                <?php if ($role === 'client'): ?>
                    <?php if ($statut === STATUT_EN_ATTENTE && !$paye): ?>
                        <form action="<?= APP_URL ?>/actions/process_escrow.php" method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="id_commande" value="<?= $id ?>">
                            <button type="submit" class="mq-btn is-green is-sm">Payer</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($statut === STATUT_TERMINEE && empty($r['id_avis'])): ?>
                        <a href="<?= APP_URL ?>/pages/avis.php?id_commande=<?= $id ?>" class="mq-btn is-outline is-sm">Noter</a>
                    <?php endif; ?>
                    <?php if (in_array($statut, [STATUT_EN_ATTENTE, STATUT_EN_COURS], true) && $waTel): ?>
                        <a href="https://wa.me/<?= $waTel ?>?text=<?= rawurlencode('Bonjour, je vous contacte au sujet de la commande CMD-' . $id . ' (' . $r['titre_prestation'] . ') sur ' . APP_NAME . '.') ?>"
                           target="_blank" rel="noopener" class="mq-round is-wa" aria-label="Écrire sur WhatsApp"><?= mqIcon('whatsapp') ?></a>
                    <?php endif; ?>
                    <?php if ($statut === STATUT_EN_ATTENTE): ?>
                        <form action="<?= APP_URL ?>/actions/cancel_order.php" method="POST"
                              onsubmit="return confirm('<?= $paye ? 'Annuler la commande ? Le montant payé vous sera remboursé.' : 'Annuler la commande ?' ?>')">
                            <?= csrfField() ?>
                            <input type="hidden" name="id_commande" value="<?= $id ?>">
                            <button type="submit" class="mq-round is-x" aria-label="Annuler la commande"><?= mqIcon('close', 16, 2.5) ?></button>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <?php if ($statut === STATUT_EN_ATTENTE && $paye): ?>
                        <form action="<?= APP_URL ?>/actions/confirm_order.php" method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="id_commande" value="<?= $id ?>">
                            <button type="submit" class="mq-btn is-black is-sm">Accepter</button>
                        </form>
                    <?php elseif ($statut === STATUT_EN_COURS): ?>
                        <form action="<?= APP_URL ?>/actions/complete_order.php" method="POST" onsubmit="return confirm('Confirmer que la mission est terminée ?')">
                            <?= csrfField() ?>
                            <input type="hidden" name="id_commande" value="<?= $id ?>">
                            <button type="submit" class="mq-btn is-black is-sm">Mission terminée</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($statut === STATUT_EN_ATTENTE): ?>
                        <form action="<?= APP_URL ?>/actions/cancel_order.php" method="POST"
                              onsubmit="return confirm('Refuser cette demande ?<?= $paye ? ' Le client sera remboursé.' : '' ?>')">
                            <?= csrfField() ?>
                            <input type="hidden" name="id_commande" value="<?= $id ?>">
                            <button type="submit" class="mq-round is-x" aria-label="Refuser la demande"><?= mqIcon('close', 16, 2.5) ?></button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </section>
</main>

</body>
</html>
