/* Exercices guidés du module Conseils : confettis, rappel de pause, respiration guidée, pause posture et défi hydratation. */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  function qs(root, sel) { return root.querySelector(sel); }
  function save(key, value) { try { localStorage.setItem(key, value); } catch (e) { /* stockage indisponible */ } }
  function read(key) { try { return localStorage.getItem(key); } catch (e) { return null; } }

  /* ---------- Confettis ---------- */
  var COLORS = ['#1c6349', '#4fa77b', '#9bd3b0', '#f4c95d', '#f08a5d', '#7cc6e8', '#ffffff'];

  function confetti() {
    if (reduceMotion) return;
    var canvas = document.createElement('canvas');
    canvas.className = 'confetti-canvas';
    canvas.setAttribute('aria-hidden', 'true');
    document.body.appendChild(canvas);
    var ctx = canvas.getContext('2d');
    var dpr = window.devicePixelRatio || 1;
    var W = window.innerWidth, H = window.innerHeight;
    canvas.width = W * dpr;
    canvas.height = H * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    var parts = [], frames = 0;
    function add(x, y, angle, speed) {
      parts.push({
        x: x, y: y, vx: Math.cos(angle) * speed, vy: Math.sin(angle) * speed,
        w: 6 + Math.random() * 6, h: 4 + Math.random() * 7, rot: Math.random() * 6.28, vr: (Math.random() - .5) * .4,
        color: COLORS[Math.floor(Math.random() * COLORS.length)], round: Math.random() < .25,
        life: 0, ttl: 150 + Math.random() * 90, sway: Math.random() * 6.28
      });
    }
    function burst(x, y, n, spread, power) {
      for (var i = 0; i < n; i++) add(x, y, -Math.PI / 2 + (Math.random() - .5) * spread, power * (.5 + Math.random() * .7));
    }
    burst(W * .15, H * .8, 70, 1.2, 17);
    burst(W * .85, H * .8, 70, 1.2, 17);
    setTimeout(function () { burst(W * .5, H * .65, 90, 2.4, 15); }, 350);

    (function frame() {
      ctx.clearRect(0, 0, W, H);
      if (frames < 100 && frames % 3 === 0) {          // pluie légère depuis le haut
        for (var k = 0; k < 4; k++) add(Math.random() * W, -10, Math.PI / 2 + (Math.random() - .5), 2 + Math.random() * 2);
      }
      frames++;
      parts = parts.filter(function (p) {
        p.vy += .32; p.vx *= .99; p.vy *= .992;
        p.x += p.vx + Math.sin(p.sway + p.life * .08) * .6;
        p.y += p.vy; p.rot += p.vr; p.life++;
        if (p.life > p.ttl || p.y > H + 30) return false;
        ctx.save();
        ctx.globalAlpha = p.life > p.ttl - 40 ? Math.max(0, (p.ttl - p.life) / 40) : 1;
        ctx.translate(p.x, p.y);
        ctx.rotate(p.rot);
        ctx.fillStyle = p.color;
        if (p.round) { ctx.beginPath(); ctx.arc(0, 0, p.w / 2, 0, 6.28); ctx.fill(); }
        else ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
        ctx.restore();
        return true;
      });
      if (parts.length || frames < 100) requestAnimationFrame(frame);
      else canvas.remove();
    })();
  }

  /* ---------- Journal commun (partagé avec conseils-bienetre.js et conseils-bilan.js) ----------
     Tout reste dans le navigateur de la personne : aucune table ni attribut en base de données. */
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function dayKey(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function getJson(key) {
    try { var v = JSON.parse(read(key)); return v && typeof v === 'object' ? v : {}; } catch (e) { return {}; }
  }
  function logActivity(user, type) {
    var key = 'vitacalc-conseils-activites:' + (user || 'anon'), j = getJson(key), day = dayKey(new Date());
    j[day] = j[day] || {};
    j[day][type] = (j[day][type] || 0) + 1;
    save(key, JSON.stringify(j));
  }
  /* ---------- Styles calculés compatibles avec la politique de sécurité (CSP) du site ----------
     La CSP « default-src 'self' » bloque les attributs style="…" écrits dans le HTML. Les scripts du module
     écrivent donc data-style="…", et ce bloc l'applique par l'API CSSOM (element.style), qui reste autorisée. */
  function applyStyles(scope) {
    if (!scope || !scope.querySelectorAll) return;
    var list = scope.matches && scope.matches('[data-style]') ? [scope] : [];
    Array.prototype.push.apply(list, scope.querySelectorAll('[data-style]'));
    list.forEach(function (el) {
      el.style.cssText += ';' + el.getAttribute('data-style');
      el.removeAttribute('data-style');
    });
  }
  applyStyles(document);
  if (window.MutationObserver) {
    new MutationObserver(function (records) {
      records.forEach(function (r) { Array.prototype.forEach.call(r.addedNodes, function (n) { if (n.nodeType === 1) applyStyles(n); }); });
    }).observe(document.documentElement, { childList: true, subtree: true });
  }

  window.VitaExo = { confetti: confetti, read: read, save: save, pad: pad, dayKey: dayKey, getJson: getJson, logActivity: logActivity, applyStyles: applyStyles };


  /* ---------- Rappel de pause posture ----------
     Programmé depuis l'écran de fin de la pause posture. Il se déclenche tant qu'une page Conseils est ouverte
     dans le navigateur, ou à la prochaine visite d'une page Conseils si l'heure est passée. */
  var REMIND_KEY = 'vitacalc-conseils-rappel-posture';
  var POSTURE_URL = 'index.php?page=conseils&exercice=posture';

  function showReminder() {
    if (document.querySelector('.posture-toast')) return;
    var box = document.createElement('div');
    box.className = 'posture-toast';
    box.setAttribute('role', 'status');
    box.innerHTML = '<strong>C’est l’heure de votre pause posture</strong><span>Deux minutes pour étirer nuque, épaules et dos.</span>';
    var go = document.createElement('a');
    go.className = 'button button-primary';
    go.href = POSTURE_URL;
    go.textContent = 'Faire la pause';
    var close = document.createElement('button');
    close.type = 'button';
    close.className = 'button button-secondary';
    close.textContent = 'Plus tard';
    close.addEventListener('click', function () { box.remove(); });
    box.appendChild(go);
    box.appendChild(close);
    document.body.appendChild(box);
    try {
      if ('Notification' in window && Notification.permission === 'granted') {
        new Notification('VitaCalc', { body: 'C’est l’heure de votre pause posture.', lang: 'fr' });
      }
    } catch (e) { /* notification indisponible */ }
  }
  function checkReminder() {
    var due = parseInt(read(REMIND_KEY), 10);
    if (!due) return;
    var left = due - Date.now();
    if (left <= 0) {
      try { localStorage.removeItem(REMIND_KEY); } catch (e) { /* stockage indisponible */ }
      showReminder();
    } else {
      setTimeout(checkReminder, Math.min(left + 500, 2147483000));
    }
  }
  checkReminder();

  /* ---------- Mini-suivi d'eau dans l'onglet Hydratation (même compteur que le défi complet) ---------- */
  document.querySelectorAll('[data-eau-mini]').forEach(function (root) {
    var goal = parseInt(root.dataset.goal, 10) || 8;
    var d = new Date();
    var key = 'vitacalc-conseils-eau:' + (root.dataset.user || 'anon') + ':' + d.getFullYear() + '-' + (d.getMonth() + 1) + '-' + d.getDate();
    var count = Math.max(0, parseInt(read(key), 10) || 0);
    var dots = qs(root, '[data-eau-dots]'), countEl = qs(root, '[data-eau-count]'), addBtn = qs(root, '[data-eau-add]');

    function render(newIndex) {
      dots.innerHTML = '';
      for (var i = 0; i < goal; i++) {
        var g = document.createElement('i');
        g.className = 'mini-glass' + (i < count ? ' is-full' : '') + (i === newIndex ? ' is-new' : '');
        dots.appendChild(g);
      }
      countEl.textContent = count;
      root.classList.toggle('is-done', count >= goal);
    }
    addBtn.addEventListener('click', function () {
      if (count >= 40) return;
      count++;
      save(key, String(count));
      render(count - 1);
      if (count === goal) confetti();
    });
    render();
  });

  /* ---------- Respiration guidée ---------- */
  var rootB = document.querySelector('[data-exercice="respiration"]');
  if (rootB) (function (root) {
    var config = JSON.parse(root.dataset.config);
    var techKey = config.technique, minutes = config.minutes;
    var state = 'idle', raf = 0, readyTimer = 0, t0 = 0, pausedAt = 0, lastPhase = -1, scale = .62, lock = null;
    var CIRC = 590.6;

    var orbWrap = qs(root, '[data-orbwrap]'), labelEl = qs(root, '[data-phase-label]'), countEl = qs(root, '[data-phase-count]');
    var timerEl = qs(root, '[data-timer]'), ring = qs(root, '[data-ring]'), pipsEl = qs(root, '[data-pips]');
    var liveEl = qs(root, '[data-live]'), hintEl = qs(root, '[data-hint]'), tagEl = qs(root, '[data-tagline]');
    var pauseBtn = qs(root, '[data-pause]'), pauseText = qs(root, '[data-pause-text]');
    var chipsTech = qs(root, '[data-chips-tech]'), chipsMin = qs(root, '[data-chips-min]');

    function phases() {
      return config.techniques[techKey].phases.map(function (p) { return { label: p[0], d: p[1], type: p[2] }; });
    }
    function cycleLength() { return phases().reduce(function (s, p) { return s + p.d; }, 0); }
    function fmt(sec) {
      sec = Math.max(0, Math.ceil(sec));
      return Math.floor(sec / 60) + ':' + ('0' + (sec % 60)).slice(-2);
    }
    function setState(s) { state = s; root.dataset.state = s; }
    function setOrb(target, dur) {
      scale = target;
      orbWrap.style.setProperty('--scale', target);
      orbWrap.style.setProperty('--dur', dur + 's');
    }

    function buildChips() {
      chipsTech.innerHTML = '';
      Object.keys(config.techniques).forEach(function (key) {
        var t = config.techniques[key], b = document.createElement('button');
        b.type = 'button';
        b.className = 'exo-chip' + (key === techKey ? ' is-active' : '');
        b.innerHTML = '<span></span><small></small>';
        b.firstChild.textContent = t.label;
        b.lastChild.textContent = t.short;
        b.addEventListener('click', function () { techKey = key; buildChips(); preview(); });
        chipsTech.appendChild(b);
      });
      chipsMin.innerHTML = '';
      config.durees.forEach(function (m) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'exo-chip' + (m === minutes ? ' is-active' : '');
        b.textContent = m + ' min';
        b.addEventListener('click', function () { minutes = m; buildChips(); preview(); });
        chipsMin.appendChild(b);
      });
    }
    function buildPips() {
      pipsEl.innerHTML = '';
      phases().forEach(function () { var s = document.createElement('span'); s.className = 'pip'; pipsEl.appendChild(s); });
    }
    function preview() {                                 // écran de départ : durée et technique choisies
      tagEl.textContent = config.techniques[techKey].tagline;
      timerEl.textContent = fmt(minutes * 60);
      ring.style.strokeDashoffset = 0;
      buildPips();
    }

    function setPhase(i, remain) {
      var p = phases()[i];
      lastPhase = i;
      labelEl.textContent = p.label;
      orbWrap.dataset.phase = p.type;
      if (p.type === 'in') setOrb(1, remain);
      else if (p.type === 'out') setOrb(.62, remain);
      else setOrb(scale, .2);
      Array.prototype.forEach.call(pipsEl.children, function (el, k) { el.classList.toggle('is-on', k === i); });
      liveEl.textContent = p.label;
    }

    function update(elapsed) {
      var list = phases(), pos = elapsed % cycleLength(), acc = 0, i = 0;
      while (i < list.length - 1 && pos >= acc + list[i].d) { acc += list[i].d; i++; }
      var remain = list[i].d - (pos - acc);
      if (i !== lastPhase) setPhase(i, remain);
      countEl.textContent = Math.ceil(remain);
      timerEl.textContent = fmt(minutes * 60 - elapsed);
      ring.style.strokeDashoffset = (CIRC * Math.min(1, elapsed / (minutes * 60))).toFixed(1);
    }

    function frame(now) {
      if (state !== 'run') return;
      var elapsed = (now - t0) / 1000;
      if (elapsed >= minutes * 60) { finish(); return; }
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
      hintEl.textContent = '';
      setState('ready');
      wake(true);
      orbWrap.dataset.phase = 'ready';
      labelEl.textContent = 'Installez-vous';
      setOrb(.62, .4);
      var n = 3;
      countEl.textContent = n;
      pauseBtn.disabled = true;
      readyTimer = setInterval(function () {
        n--;
        if (n > 0) { countEl.textContent = n; return; }
        clearInterval(readyTimer);
        pauseBtn.disabled = false;
        t0 = performance.now();
        lastPhase = -1;
        setState('run');
        raf = requestAnimationFrame(frame);
      }, 1000);
    }

    function pause() {
      if (state !== 'run') return;
      cancelAnimationFrame(raf);
      pausedAt = performance.now();
      try { setOrb(new DOMMatrix(getComputedStyle(qs(root, '.orb-body')).transform).a, 0); } catch (e) { /* garde l'échelle */ }
      setState('pause');
      pauseText.textContent = 'Reprendre';
    }
    function resume() {
      t0 += performance.now() - pausedAt;
      lastPhase = -1;
      pauseText.textContent = 'Pause';
      setState('run');
      raf = requestAnimationFrame(frame);
    }

    function stop() {
      cancelAnimationFrame(raf);
      clearInterval(readyTimer);
      wake(false);
      pauseText.textContent = 'Pause';
    }
    function backToStart(message) {
      stop();
      setState('idle');
      delete orbWrap.dataset.phase;
      labelEl.textContent = 'Détendez-vous';
      countEl.textContent = '';
      setOrb(.62, .6);
      lastPhase = -1;
      hintEl.textContent = message || '';
      preview();
    }

    function finish() {
      stop();
      var cycles = Math.floor(minutes * 60 / cycleLength());
      var sessions = (parseInt(read('vitacalc-conseils-respiration'), 10) || 0) + 1;
      save('vitacalc-conseils-respiration', String(sessions));
      logActivity(root.dataset.user, 'respiration');
      qs(root, '[data-stat-breaths]').textContent = cycles;
      qs(root, '[data-stat-min]').textContent = minutes;
      qs(root, '[data-stat-sessions]').textContent = sessions;
      setState('done');
      confetti();
      qs(root, '.exo-finish h2').focus();
    }

    qs(root, '[data-start]').addEventListener('click', begin);
    pauseBtn.addEventListener('click', function () { state === 'run' ? pause() : resume(); });
    qs(root, '[data-cancel]').addEventListener('click', function () { backToStart('Exercice annulé. Revenez quand vous voulez.'); });
    qs(root, '[data-again]').addEventListener('click', function () { backToStart(''); });
    document.addEventListener('visibilitychange', function () { if (document.hidden && state === 'run') pause(); });

    buildChips();
    preview();
  })(rootB);

  /* ---------- Pause posture ---------- */
  var rootP = document.querySelector('[data-exercice="posture"]');
  if (rootP) (function (root) {
    var config = JSON.parse(root.dataset.config);
    var etapes = config.etapes.map(function (e) { return { titre: e[0], texte: e[1], d: e[2], move: e[3] }; });
    var total = etapes.reduce(function (sum, e) { return sum + e.d; }, 0);
    var CIRC = 590.6;
    var state = 'idle', raf = 0, readyTimer = 0, t0 = 0, pausedAt = 0, lastStep = -1, lock = null;

    var fig = qs(root, '[data-fig]'), ring = qs(root, '[data-ring]'), timerEl = qs(root, '[data-timer]'), pipsEl = qs(root, '[data-pips]');
    var titleEl = qs(root, '[data-step-title]'), textEl = qs(root, '[data-step-text]'), nextEl = qs(root, '[data-step-next]');
    var hintEl = qs(root, '[data-hint]'), pauseBtn = qs(root, '[data-pause]'), pauseText = qs(root, '[data-pause-text]');
    var remindBtn = qs(root, '[data-remind]'), remindStatus = qs(root, '[data-remind-status]');
    var startTitle = titleEl.textContent, startText = textEl.textContent;

    function fmt(sec) { sec = Math.max(0, Math.ceil(sec)); return Math.floor(sec / 60) + ':' + ('0' + (sec % 60)).slice(-2); }
    function setState(s) { state = s; root.dataset.state = s; }

    function buildPips() {
      pipsEl.innerHTML = '';
      etapes.forEach(function () { var p = document.createElement('span'); p.className = 'pip'; pipsEl.appendChild(p); });
    }
    function preview() {
      fig.dataset.move = 'idle';
      titleEl.textContent = startTitle;
      textEl.textContent = startText;
      nextEl.textContent = '';
      timerEl.textContent = fmt(total);
      ring.style.strokeDashoffset = 0;
      buildPips();
    }
    function setStep(i) {
      var e = etapes[i];
      lastStep = i;
      fig.dataset.move = e.move;
      titleEl.textContent = e.titre;
      textEl.textContent = e.texte;
      nextEl.textContent = i < etapes.length - 1 ? 'Ensuite : ' + etapes[i + 1].titre : 'Dernier mouvement';
      Array.prototype.forEach.call(pipsEl.children, function (el, k) {
        el.classList.toggle('is-on', k === i);
        el.classList.toggle('is-done', k < i);
      });
    }
    function update(elapsed) {
      var acc = 0, i = 0;
      while (i < etapes.length - 1 && elapsed >= acc + etapes[i].d) { acc += etapes[i].d; i++; }
      if (i !== lastStep) setStep(i);
      var remain = etapes[i].d - (elapsed - acc);
      nextEl.dataset.remain = Math.ceil(remain);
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
      hintEl.textContent = '';
      setState('ready');
      wake(true);
      fig.dataset.move = 'idle';
      titleEl.textContent = 'Installez-vous';
      textEl.textContent = 'Dos droit, épaules relâchées. On commence dans quelques secondes.';
      nextEl.textContent = '';
      var n = 3;
      timerEl.textContent = n;
      pauseBtn.disabled = true;
      readyTimer = setInterval(function () {
        n--;
        if (n > 0) { timerEl.textContent = n; return; }
        clearInterval(readyTimer);
        pauseBtn.disabled = false;
        t0 = performance.now();
        lastStep = -1;
        setState('run');
        raf = requestAnimationFrame(frame);
      }, 1000);
    }
    function pause() {
      if (state !== 'run') return;
      cancelAnimationFrame(raf);
      pausedAt = performance.now();
      setState('pause');
      pauseText.textContent = 'Reprendre';
    }
    function resume() {
      t0 += performance.now() - pausedAt;
      pauseText.textContent = 'Pause';
      setState('run');
      raf = requestAnimationFrame(frame);
    }
    function stop() {
      cancelAnimationFrame(raf);
      clearInterval(readyTimer);
      wake(false);
      pauseText.textContent = 'Pause';
    }
    function backToStart(message) {
      stop();
      setState('idle');
      lastStep = -1;
      hintEl.textContent = message || '';
      preview();
    }
    function finish() {
      stop();
      var sessions = (parseInt(read('vitacalc-conseils-posture'), 10) || 0) + 1;
      save('vitacalc-conseils-posture', String(sessions));
      logActivity(root.dataset.user, 'posture');
      qs(root, '[data-stat-steps]').textContent = etapes.length;
      qs(root, '[data-stat-min]').textContent = Math.round(total / 60);
      qs(root, '[data-stat-sessions]').textContent = sessions;
      setState('done');
      confetti();
      qs(root, '.exo-finish h2').focus();
    }

    remindBtn.addEventListener('click', function () {
      var minutes = parseInt(remindBtn.dataset.remind, 10) || 45;
      try { if ('Notification' in window && Notification.permission === 'default') Notification.requestPermission(); } catch (e) { /* facultatif */ }
      save(REMIND_KEY, String(Date.now() + minutes * 60000));
      remindStatus.textContent = 'Rappel programmé dans ' + minutes + ' minutes. Laissez un onglet VitaCalc ouvert pour le recevoir.';
      remindBtn.disabled = true;
      checkReminder();
    });

    qs(root, '[data-start]').addEventListener('click', begin);
    pauseBtn.addEventListener('click', function () { state === 'run' ? pause() : resume(); });
    qs(root, '[data-cancel]').addEventListener('click', function () { backToStart('Pause annulée. Revenez quand vous voulez.'); });
    qs(root, '[data-again]').addEventListener('click', function () { remindBtn.disabled = false; backToStart(''); });
    document.addEventListener('visibilitychange', function () { if (document.hidden && state === 'run') pause(); });
    preview();
  })(rootP);

  /* ---------- Défi hydratation ---------- */
  var rootH = document.querySelector('[data-exercice="hydratation"]');
  if (rootH) (function (root) {
    var goal = parseInt(root.dataset.goal, 10) || 8, glassMl = parseInt(root.dataset.glass, 10) || 250;
    var d = new Date();
    var key = 'vitacalc-conseils-eau:' + (root.dataset.user || 'anon') + ':' + d.getFullYear() + '-' + (d.getMonth() + 1) + '-' + d.getDate();
    var count = Math.max(0, parseInt(read(key), 10) || 0);
    var addBtn = qs(root, '[data-add]'), undoBtn = qs(root, '[data-undo]'), stage = qs(root, '[data-stage]');

    function litres(n) { return (n * glassMl / 1000).toFixed(2).replace(/0$/, '').replace(/\.0$/, '').replace('.', ','); }

    function render(newIndex) {
      root.style.setProperty('--level', Math.min(count / goal, 1));
      qs(root, '[data-count]').textContent = count;
      qs(root, '[data-goal-text]').textContent = goal;
      qs(root, '[data-ml]').textContent = litres(count) + ' L sur ' + litres(goal) + ' L';
      var dots = qs(root, '[data-dots]');
      dots.innerHTML = '';
      for (var i = 0; i < goal; i++) {
        var g = document.createElement('i');
        g.className = 'mini-glass' + (i < count ? ' is-full' : '') + (i === newIndex ? ' is-new' : '');
        dots.appendChild(g);
      }
      undoBtn.disabled = count === 0;
      qs(root, '[data-win]').hidden = count < goal;
    }

    function splash() {
      var pour = qs(root, '[data-pour]');
      for (var i = 0; i < 3; i++) {
        var s = document.createElement('span');
        s.className = 'drop';
        s.style.left = (40 + i * 10 + Math.random() * 4) + '%';
        s.style.animationDelay = (i * 90) + 'ms';
        pour.appendChild(s);
        setTimeout(function (el) { el.remove(); }, 1100, s);
      }
      stage.classList.add('is-splash');
      setTimeout(function () { stage.classList.remove('is-splash'); }, 1000);
    }

    addBtn.addEventListener('click', function () {
      if (count >= 40) return;
      count++;
      save(key, String(count));
      splash();
      render(count - 1);
      if (count === goal) setTimeout(confetti, 600);
    });
    undoBtn.addEventListener('click', function () {
      if (count === 0) return;
      count--;
      save(key, String(count));
      render();
    });
    render();
  })(rootH);
})();
