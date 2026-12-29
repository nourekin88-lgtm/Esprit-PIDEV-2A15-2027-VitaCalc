<header class="admin-dashboard-header page-heading">
    <div><h1><?= e($title) ?></h1><p>Suivez les publications et les catégories du module Conseils.</p></div>
    <a class="button button-secondary" href="<?= e(route('conseils')) ?>"><?= icon('up-right', 17) ?> Ouvrir la rubrique Conseils</a>
</header>

<div class="admin-dashboard-grid">
    <section class="admin-module" aria-labelledby="conseils-statistiques">
        <header class="admin-module-header"><span class="tile-icon"><?= icon('grid', 22) ?></span><h2 id="conseils-statistiques">Statistiques</h2></header>
        <ul class="admin-module-links">
            <?php foreach ($stats as $label => $count): ?>
                <li class="admin-module-row"><span class="nav-symbol"><?= icon('check', 17) ?></span><strong><?= e($label) ?></strong><span class="count"><?= e($count) ?></span></li>
            <?php endforeach; ?>
        </ul>
        <div class="admin-module-actions"><a class="button button-primary" href="<?= e(route('admin-conseils-liste-ajouter')) ?>"><?= icon('plus', 17) ?> Ajouter un conseil</a></div>
    </section>
    <section class="admin-module" aria-labelledby="conseils-categories">
        <header class="admin-module-header"><span class="tile-icon"><?= icon('leaf', 22) ?></span><h2 id="conseils-categories">Catégories de conseils</h2></header>
        <ul class="admin-module-links">
            <?php foreach ($categories as $cat): ?>
                <li><a class="admin-module-row" href="<?= e(route('admin-conseils-liste', ['categorie' => $cat['id']])) ?>">
                    <span class="nav-symbol"><?= icon('leaf', 17) ?></span><strong><?= e($cat['nom']) ?></strong>
                    <span class="count"><?= e((int) $cat['nb']) ?> conseil<?= (int) $cat['nb'] === 1 ? '' : 's' ?></span><?= icon('chevron', 15) ?>
                </a></li>
            <?php endforeach; ?>
        </ul>
        <div class="admin-module-actions"><a class="button button-secondary" href="<?= e(route('admin-conseils-categories')) ?>">Gérer les catégories</a></div>
    </section>
</div>

<section class="recent-panel admin-dashboard-recent" aria-labelledby="conseils-recents">
    <h2 id="conseils-recents">Derniers conseils</h2>
    <?php if ($derniers === []): ?>
        <p class="empty">Aucun conseil pour le moment.</p>
    <?php else: ?>
        <table>
            <thead><tr><th scope="col">Conseil</th><th scope="col">Catégorie</th><th scope="col">Date de publication</th></tr></thead>
            <tbody>
                <?php foreach ($derniers as $conseil): ?>
                    <tr><th scope="row"><?= e($conseil['titre']) ?></th><td><?= e($conseil['categorie']) ?></td>
                        <td><?= e(date('d/m/Y', strtotime($conseil['date_publication']))) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <a class="back-link" href="<?= e(route('admin-conseils-liste')) ?>">Voir tous les conseils</a>
</section>
