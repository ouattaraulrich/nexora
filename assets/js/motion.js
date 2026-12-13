/* ==========================================================================
   Nexora : animations partagées (toutes les pages)
   - pièces 3D (.c3d), titres mot à mot, apparitions au défilement,
   - compteurs, inclinaison 3D au survol, boutons aimantés,
   - en-tête qui se cache au défilement, barre de progression.
   Respecte « réduire les animations » : rien ne bouge, tout reste visible.
   ========================================================================== */
(() => {
    'use strict';
    window.nxMotion = true;

    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

    /* --- 1. Pièces 3D : deux faces et une tranche de disques empilés ----- */
    function buildCoin(el) {
        if (el.dataset.built) return;
        el.dataset.built = '1';
        el.setAttribute('aria-hidden', 'true');
        const label = el.dataset.coin || 'F';
        const slices = 9;
        let html = '';
        for (let k = 0; k < slices; k++) html += `<i class="c3d-edge" style="--k:${(k / (slices - 1)).toFixed(3)}"></i>`;
        html += `<i class="c3d-face c3d-front">${label}</i><i class="c3d-face c3d-back">${label}</i>`;
        el.innerHTML = html;
    }
    function makeCoin(opts = {}) {
        const wrap = document.createElement('span');
        wrap.className = 'nx-float';
        wrap.setAttribute('aria-hidden', 'true');
        const coin = document.createElement('span');
        coin.className = 'c3d' + (opts.dark ? ' is-dark' : '');
        if (opts.size) coin.style.setProperty('--s', opts.size + 'px');
        if (opts.thick) coin.style.setProperty('--t', opts.thick + 'px');
        if (opts.spin) coin.style.setProperty('--spin', opts.spin + 's');
        wrap.append(coin);
        buildCoin(coin);
        return wrap;
    }
    // Décor ajouté sans toucher au HTML des pages
    $$('.ax-wallet').forEach(w => w.append(makeCoin({ size: 46, thick: 6 })));
    $$('.auth-brand').forEach(b => {
        b.append(makeCoin({ size: 64, thick: 8, spin: 6 }));
        b.append(makeCoin({ size: 40, thick: 6, dark: true, spin: 4.5 }));
        b.append(makeCoin({ size: 30, thick: 5, spin: 3.5 }));
    });
    $$('.c3d').forEach(buildCoin);

    /* --- 2. Titres découpés en mots --------------------------------------- */
    // Seuls les espaces ordinaires coupent : les espaces insécables restent.
    function splitWords(h) {
        if (h.classList.contains('is-split')) return;
        let i = 0;
        const walk = node => {
            Array.from(node.childNodes).forEach(n => {
                if (n.nodeType === Node.TEXT_NODE) {
                    const frag = document.createDocumentFragment();
                    n.textContent.split(/([ \t\n\r]+)/).forEach(part => {
                        if (!part) return;
                        if (/^[ \t\n\r]+$/.test(part)) { frag.append(' '); return; }
                        const w = document.createElement('span');
                        w.className = 'sw';
                        const inner = document.createElement('span');
                        inner.className = 'sw-i';
                        inner.style.setProperty('--i', i++);
                        inner.textContent = part;
                        w.append(inner);
                        frag.append(w);
                    });
                    n.replaceWith(frag);
                } else if (n.nodeType === Node.ELEMENT_NODE && n.tagName !== 'BR' && !n.classList.contains('sw')) {
                    walk(n);
                }
            });
        };
        walk(h);
        h.classList.add('is-split');
    }
    const splitTargets = $$('[data-split], .lp-h2, .ax-title, .auth-title, .auth-pitch h2');
    if (!reduce) splitTargets.forEach(splitWords);

    /* --- 3. Numérotation des listes animées en cascade ------------------- */
    $$('[data-stagger], .sv-grid, .ax-orders, .ax-reviews, .ax-tx, .ax-stats, .ax-strip, .ax-list, .ax-split-legend, .ax-table tbody')
        .forEach(list => Array.from(list.children).forEach((c, i) => c.style.setProperty('--i', Math.min(i, 14))));

    /* --- 4. Compteurs : les montants défilent jusqu'à leur valeur -------- */
    const fmt = n => Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    function countUp(el) {
        if (el.dataset.counted) return;
        el.dataset.counted = '1';
        const tn = Array.from(el.childNodes).find(n => n.nodeType === Node.TEXT_NODE && /\d/.test(n.textContent));
        if (!tn) return;
        const m = tn.textContent.match(/^([^\d]*?)(\d[\d ]*\d|\d)([\s\S]*)$/);
        if (!m || /^[,.]\d/.test(m[3])) return; // nombre décimal (note sur 5) : on n'y touche pas
        const target = parseInt(m[2].replace(/ /g, ''), 10);
        if (!target || target < 2) return;
        const dur = Math.min(1800, 700 + target / 50);
        const t0 = performance.now();
        const tick = t => {
            const p = Math.min(1, (t - t0) / dur);
            const eased = 1 - Math.pow(1 - p, 4);
            tn.textContent = m[1] + fmt(target * eased) + m[3];
            if (p < 1) requestAnimationFrame(tick);
        };
        tn.textContent = m[1] + '0' + m[3];
        requestAnimationFrame(tick);
    }
    const counters = $$('[data-count], .ax-strip-num, .ax-stat-num, .ax-wallet-amount, .nx-side-wallet strong, .ax-score-big, .ax-order-amount, .ax-tx-amount, .ax-facts-price');

    /* --- 5. Apparitions au défilement ------------------------------------ */
    const revealables = $$('[data-reveal], [data-stagger]').concat(splitTargets);
    if (reduce || !('IntersectionObserver' in window)) {
        revealables.forEach(el => el.classList.add('is-in'));
    } else {
        const io = new IntersectionObserver(entries => {
            entries.forEach(e => {
                if (!e.isIntersecting) return;
                e.target.classList.add('is-in');
                $$('[data-count]', e.target).forEach(countUp);
                io.unobserve(e.target);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
        revealables.forEach(el => io.observe(el));

        const co = new IntersectionObserver(entries => {
            entries.forEach(e => { if (e.isIntersecting) { countUp(e.target); co.unobserve(e.target); } });
        }, { threshold: 0.4 });
        counters.forEach(el => co.observe(el));
    }

    if (reduce) return; // la suite ne fait que bouger des choses

    /* --- 6. Inclinaison 3D au survol ------------------------------------- */
    function tilt(el, max, glare) {
        el.classList.add('nx-tilt');
        if (glare) el.classList.add('nx-glare');
        el.addEventListener('pointermove', e => {
            const r = el.getBoundingClientRect();
            const x = (e.clientX - r.left) / r.width - 0.5;
            const y = (e.clientY - r.top) / r.height - 0.5;
            el.style.setProperty('--ry', (x * max * 2).toFixed(2) + 'deg');
            el.style.setProperty('--rx', (-y * max * 2).toFixed(2) + 'deg');
            el.style.setProperty('--gx', ((x + 0.5) * 100).toFixed(1) + '%');
            el.style.setProperty('--gy', ((y + 0.5) * 100).toFixed(1) + '%');
            el.classList.add('is-tilting');
        });
        el.addEventListener('pointerleave', () => {
            el.style.setProperty('--rx', '0deg');
            el.style.setProperty('--ry', '0deg');
            el.classList.remove('is-tilting');
        });
    }
    if (finePointer) {
        $$('[data-tilt]').forEach(el => tilt(el, parseFloat(el.dataset.tilt) || 7, true));
        $$('.sv-grid .sv-card, .ax-review, a.ax-stat, .role-card').forEach(el => tilt(el, 4, true));
        // Ces deux blocs utilisent déjà ::after pour leur décor : pas de reflet
        $$('.ax-wallet, .ax-id').forEach(el => tilt(el, 4, false));
    }

    /* --- 7. Boutons aimantés --------------------------------------------- */
    if (finePointer) {
        $$('[data-magnetic]').forEach(b => {
            b.addEventListener('pointermove', e => {
                const r = b.getBoundingClientRect();
                b.style.translate = `${((e.clientX - r.left - r.width / 2) * 0.3).toFixed(1)}px ${((e.clientY - r.top - r.height / 2) * 0.4).toFixed(1)}px`;
            });
            b.addEventListener('pointerleave', () => { b.style.translate = ''; });
        });
    }

    /* --- 8. Scène 3D pilotée par la souris (hero) ------------------------ */
    $$('[data-scene]').forEach(scene => {
        const target = scene.querySelector('[data-scene-target]');
        let raf = 0, tx = 0, ty = 0, cx = 0, cy = 0;
        const loop = () => {
            cx += (tx - cx) * 0.08;
            cy += (ty - cy) * 0.08;
            if (target) {
                target.style.setProperty('--rx', (-cy * 10).toFixed(2) + 'deg');
                target.style.setProperty('--ry', (cx * 14).toFixed(2) + 'deg');
            }
            scene.style.setProperty('--mx', ((cx + 0.5) * 100).toFixed(1) + '%');
            scene.style.setProperty('--my', ((cy + 0.5) * 100).toFixed(1) + '%');
            raf = Math.abs(tx - cx) + Math.abs(ty - cy) > 0.001 ? requestAnimationFrame(loop) : 0;
        };
        if (!finePointer) return;
        scene.addEventListener('pointermove', e => {
            const r = scene.getBoundingClientRect();
            tx = (e.clientX - r.left) / r.width - 0.5;
            ty = (e.clientY - r.top) / r.height - 0.5;
            if (!raf) raf = requestAnimationFrame(loop);
        });
        scene.addEventListener('pointerleave', () => { tx = 0; ty = 0; if (!raf) raf = requestAnimationFrame(loop); });
    });

    /* --- 9. Défilement : progression, en-tête, parallaxe ----------------- */
    const bar = document.querySelector('.nx-progress');
    const nav = document.querySelector('.lp-nav');
    const parallax = $$('[data-parallax]');
    let lastY = window.scrollY, ticking = false;
    function onScroll() {
        const y = window.scrollY;
        if (bar) {
            const max = document.documentElement.scrollHeight - window.innerHeight;
            bar.style.setProperty('--p', max > 0 ? (y / max).toFixed(4) : 0);
        }
        if (nav) {
            nav.classList.toggle('is-scrolled', y > 8);
            // Se cache en descendant, revient dès qu'on remonte
            nav.classList.toggle('is-hidden', y > 400 && y > lastY && !nav.contains(document.activeElement));
        }
        parallax.forEach(el => {
            const r = el.getBoundingClientRect();
            const speed = parseFloat(el.dataset.parallax) || 0.15;
            const offset = (r.top + r.height / 2 - window.innerHeight / 2) * -speed;
            el.style.translate = `0 ${offset.toFixed(1)}px`;
        });
        lastY = y;
        ticking = false;
    }
    window.addEventListener('scroll', () => {
        if (!ticking) { ticking = true; requestAnimationFrame(onScroll); }
    }, { passive: true });
    onScroll();
})();
