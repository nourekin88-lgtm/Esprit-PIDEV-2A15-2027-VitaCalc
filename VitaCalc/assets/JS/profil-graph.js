/* Profil nutritionnel : lance les animations des graphiques quand ils entrent à l'écran. */
(function () {
    'use strict';

    var sections = document.querySelectorAll('[data-charts]');
    if (!sections.length) return;

    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var french = new Intl.NumberFormat('fr-FR');

    function countUp(element, target, decimals, duration) {
        var start = null;
        function frame(now) {
            if (start === null) start = now;
            var progress = Math.min(1, (now - start) / duration);
            var eased = 1 - Math.pow(1 - progress, 3);
            var value = target * eased;
            element.textContent = decimals
                ? value.toFixed(decimals).replace('.', ',')
                : french.format(Math.round(value));
            if (progress < 1) requestAnimationFrame(frame);
        }
        requestAnimationFrame(frame);
    }

    function goLive(section) {
        if (section.classList.contains('is-live')) return;
        section.classList.add('is-live');
        if (reduce) return;
        section.querySelectorAll('[data-count]').forEach(function (element) {
            countUp(element, Number(element.dataset.count), 0, 1100);
        });
        section.querySelectorAll('[data-count-decimal]').forEach(function (element) {
            countUp(element, Number(element.dataset.countDecimal), 1, 1100);
        });
    }

    if (!('IntersectionObserver' in window)) {
        sections.forEach(goLive);
        return;
    }
    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                goLive(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.2 });
    sections.forEach(function (section) { observer.observe(section); });
}());
