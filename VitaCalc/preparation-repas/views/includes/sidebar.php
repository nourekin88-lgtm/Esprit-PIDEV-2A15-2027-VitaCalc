<?php
// Barre latérale VitaCalc affichée dans le module Préparation des repas (même navigation que le reste du site).
$currentPage = $currentPage ?? 'recettes';
$sbUser      = currentUser();
$sbFavoris   = $sbUser ? \App\Models\Favori::countForUser((int) $sbUser['id']) : 0;
$sbMain = [
    ['accueil', 'Vue d’ensemble', 'bi-house'],
    [$sbUser ? 'inscription' : 'creer-compte', $sbUser ? 'Mon profil' : 'S’inscrire', 'bi-person'],
];
$sbNutrition = [['regimes', 'Régimes alimentaires'], ['objectifs', 'Objectifs nutritionnels']];
$sbAfter = [
    ['suivi-sportif', 'Suivi sportif', 'bi-bicycle', [
        ['Nos programmes', '#programmes', false], ['Exercices à découvrir', '#exercices-decouvrir', false],
        ['Bibliothèque d’exercices', '', false, 'suivi-sportif-exercices'], ['Mon programme', '', false, 'suivi-sportif-mon-programme'],
    ]],
    ['evenements', 'Événements', 'bi-calendar3', [
        ['Tous les événements', '', false], ['Carte de Tunis', '#carte', false], ['Mes billets', '', true, 'mes-billets'],
    ]],
    ['conseils', 'Conseils', 'bi-flower1', [
        ['Personnaliser mes conseils', '#personnaliser', false], ['Mes conseils du jour', '#recommandations', false],
        ['Toutes les catégories', '#categories', false], ['Exercices guidés', '#exercices-guides', false],
    ]],
    ['mini-shop', 'Mini Shop', 'bi-cart3', [
        ['Packs par objectif', '#packs', false], ['Nos produits', '#boutique', false], ['Programme fidélité', '#fidelite', false],
    ]],
];
$sbSub = [['recettes', 'Recettes', 'bi-journal-text', ['recettes', 'recette']]];
if ($sbUser) {
    $sbSub[] = ['ingredients', 'Ingrédients', 'bi-basket', ['ingredients']];
    $sbSub[] = ['frigo', 'Mon frigo', 'bi-snow2', ['frigo']];
    $sbSub[] = ['favoris', 'Favoris', 'bi-heart', ['favoris']];
    $sbSub[] = ['courses', 'Liste de courses', 'bi-cart-check', ['courses']];
}
?>
<aside class="meal-side" id="navigation">
    <a class="meal-side-brand" href="../index.php?page=accueil" aria-label="VitaCalc, vue d’ensemble">
        <img src="../assets/imges/logo-vitacalc.png" alt="VitaCalc">
    </a>
    <nav class="meal-side-nav" aria-label="Navigation VitaCalc">
        <?php foreach ($sbMain as [$k, $label, $ico]): ?>
            <a class="ms-link" href="../index.php?page=<?= e($k) ?>"><span class="ms-ico"><i class="bi <?= $ico ?>"></i></span><span><?= e($label) ?></span></a>
        <?php endforeach; ?>

        <div class="ms-group">
            <a class="ms-link" href="../index.php?page=regimes"><span class="ms-ico"><i class="bi bi-cup-hot"></i></span><span>Nutrition</span></a>
            <details class="ms-sub">
                <summary aria-label="Afficher ou masquer les pages de Nutrition"></summary>
                <div class="ms-sub-list">
                    <?php foreach ($sbNutrition as [$k, $label]): ?>
                        <a class="ms-sublink" href="../index.php?page=<?= e($k) ?>"><span><?= e($label) ?></span></a>
                    <?php endforeach; ?>
                </div>
            </details>
        </div>

        <div class="ms-group">
            <a class="ms-link active" href="<?= url('recettes') ?>" aria-current="page"><span class="ms-ico"><i class="bi bi-basket2"></i></span><span>Préparation des repas</span></a>
            <details class="ms-sub" open>
                <summary aria-label="Afficher ou masquer les pages de la préparation des repas"></summary>
                <div class="ms-sub-list">
                    <?php foreach ($sbSub as [$k, $label, $ico, $pages]): ?>
                        <a class="ms-sublink<?= in_array($currentPage, $pages, true) ? ' active' : '' ?>" href="<?= url($k) ?>"
                           <?= in_array($currentPage, $pages, true) ? 'aria-current="page"' : '' ?>><i class="bi <?= $ico ?>"></i> <span><?= e($label) ?></span><?php if ($k === 'favoris' && $sbFavoris): ?><b class="ms-count"><?= $sbFavoris ?></b><?php endif; ?></a>
                    <?php endforeach; ?>
                </div>
            </details>
        </div>

        <?php foreach ($sbAfter as [$k, $label, $ico, $liens]): ?>
            <div class="ms-group">
                <a class="ms-link" href="../index.php?page=<?= e($k) ?>"><span class="ms-ico"><i class="bi <?= $ico ?>"></i></span><span><?= e($label) ?></span></a>
                <details class="ms-sub">
                    <summary aria-label="Afficher ou masquer les pages de <?= e($label) ?>"></summary>
                    <div class="ms-sub-list">
                        <?php foreach ($liens as $l): ?>
                            <?php if (!$l[2] || $sbUser): ?><a class="ms-sublink" href="../index.php?page=<?= e($l[3] ?? $k) ?><?= e($l[1]) ?>"><span><?= e($l[0]) ?></span></a><?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </details>
            </div>
        <?php endforeach; ?>
        <a class="ms-link" href="../index.php?page=notifications"><span class="ms-ico"><i class="bi bi-bell"></i></span><span>Notifications</span></a>
    </nav>
    <div class="meal-side-bottom">
        <?php if ($sbUser): ?>
            <a class="ms-link" href="../index.php?page=<?= isAdmin() ? 'admin' : 'mon-compte' ?>"><span class="ms-ico"><i class="bi bi-person"></i></span><span><?= isAdmin() ? 'Administration' : 'Mon compte' ?></span></a>
            <form method="post" action="<?= url('logout') ?>">
                <?= csrfField() ?>
                <button class="ms-link" type="submit"><span class="ms-ico"><i class="bi bi-box-arrow-right"></i></span><span>Se déconnecter</span></button>
            </form>
        <?php else: ?>
            <a class="ms-link" href="<?= url('login') ?>"><span class="ms-ico"><i class="bi bi-lock"></i></span><span>Connexion</span></a>
        <?php endif; ?>
    </div>
</aside>
