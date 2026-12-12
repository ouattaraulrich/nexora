<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$loc = getLocationData();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription — <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,500..900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/nexora.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/auth.css">
</head>
<body>
<div class="auth">
    <aside class="auth-brand">
        <a class="auth-logo" href="<?= APP_URL ?>/pages/index.php">
            <span class="auth-logo-mark" aria-hidden="true"><i class="bi bi-lightning-charge-fill"></i></span>
            <?= e(APP_NAME) ?>
        </a>
        <div class="auth-pitch">
            <h2>Rejoignez les pros et les clients de votre quartier.</h2>
            <p>Un seul compte pour réserver un service ou proposer le vôtre.</p>
            <ol class="auth-trail">
                <li><span><i class="bi bi-send-fill" aria-hidden="true"></i></span><div>Vous envoyez votre demande<small>au prestataire de votre choix</small></div></li>
                <li><span><i class="bi bi-shield-lock-fill" aria-hidden="true"></i></span><div>Votre paiement est bloqué<small>personne n'y touche pendant la mission</small></div></li>
                <li><span><i class="bi bi-cash-coin" aria-hidden="true"></i></span><div>Travail fini, le pro est payé<small>et vous pouvez laisser un avis</small></div></li>
            </ol>
        </div>
        <p class="auth-place mb-0"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i> Abidjan, Côte d'Ivoire</p>
    </aside>

    <main class="auth-main">
        <div class="auth-form auth-form-wide">
            <a class="auth-back" href="<?= APP_URL ?>/pages/index.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Retour à l'accueil</a>
            <h1 class="auth-title">Créer un compte</h1>
            <p class="auth-sub">Gratuit. Vous choisirez ensuite si vous êtes client ou prestataire.</p>

            <?= flashHtml() ?>

            <form action="../actions/register_action.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="prenom">Prénom</label>
                        <input type="text" name="prenom" id="prenom" class="form-control" placeholder="Awa" required autocomplete="given-name">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="nom">Nom</label>
                        <input type="text" name="nom" id="nom" class="form-control" placeholder="Koné" required autocomplete="family-name">
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-sm-7">
                        <label class="form-label" for="email">Adresse e-mail</label>
                        <div class="auth-field">
                            <i class="bi bi-envelope" aria-hidden="true"></i>
                            <input type="email" name="email" id="email" class="form-control" placeholder="vous@exemple.com" required autocomplete="email">
                        </div>
                    </div>
                    <div class="col-sm-5">
                        <label class="form-label" for="telephone">Téléphone</label>
                        <div class="auth-field">
                            <i class="bi bi-phone" aria-hidden="true"></i>
                            <input type="tel" name="telephone" id="telephone" class="form-control" placeholder="07 00 00 00 00" maxlength="15" required autocomplete="tel">
                        </div>
                    </div>
                </div>
                <p class="auth-hint">Votre numéro sert au contact WhatsApp avec vos clients ou prestataires.</p>

                <h2 class="auth-group-title"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i> Où habitez-vous&nbsp;?</h2>
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label" for="sReg">Région</label>
                        <select id="sReg" class="form-select"
                                onchange="cascade('sReg','sDep',deps,'id_region','id_departement','nom_departement')">
                            <option value="">Choisir</option>
                            <?php foreach ($loc['regions'] as $r): ?>
                                <option value="<?= $r['id_region'] ?>"><?= e($r['nom_region']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="sDep">Département</label>
                        <select id="sDep" class="form-select" disabled
                                onchange="cascade('sDep','sVil',villes,'id_departement','id_ville','nom_ville')">
                            <option value="">—</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="sVil">Ville</label>
                        <select id="sVil" class="form-select" disabled
                                onchange="cascade('sVil','sQua',quartiers,'id_ville','id_quartier','nom_quartier')">
                            <option value="">—</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="sQua">Quartier</label>
                        <select id="sQua" name="id_quartier" class="form-select" disabled required>
                            <option value="">—</option>
                        </select>
                    </div>
                </div>

                <h2 class="auth-group-title"><i class="bi bi-lock-fill" aria-hidden="true"></i> Sécurité</h2>
                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <label class="form-label" for="pwd">Mot de passe</label>
                        <div class="auth-field">
                            <input type="password" name="password" id="pwd" class="form-control has-toggle" style="padding-left:1rem"
                                   placeholder="8 caractères minimum" minlength="8" required autocomplete="new-password">
                            <button type="button" class="auth-eye" onclick="togglePwd()" aria-label="Afficher le mot de passe" aria-controls="pwd">
                                <i class="bi bi-eye" id="eyeIco" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="pwd2">Confirmation</label>
                        <input type="password" name="password_confirm" id="pwd2" class="form-control" placeholder="Le même mot de passe" required autocomplete="new-password">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary auth-submit">Créer mon compte <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            </form>

            <p class="auth-switch">Déjà un compte ? <a href="login.php">Se connecter</a></p>
        </div>
    </main>
</div>
<script>
const deps      = <?= json_encode($loc['departements']) ?>;
const villes    = <?= json_encode($loc['villes']) ?>;
const quartiers = <?= json_encode($loc['quartiers']) ?>;

function cascade(parentId, childId, data, matchKey, valKey, labelKey) {
    const pVal = document.getElementById(parentId).value;
    const ch   = document.getElementById(childId);
    ch.innerHTML = '<option value="">— sélectionner —</option>';
    ch.disabled  = !pVal;
    // Réinitialiser les sélects suivants
    const chain = ['sDep', 'sVil', 'sQua'];
    const idx   = chain.indexOf(childId);
    chain.slice(idx + 1).forEach(id => {
        const el = document.getElementById(id);
        el.innerHTML = '<option value="">—</option>';
        el.disabled  = true;
    });
    if (!pVal) return;
    data.filter(i => i[matchKey] == pVal).forEach(i => {
        const o = document.createElement('option');
        o.value = i[valKey]; o.textContent = i[labelKey];
        ch.appendChild(o);
    });
}

function togglePwd() {
    const p = document.getElementById('pwd'), i = document.getElementById('eyeIco');
    p.type      = p.type === 'password' ? 'text' : 'password';
    i.className = p.type === 'text'     ? 'bi bi-eye-slash' : 'bi bi-eye';
}
</script>
</body>
</html>
