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
