<?php
/**
 * Formulaire de prestation, partagé par create_prestation.php et edit_prestation.php.
 * Attend : $db, $categories, $services, $svcByCat, $user, et
 *   $form = ['action' => url, 'submit' => libellé, 'p' => prestation existante ou []].
 */
$p      = $form['p'] ?? [];
$catSel = (int)($p['id_categorie'] ?? 0);
$svcSel = (int)($p['id_service'] ?? 0);
$actif  = !isset($p['est_active']) || (int)$p['est_active'] === 1;

// Quartier du prestataire et note de l'offre, pour l'aperçu
$stmt = $db->prepare("SELECT q.nom_quartier FROM Utilisateur u LEFT JOIN Quartier q ON q.id_quartier = u.id_quartier WHERE u.id_utilisateur = ?");
$stmt->execute([$user['id_utilisateur']]);
$pvWho = shortName($user['prenom_utilisateur'], $user['nom_utilisateur']);
if ($q = $stmt->fetchColumn()) { $pvWho .= ', ' . $q; }
$pvNote = 'Nouveau';
if (!empty($p['id_prestation'])) {
    $stmt = $db->prepare("SELECT ROUND(AVG(a.note),1) FROM Avis a JOIN cibler ci ON ci.id_commande = a.id_commande WHERE ci.id_prestation = ?");
    $stmt->execute([(int)$p['id_prestation']]);
    if ($m = $stmt->fetchColumn()) { $pvNote = str_replace('.', ',', rtrim(rtrim((string)$m, '0'), '.')) . ' sur 5'; }
}
?>
<div class="mq-po">
    <form action="<?= e($form['action']) ?>" method="POST" class="mq-po-form" id="prestaForm">
        <?= csrfField() ?>
        <?php if (!empty($p['id_prestation'])): ?>
            <input type="hidden" name="prestation_id" value="<?= (int)$p['id_prestation'] ?>">
        <?php endif; ?>
        <?php if ($actif): ?><input type="hidden" name="est_active" value="1"><?php endif; ?>

        <fieldset class="mq-po-set is-row">
            <legend>1. Quel service proposez-vous ?</legend>
            <div class="mq-field">
                <label for="selCat">Catégorie</label>
                <select name="id_categorie" id="selCat" required>
                    <option value="">Choisir</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id_categorie'] ?>" <?= $catSel === (int)$c['id_categorie'] ? 'selected' : '' ?>><?= e($c['nom_categorie']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mq-field">
                <label for="selSvc">Type de service</label>
                <select name="id_service" id="selSvc" required <?= $catSel ? '' : 'disabled' ?>>
                    <?php if (!$catSel): ?>
                        <option value="">D'abord la catégorie</option>
                    <?php else: ?>
                        <?php foreach ($svcByCat[$catSel] ?? [] as $sv): ?>
                            <option value="<?= (int)$sv['id_service'] ?>" <?= $svcSel === (int)$sv['id_service'] ? 'selected' : '' ?>><?= e($sv['nom_service']) ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
        </fieldset>

        <fieldset class="mq-po-set">
            <legend>2. Décrivez votre offre</legend>
            <div class="mq-field">
                <label for="titre">Titre</label>
                <input type="text" name="titre_prestation" id="titre" maxlength="150" required
                       placeholder="Ex. : Réparation de fuites et pose de robinets" value="<?= e($p['titre_prestation'] ?? '') ?>">
            </div>
            <div class="mq-field">
                <label for="desc">Description</label>
                <textarea name="description_prestation" id="desc" rows="3" maxlength="5000"
                          placeholder="Ce que vous faites, votre expérience, ce qui est compris dans le prix, la zone où vous vous déplacez…"><?= e($p['description_prestation'] ?? '') ?></textarea>
            </div>
        </fieldset>

        <fieldset class="mq-po-set is-price">
            <legend>3. Prix et mise en ligne</legend>
            <label for="prix">Prix</label>
            <div class="mq-suffix">
                <input type="number" name="prix_prestation" id="prix" min="0" max="<?= (int)PRIX_MAX ?>" step="500" inputmode="numeric"
                       placeholder="Sur devis" value="<?= isset($p['prix_prestation']) && (int)$p['prix_prestation'] > 0 ? (int)$p['prix_prestation'] : '' ?>">
                <span>FCFA</span>
            </div>
            <p class="mq-help">Laissé vide, le prix est « sur devis » : les clients vous contactent avant de commander.</p>
        </fieldset>

        <button type="submit" class="mq-btn is-green mq-po-submit"><?= e($form['submit']) ?></button>
    </form>

    <div class="mq-po-preview">
        <span>Aperçu dans le catalogue</span>
        <div class="mq-po-stage">
            <article class="mq-card" aria-label="Aperçu de la carte">
                <div class="mq-card-top">
                    <span class="mq-tagpill" id="pvCat">Catégorie</span>
                    <span class="mq-card-rate"><?= e($pvNote) ?></span>
                </div>
                <div>
                    <h2 id="pvTitle">Le titre de votre offre</h2>
                    <p><?= e($pvWho) ?></p>
                </div>
                <div class="mq-card-foot">
                    <span class="mq-card-price" id="pvPrice">Sur devis</span>
                    <span class="mq-btn is-green is-buy" aria-hidden="true">Commander</span>
                </div>
            </article>
        </div>
    </div>
</div>

<script>
(function () {
    const svcByCat = <?= json_encode($svcByCat) ?>;
    const $ = (id) => document.getElementById(id);
    const cat = $('selCat'), svc = $('selSvc'), titre = $('titre'), prix = $('prix');
    const fmt = (n) => new Intl.NumberFormat('fr-FR').format(n).replace(/[  ]/g, ' ');

    function fillServices() {
        svc.innerHTML = '';
        if (!cat.value) {
            svc.add(new Option("D'abord la catégorie", ''));
            svc.disabled = true;
        } else {
            svc.add(new Option('Choisir', ''));
            (svcByCat[cat.value] || []).forEach(s => svc.add(new Option(s.nom_service, s.id_service)));
            svc.disabled = false;
        }
        render();
    }

    function render() {
        const parts = [];
        if (cat.value) parts.push(cat.options[cat.selectedIndex].text);
        if (svc.value) parts.push(svc.options[svc.selectedIndex].text);
        $('pvCat').textContent = parts.length ? parts.join(', ') : 'Catégorie';
        $('pvTitle').textContent = titre.value.trim() || 'Le titre de votre offre';
        const p = parseInt(prix.value, 10);
        $('pvPrice').innerHTML = p > 0 ? fmt(p) + ' <small>FCFA</small>' : 'Sur devis';
    }

    cat.addEventListener('change', fillServices);
    svc.addEventListener('change', render);
    [titre, prix].forEach(el => el.addEventListener('input', render));
    render();
})();
</script>
