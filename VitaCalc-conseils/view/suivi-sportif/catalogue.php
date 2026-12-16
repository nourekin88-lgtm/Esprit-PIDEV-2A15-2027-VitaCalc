<div class="vita-module">
    <header class="module-intro">
        <div class="module-intro-copy">
            <span class="tile-icon"><?= icon('dumbbell', 23) ?></span>
            <h1>Suivi sportif</h1>
            <p>Choisis un programme selon ton objectif et découvre les exercices, leur durée et les séries associées.</p>
            <div class="form-actions">
                <a class="button button-primary" href="<?= e(route('suivi-sportif-mon-programme')) ?>">Créer mon programme <?= icon('arrow', 17) ?></a>
                <a class="button button-secondary" href="<?= e(route('suivi-sportif-exercices')) ?>">Voir les exercices</a>
            </div>
        </div>
        <img class="module-intro-image" src="assets/imges/conseils/sport.webp" alt="" width="783" height="440">
    </header>
    <section class="sport-cta" aria-labelledby="cta-titre">
        <span class="tile-icon"><?= icon('target', 23) ?></span>
        <div>
            <h2 id="cta-titre">Un programme fait pour toi</h2>
            <p>Indique ton objectif, ton niveau, le temps dont tu disposes et ton matériel. VitaCalc compose ta semaine d’entraînement, avec des illustrations et des vidéos pour chaque exercice.</p>
        </div>
        <a class="button button-primary" href="<?= e(route('suivi-sportif-mon-programme')) ?>">Composer ma semaine <?= icon('arrow', 17) ?></a>
    </section>
    <section class="module-section" id="programmes" aria-labelledby="programmes-titre">
        <div class="module-section-header"><h2 id="programmes-titre" class="section-title">Nos programmes</h2></div>
        <?php if ($programmes === []): ?>
            <p class="empty">Aucun programme sportif pour le moment.</p>
        <?php else: ?>
            <div class="module-grid module-grid-programmes">
                <?php foreach ($programmes as $programme): ?>
                    <article class="module-card module-programme">
                        <?= $couvertures[(int) $programme['id']] ?>
                        <div class="module-programme-body">
                            <div class="module-card-top">
                                <span class="module-chip"><?= e(SuiviSportifController::NIVEAUX[$programme['niveau']] ?? $programme['niveau']) ?></span>
                                <span class="module-duration"><?= icon('calendar', 16) ?> <?= e((int) $programme['duree_semaines']) ?> sem.</span>
                            </div>
                            <h3><?= e($programme['nom']) ?></h3>
                            <p><?= e($programme['objectif']) ?></p>
                            <dl class="module-programme-stats">
                                <div><dt>Exercices</dt><dd><?= e((int) $programme['nb_exercices']) ?></dd></div>
                                <div><dt>Minutes</dt><dd><?= e((int) $programme['total_minutes']) ?></dd></div>
                                <div><dt>Calories</dt><dd><?= e((int) $programme['total_calories']) ?> kcal</dd></div>
                            </dl>
                            <a class="button button-secondary" href="<?= e(route('suivi-sportif-programme', ['id' => $programme['id']])) ?>">Voir les exercices <?= icon('arrow', 17) ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php if ($apercu !== []): ?>
        <section class="module-section" aria-labelledby="jour-titre">
            <div class="module-section-header">
                <h2 id="jour-titre" class="section-title">Exercices à découvrir</h2>
                <a class="text-link" href="<?= e(route('suivi-sportif-exercices')) ?>">Les <?= e((int) $nbExercices) ?> exercices <?= icon('arrow', 16) ?></a>
            </div>
            <div class="module-grid">
                <?php foreach ($apercu as $carte): ?>
                    <?php require __DIR__ . '/_carte-exercice.php'; ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
