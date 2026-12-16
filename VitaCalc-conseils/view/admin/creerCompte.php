<header class="page-heading">
    <h1><?= e($title) ?></h1>
    <p>Ce compte pourra accéder au back-office de VitaCalc.</p>
</header>
<form class="form-panel" method="post" action="<?= e(route($currentPage)) ?>">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
    <?php if (isset($errors['global'])): ?>
        <p class="notice error" role="alert"><?= e($errors['global']) ?></p>
    <?php endif; ?>
    <div class="form-field">
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" required maxlength="190"
               value="<?= e($email) ?>" autocapitalize="none" spellcheck="false" autocomplete="email"
               aria-describedby="email-aide<?= isset($errors['email']) ? ' email-erreur' : '' ?>"
               <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>>
        <p class="form-hint" id="email-aide">Utilisez une adresse contenant @, par exemple admin@exemple.com.</p>
        <?php if (isset($errors['email'])): ?>
            <p class="field-error" id="email-erreur"><?= e($errors['email']) ?></p>
        <?php endif; ?>
    </div>
    <div class="form-field">
        <label for="mot_de_passe">Mot de passe</label>
        <input id="mot_de_passe" name="mot_de_passe" type="password" required minlength="12" maxlength="72"
               autocomplete="new-password" aria-describedby="mot-de-passe-aide<?= isset($errors['mot_de_passe']) ? ' mot-de-passe-erreur' : '' ?>"
               <?= isset($errors['mot_de_passe']) ? 'aria-invalid="true"' : '' ?>>
        <p class="form-hint" id="mot-de-passe-aide">Au moins 12 caractères, avec une majuscule, une minuscule, un chiffre et un symbole.</p>
        <?php if (isset($errors['mot_de_passe'])): ?>
            <p class="field-error" id="mot-de-passe-erreur"><?= e($errors['mot_de_passe']) ?></p>
        <?php endif; ?>
    </div>
    <div class="form-field">
        <label for="confirmation">Confirmer le mot de passe</label>
        <input id="confirmation" name="confirmation" type="password" required minlength="12" maxlength="72"
               autocomplete="new-password"
               <?= isset($errors['confirmation']) ? 'aria-invalid="true" aria-describedby="confirmation-erreur"' : '' ?>>
        <?php if (isset($errors['confirmation'])): ?>
            <p class="field-error" id="confirmation-erreur"><?= e($errors['confirmation']) ?></p>
        <?php endif; ?>
    </div>
    <div class="form-actions">
        <button class="button button-primary" type="submit"><?= icon('check', 18) ?> Créer le compte</button>
        <a class="button button-secondary" href="<?= e(route('admin')) ?>">Annuler</a>
    </div>
</form>
