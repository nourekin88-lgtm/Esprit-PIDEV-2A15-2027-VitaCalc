<link rel="stylesheet" href="assets/CSS/styleConseilsExercices.css?v=5">
<div class="conseils exo-page exo-relaxation" data-exercice="relaxation" data-user="<?= e($utilisateur) ?>" data-state="idle" data-config="<?= e(json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>">
    <a class="back-link" href="<?= e(route('conseils')) ?>"><?= icon('back', 18) ?> Retour aux conseils</a>

    <header class="exo-head">
        <h1>Relaxation musculaire</h1>
        <p>Contractez, puis relâchez chaque groupe de muscles, étape par étape.</p>
    </header>

    <noscript><p class="notice">Cet exercice a besoin de JavaScript.</p></noscript>

    <section class="exo-panel" aria-label="Relaxation musculaire progressive">
        <div class="breath-stage posture-stage">
            <svg class="breath-ring" viewBox="0 0 200 200" aria-hidden="true">
                <circle class="ring-track" cx="100" cy="100" r="94"/>
                <circle class="ring-bar" data-ring cx="100" cy="100" r="94" transform="rotate(-90 100 100)"/>
            </svg>
            <div class="posture-disc">
                <svg class="relax-fig" data-fig data-zone="" data-phase="" viewBox="0 0 200 300" aria-hidden="true">
                    <circle class="rz rz-visage" cx="100" cy="34" r="22"/>
                    <rect class="rz rz-neutre" x="94" y="54" width="12" height="12" rx="4"/>
                    <path class="rz rz-epaules" d="M64 66 Q100 56 136 66 L136 84 L64 84 Z"/>
                    <rect class="rz rz-ventre" x="72" y="84" width="56" height="66" rx="14"/>
                    <line class="rz rz-bras" x1="64" y1="74" x2="50" y2="134" stroke-width="14"/>
                    <line class="rz rz-bras" x1="136" y1="74" x2="150" y2="134" stroke-width="14"/>
                    <circle class="rz rz-mains" cx="48" cy="145" r="9"/>
                    <circle class="rz rz-mains" cx="152" cy="145" r="9"/>
                    <line class="rz rz-cuisses" x1="87" y1="156" x2="85" y2="212" stroke-width="22"/>
                    <line class="rz rz-cuisses" x1="113" y1="156" x2="115" y2="212" stroke-width="22"/>
                    <line class="rz rz-mollets" x1="85" y1="218" x2="85" y2="260" stroke-width="17"/>
                    <line class="rz rz-mollets" x1="115" y1="218" x2="115" y2="260" stroke-width="17"/>
                    <ellipse class="rz rz-pieds" cx="80" cy="274" rx="15" ry="8"/>
                    <ellipse class="rz rz-pieds" cx="120" cy="274" rx="15" ry="8"/>
                </svg>
            </div>
        </div>

        <div class="posture-text" aria-live="polite">
            <h2 class="posture-step" data-step-title>Prêt ?</h2>
            <p class="relax-phase" data-phase-label></p>
            <p class="posture-instr" data-step-text>Installez-vous confortablement, assis ou allongé. Huit groupes de muscles : 5 secondes de contraction, 10 secondes de relâchement.</p>
            <p class="posture-next" data-step-next></p>
        </div>

        <div class="exo-meta">
            <span class="exo-timer" data-timer role="timer" aria-label="Temps restant">2:00</span>
            <span class="pips" data-pips aria-hidden="true"></span>
        </div>
        <p class="exo-hint" data-hint aria-live="polite">Astuce : inspirez en contractant, expirez en relâchant.</p>

        <div class="exo-actions">
            <button type="button" class="button button-primary exo-start v-idle" data-start><?= icon('play', 18) ?> Commencer la relaxation</button>
            <button type="button" class="button button-primary v-live" data-pause><?= icon('pause', 18) ?> <span data-pause-text>Pause</span></button>
            <button type="button" class="button button-secondary v-live" data-cancel><?= icon('close', 18) ?> Annuler</button>
        </div>
    </section>

    <section class="exo-finish v-done" aria-live="polite">
        <div class="finish-badge" aria-hidden="true"><?= icon('check', 18) ?></div>
        <h2 tabindex="-1">Corps détendu</h2>
        <p class="finish-sub">Remarquez la différence entre tension et relâchement.</p>
        <ul class="exo-stats">
            <li><strong data-stat-groups>8</strong><span>groupes musculaires</span></li>
            <li><strong data-stat-min>2</strong><span>minutes</span></li>
            <li><strong data-stat-sessions>1</strong><span>séances</span></li>
        </ul>
        <div class="exo-actions">
            <button type="button" class="button button-primary" data-again><?= icon('rotate', 18) ?> Recommencer</button>
            <a class="button button-secondary" href="<?= e(route('conseils', ['exercice' => 'sommeil'])) ?>"><?= icon('moon', 18) ?> Calculer ma nuit</a>
            <a class="button button-secondary" href="<?= e(route('conseils')) ?>">Retour aux conseils</a>
        </div>
    </section>
</div>
<script src="assets/JS/conseils-exercices.js?v=5" defer></script>
<script src="assets/JS/conseils-bienetre.js?v=2" defer></script>
