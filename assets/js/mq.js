/*
 * Mouvement de l'interface Nexora (maquette).
 * Tout est désactivé si le système demande moins d'animations.
 */
(function () {
    'use strict';
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var root = document.documentElement;
    if (reduce) { return; }
    root.classList.add('mq-anim');

    var fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    /* Titres : les mots montent un par un */
    function split(el) {
        if (el.dataset.split) { return; }
        el.dataset.split = '1';
        var i = 0;
        (function walk(node) {
            Array.prototype.slice.call(node.childNodes).forEach(function (n) {
                if (n.nodeType === 3) {
                    var frag = document.createDocumentFragment();
                    n.textContent.split(/(\s+)/).forEach(function (part) {
                        if (!part) { return; }
                        if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(part)); return; }
                        var w = document.createElement('span');
                        w.className = 'mq-w';
                        var inner = document.createElement('span');
                        inner.textContent = part;
                        inner.style.setProperty('--i', i++);
                        w.appendChild(inner);
                        frag.appendChild(w);
                    });
                    n.parentNode.replaceChild(frag, n);
                } else if (n.nodeType === 1 && !/^(SMALL|SVG)$/i.test(n.tagName)) {
                    walk(n);
                }
            });
        })(el);
    }
    document.querySelectorAll('.mq-lp-hero h1, .mq-h1, .mq-auth-box h1, .mq-lp-h2, .mq-lp-cta h2, .mq-auth-pitch h2')
        .forEach(split);

    /* Cascade : chaque enfant reçoit son rang */
    var lists = '.mq-main, .mq-strip, .mq-orders, .mq-cards, .mq-offers, .mq-moves, .mq-revs, .mq-pend, .mq-table tbody,' +
        ' .mq-pf-list, .mq-po-form, .mq-auth-form, .mq-auth-box, .mq-ctags, .mq-svcs, .mq-nav, .mq-tabs, .mq-auth-pitch ol,' +
        ' .mq-lp-hero-text, .mq-lp-checks, .mq-flows, .mq-score ul, .mq-steps ul, .mq-stars, .mq-cats, .mq-adm-cols, .mq-pf-cols, .mq-wal-top';
    document.querySelectorAll(lists).forEach(function (list) {
        Array.prototype.forEach.call(list.children, function (c, k) { c.style.setProperty('--n', Math.min(k, 14)); });
    });

    /* Apparition au défilement */
    var revealSel = [
        '.mq-lp-split-head', '.mq-lp-cats li', '.mq-lp-steps li', '.mq-lp-pro-text', '.mq-lp-pro-stage',
        '.mq-lp-faq details', '.mq-lp-cta', '.mq-lp-foot .mq-lp-wrap', '.mq-gd-steps li',
        '.mq-lp-escrow .mq-lp-h2', '.mq-lp-sub', '.mq-lp-ribbons > div'
    ].join(',');
    var toReveal = document.querySelectorAll(revealSel);
    toReveal.forEach(function (el) {
        el.classList.add('mq-rv');
        var sibs = el.parentNode ? Array.prototype.indexOf.call(el.parentNode.children, el) : 0;
        el.style.setProperty('--rv', Math.min(sibs, 8));
    });
    var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
        entries.forEach(function (e) {
            if (e.isIntersecting) {
                e.target.classList.add('mq-on');
                if (e.target.dataset.count !== undefined) { count(e.target); }
                io.unobserve(e.target);
            }
        });
    }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' }) : null;
    if (io) {
        toReveal.forEach(function (el) { io.observe(el); });
        document.querySelectorAll('.mq-lp-h2, .mq-lp-cta h2').forEach(function (el) { io.observe(el); });
    } else {
        toReveal.forEach(function (el) { el.classList.add('mq-on'); });
    }

    /* Chiffres qui comptent */
    function fmt(n, dec) {
        var s = n.toFixed(dec).split('.');
        s[0] = s[0].replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        return s.join(',');
    }
    function count(el) {
        var node = el.firstChild;
        if (!node || node.nodeType !== 3) { return; }
        var raw = node.textContent;
        var m = raw.match(/^(\s*[+-]?)([\d\s  ]+)(,(\d+))?(.*)$/);
        if (!m) { return; }
        var target = parseFloat(m[2].replace(/[\s  ]/g, '') + (m[4] ? '.' + m[4] : ''));
        if (!isFinite(target) || target === 0) { return; }
        var dec = m[4] ? m[4].length : 0, t0 = null, dur = 1100;
        function step(t) {
            if (t0 === null) { t0 = t; }
            var p = Math.min(1, (t - t0) / dur);
            var eased = 1 - Math.pow(1 - p, 4);
            node.textContent = m[1] + fmt(target * eased, dec) + m[5];
            if (p < 1) { requestAnimationFrame(step); } else { node.textContent = raw; }
        }
        node.textContent = m[1] + fmt(0, dec) + m[5];
        requestAnimationFrame(step);
    }
    document.querySelectorAll('.mq-strip strong, .mq-balance-sum strong, .mq-score-big, .mq-wallet-sum strong, .mq-top-sum, .mq-flows strong, .mq-lp-pro-wallet strong')
        .forEach(function (el) {
            el.dataset.count = '';
            if (io) { io.observe(el); } else { count(el); }
        });

    /* Bandeaux défilants : le texte est doublé pour une boucle continue */
    document.querySelectorAll('.mq-lp-ribbons > div').forEach(function (r, k) {
        var html = r.innerHTML.trim();
        r.innerHTML = '<span class="mq-marq' + (k % 2 ? ' is-rev' : '') + '"><span>' + html + '&nbsp;✱&nbsp;</span><span aria-hidden="true">' + html + '&nbsp;✱&nbsp;</span></span>';
    });

    /* Barre de lecture sur les pages publiques */
    if (document.body.classList.contains('mq-lp')) {
        var bar = document.createElement('div');
        bar.className = 'mq-progress';
        document.body.appendChild(bar);
        var floor = document.querySelector('.mq-lp-hero');
        var ticking = false;
        window.addEventListener('scroll', function () {
            if (ticking) { return; }
            ticking = true;
            requestAnimationFrame(function () {
                var h = document.documentElement.scrollHeight - innerHeight;
                bar.style.transform = 'scaleX(' + (h > 0 ? scrollY / h : 0) + ')';
                if (floor) { floor.style.setProperty('--sy', Math.min(scrollY, 900) + 'px'); }
                ticking = false;
            });
        }, { passive: true });
    }

    /* Inclinaison des cartes sous la souris */
    if (fine) {
        document.querySelectorAll('.mq-card, .mq-offer, .mq-lp-tilt, .mq-lp-pro-card, .mq-balance, .mq-id, .mq-score, .mq-ticket')
            .forEach(function (el) {
                el.classList.add('mq-tilt');
                el.addEventListener('pointermove', function (e) {
                    var r = el.getBoundingClientRect();
                    var x = (e.clientX - r.left) / r.width - 0.5, y = (e.clientY - r.top) / r.height - 0.5;
                    el.style.setProperty('--ry', (x * 10).toFixed(2) + 'deg');
                    el.style.setProperty('--rx', (-y * 8).toFixed(2) + 'deg');
                    el.style.setProperty('--mx', ((x + 0.5) * 100).toFixed(1) + '%');
                    el.style.setProperty('--my', ((y + 0.5) * 100).toFixed(1) + '%');
                });
                el.addEventListener('pointerleave', function () {
                    el.style.setProperty('--ry', '0deg');
                    el.style.setProperty('--rx', '0deg');
                });
            });

        /* Boutons aimantés */
        document.querySelectorAll('.mq-btn.is-green, .mq-btn.is-black, .mq-lp-acts .mq-btn').forEach(function (b) {
            b.addEventListener('pointermove', function (e) {
                var r = b.getBoundingClientRect();
                b.style.setProperty('--bx', ((e.clientX - r.left - r.width / 2) * 0.18).toFixed(1) + 'px');
                b.style.setProperty('--by', ((e.clientY - r.top - r.height / 2) * 0.25).toFixed(1) + 'px');
            });
            b.addEventListener('pointerleave', function () { b.style.setProperty('--bx', '0px'); b.style.setProperty('--by', '0px'); });
        });
    }

    /* Onde au clic sur les boutons */
    document.addEventListener('pointerdown', function (e) {
        var b = e.target.closest('.mq-btn, .mq-round, .mq-tabs a, .mq-nav a, .mq-cats a, .mq-uchips a');
        if (!b) { return; }
        var r = b.getBoundingClientRect(), s = Math.max(r.width, r.height) * 2.2;
        var dot = document.createElement('span');
        dot.className = 'mq-ripple';
        dot.style.cssText = 'width:' + s + 'px;height:' + s + 'px;left:' + (e.clientX - r.left - s / 2) + 'px;top:' + (e.clientY - r.top - s / 2) + 'px';
        b.appendChild(dot);
        setTimeout(function () { dot.remove(); }, 650);
    });

    /* Étoiles de notation : petit rebond au choix */
    document.querySelectorAll('.mq-stars input').forEach(function (inp) {
        inp.addEventListener('change', function () {
            document.querySelectorAll('.mq-stars label').forEach(function (l, k) {
                if (k < +inp.value) {
                    l.classList.remove('is-pop'); void l.offsetWidth;
                    l.style.setProperty('--k', k);
                    l.classList.add('is-pop');
                }
            });
        });
    });

    /* Le message après une action s'efface tout seul */
    document.querySelectorAll('.mq-flash').forEach(function (f) {
        setTimeout(function () { f.classList.add('is-out'); }, 6000);
    });
})();
