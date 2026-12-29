<header class="page-heading">
    <h1><?= e($title) ?></h1>
    <p><?= $categories ? 'Organisez les thèmes affichés dans la rubrique Conseils.' : 'Gérez les conseils affichés dans VitaCalc.' ?></p>
</header>

<div class="form-actions">
    <a class="button button-primary" href="<?= e(route($key . '-ajouter')) ?>">
        <?= icon('plus', 17) ?> <?= $categories ? 'Ajouter une catégorie' : 'Ajouter un conseil' ?>
    </a>
    <?php if (!$categories): ?>
        <form class="form-actions" method="get" action="index.php">
            <input type="hidden" name="page" value="<?= e($key) ?>">
            <label class="form-field">
                <select name="categorie" aria-label="Filtrer par catégorie">
                    <option value="">Toutes les catégories</option>
                    <?php foreach ($filtrables as $cat): ?>
                        <option value="<?= e($cat->id) ?>" <?= $filtre === $cat->id ? 'selected' : '' ?>><?= e($cat->nom) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="button button-secondary"><?= icon('search', 16) ?> Filtrer</button>
        </form>
    <?php endif; ?>
</div>

<?php if ($records === []): ?>
    <div class="empty"><p><?= $categories ? 'Aucune catégorie trouvée.' : 'Aucun conseil trouvé.' ?></p></div>
<?php else: ?>
    <div class="table-panel">
        <table>
            <thead><tr>
                <th scope="col"><?= $categories ? 'Catégorie' : 'Conseil' ?></th>
                <th scope="col"><?= $categories ? 'Description' : 'Catégorie' ?></th>
                <th scope="col"><?= $categories ? 'Conseils' : 'Date de publication' ?></th>
                <th scope="col">Actions</th>
            </tr></thead>
            <tbody>
                <?php foreach ($records as $item): ?>
                    <?php $itemName = $categories ? $item['nom'] : $item['titre']; ?>
                    <tr>
                        <th scope="row"><?= e($itemName) ?>
                            <?php if (!$categories): ?>
                                <?php [$origine, $cible] = $ciblages[(int) $item['id']] ?? ['Conseil général', 'Proposé à tous, selon la catégorie']; ?>
                                <br><small title="Aperçu en lecture seule du ciblage utilisé par le moteur de personnalisation"><?= e($origine) ?> · <?= e($cible) ?></small>
                            <?php endif; ?>
                        </th>
                        <td><?= e($categories ? ($item['description'] ?? '') : $item['categorie']) ?></td>
                        <td><?= e($categories ? (int) $item['nb'] : date('d/m/Y', strtotime($item['date_publication']))) ?></td>
                        <td><div class="row-actions">
                            <a class="icon-button" href="<?= e(route($key . '-modifier', ['id' => $item['id']])) ?>"
                               aria-label="Modifier <?= e($itemName) ?>" title="Modifier"><?= icon('edit', 17) ?></a>
                            <a class="icon-button danger-icon" href="<?= e(route($key . '-supprimer', ['id' => $item['id']])) ?>"
                               aria-label="Supprimer <?= e($itemName) ?>" title="Supprimer"><?= icon('trash', 17) ?></a>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
