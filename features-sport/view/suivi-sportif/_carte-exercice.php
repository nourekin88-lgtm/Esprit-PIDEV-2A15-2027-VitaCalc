<?php
/** Carte d'un exercice : illustration animée, type, durée, effort. Attend $carte (ligne de la table exercice). */
$carteCle = ExerciceVisuel::cle($carte['visuel'] ?? null, (string) $carte['type']);
$carteLien = route('suivi-sportif-exercice', ['id' => $carte['id']]);
$carteEffort = (int) $carte['series'] . ' × ' . (int) $carte['repetitions'] . ($carte['unite'] === 'secondes' ? ' s' : '');
?>
<article class="module-card ex-card">
    <a class="ex-card-visual" href="<?= e($carteLien) ?>" tabindex="-1" aria-hidden="true"><?= ExerciceVisuel::svg($carteCle, (string) $carte['nom'], ($carte['equipement'] ?? '') === 'halteres') ?></a>
    <div class="ex-card-body">
        <div class="module-card-top">
            <span class="module-chip"><?= e(SuiviSportifController::TYPES[$carte['type']] ?? $carte['type']) ?></span>
            <span class="module-duration"><?= icon('clock', 16) ?> <?= e((int) $carte['duree_minutes']) ?> min</span>
        </div>
        <h3><a href="<?= e($carteLien) ?>"><?= e($carte['nom']) ?></a></h3>
        <?php if (($carte['muscle'] ?? '') !== ''): ?><p class="ex-muscle"><?= e($carte['muscle']) ?></p><?php endif; ?>
        <ul class="ex-meta">
            <li><?= icon('target', 15) ?> <?= e($carteEffort) ?></li>
            <li><?= icon('energy', 15) ?> <?= e(SuiviSportifController::NIVEAUX[$carte['niveau']] ?? '') ?></li>
            <li><?= icon('dumbbell', 15) ?> <?= e(SportSchema::EQUIPEMENTS[$carte['equipement']] ?? '') ?></li>
        </ul>
    </div>
</article>
