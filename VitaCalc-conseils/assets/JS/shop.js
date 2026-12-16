/* Mini Shop : quantités, tri, packs avec économie animée, fidélité, totaux de livraison en direct et suivi des commandes (compte à rebours). */
(() => {
    const root = document.querySelector('[data-shop]');
    if (!root) return;

    // L'heure du serveur sert de référence : le suivi reste juste même si l'horloge de l'appareil est décalée.
    const serverNow = Number(root.dataset.now) || Math.floor(Date.now() / 1000);
    const offset = serverNow - Date.now() / 1000;
    const now = () => Date.now() / 1000 + offset;
    const money = (value) => value.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' TND';
    const PREPARATION = 0.12;
    const EXPEDITION = 0.45;

    /* Quantité avec boutons − et + */
    document.querySelectorAll('[data-qty]').forEach((box) => {
        const input = box.querySelector('input');
        const step = (delta) => {
            const min = Number(input.min) || 1;
            const max = Number(input.max) || Infinity;
            input.value = Math.min(max, Math.max(min, (Number(input.value) || min) + delta));
            input.dispatchEvent(new Event('input', { bubbles: true }));
        };
        box.querySelector('[data-qty-minus]')?.addEventListener('click', () => step(-1));
        box.querySelector('[data-qty-plus]')?.addEventListener('click', () => step(1));
    });

    /* Tri des produits */
    const sort = document.querySelector('[data-shop-sort]');
    const grid = document.getElementById('produits-catalogue');
    if (sort && grid) {
        const orders = {
            recent: (a, b) => Number(a.dataset.rank) - Number(b.dataset.rank),
            'prix-asc': (a, b) => Number(a.dataset.price) - Number(b.dataset.price),
            'prix-desc': (a, b) => Number(b.dataset.price) - Number(a.dataset.price),
            nom: (a, b) => a.dataset.name.localeCompare(b.dataset.name, 'fr'),
        };
        sort.querySelector('select').addEventListener('change', (event) => {
            Array.from(grid.querySelectorAll('[data-shop-product]'))
                .sort(orders[event.target.value] || orders.recent)
                .forEach((card) => grid.appendChild(card));
        });
        sort.hidden = false;
    }

    /* Durée restante : « 2 j 04 h 12 min », « 5 h 12 min 03 s » */
    const duration = (seconds) => {
        if (seconds <= 0) return 'Arrivée imminente';
        const d = Math.floor(seconds / 86400);
        const h = Math.floor((seconds % 86400) / 3600);
        const m = Math.floor((seconds % 3600) / 60);
        const s = Math.floor(seconds % 60);
        const two = (n) => String(n).padStart(2, '0');
        if (d > 0) return `${d} j ${two(h)} h ${two(m)} min`;
        if (h > 0) return `${h} h ${two(m)} min ${two(s)} s`;
        return `${m} min ${two(s)} s`;
    };
    const frenchDate = (seconds) => {
        const date = new Date(seconds * 1000);
        const days = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
        const months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
        const two = (n) => String(n).padStart(2, '0');
        return `${days[date.getDay()]} ${date.getDate()} ${months[date.getMonth()]} à ${two(date.getHours())}:${two(date.getMinutes())}`;
    };

    /* Totaux, frais par gouvernorat, point relais et date d'arrivée selon le mode de livraison choisi */
    const checkout = document.querySelector('[data-checkout]');
    if (checkout) {
        const subtotal = Number(checkout.dataset.subtotal) || 0;
        const freeFrom = Number(root.dataset.freeFrom) || Infinity;
        const parse = (name) => { try { return JSON.parse(checkout.dataset[name] || '{}'); } catch (e) { return {}; } };
        const zones = parse('zones');        // zone => { standard, express, relais, extra }
        const zoneOf = parse('zoneOf');      // gouvernorat => zone
        const relaisOf = parse('relais');    // gouvernorat => [points relais]
        const governorate = checkout.querySelector('[data-governorate]');
        const feeOutput = checkout.querySelector('[data-fee-output]');
        const totalOutput = checkout.querySelector('[data-total-output]');
        const etaOutput = checkout.querySelector('[data-eta-output]');
        const addressField = checkout.querySelector('[data-address-field]');
        const relaisField = checkout.querySelector('[data-relais-field]');
        const relaisSelect = checkout.querySelector('[data-relais-select]');
        const addressInput = addressField?.querySelector('input');
        const zoneRates = () => zones[zoneOf[governorate?.value]] || zones[1] || {};

        const fillRelais = () => {
            const points = relaisOf[governorate?.value] || [];
            const wanted = relaisSelect.value || checkout.dataset.relaisChosen;
            relaisSelect.innerHTML = '';
            points.forEach((name) => {
                const option = document.createElement('option');
                option.value = name;
                option.textContent = name;
                if (name === wanted) option.selected = true;
                relaisSelect.appendChild(option);
            });
        };

        const refresh = () => {
            const mode = checkout.querySelector('input[name="mode"]:checked');
            if (!mode) return;
            const rates = zoneRates();
            checkout.querySelectorAll('input[name="mode"]').forEach((radio) => {
                const price = checkout.querySelector('[data-price-of="' + radio.value + '"]');
                const base = Number(rates[radio.value] ?? radio.dataset.fee);
                radio.dataset.fee = String(base);
                if (price) {
                    const free = radio.value === 'standard' && subtotal >= freeFrom;
                    price.textContent = free ? 'Offerte' : (base === 0 ? 'Gratuit' : money(base));
                }
            });
            const free = mode.value === 'standard' && subtotal >= freeFrom;
            const fee = free ? 0 : Number(mode.dataset.fee);
            feeOutput.textContent = fee === 0 ? 'Offerte' : money(fee);
            totalOutput.textContent = money(subtotal + fee);
            etaOutput.textContent = frenchDate(now() + (Number(mode.dataset.hours) + Number(rates.extra || 0)) * 3600);

            const relais = mode.value === 'relais';
            if (relaisField) {
                relaisField.hidden = !relais;
                addressField.hidden = relais;
                if (addressInput) addressInput.required = !relais;
                if (relais) fillRelais();
            }
        };
        checkout.querySelectorAll('input[name="mode"]').forEach((radio) => radio.addEventListener('change', refresh));
        governorate?.addEventListener('change', refresh);
        refresh();
        setInterval(refresh, 60000);
    }

    /* Suivi des commandes : étape, barre de progression et compte à rebours mis à jour chaque seconde */
    const labels = ['Confirmée', 'En préparation', 'Expédiée', 'Livrée'];
    const orders = Array.from(document.querySelectorAll('[data-order]'));
    const banner = document.querySelector('[data-track-banner]');
    const stageOf = (start, end, status) => {
        const progress = Math.max(0, Math.min(1, (now() - start) / Math.max(1, end - start)));
        if (status === 'annulee') return { key: 'annulee', rank: -1, progress };
        if (status === 'livree' || progress >= 1) return { key: 'livree', rank: 3, progress: 1 };
        if (progress >= EXPEDITION) return { key: 'expediee', rank: 2, progress };
        if (progress >= PREPARATION) return { key: 'preparation', rank: 1, progress };
        return { key: 'confirmee', rank: 0, progress };
    };
    const tick = () => {
        orders.forEach((card) => {
            if (card.dataset.status === 'annulee') return;
            const stage = stageOf(Number(card.dataset.start), Number(card.dataset.end), card.dataset.status);
            const chip = card.querySelector('[data-order-chip]');
            if (chip) {
                chip.textContent = labels[stage.rank];
                chip.className = `module-chip order-chip order-chip-${stage.key}`;
            }
            card.querySelectorAll('[data-step]').forEach((step) => {
                const rank = Number(step.dataset.step);
                step.classList.toggle('done', rank < stage.rank);
                step.classList.toggle('current', rank === stage.rank);
                if (rank === stage.rank) step.setAttribute('aria-current', 'step');
                else step.removeAttribute('aria-current');
            });
            const bar = card.querySelector('.order-progress');
            if (bar) bar.value = Math.round(stage.progress * 100);
            const text = card.querySelector('[data-eta-text]');
            if (text && stage.key === 'livree' && !text.dataset.done) {
                text.dataset.done = '1';
                text.innerHTML = `Livrée le <b>${frenchDate(Number(card.dataset.end))}</b>`;
            }
            if (stage.rank >= 2) card.querySelector('[data-cancel-form]')?.remove();
        });
        document.querySelectorAll('[data-countdown][data-end]').forEach((node) => {
            node.textContent = duration(Number(node.dataset.end) - now());
        });
        if (banner) {
            const stage = stageOf(Number(banner.dataset.start), Number(banner.dataset.end), '');
            const label = banner.querySelector('[data-track-label]');
            if (label) label.textContent = labels[stage.rank];
        }
    };
    if (orders.length || banner) {
        tick();
        setInterval(tick, 1000);
    }

    /* ---------- Animations : compteurs, packs et fidélité ---------- */
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const decimal = (value) => value.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    /* Fait glisser un nombre vers sa nouvelle valeur (compteur). `data-value` garde la valeur affichée. */
    const countTo = (element, target, { decimals = 0, from = null, duration = 750 } = {}) => {
        if (!element) return;
        const show = (value) => {
            element.textContent = decimals ? decimal(value) : Math.round(value).toLocaleString('fr-FR');
        };
        cancelAnimationFrame(element._frame || 0);
        const begin = from !== null ? from : Number(element.dataset.value) || 0;
        element.dataset.value = String(target);
        if (reduceMotion || begin === target) {
            show(target);
            return;
        }
        const started = performance.now();
        const step = (time) => {
            const progress = Math.min(1, (time - started) / duration);
            const eased = 1 - Math.pow(1 - progress, 3);
            show(begin + (target - begin) * eased);
            if (progress < 1) element._frame = requestAnimationFrame(step);
        };
        element._frame = requestAnimationFrame(step);
    };

    /* Lance une fonction la première fois qu'un bloc apparaît à l'écran. */
    const whenVisible = (element, run) => {
        if (!('IntersectionObserver' in window)) {
            run();
            return;
        }
        const observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                observer.disconnect();
                run();
            }
        }, { threshold: 0.25 });
        observer.observe(element);
    };

    /* Packs par objectif : la remise et le compteur d'économie suivent les produits cochés. */
    document.querySelectorAll('[data-pack]').forEach((card) => {
        const rate = (Number(card.dataset.discount) || 0) / 100;
        const minimum = Number(card.dataset.min) || 2;
        const boxes = Array.from(card.querySelectorAll('input[type="checkbox"]'));
        const saving = card.querySelector('[data-pack-saving]');
        const meter = card.querySelector('[data-pack-meter]');
        const hint = card.querySelector('[data-pack-hint]');
        const oldPrice = card.querySelector('[data-pack-old]');
        const newPrice = card.querySelector('[data-pack-new]');
        const submit = card.querySelector('button[type="submit"]');
        const percent = String(Number(card.dataset.discount)).replace('.', ',');
        const savingBox = saving ? saving.closest('strong') : null;

        const update = (animate) => {
            const picked = boxes.filter((box) => box.checked);
            const gross = picked.reduce((sum, box) => sum + Number(box.dataset.price), 0);
            const active = picked.length >= minimum;
            const saved = active ? Math.round(gross * rate * 100) / 100 : 0;
            if (animate) countTo(saving, saved, { decimals: 2 });
            else if (saving) { saving.dataset.value = String(saved); saving.textContent = decimal(saved); }
            if (meter) meter.style.setProperty('--w', (boxes.length ? picked.length / boxes.length * 100 : 0) + '%');
            if (oldPrice) { oldPrice.textContent = money(gross); oldPrice.hidden = !active; }
            if (newPrice) newPrice.textContent = money(gross - saved);
            if (hint) {
                const missing = minimum - picked.length;
                hint.textContent = active ? `Remise −${percent} % appliquée sur ${picked.length} produits.`
                    : picked.length === 0 ? 'Ajoute des produits pour faire grimper ton économie.'
                    : `Plus que ${missing} produit${missing > 1 ? 's' : ''} pour débloquer −${percent} %.`;
            }
            if (submit) submit.disabled = !active;
            card.classList.toggle('is-active', active);
            if (animate && savingBox && !reduceMotion) {
                savingBox.classList.remove('is-bump');
                void savingBox.offsetWidth;
                savingBox.classList.add('is-bump');
            }
        };

        boxes.forEach((box) => box.addEventListener('change', () => update(true)));
        update(false);
        // Entrée en scène : le compteur monte de 0 jusqu'à l'économie du pack complet.
        if (saving && !reduceMotion) {
            const target = Number(saving.dataset.value) || 0;
            saving.dataset.value = '0';
            saving.textContent = decimal(0);
            whenVisible(card, () => countTo(saving, target, { decimals: 2, duration: 1100 }));
        }
    });

    /* Fidélité : la barre se remplit et les points comptent quand le bloc devient visible. */
    document.querySelectorAll('[data-loyalty]').forEach((section) => {
        const counters = Array.from(section.querySelectorAll('[data-loy-count]'));
        if (reduceMotion) { section.classList.add('is-live'); return; }
        section.classList.add('js-anim');
        counters.forEach((element) => {
            const from = element.dataset.loyFrom !== undefined ? Number(element.dataset.loyFrom) : 0;
            element.textContent = from.toLocaleString('fr-FR');
            element.dataset.value = String(from);
        });
        whenVisible(section, () => {
            section.classList.add('is-live');
            counters.forEach((element) => {
                const target = Number(element.dataset.loyCount) || 0;
                countTo(element, target, { duration: 1500 });
            });
        });
    });

    /* Retour au bon endroit après une action sur le panier ou les commandes. */
    if (root.dataset.focus) document.getElementById(root.dataset.focus)?.scrollIntoView();
})();
