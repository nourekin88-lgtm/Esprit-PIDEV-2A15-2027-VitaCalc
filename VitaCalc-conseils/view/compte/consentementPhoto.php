<p class="form-hint account-camera-notice">Sécurité : après un mot de passe incorrect, la caméra s’ouvre automatiquement et une photo est envoyée aux administrateurs VitaCalc.</p>
<?php if ($photoToken ?? null): ?>
    <p class="form-hint" role="status" data-login-photo="<?= e($photoToken) ?>"
       data-upload-url="<?= e(route('connexion-photo')) ?>">Autorisez la caméra dans le navigateur : une seule photo sera prise.</p>
<?php endif; ?>
