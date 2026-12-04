/* ============================================================================
   LMS MODERN — micro-interactions (v1)
   Zéro dépendance : bascule thème clair/sombre persistante, apparition au
   scroll, effet ripple sur les boutons, bouton "retour en haut".
   Respecte prefers-reduced-motion.
   ============================================================================ */
(function () {
    'use strict';

    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* -------------------------------------------------- thème clair / sombre */
    var THEME_KEY = 'lms-theme';

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-lms-theme', theme);
        try { localStorage.setItem(THEME_KEY, theme); } catch (e) { /* mode privé */ }
    }

    var toggle = document.getElementById('lms-theme-toggle');
    if (toggle) {
        toggle.addEventListener('click', function () {
            var current = document.documentElement.getAttribute('data-lms-theme') === 'dark' ? 'dark' : 'light';
            applyTheme(current === 'dark' ? 'light' : 'dark');
        });
    }

    /* ------------------------------------------------------ apparition au scroll */
    function observeReveals() {
        var els = document.querySelectorAll('.lms-reveal');
        if (!els.length) { return; }

        if (reduced || !('IntersectionObserver' in window)) {
            els.forEach(function (el) { el.classList.add('lms-in'); });
            return;
        }

        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('lms-in');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

        els.forEach(function (el) { io.observe(el); });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', observeReveals);
    } else {
        observeReveals();
    }

    /* ------------------------------------------------------- ripple boutons */
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest && ev.target.closest('.btn, .submit, .login-btn, .change');
        if (!btn || reduced) { return; }

        var rect = btn.getBoundingClientRect();
        var size = Math.max(rect.width, rect.height) * 1.1;
        var span = document.createElement('span');
        span.className = 'lms-ripple';
        span.style.width = span.style.height = size + 'px';
        span.style.left = (ev.clientX - rect.left - size / 2) + 'px';
        span.style.top = (ev.clientY - rect.top - size / 2) + 'px';
        btn.appendChild(span);
        window.setTimeout(function () { span.remove(); }, 650);
    });

    /* ------------------------------------------------------- retour en haut */
    var toTop = document.getElementById('lms-to-top');
    if (toTop) {
        var onScroll = function () {
            toTop.classList.toggle('lms-visible', window.scrollY > 400);
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();

        toTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' });
        });
    }

    /* --------------------------------------------------- navigation mobile */
    /* ≤ 991 px : le panneau latéral devient un tiroir. Une barre supérieure est
     * créée ici (plutôt que dans les 25 pages) pour rester synchrone avec le
     * reste de l'interface : accueil du menu, titre de la page, notifications. */

    function pageTitle() {
        /* Le fil d'Ariane nomme la page courante ; le premier span n'est que
         * la racine (« Tableau de bord ») répétée sur toutes les pages. */
        var el = document.querySelector('.dashboard-header .right .disabled')
            || document.querySelector('.dashboard-header .left p span')
            || document.querySelector('.content .inner .heading h3');
        var text = el ? el.textContent.replace(/\s+/g, ' ').trim() : '';
        /* Le fil d'Ariane écrit la page en minuscules (« tableau de bord »). */
        if (text) { text = text.charAt(0).toUpperCase() + text.slice(1); }
        return text || 'LMS';
    }

    function initMobileNav() {
        var sidebar = document.querySelector('.main-content .left-sidebar');
        if (!sidebar || document.getElementById('lms-mobile-bar')) { return; }

        if (!sidebar.id) { sidebar.id = 'lms-sidebar'; }

        var bar = document.createElement('div');
        bar.className = 'lms-mobile-bar';
        bar.id = 'lms-mobile-bar';

        var toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'lms-nav-toggle';
        toggle.setAttribute('aria-label', 'Ouvrir le menu');
        toggle.setAttribute('aria-controls', sidebar.id);
        toggle.setAttribute('aria-expanded', 'false');
        toggle.innerHTML = '<i class="fas fa-bars" aria-hidden="true"></i>';

        var title = document.createElement('span');
        title.className = 'lms-mobile-title';
        title.textContent = pageTitle();

        bar.appendChild(toggle);
        bar.appendChild(title);

        var bell = document.querySelector('.header-profile .icon a');
        if (bell) {
            var link = document.createElement('a');
            link.className = 'lms-mobile-bell';
            link.href = bell.getAttribute('href') || '#';
            link.setAttribute('aria-label', 'Notifications');
            link.innerHTML = '<i class="fas fa-bell" aria-hidden="true"></i>';

            var count = document.querySelector('.header-profile .icon .count b');
            var label = count ? count.textContent.trim() : '';
            if (label && label !== '0') {
                var badge = document.createElement('span');
                badge.className = 'count';
                badge.textContent = label;
                link.appendChild(badge);
            }
            bar.appendChild(link);
        }

        var overlay = document.createElement('div');
        overlay.className = 'lms-nav-overlay';
        overlay.setAttribute('aria-hidden', 'true');

        document.body.insertBefore(bar, document.body.firstChild);
        document.body.insertBefore(overlay, bar.nextSibling);
        /* La bande `.inner` ne disparaît (CSS) que si la barre existe bien. */
        document.body.classList.add('lms-has-mobile-bar');

        var lastFocus = null;

        function setOpen(open) {
            document.body.classList.toggle('lms-nav-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
            toggle.innerHTML = open
                ? '<i class="fas fa-times" aria-hidden="true"></i>'
                : '<i class="fas fa-bars" aria-hidden="true"></i>';
            overlay.setAttribute('aria-hidden', open ? 'false' : 'true');

            if (open) {
                lastFocus = document.activeElement;
                var first = sidebar.querySelector('a');
                if (first) {
                    try { first.focus({ preventScroll: true }); } catch (e) { /* ancien navigateur */ }
                }
            } else if (lastFocus && lastFocus.focus) {
                try { lastFocus.focus({ preventScroll: true }); } catch (e2) { /* noop */ }
                lastFocus = null;
            }
        }

        function isOpen() {
            return document.body.classList.contains('lms-nav-open');
        }

        toggle.addEventListener('click', function () {
            setOpen(!isOpen());
        });

        overlay.addEventListener('click', function () { setOpen(false); });

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && isOpen()) { setOpen(false); }
        });

        /* Un lien de page referme le tiroir ; les entrées pliables (href="#")
         * doivent au contraire rester ouvertes pour déplier leur sous-menu. */
        sidebar.addEventListener('click', function (ev) {
            var link = ev.target.closest ? ev.target.closest('a') : null;
            if (!link || !isOpen()) { return; }
            var href = link.getAttribute('href') || '';
            if (href === '' || href === '#') { return; }
            setOpen(false);
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth > 991 && isOpen()) { setOpen(false); }
        });

        placeThemeToggle(bar);
    }

    /* Sur téléphone, le bouton thème flottant passait par-dessus le contenu :
     * il rejoint la barre du haut, entre le titre et la cloche. Sur ordinateur,
     * il retrouve sa position flottante habituelle en bas à droite. */
    function placeThemeToggle(bar) {
        var btn = document.getElementById('lms-theme-toggle');
        if (!btn) { return; }

        if (window.innerWidth <= 991) {
            if (bar && btn.parentNode !== bar) {
                btn.classList.add('lms-theme-in-bar');
                bar.insertBefore(btn, bar.querySelector('.lms-mobile-bell'));
            }
        } else if (btn.parentNode && btn.parentNode.classList
            && btn.parentNode.classList.contains('lms-mobile-bar')) {
            btn.classList.remove('lms-theme-in-bar');
            document.body.appendChild(btn);
        }
    }

    /* ------------------------------------------------- tableaux défilables */
    /* Les pages n'ont pas de conteneur `.table-responsive` : on l'ajoute autour
     * de chaque `.table` pour que le tableau défile horizontalement au lieu
     * d'élargir la page. Exécuté après DataTables, qui enveloppe déjà la sienne. */
    function updateScrollHint(frame) {
        var scroller = frame.firstElementChild;
        if (!scroller) { return; }

        var max = scroller.scrollWidth - scroller.clientWidth;
        frame.classList.toggle('lms-scrollable', max > 4);
        frame.classList.toggle('lms-scroll-end', max <= 4 || scroller.scrollLeft >= max - 2);
    }

    function wrapTables() {
        var tables = document.querySelectorAll('table.table');

        for (var i = 0; i < tables.length; i++) {
            var table = tables[i];
            var parent = table.parentNode;

            if (!parent) { continue; }
            if (parent.classList && (parent.classList.contains('lms-table-scroll')
                || parent.classList.contains('lms-table-frame'))) { continue; }

            var frame = document.createElement('div');
            frame.className = 'lms-table-frame';
            parent.insertBefore(frame, table);

            var scroller = document.createElement('div');
            scroller.className = 'lms-table-scroll';
            frame.appendChild(scroller);
            scroller.appendChild(table);

            (function (ref) {
                ref.addEventListener('scroll', function () { updateScrollHint(ref); }, { passive: true });
                updateScrollHint(ref);
            })(frame);
        }
    }

    function initLayout() {
        initMobileNav();
        wrapTables();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initLayout);
    } else {
        initLayout();
    }

    window.addEventListener('load', wrapTables);

    window.addEventListener('resize', function () {
        var frames = document.querySelectorAll('.lms-table-frame');
        for (var i = 0; i < frames.length; i++) { updateScrollHint(frames[i]); }
        placeThemeToggle(document.getElementById('lms-mobile-bar'));
    }, { passive: true });

    /* ------------------------------------------------------------ stockage thème */
    var saved = null;
    try { saved = localStorage.getItem(THEME_KEY); } catch (e2) { /* noop */ }

    // Thème initial : préférence système sinon clair (comme l'original).
    // Appliqué avant peinture via un mini-script inline dans les headers.
    if (!document.documentElement.hasAttribute('data-lms-theme')) {
        var system = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        applyTheme(saved || (system ? 'dark' : 'light'));
    }
})();
