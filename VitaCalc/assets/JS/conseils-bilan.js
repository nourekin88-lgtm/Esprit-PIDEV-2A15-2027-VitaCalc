/* Bilan mensuel du module Conseils : eau, sommeil, humeur et exercices, calculés depuis les suivis gardés dans
   le navigateur (aucune table ni attribut en base de données). Dépend de conseils-exercices.js (window.VitaExo). */
(function () {
  'use strict';

  var root = document.querySelector('[data-exercice="bilan"]');
  var X = window.VitaExo;
  if (!root || !X) return;

  var read = X.read, save = X.save, pad = X.pad, dayKey = X.dayKey, getJson = X.getJson;
  var cfg = JSON.parse(root.dataset.config), user = root.dataset.user || 'anon';
  var S = cfg.sommeil, urls = cfg.urls || {};
  var KEYS = {
    humeur: 'vitacalc-conseils-humeur:' + user, nuits: 'vitacalc-conseils-nuits:' + user,
    act: 'vitacalc-conseils-activites:' + user, rythme: 'vitacalc-conseils-rythme:' + user,
    eauPrefix: 'vitacalc-conseils-eau:' + user + ':'
  };
  var body = document.querySelector('[data-bilan-body]'), monthLabel = document.querySelector('[data-month-label]');
  var now = new Date(), view = { y: now.getFullYear(), m: now.getMonth() };
  var COLORS = { eau: '#2f8fc9', sommeil: '#6f6bd8', humeur: '#f2b36d', exo: '#1c6349' };

  function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function mins(v) { var m = /^(\d{1,2}):(\d{2})$/.exec(v || ''); return m ? parseInt(m[1], 10) * 60 + parseInt(m[2], 10) : null; }
  function norm(m) { return ((Math.round(m) % 1440) + 1440) % 1440; }
  function hm(m) { m = norm(m); return pad(Math.floor(m / 60)) + ':' + pad(m % 60); }
  function dur(m) { m = Math.max(0, Math.round(m)); return Math.floor(m / 60) + ' h ' + pad(m % 60); }
  function eauKey(d) { return KEYS.eauPrefix + d.getFullYear() + '-' + (d.getMonth() + 1) + '-' + d.getDate(); }
  function avg(a) { return a.length ? a.reduce(function (s, v) { return s + v; }, 0) / a.length : 0; }
  function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
  function niveau(n) { for (var i = 0; i < cfg.niveaux.length; i++) if (cfg.niveaux[i].n === n) return cfg.niveaux[i]; return null; }
  function link(key, label) { return urls[key] ? ' <a class="text-link" href="' + esc(urls[key]) + '">' + esc(label || cfg.labels[key]) + ' →</a>' : ''; }

  function humeurJournal() {
    var j = getJson(KEYS.humeur);
    if (!Object.keys(j).length) {
      var old = getJson('vitacalc-conseils-humeur');
      Object.keys(old).forEach(function (k) { if (typeof old[k] === 'number') j[k] = { n: 5 - old[k], e: [] }; });
    }
    return j;
  }

  /* ---------- Lecture des suivis du mois ---------- */
  function collect(y, m) {
    var n = new Date(y, m + 1, 0).getDate(), hum = humeurJournal(), nuits = getJson(KEYS.nuits), act = getJson(KEYS.act);
    var endToday = new Date(); endToday.setHours(23, 59, 59, 999);
    var days = [];
    for (var d = 1; d <= n; d++) {
      var date = new Date(y, m, d), key = dayKey(date), raw = read(eauKey(date)), nuit = nuits[key], eff = null, c = null;
      if (nuit && mins(nuit.c) !== null && mins(nuit.r) !== null) { c = mins(nuit.c); eff = Math.max(0, norm(mins(nuit.r) - c) - S.latence); }
      days.push({
        d: d, key: key, date: date, future: date > endToday,
        eau: raw === null ? null : (parseInt(raw, 10) || 0),
        hum: hum[key] || null, eff: eff, coucher: c, act: act[key] || null
      });
    }
    return days;
  }

  function stats(days) {
    var goal = cfg.objectifEau, st = {};
    var eauDays = days.filter(function (x) { return x.eau !== null; });
    var run = 0, best = 0;
    days.forEach(function (x) { if (x.eau !== null && x.eau >= goal) { run++; best = Math.max(best, run); } else run = 0; });
    st.eau = {
      n: eauDays.length, goal: goal, avg: avg(eauDays.map(function (x) { return x.eau; })),
      reached: eauDays.filter(function (x) { return x.eau >= goal; }).length, best: best,
      litres: eauDays.reduce(function (s, x) { return s + x.eau; }, 0) * cfg.verreMl / 1000,
      score: eauDays.length ? avg(eauDays.map(function (x) { return Math.min(x.eau / goal, 1); })) * 100 : null
    };
    var nights = days.filter(function (x) { return x.eff !== null; });
    st.sommeil = {
      n: nights.length, avg: avg(nights.map(function (x) { return x.eff; })),
      ok: nights.filter(function (x) { return x.eff >= S.mini; }).length,
      deficit: nights.reduce(function (s, x) { return s + Math.max(0, S.cible - x.eff); }, 0),
      bed: nights.length ? norm(avg(nights.map(function (x) { return norm(x.coucher - 1080); })) + 1080) : null,
      score: nights.length ? avg(nights.map(function (x) { return x.eff > S.maxi ? 85 : Math.min(x.eff / S.cible, 1) * 100; })) : null
    };
    var hs = days.filter(function (x) { return x.hum; }), dist = { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 }, mots = {};
    hs.forEach(function (x) { dist[x.hum.n]++; (x.hum.e || []).forEach(function (k) { mots[k] = (mots[k] || 0) + 1; }); });
    var half = Math.floor(hs.length / 2), trend = 0;
    if (hs.length >= 4) trend = avg(hs.slice(half).map(function (x) { return x.hum.n; })) - avg(hs.slice(0, half).map(function (x) { return x.hum.n; }));
    st.humeur = {
      n: hs.length, avg: avg(hs.map(function (x) { return x.hum.n; })), dist: dist, trend: trend,
      top: Object.keys(mots).sort(function (a, b) { return mots[b] - mots[a]; }).slice(0, 6).map(function (k) { return [k, mots[k]]; }),
      score: hs.length ? (avg(hs.map(function (x) { return x.hum.n; })) - 1) / 4 * 100 : null
    };
    var by = { respiration: 0, posture: 0, relaxation: 0 }, active = 0;
    days.forEach(function (x) {
      if (!x.act) return;
      var t = 0;
      Object.keys(by).forEach(function (k) { by[k] += x.act[k] || 0; t += x.act[k] || 0; });
      if (t) active++;
    });
    var total = by.respiration + by.posture + by.relaxation;
    st.exo = { by: by, total: total, active: active, score: Math.min(total / cfg.cibleSeances, 1) * 100 };

    /* Lien sommeil ↔ humeur : humeur moyenne les jours qui suivent une nuit assez longue ou trop courte. */
    var longs = [], courts = [];
    days.forEach(function (x) { if (x.hum && x.eff !== null) (x.eff >= S.mini ? longs : courts).push(x.hum.n); });
    st.lien = (longs.length >= 3 && courts.length >= 3) ? { longs: avg(longs), courts: avg(courts) } : null;
    return st;
  }

  function globalScore(st) {
    var parts = [], w = { eau: 0.3, sommeil: 0.3, humeur: 0.2, exo: 0.2 };
    ['eau', 'sommeil', 'humeur'].forEach(function (k) { if (st[k].score !== null) parts.push([k, st[k].score]); });
    if (parts.length) parts.push(['exo', st.exo.score]);
    if (!parts.length) return null;
    var tw = parts.reduce(function (s, p) { return s + w[p[0]]; }, 0);
    return Math.round(parts.reduce(function (s, p) { return s + p[1] * w[p[0]]; }, 0) / tw);
  }

  /* ---------- Série en cours : jours d'affilée avec au moins un suivi ---------- */
  function streak() {
    var hum = humeurJournal(), nuits = getJson(KEYS.nuits), act = getJson(KEYS.act), n = 0, d = new Date();
    function has(date) { var k = dayKey(date); return hum[k] || nuits[k] || act[k] || read(eauKey(date)) !== null; }
    if (!has(d)) d.setDate(d.getDate() - 1);       // la journée en cours n'a pas encore besoin d'être remplie
    while (n < 400 && has(d)) { n++; d.setDate(d.getDate() - 1); }
    return n;
  }

  /* ---------- Graphiques ---------- */
  function donut(score) {
    var r = 52, c = 2 * Math.PI * r, off = c * (1 - (score || 0) / 100);
    var col = score === null ? '#cfe3d5' : score >= 80 ? '#2f9e6b' : score >= 60 ? '#8fcf6b' : score >= 40 ? '#f4c95d' : '#f08a5d';
    return '<svg class="donut" viewBox="0 0 130 130" role="img" aria-label="Score d’équilibre : ' + (score === null ? 'pas encore de données' : score + ' sur 100') + '">' +
      '<circle cx="65" cy="65" r="' + r + '" fill="none" stroke="#e6efe8" stroke-width="12"/>' +
      '<circle class="donut-arc" cx="65" cy="65" r="' + r + '" fill="none" stroke="' + col + '" stroke-width="12" stroke-linecap="round" stroke-dasharray="' + c.toFixed(1) + '" stroke-dashoffset="' + off.toFixed(1) + '" transform="rotate(-90 65 65)"/>' +
      '<text x="65" y="64" text-anchor="middle" class="donut-num">' + (score === null ? '–' : score) + '</text><text x="65" y="84" text-anchor="middle" class="donut-sub">sur 100</text></svg>';
  }

  function barChart(days, opt) {
    var W = 700, H = 170, L = 34, R = 8, T = 14, B = 26, pw = W - L - R, ph = H - T - B, bw = pw / days.length;
    var svg = '<svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="' + esc(opt.label) + '">';
    if (opt.band) svg += '<rect x="' + L + '" y="' + (T + ph - opt.band[1] / opt.max * ph).toFixed(1) + '" width="' + pw + '" height="' + ((opt.band[1] - opt.band[0]) / opt.max * ph).toFixed(1) + '" fill="#2f9e6b" opacity=".12"/>';
    if (opt.line !== undefined) {
      var yl = T + ph - opt.line / opt.max * ph;
      svg += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + yl.toFixed(1) + '" y2="' + yl.toFixed(1) + '" stroke="#1c6349" stroke-width="1.5" stroke-dasharray="5 4"/><text class="ch-label" x="' + (L - 6) + '" y="' + (yl + 4).toFixed(1) + '" text-anchor="end">' + opt.lineLabel + '</text>';
    }
    svg += '<line class="ch-grid" x1="' + L + '" x2="' + (W - R) + '" y1="' + (T + ph) + '" y2="' + (T + ph) + '"/>';
    days.forEach(function (x, i) {
      var v = opt.value(x), cx = L + i * bw;
      if (x.d === 1 || x.d % 5 === 0) svg += '<text class="ch-label" x="' + (cx + bw / 2).toFixed(1) + '" y="' + (H - 8) + '" text-anchor="middle">' + x.d + '</text>';
      if (v === null) { svg += '<circle cx="' + (cx + bw / 2).toFixed(1) + '" cy="' + (T + ph - 3) + '" r="1.6" fill="#cfd9d1"/>'; return; }
      var h = Math.max(3, clamp(v, 0, opt.max) / opt.max * ph);
      svg += '<rect x="' + (cx + bw * 0.16).toFixed(1) + '" y="' + (T + ph - h).toFixed(1) + '" width="' + (bw * 0.68).toFixed(1) + '" height="' + h.toFixed(1) + '" rx="2.5" fill="' + opt.color(v) + '"><title>' + esc(opt.tip(x, v)) + '</title></rect>';
    });
    return svg + '</svg>';
  }

  function moodCalendar(days, year, month) {
    var first = new Date(year, month, 1), lead = (first.getDay() + 6) % 7, html = '<div class="cal" role="img" aria-label="Calendrier des humeurs du mois">';
    ['L', 'M', 'M', 'J', 'V', 'S', 'D'].forEach(function (d) { html += '<span class="cal-h">' + d + '</span>'; });
    for (var i = 0; i < lead; i++) html += '<span class="cal-c is-blank"></span>';
    days.forEach(function (x) {
      var lv = x.hum ? niveau(x.hum.n) : null;
      var tip = lv ? lv.titre + ' (' + lv.alias + ')' + (x.hum.e && x.hum.e.length ? ' · ' + x.hum.e.map(function (k) { return cfg.emotions[k] || k; }).join(', ') : '') : 'Pas de check-in';
      html += '<span class="cal-c' + (lv ? ' has' : '') + (x.future ? ' is-future' : '') + '" title="' + esc(x.d + ' · ' + tip) + '"' + (lv ? ' data-style="background:' + lv.couleur + '33;border-color:' + lv.couleur + '"' : '') + '>' +
        (lv ? '<i>' + lv.emoji + '</i>' : '') + '<b>' + x.d + '</b></span>';
    });
    return html + '</div>';
  }

  function distBar(dist, total) {
    var html = '<div class="dist" role="img" aria-label="Répartition des humeurs du mois">';
    cfg.niveaux.forEach(function (lv) { if (dist[lv.n]) html += '<i data-style="flex:' + dist[lv.n] + ';background:' + lv.couleur + '" title="' + esc(lv.titre + ' : ' + dist[lv.n]) + '"></i>'; });
    html += '</div><ul class="dist-legend">';
    cfg.niveaux.forEach(function (lv) { html += '<li><span data-style="background:' + lv.couleur + '"></span>' + lv.emoji + ' ' + esc(lv.alias) + ' <b>' + dist[lv.n] + '</b></li>'; });
    return html + '</ul>';
  }

  /* ---------- Conseils personnalisés ---------- */
  function insights(st) {
    var out = [], e = st.eau, s = st.sommeil, h = st.humeur, x = st.exo;

    if (!e.n) out.push(['tip', 'Eau', 'Aucun verre noté ce mois-ci. Cliquez sur « J’ai bu un verre » à chaque fois que vous buvez : cela suffit pour suivre votre hydratation.' + link('hydratation')]);
    else if (e.reached / e.n >= 0.8) out.push(['good', 'Eau', 'Objectif atteint ' + e.reached + ' jour' + (e.reached > 1 ? 's' : '') + ' sur ' + e.n + ' suivis, avec ' + e.avg.toFixed(1).replace('.', ',') + ' verres par jour en moyenne : excellente hydratation.']);
    else if (e.avg < e.goal * 0.6) out.push(['warn', 'Eau', 'Vous buvez en moyenne ' + e.avg.toFixed(1).replace('.', ',') + ' verres pour un objectif de ' + e.goal + '. Associez un verre à chaque repas et gardez une bouteille à portée de main.' + link('hydratation')]);
    else out.push(['tip', 'Eau', 'Objectif atteint ' + e.reached + ' jour' + (e.reached > 1 ? 's' : '') + ' sur ' + e.n + ' : vous y êtes presque. Ajoutez un verre en fin d’après-midi.' + link('hydratation')]);

    if (!s.n) out.push(['tip', 'Sommeil', 'Aucune nuit enregistrée. Le coach de rythme vous donne un diagnostic, un plan progressif et enregistre vos nuits pour ce bilan.' + link('sommeil', 'Ouvrir le coach')]);
    else if (s.avg < S.mini) out.push(['warn', 'Sommeil', 'Votre nuit moyenne est de ' + dur(s.avg) + ' pour une cible de ' + dur(S.cible) + ' : il vous manque ' + dur(S.cible - s.avg) + ' par nuit, soit ' + dur(s.deficit) + ' sur le mois. Le plan progressif avance le coucher de 30 minutes toutes les 3 nuits.' + link('sommeil', 'Voir le plan')]);
    else out.push(['good', 'Sommeil', 'Nuit moyenne de ' + dur(s.avg) + ' et ' + s.ok + ' nuit' + (s.ok > 1 ? 's' : '') + ' sur ' + s.n + ' dans la cible : un rythme solide à conserver.']);

    if (!h.n) out.push(['tip', 'Humeur', 'Aucun check-in ce mois-ci. Trente secondes par jour suffisent pour repérer ce qui influence votre moral.' + link('humeur')]);
    else {
      var topKey = h.top.length ? h.top[0][0] : null, topLabel = topKey ? (cfg.emotions[topKey] || topKey) : null;
      if (h.avg < 2.5) out.push(['warn', 'Humeur', 'Votre humeur est plutôt basse ce mois-ci' + (topLabel ? ' (mot le plus fréquent : ' + topLabel.toLowerCase() + ')' : '') + '. Parlez-en à un proche ; si cela dure, un professionnel de santé peut vous aider.' + link('respiration')]);
      else if (h.trend >= 0.5) out.push(['good', 'Humeur', 'Votre humeur progresse au fil du mois (' + h.avg.toFixed(1).replace('.', ',') + ' sur 5 en moyenne)' + (topLabel ? ' ; mot le plus fréquent : ' + topLabel.toLowerCase() : '') + '. Continuez ce qui fonctionne.']);
      else if (h.trend <= -0.5) out.push(['warn', 'Humeur', 'Votre humeur baisse en fin de mois. Pensez à vous accorder des pauses et à respirer.' + link('respiration')]);
      else out.push(['good', 'Humeur', 'Humeur plutôt stable (' + h.avg.toFixed(1).replace('.', ',') + ' sur 5)' + (topLabel ? ' ; mot le plus fréquent : ' + topLabel.toLowerCase() : '') + '.']);
      if ((topKey === 'fatigue' || topKey === 'epuise') && s.n && s.avg < S.mini) out.push(['warn', 'Lien fatigue · sommeil', 'La fatigue revient souvent dans vos humeurs, et vos nuits sont courtes : le lien est probable. Dormir davantage est votre meilleur levier.' + link('sommeil', 'Corriger mon rythme')]);
    }
    if (st.lien && Math.abs(st.lien.longs - st.lien.courts) >= 0.5) {
      out.push([st.lien.longs > st.lien.courts ? 'good' : 'tip', 'Lien sommeil · humeur', 'Les jours qui suivent une nuit d’au moins ' + dur(S.mini) + ', votre humeur est de ' + st.lien.longs.toFixed(1).replace('.', ',') + ' sur 5, contre ' + st.lien.courts.toFixed(1).replace('.', ',') + ' après une nuit plus courte.']);
    }

    if (x.total >= cfg.cibleSeances) out.push(['good', 'Exercices', x.total + ' séances guidées sur ' + x.active + ' jour' + (x.active > 1 ? 's' : '') + ' : la régularité est là.']);
    else if (x.total === 0) out.push(['tip', 'Exercices', 'Aucune séance ce mois-ci. Deux minutes de respiration ou d’étirements suffisent pour commencer.' + link('respiration') + link('posture')]);
    else out.push(['tip', 'Exercices', x.total + ' séance' + (x.total > 1 ? 's' : '') + ' ce mois-ci : visez ' + cfg.cibleSeances + ' (3 par semaine) pour installer l’habitude.' + link('posture') + link('relaxation')]);
    return out;
  }

  function goals(st) {
    var list = [
      ['eau', st.eau.score === null ? 0 : st.eau.score, 'Atteindre l’objectif de ' + cfg.objectifEau + ' verres au moins 5 jours par semaine.'],
      ['sommeil', st.sommeil.score === null ? 0 : st.sommeil.score, 'Dormir au moins ' + dur(S.mini) + ' par nuit, 5 nuits sur 7, en avançant le coucher de 30 minutes toutes les 3 nuits.'],
      ['humeur', st.humeur.score === null ? 0 : Math.min(st.humeur.score, 100) * (st.humeur.n >= 20 ? 1 : 0.5), 'Faire un check-in humeur chaque jour : 30 secondes pour repérer ce qui influence votre moral.'],
      ['exo', st.exo.score, 'Faire au moins 3 séances guidées par semaine (respiration, posture ou relaxation).']
    ];
    return list.sort(function (a, b) { return a[1] - b[1]; }).slice(0, 3);
  }

  /* ---------- Affichage ---------- */
  function monthName() {
    var t = new Date(view.y, view.m, 1).toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' });
    return t.charAt(0).toUpperCase() + t.slice(1);
  }

  function render() {
    var days = collect(view.y, view.m), st = stats(days), score = globalScore(st), sr = streak();
    monthLabel.textContent = monthName();
    var isCurrent = view.y === now.getFullYear() && view.m === now.getMonth();
    root.querySelector('[data-next]').disabled = isCurrent;
    var label = score === null ? 'Pas encore de données' : score >= 80 ? 'Excellent équilibre' : score >= 60 ? 'Bon équilibre' : score >= 40 ? 'À consolider' : 'À relancer';
    var html = '';

    html += '<section class="exo-panel bilan-hero"><div class="bilan-hero-score">' + donut(score) + '<div><h2>' + label + '</h2><p>Équilibre du mois, calculé sur ce que vous avez suivi.</p>' +
      '<p class="streak">' + (sr ? '🔥 Série en cours : <b>' + sr + ' jour' + (sr > 1 ? 's' : '') + '</b> de suivi d’affilée' : 'Aucune série en cours : un suivi aujourd’hui la lance.') + '</p></div></div>' +
      '<ul class="bilan-mini">' + [
        ['Eau', st.eau.score, COLORS.eau], ['Sommeil', st.sommeil.score, COLORS.sommeil], ['Humeur', st.humeur.score, COLORS.humeur], ['Exercices', st.exo.score, COLORS.exo]
      ].map(function (r) {
        return '<li><span>' + r[0] + '</span><div class="mini-bar"><i data-style="width:' + (r[1] === null ? 0 : Math.round(r[1])) + '%;background:' + r[2] + '"></i></div><b>' + (r[1] === null ? '–' : Math.round(r[1]) + ' %') + '</b></li>';
      }).join('') + '</ul></section>';

    html += '<div class="bilan-grid">';
    /* Eau */
    html += '<section class="exo-panel bilan-card"><h2><span class="bc-ico" data-style="background:' + COLORS.eau + '">💧</span> Eau</h2>';
    if (st.eau.n) {
      html += '<ul class="bc-stats"><li><b>' + st.eau.reached + '/' + st.eau.n + '</b><span>jours à l’objectif</span></li><li><b>' + st.eau.avg.toFixed(1).replace('.', ',') + '</b><span>verres par jour</span></li><li><b>' + st.eau.litres.toFixed(1).replace('.', ',') + ' L</b><span>bus au total</span></li><li><b>' + st.eau.best + '</b><span>jours d’affilée (record)</span></li></ul>' +
        barChart(days, { max: Math.max(st.eau.goal * 1.5, 4), label: 'Verres d’eau par jour', line: st.eau.goal, lineLabel: st.eau.goal, value: function (x) { return x.eau; },
          color: function (v) { return v >= st.eau.goal ? '#2f8fc9' : '#8fd6ec'; }, tip: function (x, v) { return x.d + ' : ' + v + ' verre' + (v > 1 ? 's' : '') + ' sur ' + st.eau.goal; } });
    } else html += '<p class="bc-empty">Aucun verre noté ce mois-ci.' + link('hydratation', 'Ouvrir le défi hydratation') + '</p>';
    html += '</section>';
    /* Sommeil */
    html += '<section class="exo-panel bilan-card"><h2><span class="bc-ico" data-style="background:' + COLORS.sommeil + '">🌙</span> Sommeil</h2>';
    if (st.sommeil.n) {
      html += '<ul class="bc-stats"><li><b>' + dur(st.sommeil.avg) + '</b><span>nuit moyenne</span></li><li><b>' + st.sommeil.ok + '/' + st.sommeil.n + '</b><span>nuits ≥ ' + dur(S.mini) + '</span></li><li><b>' + dur(st.sommeil.deficit) + '</b><span>dette cumulée</span></li><li><b>' + hm(st.sommeil.bed) + '</b><span>coucher moyen</span></li></ul>' +
        barChart(days, { max: 600, label: 'Durée de sommeil par nuit', band: [S.mini, S.maxi], value: function (x) { return x.eff; },
          color: function (v) { return v < 240 ? '#d65a5a' : v < 360 ? '#f08a5d' : v < S.mini ? '#f4c95d' : v <= S.maxi ? '#2f9e6b' : '#8fcf6b'; }, tip: function (x, v) { return x.d + ' : ' + dur(v) + ' de sommeil'; } });
      html += '<p class="bc-note">Zone verte : ' + esc(S.plage) + ' de sommeil, d’après votre âge.</p>';
    } else html += '<p class="bc-empty">Aucune nuit enregistrée ce mois-ci.' + link('sommeil', 'Ouvrir le coach de rythme') + '</p>';
    html += '</section>';
    /* Humeur */
    html += '<section class="exo-panel bilan-card"><h2><span class="bc-ico" data-style="background:' + COLORS.humeur + '">🙂</span> Humeur</h2>';
    if (st.humeur.n) {
      var topChips = st.humeur.top.map(function (t) { return '<span class="chip-top">' + esc(cfg.emotions[t[0]] || t[0]) + ' <b>×' + t[1] + '</b></span>'; }).join('');
      html += moodCalendar(days, view.y, view.m) + distBar(st.humeur.dist, st.humeur.n) + (topChips ? '<p class="bc-note">Mots les plus choisis</p><div class="chips-top">' + topChips + '</div>' : '');
    } else html += '<p class="bc-empty">Aucun check-in ce mois-ci.' + link('humeur', 'Faire un check-in') + '</p>';
    html += '</section>';
    /* Exercices */
    html += '<section class="exo-panel bilan-card"><h2><span class="bc-ico" data-style="background:' + COLORS.exo + '">🧘</span> Exercices</h2>';
    if (st.exo.total) {
      var mx = Math.max(1, st.exo.by.respiration, st.exo.by.posture, st.exo.by.relaxation);
      html += '<ul class="bc-stats"><li><b>' + st.exo.total + '</b><span>séances terminées</span></li><li><b>' + st.exo.active + '</b><span>jours actifs</span></li><li><b>' + Math.round(st.exo.score) + ' %</b><span>de l’objectif (' + cfg.cibleSeances + ')</span></li></ul><div class="exo-bars">' +
        ['respiration', 'posture', 'relaxation'].map(function (k) {
          return '<div class="exo-bar"><span>' + esc(cfg.labels[k]) + '</span><div><i data-style="width:' + (st.exo.by[k] / mx * 100).toFixed(0) + '%"></i></div><b>' + st.exo.by[k] + '</b></div>';
        }).join('') + '</div>';
    } else html += '<p class="bc-empty">Aucune séance terminée ce mois-ci.' + link('respiration') + link('posture') + '</p>';
    html += '</section></div>';

    /* Bilan personnalisé */
    var ins = insights(st);
    html += '<section class="exo-panel bilan-advice"><h2>Votre bilan personnalisé</h2><ul class="advice-list">' + ins.map(function (i) {
      return '<li class="adv-' + i[0] + '"><span class="adv-ico" aria-hidden="true">' + (i[0] === 'good' ? '✔' : i[0] === 'warn' ? '!' : '→') + '</span><div><strong>' + esc(i[1]) + '</strong><p>' + i[2] + '</p></div></li>';
    }).join('') + '</ul></section>';
    html += '<section class="exo-panel bilan-goals"><h2>Objectifs pour le mois suivant</h2><ol class="goal-list">' + goals(st).map(function (g) { return '<li>' + esc(g[2]) + '</li>'; }).join('') + '</ol>' +
      '<p class="mood-note">Bilan indicatif et non médical, calculé uniquement à partir de vos propres suivis.</p></section>';
    body.innerHTML = html;
  }

  /* ---------- Données d'exemple et effacement ---------- */
  function rng(seed) { return function () { seed |= 0; seed = seed + 0x6D2B79F5 | 0; var t = Math.imul(seed ^ seed >>> 15, 1 | seed); t = t + Math.imul(t ^ t >>> 7, 61 | t) ^ t; return ((t ^ t >>> 14) >>> 0) / 4294967296; }; }
  function hashUser() { var h = 7; for (var i = 0; i < user.length; i++) h = (h * 31 + user.charCodeAt(i)) | 0; return h; }
  function hasData() {
    var found = false;
    try {
      for (var i = 0; i < localStorage.length; i++) { var k = localStorage.key(i); if (k && (k.indexOf(KEYS.eauPrefix) === 0 || k === KEYS.humeur || k === KEYS.nuits || k === KEYS.act)) found = true; }
    } catch (e) { /* stockage indisponible */ }
    return found;
  }

  function demo() {
    var rand = rng(1234 + hashUser()), N = 45, hum = {}, nuits = {}, act = {}, goal = cfg.objectifEau;
    var POS = ['motive', 'serein', 'apaise', 'confiant', 'reconnaissant', 'fier', 'detendu'], NEU = ['concentre', 'curieux', 'distrait', 'confus'], NEG = ['fatigue', 'stresse', 'anxieux', 'epuise', 'decourage', 'frustre', 'triste'];
    function pick(a, k) { var out = [], c = a.slice(); for (var i = 0; i < k && c.length; i++) out.push(c.splice(Math.floor(rand() * c.length), 1)[0]); return out; }
    for (var back = N - 1; back >= 0; back--) {
      var d = new Date(); d.setDate(d.getDate() - back);
      var key = dayKey(d), prog = (N - 1 - back) / (N - 1);
      if (rand() > 0.1) save(eauKey(d), String(clamp(Math.round(goal * (0.45 + 0.5 * prog + (rand() - 0.5) * 0.4)), 0, goal + 3)));
      if (rand() > 0.12) {
        var n = clamp(Math.round(2.4 + 1.5 * prog + (rand() - 0.5) * 2.4), 1, 5);
        hum[key] = { n: n, e: pick(n >= 4 ? POS : n === 3 ? NEU : NEG, 1 + Math.floor(rand() * 3)) };
      }
      if (rand() > 0.15) {
        var total = clamp(Math.round(200 + 250 * prog + (rand() - 0.5) * 90), 150, 600), c = 1410 + Math.round((rand() - 0.5) * 60) - Math.round(prog * 45);
        nuits[key] = { c: hm(c), r: hm(c + total) };
      }
      if (rand() > 0.45) {
        var t = ['respiration', 'posture', 'relaxation'][Math.floor(rand() * 3)], o = {};
        o[t] = 1 + (rand() > 0.7 ? 1 : 0);
        act[key] = o;
      }
    }
    save(KEYS.humeur, JSON.stringify(hum)); save(KEYS.nuits, JSON.stringify(nuits)); save(KEYS.act, JSON.stringify(act));
  }

  function clearAll() {
    var rm = [];
    try {
      for (var i = 0; i < localStorage.length; i++) { var k = localStorage.key(i); if (k && (k.indexOf(KEYS.eauPrefix) === 0 || k === KEYS.humeur || k === KEYS.nuits || k === KEYS.act || k === KEYS.rythme)) rm.push(k); }
      rm.forEach(function (k) { localStorage.removeItem(k); });
    } catch (e) { /* stockage indisponible */ }
  }

  var msg = root.querySelector('[data-demo-msg]'), demoBtn = root.querySelector('[data-demo]'), clearBtn = root.querySelector('[data-clear]');
  var armed = null;
  function arm(btn, text, action) {
    if (armed && armed.btn === btn) { clearTimeout(armed.t); btn.innerHTML = armed.html; armed = null; action(); return; }
    if (armed) { clearTimeout(armed.t); armed.btn.innerHTML = armed.html; }
    armed = { btn: btn, html: btn.innerHTML, t: setTimeout(function () { btn.innerHTML = armed.html; armed = null; msg.textContent = ''; }, 5000) };
    btn.textContent = 'Confirmer';
    msg.textContent = text;
  }
  demoBtn.addEventListener('click', function () {
    var go = function () { demo(); view = { y: now.getFullYear(), m: now.getMonth() }; render(); msg.textContent = 'Données d’exemple chargées sur 45 jours (démonstration). Vous pouvez les effacer ci-dessous.'; };
    if (hasData()) arm(demoBtn, 'Cela remplacera vos suivis d’humeur, de sommeil et d’exercices ainsi que ceux des 45 derniers jours d’eau. Cliquez à nouveau pour confirmer.', go); else go();
  });
  clearBtn.addEventListener('click', function () {
    arm(clearBtn, 'Cela efface tous vos suivis (eau, humeur, sommeil, exercices) de cet appareil. Cliquez à nouveau pour confirmer.', function () { clearAll(); render(); msg.textContent = 'Vos suivis ont été effacés de cet appareil.'; });
  });

  root.querySelector('[data-prev]').addEventListener('click', function () { view.m--; if (view.m < 0) { view.m = 11; view.y--; } render(); });
  root.querySelector('[data-next]').addEventListener('click', function () { if (view.y === now.getFullYear() && view.m === now.getMonth()) return; view.m++; if (view.m > 11) { view.m = 0; view.y++; } render(); });
  root.querySelector('[data-print]').addEventListener('click', function () { window.print(); });
  render();
})();
