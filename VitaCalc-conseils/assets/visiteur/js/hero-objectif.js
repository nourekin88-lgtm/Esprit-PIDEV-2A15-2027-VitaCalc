/* VitaCalc - Hero de l'accueil : l'objectif choisi change la couleur, la photo, la phrase et l'exemple de menu. */
(function () {
    'use strict';

    var hero = document.querySelector('[data-hero-goals]');
    if (!hero) { return; }

    var tabs = Array.prototype.slice.call(hero.querySelectorAll('[data-goal-tab]'));
    var panels = Array.prototype.slice.call(hero.querySelectorAll('[data-goal-panel]'));
    var photo = hero.querySelector('[data-goal-photo]');
    var label = hero.querySelector('[data-goal-label]');
    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var current = hero.dataset.goal;
    var timer = null;
    var stopped = false;

    function swapPhoto(src) {
        if (!photo || photo.getAttribute('src') === src) { return; }
        var next = new Image();
        next.onload = function () {
            photo.classList.add('is-swapping');
            window.setTimeout(function () {
                photo.setAttribute('src', src);
                photo.classList.remove('is-swapping');
            }, reduced ? 0 : 220);
        };
        next.src = src;
    }

    function select(key, focus) {
        var tab = tabs.filter(function (t) { return t.dataset.goalTab === key; })[0];
        if (!tab) { return; }
        current = key;
        hero.dataset.goal = key;
        tabs.forEach(function (t) {
            var on = t === tab;
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            t.tabIndex = on ? 0 : -1;
        });
        panels.forEach(function (p) {
            var on = p.dataset.goalPanel === key;
            if (on && p.hidden) {
                p.hidden = false;
                p.classList.remove('is-entering');
                void p.offsetWidth; // relance l'animation d'entrée
                p.classList.add('is-entering');
            } else if (!on) {
                p.hidden = true;
            }
        });
        swapPhoto(tab.dataset.photo);
        if (label) {
            label.querySelector('i').className = 'bi ' + tab.dataset.icon;
            label.querySelector('span').textContent = tab.dataset.label;
        }
        if (focus) { tab.focus(); }
    }

    function stop() {
        stopped = true;
        if (timer) { window.clearInterval(timer); timer = null; }
    }

    function start() {
        if (stopped || reduced || timer) { return; }
        timer = window.setInterval(function () {
            var index = tabs.findIndex(function (t) { return t.dataset.goalTab === current; });
            select(tabs[(index + 1) % tabs.length].dataset.goalTab, false);
        }, 7000);
    }

    tabs.forEach(function (tab, index) {
        tab.addEventListener('click', function () { stop(); select(tab.dataset.goalTab, false); });
        tab.addEventListener('keydown', function (event) {
            var step = event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;
            if (step === 0) { return; }
            event.preventDefault();
            stop();
            select(tabs[(index + step + tabs.length) % tabs.length].dataset.goalTab, true);
        });
    });

    // Rotation douce tant que le visiteur n'a pas choisi ; pause au survol et quand l'onglet est caché.
    hero.addEventListener('mouseenter', function () { if (timer) { window.clearInterval(timer); timer = null; } });
    hero.addEventListener('mouseleave', start);
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) { if (timer) { window.clearInterval(timer); timer = null; } } else { start(); }
    });
    start();
})();
