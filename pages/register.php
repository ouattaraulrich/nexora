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
<?php require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body class="mq-auth-body">
<div class="mq-auth">
    <main class="mq-auth-main">
        <div class="mq-auth-box is-wide">
            <a href="<?= APP_URL ?>/pages/index.php" class="mq-auth-back">Retour à l'accueil</a>
            <div>
                <h1>Créer un compte</h1>
                <p class="mq-auth-lead">Gratuit. Vous choisirez ensuite si vous êtes client ou prestataire.</p>
            </div>
            <?= flashHtml() ?>
            <form action="../actions/register_action.php" method="POST" class="mq-auth-form">
                <?= csrfField() ?>
                <div class="mq-auth-row">
                    <div class="mq-field"><label for="prenom">Prénom</label><input type="text" name="prenom" id="prenom" placeholder="Awa" required autocomplete="given-name"></div>
                    <div class="mq-field"><label for="nom">Nom</label><input type="text" name="nom" id="nom" placeholder="Koné" required autocomplete="family-name"></div>
                </div>
                <div class="mq-auth-row">
                    <div class="mq-field"><label for="email">Adresse e-mail</label><input type="email" name="email" id="email" placeholder="nom@exemple.com" required autocomplete="email"></div>
                    <div class="mq-field">
                        <label for="telephone">Téléphone</label>
                        <input type="tel" name="telephone" id="telephone" placeholder="07 00 00 00 00" maxlength="15" required autocomplete="tel" aria-describedby="telHelp">
                    </div>
                </div>
                <p class="mq-help" id="telHelp">Votre numéro sert au contact WhatsApp avec vos clients ou prestataires.</p>

                <fieldset class="mq-auth-group">
                    <legend>Où habitez-vous ?</legend>
                    <div class="mq-auth-row">
                        <div class="mq-field">
                            <label for="sReg">Région</label>
                            <select id="sReg" onchange="cascade('sReg','sDep',deps,'id_region','id_departement','nom_departement')">
                                <option value="">Choisir</option>
                                <?php foreach ($loc['regions'] as $r): ?>
                                    <option value="<?= $r['id_region'] ?>"><?= e($r['nom_region']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mq-field">
                            <label for="sDep">Département</label>
                            <select id="sDep" disabled onchange="cascade('sDep','sVil',villes,'id_departement','id_ville','nom_ville')"><option value="">Choisir</option></select>
                        </div>
                    </div>
                    <div class="mq-auth-row">
                        <div class="mq-field">
                            <label for="sVil">Ville</label>
                            <select id="sVil" disabled onchange="cascade('sVil','sQua',quartiers,'id_ville','id_quartier','nom_quartier')"><option value="">Choisir</option></select>
                        </div>
                        <div class="mq-field">
                            <label for="sQua">Quartier</label>
                            <select id="sQua" name="id_quartier" disabled required><option value="">Choisir</option></select>
                        </div>
                    </div>
                </fieldset>

                <div class="mq-auth-row">
                    <div class="mq-field"><label for="pwd">Mot de passe</label><input type="password" name="password" id="pwd" placeholder="8 caractères minimum" minlength="8" required autocomplete="new-password"></div>
                    <div class="mq-field"><label for="pwd2">Confirmation</label><input type="password" name="password_confirm" id="pwd2" placeholder="Le même mot de passe" required autocomplete="new-password"></div>
                </div>

                <button type="submit" class="mq-btn is-green mq-auth-submit">Créer mon compte</button>
            </form>
            <p class="mq-auth-switch">Déjà un compte ? <a href="login.php">Se connecter</a></p>
        </div>
    </main>
    <?= mqAuthAside('Le bon pro, près de chez vous.', 'Un seul compte pour réserver un service ou proposer le vôtre.') ?>
</div>
<script>
const deps      = <?= json_encode($loc['departements']) ?>;
const villes    = <?= json_encode($loc['villes']) ?>;
const quartiers = <?= json_encode($loc['quartiers']) ?>;

function cascade(parentId, childId, data, matchKey, valKey, labelKey) {
    const pVal = document.getElementById(parentId).value;
    const ch   = document.getElementById(childId);
    ch.innerHTML = '<option value="">Choisir</option>';
    ch.disabled  = !pVal;
    const chain = ['sDep', 'sVil', 'sQua'];
    chain.slice(chain.indexOf(childId) + 1).forEach(id => {
        const el = document.getElementById(id);
        el.innerHTML = '<option value="">Choisir</option>';
        el.disabled  = true;
    });
    if (!pVal) return;
    data.filter(i => i[matchKey] == pVal).forEach(i => ch.add(new Option(i[labelKey], i[valKey])));
}
</script>
</body>
</html>
