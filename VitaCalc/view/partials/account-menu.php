<?php
/** Menu du compte affiché en haut de chaque rubrique pour un client connecté (avatar, prénom, liens). */
$member = $_SESSION['meal_user'] ?? [];
?>
<details class="acm" data-account-menu>
    <summary class="acm-chip" aria-label="Menu du compte de <?= e((string) ($member['prenom'] ?? '')) ?>">
        <span class="acm-avatar"><?= e(accountInitials($member)) ?></span>
        <span class="acm-first"><?= e((string) ($member['prenom'] ?? '')) ?></span>
        <span class="acm-caret"><?= icon('caret', 14) ?></span>
    </summary>
    <div class="acm-panel">
        <p class="acm-mail"><?= e((string) ($member['email'] ?? '')) ?></p>
        <a class="acm-item<?= $currentPage === 'mon-compte' ? ' is-current' : '' ?>" href="<?= e(route('mon-compte')) ?>"><?= icon('profile', 17) ?> Mon compte</a>
        <a class="acm-item<?= $currentPage === 'inscription' ? ' is-current' : '' ?>" href="<?= e(route('inscription')) ?>"><?= icon('target', 17) ?> Mon profil nutritionnel</a>
        <a class="acm-item" href="preparation-repas/index.php?page=favoris"><?= icon('heart', 17) ?> Mes favoris</a>
        <hr class="acm-sep">
        <form method="post" action="<?= e(route('deconnexion')) ?>">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <button class="acm-item acm-logout" type="submit"><?= icon('logout', 17) ?> Se déconnecter</button>
        </form>
    </div>
</details>
