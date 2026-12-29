/* Effet sonore discret sur les boutons et liens (Web Audio, aucun fichier audio). */
(() => {
    'use strict';
    let ctx = null;
    const MUTE_KEY = 'vitacalc_son_off';
    const muted = () => { try { return localStorage.getItem(MUTE_KEY) === '1'; } catch (_) { return false; } };

    function tick(freq = 660, dur = 0.07) {
        if (muted()) return;
        try {
            ctx ||= new (window.AudioContext || window.webkitAudioContext)();
            if (ctx.state === 'suspended') ctx.resume();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(freq, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(freq * 0.7, ctx.currentTime + dur);
            gain.gain.setValueAtTime(0.0001, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.18, ctx.currentTime + 0.008);
            gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + dur);
            osc.connect(gain).connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + dur + 0.02);
        } catch (_) { /* son indisponible : on ignore */ }
    }

    document.addEventListener('click', (event) => {
        const target = event.target.closest('button, a[href], [role="button"], input[type="submit"], input[type="button"], summary');
        if (!target || target.disabled || target.hasAttribute('data-no-sound')) return;
        const primary = target.matches('.primary, [type="submit"], .btn-primary, .btn');
        tick(primary ? 760 : 560, primary ? 0.09 : 0.06);
    }, true);

    // Utilisable ailleurs : window.vitaSon('ok' | 'erreur')
    window.vitaSon = (kind) => (kind === 'erreur' ? tick(220, 0.2) : tick(880, 0.12));
})();
