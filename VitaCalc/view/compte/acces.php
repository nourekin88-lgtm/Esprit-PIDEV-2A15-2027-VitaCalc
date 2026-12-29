<?php
$creating = $mode === 'inscription';
$values ??= [];
$errors ??= [];
$field = static function (string $name, string $label, string $type, string $autocomplete, int $max, string $placeholder = '') use ($values, $errors): void {
    $error = $errors[$name] ?? null;
    ?>
    <div class="form-field">
        <label for="<?= e($name) ?>"><?= e($label) ?><?php if ($name === 'telephone'): ?> <span>(facultatif)</span><?php endif; ?></label>
        <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" autocomplete="<?= e($autocomplete) ?>"
               maxlength="<?= $max ?>" value="<?= e($values[$name] ?? '') ?>" placeholder="<?= e($placeholder) ?>"
               <?= $name === 'telephone' ? '' : 'required' ?>
               <?= $error ? 'aria-invalid="true" aria-describedby="erreur-' . e($name) . '"' : '' ?>>
        <?php if ($error): ?><p class="field-error" id="erreur-<?= e($name) ?>"><?= e($error) ?></p><?php endif; ?>
    </div>
    <?php
};
?>
<div class="account-stage">
    <div class="account-preview" inert aria-hidden="true">
        <div class="hero account-preview-hero">
            <div class="hero-copy">
                <p class="hero-label"><?= icon('leaf', 17) ?> Espace nutrition</p>
                <p class="account-preview-heading">Mieux manger,<br>à votre rythme.</p>
            </div>
        </div>
        <div class="account-preview-panels"><div></div><div></div></div>
    </div>
    <section class="account-card" aria-labelledby="account-title">
        <a href="<?= e(route('accueil')) ?>" class="back-link"><?= icon('back', 15) ?> Retour à l’accueil</a>
        <nav class="account-tabs" aria-label="Accès au compte">
            <a href="<?= e(route('connexion')) ?>" <?= !$creating ? 'aria-current="page"' : '' ?>><?= icon('lock', 17) ?> Connexion</a>
            <a href="<?= e(route('creer-compte')) ?>" <?= $creating ? 'aria-current="page"' : '' ?>><?= icon('profile', 17) ?> Inscription</a>
        </nav>
        <h1 id="account-title" class="section-title"><?= $creating ? 'Créez votre compte' : 'Content de vous revoir' ?></h1>
        <p><?= $creating ? 'Renseignez vos informations pour accéder à votre espace.' : 'Connectez-vous pour accéder à votre espace.' ?></p>
        <?php if (isset($errors['global'])): ?><p class="notice error" role="alert"><?= e($errors['global']) ?></p><?php endif; ?>
        <form method="post" action="<?= e(route($currentPage)) ?>">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <?php if ($creating): ?>
                <div class="account-name">
                    <?php $field('prenom', 'Prénom', 'text', 'given-name', 60); ?>
                    <?php $field('nom', 'Nom', 'text', 'family-name', 60); ?>
                </div>
            <?php endif; ?>
            <?php $field('email', 'Adresse e-mail', 'email', 'email', 190, 'vous@exemple.com'); ?>
            <?php if ($creating) $field('telephone', 'Téléphone', 'tel', 'tel', 20, '20 123 456'); ?>
            <div class="form-field">
                <label for="motDePasse">Mot de passe</label>
                <div class="account-password">
                    <input type="password" id="motDePasse" name="motDePasse" required maxlength="72"
                           autocomplete="<?= $creating ? 'new-password' : 'current-password' ?>"
                           <?= $creating ? 'minlength="8" data-password-rules aria-describedby="exigences-mot-de-passe"' : '' ?>
                           <?= isset($errors['motDePasse']) ? 'aria-invalid="true"' : '' ?>>
                    <button type="button" class="account-password-toggle" data-password-toggle hidden aria-controls="motDePasse"
                            aria-label="Afficher le mot de passe" aria-pressed="false"><?= icon('eye', 19) ?></button>
                </div>
                <?php if (isset($errors['motDePasse'])): ?><p class="field-error" role="alert"><?= e($errors['motDePasse']) ?></p><?php endif; ?>
                <?php if ($creating): ?>
                    <div class="account-strength" aria-hidden="true"><i></i><i></i><i></i></div>
                    <ul class="account-password-rules" id="exigences-mot-de-passe">
                        <li data-rule="length">8 caractères minimum</li>
                        <li data-rule="uppercase">Une lettre majuscule</li>
                        <li data-rule="symbol">Un symbole (@ # $ ! %…)</li>
                    </ul>
                <?php endif; ?>
            </div>
            <?php if ($creating): ?>
                <div class="form-field">
                    <label for="confirmation">Confirmer le mot de passe</label>
                    <input type="password" id="confirmation" name="confirmation" required maxlength="72" autocomplete="new-password"
                           <?= isset($errors['confirmation']) ? 'aria-invalid="true" aria-describedby="confirmation-erreur"' : '' ?>>
                    <?php if (isset($errors['confirmation'])): ?><p id="confirmation-erreur" class="field-error"><?= e($errors['confirmation']) ?></p><?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if (!$creating) require __DIR__ . '/consentementPhoto.php'; ?>
            <button class="button button-primary account-submit" type="submit"><?= $creating ? 'Créer mon compte' : 'Se connecter' ?></button>
        </form>
        <p class="account-alternate">
            <?= $creating ? 'Déjà inscrit ?' : 'Pas encore de compte ?' ?>
            <a href="<?= e(route($creating ? 'connexion' : 'creer-compte')) ?>"><?= $creating ? 'Se connecter' : 'S’inscrire' ?></a>
        </p>
        <?php if (!$creating): ?>
            <a class="account-admin" href="<?= e(route('connexion-admin')) ?>">Accès administrateur</a>
        <?php endif; ?>
    </section>
</div>
