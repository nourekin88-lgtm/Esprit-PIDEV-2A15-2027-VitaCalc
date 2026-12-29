<?php

/** Découpe un conseil en : résumé visible, action « À essayer » et détail replié (« Pourquoi ce conseil ? »). */
$decouperConseil = static function (string $contenu): array {
    $morceaux = preg_split('/\s*À essayer\s*:\s*/u', trim($contenu), 2);
    $pourquoi = trim((string) $morceaux[0]);
    $action = trim((string) ($morceaux[1] ?? ''));
    if ($action !== '') {
        return ['', $action, $pourquoi];
    }
    if (mb_strlen($pourquoi) > 130 && preg_match('/^(.{30,}?[.!?])\s+(.+)$/us', $pourquoi, $m)) {
        return [$m[1], '', $m[2]];
    }
    return [$pourquoi, '', ''];
};

$h = 'e';

// Petites icônes des choix du questionnaire
$icones = [
    'prise-de-masse' => '💪', 'perte-de-poids' => '🔥', 'maintien' => '⚖️', 'endurance' => '🏃', 'aucun' => '🙂',
    'nutrition' => '🥗', 'sport' => '🏋️', 'sommeil' => '🌙', 'hydratation' => '💧', 'gestion-du-stress' => '🧘',
    'bon' => '😊', 'moyen' => '😐', 'mauvais' => '😫', 'faible' => '😌', 'eleve' => '😰',
    'etudiant' => '🎓', 'examens' => '📝', 'salarie' => '💼', 'autre' => '🙂',
    'moins4' => '🕐', '4a8' => '🕗', 'plus8' => '🕛', 'moins2' => '📵', '2a4' => '📱', 'plus4' => '📲',
];

// Les étapes du questionnaire : titre + questions [champ, intitulé, choix]
$etapes = [];
if (!$objectifProfil) {   // l'objectif n'est pas dans le profil : on le demande
    $etapes[] = [['objectif', 'Quel est votre objectif physique ?', MoteurConseils::OBJECTIFS]];
}
$etapes[] = [['aspect', 'Quel aspect souhaitez-vous améliorer en priorité ?', MoteurConseils::ASPECTS]];
$etapes[] = [
    ['sommeil', 'Comment évaluez-vous actuellement votre sommeil ?', MoteurConseils::NIVEAUX_SOMMEIL],
    ['stress',  'Comment évaluez-vous votre niveau de stress ?',      MoteurConseils::NIVEAUX_STRESS],
];
// Étape facultative : elle affine surtout les conseils de gestion du stress, du sommeil et des écrans.
$etapes[] = [
    ['situation', 'Quelle est votre situation ?', MoteurConseils::SITUATIONS, true],
    ['temps', 'Combien de temps travaillez-vous ou étudiez-vous par jour ?', MoteurConseils::TEMPS_TRAVAIL, true],
    ['ecrans', 'Combien de temps passez-vous devant les écrans hors travail ?', MoteurConseils::TEMPS_ECRAN, true],
];
$typeCarte = ['personnalise' => 'Personnalisé pour vous', 'general' => 'Conseil général'];
?>
  <link rel="stylesheet" href="assets/CSS/styleConseilsExercices.css?v=9">
  <div class="conseils">
    <header class="page-heading">
      <h1><?= e($title) ?></h1>
      <p>Explorez les conseils par thème ou répondez au questionnaire pour obtenir une sélection adaptée.</p>
    </header>

    <!-- Recherche -->
    <form class="search" role="search" method="get" action="index.php">
      <input type="hidden" name="page" value="conseils">
      <label class="search-field" for="q">
        <?= icon('search', 18) ?>
        <span class="sr-only">Rechercher un conseil</span>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" maxlength="60" autocomplete="off"
               placeholder="Sommeil, stress, hydratation…">
      </label>
      <button type="submit" class="button button-primary">Rechercher</button>
    </form>
    <p class="search-hints">
      Essayez :
      <?php foreach (['sommeil', 'alimentation', 'stress', 'hydratation', 'activité physique'] as $mot): ?>
        <a href="<?= e(route('conseils', ['q' => $mot])) ?>"><?= $h($mot) ?></a>
      <?php endforeach; ?>
    </p>

    <?php if (!$categories): ?>
      <p class="notice">Aucun conseil n’est publié pour le moment.</p>
    <?php else: ?>

      <?php if ($recherche): ?>
        <!-- Résultats de recherche -->
        <section class="results" aria-live="polite">
          <?php $n = count($recherche['resultats']); ?>
          <h2><?= $n ?> résultat<?= $n > 1 ? 's' : '' ?> pour « <?= $h($recherche['q']) ?> »</h2>
          <p><a class="back-link" href="<?= $h($selfUrl) ?>">← Voir toutes les catégories</a></p>

          <?php if (!$n): ?>
            <p class="notice">Aucun conseil ne correspond à votre recherche. Essayez un mot plus simple (« sommeil », « eau », « stress »…).</p>
          <?php else: ?>
            <ul class="result-list">
              <?php foreach ($recherche['resultats'] as $r): ?>
                <li class="result">
                  <span class="chip-cat"><?= $h($r['categorie']) ?></span>
                  <strong><?= $h($r['titre']) ?></strong>
                  <span><?= $h($r['contenu']) ?></span>
                  <a href="<?= e($selfUrl) ?>#panel-<?= e($r['slug']) ?>">Voir la catégorie →</a>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>

      <?php else: ?>

        <?php if (!$questionnaire || $ouvrirFormulaire || $erreurFormulaire): ?>
        <!-- Questionnaire de personnalisation -->
        <section class="perso" id="personnaliser">
          <details class="perso-card"<?= ($ouvrirFormulaire || $erreurFormulaire) ? ' open' : '' ?>>
            <summary>
              <span class="perso-ico" aria-hidden="true">📋</span>
              <span class="perso-text">
                <span class="perso-title">Découvrez vos conseils personnalisés</span>
                <span class="perso-sub">Quelques questions pour vous proposer des conseils adaptés à vos besoins.</span>
              </span>
              <span class="button button-primary">Personnaliser mes conseils</span>
            </summary>

            <form class="quiz" method="post" action="<?= $h($selfUrl) ?>">
              <input type="hidden" name="action" value="questionnaire">
              <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

              <div class="quiz-head">
                <span class="quiz-step">Étape <b class="js-current">1</b> sur <b class="js-total"><?= count($etapes) ?></b></span>
                <progress class="progress" value="1" max="<?= count($etapes) ?>" aria-label="Progression du questionnaire"></progress>
              </div>

              <?php if ($erreurFormulaire): ?>
                <p class="form-error" role="alert">Merci de répondre à toutes les questions.</p>
              <?php endif; ?>

              <?php foreach ($etapes as $i => $questions): ?>
                <div class="step"<?= ($questions[0][3] ?? false) ? ' data-facultatif' : '' ?>>
                  <?php if ($questions[0][3] ?? false): ?>
                    <p class="profil-note"><strong>Votre quotidien</strong> · facultatif : répondez seulement à ce qui vous concerne, ou passez directement.</p>
                  <?php endif; ?>
                  <?php if ($i === 0 && $objectifProfil): ?>
                    <p class="profil-note">Votre objectif physique est déjà dans votre profil : <strong><?= $h(MoteurConseils::OBJECTIFS[$objectifProfil]) ?></strong>.</p>
                  <?php endif; ?>
                  <?php foreach ($questions as $question): [$champ, $intitule, $choix] = $question; $facultatif = $question[3] ?? false; ?>
                    <fieldset class="q">
                      <legend><?= $h($intitule) ?></legend>
                      <div class="opts">
                        <?php foreach ($choix as $valeur => $libelle): ?>
                          <label class="opt">
                            <input type="radio" name="<?= $champ ?>" value="<?= $h($valeur) ?>"<?= $facultatif ? '' : ' required' ?>
                                   <?= ($questionnaire[$champ] ?? null) === $valeur ? 'checked' : '' ?>>
                            <span class="opt-card">
                              <span class="opt-ico" aria-hidden="true"><?= $icones[$valeur] ?? '•' ?></span>
                              <span class="opt-txt"><?= $h($libelle) ?></span>
                            </span>
                          </label>
                        <?php endforeach; ?>
                      </div>
                    </fieldset>
                  <?php endforeach; ?>
                </div>
              <?php endforeach; ?>

              <p class="step-error" role="alert" hidden>Choisissez une réponse pour continuer.</p>

              <div class="quiz-nav">
                <button type="button" class="button button-secondary btn-prev">← Retour</button>
                <button type="button" class="button button-primary btn-next">Suivant →</button>
                <button type="submit" class="button button-primary btn-submit">Voir mes conseils</button>
              </div>
              <p class="quiz-note">Vos réponses sont enregistrées pour la durée de votre session.</p>
            </form>
          </details>
        </section>
        <?php endif; ?>

        <?php $afficherPerso = $conseilsPerso !== [] || $questionnaire !== null; ?>
          <!-- Conseils personnalisés (le script du journal peut actualiser cette section) -->
          <section class="mes-conseils" id="recommandations" aria-labelledby="mc-titre"<?= $afficherPerso ? '' : ' hidden' ?>
                   data-journal="<?= e(json_encode($configJournal, JSON_UNESCAPED_UNICODE)) ?>" data-csrf="<?= e(csrfToken()) ?>"
                   data-url="<?= e($selfUrl) ?>">
            <div class="mc-head">
              <span class="tile-icon" aria-hidden="true"><?= icon('check', 22) ?></span>
              <div>
                <h2 id="mc-titre">Vos conseils personnalisés</h2>
                <?php if ($resume || $resumeProfil): ?>
                  <div class="mc-chips">
                    <?php foreach ($resume as $c): ?><span class="mc-chip"><?= $h($c) ?></span><?php endforeach; ?>
                    <?php foreach ($resumeProfil as $c): ?><span class="mc-chip mc-chip-profil"><?= $h($c) ?></span><?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>

            <?php if ($noticePerso): ?>
              <p class="mc-notice" role="note"><?= icon('alert', 18) ?> <span><?= $h($noticePerso) ?></span></p>
            <?php endif; ?>

            <?php if ($conseilsPerso === []): ?>
              <p class="mc-intro">Explorez les catégories ci-dessous pour choisir vos conseils.</p>
            <?php endif; ?>

            <div class="adv-grid">
              <?php foreach ($conseilsPerso as $c): ?>
                <article class="adv-card adv-cat-<?= e($c['slug']) ?> adv-<?= e($c['type']) ?>" data-conseil-id="<?= (int) $c['id'] ?>">
                  <div class="adv-body">
                    <div class="adv-top">
                      <span class="adv-chip"><?= $h($c['label']) ?></span>
                      <span class="adv-type"><?= $h($typeCarte[$c['type']]) ?></span>
                    </div>
                    <h3><?= $h($c['titre']) ?></h3>
                    <p class="adv-text"><?= $h($c['texte']) ?></p>
                    <?php if ($c['action']): ?>
                      <p class="adv-action"><span class="adv-action-ico" aria-hidden="true"><?= icon('target', 18) ?></span>
                        <span><strong>À essayer</strong><?= $h($c['action']) ?></span></p>
                    <?php endif; ?>
                    <?php if ($c['repere']): ?>
                      <p class="adv-repere"><?= $h($c['repere']) ?></p>
                    <?php endif; ?>
                    <?php if ($c['raisons']): ?>
                      <details class="adv-why">
                        <summary>Pourquoi ce conseil ?</summary>
                        <ul><?php foreach ($c['raisons'] as $r): ?><li><?= $h($r) ?></li><?php endforeach; ?></ul>
                      </details>
                    <?php endif; ?>
                    <div class="adv-foot">
                      <div class="adv-feedback" hidden>
                        <button type="button" class="adv-fb" data-feedback="fait"><?= icon('check', 15) ?> Déjà appliqué</button>
                        <button type="button" class="adv-fb" data-feedback="non"><?= icon('close', 15) ?> Pas pour moi</button>
                      </div>
                      <a class="adv-link" href="#panel-<?= e($c['slug']) ?>" data-goto="<?= e($c['slug']) ?>">
                        Voir les <?= (int) $c['nb'] ?> conseils →
                      </a>
                    </div>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>

            <div class="mc-actions">
              <?php if ($questionnaire): ?>
                <a class="button button-secondary" href="<?= e(route('conseils', ['modifier' => 1])) ?>#personnaliser">Modifier mes réponses</a>
                <form method="post" action="<?= $h($selfUrl) ?>">
                  <input type="hidden" name="action" value="reinitialiser">
                  <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                  <button type="submit" class="button button-secondary">Effacer mes réponses</button>
                </form>
              <?php endif; ?>
            </div>
            <p class="mc-note">Repères généraux, non médicaux. Votre journal (eau, sommeil, humeur, exercices) reste dans ce navigateur :
              seuls des signaux résumés servent à choisir vos conseils, le temps de votre session.</p>
          </section>

          <!-- Exercices guidés -->
          <section class="exo-section" id="exercices-guides" aria-labelledby="exo-titre">
            <h2 class="section-title" id="exo-titre">Exercices guidés</h2>
            <a class="bilan-banner" href="<?= e(route('conseils', ['exercice' => 'bilan'])) ?>">
              <span class="mini-ico" aria-hidden="true"><?= icon('trend-up', 30) ?></span>
              <span>
                <strong>Mon bilan du mois</strong>
                <small>Eau, sommeil, humeur et exercices : votre mois en un coup d’œil, avec des conseils personnalisés.</small>
              </span>
              <span class="exo-go">Voir mon bilan →</span>
            </a>
            <div class="exo-grid">
              <a class="exo-card" href="<?= e(route('conseils', ['exercice' => 'respiration'])) ?>">
                <span class="mini-orb" aria-hidden="true"></span>
                <span>
                  <?php if ($exercices['respiration']): ?><span class="exo-badge">Recommandé pour vous</span><?php endif; ?>
                  <strong>Respiration guidée</strong>
                  <small>2 à 10 min · apaiser le stress</small>
                </span>
                <span class="exo-go">Commencer →</span>
              </a>
              <a class="exo-card" href="<?= e(route('conseils', ['exercice' => 'hydratation'])) ?>">
                <span class="mini-drop" aria-hidden="true"><?= icon('drop', 30) ?></span>
                <span>
                  <?php if ($exercices['hydratation']): ?><span class="exo-badge">Recommandé pour vous</span><?php endif; ?>
                  <strong>Défi hydratation</strong>
                  <small>Objectif : <?= (int) $eau['verres'] ?> verres<?= $eau['personnalise'] ? ' · d’après votre profil' : '' ?></small>
                </span>
                <span class="exo-go">Commencer →</span>
              </a>
              <a class="exo-card" href="<?= e(route('conseils', ['exercice' => 'posture'])) ?>">
                <span class="mini-posture" aria-hidden="true"><?= icon('profile', 30) ?></span>
                <span>
                  <?php if ($exercices['posture']): ?><span class="exo-badge">Recommandé pour vous</span><?php endif; ?>
                  <strong>Pause posture</strong>
                  <small>2 min · nuque, épaules, dos</small>
                </span>
                <span class="exo-go">Commencer →</span>
              </a>
              <a class="exo-card" href="<?= e(route('conseils', ['exercice' => 'sommeil'])) ?>">
                <span class="mini-ico" aria-hidden="true"><?= icon('moon', 30) ?></span>
                <span>
                  <?php if ($exercices['sommeil']): ?><span class="exo-badge">Recommandé pour vous</span><?php endif; ?>
                  <strong>Rythme de sommeil</strong>
                  <small>Cycles, courbe de la nuit et coach</small>
                </span>
                <span class="exo-go">Commencer →</span>
              </a>
              <a class="exo-card" href="<?= e(route('conseils', ['exercice' => 'relaxation'])) ?>">
                <span class="mini-ico" aria-hidden="true"><?= icon('leaf', 30) ?></span>
                <span>
                  <?php if ($exercices['relaxation']): ?><span class="exo-badge">Recommandé pour vous</span><?php endif; ?>
                  <strong>Relaxation musculaire</strong>
                  <small>2 min · contracter puis relâcher</small>
                </span>
                <span class="exo-go">Commencer →</span>
              </a>
              <a class="exo-card" href="<?= e(route('conseils', ['exercice' => 'humeur'])) ?>">
                <span class="mini-ico" aria-hidden="true"><?= icon('heart', 30) ?></span>
                <span>
                  <?php if ($exercices['humeur']): ?><span class="exo-badge">Recommandé pour vous</span><?php endif; ?>
                  <strong>Check-in humeur</strong>
                  <small>5 niveaux · 34 émotions · conseil adapté</small>
                </span>
                <span class="exo-go">Commencer →</span>
              </a>
            </div>
          </section>

      <h2 class="section-title" id="categories">Explorer toutes les catégories</h2>
      <div class="tabs" hidden role="tablist" aria-label="Catégories de conseils">
        <?php $first = true; foreach ($categories as $key => $cat): ?>
          <button class="tab<?= $first ? ' is-active' : '' ?>" type="button" role="tab" id="tab-<?= $key ?>"
                  aria-controls="panel-<?= $key ?>" aria-selected="<?= $first ? 'true' : 'false' ?>"
                  data-target="<?= $key ?>" title="<?= htmlspecialchars($cat['description'] ?? '') ?>"><?= htmlspecialchars($cat['label']) ?><?php if (in_array($key, $recommandes, true)): ?><span class="dot" title="Recommandé pour vous"></span><?php endif; ?></button>
        <?php $first = false; endforeach; ?>
      </div>

      <?php $first = true; foreach ($categories as $key => $cat): ?>
        <section class="panel cat-<?= e($key) ?>" id="panel-<?= $key ?>" role="tabpanel" aria-labelledby="tab-<?= $key ?>">
          <header class="conseil-panel-heading">
            <h3><?= e($cat['label']) ?></h3>
            <?php if ($cat['description']): ?><p><?= e($cat['description']) ?></p><?php endif; ?>
          </header>
          <?php
            $media = !empty($cat['video']) || !empty($cat['image']);
            $liste = $cat['conseils'];
            $heros = $media ? array_slice($liste, 0, 3) : [];
            $reste = $media ? array_slice($liste, 3) : $liste;
            $carte = function (array $c) use ($decouperConseil): void {
              [$resume, $action, $detail] = $decouperConseil((string) $c['contenu']); ?>
              <li class="cv-card">
                <h4><?= htmlspecialchars($c['titre']) ?></h4>
                <?php if ($resume !== ''): ?><p class="cv-sum"><?= htmlspecialchars($resume) ?></p><?php endif; ?>
                <?php if ($action !== ''): ?>
                  <p class="cv-act"><span class="cv-act-ico" aria-hidden="true"><?= icon('target', 16) ?></span><span><strong>À essayer</strong><?= htmlspecialchars($action) ?></span></p>
                <?php endif; ?>
                <?php if ($detail !== ''): ?>
                  <details class="cv-why"><summary>Pourquoi ce conseil ?</summary><p><?= htmlspecialchars($detail) ?></p></details>
                <?php endif; ?>
              </li>
            <?php }; ?>
          <?php if ($media): ?>
            <div class="cv-hero">
              <div class="cv-banner">
                <?php if (!empty($cat['video'])): ?>
                  <video class="photo-video" muted loop playsinline preload="none" tabindex="-1" aria-hidden="true"
                         poster="assets/videos/conseils/<?= e($cat['video']) ?>.webp">
                    <source src="assets/videos/conseils/<?= e($cat['video']) ?>.mp4" type="video/mp4">
                  </video>
                <?php else: ?>
                  <img src="assets/imges/conseils/<?= htmlspecialchars($cat['image']) ?>" alt="Conseils : <?= htmlspecialchars($cat['label']) ?>">
                <?php endif; ?>
              </div>
              <ul class="cv-side">
                <?php foreach ($heros as $c) { $carte($c); } ?>
              </ul>
            </div>
          <?php endif; ?>
          <ul class="cv-grid">
            <?php foreach ($reste as $c) { $carte($c); } ?>
            <?php if (!$cat['conseils']): ?>
              <li class="cv-card"><p class="cv-sum">Pas encore de conseil dans cette catégorie.</p></li>
            <?php endif; ?>
          </ul>
          <?php if ($key === 'hydratation'): ?>
            <aside class="exo-inline exo-inline-eau" data-eau-mini data-goal="<?= (int) $eau['verres'] ?>" data-glass="250" data-user="<?= e($utilisateur) ?>" aria-label="Défi hydratation">
              <span class="mini-drop" aria-hidden="true"><?= icon('drop', 30) ?></span>
              <div class="exo-inline-text">
                <span class="exo-badge">Exercice guidé</span>
                <strong>Mettez ces conseils en pratique</strong>
                <p>Ajoutez un verre d’eau chaque fois que vous buvez. Objectif du jour : <?= (int) $eau['verres'] ?> verres de 25 cl<?= $eau['personnalise'] ? ', calculé d’après votre profil nutritionnel' : '' ?>.</p>
                <div class="eau-mini-track" data-eau-dots aria-hidden="true"></div>
                <p class="eau-mini-count" aria-live="polite"><strong data-eau-count>0</strong> / <?= (int) $eau['verres'] ?> verres</p>
              </div>
              <div class="exo-inline-actions">
                <button type="button" class="button button-primary" data-eau-add><?= icon('plus', 18) ?> J’ai bu un verre</button>
                <a class="text-link" href="<?= e(route('conseils', ['exercice' => 'hydratation'])) ?>">Ouvrir le défi complet →</a>
              </div>
            </aside>
          <?php elseif ($key === 'gestion-du-stress'): ?>
            <aside class="exo-inline exo-inline-respi" aria-label="Respiration guidée">
              <span class="mini-orb" aria-hidden="true"></span>
              <div class="exo-inline-text">
                <span class="exo-badge">Exercice guidé</span>
                <strong>Respirez avec l’écran</strong>
                <p>De 2 à 10 minutes pour apaiser le stress : une boule qui se gonfle et se dégonfle, et un chrono.</p>
              </div>
              <div class="exo-inline-actions">
                <a class="button button-primary" href="<?= e(route('conseils', ['exercice' => 'respiration'])) ?>"><?= icon('play', 18) ?> Commencer</a>
              </div>
            </aside>
          <?php elseif ($key === 'posture-et-ergonomie'): ?>
            <aside class="exo-inline exo-inline-posture" aria-label="Pause posture">
              <span class="mini-posture" aria-hidden="true"><?= icon('profile', 30) ?></span>
              <div class="exo-inline-text">
                <span class="exo-badge">Exercice guidé</span>
                <strong>Faites une pause étirements</strong>
                <p>6 mouvements de 20 secondes, guidés par un chrono : nuque, épaules, bras, buste, dos.</p>
              </div>
              <div class="exo-inline-actions">
                <a class="button button-primary" href="<?= e(route('conseils', ['exercice' => 'posture'])) ?>"><?= icon('play', 18) ?> Commencer</a>
              </div>
            </aside>
          <?php elseif ($key === 'sommeil'): ?>
            <aside class="exo-inline" aria-label="Calculez votre nuit">
              <span class="mini-ico" aria-hidden="true"><?= icon('moon', 30) ?></span>
              <div class="exo-inline-text">
                <span class="exo-badge">Calculateur</span>
                <strong>Calculez votre nuit, puis corrigez votre rythme</strong>
                <p>Heure de coucher ou de réveil par cycles de 90 min, courbe de vos phases de sommeil, et un coach qui diagnostique votre rythme et propose un plan progressif.</p>
              </div>
              <div class="exo-inline-actions">
                <a class="button button-primary" href="<?= e(route('conseils', ['exercice' => 'sommeil'])) ?>"><?= icon('play', 18) ?> Calculer</a>
              </div>
            </aside>
          <?php elseif ($key === 'recuperation'): ?>
            <aside class="exo-inline" aria-label="Détendez vos muscles">
              <span class="mini-ico" aria-hidden="true"><?= icon('leaf', 30) ?></span>
              <div class="exo-inline-text">
                <span class="exo-badge">Exercice guidé</span>
                <strong>Détendez vos muscles</strong>
                <p>Contractez puis relâchez 8 groupes de muscles, étape par étape, avec un chrono de 2 minutes.</p>
              </div>
              <div class="exo-inline-actions">
                <a class="button button-primary" href="<?= e(route('conseils', ['exercice' => 'relaxation'])) ?>"><?= icon('play', 18) ?> Commencer</a>
              </div>
            </aside>
          <?php elseif ($key === 'sante-mentale'): ?>
            <aside class="exo-inline" aria-label="Comment vous sentez-vous ?">
              <span class="mini-ico" aria-hidden="true"><?= icon('heart', 30) ?></span>
              <div class="exo-inline-text">
                <span class="exo-badge">Check-in</span>
                <strong>Comment vous sentez-vous ?</strong>
                <p>Choisissez un niveau d’humeur, ajoutez les mots qui vous décrivent, et recevez un conseil adapté avec un exercice à essayer.</p>
              </div>
              <div class="exo-inline-actions">
                <a class="button button-primary" href="<?= e(route('conseils', ['exercice' => 'humeur'])) ?>"><?= icon('play', 18) ?> Faire le point</a>
              </div>
            </aside>
          <?php endif; ?>
          <?php if ($cat['message']): ?><p class="banner">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-8-5.2-8-11a4.6 4.6 0 0 1 8-3 4.6 4.6 0 0 1 8 3c0 5.8-8 11-8 11Z" fill="currentColor"/><path d="M7 11.5h3l1.3-2.5 2 4.5 1.2-2h2.5" fill="none" stroke="#fff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <?= htmlspecialchars($cat['message']) ?>
          </p><?php endif; ?>
        </section>
      <?php $first = false; endforeach; ?>
      <?php endif; /* fin : pas de recherche */ ?>
    <?php endif; ?>

    <p class="disclaimer">Ces conseils sont généraux et ne remplacent pas l’avis d’un professionnel de santé.</p>
  </div>
  <script src="assets/JS/conseils-exercices.js?v=7" defer></script>
  <script src="assets/JS/conseils-journal.js?v=1" defer></script>

