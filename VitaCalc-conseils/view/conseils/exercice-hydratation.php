<link rel="stylesheet" href="assets/CSS/styleConseilsExercices.css?v=9">
<div class="conseils exo-page exo-hydratation" data-exercice="hydratation" data-goal="<?= (int) $eau['verres'] ?>" data-glass="250" data-user="<?= e($utilisateur) ?>">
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

            <?php $litres = static fn (float $l): string => rtrim(rtrim(number_format($l, 2, ',', ''), '0'), ','); ?>
            <?php $fourchette = fn (array $v): string => $v[0] === $v[1] ? $litres($v[0]) : $litres($v[0]) . ' à ' . $litres($v[1]); ?>
            <div class="hydr-ref" aria-label="Repères d’eau par jour">
                <div class="hydr-ref-item"><span>Eau totale</span><strong><?= e($fourchette($eau['total'])) ?> L</strong><small>boissons et aliments</small></div>
                <div class="hydr-ref-item is-drink"><span>À boire</span><strong><?= e($fourchette($eau['litres'])) ?> L</strong><small>soit <?= (int) $eau['verres'] ?> verres</small></div>
            </div>
            <details class="hydr-more">
                <summary>Sport, chaleur : comment adapter ?</summary>
                <p>Ces repères valent pour une activité et une température modérées. Plus on transpire, plus il faut boire : il n’existe pas de chiffre unique pour le sport.
                    Boire avant, pendant et après l’effort, et repérer la soif et la couleur des urines. Pour l’ajuster, pesez-vous avant et après une séance : la perte de poids est de l’eau à compenser.</p>
            </details>
            <p class="hydr-source">
                <small>Source : <?= e($eau['source']) ?> ; effort et chaleur : American College of Sports Medicine. Repère général, non médical.</small>
                <?php if ($perso): ?><a href="<?= e(route('inscription')) ?>">Voir mon profil</a><?php else: ?><a href="<?= e(route('inscription')) ?>">Compléter mon profil nutritionnel pour un repère plus précis</a><?php endif; ?>
            </p>
            <a class="text-link" href="<?= e(route('notifications')) ?>"><?= icon('bell', 18) ?> Programmer des rappels d’eau</a>
        </div>
    </section>
</div>
<script src="assets/JS/conseils-exercices.js?v=7" defer></script>
