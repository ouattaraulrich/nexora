<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/guards.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('client', 'prestataire');
$db = getDB();
$userId = (int)$_SESSION['user_id'];

// Récupération du solde
$stmt = $db->prepare("SELECT solde_portefeuille FROM Utilisateur WHERE id_utilisateur = ?");
$stmt->execute([$userId]);
$solde = (float)$stmt->fetchColumn();

// Récupération de l'historique
$stmtHist = $db->prepare("SELECT * FROM `Transaction` WHERE id_utilisateur = ? ORDER BY date_transaction DESC, id_transaction DESC LIMIT 100");
$stmtHist->execute([$userId]);
$transactions = $stmtHist->fetchAll();
?>
<?php
// Mouvements regroupés par jour, avec libellé et icône selon le type
$moisFr = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$jourLabel = function (string $date) use ($moisFr): string {
    $ts = strtotime($date);
    if (date('Y-m-d', $ts) === date('Y-m-d')) return "Aujourd'hui";
    if (date('Y-m-d', $ts) === date('Y-m-d', strtotime('-1 day'))) return 'Hier';
    return (int)date('j', $ts) . ' ' . $moisFr[(int)date('n', $ts)] . ' ' . date('Y', $ts);
};
$totalIn = 0; $totalOut = 0;
foreach ($transactions as $t) { $t['montant'] > 0 ? $totalIn += $t['montant'] : $totalOut += abs((float)$t['montant']); }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon portefeuille — <?= e(APP_NAME) ?></title>
<?php require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body class="mq-app">

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<main class="mq-main mq-wal">
    <?= flashHtml() ?>

    <div class="mq-head">
        <div>
            <h1 class="mq-h1">Mon portefeuille</h1>
            <p class="mq-lead"><span class="mq-desk">Votre argent sur <?= e(APP_NAME) ?> : il</span><span class="mq-mob">Il</span> sert à payer vos commandes, et reçoit vos gains de mission.</p>
        </div>
    </div>

    <div class="mq-wal-top">
        <div class="mq-balance">
            <div class="mq-balance-rings" aria-hidden="true"></div>
            <span class="mq-coin" aria-hidden="true">F</span>
            <span class="mq-balance-label">Solde disponible</span>
            <div class="mq-balance-sum"><strong><?= formatMontant($solde) ?></strong> <span>FCFA</span></div>
            <?php if (WALLET_DEMO_RECHARGE): ?>
                <button type="button" class="mq-btn is-green" id="openRecharge">Recharger</button>
            <?php endif; ?>
        </div>
        <div class="mq-flows">
            <div><span>Entrées</span><strong class="is-in">+<?= formatMontant($totalIn) ?> <small class="mq-desk">FCFA</small></strong></div>
            <div><span>Sorties</span><strong>-<?= formatMontant($totalOut) ?> <small class="mq-desk">FCFA</small></strong></div>
        </div>
    </div>

    <section class="mq-panel mq-moves">
        <div class="mq-panel-head">
            <h2>Mouvements</h2>
            <span class="mq-chip"><?= count($transactions) ?> opération<?= count($transactions) > 1 ? 's' : '' ?></span>
        </div>
        <?php if (empty($transactions)): ?>
            <div class="mq-empty"><strong>Aucun mouvement pour l'instant</strong>Rechargez votre portefeuille pour payer votre première commande.</div>
        <?php endif; ?>
        <?php $jourPrec = null; foreach ($transactions as $t):
            $jour  = $jourLabel($t['date_transaction']);
            $heure = date('H:i', strtotime($t['date_transaction']));
            $label = match ($t['type_transaction']) {
                'gain'          => 'Gain de mission',
                'sequestre'     => 'Paiement bloqué',
                'remboursement' => 'Remboursement',
                default         => 'Recharge',
            };
            $plus = $t['montant'] > 0;
            $desc = (string)$t['description'];
        ?>
            <?php if ($jour !== $jourPrec): $jourPrec = $jour; ?>
                <p class="mq-moves-day"><?= e($jour) ?></p>
            <?php endif; ?>
            <div class="mq-move">
                <span class="mq-move-ico<?= $plus ? ' is-in' : '' ?>" aria-hidden="true"><?= $plus ? '+' : '-' ?></span>
                <div>
                    <strong><span class="mq-desk"><?= e($desc) ?></span><span class="mq-mob"><?= e(str_replace(' commande ', ' ', $desc)) ?></span></strong>
                    <span><span class="mq-desk"><?= e($label) ?>, à <?= $heure ?></span><span class="mq-mob"><?= e($jour) ?>, à <?= $heure ?></span></span>
                </div>
                <span class="mq-move-sum<?= $plus ? ' is-in' : '' ?>"><?= ($plus ? '+' : '-') . formatMontant(abs((float)$t['montant'])) ?></span>
            </div>
        <?php endforeach; ?>
    </section>
</main>

<?php if (WALLET_DEMO_RECHARGE): ?>
<dialog class="mq-dialog" id="recharge" aria-labelledby="rechargeTitle">
    <form action="<?= APP_URL ?>/actions/process_recharge.php" method="POST">
        <?= csrfField() ?>
        <h2 id="rechargeTitle">Recharger mon portefeuille</h2>
        <p class="mq-lead">Mode démonstration : le compte est crédité sans paiement réel.</p>
        <fieldset class="mq-field">
            <legend>Opérateur</legend>
            <div class="mq-radios">
                <label><input type="radio" name="methode" value="orange" checked> Orange Money</label>
                <label><input type="radio" name="methode" value="mtn"> MTN MoMo</label>
                <label><input type="radio" name="methode" value="wave"> Wave</label>
                <label><input type="radio" name="methode" value="moov"> Moov Money</label>
            </div>
        </fieldset>
        <div class="mq-field">
            <label for="montant">Montant</label>
            <div class="mq-suffix">
                <input type="number" name="montant" id="montant" placeholder="5000" min="<?= MONTANT_RECHARGE_MIN ?>" max="<?= MONTANT_RECHARGE_MAX ?>" step="1" required inputmode="numeric">
                <span>FCFA</span>
            </div>
            <p class="mq-help">Entre <?= formatMontant(MONTANT_RECHARGE_MIN) ?> et <?= formatMontant(MONTANT_RECHARGE_MAX) ?> FCFA.</p>
        </div>
        <div class="mq-dialog-acts">
            <button type="button" class="mq-btn is-outline" id="closeRecharge">Annuler</button>
            <button type="submit" class="mq-btn is-green">Recharger</button>
        </div>
    </form>
</dialog>
<script>
(function () {
    var d = document.getElementById('recharge');
    document.getElementById('openRecharge').addEventListener('click', function () { d.showModal(); });
    document.getElementById('closeRecharge').addEventListener('click', function () { d.close(); });
    function fromHash() { if (location.hash === '#recharger') { d.showModal(); history.replaceState(null, '', location.pathname); } }
    fromHash();
    window.addEventListener('hashchange', fromHash);
})();
</script>
<?php endif; ?>
</body>
</html>
