<?php
$profilePage = siteHasAccess() ? 'inscription' : 'creer-compte';
$profileLabel = siteHasAccess() ? 'Mon profil' : 'S’inscrire';
$sectionLabel = $adminArea ? 'Nutrition' : 'Espace nutrition';
if ($currentPage === 'admin') {
    $sectionLabel = 'Tableau de bord';
}
if (isset($eventsPage)) {
    $sectionLabel = 'Événements';
}
if ($currentPage === 'conseils' || str_starts_with($currentPage, 'admin-conseils')) {
    $sectionLabel = 'Conseils';
}
if (in_array($currentPage, ['mini-shop', 'admin-mini-shop'], true)) {
    $sectionLabel = 'Mini Shop';
}
if (str_starts_with($currentPage, 'suivi-sportif') || str_starts_with($currentPage, 'admin-sport-')) {
    $sectionLabel = 'Suivi sportif';
}
if ($currentPage === 'mon-compte') {
    $sectionLabel = 'Mon compte';
}
if ($currentPage === 'inscription') {
    $sectionLabel = nutritionProfileId() === null ? 'Inscription' : 'Mon profil';
}
if (in_array($currentPage, ['connexion', 'connexion-admin', 'creer-compte'], true)) {
    $sectionLabel = $currentPage === 'creer-compte' ? 'Inscription' : 'Connexion';
}
?>
<header class="topbar" id="haut">
    <div class="topbar-inner">
        <button class="icon-button menu-toggle" type="button" aria-controls="navigation" aria-expanded="false" aria-label="Ouvrir le menu" data-menu-toggle>
            <?= icon('menu') ?>
        </button>
        <div class="breadcrumb">
            <a href="<?= e(route($adminArea ? 'admin' : 'accueil')) ?>"><?= $adminArea ? 'Administration' : 'VitaCalc' ?></a>
            <?= icon('chevron', 14) ?>
            <span><?= e($sectionLabel) ?></span>
        </div>
        <?php if ($adminArea && isAdmin()): ?>
            <span class="top-label"><span></span> Administrateur</span>
        <?php else: ?>
            <div class="top-actions">
                <?php if (siteClientId() !== null): ?>
                    <?php require __DIR__ . '/partials/account-menu.php'; ?>
                <?php else: ?>
                    <a class="button button-primary signup-entry" href="<?= e(route($profilePage)) ?>"
                        <?= $currentPage === $profilePage ? 'aria-current="page"' : '' ?>>
                        <?= icon('profile', 17) ?> <?= e($profileLabel) ?>
                    </a>
                <?php endif; ?>
                <?php if (isAdmin()): ?>
                    <a class="top-label" href="<?= e(route('admin')) ?>"><?= icon('shield', 15) ?> <span>Administration</span></a>
                <?php elseif (!siteHasAccess()): ?>
                    <a class="top-label" href="<?= e(route('connexion')) ?>"><?= icon('lock', 15) ?> <span>Connexion</span></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</header>
