<?php
$links = [
    'accueil' => ['Vue d’ensemble', 'home'],
    (siteHasAccess() ? 'inscription' : 'creer-compte') => [siteHasAccess() ? 'Mon profil' : 'S’inscrire', 'profile'],
    'nutrition' => ['Nutrition', 'bowl'],
] + NutritionController::EXTRA_SECTIONS + [
    'notifications' => ['Notifications', 'bell'],
];
?>
<link rel="stylesheet" href="assets/CSS/navsub.css?v=3">
<?php
$sousMenus = [
    'nutrition' => ['page' => route('regimes'), 'liens' => [
        ['Régimes alimentaires', route('regimes'), false],
        ['Objectifs nutritionnels', route('objectifs'), false],
    ]],
    'preparation-repas' => ['page' => 'preparation-repas/index.php?page=recettes', 'liens' => [
        ['Recettes', 'preparation-repas/index.php?page=recettes', false],
        ['Ingrédients', 'preparation-repas/index.php?page=ingredients', true],
        ['Mon frigo', 'preparation-repas/index.php?page=frigo', true],
        ['Favoris', 'preparation-repas/index.php?page=favoris', true],
        ['Liste de courses', 'preparation-repas/index.php?page=courses', true],
    ]],
    'suivi-sportif' => ['page' => route('suivi-sportif'), 'liens' => [
        ['Nos programmes', route('suivi-sportif') . '#programmes', false],
        ['Exercices à découvrir', route('suivi-sportif') . '#exercices-decouvrir', false],
        ['Bibliothèque d’exercices', route('suivi-sportif-exercices'), false],
        ['Mon programme', route('suivi-sportif-mon-programme'), false],
    ]],
    'evenements' => ['page' => route('evenements'), 'liens' => [
        ['Tous les événements', route('evenements'), false],
        ['Carte de Tunis', route('evenements') . '#carte', false],
        ['Mes billets', route('mes-billets'), true],
    ]],
    'conseils' => ['page' => route('conseils'), 'liens' => [
        ['Personnaliser mes conseils', route('conseils') . '#personnaliser', false],
        ['Mes conseils du jour', route('conseils') . '#recommandations', false],
        ['Toutes les catégories', route('conseils') . '#categories', false],
        ['Exercices guidés', route('conseils') . '#exercices-guides', false],
    ]],
    'mini-shop' => ['page' => route('mini-shop'), 'liens' => [
        ['Packs par objectif', route('mini-shop') . '#packs', false],
        ['Nos produits', route('mini-shop') . '#boutique', false],
        ['Programme fidélité', route('mini-shop') . '#fidelite', false],
    ]],
];
?>
<nav class="side-nav" aria-label="Navigation nutrition">
    <?php foreach ($links as $key => [$label, $symbol]): ?>
        <?php if (isset($sousMenus[$key])): ?>
            <?php $cible = $sousMenus[$key]; $dansModule = match ($key) {
                'nutrition' => in_array($currentPage, ['regimes', 'objectifs'], true),
                'suivi-sportif' => str_starts_with($currentPage, 'suivi-sportif'),
                'evenements' => in_array($currentPage, ['evenements', 'evenement', 'evenement-inscription', 'billet', 'mes-billets'], true),
                default => $currentPage === $key,
            }; ?>
            <div class="nav-group">
                <a class="nav-link<?= $dansModule ? ' active' : '' ?>" href="<?= e($cible['page']) ?>"<?= $dansModule ? ' aria-current="page"' : '' ?>><span class="nav-symbol"><?= icon($symbol, 18) ?></span><span><?= e($label) ?></span></a>
                <details class="nav-sub"<?= $dansModule ? ' open' : '' ?>>
                    <summary aria-label="Afficher ou masquer les pages de <?= e($label) ?>"></summary>
                    <div class="nav-sub-list">
                        <?php foreach ($cible['liens'] as [$texte, $href, $connecte]): ?>
                            <?php if (!$connecte || siteHasAccess()): ?><a href="<?= e($href) ?>"><?= e($texte) ?></a><?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </details>
            </div>
            <?php continue; ?>
        <?php endif; ?>
        <a class="nav-link<?= $currentPage === $key || ($key === 'suivi-sportif' && str_starts_with($currentPage, 'suivi-sportif-')) ? ' active' : '' ?>" href="<?= e(route($key)) ?>"
            <?= $currentPage === $key || ($key === 'suivi-sportif' && str_starts_with($currentPage, 'suivi-sportif-')) ? 'aria-current="page"' : '' ?>>
            <span class="nav-symbol"><?= icon($symbol, 18) ?></span>
            <span><?= e($label) ?></span>
        </a>
    <?php endforeach; ?>
</nav>
