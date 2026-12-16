/* VitaCalc · Suivi sportif : animations accessibles, impression et suivi des exercices cochés. */
(function () {
    'use strict';

    // Respect de « réduire les animations » : on fige les illustrations sur leur première position.
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('svg.ex-figure').forEach(function (svg) {
            if (typeof svg.pauseAnimations === 'function') svg.pauseAnimations();
        });
    }

    var plan = document.querySelector('[data-plan]');
    if (!plan) return;

    var print = plan.querySelector('[data-print]');
    if (print) {
        print.hidden = false;
        print.addEventListener('click', function () { window.print(); });
    }

    // Les cases cochées sont gardées sur cet appareil, par programme (clé = choix du formulaire).
    var storageKey = 'vitacalc-sport:' + (plan.dataset.planKey || '');
    var done = {};
    try { done = JSON.parse(window.localStorage.getItem(storageKey) || '{}') || {}; } catch (e) { done = {}; }

    function refresh(day) {
        var boxes = day.querySelectorAll('[data-check]');
        var count = day.querySelectorAll('[data-check]:checked').length;
        var bar = day.querySelector('[data-progress]');
        var label = day.querySelector('[data-progress-label]');
        var holder = day.querySelector('[data-progress-box]');
        if (holder) holder.hidden = false;
        if (bar) bar.value = count;
        if (label) label.textContent = count + ' / ' + boxes.length;
    }

    plan.querySelectorAll('[data-check]').forEach(function (box) {
        box.checked = done[box.dataset.check] === 1;
        box.addEventListener('change', function () {
            if (box.checked) done[box.dataset.check] = 1; else delete done[box.dataset.check];
            try { window.localStorage.setItem(storageKey, JSON.stringify(done)); } catch (e) { /* stockage indisponible */ }
            refresh(box.closest('[data-day]'));
        });
    });
    plan.querySelectorAll('[data-day]').forEach(refresh);
})();
