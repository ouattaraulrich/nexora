<?php
/**
 * Formulaire de prestation, partagé par create_prestation.php et edit_prestation.php.
 * Attend : $categories, $services, $svcByCat, $user, et
 *   $form = ['action' => url, 'submit' => libellé, 'p' => prestation existante ou []].
 */
$p      = $form['p'] ?? [];
$catSel = (int)($p['id_categorie'] ?? 0);
$svcSel = (int)($p['id_service'] ?? 0);
$actif  = !isset($p['est_active']) || (int)$p['est_active'] === 1;
$icons  = [];
foreach ($categories as $c) { $icons[(int)$c['id_categorie']] = $c['icone_categorie'] ?: 'bi-tag'; }
?>
<div class="row g-4 align-items-start">
    <div class="col-lg-7">
        <form action="<?= e($form['action']) ?>" method="POST" class="ax-panel ax-form" id="prestaForm">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <?php if (!empty($p['id_prestation'])): ?>
                <input type="hidden" name="prestation_id" value="<?= (int)$p['id_prestation'] ?>">
            <?php endif; ?>

            <div class="ax-step">
                <span class="ax-step-n" aria-hidden="true">1</span>
                <div>
                    <h2>Quel service proposez-vous&nbsp;?</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="selCat">Catégorie</label>
                            <select name="id_categorie" id="selCat" class="form-select" required>
                                <option value="">Choisir</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= (int)$c['id_categorie'] ?>" <?= $catSel === (int)$c['id_categorie'] ? 'selected' : '' ?>><?= e($c['nom_categorie']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="selSvc">Type de service</label>
                            <select name="id_service" id="selSvc" class="form-select" required <?= $catSel ? '' : 'disabled' ?>>
                                <?php if (!$catSel): ?>
                                    <option value="">D'abord la catégorie</option>
                                <?php else: ?>
                                    <?php foreach ($svcByCat[$catSel] ?? [] as $sv): ?>
                                        <option value="<?= (int)$sv['id_service'] ?>" <?= $svcSel === (int)$sv['id_service'] ? 'selected' : '' ?>><?= e($sv['nom_service']) ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ax-step">
                <span class="ax-step-n" aria-hidden="true">2</span>
                <div>
                    <h2>Décrivez votre offre</h2>
                    <div class="mb-3">
                        <label class="form-label" for="titre">Titre</label>
                        <input type="text" name="titre_prestation" id="titre" class="form-control" maxlength="150" required
                               placeholder="Ex. : Réparation de fuites et pose de robinets" value="<?= e($p['titre_prestation'] ?? '') ?>">
                    </div>
                    <div>
                        <label class="form-label" for="desc">Description</label>
                        <textarea name="description_prestation" id="desc" class="form-control" maxlength="5000"
                                  placeholder="Ce que vous faites, votre expérience, ce qui est compris dans le prix, la zone où vous vous déplacez…"><?= e($p['description_prestation'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <div class="ax-step">
                <span class="ax-step-n" aria-hidden="true">3</span>
                <div>
                    <h2>Prix et mise en ligne</h2>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label class="form-label" for="prix">Prix</label>
                            <div class="ax-price">
                                <input type="number" name="prix_prestation" id="prix" class="form-control" min="0" max="<?= (int)PRIX_MAX ?>" step="500" inputmode="numeric"
                                       placeholder="Sur devis" value="<?= isset($p['prix_prestation']) ? (int)$p['prix_prestation'] : '' ?>">
                                <span>FCFA</span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="ax-switch form-check form-switch m-0" for="estActive">
                                <span><strong>En ligne</strong><span>Visible dans le catalogue</span></span>
                                <input class="form-check-input" type="checkbox" role="switch" name="est_active" id="estActive" value="1" <?= $actif ? 'checked' : '' ?>>
                            </label>
                        </div>
                    </div>
                    <p class="ax-hint mb-0">Laissé vide, le prix est « sur devis » : les clients vous contactent avant de commander.</p>
                </div>
            </div>

            <div class="ax-form-foot">
                <a href="<?= APP_URL ?>/pages/services.php" class="ax-link">Annuler</a>
                <button type="submit" class="btn btn-primary ax-btn"><?= e($form['submit']) ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            </div>
        </form>
    </div>

    <!-- Aperçu en direct : la carte telle que les clients la verront -->
    <aside class="col-lg-5 ax-preview" aria-label="Aperçu">
        <p class="ax-preview-label"><i class="bi bi-eye" aria-hidden="true"></i> Aperçu dans le catalogue</p>
        <div class="ax-preview-stage">
            <article class="sv-card" id="pv">
                <div class="sv-card-top">
                    <span class="sv-ico" aria-hidden="true"><i class="bi <?= e($icons[$catSel] ?? 'bi-tag') ?>" id="pvIco"></i></span>
                    <div class="sv-cat"><span id="pvCat">Catégorie</span><small id="pvSvc">Type de service</small></div>
                    <span class="badge text-bg-secondary sv-off" id="pvOff" hidden>Hors ligne</span>
                </div>
                <h2 id="pvTitle">Le titre de votre offre</h2>
                <p class="sv-desc" id="pvDesc">Votre description apparaîtra ici.</p>
                <div class="sv-who">
                    <span class="d-inline-flex align-items-center gap-2">
                        <span class="sv-av" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string)$user['prenom_utilisateur'], 0, 1))) ?></span>
                        <?= e($user['prenom_utilisateur']) ?>
                    </span>
                </div>
                <div class="sv-foot">
                    <div class="sv-price is-quote" id="pvPrice">Prix sur devis</div>
                    <span class="btn btn-primary" aria-hidden="true"><i class="bi bi-bag-check me-1"></i> Commander</span>
                </div>
            </article>
            <p class="ax-preview-note"><i class="bi bi-shield-lock-fill" aria-hidden="true"></i> Quand un client paie votre offre, l'argent reste en séquestre : il vous est versé dès que vous marquez la mission terminée.</p>
        </div>
    </aside>
</div>

<script>
(function () {
    const svcByCat = <?= json_encode($svcByCat) ?>;
    const icons = <?= json_encode($icons) ?>;
    const $ = (id) => document.getElementById(id);
    const cat = $('selCat'), svc = $('selSvc'), titre = $('titre'), desc = $('desc'), prix = $('prix'), actif = $('estActive');
    const fmt = (n) => new Intl.NumberFormat('fr-FR').format(n).replace(/[\u202f\u00a0]/g, ' ');

    function fillServices() {
        const items = svcByCat[cat.value] || [];
        svc.innerHTML = '';
        if (!cat.value) {
            svc.add(new Option("D'abord la catégorie", ''));
            svc.disabled = true;
        } else {
            svc.add(new Option('Choisir', ''));
            items.forEach(s => svc.add(new Option(s.nom_service, s.id_service)));
            svc.disabled = false;
        }
        render();
    }

    function render() {
        const c = cat.options[cat.selectedIndex];
        const s = svc.options[svc.selectedIndex];
        $('pvCat').textContent = cat.value ? c.text : 'Catégorie';
        $('pvSvc').textContent = svc.value ? s.text : 'Type de service';
        $('pvIco').className = 'bi ' + (icons[cat.value] || 'bi-tag');
        $('pvTitle').textContent = titre.value.trim() || 'Le titre de votre offre';
        const d = desc.value.trim();
        $('pvDesc').textContent = d ? (d.length > 140 ? d.slice(0, 140) + '…' : d) : 'Votre description apparaîtra ici.';
        const p = parseInt(prix.value, 10);
        $('pvPrice').innerHTML = p > 0 ? fmt(p) + ' <small>FCFA</small>' : 'Prix sur devis';
        $('pvPrice').classList.toggle('is-quote', !(p > 0));
        $('pvOff').hidden = actif.checked;
        $('pv').classList.toggle('is-off', !actif.checked);
    }

    cat.addEventListener('change', fillServices);
    [svc, titre, desc, prix, actif].forEach(el => el.addEventListener('input', render));
    svc.addEventListener('change', render);
    actif.addEventListener('change', render);
    render();
})();
</script>
