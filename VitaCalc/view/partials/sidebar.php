<aside class="sidebar" id="navigation">
    <a class="brand" href="<?= e(route('accueil')) ?>" aria-label="VitaCalc, vue d’ensemble">
        <img src="assets/imges/logo-vitacalc.png" alt="VitaCalc">
    </a>
    <?php if ($adminArea): ?>
        <?php
        $groups = [
            'Administration' => [
                ['admin', 'Tableau de bord', 'grid', null],
                ['admin-utilisateurs', 'Utilisateurs', 'profile', null],
                ['admin-comptes-ajouter', 'Ajouter un administrateur', 'users', null],
                ['admin-alertes-connexion', 'Sécurité', 'shield', null],
            ],
            'Nutrition' => [
                ['admin-regimes', 'Gérer les régimes', 'bowl', null],
                ['admin-objectifs', 'Gérer les objectifs', 'target', null],
            ],
            'Événements' => [
                ['admin-evenements', 'Gérer les événements', 'calendar', 'events'],
                ['admin-evenements', 'Inscriptions', 'profile', 'registrations'],
                ['admin-evenements', 'Liste d’attente', 'users', 'waitlist'],
                ['admin-evenements', 'Check-in (QR code)', 'target', 'checkin'],
                ['admin-evenements', 'Avis et notes', 'leaf', 'avis'],
            ],
            'Préparation des repas' => [
                ['admin-repas', 'Vue d’ensemble', 'utensils', null],
                ['admin-repas-recettes', 'Gérer les recettes', 'bowl', null],
                ['admin-repas-ingredients', 'Gérer les ingrédients', 'leaf', null],
            ],
            'Suivi sportif' => [
                ['admin-sport-programmes', 'Gérer les programmes', 'dumbbell', null],
                ['admin-sport-exercices', 'Gérer les exercices', 'target', null],
            ],
            'Mini Shop' => [
                ['admin-mini-shop', 'Produits et commandes', 'cart', null],
            ],
            'Conseils' => [
                ['admin-conseils', 'Vue d’ensemble', 'grid', null],
                ['admin-conseils-liste', 'Gérer les conseils', 'leaf', null],
                ['admin-conseils-categories', 'Gérer les catégories', 'target', null],
            ],
        ];
        ?>
        <nav class="side-nav admin-side-nav" aria-label="Administration VitaCalc">
            <?php foreach ($groups as $group => $links): ?>
                <div class="admin-side-group">
                    <p class="nav-label"><?= e($group) ?></p>
                    <?php foreach ($links as [$key, $label, $symbol, $targetView]): ?>
                        <?php
                        $active = $currentPage === $key
                            && ($targetView === null || ($eventsView ?? 'dashboard') === $targetView
                                || ($targetView === 'events' && ($eventsView ?? 'dashboard') === 'dashboard'));
                        $params = $targetView === null ? [] : ['vue' => $targetView];
                        ?>
                        <a class="nav-link<?= $active ? ' active' : '' ?>" href="<?= e(route($key, $params)) ?>"
                            <?= $active ? 'aria-current="page"' : '' ?>
                            <?php if ($targetView !== null): ?>data-events-admin-view="<?= e($targetView) ?>"<?php endif; ?>>
                            <span class="nav-symbol"><?= icon($symbol, 18) ?></span>
                            <span><?= e($label) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </nav>
    <?php else: ?>
        <?php require_once __DIR__ . '/../navbar.php'; ?>
    <?php endif; ?>

    <div class="sidebar-bottom">
        <?php if (siteHasAccess()): ?>
            <?php if (isAdmin()): ?>
                <a class="nav-link" href="<?= e(route($adminArea ? 'accueil' : 'admin')) ?>">
                    <?= icon($adminArea ? 'up-right' : 'shield', 18) ?> <span><?= $adminArea ? 'Voir le site public' : 'Administration' ?></span>
                </a>
            <?php else: ?>
                <a class="nav-link<?= $currentPage === 'mon-compte' ? ' active' : '' ?>" href="<?= e(route('mon-compte')) ?>"
                    <?= $currentPage === 'mon-compte' ? 'aria-current="page"' : '' ?>><?= icon('profile', 18) ?> <span>Mon compte</span></a>
            <?php endif; ?>
            <form method="post" action="<?= e(route('deconnexion')) ?>">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <button class="nav-link" type="submit"><?= icon('logout', 18) ?> <span>Se déconnecter</span></button>
            </form>
        <?php else: ?>
            <a class="nav-link<?= $currentPage === 'connexion' ? ' active' : '' ?>" href="<?= e(route('connexion')) ?>"
                <?= $currentPage === 'connexion' ? 'aria-current="page"' : '' ?>>
                <span class="nav-symbol"><?= icon('lock', 18) ?></span>
                <span>Connexion</span>
            </a>
        <?php endif; ?>
    </div>
</aside>
