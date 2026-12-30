<?php
$cle = ExerciceVisuel::cle($exercice['visuel'] ?? null, (string) $exercice['type']);
$etapes = array_values(array_filter(array_map('trim', explode("\n", (string) ($exercice['etapes'] ?? '')))));
$effort = (int) $exercice['series'] . ' × ' . (int) $exercice['repetitions'] . ($exercice['unite'] === 'secondes' ? ' s' : '');
$lienVideo = (string) ($exercice['video_url'] ?? '');
?>
<div class="vita-module">
    <a class="back-link" href="<?= e(route('suivi-sportif-exercices')) ?>"><?= icon('back', 16) ?> Tous les exercices</a>
    <header class="admin-dashboard-header page-heading">
        <div><h1><?= e($exercice['nom']) ?></h1><?php if (($exercice['muscle'] ?? '') !== ''): ?><p><?= e($exercice['muscle']) ?></p><?php endif; ?></div>
        <div class="form-actions">
            <span class="module-chip"><?= e(SuiviSportifController::TYPES[$exercice['type']] ?? $exercice['type']) ?></span>
            <span class="module-chip"><?= e(SuiviSportifController::NIVEAUX[$exercice['niveau']] ?? '') ?></span>
            <span class="module-chip"><?= e(SportSchema::EQUIPEMENTS[$exercice['equipement']] ?? '') ?></span>
        </div>
    </header>

    <div class="ex-detail">
        <figure class="ex-detail-visual">
            <?= ExerciceVisuel::svg($cle, (string) $exercice['nom'], ($exercice['equipement'] ?? '') === 'halteres') ?>
            <figcaption><span class="ex-legende"></span> Zone la plus sollicitée : <?= e(ExerciceVisuel::focusLabel($cle)) ?>.</figcaption>
        </figure>
        <div class="ex-detail-info">
            <dl class="module-stats">
                <div><dt><?= $exercice['unite'] === 'secondes' ? 'Séries × secondes' : 'Séries × répétitions' ?></dt><dd><?= e($effort) ?></dd></div>
                <div><dt>Durée</dt><dd><?= e((int) $exercice['duree_minutes']) ?> min</dd></div>
                <div><dt>Calories</dt><dd><?= e((int) $exercice['calories']) ?> kcal</dd></div>
            </dl>
            <?php if (($exercice['description'] ?? '') !== ''): ?>
                <p class="ex-description"><?= e($exercice['description']) ?></p>
            <?php endif; ?>
            <?php if (($exercice['conseil'] ?? '') !== ''): ?>
                <p class="ex-conseil"><span class="tile-icon"><?= icon('check', 17) ?></span><span><strong>Le conseil du coach.</strong> <?= e($exercice['conseil']) ?></span></p>
            <?php endif; ?>
            <?php if ((int) $exercice['impact_fort'] === 1): ?>
                <p class="notice"><?= icon('alert', 17) ?> Cet exercice comporte des sauts : à éviter en cas de douleur aux genoux ou au dos.</p>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($etapes !== []): ?>
        <section class="module-section" aria-labelledby="etapes-titre">
            <div class="module-section-header"><h2 id="etapes-titre" class="section-title">Comment faire</h2></div>
            <ol class="ex-etapes">
                <?php foreach ($etapes as $etape): ?><li><?= e($etape) ?></li><?php endforeach; ?>
            </ol>
        </section>
    <?php endif; ?>

    <?php if ($lienVideo !== ''): ?>
        <section class="module-section" aria-labelledby="video-titre">
            <div class="module-section-header"><h2 id="video-titre" class="section-title">Vidéo</h2></div>
            <?php if ($video !== null): ?>
                <div class="ex-video">
                    <iframe src="<?= e($video) ?>" title="Vidéo : <?= e($exercice['nom']) ?>" loading="lazy" allowfullscreen
                        referrerpolicy="strict-origin-when-cross-origin"
                        allow="accelerometer; encrypted-media; gyroscope; picture-in-picture"></iframe>
                </div>
                <p><a class="text-link" href="<?= e($lienVideo) ?>" target="_blank" rel="noopener noreferrer">Ouvrir sur YouTube <?= icon('up-right', 16) ?></a></p>
            <?php else: ?>
                <div class="ex-video-lien">
                    <span class="tile-icon"><?= icon('play', 21) ?></span>
                    <p>Regarde des démonstrations de cet exercice pour vérifier ta posture avant de commencer.</p>
                    <a class="button button-primary" href="<?= e($lienVideo) ?>" target="_blank" rel="noopener noreferrer">Voir les vidéos <?= icon('up-right', 17) ?></a>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($autres !== []): ?>
        <section class="module-section" aria-labelledby="autres-titre">
            <div class="module-section-header">
                <h2 id="autres-titre" class="section-title">Dans le programme « <?= e($exercice['programme_nom']) ?> »</h2>
                <a class="text-link" href="<?= e(route('suivi-sportif-programme', ['id' => $exercice['id_programme']])) ?>">Voir le programme <?= icon('arrow', 16) ?></a>
            </div>
            <div class="module-grid">
                <?php foreach ($autres as $carte): ?>
                    <?php require __DIR__ . '/_carte-exercice.php'; ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
