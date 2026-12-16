<link rel="stylesheet" href="assets/CSS/styleConseilsExercices.css?v=5">
<div class="conseils exo-page exo-bilan" data-exercice="bilan" data-user="<?= e($utilisateur) ?>" data-config="<?= e(json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) ?>">
    <a class="back-link" href="<?= e(route('conseils')) ?>"><?= icon('back', 18) ?> Retour aux conseils</a>

    <header class="exo-head">
        <h1>Mon bilan du mois</h1>
        <p>Eau, sommeil, humeur et exercices : votre mois en un coup d’œil, avec des conseils pour le suivant.</p>
    </header>

    <noscript><p class="notice">Le bilan a besoin de JavaScript.</p></noscript>

    <div class="bilan-bar">
        <div class="bilan-month" role="group" aria-label="Mois affiché">
            <button type="button" class="button button-secondary" data-prev aria-label="Mois précédent"><?= icon('back', 18) ?></button>
            <strong data-month-label aria-live="polite"></strong>
            <button type="button" class="button button-secondary" data-next aria-label="Mois suivant"><?= icon('chevron', 18) ?></button>
        </div>
        <div class="bilan-tools">
            <button type="button" class="button button-secondary" data-print><?= icon('receipt', 18) ?> Imprimer</button>
        </div>
    </div>

    <div data-bilan-body></div>

    <section class="exo-panel bilan-demo" aria-label="Données d’exemple">
        <h2>Pas encore de données ?</h2>
        <p>Le bilan se construit avec vos suivis : verres d’eau, humeurs, nuits enregistrées et exercices terminés. Pour le découvrir tout de suite, chargez des données d’exemple.</p>
        <div class="exo-actions">
            <button type="button" class="button button-secondary" data-demo><?= icon('sparkles', 18) ?> Charger des données d’exemple</button>
            <button type="button" class="button button-secondary" data-clear><?= icon('trash', 18) ?> Effacer mes données</button>
        </div>
        <p class="mood-note" data-demo-msg role="status"></p>
        <p class="mood-note">Toutes les données restent dans votre navigateur, sur cet appareil. Rien n’est enregistré en base de données.</p>
    </section>
</div>
<script src="assets/JS/conseils-exercices.js?v=5" defer></script>
<script src="assets/JS/conseils-bilan.js?v=1" defer></script>
