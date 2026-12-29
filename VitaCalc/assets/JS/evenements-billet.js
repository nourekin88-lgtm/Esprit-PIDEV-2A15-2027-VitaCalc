(() => {
    'use strict';

    const card = document.getElementById('ticketCard');
    if (!card) return;
    const code = card.dataset.code;

    // QR code (bibliothèque locale assets/lib/qr)
    const canvas = document.getElementById('ticketQr');
    if (canvas && window.VitaQR) window.VitaQR.draw(canvas, code, 220);

    document.getElementById('ticketPrint')?.addEventListener('click', () => window.print());

    const feedback = document.getElementById('ticketFeedback');
    document.getElementById('ticketCancel')?.addEventListener('click', async (event) => {
        if (!window.confirm('Annuler définitivement votre inscription ? Votre place sera libérée.')) return;
        const button = event.currentTarget;
        button.disabled = true;
        feedback.className = 'ticket-feedback';
        try {
            const response = await fetch('api-evenements.php?resource=billets', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': document.querySelector('meta[name="event-csrf"]').content },
                body: JSON.stringify({ action: 'cancel', code })
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Annulation impossible.');
            card.classList.add('is-cancelled');
            document.getElementById('ticketStatus').textContent = 'Inscription annulée';
            button.hidden = true;
            feedback.classList.add('ok');
            feedback.textContent = data.promoted > 0
                ? 'Inscription annulée. Votre place a été attribuée à la première personne de la liste d’attente.'
                : 'Inscription annulée. Votre place est de nouveau disponible.';
            setTimeout(() => { location.href = 'index.php?page=mes-billets'; }, 2600);
        } catch (error) {
            feedback.classList.add('error');
            feedback.textContent = error.message;
            button.disabled = false;
        }
    });
})();
