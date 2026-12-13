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
<?php $extraCss = ['app.css']; require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<main class="container ax-main ax-narrow">
    <?= flashHtml() ?>

    <header class="ax-head">
        <div>
            <h1 class="ax-title">Mon portefeuille</h1>
            <p class="ax-sub">Votre argent sur <?= e(APP_NAME) ?> : il sert à payer vos commandes, et reçoit vos gains de mission.</p>
        </div>
    </header>

    <div class="row g-3 mb-4">
        <div class="col-md-7">
            <div class="ax-wallet">
                <div class="ax-wallet-top">
                    <span>Solde disponible</span>
                    <i class="bi bi-wallet2" aria-hidden="true"></i>
                </div>
                <div class="ax-wallet-amount"><?= formatMontant($solde) ?><small>FCFA</small></div>
                <div class="ax-wallet-foot">
                    <?php if (WALLET_DEMO_RECHARGE): ?>
                        <button type="button" class="ax-wallet-btn" data-bs-toggle="modal" data-bs-target="#modalRecharge">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i> Recharger
                        </button>
                    <?php else: ?>
                        <span class="ax-wallet-note">La recharge sera bientôt disponible.</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="ax-stats" style="grid-template-columns: 1fr;">
                <div class="ax-stat">
                    <div class="ax-stat-top">Entrées <span class="ax-stat-ico is-done"><i class="bi bi-arrow-down-left" aria-hidden="true"></i></span></div>
                    <div class="ax-stat-num">+<?= formatMontant($totalIn) ?><small> FCFA</small></div>
                </div>
                <div class="ax-stat">
                    <div class="ax-stat-top">Sorties <span class="ax-stat-ico is-wait"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></span></div>
                    <div class="ax-stat-num">−<?= formatMontant($totalOut) ?><small> FCFA</small></div>
                </div>
            </div>
        </div>
    </div>

    <section class="ax-panel">
        <div class="ax-panel-head">
            <h2 class="ax-panel-title"><i class="bi bi-arrow-left-right" aria-hidden="true"></i> Mouvements</h2>
            <span class="ax-count"><?= count($transactions) ?> opération<?= count($transactions) > 1 ? 's' : '' ?></span>
        </div>

        <?php if (empty($transactions)): ?>
            <div class="ax-empty">
                <div class="ax-empty-ico" aria-hidden="true"><i class="bi bi-wallet2"></i></div>
                <h3>Aucun mouvement pour l'instant</h3>
                <p>Rechargez votre portefeuille pour payer votre première commande.</p>
            </div>
        <?php else: ?>
            <ul class="ax-tx">
                <?php $jourPrec = null; foreach ($transactions as $t):
                    $jour = $jourLabel($t['date_transaction']);
                    [$cls, $icon, $label] = match ($t['type_transaction']) {
                        'gain'          => ['is-in',   'bi-cash-coin',               'Gain de mission'],
                        'sequestre'     => ['is-lock', 'bi-shield-lock-fill',        'Paiement bloqué'],
                        'remboursement' => ['is-back', 'bi-arrow-counterclockwise',  'Remboursement'],
                        default         => ['is-top',  'bi-plus-lg',                 'Recharge'],
                    };
                    $plus = $t['montant'] > 0;
                ?>
                    <?php if ($jour !== $jourPrec): $jourPrec = $jour; ?>
                        <li class="ax-tx-day" style="display:block"><?= e($jour) ?></li>
                    <?php endif; ?>
                    <li>
                        <span class="ax-tx-ico <?= $cls ?>" aria-hidden="true"><i class="bi <?= $icon ?>"></i></span>
                        <div class="min-w-0">
                            <div class="ax-tx-desc"><?= e($t['description']) ?></div>
                            <div class="ax-tx-meta"><?= $label ?>, à <?= date('H:i', strtotime($t['date_transaction'])) ?></div>
                        </div>
                        <div class="ax-tx-amount <?= $plus ? 'is-plus' : 'is-minus' ?>">
                            <?= ($plus ? '+' : '−') . formatMontant(abs((float)$t['montant'])) ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</main>

<?php if (WALLET_DEMO_RECHARGE): ?>
<div class="modal fade" id="modalRecharge" tabindex="-1" aria-labelledby="rechargeTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= APP_URL ?>/actions/process_recharge.php" method="POST" class="modal-content ax-form">
            <?= csrfField() ?>
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h2 class="ax-panel-title mb-1" id="rechargeTitle" style="font-size:1.35rem">Recharger mon portefeuille</h2>
                        <p class="text-muted mb-0">Choisissez l'opérateur, puis le montant.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>

                <div class="alert alert-warning small py-2 d-flex gap-2 align-items-center">
                    <i class="bi bi-cone-striped" aria-hidden="true"></i> Mode démonstration : le compte est crédité sans paiement réel.
                </div>

                <fieldset class="mb-4">
                    <legend class="form-label">Opérateur</legend>
                    <div class="ax-ops">
                        <label class="ax-op"><input type="radio" name="methode" value="orange" checked><span class="ax-op-mark" style="background:#ff7900;color:#fff">OM</span> Orange Money</label>
                        <label class="ax-op"><input type="radio" name="methode" value="mtn"><span class="ax-op-mark" style="background:#ffcc00;color:#1a1a1a">MTN</span> MTN MoMo</label>
                        <label class="ax-op"><input type="radio" name="methode" value="wave"><span class="ax-op-mark" style="background:#1dc8ff;color:#06223a">W</span> Wave</label>
                        <label class="ax-op"><input type="radio" name="methode" value="moov"><span class="ax-op-mark" style="background:#0b5cad;color:#fff">M</span> Moov Money</label>
                    </div>
                </fieldset>

                <div class="mb-4">
                    <label class="form-label" for="montant">Montant</label>
                    <div class="ax-amount-field">
                        <input type="number" name="montant" id="montant" class="form-control" placeholder="5000"
                               min="<?= MONTANT_RECHARGE_MIN ?>" max="<?= MONTANT_RECHARGE_MAX ?>" step="1" required inputmode="numeric">
                        <span>FCFA</span>
                    </div>
                    <div class="ax-quick" aria-label="Montants rapides">
                        <?php foreach ([2000, 5000, 10000, 25000] as $q): ?>
                            <button type="button" data-amount="<?= $q ?>"><?= formatMontant($q) ?></button>
                        <?php endforeach; ?>
                    </div>
                    <p class="ax-hint">Entre <?= formatMontant(MONTANT_RECHARGE_MIN) ?> et <?= formatMontant(MONTANT_RECHARGE_MAX) ?> FCFA.</p>
                </div>

                <button type="submit" class="btn btn-primary w-100 ax-btn ax-btn-lg justify-content-center">Recharger mon portefeuille</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Arrivée depuis le bouton « Recharger » de la navigation : on ouvre directement la fenêtre
const modalRecharge = document.getElementById('modalRecharge');
if (modalRecharge && location.hash === '#recharger') {
    bootstrap.Modal.getOrCreateInstance(modalRecharge).show();
    history.replaceState(null, '', location.pathname + location.search);
}
document.querySelectorAll('.ax-quick button').forEach(b => b.addEventListener('click', () => {
    const input = document.getElementById('montant');
    input.value = b.dataset.amount;
    input.focus();
}));
</script>
</body>
</html>
