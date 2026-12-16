<?php
$objectifsInfo = [
    'perte' => ['trend-down', 'Brûler des calories et s’affiner'],
    'masse' => ['dumbbell', 'Gagner en force et en volume'],
    'maintien' => ['target', 'Rester actif et tonique'],
    'souplesse' => ['leaf', 'Détendre le corps et gagner en mobilité'],
];
$selecteurs = [
    'niveau' => ['Mon niveau', SuiviSportifController::NIVEAUX],
    'duree' => ['Temps par séance', Planificateur::DUREES],
    'jours' => ['Séances par semaine', Planificateur::JOURS],
    'materiel' => ['Mon matériel', Planificateur::MATERIEL],
];
?>
<div class="vita-module">
    <a class="back-link" href="<?= e(route('suivi-sportif')) ?>"><?= icon('back', 16) ?> Suivi sportif</a>
    <header class="admin-dashboard-header page-heading">
        <div><h1>Mon programme personnalisé</h1><p>Réponds à quelques questions : ta semaine d’entraînement est composée selon tes besoins.</p></div>
    </header>

    <form class="form-panel sport-form" method="get" action="index.php">
        <input type="hidden" name="page" value="suivi-sportif-mon-programme">
        <fieldset class="sport-choix">
            <legend>Mon objectif</legend>
            <div class="sport-options">
                <?php foreach (SportSchema::OBJECTIFS as $valeur => $libelle): ?>
                    <label class="sport-option">
                        <input type="radio" name="objectif" value="<?= e($valeur) ?>" <?= $besoins['objectif'] === $valeur ? 'checked' : '' ?>>
                        <span class="sport-option-box">
                            <span class="tile-icon"><?= icon($objectifsInfo[$valeur][0], 21) ?></span>
                            <strong><?= e($libelle) ?></strong>
                            <small><?= e($objectifsInfo[$valeur][1]) ?></small>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <div class="module-form-grid">
            <?php foreach ($selecteurs as $nom => [$label, $choix]): ?>
                <div class="form-field">
                    <label for="sp-<?= e($nom) ?>"><?= e($label) ?></label>
                    <select id="sp-<?= e($nom) ?>" name="<?= e($nom) ?>">
                        <?php foreach ($choix as $valeur => $libelle): ?>
                            <option value="<?= e($valeur) ?>" <?= (string) $besoins[$nom] === (string) $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endforeach; ?>
        </div>
        <label class="sport-check">
            <input type="checkbox" name="sans_saut" value="1" <?= $besoins['sans_saut'] ? 'checked' : '' ?>>
            <span>Éviter les sauts (genoux sensibles, appartement, voisins en dessous)</span>
        </label>
        <div class="form-actions">
            <button type="submit" class="button button-primary"><?= icon('check', 17) ?> <?= $genere ? 'Mettre à jour mon programme' : 'Générer mon programme' ?></button>
        </div>
    </form>

    <?php if ($genere && $plan !== null): ?>
        <section class="module-section plan" id="resultat" aria-labelledby="plan-titre" data-plan data-plan-key="<?= e(http_build_query($besoins)) ?>">
            <div class="module-section-header">
                <h2 id="plan-titre" class="section-title">Ta semaine type</h2>
                <button type="button" class="button button-secondary" data-print hidden><?= icon('receipt', 17) ?> Imprimer</button>
            </div>
            <p class="plan-resume">
                <span class="module-chip"><?= e(SportSchema::OBJECTIFS[$besoins['objectif']]) ?></span>
                <span class="module-chip"><?= e(SuiviSportifController::NIVEAUX[$besoins['niveau']]) ?></span>
                <span class="module-chip"><?= e(Planificateur::DUREES[$besoins['duree']]) ?> par séance</span>
                <span class="module-chip"><?= e(Planificateur::MATERIEL[$besoins['materiel']]) ?></span>
                <?php if ($besoins['sans_saut']): ?><span class="module-chip">Sans saut</span><?php endif; ?>
            </p>
            <dl class="module-stats">
                <div><dt>Séances</dt><dd><?= e($plan['totaux']['seances']) ?> / semaine</dd></div>
                <div><dt>Entraînement</dt><dd><?= e($plan['totaux']['minutes']) ?> min</dd></div>
                <div><dt>Calories estimées</dt><dd>≈ <?= e($plan['totaux']['calories']) ?> kcal</dd></div>
            </dl>
            <?php foreach ($plan['alertes'] as $alerte): ?>
                <p class="notice"><?= icon('alert', 17) ?> <?= e($alerte) ?></p>
            <?php endforeach; ?>

            <div class="plan-jours">
                <?php foreach ($plan['jours'] as $jour): ?>
                    <?php $nbItems = array_sum(array_map(static fn (array $bloc): int => count($bloc['items']), $jour['blocs'])); ?>
                    <article class="module-card plan-jour" data-day>
                        <header class="plan-jour-tete">
                            <span class="plan-num"><?= e($jour['numero']) ?></span>
                            <div>
                                <h3><?= e($jour['jour']) ?> · <?= e($jour['titre']) ?></h3>
                                <p><?= e($jour['minutes']) ?> min · ≈ <?= e($jour['calories']) ?> kcal</p>
                            </div>
                            <div class="plan-progress" hidden data-progress-box>
                                <progress max="<?= e($nbItems) ?>" value="0" data-progress aria-label="Avancement de la séance <?= e($jour['numero']) ?>"></progress>
                                <span data-progress-label>0 / <?= e($nbItems) ?></span>
                            </div>
                        </header>
                        <?php foreach ($jour['blocs'] as $bloc): ?>
                            <h4 class="plan-phase"><?= icon($bloc['icone'], 16) ?> <?= e($bloc['phase']) ?></h4>
                            <ul class="plan-liste">
                                <?php foreach ($bloc['items'] as $item): ?>
                                    <?php
                                    $ex = $item['ex'];
                                    $lien = route('suivi-sportif-exercice', ['id' => $ex['id']]);
                                    $effort = $item['series'] . ' × ' . $item['valeur'] . ($item['unite'] === 'secondes' ? ' s' : '');
                                    ?>
                                    <li class="plan-row">
                                        <label class="plan-check">
                                            <input type="checkbox" data-check="j<?= e($jour['numero']) ?>-e<?= e($ex['id']) ?>">
                                            <span class="module-sr-only">Fait : <?= e($ex['nom']) ?></span>
                                        </label>
                                        <a class="plan-visuel" href="<?= e($lien) ?>" tabindex="-1" aria-hidden="true"><?= ExerciceVisuel::svg(ExerciceVisuel::cle($ex['visuel'] ?? null, (string) $ex['type']), (string) $ex['nom'], ($ex['equipement'] ?? '') === 'halteres') ?></a>
                                        <div class="plan-info">
                                            <a href="<?= e($lien) ?>"><strong><?= e($ex['nom']) ?></strong></a>
                                            <span><?= e($effort) ?> · repos <?= e($item['repos']) ?> s</span>
                                            <?php if (($ex['muscle'] ?? '') !== ''): ?><span class="ex-muscle"><?= e($ex['muscle']) ?></span><?php endif; ?>
                                        </div>
                                        <span class="plan-minutes">~<?= e($item['minutes']) ?> min</span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endforeach; ?>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($plan['repos'] !== []): ?>
                <p class="plan-repos"><?= icon('moon', 17) ?> <span><strong>Jours de repos :</strong> <?= e(implode(', ', $plan['repos'])) ?>. Le corps progresse pendant la récupération.</span></p>
            <?php endif; ?>

            <div class="module-section-header"><h2 class="section-title">Conseils pour réussir</h2></div>
            <div class="plan-conseils">
                <?php foreach ($plan['conseils'] as [$titre, $texte]): ?>
                    <article class="module-card"><h3><?= e($titre) ?></h3><p><?= e($texte) ?></p></article>
                <?php endforeach; ?>
            </div>
            <p class="plan-note">Coche chaque exercice terminé : ta progression est gardée sur cet appareil.</p>
        </section>
    <?php endif; ?>
</div>
