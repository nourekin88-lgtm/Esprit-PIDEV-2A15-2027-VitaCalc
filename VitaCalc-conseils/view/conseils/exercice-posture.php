<link rel="stylesheet" href="assets/CSS/styleConseilsExercices.css?v=5">
<div class="conseils exo-page exo-posture" data-exercice="posture" data-user="<?= e($utilisateur) ?>" data-state="idle" data-config="<?= e(json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>">
    <a class="back-link" href="<?= e(route('conseils')) ?>"><?= icon('back', 18) ?> Retour aux conseils</a>

    <header class="exo-head">
        <h1>Pause posture</h1>
        <p>2 minutes d’étirements guidés, sans quitter votre chaise.</p>
    </header>

    <noscript><p class="notice">Cet exercice a besoin de JavaScript.</p></noscript>

    <section class="exo-panel" aria-label="Pause étirements">
        <div class="breath-stage posture-stage">
            <svg class="breath-ring" viewBox="0 0 200 200" aria-hidden="true">
                <circle class="ring-track" cx="100" cy="100" r="94"/>
                <circle class="ring-bar" data-ring cx="100" cy="100" r="94" transform="rotate(-90 100 100)"/>
            </svg>
            <div class="posture-disc">
                <svg class="posture-svg" data-fig data-move="idle" viewBox="0 0 200 220" aria-hidden="true">
                    <rect class="p-seat" x="56" y="178" width="88" height="9" rx="4.5"/>
                    <g class="p-upper">
                        <g class="p-shoulders">
                            <path class="p-torso" d="M72 98 Q100 86 128 98 L134 170 Q100 180 66 170 Z"/>
                            <g class="p-arm p-arm-l"><path class="p-limb" d="M72 100 L60 150"/><circle class="p-skin" cx="59" cy="154" r="7"/></g>
                            <g class="p-arm p-arm-r"><path class="p-limb" d="M128 100 L140 150"/><circle class="p-skin" cx="141" cy="154" r="7"/></g>
                        </g>
                        <g class="p-head">
                            <rect class="p-skin" x="93" y="70" width="14" height="20" rx="6"/>
                            <circle class="p-skin" cx="100" cy="52" r="22"/>
                            <path class="p-hair" d="M78 50 Q80 28 100 28 Q121 28 122 50 Q110 40 100 41 Q88 41 78 50 Z"/>
                        </g>
                    </g>
                </svg>
            </div>
        </div>

        <div class="posture-text" aria-live="polite">
            <h2 class="posture-step" data-step-title>Prêt ?</h2>
            <p class="posture-instr" data-step-text>Asseyez-vous le dos droit, les pieds à plat. Six mouvements de 20 secondes.</p>
            <p class="posture-next" data-step-next></p>
        </div>

        <div class="exo-meta">
            <span class="exo-timer" data-timer role="timer" aria-label="Temps restant">2:00</span>
            <span class="pips" data-pips aria-hidden="true"></span>
        </div>
        <p class="exo-hint" data-hint aria-live="polite"></p>

        <div class="exo-actions">
            <button type="button" class="button button-primary exo-start v-idle" data-start><?= icon('play', 18) ?> Commencer la pause</button>
            <button type="button" class="button button-primary v-live" data-pause><?= icon('pause', 18) ?> <span data-pause-text>Pause</span></button>
            <button type="button" class="button button-secondary v-live" data-cancel><?= icon('close', 18) ?> Annuler</button>
        </div>
    </section>

    <section class="exo-finish v-done" aria-live="polite">
        <div class="finish-badge" aria-hidden="true"><?= icon('check', 18) ?></div>
        <h2 tabindex="-1">Bien joué !</h2>
        <p class="finish-sub">Votre dos et votre nuque vous disent merci.</p>
        <ul class="exo-stats">
            <li><strong data-stat-steps>6</strong><span>étirements</span></li>
            <li><strong data-stat-min>2</strong><span>minutes</span></li>
            <li><strong data-stat-sessions>1</strong><span>pauses</span></li>
        </ul>

        <aside class="nutri-join">
            <span class="nutri-ico" aria-hidden="true"><?= icon('bell', 18) ?></span>
            <div>
                <strong>Rappel de pause</strong>
                <p data-remind-status>Une pause toutes les <?= (int) $config['rappel'] ?> minutes protège le dos et la nuque.</p>
            </div>
            <div class="nutri-links">
                <button type="button" class="button button-secondary" data-remind="<?= (int) $config['rappel'] ?>"><?= icon('clock', 18) ?> Me rappeler dans <?= (int) $config['rappel'] ?> min</button>
            </div>
        </aside>

        <div class="exo-actions">
            <button type="button" class="button button-primary" data-again><?= icon('rotate', 18) ?> Recommencer</button>
            <a class="button button-secondary" href="<?= e(route('conseils')) ?>">Retour aux conseils</a>
        </div>
    </section>
</div>
<script src="assets/JS/conseils-exercices.js?v=5" defer></script>
