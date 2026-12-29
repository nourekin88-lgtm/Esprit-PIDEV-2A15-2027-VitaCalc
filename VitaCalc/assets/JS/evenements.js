(() => {
    'use strict';

    const $ = (selector) => document.querySelector(selector);
    let events = [];
    let stats = { registrationCount: 0 };
    let favorites = new Set();   // ids des événements favoris de l'utilisateur
    let waitCounts = {};         // { idEvenement: nombre de personnes en attente }

    const escapeHTML = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[char]);

    const formatDate = (date) => new Date(`${date}T12:00:00`).toLocaleDateString('fr-FR', {
        weekday: 'short', day: '2-digit', month: 'short', year: 'numeric'
    });

    async function request(resource, options = {}) {
        const response = await fetch(`api-evenements.php?resource=${resource}`, {
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': $('meta[name="event-csrf"]').content },
            ...options
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Une erreur est survenue.');
        return data;
    }

    // ── Favoris (métier simple) ──────────────────────────────────────────────
    const waitingFor = (id) => Number(waitCounts[String(id)] || 0);

    async function loadExtras() {
        const [fav, wait] = await Promise.all([request('favorites'), request('waitlist&view=counts')]);
        favorites  = new Set((fav.ids || []).map(Number));
        waitCounts = wait.counts || {};
    }

    async function toggleFavorite(id) {
        const isFav = favorites.has(Number(id));
        const data = isFav
            ? await request(`favorites&id=${encodeURIComponent(id)}`, { method: 'DELETE' })
            : await request('favorites', { method: 'POST', body: JSON.stringify({ id_evenement: Number(id) }) });
        if (data.error) throw new Error(data.error);
        favorites = new Set((data.ids || []).map(Number));
        return !isFav;
    }

    function toast(message) {
        let el = $('#siteToast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'siteToast';
            el.className = 'site-toast';
            el.setAttribute('role', 'status');
            $('.event-module').appendChild(el);
        }
        el.textContent = message;
        el.classList.add('show');
        clearTimeout(toast.t);
        toast.t = setTimeout(() => el.classList.remove('show'), 2600);
    }

    /** Bouton « Ajouter aux favoris » de la page détail d'un événement. */
    function initDetailFavorite() {
        const btn = $('.fav-detail');
        if (!btn) return;
        const paint = (on) => {
            btn.classList.toggle('active', on);
            btn.setAttribute('aria-pressed', String(on));
            btn.querySelector('.fav-heart').textContent = on ? '♥' : '♡';
            btn.querySelector('.fav-label').textContent = on ? 'Dans mes favoris' : 'Ajouter aux favoris';
        };
        paint(favorites.has(Number(btn.dataset.favId)));
        btn.addEventListener('click', async () => {
            btn.disabled = true;
            try {
                const on = await toggleFavorite(btn.dataset.favId);
                paint(on);
                toast(on ? '♥ Ajouté à vos favoris' : 'Retiré de vos favoris');
            } catch (err) { toast(err.message); }
            finally { btn.disabled = false; }
        });
    }

    // ── Navigation commune ───────────────────────────────────────────────────
    function initCommonUI() {
        const menu = $('#eventMenu');
        const dropdown = $('#eventDropdown');
        if (menu && dropdown) {
            menu.addEventListener('click', (e) => {
                e.stopPropagation();
                dropdown.classList.toggle('open');
                menu.setAttribute('aria-expanded', dropdown.classList.contains('open'));
            });
            document.addEventListener('click', (e) => {
                if (!e.target.closest('.nav-event')) dropdown.classList.remove('open');
            });
        }
        // Flèche « retour » : revient à la page précédente (sinon lien de secours)
        const back = $('[data-back]');
        if (back) {
            back.addEventListener('click', (e) => {
                let sameSite = false;
                try { sameSite = document.referrer && new URL(document.referrer).origin === location.origin; } catch (_) {}
                if (sameSite && history.length > 1) {
                    e.preventDefault();
                    history.back();
                }
            });
        }
        const loader = $('#siteLoader');
        if (loader) window.addEventListener('load', () => loader.classList.add('loaded'));
    }

    // ── Validation formulaire inscription ────────────────────────────────────

    // Lettres, accents, tiret, apostrophe, espace — au moins 2 caractères
    const NAME_RE  = /^[a-zA-ZÀ-ÖØ-öø-ÿ'\- ]{2,}$/;
    // Chiffres uniquement, optionnellement précédés de + (indicatif), entre 8 et 15 chiffres
    const PHONE_RE = /^\+?[0-9]{8,15}$/;

    /**
     * Affiche ou efface le message d'erreur d'un champ.
     * @param {string} fieldId   – id du conteneur .field
     * @param {string} errorId   – id du <span class="field-error">
     * @param {string} message   – texte d'erreur (vide = pas d'erreur)
     */
    function setFieldError(fieldId, errorId, message) {
        const field = document.getElementById(fieldId);
        const span  = document.getElementById(errorId);
        if (!field || !span) return;
        if (message) {
            field.classList.add('error');
            span.textContent = message;
        } else {
            field.classList.remove('error');
            span.textContent = '';
        }
    }

    function clearAllErrors(form) {
        form.querySelectorAll('.form-field.error, .consent.error').forEach(el => el.classList.remove('error'));
        form.querySelectorAll('.field-error').forEach(el => el.textContent = '');
        const banner = $('#signupErrorBanner');
        if (banner) { banner.textContent = ''; banner.classList.remove('show'); }
    }

    function showBanner(message) {
        const banner = $('#signupErrorBanner');
        if (!banner) return;
        banner.textContent = message;
        banner.classList.add('show');
        banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    /**
     * Valide tous les champs du formulaire d'inscription.
     * Retourne true si tout est valide, false sinon.
     */
    function validateSignupForm() {
        let valid = true;

        // Prénom
        const prenom = $('#firstName').value.trim();
        if (!prenom) {
            setFieldError('field-prenom', 'err-prenom', 'Le prénom est obligatoire.');
            valid = false;
        } else if (prenom.length < 2) {
            setFieldError('field-prenom', 'err-prenom', 'Le prénom doit contenir au moins 2 lettres.');
            valid = false;
        } else if (!NAME_RE.test(prenom)) {
            setFieldError('field-prenom', 'err-prenom', 'Le prénom ne doit contenir que des lettres.');
            valid = false;
        } else {
            setFieldError('field-prenom', 'err-prenom', '');
        }

        // Nom
        const nom = $('#lastName').value.trim();
        if (!nom) {
            setFieldError('field-nom', 'err-nom', 'Le nom est obligatoire.');
            valid = false;
        } else if (nom.length < 2) {
            setFieldError('field-nom', 'err-nom', 'Le nom doit contenir au moins 2 lettres.');
            valid = false;
        } else if (!NAME_RE.test(nom)) {
            setFieldError('field-nom', 'err-nom', 'Le nom ne doit contenir que des lettres.');
            valid = false;
        } else {
            setFieldError('field-nom', 'err-nom', '');
        }

        // Email
        const email = $('#email').value.trim();
        const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
        if (!email) {
            setFieldError('field-email', 'err-email', "L'adresse e-mail est obligatoire.");
            valid = false;
        } else if (!emailRe.test(email)) {
            setFieldError('field-email', 'err-email', "L'adresse e-mail n'est pas valide.");
            valid = false;
        } else {
            setFieldError('field-email', 'err-email', '');
        }

        // Téléphone
        const tel = $('#phone').value.trim();
        if (!tel) {
            setFieldError('field-telephone', 'err-telephone', 'Le numéro de téléphone est obligatoire.');
            valid = false;
        } else if (!/^[0-9+]/.test(tel)) {
            setFieldError('field-telephone', 'err-telephone', 'Le téléphone ne doit contenir que des chiffres.');
            valid = false;
        } else if (!PHONE_RE.test(tel.replace(/\s/g, ''))) {
            setFieldError('field-telephone', 'err-telephone', 'Numéro invalide : 8 à 15 chiffres (ex : 20123456 ou +21620123456).');
            valid = false;
        } else {
            setFieldError('field-telephone', 'err-telephone', '');
        }

        // Événement
        const eventId = $('#eventSelect').value;
        if (!eventId) {
            setFieldError('field-evenement', 'err-evenement', 'Veuillez sélectionner un événement.');
            valid = false;
        } else {
            setFieldError('field-evenement', 'err-evenement', '');
        }

        // Consentement
        const consent = $('#consentCheck');
        if (consent && !consent.checked) {
            document.getElementById('field-consent')?.classList.add('error');
            const consentError = $('#err-consent');
            if (consentError) consentError.textContent = 'Vous devez accepter pour confirmer votre inscription.';
            valid = false;
        } else {
            document.getElementById('field-consent')?.classList.remove('error');
            const consentError = $('#err-consent');
            if (consentError) consentError.textContent = '';
        }

        return valid;
    }

    // ── Validation en temps réel (efface l'erreur dès correction) ────────────
    function attachLiveValidation() {
        const fields = [
            { input: '#firstName', field: 'field-prenom',    err: 'err-prenom',    check: v => NAME_RE.test(v) },
            { input: '#lastName',  field: 'field-nom',       err: 'err-nom',       check: v => NAME_RE.test(v) },
            { input: '#email',     field: 'field-email',     err: 'err-email',     check: v => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) },
            { input: '#phone',     field: 'field-telephone', err: 'err-telephone', check: v => PHONE_RE.test(v.replace(/\s/g, '')) },
            { input: '#eventSelect', field: 'field-evenement', err: 'err-evenement', check: v => v !== '' },
        ];
        fields.forEach(({ input, field, err, check }) => {
            const el = $(input);
            if (!el) return;
            el.addEventListener('input', () => {
                if (check(el.value.trim())) setFieldError(field, err, '');
            });
            el.addEventListener('change', () => {
                if (check(el.value.trim())) setFieldError(field, err, '');
            });
        });
        const consent = $('#consentCheck');
        if (consent) {
            consent.addEventListener('change', () => {
                if (consent.checked) {
                    document.getElementById('field-consent')?.classList.remove('error');
                    const consentError = $('#err-consent');
                    if (consentError) consentError.textContent = '';
                }
            });
        }
    }

    // ── Page Events ──────────────────────────────────────────────────────────
    const pad2 = (n) => String(n).padStart(2, '0');
    const isoDate = (d) => `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
    const slug = (v) => String(v || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    const startOf = (ev) => new Date(`${ev.date}T${String(ev.heure || '00:00').slice(0, 5)}:00`);
    const detailLink = (ev) => `index.php?page=evenement&id=${encodeURIComponent(String(ev.id))}`;

    /** Événement mis à la une : le prochain à venir avec des places (sinon le prochain tout court). */
    function featuredEvent() {
        const today = isoDate(new Date());
        const upcoming = events.filter((ev) => ev.date >= today && !ev.annule && ev.statut !== 'en_cours' && ev.statut !== 'termine').sort((a, b) => startOf(a) - startOf(b));
        return upcoming.find((ev) => Number(ev.placesReservees) < Number(ev.capacite)) || upcoming[0] || null;
    }

    function startCountdown(target, root) {
        clearInterval(startCountdown.timer);
        const set = (key, value) => { const el = root.querySelector(`[data-cd="${key}"]`); if (el) el.textContent = pad2(value); };
        const tick = () => {
            const s = Math.max(0, Math.floor((target - Date.now()) / 1000));
            set('d', Math.floor(s / 86400)); set('h', Math.floor(s % 86400 / 3600));
            set('m', Math.floor(s % 3600 / 60)); set('s', s % 60);
            root.classList.toggle('is-started', s === 0);
            if (s === 0) clearInterval(startCountdown.timer);
        };
        tick();
        startCountdown.timer = setInterval(tick, 1000);
    }

    function renderHero() {
        const host = $('#eventHero');
        if (!host) return;
        const ev = featuredEvent();
        if (!ev) { host.hidden = true; return; }
        const activityUrl = /^https?:\/\//i.test(ev.lienActivite || '') ? ev.lienActivite : '';
        const full = Number(ev.placesReservees) >= Number(ev.capacite);
        const rating = Number(ev.nbAvis) > 0 ? `<span>★ ${String(ev.noteMoyenne).replace('.', ',')} (${ev.nbAvis} avis)</span>` : '';
        host.hidden = false;
        host.innerHTML = `<section class="event-hero" aria-label="Événement à la une">
            <img class="event-hero-img" src="${escapeHTML(ev.image)}" alt="">
            <div class="event-hero-shade"></div>
            <div class="event-hero-content">
                <span class="event-hero-tag">⭐ À la une · ${escapeHTML(ev.categorie)}</span>
                <h2>${escapeHTML(ev.titre)}</h2>
                <p>${escapeHTML(ev.description)}</p>
                <div class="event-hero-meta">
                    <span>◷ ${formatDate(ev.date)} · ${escapeHTML(String(ev.heure).slice(0, 5))}</span>
                    <span>⌖ ${escapeHTML(ev.lieu)}</span>
                    <span>◈ ${Number(ev.prix) ? `${Number(ev.prix)} DT` : 'Gratuit'}</span>
                    ${rating}
                </div>
                <div class="event-countdown" role="timer" aria-label="Compte à rebours avant l’événement">
                    <div><b data-cd="d">00</b><small>jours</small></div><div><b data-cd="h">00</b><small>heures</small></div>
                    <div><b data-cd="m">00</b><small>min</small></div><div><b data-cd="s">00</b><small>sec</small></div>
                </div>
                <div class="event-hero-actions">
                    <a class="btn" href="${detailLink(ev)}">Voir les détails →</a>
                    ${full ? '<span class="event-hero-full">Complet · liste d’attente disponible</span>' : ''}
                    ${activityUrl ? `<a class="btn-ghost" href="${escapeHTML(activityUrl)}" target="_blank" rel="noopener noreferrer">Découvrir l’activité ↗</a>` : ''}
                </div>
            </div>
        </section>`;
        startCountdown(startOf(ev), host.querySelector('.event-countdown'));
    }

    function renderEvents() {
        const grid = $('#eventGrid');
        if (!grid) return;

        const categories = [['Tous', '✨'], ['Bien-être', '🧘'], ['Nutrition', '🥗'], ['Sport', '🏃'], ['Cuisine', '👨‍🍳'], ['Dégustation', '🍷']];
        const FAV = '__favoris';
        let activeCategory = 'Tous';
        let viewMode = 'grid';
        let calMonth = null;
        const pills = $('#categoryPills');
        const calendar = $('#eventCalendar');
        const today = isoDate(new Date());

        function filtered() {
            let list = events.filter((ev) => activeCategory === 'Tous'
                || (activeCategory === FAV ? favorites.has(Number(ev.id)) : ev.categorie === activeCategory));
            const query = ($('#eventSearch').value || '').trim().toLocaleLowerCase('fr');
            if (query) list = list.filter((ev) =>
                `${ev.titre} ${ev.description} ${ev.lieu} ${ev.categorie}`.toLocaleLowerCase('fr').includes(query));
            const format = $('#modeFilter').value;
            const availability = $('#availabilityFilter').value;
            const price = $('#priceFilter').value;
            const sort = $('#sortFilter').value;
            if (format !== 'all') list = list.filter((ev) => format === 'online' ? ev.format === 'En ligne' : ev.format !== 'En ligne');
            if (availability === 'available') list = list.filter((ev) => ev.placesReservees < ev.capacite);
            if (availability === 'full') list = list.filter((ev) => ev.placesReservees >= ev.capacite);
            if (price === 'free') list = list.filter((ev) => Number(ev.prix) === 0);
            if (price === 'paid') list = list.filter((ev) => Number(ev.prix) > 0);
            if (sort === 'price') list.sort((a, b) => Number(a.prix) - Number(b.prix));
            if (sort === 'title') list.sort((a, b) => a.titre.localeCompare(b.titre, 'fr'));
            if (sort === 'date') list.sort((a, b) => startOf(a) - startOf(b));
            return { list, sort };
        }

        /** Période d'un événement pour le regroupement « Cette semaine / Ce mois-ci / Plus tard / Terminés ». */
        function periodOf(ev) {
            if (ev.date < today) return 3;
            const now = new Date();
            const endOfWeek = new Date(now.getFullYear(), now.getMonth(), now.getDate() + ((7 - now.getDay()) % 7));
            if (ev.date <= isoDate(endOfWeek)) return 0;
            return ev.date.slice(0, 7) === today.slice(0, 7) ? 1 : 2;
        }
        const PERIODS = ['Cette semaine', 'Ce mois-ci', 'Plus tard', 'Terminés'];

        function cardHTML(ev) {
            const isFav = favorites.has(Number(ev.id));
            const waiting = waitingFor(ev.id);
            const d = new Date(`${ev.date}T12:00:00`);
            const month = d.toLocaleDateString('fr-FR', { month: 'short' }).replace('.', '').toUpperCase();
            const cap = Math.max(1, Number(ev.capacite));
            const full = Number(ev.placesReservees) >= cap;
            const remaining = Math.max(0, cap - Number(ev.placesReservees));
            const fill = Math.min(100, Math.round(Number(ev.placesReservees) / cap * 100));
            const past = ev.date < today;
            const daysLeft = Math.round((new Date(`${ev.date}T12:00:00`) - new Date(`${today}T12:00:00`)) / 86400000);
            const detailUrl = detailLink(ev);
            const activityUrl = /^https?:\/\//i.test(ev.lienActivite || '') ? ev.lienActivite : '';
            const state = ev.statut || '';
            const badges = [
                state === 'annule' ? ['full', 'Annulé'] : null,
                state === 'termine' || (!state && past) ? ['past', 'Terminé'] : null,
                state === 'en_cours' ? ['soon', 'En cours'] : null,
                !past && !ev.annule && daysLeft === 0 && state !== 'en_cours' ? ['soon', 'Aujourd’hui'] : null,
                !past && !ev.annule && daysLeft > 0 && daysLeft <= 7 ? ['soon', `Dans ${daysLeft} j`] : null,
                state === 'complet' ? ['full', 'Complet'] : null,
                state === 'presque_complet' ? ['almost', 'Presque complet'] : null,
                Number(ev.prix) === 0 ? ['free', 'Gratuit'] : null,
                Number(ev.nbAvis) > 0 ? ['rating', `★ ${String(ev.noteMoyenne).replace('.', ',')} (${ev.nbAvis})`] : null
            ].filter(Boolean).map(([k, t]) => `<span class="ev-badge ev-badge-${k}">${t}</span>`).join('');
            const statusClass = ev.annule ? 'status-full' : past ? 'status-past' : full ? 'status-full' : fill >= 80 ? 'status-almost' : 'status-open';
            return `<article id="event-${escapeHTML(String(ev.id))}" class="eventcard reveal cat-${slug(ev.categorie)}${ev.annule ? ' is-cancelled' : ''}">
                <a class="eventphoto" href="${detailUrl}" aria-label="Voir les détails de ${escapeHTML(ev.titre)}">
                    <img class="event-card-image" src="${escapeHTML(ev.image)}" alt="${escapeHTML(ev.titre)}" loading="lazy">
                    <div class="datebadge"><small>${month}</small>${pad2(d.getDate())}</div>
                    <span class="categorytag">${escapeHTML(ev.categorie)}${ev.format === 'En ligne' ? ' · En ligne' : ''}</span>
                </a>
                <button type="button" class="fav-btn ${isFav ? 'active' : ''}" data-fav="${escapeHTML(String(ev.id))}"
                    aria-pressed="${isFav}" aria-label="${isFav ? 'Retirer des favoris' : 'Ajouter aux favoris'}" title="${isFav ? 'Retirer des favoris' : 'Ajouter aux favoris'}">${isFav ? '♥' : '♡'}</button>
                <div class="eventbody">
                    ${badges ? `<div class="ev-badges">${badges}</div>` : ''}
                    <h3><a class="event-title-link" href="${detailUrl}">${escapeHTML(ev.titre)}</a></h3>
                    <p>${escapeHTML(ev.description)}</p>
                    <div class="meta">◷ &nbsp;${formatDate(ev.date)} · ${escapeHTML(String(ev.heure).slice(0, 5))}</div>
                    <div class="meta">⌖ &nbsp;${escapeHTML(ev.lieu)}</div>
                    ${activityUrl ? `<a class="event-official-link" href="${escapeHTML(activityUrl)}" target="_blank" rel="noopener noreferrer" aria-label="Découvrir l’activité — ${escapeHTML(ev.titre)} (nouvel onglet)">🔗 Découvrir l’activité ↗</a>` : ''}
                    <div class="ev-fill"><progress class="event-progress ${statusClass}" max="100" value="${fill}" aria-label="Taux de remplissage ${fill}%"></progress></div>
                    <div class="eventfoot">
                        <div>
                            <div class="price">${Number(ev.prix) ? `${Number(ev.prix)} DT` : 'Gratuit'}</div>
                            <div class="seats ${full || ev.annule ? 'full' : ''}">${ev.annule ? 'Événement annulé' : full ? (waiting ? `Complet · ${waiting} en attente` : 'Complet') : `${remaining} place${remaining > 1 ? 's' : ''} restante${remaining > 1 ? 's' : ''}`}</div>
                        </div>
                        <a class="btn" href="${detailUrl}">Voir les détails →</a>
                    </div>
                </div>
            </article>`;
        }

        function drawGrid(list, sort) {
            if (!list.length) {
                grid.innerHTML = `<div class="empty">${activeCategory === FAV ? 'Vous n’avez pas encore de favoris. Cliquez sur ♡ pour en ajouter.' : 'Aucun événement ne correspond à votre recherche.'}</div>`;
                return;
            }
            let html;
            if (sort === 'date') {
                const buckets = [[], [], [], []];
                list.forEach((ev) => buckets[periodOf(ev)].push(ev));
                html = buckets.map((items, i) => items.length
                    ? `<h2 class="event-group-title">${PERIODS[i]} <span>${items.length}</span></h2>${items.map(cardHTML).join('')}` : '').join('');
            } else {
                html = list.map(cardHTML).join('');
            }
            grid.innerHTML = html;
            grid.querySelectorAll('.eventcard').forEach((card, i) => card.style.setProperty('animation-delay', `${Math.min(i, 8) * 60}ms`));
        }

        function drawCalendar(list) {
            if (!calMonth) {
                const first = list.find((ev) => ev.date >= today) || list[0];
                const base = first ? new Date(`${first.date}T12:00:00`) : new Date();
                calMonth = new Date(base.getFullYear(), base.getMonth(), 1);
            }
            const year = calMonth.getFullYear();
            const month = calMonth.getMonth();
            const title = calMonth.toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' });
            const offset = (new Date(year, month, 1).getDay() + 6) % 7;
            const days = new Date(year, month + 1, 0).getDate();
            const cells = [];
            for (let i = 0; i < offset; i++) cells.push('<div class="cal-cell cal-empty"></div>');
            for (let day = 1; day <= days; day++) {
                const key = `${year}-${pad2(month + 1)}-${pad2(day)}`;
                const items = list.filter((ev) => ev.date === key);
                cells.push(`<div class="cal-cell${key === today ? ' cal-today' : ''}${items.length ? ' has-events' : ''}">
                    <span class="cal-num">${day}</span>
                    ${items.map((ev) => `<a class="cal-chip cat-${slug(ev.categorie)}${ev.annule ? ' is-cancelled' : ''}" href="${detailLink(ev)}" title="${escapeHTML(ev.titre)}"><b>${escapeHTML(String(ev.heure).slice(0, 5))}</b> ${escapeHTML(ev.titre)}</a>`).join('')}
                </div>`);
            }
            const inMonth = list.filter((ev) => ev.date.slice(0, 7) === `${year}-${pad2(month + 1)}`).length;
            calendar.innerHTML = `<div class="cal-head">
                    <button type="button" class="cal-nav" data-cal="-1" aria-label="Mois précédent">‹</button>
                    <h2>${escapeHTML(title.charAt(0).toUpperCase() + title.slice(1))} <small>${inMonth} événement${inMonth > 1 ? 's' : ''}</small></h2>
                    <button type="button" class="cal-nav" data-cal="1" aria-label="Mois suivant">›</button>
                    <button type="button" class="cal-today-btn" data-cal="0">Aujourd’hui</button>
                </div>
                <div class="cal-grid">${['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'].map((n) => `<div class="cal-dow">${n}</div>`).join('')}${cells.join('')}</div>`;
        }

        function draw() {
            const { list, sort } = filtered();
            drawFavPill();
            $('#resultCount').textContent = `${list.length} événement${list.length === 1 ? '' : 's'} proposé${list.length === 1 ? '' : 's'}`;

            const upcoming = events.filter((ev) => ev.date >= today).length;
            const available = events.reduce((t, ev) => t + Math.max(0, ev.capacite - ev.placesReservees), 0);
            $('#eventStats').innerHTML = [
                [events.length, 'Événements proposés'], [upcoming, 'À venir'],
                [available, 'Places disponibles'], [stats.registrationCount, 'Inscriptions reçues']
            ].map(([n, l]) => `<div class="stat"><b>${n}</b><span>${l}</span></div>`).join('');

            grid.hidden = viewMode === 'calendar';
            calendar.hidden = viewMode !== 'calendar';
            grid.classList.toggle('is-list', viewMode === 'list');
            if (viewMode === 'calendar') drawCalendar(list); else drawGrid(list, sort);

            const hashId = decodeURIComponent(location.hash.slice(1));
            if (viewMode !== 'calendar' && hashId.startsWith('event-') && !draw.scrolled) {
                draw.scrolled = true;
                window.requestAnimationFrame(() => {
                    const target = document.getElementById(hashId);
                    if (!target) return;
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    target.classList.add('event-targeted');
                });
            }
        }

        pills.innerHTML = categories.map(([cat, icon]) => {
            const n = cat === 'Tous' ? events.length : events.filter((ev) => ev.categorie === cat).length;
            return `<button class="pill ${cat === 'Tous' ? 'active' : ''}" data-category="${escapeHTML(cat)}"><span aria-hidden="true">${icon}</span> ${escapeHTML(cat)} <span class="pill-count">${n}</span></button>`;
        }).join('') + `<button class="pill pill-fav" id="favPill" data-category="${FAV}"></button>`;
        function drawFavPill() {
            const pill = $('#favPill');
            if (!pill) return;
            const n = events.filter((ev) => favorites.has(Number(ev.id))).length;
            pill.innerHTML = `♥ Mes favoris <span class="pill-count">${n}</span>`;
            pill.classList.toggle('active', activeCategory === FAV);
        }
        grid.addEventListener('click', async (e) => {
            const btn = e.target.closest('[data-fav]');
            if (!btn) return;
            btn.disabled = true;
            try {
                const on = await toggleFavorite(btn.dataset.fav);
                toast(on ? '♥ Ajouté à vos favoris' : 'Retiré de vos favoris');
                draw();
            } catch (err) { toast(err.message); btn.disabled = false; }
        });
        pills.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-category]');
            if (!btn) return;
            activeCategory = btn.dataset.category;
            pills.querySelectorAll('.pill').forEach((p) => p.classList.toggle('active', p === btn));
            draw();
        });
        $('#viewSwitch')?.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-view]');
            if (!btn) return;
            viewMode = btn.dataset.view;
            $('#viewSwitch').querySelectorAll('button').forEach((b) => {
                b.classList.toggle('active', b === btn);
                b.setAttribute('aria-pressed', String(b === btn));
            });
            draw();
        });
        calendar.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-cal]');
            if (!btn) return;
            const step = Number(btn.dataset.cal);
            const base = step === 0 ? new Date() : calMonth;
            calMonth = new Date(base.getFullYear(), base.getMonth() + step, 1);
            draw();
        });
        ['eventSearch', 'modeFilter', 'availabilityFilter', 'priceFilter', 'sortFilter'].forEach((id) => {
            $(`#${id}`)?.addEventListener(id === 'eventSearch' ? 'input' : 'change', draw);
        });
        $('#filtersButton')?.addEventListener('click', () => $('#filterPanel').classList.toggle('show'));
        renderHero();
        draw();
    }

    // ── Page Inscription ─────────────────────────────────────────────────────
    function renderSignup() {
        const form = $('#signupForm');
        if (!form) return;

        const select = $('#eventSelect');

        function fillEvents() {
            const today = new Date().toISOString().slice(0, 10);
            const upcoming = events.filter((ev) => ev.date >= today && !ev.annule && ['ouvert', 'presque_complet', 'complet'].includes(ev.statut));
            const open = upcoming.filter((ev) => Number(ev.placesReservees) < Number(ev.capacite));
            const full = upcoming.filter((ev) => Number(ev.placesReservees) >= Number(ev.capacite));
            const keep = select.value;
            select.innerHTML = '<option value="">Sélectionnez un événement</option>' +
                open.map((ev) => `<option value="${escapeHTML(String(ev.id))}">${escapeHTML(ev.titre)} — ${formatDate(ev.date)} (${ev.placesReservees}/${ev.capacite} places)</option>`).join('') +
                (full.length
                    ? `<optgroup label="Complets — rejoindre la liste d’attente">${full.map((ev) =>
                        `<option value="${escapeHTML(String(ev.id))}">${escapeHTML(ev.titre)} — ${formatDate(ev.date)} (complet · ${waitingFor(ev.id)} en attente)</option>`).join('')}</optgroup>`
                    : '');
            const chosen = keep || new URLSearchParams(location.search).get('event');
            if (chosen) select.value = chosen;
            updateWaitlistMode();
        }

        const isFullEvent = (id) => {
            const ev = events.find((item) => String(item.id) === String(id));
            return !!ev && Number(ev.placesReservees) >= Number(ev.capacite);
        };

        // Bascule l'interface en « liste d'attente » quand l'événement choisi est complet
        function updateWaitlistMode() {
            const full = select.value !== '' && isFullEvent(select.value);
            const notice = $('#waitlistNotice');
            if (notice) {
                notice.hidden = !full;
                if (full) {
                    const n = waitingFor(select.value);
                    $('#waitlistNoticeText').textContent = n
                        ? `${n} personne${n > 1 ? 's sont' : ' est'} déjà en attente. Vous serez n°${n + 1} : si une place se libère, vous serez inscrit(e) automatiquement, dans l’ordre d’arrivée.`
                        : 'Vous serez le premier sur la liste : si une place se libère, vous serez inscrit(e) automatiquement.';
                }
            }
            const submit = $('#signupSubmit');
            submit.classList.toggle('btn-waitlist', full);
            submit.innerHTML = full ? 'Rejoindre la liste d’attente&nbsp; &rarr;' : 'Confirmer mon inscription&nbsp; &rarr;';
        }
        select.addEventListener('change', updateWaitlistMode);

        fillEvents();
        $('#signupSubmit').disabled = false;
        attachLiveValidation();

        // Bloquer les chiffres dans prénom/nom et les lettres dans téléphone
        ['#firstName', '#lastName'].forEach((sel) => {
            $(sel)?.addEventListener('keypress', (e) => {
                // Autorise : lettres (y compris accentuées), espace, tiret, apostrophe
                if (!/[a-zA-ZÀ-ÖØ-öø-ÿ'\- ]/.test(e.key) && !['Backspace','Delete','ArrowLeft','ArrowRight','Tab'].includes(e.key)) {
                    e.preventDefault();
                }
            });
            // Nettoyage au paste : supprime les chiffres et caractères spéciaux
            $(sel)?.addEventListener('paste', (e) => {
                e.preventDefault();
                const text = (e.clipboardData || window.clipboardData).getData('text');
                const clean = text.replace(/[^a-zA-ZÀ-ÖØ-öø-ÿ'\- ]/g, '');
                document.execCommand('insertText', false, clean);
            });
        });

        $('#phone')?.addEventListener('keypress', (e) => {
            // Autorise : chiffres et + en début
            const val = $('#phone').value;
            const isPlus = e.key === '+' && val.length === 0;
            if (!/[0-9]/.test(e.key) && !isPlus && !['Backspace','Delete','ArrowLeft','ArrowRight','Tab'].includes(e.key)) {
                e.preventDefault();
            }
        });
        $('#phone')?.addEventListener('paste', (e) => {
            e.preventDefault();
            const text = (e.clipboardData || window.clipboardData).getData('text');
            const clean = text.replace(/[^0-9+]/g, '').replace(/(?!^\+)\+/g, '');
            document.execCommand('insertText', false, clean);
        });

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearAllErrors(form);

            if (!validateSignupForm()) {
                form.querySelector('.form-field.error input, .form-field.error select')?.focus();
                return;
            }

            const submit = $('#signupSubmit');
            submit.disabled = true;
            submit.textContent = 'Envoi en cours…';

            try {
                const payload = {
                    prenom:       $('#firstName').value.trim(),
                    nom:          $('#lastName').value.trim(),
                    email:        $('#email').value.trim(),
                    telephone:    $('#phone').value.trim(),
                    id_evenement: select.value,
                    consent: $('#consentCheck').checked,
                };
                // Événement complet → liste d'attente ; sinon inscription classique
                const toWaitlist = isFullEvent(select.value);
                const result = await request(toWaitlist ? 'waitlist' : 'registrations', {
                    method: 'POST',
                    body: JSON.stringify(payload)
                });

                [events, stats] = await Promise.all([request('events'), request('stats')]);
                await loadExtras();

                const success = $('#signupSuccess');
                const firstName = $('#firstName').value.trim();
                success.textContent = toWaitlist
                    ? `⏳ Merci ${firstName} ! Vous êtes n°${result.position} sur la liste d’attente. Vous serez inscrit(e) automatiquement dès qu’une place se libère.`
                    : `✓ Merci ${firstName} ! Votre inscription est bien enregistrée.`;
                if (!toWaitlist && result.code_billet) {
                    const link = document.createElement('a');
                    link.href = `index.php?page=billet&code=${encodeURIComponent(result.code_billet)}`;
                    link.textContent = `🎟 Voir mon billet (${result.code_billet})`;
                    link.className = 'success-ticket';
                    success.append(' ', link);
                }
                success.classList.add('show');

                form.reset();
                clearAllErrors(form);
                fillEvents();
            } catch (err) {
                showBanner(err.message);
            } finally {
                submit.disabled = false;
                updateWaitlistMode();
            }
        });
    }

    // ── Démarrage ────────────────────────────────────────────────────────────
    async function start() {
        initCommonUI();
        try {
            [events, stats] = await Promise.all([request('events'), request('stats')]);
            await loadExtras();
            renderEvents();
            renderSignup();
            initDetailFavorite();
        } catch (err) {
            const grid = $('#eventGrid');
            if (!grid && $('#signupForm')) showBanner(err.message);
            if (grid) grid.innerHTML = `<div class="empty">${escapeHTML(err.message)}</div>`;
        }
    }

    start();
})();
