<link rel="stylesheet" href="assets/CSS/styleConseilsExercices.css?v=5">
<div class="conseils exo-page exo-respiration" data-exercice="respiration" data-user="<?= e($utilisateur) ?>" data-state="idle" data-config="<?= e(json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>">
    <a class="back-link" href="<?= e(route('conseils')) ?>"><?= icon('back', 18) ?> Retour aux conseils</a>

    <header class="exo-head">
        <h1>Respiration guidée</h1>
        <p>Active le système parasympathique, le mode « repos » du corps.</p>
    </header>

    <noscript><p class="notice">Cet exercice a besoin de JavaScript.</p></noscript>

    <section class="exo-panel" aria-label="Exercice de respiration">
        <div class="v-idle">
            <div class="exo-chips" data-chips-tech role="group" aria-label="Technique de respiration"></div>
            <div class="exo-chips exo-chips-small" data-chips-min role="group" aria-label="Durée"></div>
        </div>

        <div class="breath-stage">
            <svg class="breath-ring" viewBox="0 0 200 200" aria-hidden="true">
                <circle class="ring-track" cx="100" cy="100" r="94"/>
                <circle class="ring-bar" data-ring cx="100" cy="100" r="94" transform="rotate(-90 100 100)"/>
            </svg>
            <div class="orb-wrap" data-orbwrap>
                <span class="orb-halo"></span><span class="orb-halo orb-halo-2"></span><span class="orb-body"></span>
            </div>
            <div class="orb-text" aria-hidden="true">
                <span class="orb-label" data-phase-label>Détendez-vous</span>
                <span class="orb-count" data-phase-count></span>
            </div>
        </div>

        <p class="sr-only" aria-live="polite" data-live></p>
        <div class="exo-meta">
            <span class="exo-timer" data-timer role="timer" aria-label="Temps restant">5:00</span>
            <span class="pips v-live" data-pips aria-hidden="true"></span>
        </div>
        <p class="exo-tagline v-idle" data-tagline></p>
        <p class="exo-hint" data-hint aria-live="polite"></p>

        <div class="exo-actions">
            <button type="button" class="button button-primary exo-start v-idle" data-start><?= icon('play', 18) ?> Commencer l’exercice</button>
            <button type="button" class="button button-primary v-live" data-pause><?= icon('pause', 18) ?> <span data-pause-text>Pause</span></button>
            <button type="button" class="button button-secondary v-live" data-cancel><?= icon('close', 18) ?> Annuler</button>
        </div>
    </section>

    <section class="exo-finish v-done" aria-live="polite">
        <div class="finish-badge" aria-hidden="true"><?= icon('check', 18) ?></div>
        <h2 tabindex="-1">Félicitations !</h2>
        <p class="finish-sub">Votre corps vous dit merci.</p>
        <ul class="exo-stats">
            <li><strong data-stat-breaths>0</strong><span>respirations</span></li>
            <li><strong data-stat-min>5</strong><span>minutes</span></li>
            <li><strong data-stat-sessions>1</strong><span>séances</span></li>
        </ul>

        <aside class="nutri-join">
            <span class="nutri-ico" aria-hidden="true"><?= icon('apple', 18) ?></span>
            <div>
                <strong>Avec Nutrition</strong>
                <?php if ($plan): ?><p><?= e($nutritionJoin['objectif']) ?> · <?= e($nutritionJoin['collation'][0]) ?> : <?= e($nutritionJoin['collation'][1]) ?></p><?php else: ?><p>Un verre d’eau, puis une collation légère.</p><?php endif; ?>
            </div>
            <div class="nutri-links">
                <a class="button button-secondary" href="<?= e(route('conseils', ['exercice' => 'hydratation'])) ?>"><?= icon('drop', 18) ?> Boire un verre d’eau</a>
                <a class="text-link" href="<?= e(route('inscription') . ($plan ? '#regime-conseille' : '')) ?>"><?php if ($plan): ?>Mon régime conseillé<?php else: ?>Choisir mon objectif nutritionnel<?php endif; ?></a>
            </div>
        </aside>

        <div class="exo-actions">
            <button type="button" class="button button-primary" data-again><?= icon('rotate', 18) ?> Recommencer</button>
            <a class="button button-secondary" href="<?= e(route('conseils')) ?>">Retour aux conseils</a>
        </div>
    </section>
</div>
<script src="assets/JS/conseils-exercices.js?v=5" defer></script>
