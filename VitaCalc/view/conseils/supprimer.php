<header class="page-heading"><h1><?= e($title) ?></h1></header>
<div class="form-panel">
    <?php if ($error !== null): ?>
        <p class="notice error" role="alert"><?= e($error) ?></p>
        <a class="button button-secondary" href="<?= e(route($key)) ?>">Revenir à la liste</a>
    <?php else: ?>
        <p>Confirmez la suppression de « <?= e($categories ? $record->nom : $record->titre) ?> ».</p>
        <form method="post" class="form-actions" action="<?= e(route($key . '-supprimer', ['id' => $record->id])) ?>">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <button type="submit" class="button button-danger"><?= icon('trash', 17) ?> Supprimer</button>
            <a class="button button-secondary" href="<?= e(route($key)) ?>">Annuler</a>
        </form>
    <?php endif; ?>
</div>
