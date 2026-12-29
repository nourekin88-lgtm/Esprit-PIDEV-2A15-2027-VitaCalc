/* Journal → signaux pour le moteur de conseils personnalisés (module Conseils).
   Lit les suivis gardés dans ce navigateur (nuits, eau, humeur, exercices), en tire des signaux résumés
   (jamais les données brutes), les envoie au serveur, qui les vérifie et les garde en session seulement,
   puis actualise la section « Vos conseils personnalisés ». Gère aussi « Déjà appliqué » / « Pas pour moi »
   et la rotation hebdomadaire des conseils déjà vus. Aucune table ni colonne en base de données. */
(function () {
  'use strict';

  var section = document.getElementById('recommandations');
  if (!section || !window.fetch || !window.JSON) return;
  var cfg;
  try { cfg = JSON.parse(section.getAttribute('data-journal')); } catch (e) { return; }
  var user = cfg.user || 'anon';
  var K = {
    nuits: 'vitacalc-conseils-nuits:' + user, humeur: 'vitacalc-conseils-humeur:' + user,
    act: 'vitacalc-conseils-activites:' + user, eau: 'vitacalc-conseils-eau:' + user + ':',
    vus: 'vitacalc-conseils-vus:' + user, ecartes: 'vitacalc-conseils-ecartes:' + user
  };
  var JOUR = 86400000;

  function read(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function save(k, v) { try { localStorage.setItem(k, v); } catch (e) { /* stockage indisponible */ } }
  function json(k) { try { var v = JSON.parse(read(k)); return v && typeof v === 'object' ? v : {}; } catch (e) { return {}; } }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function jours(n, depuis) {
    var out = [], base = new Date(); base.setHours(12, 0, 0, 0);
    for (var i = depuis || 0; i < (depuis || 0) + n; i++) out.push(new Date(base.getTime() - i * JOUR));
    return out;
  }
  function mins(v) { var m = /^(\d{1,2}):(\d{2})$/.exec(v || ''); return m ? parseInt(m[1], 10) * 60 + parseInt(m[2], 10) : null; }
  /* Semaine ISO, comme date('o-W') côté serveur. */
  function semaine(d) {
    var t = new Date(Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()));
    var j = t.getUTCDay() || 7;
    t.setUTCDate(t.getUTCDate() + 4 - j);
    var debut = new Date(Date.UTC(t.getUTCFullYear(), 0, 1));
    return t.getUTCFullYear() + '-' + pad(Math.ceil(((t - debut) / JOUR + 1) / 7));
  }

  /* ---------- Signaux (le serveur revérifie chaque seuil) ---------- */
  function signaux() {
    var s = {};
    // Nuits des 7 derniers jours : durée effective, heure de coucher, réveil très tôt.
    var nuits = json(K.nuits), courtes = 0, notees = 0, precoces = 0, couchers = [];
    jours(7).forEach(function (d) {
      var n = nuits[iso(d)];
      if (!n) return;
      var c = mins(n.c), r = mins(n.r);
      if (c === null || r === null) return;
      var duree = ((r - c) % 1440 + 1440) % 1440, eff = Math.max(0, duree - (cfg.latence || 15));
      notees++;
      if (eff < cfg.sommeilMini) courtes++;
      if (r >= 120 && r <= 330 && eff < cfg.sommeilMini) precoces++;
      couchers.push(((c - 1080) % 1440 + 1440) % 1440);   // minutes depuis 18 h, pour gérer minuit
    });
    if (notees) {
      s.sommeil_court = [courtes, notees];
      s.reveil_precoce = [precoces, notees];
      var moy = couchers.reduce(function (a, b) { return a + b; }, 0) / couchers.length;
      var ecart = couchers.reduce(function (a, b) { return a + Math.abs(b - moy); }, 0) / couchers.length;
      s.sommeil_irregulier = [Math.min(600, Math.round(ecart)), notees];
    }
    // Eau des 7 derniers jours : seuls les jours notés comptent (un jour sans saisie n'est pas un jour sans boire).
    var bas = 0, joursEau = 0;
    jours(7).forEach(function (d) {
      var v = parseInt(read(K.eau + d.getFullYear() + '-' + (d.getMonth() + 1) + '-' + d.getDate()), 10);
      if (!(v > 0)) return;
      joursEau++;
      if (v < cfg.eauObjectif * 0.6) bas++;
    });
    if (joursEau) s.eau_faible = [bas, joursEau];
    // Séances guidées : 14 derniers jours contre les 14 jours d'avant.
    var act = json(K.act);
    function seances(liste) {
      return liste.reduce(function (t, d) {
        var j = act[iso(d)] || {};
        return t + Object.keys(j).reduce(function (u, k) { return u + (parseInt(j[k], 10) || 0); }, 0);
      }, 0);
    }
    var avant = seances(jours(14, 14)), recent = seances(jours(14));
    if (avant || recent) s.activite_baisse = [Math.min(600, avant), Math.min(600, recent)];
    // Humeur des 7 derniers jours : moyenne (× 10) et émotions de la famille « stress et tension ».
    var hum = json(K.humeur), total = 0, checkins = 0, tension = 0;
    jours(7).forEach(function (d) {
      var h = hum[iso(d)];
      if (!h || !(h.n >= 1 && h.n <= 5)) return;
      checkins++;
      total += h.n;
      (h.e || []).forEach(function (k) { if (cfg.tension.indexOf(k) !== -1) tension++; });
    });
    if (checkins) {
      s.humeur_basse = [Math.round(total / checkins * 10), checkins];
      s.stress_recurrent = [tension, checkins];
    }
    return s;
  }

  /* ---------- Conseils vus (rotation) et écartés ---------- */
  function vusAnciens() {
    var vus = json(K.vus), cette = semaine(new Date()), limite = Date.now() - 28 * JOUR, ids = [];
    Object.keys(vus).forEach(function (id) {
      var v = vus[id];
      if (!v || v.t < limite) { delete vus[id]; return; }
      if (v.s !== cette) ids.push(parseInt(id, 10));
    });
    save(K.vus, JSON.stringify(vus));
    return ids.sort(function (a, b) { return a - b; });
  }
  function ecartes() {
    var e = json(K.ecartes), limite = Date.now() - 30 * JOUR, ids = [];
    Object.keys(e).forEach(function (id) { if (e[id] < limite) delete e[id]; else ids.push(parseInt(id, 10)); });
    save(K.ecartes, JSON.stringify(e));
    return ids.sort(function (a, b) { return a - b; });
  }
  function noterVus(scope) {
    var vus = json(K.vus), cette = semaine(new Date());
    Array.prototype.forEach.call(scope.querySelectorAll('[data-conseil-id]'), function (card) {
      var id = card.getAttribute('data-conseil-id');
      // Première apparition seulement : stable toute la semaine, puis pénalisé les 4 semaines suivantes (rotation).
      if (!vus[id]) vus[id] = { s: cette, t: Date.now() };
    });
    save(K.vus, JSON.stringify(vus));
  }

  function charge() {
    return JSON.stringify({ s: signaux(), vus: vusAnciens(), ecartes: ecartes() });
  }

  /* ---------- Envoi au serveur, puis actualisation de la section ---------- */
  var enCours = false;
  function synchroniser(force) {
    var donnees = charge();
    if (enCours || (!force && donnees === cfg.etat)) return;
    enCours = true;
    var corps = new URLSearchParams();
    corps.set('action', 'journal');
    corps.set('csrf', section.getAttribute('data-csrf'));
    corps.set('journal', donnees);
    fetch(section.getAttribute('data-url'), { method: 'POST', body: corps, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { if (!r.ok) throw new Error('journal ' + r.status); return fetch(location.pathname + location.search, { credentials: 'same-origin' }); })
      .then(function (r) { return r.text(); })
      .then(function (html) {
        var neuve = new DOMParser().parseFromString(html, 'text/html').getElementById('recommandations');
        if (!neuve) return;
        section.parentNode.replaceChild(neuve, section);
        section = neuve;
        cfg.etat = donnees;
        if (window.VitaExo && window.VitaExo.applyStyles) window.VitaExo.applyStyles(section);
        brancher(true);
      })
      .catch(function () { /* hors ligne ou session expirée : on garde la sélection affichée */ })
      .then(function () { enCours = false; });
  }

  /* ---------- Boutons « Déjà appliqué » et « Pas pour moi » ---------- */
  function brancher(actualisee) {
    noterVus(section);
    Array.prototype.forEach.call(section.querySelectorAll('.adv-feedback'), function (f) { f.hidden = false; });
    Array.prototype.forEach.call(section.querySelectorAll('[data-feedback]'), function (b) {
      b.addEventListener('click', function () {
        var card = b.closest('[data-conseil-id]');
        var e = json(K.ecartes);
        e[card.getAttribute('data-conseil-id')] = Date.now();
        save(K.ecartes, JSON.stringify(e));
        card.classList.add('is-leaving');
        var msg = document.createElement('p');
        msg.className = 'adv-merci';
        msg.setAttribute('role', 'status');
        msg.textContent = b.getAttribute('data-feedback') === 'fait'
          ? 'Bravo, c’est noté : ce conseil laisse sa place à un autre pendant 30 jours.'
          : 'C’est noté : ce conseil ne vous sera plus proposé pendant 30 jours.';
        card.querySelector('.adv-body').appendChild(msg);
        setTimeout(function () { synchroniser(true); }, 900);
      });
    });
    // Les liens « Voir les conseils » de la section actualisée ouvrent l'onglet de la catégorie
    // (au premier affichage, conseils.js s'en charge déjà).
    if (!actualisee) return;
    Array.prototype.forEach.call(section.querySelectorAll('[data-goto]'), function (a) {
      a.addEventListener('click', function (ev) {
        var tab = document.querySelector('.conseils .tab[data-target="' + a.getAttribute('data-goto') + '"]');
        if (tab) { ev.preventDefault(); tab.click(); tab.scrollIntoView({ block: 'start' }); }
      });
    });
  }

  brancher(false);
  synchroniser(false);
})();
