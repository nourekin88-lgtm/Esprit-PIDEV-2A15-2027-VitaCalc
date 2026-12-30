<div class="vita-module">
    <a class="back-link" href="<?= e(route('suivi-sportif')) ?>"><?= icon('back', 16) ?> Tous les programmes</a>
    <header class="admin-dashboard-header page-heading">
        <div><h1><?= e($programme['nom']) ?></h1><p><?= e($programme['objectif']) ?></p></div>
        <div class="form-actions">
            <span class="module-chip"><?= e(SuiviSportifController::NIVEAUX[$programme['niveau']] ?? $programme['niveau']) ?></span>
            <span class="module-duration"><?= icon('calendar', 16) ?> <?= e((int) $programme['duree_semaines']) ?> sem.</span>
        </div>
    </header>
    <dl class="module-stats">
        <div><dt>Exercices</dt><dd><?= count($exercices) ?></dd></div>
        <div><dt>Durée cumulée</dt><dd><?= e((int) array_sum(array_column($exercices, 'duree_minutes'))) ?> min</dd></div>
        <div><dt>Calories</dt><dd><?= e((int) array_sum(array_column($exercices, 'calories'))) ?> kcal</dd></div>
    </dl>
    <section class="module-section" aria-labelledby="exercices-titre">
        <div class="module-section-header">
            <h2 id="exercices-titre" class="section-title">Exercices du programme</h2>
            <a class="button button-secondary" href="<?= e(route('suivi-sportif-mon-programme')) ?>">Personnaliser mon programme <?= icon('arrow', 17) ?></a>
        </div>
        <?php if ($exercices === []): ?>
            <p class="empty">Aucun exercice n’a encore été ajouté à ce programme.</p>
        <?php else: ?>
            <div class="module-grid">
                <?php foreach ($exercices as $carte): ?>
                    <?php require __DIR__ . '/_carte-exercice.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
