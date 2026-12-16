<link rel="stylesheet" href="assets/CSS/styleConseilsExercices.css?v=5">
<div class="conseils exo-page exo-hydratation" data-exercice="hydratation" data-goal="<?= (int) $eau['verres'] ?>" data-glass="250" data-user="<?= e($utilisateur) ?>" style="--level: 0">
    <a class="back-link" href="<?= e(route('conseils')) ?>"><?= icon('back', 18) ?> Retour aux conseils</a>

    <header class="exo-head">
        <h1>Défi hydratation</h1>
        <p>Un verre à la fois, jusqu’à votre objectif du jour.</p>
    </header>

    <noscript><p class="notice">Ce défi a besoin de JavaScript.</p></noscript>

    <section class="exo-panel hydr-panel" aria-label="Suivi de l’eau bue aujourd’hui">
        <div class="glass-stage" data-stage>
            <svg class="glass-svg" viewBox="0 0 200 300" aria-hidden="true">
                <defs>
                    <clipPath id="glass-clip"><path d="M26 18 H174 L154 278 Q152 290 140 290 H60 Q48 290 46 278 Z"/></clipPath>
                    <linearGradient id="water-grad" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8fd6ec"/><stop offset="1" stop-color="#2f8fc9"/></linearGradient>
                </defs>
                <g clip-path="url(#glass-clip)">
                    <rect width="200" height="300" fill="#f2f9f6" opacity=".55"/>
                    <g class="water">
                        <g class="wave-back"><path d="M0 12 q25 10 50 0 t50 0 t50 0 t50 0 t50 0 t50 0 t50 0 t50 0 V330 H0 Z" fill="#8fd6ec" opacity=".55"/></g>
                        <g class="wave-front"><path d="M0 8 q25 -12 50 0 t50 0 t50 0 t50 0 t50 0 t50 0 t50 0 t50 0 V330 H0 Z" fill="url(#water-grad)"/></g>
                        <g class="bubbles">
                            <circle class="bubble b1" cx="70" cy="0" r="4"/><circle class="bubble b2" cx="105" cy="0" r="3"/>
                            <circle class="bubble b3" cx="130" cy="0" r="5"/><circle class="bubble b4" cx="88" cy="0" r="3"/>
                            <circle class="bubble b5" cx="118" cy="0" r="4"/><circle class="bubble b6" cx="62" cy="0" r="3"/>
                        </g>
                    </g>
                </g>
                <path class="glass-outline" d="M26 18 H174 L154 278 Q152 290 140 290 H60 Q48 290 46 278 Z"/>
                <path class="glass-shine" d="M40 42 L52 250"/>
            </svg>
            <div class="pour" data-pour aria-hidden="true"></div>
        </div>

        <div class="hydr-side">
            <p class="hydr-count" aria-live="polite"><strong data-count>0</strong><span>/</span><span data-goal-text><?= (int) $eau['verres'] ?></span><small>verres de 25 cl</small></p>
            <p class="hydr-ml" data-ml></p>
            <div class="glass-dots" data-dots aria-hidden="true"></div>

            <div class="exo-actions">
                <button type="button" class="button button-primary exo-start" data-add><?= icon('drop', 18) ?> J’ai bu un verre</button>
                <button type="button" class="button button-secondary" data-undo disabled><?= icon('back', 18) ?> Annuler le dernier</button>
            </div>
            <p class="hydr-win" data-win role="status" hidden>Objectif atteint ! Bravo.</p>

            <p class="hydr-source">
                <?php if ($perso): ?>Objectif tiré de votre profil nutritionnel. <a href="<?= e(route('inscription')) ?>">Voir mon profil</a><?php else: ?>Objectif standard. <a href="<?= e(route('inscription')) ?>">Compléter mon profil nutritionnel</a><?php endif; ?>
            </p>
            <a class="text-link" href="<?= e(route('notifications')) ?>"><?= icon('bell', 18) ?> Programmer des rappels d’eau</a>
        </div>
    </section>
</div>
<script src="assets/JS/conseils-exercices.js?v=5" defer></script>
