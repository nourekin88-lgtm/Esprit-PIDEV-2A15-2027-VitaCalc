<?php
$field = static function (string $name, string $label, string $type, string $autocomplete, int $max) use ($values, $errors): void {
    $error = $errors[$name] ?? null;
    ?>
    <div class="form-field">
        <label for="<?= e($name) ?>"><?= e($label) ?></label>
        <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" autocomplete="<?= e($autocomplete) ?>"
               maxlength="<?= $max ?>" value="<?= e($values[$name] ?? '') ?>" <?= $name === 'telephone' ? '' : 'required' ?>
               <?= $error ? 'aria-invalid="true" aria-describedby="erreur-' . e($name) . '"' : '' ?>>
        <?php if ($error): ?><p class="field-error" id="erreur-<?= e($name) ?>"><?= e($error) ?></p><?php endif; ?>
    </div>
    <?php
};
$passwordField = static function (string $name, string $label, string $autocomplete) use ($errors): void {
    $error = $errors[$name] ?? null;
    ?>
    <div class="form-field">
        <label for="<?= e($name) ?>"><?= e($label) ?></label>
        <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="password" maxlength="72" autocomplete="<?= e($autocomplete) ?>"
               <?= $error ? 'aria-invalid="true" aria-describedby="erreur-' . e($name) . '"' : '' ?>>
        <?php if ($error): ?><p class="field-error" id="erreur-<?= e($name) ?>"><?= e($error) ?></p><?php endif; ?>
    </div>
    <?php
};
?>
<header class="mc-hero">
    <span class="mc-hero-icon"><?= icon('profile', 26) ?></span>
    <div>
        <h1>Mon compte</h1>
        <p>Gérez vos informations personnelles et votre mot de passe.</p>
    </div>
    <a class="button button-light mc-hero-link" href="<?= e(route('inscription')) ?>"><?= icon('target', 17) ?> Mon profil nutritionnel</a>
</header>

<div class="mc-grid">
    <aside class="mc-card mc-identity" aria-label="Résumé du compte">
        <span class="mc-avatar"><?= e(accountInitials($account)) ?></span>
        <h2><?= e($account['prenom'] . ' ' . $account['nom']) ?></h2>
        <p class="mc-mail"><?= e($account['email']) ?></p>
        <span class="count"><?= icon('shield', 14) ?> Client</span>
        <dl class="mc-stats">
            <div><dd><?= (int) $favorites ?></dd><dt>favori<?= $favorites > 1 ? 's' : '' ?></dt></div>
            <div><dd><?= $since ? e(date('d/m/Y', $since)) : '—' ?></dd><dt>membre depuis</dt></div>
        </dl>
        <a class="text-link" href="preparation-repas/index.php?page=favoris"><?= icon('heart', 16) ?> Voir mes favoris</a>
    </aside>

    <section class="mc-card" aria-labelledby="mc-info">
        <form method="post" action="<?= e(route('mon-compte')) ?>" novalidate>
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <h2 id="mc-info">Informations</h2>
            <div class="mc-two">
                <?php $field('prenom', 'Prénom', 'text', 'given-name', 60); ?>
                <?php $field('nom', 'Nom', 'text', 'family-name', 60); ?>
            </div>
            <div class="mc-two">
                <div class="form-field">
                    <label for="email">E-mail</label>
                    <input id="email" type="email" value="<?= e($account['email']) ?>" disabled>
                </div>
                <?php $field('telephone', 'Téléphone', 'tel', 'tel', 20); ?>
            </div>

            <h2 class="mc-sub">Changer le mot de passe</h2>
            <p class="mc-hint">Laissez vide pour conserver votre mot de passe actuel.</p>
            <div class="mc-three">
                <?php $passwordField('motDePasseActuel', 'Mot de passe actuel', 'current-password'); ?>
                <?php $passwordField('nouveauMotDePasse', 'Nouveau mot de passe', 'new-password'); ?>
                <?php $passwordField('confirmation', 'Confirmation', 'new-password'); ?>
            </div>
            <button class="button button-primary" type="submit"><?= icon('check', 17) ?> Enregistrer</button>
        </form>
    </section>
</div>
