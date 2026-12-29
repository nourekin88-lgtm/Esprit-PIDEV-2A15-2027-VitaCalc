/* Exercices guidés du module Conseils (suite) : cycles de sommeil, relaxation musculaire, check-in humeur.
   Utilise les fonctions partagées par conseils-exercices.js (confettis, lecture/écriture du stockage local). */
(function () {
  'use strict';

  var X = window.VitaExo || {};
  var read = X.read || function () { return null; };
  var save = X.save || function () {};
  var confetti = X.confetti || function () {};
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var pad = X.pad || function (n) { return (n < 10 ? '0' : '') + n; };
  var dayKey = X.dayKey || function (d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); };
  var getJson = X.getJson || function () { return {}; };
  var logActivity = X.logActivity || function () {};
  function qs(root, sel) { return root.querySelector(sel); }

  /* ================= Cycles de sommeil ================= */
  var rootS = document.querySelector('[data-exercice="sommeil"]');
  if (rootS) (function (root) {
    var cfg = JSON.parse(root.dataset.config);
    var mode = 'reveil', selected = cfg.recommande;
    var input = qs(root, '[data-sleep-time]'), label = qs(root, '[data-sleep-label]'), nowBtn = qs(root, '[data-sleep-now]');
    var results = qs(root, '[data-sleep-results]'), chart = qs(root, '[data-sleep-chart]');
    var statsEl = qs(root, '[data-sleep-stats]'), subEl = qs(root, '[data-sleep-sub]');
    var STAGES = {
      eveil:     { row: 0, label: 'Éveil',     color: '#f2b36d' },
      paradoxal: { row: 1, label: 'Paradoxal', color: '#b48ad9' },
      leger:     { row: 2, label: 'Léger',     color: '#7cc6e8' },
      profond:   { row: 3, label: 'Profond',   color: '#1c6349' }
    };

    function toMin(v) { var p = (v || '07:00').split(':'); return (parseInt(p[0], 10) || 0) * 60 + (parseInt(p[1], 10) || 0); }
    function hhmm(m) { m = ((Math.round(m) % 1440) + 1440) % 1440; return pad(Math.floor(m / 60)) + ':' + pad(m % 60); }
    function duree(n) {
      var m = n * cfg.cycle, h = Math.floor(m / 60), r = m % 60;
      return h + ' h' + (r ? ' ' + pad(r) : '');
    }

    /* Une nuit moyenne : le sommeil profond domine les premiers cycles, le paradoxal s'allonge vers le matin. */
    function nuit(n) {
      var segs = [{ s: 'eveil', a: 0, b: cfg.latence }], t = cfg.latence;
      function add(s, d) {
        if (d <= 0) return;
        var last = segs[segs.length - 1];
        if (last.s === s) last.b += d; else segs.push({ s: s, a: t, b: t + d });
        t += d;
      }
      for (var k = 0; k < n; k++) {
        var profond = Math.max(0, 40 - k * 10), paradoxal = 10 + k * 8, leger = cfg.cycle - profond - paradoxal;
        var l1 = Math.round(leger * 0.45);
        add('leger', l1); add('profond', profond); add('leger', leger - l1); add('paradoxal', paradoxal);
      }
      segs.push({ s: 'eveil', a: t, b: t + 5 });
      return segs;
    }

    function plan(n, valeur) {
      var cycles = n * cfg.cycle;
      if (mode === 'reveil') return { coucher: valeur - cfg.latence - cycles, reveil: valeur };
      return { coucher: valeur, reveil: valeur + cfg.latence + cycles };
    }

    function dessiner(n, coucher) {
      var segs = nuit(n), total = segs[segs.length - 1].b;
      var W = 700, H = 300, L = 80, R = 14, T = 28, B = 38, pw = W - L - R, ph = H - T - B, rowH = ph / 4;
      function sx(m) { return L + m / total * pw; }
      function sy(row) { return T + (row + 0.5) * rowH; }
      var ramp = 10, d = '', first = null, lastX = 0, lastY = 0;
      segs.forEach(function (g, i) {
        var y = sy(STAGES[g.s].row);
        var x1 = sx(g.a + (i > 0 ? ramp / 2 : 0)), x2 = sx(g.b - (i < segs.length - 1 ? ramp / 2 : 0));
        if (i === 0) { d = 'M' + x1.toFixed(1) + ' ' + y.toFixed(1); first = x1; }
        else {
          var mx = (lastX + x1) / 2;
          d += ' C' + mx.toFixed(1) + ' ' + lastY.toFixed(1) + ' ' + mx.toFixed(1) + ' ' + y.toFixed(1) + ' ' + x1.toFixed(1) + ' ' + y.toFixed(1);
        }
        d += ' L' + x2.toFixed(1) + ' ' + y.toFixed(1);
        lastX = x2; lastY = y;
      });
      var bottom = T + ph;
      var area = d + ' L' + lastX.toFixed(1) + ' ' + bottom + ' L' + first.toFixed(1) + ' ' + bottom + ' Z';

      var svg = '<svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Courbe des phases de sommeil au fil de la nuit">';
      svg += '<defs><linearGradient id="sleep-area" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1c6349" stop-opacity=".02"/><stop offset="1" stop-color="#1c6349" stop-opacity=".22"/></linearGradient></defs>';
      Object.keys(STAGES).forEach(function (k) {
        var st = STAGES[k], y = sy(st.row);
        svg += '<line class="ch-grid" x1="' + L + '" x2="' + (W - R) + '" y1="' + y + '" y2="' + y + '"/>';
        svg += '<text class="ch-label" x="' + (L - 10) + '" y="' + (y + 4) + '" text-anchor="end">' + st.label + '</text>';
      });
      for (var k = 0; k < n; k++) {
        var cx = sx(cfg.latence + k * cfg.cycle), mid = sx(cfg.latence + k * cfg.cycle + cfg.cycle / 2);
        svg += '<line class="ch-cycle" x1="' + cx.toFixed(1) + '" x2="' + cx.toFixed(1) + '" y1="' + T + '" y2="' + bottom + '"/>';
        svg += '<text class="ch-cyc-label" x="' + mid.toFixed(1) + '" y="' + (T - 10) + '" text-anchor="middle">Cycle ' + (k + 1) + '</text>';
      }
      svg += '<line class="ch-cycle" x1="' + sx(cfg.latence + n * cfg.cycle).toFixed(1) + '" x2="' + sx(cfg.latence + n * cfg.cycle).toFixed(1) + '" y1="' + T + '" y2="' + bottom + '"/>';
      var pas = total > 480 ? 120 : 60;
      for (var m = 0; m <= total; m += pas) {
        svg += '<text class="ch-label" x="' + sx(m).toFixed(1) + '" y="' + (H - 12) + '" text-anchor="middle">' + hhmm(coucher + m) + '</text>';
      }
      svg += '<path class="ch-area" d="' + area + '" fill="url(#sleep-area)"/>';
      svg += '<path class="ch-line" pathLength="1" d="' + d + '"/>';
      segs.forEach(function (g) {
        var y = sy(STAGES[g.s].row), x = sx(g.a) + 1, w = Math.max(2, sx(g.b) - sx(g.a) - 2);
        svg += '<rect class="ch-bar" x="' + x.toFixed(1) + '" y="' + (y - 5) + '" width="' + w.toFixed(1) + '" height="10" rx="5" fill="' + STAGES[g.s].color + '"/>';
      });
      svg += '</svg>';
      chart.innerHTML = svg;
      var line = qs(chart, '.ch-line');
      void line.getBoundingClientRect();
      chart.classList.add('is-drawn');

      var sum = { profond: 0, leger: 0, paradoxal: 0 };
      segs.forEach(function (g) { if (sum[g.s] !== undefined) sum[g.s] += g.b - g.a; });
      var dormi = sum.profond + sum.leger + sum.paradoxal;
      function pc(v) { return Math.round(v / dormi * 100); }
      statsEl.innerHTML =
        '<li><i class="dot" data-style="background:' + STAGES.profond.color + '"></i><span><strong>Sommeil profond · ' + pc(sum.profond) + ' %</strong>Récupération du corps, surtout en début de nuit.</span></li>' +
        '<li><i class="dot" data-style="background:' + STAGES.leger.color + '"></i><span><strong>Sommeil léger · ' + pc(sum.leger) + ' %</strong>Transition entre les phases, repos de base.</span></li>' +
        '<li><i class="dot" data-style="background:' + STAGES.paradoxal.color + '"></i><span><strong>Sommeil paradoxal · ' + pc(sum.paradoxal) + ' %</strong>Rêves, mémoire et humeur, plus long vers le matin.</span></li>';
    }

    function calculer() {
      var valeur = toMin(input.value);
      results.innerHTML = '';
      cfg.options.forEach(function (n) {
        var p = plan(n, valeur);
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'sleep-card' + (n === selected ? ' is-active' : '');
        b.setAttribute('aria-pressed', n === selected ? 'true' : 'false');
        var titre = mode === 'reveil' ? 'Coucher à' : 'Réveil à', heure = mode === 'reveil' ? p.coucher : p.reveil;
        b.innerHTML = (n === cfg.recommande ? '<span class="exo-badge">Recommandé</span>' : '<span class="exo-badge exo-badge-soft">&nbsp;</span>') +
          '<small></small><strong></strong><span class="sleep-card-sub"></span>';
        b.querySelector('small').textContent = titre;
        b.querySelector('strong').textContent = hhmm(heure);
        b.querySelector('.sleep-card-sub').textContent = duree(n) + ' de sommeil · ' + n + ' cycles';
        b.addEventListener('click', function () { selected = n; calculer(); });
        results.appendChild(b);
      });
      var p = plan(selected, valeur);
      subEl.textContent = 'Coucher ' + hhmm(p.coucher) + ' · endormissement vers ' + hhmm(p.coucher + cfg.latence) + ' · réveil ' + hhmm(p.reveil) + ' (' + selected + ' cycles, ' + duree(selected) + ').';
      dessiner(selected, p.coucher);
    }

    qs(root, '[data-sleep-mode]').addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-mode]');
      if (!b) return;
      mode = b.dataset.mode;
      Array.prototype.forEach.call(this.querySelectorAll('[data-mode]'), function (el) { el.classList.toggle('is-active', el === b); });
      label.textContent = mode === 'reveil' ? 'Heure de réveil' : 'Heure de coucher';
      nowBtn.hidden = mode !== 'coucher';
      calculer();
    });
    input.addEventListener('input', calculer);
    nowBtn.addEventListener('click', function () {
      var d = new Date();
      input.value = pad(d.getHours()) + ':' + pad(d.getMinutes());
      calculer();
    });
    calculer();
  })(rootS);

  /* ================= Relaxation musculaire ================= */
  var rootR = document.querySelector('[data-exercice="relaxation"]');
  if (rootR) (function (root) {
    var config = JSON.parse(root.dataset.config);
    var C = config.contracter, Rl = config.relacher, per = C + Rl;
    var groupes = config.groupes.map(function (g) { return { titre: g[0], contract: g[1], relax: g[2], zone: g[3] }; });
    var total = groupes.length * per, CIRC = 590.6;
    var state = 'idle', raf = 0, readyTimer = 0, t0 = 0, pausedAt = 0, last = '', lock = null;

    var fig = qs(root, '[data-fig]'), ring = qs(root, '[data-ring]'), timerEl = qs(root, '[data-timer]'), pipsEl = qs(root, '[data-pips]');
    var titleEl = qs(root, '[data-step-title]'), textEl = qs(root, '[data-step-text]'), nextEl = qs(root, '[data-step-next]');
    var phaseEl = qs(root, '[data-phase-label]'), hintEl = qs(root, '[data-hint]');
    var pauseBtn = qs(root, '[data-pause]'), pauseText = qs(root, '[data-pause-text]');
    var startTitle = titleEl.textContent, startText = textEl.textContent, startHint = hintEl.textContent;

    function fmt(sec) { sec = Math.max(0, Math.ceil(sec)); return Math.floor(sec / 60) + ':' + pad(sec % 60); }
    function setState(s) { state = s; root.dataset.state = s; }
    function buildPips() {
      pipsEl.innerHTML = '';
      groupes.forEach(function () { var p = document.createElement('span'); p.className = 'pip'; pipsEl.appendChild(p); });
    }
    function preview() {
      fig.dataset.zone = ''; fig.dataset.phase = '';
      titleEl.textContent = startTitle; textEl.textContent = startText; phaseEl.textContent = ''; nextEl.textContent = '';
      timerEl.textContent = fmt(total);
      ring.style.strokeDashoffset = 0;
      buildPips();
    }
    function update(elapsed) {
      var i = Math.min(groupes.length - 1, Math.floor(elapsed / per)), within = elapsed - i * per;
      var tense = within < C, g = groupes[i], key = i + (tense ? 't' : 'r');
      var remain = Math.ceil(tense ? C - within : per - within);
      if (key !== last) {
        last = key;
        fig.dataset.zone = g.zone;
        fig.dataset.phase = tense ? 'tense' : 'relax';
        titleEl.textContent = g.titre;
        textEl.textContent = tense ? g.contract : g.relax;
        nextEl.textContent = i < groupes.length - 1 ? 'Ensuite : ' + groupes[i + 1].titre : 'Dernier groupe';
        hintEl.textContent = tense ? 'Inspirez en contractant.' : 'Expirez en relâchant.';
        phaseEl.className = 'relax-phase ' + (tense ? 'is-tense' : 'is-relax');
        Array.prototype.forEach.call(pipsEl.children, function (el, k) {
          el.classList.toggle('is-on', k === i);
          el.classList.toggle('is-done', k < i);
        });
      }
      phaseEl.textContent = (tense ? 'Contractez' : 'Relâchez') + ' · ' + remain;
      timerEl.textContent = fmt(total - elapsed);
      ring.style.strokeDashoffset = (CIRC * Math.min(1, elapsed / total)).toFixed(1);
    }
    function frame(now) {
      if (state !== 'run') return;
      var elapsed = (now - t0) / 1000;
      if (elapsed >= total) { finish(); return; }
      update(elapsed);
      raf = requestAnimationFrame(frame);
    }
    function wake(on) {
      try {
        if (on && 'wakeLock' in navigator) navigator.wakeLock.request('screen').then(function (l) { lock = l; }, function () {});
        else if (!on && lock) { lock.release(); lock = null; }
      } catch (e) { /* facultatif */ }
    }
    function begin() {
      setState('ready');
      wake(true);
      fig.dataset.zone = ''; fig.dataset.phase = '';
      titleEl.textContent = 'Installez-vous';
      textEl.textContent = 'Respirez calmement. On commence dans quelques secondes.';
      phaseEl.textContent = ''; nextEl.textContent = '';
      var n = 3;
      timerEl.textContent = n;
      pauseBtn.disabled = true;
      readyTimer = setInterval(function () {
        n--;
        if (n > 0) { timerEl.textContent = n; return; }
        clearInterval(readyTimer);
        pauseBtn.disabled = false;
        t0 = performance.now(); last = '';
        setState('run');
        raf = requestAnimationFrame(frame);
      }, 1000);
    }
    function pause() { if (state !== 'run') return; cancelAnimationFrame(raf); pausedAt = performance.now(); setState('pause'); pauseText.textContent = 'Reprendre'; }
    function resume() { t0 += performance.now() - pausedAt; pauseText.textContent = 'Pause'; setState('run'); raf = requestAnimationFrame(frame); }
    function stop() { cancelAnimationFrame(raf); clearInterval(readyTimer); wake(false); pauseText.textContent = 'Pause'; }
    function backToStart(message) {
      stop(); setState('idle'); last = '';
      preview();
      hintEl.textContent = message || startHint;
    }
    function finish() {
      stop();
      var sessions = (parseInt(read('vitacalc-conseils-relaxation'), 10) || 0) + 1;
      save('vitacalc-conseils-relaxation', String(sessions));
      logActivity(root.dataset.user, 'relaxation');
      qs(root, '[data-stat-groups]').textContent = groupes.length;
      qs(root, '[data-stat-min]').textContent = Math.round(total / 60);
      qs(root, '[data-stat-sessions]').textContent = sessions;
      setState('done');
      confetti();
      qs(root, '.exo-finish h2').focus();
    }

    qs(root, '[data-start]').addEventListener('click', begin);
    pauseBtn.addEventListener('click', function () { state === 'run' ? pause() : resume(); });
    qs(root, '[data-cancel]').addEventListener('click', function () { backToStart('Séance annulée. Revenez quand vous voulez.'); });
    qs(root, '[data-again]').addEventListener('click', function () { backToStart(''); });
    document.addEventListener('visibilitychange', function () { if (document.hidden && state === 'run') pause(); });
    preview();
  })(rootR);

  /* ================= Coach de rythme de sommeil ================= */
  if (rootS) (function (root) {
    var cfg = JSON.parse(root.dataset.config), C = cfg.coach, user = root.dataset.user || 'anon';
    var PROFIL_KEY = 'vitacalc-conseils-rythme:' + user, NUITS_KEY = 'vitacalc-conseils-nuits:' + user;
    var form = qs(root, '[data-coach-form]'), out = qs(root, '[data-coach-out]'), errEl = qs(root, '[data-c-error]');
    var inC = qs(root, '[data-c-coucher]'), inR = qs(root, '[data-c-reveil]'), inV = qs(root, '[data-c-vise]');
    var habitsEl = qs(root, '[data-c-habits]'), savedEl = qs(root, '[data-c-saved]');
    var seen = false, last = null;

    function mins(v) { var m = /^(\d{1,2}):(\d{2})$/.exec(v || ''); return m ? parseInt(m[1], 10) * 60 + parseInt(m[2], 10) : null; }
    function norm(m) { return ((Math.round(m) % 1440) + 1440) % 1440; }
    function hm(m) { m = norm(m); return pad(Math.floor(m / 60)) + ':' + pad(m % 60); }
    function dur(m) { m = Math.max(0, Math.round(m)); return Math.floor(m / 60) + ' h ' + pad(m % 60); }
    function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function diff(from, to) { var d = norm(to - from); return d > 720 ? d - 1440 : d; }       // écart signé le plus court
    function checked() { return Array.prototype.map.call(root.querySelectorAll('input[name="habitude"]:checked'), function (i) { return i.value; }); }
    function wakeType() { var r = root.querySelector('input[name="reveil-type"]:checked'); return r ? r.value : 'volontaire'; }
    function getProfile() { return getJson(PROFIL_KEY); }

    function classe(eff) {
      if (eff < 240) return ['Très insuffisant', 'crit'];
      if (eff < 360) return ['Insuffisant', 'bad'];
      if (eff < C.mini) return ['Un peu court', 'warn'];
      if (eff <= C.maxi) return ['Dans la cible', 'ok'];
      return ['Plutôt long', 'long'];
    }

    /* Plan : coucher et lever se rapprochent de la cible par pas de 30 minutes, une étape tous les 3 jours. */
    function plan(c, r, vise) {
      var bt = norm(vise - C.cible - cfg.latence), dc = diff(c, bt), dr = diff(r, vise);
      var steps = Math.min(12, Math.max(Math.ceil(Math.abs(dc) / C.pas), Math.ceil(Math.abs(dr) / C.pas)));
      var rows = [];
      function move(d, i) { var s = d < 0 ? -1 : 1; return s * Math.min(Math.abs(d), i * C.pas); }
      for (var i = 0; i <= steps; i++) {
        var cc = norm(c + move(dc, i)), rr = norm(r + move(dr, i));
        rows.push({ i: i, c: cc, r: rr, d: norm(rr - cc) || 1440 });
      }
      return { bt: bt, rows: rows, capped: Math.max(Math.ceil(Math.abs(dc) / C.pas), Math.ceil(Math.abs(dr) / C.pas)) > 12 };
    }

    /* Frise de 24 h (de 18 h à 18 h) : la nuit actuelle face à la nuit visée. */
    function timeline(c, total, bt, vise) {
      var W = 700, H = 150, L = 78, R = 14, pw = W - L - R;
      function pos(m) { return L + (((m - 1080) % 1440 + 1440) % 1440) / 1440 * pw; }
      function bar(start, len, y, color, label) {
        var p0 = pos(start), w = len / 1440 * pw, out = '';
        function rect(x, ww) { return '<rect x="' + x.toFixed(1) + '" y="' + y + '" width="' + Math.max(2, ww).toFixed(1) + '" height="26" rx="13" fill="' + color + '"/>'; }
        if (p0 + w <= L + pw + 0.5) out += rect(p0, w);
        else { out += rect(p0, L + pw - p0); out += rect(L, p0 + w - (L + pw)); }
        /* Barre trop étroite pour son texte : l'étiquette passe à droite de la barre. */
        if (w < 120 && p0 + w + 130 <= W) return out + '<text class="ch-label" x="' + (p0 + w + 8).toFixed(1) + '" y="' + (y + 17) + '">' + label + '</text>';
        return out + '<text class="ch-bar-label" x="' + (p0 + 10).toFixed(1) + '" y="' + (y + 17) + '">' + label + '</text>';
      }
      var svg = '<svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Frise de 24 heures : votre nuit actuelle et la nuit visée">';
      for (var h = 0; h <= 24; h += 3) {
        var x = L + h / 24 * pw;
        svg += '<line class="ch-grid" x1="' + x.toFixed(1) + '" x2="' + x.toFixed(1) + '" y1="20" y2="118"/>';
        svg += '<text class="ch-label" x="' + x.toFixed(1) + '" y="138" text-anchor="middle">' + pad((18 + h) % 24) + ' h</text>';
      }
      svg += '<text class="ch-label" x="' + (L - 10) + '" y="53" text-anchor="end">Actuelle</text><text class="ch-label" x="' + (L - 10) + '" y="99" text-anchor="end">Visée</text>';
      svg += bar(c, total, 36, '#6f6bd8', hm(c) + ' → ' + hm(c + total));
      svg += bar(bt, C.cible + cfg.latence, 82, '#2f9e6b', hm(bt) + ' → ' + hm(vise));
      return svg + '</svg>';
    }

    function gauge(eff) {
      /* Zones selon l'âge : très court, court, un peu court, cible (mini à maxi), long. */
      var max = 720, pct = Math.min(eff, max) / max * 100;
      var zones = [[0, 240, '#d65a5a'], [240, 360, '#f08a5d'], [360, C.mini, '#f4c95d'], [C.mini, C.maxi, '#2f9e6b'], [C.maxi, max, '#8fcf6b']];
      var marks = [0, 240, 360, C.mini, C.maxi, max];
      return '<div class="gauge" role="img" aria-label="Durée de sommeil comparée à la cible de ' + esc(C.plage) + '">' +
        '<div class="gauge-bar">' + zones.map(function (z) { return '<i data-style="width:' + ((z[1] - z[0]) / max * 100).toFixed(2) + '%;background:' + z[2] + '"></i>'; }).join('') + '</div>' +
        '<span class="gauge-mark" data-style="left:' + pct.toFixed(1) + '%"></span>' +
        '<div class="gauge-scale">' + marks.map(function (m) { return '<span data-style="left:' + (m / max * 100).toFixed(1) + '%">' + (m / 60) + ' h</span>'; }).join('') + '</div></div>';
    }

    function analyse(opts) {
      opts = opts || {};
      var c = mins(inC.value), r = mins(inR.value), vise = mins(inV.value);
      errEl.hidden = true;
      if (c === null || r === null || vise === null) { errEl.textContent = 'Renseignez les trois horaires (heure de coucher, de réveil et de lever visée).'; errEl.hidden = false; return; }
      var total = norm(r - c);
      if (total === 0) { errEl.textContent = 'L’heure de coucher et l’heure de réveil doivent être différentes.'; errEl.hidden = false; return; }
      var eff = Math.max(0, total - cfg.latence), complets = Math.floor(eff / cfg.cycle), deficit = Math.max(0, C.cible - eff);
      var etat = classe(eff), type = wakeType(), hab = checked();
      var pl = plan(c, r, vise);
      last = { c: c, r: r, total: total, eff: eff };

      /* Diagnostic */
      var ecart = deficit > 0 ? '−' + dur(deficit) : '+' + dur(eff - C.cible);
      qs(root, '[data-verdict]').innerHTML =
        '<div class="verdict-main verdict-' + etat[1] + '"><strong>' + dur(eff) + '</strong><span>de sommeil effectif · ' + etat[0] + '</span></div>' +
        '<ul class="verdict-stats">' +
        '<li><strong>' + complets + '</strong><span>cycle' + (complets > 1 ? 's' : '') + ' complet' + (complets > 1 ? 's' : '') + ' <small>sur ' + cfg.recommande + ' conseillés</small></span></li>' +
        '<li><strong>' + ecart + '</strong><span>par nuit <small>vs cible ' + dur(C.cible) + '</small></span></li>' +
        '<li><strong>' + (deficit > 0 ? '−' + dur(deficit * 7) : '0 h 00') + '</strong><span>par semaine <small>de dette de sommeil</small></span></li></ul>' + gauge(eff);
      qs(root, '[data-timeline]').innerHTML = timeline(c, total, pl.bt, vise);

      /* Alerte principale */
      var alertEl = qs(root, '[data-alert]'), alertTxt = null;
      if (norm(r) >= 120 && norm(r) <= 330) {
        var t = C.reveilPrecoce[type];
        alertTxt = [t[0].replace('{h}', hm(r)), t[1]];
      } else if (norm(c) >= 60 && norm(c) <= 300) {
        alertTxt = ['Un coucher à ' + hm(c) + ' décale l’horloge interne', 'Plus on se couche tard, plus le réveil devient difficile. Avancer le coucher par petites étapes est le levier numéro 1 : suivez le plan ci-dessous.'];
      }
      alertEl.hidden = alertTxt === null;
      if (alertTxt) alertEl.innerHTML = '<strong>' + esc(alertTxt[0]) + '</strong><p>' + esc(alertTxt[1]) + '</p>';

      /* Ce qui va déjà bien */
      var good = ['Vous suivez votre sommeil : mesurer est déjà le premier pas pour l’améliorer.'];
      if (norm(c) >= 1260 || norm(c) <= 30) good.push('Votre heure de coucher (' + hm(c) + ') reste raisonnable : c’est un vrai point d’appui pour la suite.');
      if (Math.abs(diff(c, pl.bt)) <= 45) good.push('Votre coucher est proche du coucher idéal pour un lever à ' + hm(vise) + ' (' + hm(pl.bt) + ').');
      if (eff >= C.mini && eff <= C.maxi) good.push('Votre durée de sommeil est dans la cible de ' + C.plage + ' (' + C['public'] + ').');
      if (seen || opts.habitsKnown) {
        var bons = { ecrans: 'Vous évitez les écrans avant de dormir.', cafeine: 'Vous limitez la caféine l’après-midi.', horaires: 'Vos horaires sont réguliers.',
          stress: 'Votre esprit se calme le soir.', chambre: 'Votre chambre est propice au sommeil.', reveils: 'Vous dormez sans réveil nocturne.', sieste: 'Vous ne faites pas de longue sieste.', repas: 'Vous dînez léger et assez tôt.', travail: 'Vous arrêtez le travail avant la nuit.' };
        Object.keys(bons).forEach(function (k) { if (hab.indexOf(k) < 0) good.push(bons[k]); });
      }
      qs(root, '[data-good]').innerHTML = good.map(function (g) { return '<li>' + esc(g) + '</li>'; }).join('');

      /* Conseils ciblés */
      var tips = [];
      if (eff < C.mini) tips.push(['Priorité : dormir davantage', 'Chaque soir où vous vous couchez 30 minutes plus tôt rattrape 30 minutes de dette. Votre coucher idéal pour un lever à ' + hm(vise) + ' est ' + hm(pl.bt) + ' : avancez par étapes, sans brusquer.', 'sommeil']);
      if (type === 'spontane' && norm(r) >= 120 && norm(r) <= 330) tips.push(['Au réveil nocturne : respirez, ne regardez pas l’heure', 'Gardez la lumière douce, évitez les écrans et essayez la respiration guidée 2 à 5 minutes. Levez-vous si l’éveil dépasse 20 minutes.', 'respiration']);
      hab.forEach(function (k) { var h = C.habitudes[k]; if (h) tips.push([h[1], h[2], h[3]]); });
      if (!tips.length) tips.push(['Gardez votre rythme', 'Votre rythme est cohérent : conservez les mêmes horaires pendant 3 semaines pour l’ancrer, même le week-end.', null]);
      var urls = cfg.urls || {};
      function tipCard(t) {
        var link = t[2] && urls[t[2]] ? '<a class="text-link" href="' + esc(urls[t[2]]) + '">Essayer : ' + esc(cfg.exercices[t[2]]) + ' →</a>' : '';
        return '<article class="coach-tip"><strong>' + esc(t[0]) + '</strong><p>' + esc(t[1]) + '</p>' + link + '</article>';
      }
      var html = tips.slice(0, 4).map(tipCard).join('');
      if (tips.length > 4) html += '<details class="coach-more"><summary>Voir ' + (tips.length - 4) + ' autre' + (tips.length > 5 ? 's' : '') + ' conseil' + (tips.length > 5 ? 's' : '') + '</summary>' + tips.slice(4).map(tipCard).join('') + '</details>';
      qs(root, '[data-tips]').innerHTML = html;
      var synth = qs(root, '[data-synth]');
      if (synth) {
        qs(synth, '[data-chip-ok]').textContent = good.length + (good.length > 1 ? ' points forts' : ' point fort');
        qs(synth, '[data-chip-todo]').textContent = tips.length + (tips.length > 1 ? ' à améliorer' : ' à améliorer');
        qs(synth, '[data-first]').textContent = tips[0][0];
        synth.hidden = false;
      }

      /* Plan progressif */
      var intro = qs(root, '[data-plan-intro]'), list = qs(root, '[data-plan]');
      if (pl.rows.length === 1) {
        intro.textContent = 'Votre rythme est déjà proche de la cible. Gardez les mêmes horaires pendant 3 semaines, week-end compris, pour l’ancrer.';
        list.innerHTML = '';
      } else {
        intro.textContent = (type === 'spontane' ? 'Fixez d’abord un lever régulier, puis avancez le coucher. ' : '') +
          'Coucher et lever se rapprochent de la cible de ' + C.pas + ' minutes toutes les ' + C.jours + ' nuits : l’horloge interne s’adapte sans choc.' + (pl.capped ? ' Continuez ensuite sur le même principe.' : '');
        list.innerHTML = pl.rows.map(function (row, k) {
          var last = k === pl.rows.length - 1, jours = k === 0 ? 'Aujourd’hui' : 'Jours ' + ((k - 1) * C.jours + 1) + ' à ' + (k * C.jours);
          return '<li class="coach-step' + (last ? ' is-goal' : '') + '"><span class="step-n">' + (k === 0 ? 'Départ' : last ? 'Objectif' : 'Étape ' + k) + '</span><span class="step-days">' + jours + '</span>' +
            '<span class="step-h">Coucher <b>' + hm(row.c) + '</b> · Réveil <b>' + hm(row.r) + '</b></span>' +
            '<span class="step-d"><i data-style="width:' + Math.min(100, row.d / 600 * 100).toFixed(0) + '%"></i><em>' + dur(row.d) + '</em></span></li>';
        }).join('');
      }

      out.hidden = false;
      savedEl.hidden = true;
      save(PROFIL_KEY, JSON.stringify({ c: inC.value, r: inR.value, v: inV.value, t: type, h: hab, seen: seen || !!opts.habitsKnown }));
      if (opts.scroll) out.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
    }

    habitsEl.addEventListener('toggle', function () { if (habitsEl.open) seen = true; });
    form.addEventListener('submit', function (ev) { ev.preventDefault(); analyse({ scroll: true }); });
    qs(root, '[data-c-example]').addEventListener('click', function () {
      inC.value = C.exemple.coucher; inR.value = C.exemple.reveil; inV.value = C.exemple.vise;
      root.querySelector('input[name="reveil-type"][value="volontaire"]').checked = true;
      Array.prototype.forEach.call(root.querySelectorAll('input[name="habitude"]'), function (i) { i.checked = false; });
      analyse({ scroll: true });
    });
    qs(root, '[data-c-save]').addEventListener('click', function () {
      if (!last) return;
      var j = getJson(NUITS_KEY);
      j[dayKey(new Date())] = { c: hm(last.c), r: hm(last.r) };
      var keys = Object.keys(j).sort();
      while (keys.length > 100) delete j[keys.shift()];
      save(NUITS_KEY, JSON.stringify(j));
      savedEl.textContent = 'Nuit enregistrée pour aujourd’hui (' + hm(last.c) + ' → ' + hm(last.r) + ', ' + dur(last.eff) + ' de sommeil). Elle compte dans votre bilan du mois.';
      savedEl.hidden = false;
    });

    var p = getProfile();
    if (p.c) {
      inC.value = p.c; inR.value = p.r; inV.value = p.v || inV.value;
      var rt = root.querySelector('input[name="reveil-type"][value="' + (p.t === 'spontane' ? 'spontane' : 'volontaire') + '"]');
      if (rt) rt.checked = true;
      (p.h || []).forEach(function (k) { var b = root.querySelector('input[name="habitude"][value="' + k + '"]'); if (b) b.checked = true; });
      seen = !!p.seen;
      analyse({ habitsKnown: !!p.seen });
    }
  })(rootS);

  /* ================= Check-in humeur ================= */
  var rootH = document.querySelector('[data-exercice="humeur"]');
  if (rootH) (function (root) {
    var cfg = JSON.parse(root.dataset.config), user = root.dataset.user || 'anon';
    var niveaux = cfg.niveaux, MAX = cfg.maxEmotions || 5, urls = cfg.urls || {};
    var KEY = 'vitacalc-conseils-humeur:' + user, OLD_KEY = 'vitacalc-conseils-humeur';
    var row = qs(root, '[data-moods]'), descEl = qs(root, '[data-mood-desc]'), emoBox = qs(root, '[data-emotions]');
    var famEl = qs(root, '[data-families]'), moreBtn = qs(root, '[data-more]'), pickedEl = qs(root, '[data-picked]');
    var result = qs(root, '[data-mood-result]'), daysEl = qs(root, '[data-mood-days]'), summaryEl = qs(root, '[data-mood-summary]');
    var state = { niveau: -1, emotions: [], offset: 0, shift: 0, all: false };
    var FRAGILES = ['seul', 'decourage', 'vide', 'epuise', 'isole', 'depasse'];

    function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

    /* Journal : { 'AAAA-MM-JJ': { n: niveau 1..5, e: [émotions] } }, 70 jours au plus. L'ancien format (indice 0..4) est converti. */
    function journal() {
      var j = getJson(KEY);
      if (!Object.keys(j).length) {
        var old = getJson(OLD_KEY);
        Object.keys(old).forEach(function (k) { if (typeof old[k] === 'number') j[k] = { n: 5 - old[k], e: [] }; });
      }
      return j;
    }
    function remember() {
      var j = journal(), keys;
      j[dayKey(new Date())] = { n: niveaux[state.niveau].n, e: state.emotions.slice() };
      keys = Object.keys(j).sort();
      while (keys.length > 70) delete j[keys.shift()];
      save(KEY, JSON.stringify(j));
    }
    function niveauIndex(n) { for (var i = 0; i < niveaux.length; i++) if (niveaux[i].n === n) return i; return -1; }

    function weighted(list) {
      var w = {}, order = [];
      list.forEach(function (k) { if (!(k in w)) { w[k] = 0; order.push(k); } w[k]++; });
      return order.sort(function (a, b) { return w[b] - w[a]; });
    }
    function pool() {
      var lvl = niveaux[state.niveau], slugs = [];
      state.emotions.forEach(function (k) { slugs = slugs.concat(cfg.emotions[k].slugs); });
      if (!slugs.length) slugs = lvl.slugs.slice();
      var items = [];
      weighted(slugs).forEach(function (s) { (cfg.conseils[s] || []).forEach(function (c) { items.push(c); }); });
      if (!items.length) items = [{ titre: lvl.repli[0], contenu: lvl.repli[1], categorie: '' }];
      return items;
    }

    function renderFamilies() {
      var lvl = niveaux[state.niveau], order = lvl.familles.slice();
      Object.keys(cfg.familles).forEach(function (k) { if (order.indexOf(k) < 0) order.push(k); });
      var visible = state.all ? order.length : 2;
      famEl.innerHTML = '';
      order.forEach(function (fk, idx) {
        if (idx >= visible) return;
        var f = cfg.familles[fk], box = document.createElement('div');
        box.className = 'mood-fam';
        box.innerHTML = '<h3><span aria-hidden="true">' + f.icone + '</span> ' + esc(f.label) + '</h3><div class="mood-chips"></div>';
        var chips = box.lastChild;
        f.emotions.forEach(function (m) {
          var b = document.createElement('button');
          b.type = 'button';
          b.className = 'mood-chip' + (state.emotions.indexOf(m.cle) >= 0 ? ' is-active' : '');
          b.setAttribute('aria-pressed', state.emotions.indexOf(m.cle) >= 0 ? 'true' : 'false');
          b.textContent = m.label;
          b.addEventListener('click', function () { toggle(m.cle); });
          chips.appendChild(b);
        });
        famEl.appendChild(box);
      });
      moreBtn.hidden = order.length <= 2;
      moreBtn.textContent = state.all ? 'Voir moins d’émotions' : 'Voir plus d’émotions (' + (order.length - 2) + ' familles)';
    }

    function renderResult() {
      var lvl = niveaux[state.niveau];
      qs(root, '[data-mood-message]').textContent = lvl.message;
      pickedEl.textContent = state.emotions.length
        ? 'Choisi : ' + state.emotions.map(function (k) { return cfg.emotions[k].label; }).join(', ') + ' (' + state.emotions.length + '/' + MAX + ')'
        : 'Aucun mot choisi : le conseil s’appuie sur votre niveau.';

      qs(root, '[data-mood-tips]').innerHTML = state.emotions.slice(0, 3).map(function (k) {
        var m = cfg.emotions[k];
        return '<li><strong>' + esc(m.label) + '</strong> ' + esc(m.astuce) + '</li>';
      }).join('');

      var items = pool(), c = items[(state.offset + state.shift) % items.length];
      qs(root, '[data-mood-cat]').textContent = c.categorie || 'Conseil du jour';
      qs(root, '[data-mood-title]').textContent = c.titre;
      qs(root, '[data-mood-text]').textContent = c.contenu;
      qs(root, '[data-mood-other]').hidden = items.length < 2;

      var exos = weighted(state.emotions.map(function (k) { return cfg.emotions[k].exercice; })).slice(0, 2);
      if (!exos.length) exos = [lvl.exercice];
      qs(root, '[data-mood-exos]').innerHTML = exos.map(function (k, i) {
        return '<a class="button ' + (i === 0 ? 'button-primary' : 'button-secondary') + '" href="' + esc(urls[k] || '#') + '">' + esc(cfg.exercices[k]) + ' →</a>';
      }).join(' ');

      var soutien = lvl.soutien, sup = qs(root, '[data-mood-support]');
      if (state.emotions.some(function (k) { return FRAGILES.indexOf(k) >= 0; })) soutien = Math.max(soutien, 1);
      sup.hidden = soutien === 0;
      sup.className = 'mood-support' + (soutien === 2 ? ' is-strong' : '');
      sup.textContent = soutien === 2
        ? 'Vous traversez un moment difficile : parlez-en à une personne de confiance. Si vous vous sentez en danger ou avez des idées noires, contactez sans attendre les urgences de votre pays ou un professionnel de santé.'
        : soutien === 1 ? 'Si ce ressenti dure plusieurs jours, parlez-en à un proche ou à un professionnel de santé.' : '';
      result.hidden = false;
    }

    function renderWeek() {
      var j = journal(), now = new Date(), count = 0, sum = {}, mots = [];
      daysEl.innerHTML = '';
      for (var k = 6; k >= 0; k--) {
        var d = new Date(now); d.setDate(now.getDate() - k);
        var v = j[dayKey(d)], i = v ? niveauIndex(v.n) : -1, cell = document.createElement('div');
        cell.className = 'mood-day' + (k === 0 ? ' is-today' : '');
        cell.innerHTML = '<span class="mood-day-emoji"></span><small></small>';
        cell.firstChild.textContent = i >= 0 ? niveaux[i].emoji : '·';
        cell.lastChild.textContent = d.toLocaleDateString('fr-FR', { weekday: 'short' });
        if (i >= 0) {
          cell.style.borderColor = niveaux[i].couleur;
          cell.title = niveaux[i].titre + (v.e && v.e.length ? ' · ' + v.e.map(function (x) { return cfg.emotions[x] ? cfg.emotions[x].label : x; }).join(', ') : '');
          count++; sum[v.n] = (sum[v.n] || 0) + 1; mots = mots.concat(v.e || []);
        }
        daysEl.appendChild(cell);
      }
      if (!count) { summaryEl.textContent = 'Aucun check-in cette semaine. Choisissez un smiley pour commencer.'; return; }
      var dom = Object.keys(sum).sort(function (a, b) { return sum[b] - sum[a]; })[0], t = niveaux[niveauIndex(parseInt(dom, 10))];
      var top = weighted(mots)[0];
      summaryEl.textContent = count + ' check-in' + (count > 1 ? 's' : '') + ' cette semaine · humeur la plus fréquente : ' + t.titre + ' (' + t.alias + ')' +
        (top && cfg.emotions[top] ? ' · mot le plus choisi : ' + cfg.emotions[top].label : '') + '.';
    }

    function select(idx, restore) {
      var changed = state.niveau !== idx;
      state.niveau = idx;
      if (!restore && changed) state.emotions = [];
      state.offset = Math.floor(Math.random() * 50); state.shift = 0;
      Array.prototype.forEach.call(row.children, function (el, k) {
        el.classList.toggle('is-active', k === idx);
        el.setAttribute('aria-pressed', k === idx ? 'true' : 'false');
        el.style.setProperty('--mood-color', niveaux[k].couleur);
      });
      var l = niveaux[idx];
      descEl.innerHTML = '<strong>' + esc(l.titre) + ' · ' + esc(l.alias) + '</strong> — ' + esc(l.desc);
      emoBox.hidden = false;
      renderFamilies(); renderResult();
      if (!restore) { remember(); renderWeek(); }
    }
    function toggle(key) {
      var i = state.emotions.indexOf(key);
      if (i >= 0) state.emotions.splice(i, 1);
      else if (state.emotions.length < MAX) state.emotions.push(key);
      else { pickedEl.textContent = MAX + ' mots au maximum : retirez-en un pour en choisir un autre.'; return; }
      state.offset = Math.floor(Math.random() * 50); state.shift = 0;
      renderFamilies(); renderResult(); remember(); renderWeek();
    }

    niveaux.forEach(function (l, i) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'mood-btn';
      b.setAttribute('aria-pressed', 'false');
      b.innerHTML = '<span class="mood-emoji"></span><strong></strong><small></small>';
      b.children[0].textContent = l.emoji;
      b.children[1].textContent = l.titre;
      b.children[2].textContent = l.alias;
      b.addEventListener('click', function () { select(i, false); });
      row.appendChild(b);
    });
    qs(root, '[data-mood-other]').addEventListener('click', function () { state.shift++; renderResult(); });
    moreBtn.addEventListener('click', function () { state.all = !state.all; renderFamilies(); });

    var today = journal()[dayKey(new Date())];
    if (today && niveauIndex(today.n) >= 0) {
      state.emotions = (today.e || []).filter(function (k) { return cfg.emotions[k]; });
      select(niveauIndex(today.n), true);
    }
    renderWeek();
  })(rootH);
})();
