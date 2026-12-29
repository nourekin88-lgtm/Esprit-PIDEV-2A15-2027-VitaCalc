<link rel="stylesheet" href="assets/CSS/styleConseilsExercices.css?v=9">
<div class="conseils exo-page exo-sommeil" data-exercice="sommeil" data-user="<?= e($utilisateur) ?>" data-config="<?= e(json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>">
    <a class="back-link" href="<?= e(route('conseils')) ?>"><?= icon('back', 18) ?> Retour aux conseils</a>

    <header class="exo-head">
        <h1>Rythme de sommeil</h1>
        <p>Une nuit se compose de cycles de 90 minutes : se réveiller à la fin d’un cycle aide à se lever en forme.</p>
    </header>

    <nav class="sleep-nav" aria-label="Sections de la page">
        <a class="exo-chip is-active" href="#calculateur"><span>Calculateur de cycles</span><small>Heures de coucher et de réveil</small></a>
        <a class="exo-chip" href="#coach"><span>Coach de rythme</span><small>Diagnostic, conseils, plan</small></a>
    </nav>

    <noscript><p class="notice">Ce calculateur a besoin de JavaScript.</p></noscript>

    <section class="exo-panel sleep-panel" id="calculateur" aria-label="Calculateur de cycles de sommeil">
        <div class="exo-chips" data-sleep-mode role="group" aria-label="Que voulez-vous calculer ?">
            <button type="button" class="exo-chip is-active" data-mode="reveil"><span>Je dois me lever à…</span><small>Trouver l’heure de coucher</small></button>
            <button type="button" class="exo-chip" data-mode="coucher"><span>Je me couche à…</span><small>Trouver l’heure de réveil</small></button>
        </div>

        <div class="sleep-input">
            <label for="sleep-time" data-sleep-label>Heure de réveil</label>
            <input type="time" id="sleep-time" value="07:00" data-sleep-time>
            <button type="button" class="button button-secondary" data-sleep-now hidden><?= icon('clock', 18) ?> Maintenant</button>
        </div>
        <p class="sleep-note">On compte 15 minutes pour s’endormir, puis des cycles de 90 minutes.</p>

        <div class="sleep-results" data-sleep-results role="group" aria-label="Choisissez une durée de nuit"></div>
    </section>

    <section class="exo-panel sleep-chart-panel" aria-label="Courbe de la nuit">
        <h2>Votre nuit en courbe</h2>
        <p class="sleep-chart-sub" data-sleep-sub></p>
        <div class="sleep-chart" data-sleep-chart></div>
        <ul class="sleep-legend" data-sleep-stats></ul>
        <p class="sleep-disclaimer">Modèle moyen et indicatif : chaque personne dort différemment. Ces repères ne remplacent pas l’avis d’un professionnel de santé.</p>
    </section>

    <section class="exo-panel coach-panel" id="coach" aria-label="Coach de rythme de sommeil">
        <header class="coach-head">
            <span class="mini-ico" aria-hidden="true"><?= icon('moon', 30) ?></span>
            <div>
                <h2>Coach de rythme</h2>
                <p>Indiquez vos horaires habituels : vous obtenez un diagnostic, ce qui va déjà bien, des conseils ciblés et un plan progressif.</p>
            </div>
        </header>
        <p class="coach-target">
            <?= icon('target', 16) ?>
            Votre cible : <strong><?= e($config['coach']['plage']) ?> de sommeil</strong> (<?= e($config['coach']['public']) ?>).
            <small>Repère : <?= e($config['coach']['source']) ?>. Le besoin varie d’une personne à l’autre.</small>
        </p>

        <form class="coach-form" data-coach-form novalidate>
            <div class="coach-fields">
                <label>Je me couche vers <input type="time" data-c-coucher value="23:30" required></label>
                <label>Je me réveille vers <input type="time" data-c-reveil value="07:00" required></label>
                <label>Heure de lever visée <input type="time" data-c-vise value="07:00" required></label>
            </div>

            <fieldset class="coach-wake">
                <legend>Ce réveil est…</legend>
                <label class="coach-radio"><input type="radio" name="reveil-type" value="volontaire" checked> <span>Voulu : alarme, travail, études</span></label>
                <label class="coach-radio"><input type="radio" name="reveil-type" value="spontane"> <span>Spontané : je me réveille seul et ne me rendors pas</span></label>
            </fieldset>

            <details class="coach-habits" data-c-habits>
                <summary>Ma situation <small>facultatif · affine les conseils</small></summary>
                <div class="coach-checks">
                <?php foreach ($config['coach']['habitudes'] as $cle => $h): ?>
                    <label class="coach-check"><input type="checkbox" name="habitude" value="<?= e($cle) ?>"> <span><?= e($h[0]) ?></span></label>
                <?php endforeach; ?>
                </div>
            </details>

            <p class="coach-error" data-c-error role="alert" hidden></p>
            <div class="exo-actions">
                <button type="submit" class="button button-primary"><?= icon('target', 18) ?> Analyser mon rythme</button>
                <button type="button" class="button button-secondary" data-c-example><?= icon('clock', 18) ?> Exemple : minuit → 3 h</button>
            </div>
        </form>

        <div class="coach-out" data-coach-out hidden aria-live="polite">
            <div class="coach-verdict" data-verdict></div>
            <div class="coach-timeline" data-timeline></div>
            <div class="coach-alert" data-alert hidden></div>

            <div class="coach-synth" data-synth hidden>
                <div class="coach-chips"><span class="coach-chip is-ok" data-chip-ok></span><span class="coach-chip is-todo" data-chip-todo></span></div>
                <p class="coach-first" data-first></p>
            </div>
            <details class="coach-details">
            <summary>Voir le détail</summary>
            <div class="coach-cols">
                <section class="coach-good">
                    <h3><?= icon('check', 18) ?> Ce qui va déjà bien</h3>
                    <ul data-good></ul>
                </section>
                <section class="coach-todo">
                    <h3><?= icon('target', 18) ?> À améliorer en priorité</h3>
                    <div data-tips></div>
                </section>
            </div>

            </details>

            <section class="coach-plan">
                <h3><?= icon('calendar', 18) ?> Plan progressif</h3>
                <p class="coach-plan-intro" data-plan-intro></p>
                <ol class="coach-steps" data-plan></ol>
            </section>

            <div class="exo-actions">
                <button type="button" class="button button-primary" data-c-save><?= icon('check', 18) ?> Enregistrer cette nuit</button>
                <a class="button button-secondary" href="<?= e(route('conseils', ['exercice' => 'bilan'])) ?>"><?= icon('trend-up', 18) ?> Voir mon bilan du mois</a>
            </div>
            <p class="coach-saved" data-c-saved role="status" hidden></p>
            <p class="sleep-disclaimer">Conseils généraux pour adulte, non médicaux. Si des réveils nocturnes ou une grande fatigue en journée durent plus de 3 semaines, parlez-en à un professionnel de santé.</p>
        </div>
    </section>
</div>
<script src="assets/JS/conseils-exercices.js?v=7" defer></script>
<script src="assets/JS/conseils-bienetre.js?v=4" defer></script>
