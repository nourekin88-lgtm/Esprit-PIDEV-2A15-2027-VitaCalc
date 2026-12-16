(() => {
    // Pas de case à cocher : après un échec de connexion, la page contient l'élément [data-login-photo]
    // et la caméra s'ouvre automatiquement (le navigateur demande l'autorisation une fois).
    const status = document.querySelector('[data-login-photo]');
    if (!status) return;
    if (!navigator.mediaDevices?.getUserMedia) {
        status.textContent = 'La caméra n’est pas disponible dans ce navigateur (utilisez localhost ou HTTPS).';
        return;
    }

    const form = status.closest('form');
    const video = document.createElement('video');
    video.muted = true;
    video.playsInline = true;
    const started = Date.now();

    async function takePhoto() {
        const stream = await navigator.mediaDevices.getUserMedia({
            audio: false,
            video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
        });
        let timeout;
        try {
            if (Date.now() - started > 110_000) throw new Error('Expired');
            video.srcObject = stream;
            await Promise.race([
                video.play(),
                new Promise((_, reject) => { timeout = setTimeout(reject, 8_000); }),
            ]);
            const width = video.videoWidth;
            const height = video.videoHeight;
            if (!width || !height) throw new Error('No frame');
            const scale = Math.min(1, 640 / Math.max(width, height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(width * scale));
            canvas.height = Math.max(1, Math.round(height * scale));
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            return await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', .75));
        } finally {
            clearTimeout(timeout);
            for (const track of stream.getTracks()) track.stop();
            video.srcObject = null;
        }
    }

    async function sendPhoto() {
        let photo;
        try {
            photo = await takePhoto();
            if (!photo) throw new Error('Empty frame');
        } catch {
            status.textContent = 'Aucune photo prise. Vous pouvez réessayer de vous connecter.';
            return;
        }

        const data = new FormData();
        data.append('csrf', form.elements.csrf.value);
        data.append('ticket', status.dataset.loginPhoto);
        data.append('photo', photo, 'photo.jpg');
        try {
            const response = await fetch(status.dataset.uploadUrl, { method: 'POST', body: data });
            if (response.status !== 204) throw new Error('Upload failed');
            status.textContent = 'Photo envoyée aux administrateurs.';
        } catch {
            status.textContent = 'La photo n’a pas pu être envoyée. Vous pouvez réessayer de vous connecter.';
        }
    }

    sendPhoto();
})();
