(function () {
  var tabs = Array.prototype.slice.call(document.querySelectorAll('.conseils .tab'));
  if (!tabs.length) return;

  function show(key) {
    tabs.forEach(function (t) {
      var on = t.dataset.target === key;
      t.classList.toggle('is-active', on);
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      t.tabIndex = on ? 0 : -1;
    });
    document.querySelectorAll('.conseils .panel').forEach(function (p) {
      p.hidden = p.id !== 'panel-' + key;
    });
  }

  tabs.forEach(function (t, i) {
    t.addEventListener('click', function () { show(t.dataset.target); });
    t.addEventListener('keydown', function (e) {
      var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
      if (!d) return;
      e.preventDefault();
      var next = tabs[(i + d + tabs.length) % tabs.length];
      next.focus();
      show(next.dataset.target);
    });
  });

  // Boutons « Voir les conseils » de la section « Recommandé pour vous » : ouvrent l'onglet de la catégorie.
  document.querySelectorAll('[data-goto]').forEach(function (link) {
    link.addEventListener('click', function (e) {
      var key = link.dataset.goto;
      if (!document.getElementById('panel-' + key)) return;
      e.preventDefault();
      show(key);
      history.replaceState(null, '', '#panel-' + key);
      var reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      document.querySelector('.conseils .tabs').scrollIntoView({ behavior: reduit ? 'auto' : 'smooth', block: 'start' });
    });
  });

  document.querySelector('.conseils .tabs').hidden = false;
  show(tabs[0].dataset.target);
  var hash = location.hash.slice(1).replace(/^panel-/, '');
  if (hash && document.getElementById('panel-' + hash)) {
    show(hash);
    document.querySelector('.conseils .tabs').scrollIntoView();   // arrivée depuis une recherche : on amène l'onglet à l'écran
  }
})();

// Questionnaire en étapes (sans JavaScript, toutes les questions s'affichent d'un coup et le formulaire reste utilisable).
(function () {
  var form = document.querySelector('.conseils .quiz');
  if (!form) return;
  var steps = Array.prototype.slice.call(form.querySelectorAll('.step'));
  if (steps.length < 2) return;

  var prev = form.querySelector('.btn-prev');
  var next = form.querySelector('.btn-next');
  var send = form.querySelector('.btn-submit');
  var err = form.querySelector('.step-error');
  var bar = form.querySelector('progress');
  var current = form.querySelector('.js-current');
  var total = form.querySelector('.js-total');
  var index = 0;

  form.classList.add('is-stepper');
  form.noValidate = true;            // la vérification est faite étape par étape ci-dessous
  total.textContent = steps.length;

  function valid(step) {
    if (step.hasAttribute('data-facultatif')) return true;   // « Votre quotidien » : on peut passer sans répondre
    var groups = {};
    Array.prototype.forEach.call(step.querySelectorAll('input[type="radio"]'), function (r) {
      groups[r.name] = groups[r.name] || r.checked;
    });
    return Object.keys(groups).every(function (name) { return groups[name]; });
  }

  function render() {
    steps.forEach(function (s, i) { s.hidden = i !== index; });
    prev.hidden = index === 0;
    next.hidden = index === steps.length - 1;
    send.hidden = index !== steps.length - 1;
    bar.value = index + 1;
    current.textContent = index + 1;
    err.hidden = true;
  }

  next.addEventListener('click', function () {
    if (!valid(steps[index])) { err.hidden = false; return; }
    index += 1;
    render();
  });
  prev.addEventListener('click', function () { index -= 1; render(); });

  // Réponses facultatives gardées dans ce navigateur pour ne pas les redemander à la prochaine session.
  var memo = 'vitacalc-conseils-quotidien';
  var deja = {};
  try { deja = JSON.parse(localStorage.getItem(memo) || '{}') || {}; } catch (e) { deja = {}; }
  ['situation', 'temps', 'ecrans'].forEach(function (champ) {
    if (form.querySelector('input[name="' + champ + '"]:checked') || !deja[champ]) return;
    var r = form.querySelector('input[name="' + champ + '"][value="' + String(deja[champ]).replace(/[^a-z0-9]/g, '') + '"]');
    if (r) r.checked = true;
  });

  form.addEventListener('submit', function (e) {
    var memoire = {};
    ['situation', 'temps', 'ecrans'].forEach(function (champ) {
      var r = form.querySelector('input[name="' + champ + '"]:checked');
      if (r) memoire[champ] = r.value;
    });
    try { localStorage.setItem(memo, JSON.stringify(memoire)); } catch (err) { /* stockage indisponible */ }
    for (var i = 0; i < steps.length; i++) {
      if (!valid(steps[i])) {
        e.preventDefault();
        index = i;
        render();
        err.hidden = false;
        return;
      }
    }
  });

  render();
})();

/* Vidéos décoratives : lues seulement quand elles sont visibles ; image fixe si l'on préfère moins d'animations. */
(function () {
  var videos = Array.prototype.slice.call(document.querySelectorAll('.conseils .photo-video'));
  if (!videos.length) return;
  var calme = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (calme || !('IntersectionObserver' in window)) return;
  var observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      var v = entry.target;
      if (entry.isIntersecting) {
        var lecture = v.play();
        if (lecture && lecture.catch) lecture.catch(function () { /* lecture refusée : l'image de remplacement reste affichée */ });
      } else {
        v.pause();
      }
    });
  }, { threshold: 0.35 });
  videos.forEach(function (v) { observer.observe(v); });
})();
