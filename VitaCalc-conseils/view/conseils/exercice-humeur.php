<link rel="stylesheet" href="assets/CSS/styleConseilsExercices.css?v=5">
<div class="conseils exo-page exo-humeur" data-exercice="humeur" data-user="<?= e($utilisateur) ?>" data-config="<?= e(json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>">
    <a class="back-link" href="<?= e(route('conseils')) ?>"><?= icon('back', 18) ?> Retour aux conseils</a>

    <header class="exo-head">
        <h1>Check-in humeur</h1>
        <p>Deux gestes rapides : votre niveau du moment, puis les mots qui l’expliquent. Vous recevez un conseil sur mesure.</p>
    </header>

    <noscript><p class="notice">Ce check-in a besoin de JavaScript.</p></noscript>

    <section class="exo-panel mood-panel" aria-label="Choisir son humeur">
        <h2 class="mood-step"><span class="mood-num">1</span> Comment vous sentez-vous maintenant ?</h2>
        <div class="mood-row" data-moods role="group" aria-label="Votre humeur"></div>
        <p class="mood-desc" data-mood-desc aria-live="polite">Touchez un smiley pour commencer.</p>

        <div class="mood-emotions" data-emotions hidden>
            <h2 class="mood-step"><span class="mood-num">2</span> Quels mots décrivent le mieux votre ressenti ? <small>facultatif · 5 au maximum</small></h2>
            <div class="mood-families" data-families></div>
            <button type="button" class="text-link mood-more" data-more hidden>Voir plus d’émotions</button>
            <p class="mood-picked" data-picked aria-live="polite"></p>
        </div>

        <div class="mood-result" data-mood-result hidden aria-live="polite">
            <p class="mood-message" data-mood-message></p>
            <ul class="mood-tips" data-mood-tips></ul>
            <article class="mood-advice">
                <span class="exo-badge" data-mood-cat></span>
                <strong data-mood-title></strong>
                <p data-mood-text></p>
            </article>
            <p class="mood-support" data-mood-support hidden></p>
            <div class="exo-actions">
                <span class="mood-exos" data-mood-exos></span>
                <button type="button" class="button button-secondary" data-mood-other><?= icon('rotate', 18) ?> Un autre conseil</button>
            </div>
            <p class="mood-saved" data-mood-saved>Enregistré pour aujourd’hui sur cet appareil.</p>
        </div>
    </section>

    <section class="exo-panel mood-week" aria-label="Votre semaine">
        <h2>Votre semaine</h2>
        <div class="mood-days" data-mood-days></div>
        <p class="mood-note" data-mood-summary></p>
        <div class="exo-actions">
            <a class="button button-secondary" href="<?= e(route('conseils', ['exercice' => 'bilan'])) ?>"><?= icon('trend-up', 18) ?> Voir mon bilan du mois</a>
        </div>
        <p class="mood-note">Vos humeurs restent dans votre navigateur : rien n’est envoyé au serveur.</p>
    </section>
</div>
<script src="assets/JS/conseils-exercices.js?v=5" defer></script>
<script src="assets/JS/conseils-bienetre.js?v=2" defer></script>
