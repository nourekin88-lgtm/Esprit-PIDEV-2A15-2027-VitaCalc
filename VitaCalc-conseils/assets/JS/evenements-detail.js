(() => {
    'use strict';

    const box = document.getElementById('eventDetailData');
    if (!box) return;
    const d = box.dataset;
    const pageUrl = location.href.split('#')[0];
    const pad = (n) => String(n).padStart(2, '0');

    // Début / fin (2 h par défaut) en heure locale « flottante »
    const [y, mo, da] = d.date.split('-').map(Number);
    const [hh, mi] = d.time.split(':').map(Number);
    const start = new Date(y, mo - 1, da, hh, mi);
    const end = new Date(start.getTime() + 2 * 3600 * 1000);
    const stamp = (x) => `${x.getFullYear()}${pad(x.getMonth() + 1)}${pad(x.getDate())}T${pad(x.getHours())}${pad(x.getMinutes())}00`;
    const place = d.online === '1' ? 'En ligne' : d.place;
    const details = `${d.desc}\n\n${pageUrl}`;

    let toastTimer;
    function notify(message) {
        const el = document.getElementById('detailToast');
        if (!el) return;
        el.textContent = message;
        el.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.classList.remove('show'), 2600);
    }

    // ── Calendrier ────────────────────────────────────────────────────────
    const icsText = (v) => String(v).replace(/\\/g, '\\\\').replace(/\r?\n/g, '\\n').replace(/([,;])/g, '\\$1');
    document.getElementById('addIcs')?.addEventListener('click', () => {
        const lines = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//VitaCalc//Evenements//FR', 'CALSCALE:GREGORIAN', 'BEGIN:VEVENT',
            `UID:evenement-${d.id}@vitacalc`, `DTSTAMP:${stamp(new Date())}`,
            `DTSTART:${stamp(start)}`, `DTEND:${stamp(end)}`,
            `SUMMARY:${icsText(d.title)}`, `LOCATION:${icsText(place)}`, `DESCRIPTION:${icsText(details)}`,
            'END:VEVENT', 'END:VCALENDAR'
        ];
        const blob = new Blob([lines.join('\r\n')], { type: 'text/calendar;charset=utf-8' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `evenement-${d.id}.ics`;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(link.href), 1000);
        notify('📅 Fichier calendrier téléchargé');
    });
    const google = document.getElementById('addGoogle');
    if (google) {
        google.href = 'https://calendar.google.com/calendar/render?' + new URLSearchParams({
            action: 'TEMPLATE', text: d.title, dates: `${stamp(start)}/${stamp(end)}`, details, location: place
        }).toString();
    }

    // ── Partage ───────────────────────────────────────────────────────────
    const shareText = `${d.title} — ${pageUrl}`;
    const whatsapp = document.getElementById('shareWhatsapp');
    if (whatsapp) whatsapp.href = `https://wa.me/?text=${encodeURIComponent(shareText)}`;
    document.getElementById('shareCopy')?.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(pageUrl);
            notify('🔗 Lien copié');
        } catch (_) {
            const field = document.createElement('input');
            field.value = pageUrl;
            document.body.appendChild(field);
            field.select();
            const ok = document.execCommand('copy');
            field.remove();
            notify(ok ? '🔗 Lien copié' : 'Copiez le lien depuis la barre d’adresse');
        }
    });
    const nativeShare = document.getElementById('shareNative');
    if (nativeShare && navigator.share) {
        nativeShare.hidden = false;
        nativeShare.addEventListener('click', () => navigator.share({ title: d.title, text: d.title, url: pageUrl }).catch(() => {}));
    }

    // ── Carte du lieu + itinéraire ────────────────────────────────────────
    const lat = parseFloat(d.lat);
    const lng = parseFloat(d.lng);
    const route = document.getElementById('routeLink');
    if (route && !Number.isNaN(lat)) {
        route.href = `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(`${lat},${lng}`)}`;
    }
    const mapEl = document.getElementById('detailMap');
    if (mapEl) {
        if (!window.L || Number.isNaN(lat)) {
            mapEl.textContent = 'La carte n’a pas pu être chargée (connexion Internet requise).';
            mapEl.classList.add('map-fallback');
        } else {
            const map = L.map(mapEl, { scrollWheelZoom: false }).setView([lat, lng], 13);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>'
            }).addTo(map);
            const popup = document.createElement('div');
            const strong = document.createElement('strong');
            strong.textContent = d.place;
            popup.appendChild(strong);
            L.marker([lat, lng], { icon: L.divIcon({ className: 'detail-pin', html: '<span>⌖</span>', iconSize: [34, 34], iconAnchor: [17, 34] }) })
                .addTo(map).bindPopup(popup);
        }
    }

    // ── Avis et notes (métier simple) ─────────────────────────────────────
    const avis = document.getElementById('avis');
    if (avis) {
        const csrf = document.querySelector('meta[name="event-csrf"]')?.content || '';
        const call = async (method, query, body) => {
            const response = await fetch(`api-evenements.php?resource=avis${query}`, {
                method,
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
                body: body ? JSON.stringify(body) : undefined
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Une erreur est survenue.');
            return data;
        };
        const comment = document.getElementById('avisComment');
        const counter = document.getElementById('avisCount');
        const error = document.getElementById('avisError');
        const updateCount = () => { if (comment && counter) counter.textContent = `${comment.value.length} / ${comment.maxLength}`; };
        comment?.addEventListener('input', updateCount);
        updateCount();

        document.getElementById('avisSubmit')?.addEventListener('click', async (event) => {
            const note = avis.querySelector('input[name="note"]:checked');
            error.textContent = '';
            if (!note) { error.textContent = 'Choisissez une note de 1 à 5 étoiles.'; return; }
            event.currentTarget.disabled = true;
            try {
                await call('POST', '', { id_evenement: Number(avis.dataset.event), note: Number(note.value), commentaire: comment.value });
                location.hash = 'avis';
                location.reload();
            } catch (err) {
                error.textContent = err.message;
                event.currentTarget.disabled = false;
            }
        });
        avis.querySelectorAll('[data-avis-delete]').forEach((button) => button.addEventListener('click', async () => {
            if (!window.confirm('Supprimer votre avis ?')) return;
            try {
                await call('DELETE', `&id=${encodeURIComponent(button.dataset.avisDelete)}`);
                location.hash = 'avis';
                location.reload();
            } catch (err) { notify(err.message); }
        }));
    }
})();
