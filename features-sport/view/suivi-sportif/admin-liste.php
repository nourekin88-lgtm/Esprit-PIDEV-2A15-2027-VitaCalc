<div class="vita-module">
    <header class="admin-dashboard-header page-heading">
        <div><h1><?= e($title) ?></h1><p><?= $exercices ? 'Gère les exercices associés à chaque programme.' : 'Gère les objectifs, les niveaux et les durées des programmes.' ?></p></div>
        <a class="button button-secondary" href="<?= e(route('suivi-sportif')) ?>">Voir le suivi sportif <?= icon('up-right', 17) ?></a>
    </header>
    <div class="module-section-header">
        <a class="button button-primary" href="<?= e(route($page . '-ajouter')) ?>"><?= icon('plus', 17) ?> <?= $exercices ? 'Ajouter un exercice' : 'Ajouter un programme' ?></a>
        <?php if ($exercices): ?>
            <form class="module-filter" method="get" action="index.php">
                <input type="hidden" name="page" value="<?= e($page) ?>">
                <label class="search-field"><?= icon('search', 17) ?>
                    <input type="search" name="q" maxlength="100" value="<?= e($recherche) ?>" placeholder="Rechercher un exercice" aria-label="Rechercher un exercice">
                </label>
                <button type="submit" class="button button-secondary">Rechercher</button>
            </form>
        <?php endif; ?>
    </div>
    <?php if ($items === []): ?>
        <p class="empty"><?= $exercices ? 'Aucun exercice trouvé.' : 'Aucun programme trouvé.' ?></p>
    <?php else: ?>
        <div class="table-panel module-table">
            <table>
                <thead><tr><th scope="col">Nom</th><th scope="col"><?= $exercices ? 'Type' : 'Niveau' ?></th><th scope="col">Durée</th>
                    <th scope="col"><?= $exercices ? 'Séries × répétitions' : 'Exercices' ?></th><th scope="col">Calories</th>
                    <th scope="col"><?= $exercices ? 'Programme' : 'Durée des exercices' ?></th><th scope="col">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <th scope="row"><?= e($item['nom']) ?></th>
                            <td><span class="module-chip"><?= e($exercices ? SuiviSportifController::TYPES[$item['type']] : SuiviSportifController::NIVEAUX[$item['niveau']]) ?></span></td>
                            <?php if ($exercices): ?>
                                <td><?= e($item['duree_minutes']) ?> min</td><td><?= e($item['series']) ?> × <?= e($item['repetitions']) ?></td>
                                <td><?= e($item['calories']) ?> kcal</td><td><?= e($item['programme_nom']) ?></td>
                            <?php else: ?>
                                <td><?= e($item['duree_semaines']) ?> sem.</td><td><?= e($item['nb_exercices']) ?></td>
                                <td><?= e($item['total_calories']) ?> kcal</td><td><?= e($item['total_minutes']) ?> min</td>
                            <?php endif; ?>
                            <td><div class="row-actions">
                                <a href="<?= e(route($page . '-modifier', ['id' => $item['id']])) ?>" class="icon-button" title="Modifier" aria-label="Modifier <?= e($item['nom']) ?>"><?= icon('edit', 17) ?></a>
                                <form method="post" action="<?= e(route($page . '-supprimer')) ?>" data-module-confirm="Confirmer la suppression ?">
                                    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                    <input type="hidden" name="id" value="<?= e($item['id']) ?>">
                                    <button type="submit" class="icon-button danger-icon" title="Supprimer" aria-label="Supprimer <?= e($item['nom']) ?>"><?= icon('trash', 17) ?></button>
                                </form>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
