<div class="vita-module">
    <header class="page-heading"><h1><?= e($title) ?></h1></header>
    <form class="form-panel" method="post" action="<?= e($action) ?>">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <div class="module-form-grid">
            <?php foreach ($fields as $name => [$label, $type, $min, $max]): ?>
                <?php $attributes = isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="erreur-' . e($name) . '"' : ''; ?>
                <?php $large = in_array($type, ['textarea', 'checks', 'bool', 'url'], true) || $name === 'conseil'; ?>
                <div class="form-field<?= $large ? ' form-field-large' : '' ?>">
                    <?php if ($type === 'checks'): ?>
                        <?php $coches = explode(',', (string) ($item[$name] ?? '')); ?>
                        <fieldset class="sport-checks"<?= $attributes ?>>
                            <legend><?= e($label) ?></legend>
                            <?php foreach ($options[$name] as $value => $text): ?>
                                <label><input type="checkbox" name="<?= e($name) ?>[]" value="<?= e($value) ?>" <?= in_array((string) $value, $coches, true) ? 'checked' : '' ?>> <?= e($text) ?></label>
                            <?php endforeach; ?>
                        </fieldset>
                    <?php elseif ($type === 'bool'): ?>
                        <label class="sport-check"><input type="checkbox" id="<?= e($name) ?>" name="<?= e($name) ?>" value="1" <?= (string) ($item[$name] ?? '0') === '1' ? 'checked' : '' ?>> <span><?= e($label) ?></span></label>
                    <?php else: ?>
                        <label for="<?= e($name) ?>"><?= e($label) ?></label>
                        <?php if ($type === 'select' || $type === 'select-opt'): ?>
                            <select id="<?= e($name) ?>" name="<?= e($name) ?>" <?= $type === 'select' ? 'required' : '' ?><?= $attributes ?>>
                                <option value=""><?= $type === 'select' ? 'Choisir' : 'Automatique selon le type' ?></option>
                                <?php foreach ($options[$name] as $value => $text): ?>
                                    <option value="<?= e($value) ?>" <?= (string) ($item[$name] ?? '') === (string) $value ? 'selected' : '' ?>><?= e($text) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php elseif ($type === 'textarea'): ?>
                            <textarea id="<?= e($name) ?>" name="<?= e($name) ?>" rows="<?= $name === 'etapes' ? 6 : 4 ?>" maxlength="<?= e($max) ?>"<?= $attributes ?>><?= e($item[$name] ?? '') ?></textarea>
                        <?php elseif ($type === 'number'): ?>
                            <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="number" value="<?= e($item[$name] ?? '') ?>" required min="<?= e($min) ?>" max="<?= e($max) ?>"<?= $attributes ?>>
                        <?php else: ?>
                            <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" value="<?= e($item[$name] ?? '') ?>"
                                <?= $min > 0 ? 'required minlength="' . e($min) . '"' : '' ?> maxlength="<?= e($max) ?>"
                                <?= $type === 'url' ? 'placeholder="https://www.youtube.com/watch?v=…"' : '' ?><?= $attributes ?>>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($name === 'visuel'): ?><p class="field-hint">Choisis le mouvement le plus proche : l’illustration s’anime sur la fiche de l’exercice.</p><?php endif; ?>
                    <?php if ($name === 'video_url'): ?><p class="field-hint">Colle le lien d’une vidéo YouTube pour l’afficher dans la fiche. Sans lien précis, une recherche YouTube est proposée.</p><?php endif; ?>
                    <?php if (isset($errors[$name])): ?><p id="erreur-<?= e($name) ?>" class="field-error"><?= e($errors[$name]) ?></p><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php $programmeManquant = isset($options['id_programme']) && $options['id_programme'] === []; ?>
        <?php if ($programmeManquant): ?>
            <p class="notice"><a href="<?= e(route('admin-sport-programmes-ajouter')) ?>">Créez un programme pour lui associer un exercice.</a></p>
        <?php endif; ?>
        <div class="form-actions">
            <button type="submit" class="button button-primary"<?= $programmeManquant ? ' disabled' : '' ?>><?= icon('check', 17) ?> Enregistrer</button>
            <a class="button button-secondary" href="<?= e(route($page)) ?>">Annuler</a>
        </div>
    </form>
</div>
