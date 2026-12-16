<?php
$route = route($key . ($editing ? '-modifier' : '-ajouter'), $editing ? ['id' => $record->id] : []);
$attributes = static fn(string $field): string => isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="erreur-' . $field . '"' : '';
$error = static function (string $field) use ($errors): void {
    if (isset($errors[$field])) {
        echo '<p id="erreur-' . e($field) . '" class="field-error">' . e($errors[$field]) . '</p>';
    }
};
?>
<header class="page-heading"><h1><?= e($title) ?></h1></header>
<form method="post" action="<?= e($route) ?>" class="form-panel">
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
    <?php if ($categories): ?>
        <div class="form-field">
            <label for="nom">Nom</label>
            <input id="nom" name="nom" maxlength="100" required value="<?= e($record->nom) ?>"<?= $attributes('nom') ?>>
            <?php $error('nom'); ?>
        </div>
        <div class="form-field">
            <label for="description">Description (facultative)</label>
            <textarea id="description" name="description"<?= $attributes('description') ?>><?= e($record->description ?? '') ?></textarea>
            <?php $error('description'); ?>
        </div>
    <?php else: ?>
        <div class="form-field">
            <label for="titre">Titre</label>
            <input id="titre" name="titre" maxlength="150" required value="<?= e($record->titre) ?>"<?= $attributes('titre') ?>>
            <?php $error('titre'); ?>
        </div>
        <div class="form-field">
            <label for="contenu">Contenu</label>
            <textarea id="contenu" name="contenu" required<?= $attributes('contenu') ?>><?= e($record->contenu) ?></textarea>
            <?php $error('contenu'); ?>
        </div>
        <div class="form-field">
            <label for="id_categorie">Catégorie</label>
            <select id="id_categorie" name="id_categorie" required<?= $attributes('id_categorie') ?>>
                <option value="">Choisir une catégorie</option>
                <?php foreach ($options as $cat): ?>
                    <option value="<?= e($cat->id) ?>" <?= $record->idCategorie === $cat->id ? 'selected' : '' ?>><?= e($cat->nom) ?></option>
                <?php endforeach; ?>
            </select>
            <?php $error('id_categorie'); ?>
        </div>
        <div class="form-field">
            <label for="date_publication">Date de publication</label>
            <input type="date" id="date_publication" name="date_publication" required min="1000-01-01" max="9999-12-31"
                value="<?= e($record->datePublication ?? '') ?>"<?= $attributes('date_publication') ?>>
            <?php $error('date_publication'); ?>
        </div>
        <?php if ($options === []): ?>
            <p class="notice"><a href="<?= e(route('admin-conseils-categories-ajouter')) ?>">Créez d’abord une catégorie.</a></p>
        <?php endif; ?>
    <?php endif; ?>
    <div class="form-actions">
        <button type="submit" class="button button-primary" <?= !$categories && $options === [] ? 'disabled' : '' ?>><?= icon('check', 17) ?> Enregistrer</button>
        <a class="button button-secondary" href="<?= e(route($key)) ?>">Annuler</a>
    </div>
</form>
