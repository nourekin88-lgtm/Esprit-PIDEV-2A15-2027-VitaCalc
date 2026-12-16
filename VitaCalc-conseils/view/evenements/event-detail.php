<div class="event-module">
<?php
/**
 * Vue : Détail d'un événement
 * Variables disponibles : $event, $reserved, $capacity, $remaining,
 *                         $fillRate, $isPast, $isFull, $status, $statusClass,
 *                         $isFavorite, $waitingCount, $related, $isCancelled,
 *                         $avisList, $avisSummary, $canReview, $reviewReason, $myAvis, $myTicket
 */
$heure   = substr($event['heure'], 0, 5);
$dateObj = new DateTimeImmutable($event['date']);

$months    = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
              'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$days      = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
$dateLabel = $days[(int)$dateObj->format('w')] . ' '
           . (int)$dateObj->format('j') . ' '
           . $months[(int)$dateObj->format('n')] . ' '
           . $dateObj->format('Y');
?>

<header class="pagehero">
 <div class="shell">
  <div class="crumb">
   <a href="index.php?page=accueil">Accueil</a> /
   <a href="index.php?page=evenements">Événements</a> /
   <?= e($event['titre']) ?>
  </div>
 </div>
</header>

<div class="shell detail-layout">

 <!-- ── Colonne principale ───────────────────────────────────────────────── -->
 <div class="detail-main">

  <!-- Image hero -->
  <div class="detail-hero">
   <img src="<?= e($event['image'] ?: 'assets/imges/evenements/yoga-event.jpg') ?>"
        alt="<?= e($event['titre']) ?>"
        class="detail-img">
   <div class="detail-hero-overlay">
    <span class="detail-category"><?= e($event['categorie']) ?><?= $event['format'] === 'En ligne' ? ' · En ligne' : '' ?></span>
    <span class="detail-status <?= e($statusClass) ?>"><?= e($status) ?></span>
   </div>
  </div>

  <?php if ($isCancelled): ?>
   <div class="detail-alert" role="alert">
    <b>⛔ Cet événement a été annulé.</b>
    <?php if (!empty($event['motifAnnulation'])): ?><span>Motif : <?= e($event['motifAnnulation']) ?></span><?php endif; ?>
    <span>Les inscriptions sont fermées ; les personnes déjà inscrites n’ont rien à faire.</span>
   </div>
  <?php endif; ?>

  <!-- Titre + méta -->
  <div class="detail-card">
   <div class="detail-title-row">
    <h1 class="detail-title"><?= e($event['titre']) ?></h1>
    <button type="button" class="fav-detail<?= $isFavorite ? ' active' : '' ?>" data-fav-id="<?= (int)$event['id'] ?>"
            aria-pressed="<?= $isFavorite ? 'true' : 'false' ?>">
     <span class="fav-heart" aria-hidden="true"><?= $isFavorite ? '♥' : '♡' ?></span>
     <span class="fav-label"><?= $isFavorite ? 'Dans mes favoris' : 'Ajouter aux favoris' ?></span>
    </button>
   </div>

   <?php if ($avisSummary['total'] > 0): ?>
    <a class="detail-rating" href="#avis" aria-label="Note moyenne <?= e((string) $avisSummary['moyenne']) ?> sur 5, <?= (int) $avisSummary['total'] ?> avis">
     <span class="stars" aria-hidden="true"><?= str_repeat('★', (int) round($avisSummary['moyenne'])) . str_repeat('☆', 5 - (int) round($avisSummary['moyenne'])) ?></span>
     <b><?= e(number_format((float) $avisSummary['moyenne'], 1, ',', '')) ?></b>/5 · <?= (int) $avisSummary['total'] ?> avis
    </a>
   <?php endif; ?>

   <div class="detail-meta-row">
    <div class="detail-meta-item">
     <span class="detail-meta-icon">◷</span>
     <span>
      <b><?= e($dateLabel) ?></b><br>
      <small>à <?= e($heure) ?></small>
     </span>
    </div>
    <div class="detail-meta-item">
     <span class="detail-meta-icon">⌖</span>
     <span>
      <b><?= e($event['lieu']) ?></b><br>
      <small><?= e($event['format']) ?></small>
     </span>
    </div>
    <div class="detail-meta-item">
     <span class="detail-meta-icon">✦</span>
     <span>
      <b><?= e($event['categorie']) ?></b><br>
      <small>Catégorie</small>
     </span>
    </div>
    <div class="detail-meta-item">
     <span class="detail-meta-icon">◈</span>
     <span>
      <b><?= $event['prix'] > 0 ? e(number_format((float)$event['prix'], 2, ',', ' ')) . ' DT' : 'Gratuit' ?></b><br>
      <small>Tarif</small>
     </span>
    </div>
   </div>

   <!-- Description -->
   <div class="detail-section">
    <h2 class="detail-section-title">À propos de cet événement</h2>
    <p class="detail-description"><?= nl2br(e($event['description'])) ?></p>
   </div>
  </div>


  <?php $online = $event['format'] === 'En ligne'; $hasMap = !$online && $event['latitude'] !== null && $event['longitude'] !== null; ?>
  <div class="detail-card detail-tools" id="eventDetailData"
       data-id="<?= (int) $event['id'] ?>" data-title="<?= e($event['titre']) ?>"
       data-date="<?= e($event['date']) ?>" data-time="<?= e($heure) ?>"
       data-place="<?= e($event['lieu']) ?>" data-online="<?= $online ? '1' : '0' ?>"
       data-lat="<?= $hasMap ? e((string) $event['latitude']) : '' ?>" data-lng="<?= $hasMap ? e((string) $event['longitude']) : '' ?>"
       data-desc="<?= e($event['description']) ?>">
   <div class="tool-block">
    <h2 class="detail-section-title">Ajouter à mon calendrier</h2>
    <div class="tool-actions">
     <button type="button" class="btn-outline" id="addIcs">📅 Télécharger (.ics)</button>
     <a class="btn-outline" id="addGoogle" href="#" target="_blank" rel="noopener noreferrer">Google Agenda ↗</a>
    </div>
   </div>
   <div class="tool-block">
    <h2 class="detail-section-title">Partager</h2>
    <div class="tool-actions">
     <a class="btn-outline" id="shareWhatsapp" href="#" target="_blank" rel="noopener noreferrer">WhatsApp ↗</a>
     <button type="button" class="btn-outline" id="shareCopy">🔗 Copier le lien</button>
     <button type="button" class="btn-outline" id="shareNative" hidden>Partager…</button>
    </div>
   </div>
   <?php if ($hasMap): ?>
   <div class="tool-block">
    <h2 class="detail-section-title">Lieu</h2>
    <div id="detailMap" class="detail-map" role="application" aria-label="Carte du lieu : <?= e($event['lieu']) ?>"></div>
    <div class="tool-actions">
     <a class="btn-outline" id="routeLink" href="#" target="_blank" rel="noopener noreferrer">🧭 Itinéraire ↗</a>
     <small class="detail-map-note">Position approximative de la zone · Carte © OpenStreetMap contributors</small>
    </div>
   </div>
   <?php endif; ?>
  </div>
  <div class="site-toast" id="detailToast" role="status"></div>

  <!-- ── Avis et notes (métier simple) ─────────────────────────────────── -->
  <section class="detail-card avis-section" id="avis" aria-labelledby="avisTitle"
           data-event="<?= (int) $event['id'] ?>" data-mine="<?= $myAvis ? (int) $myAvis['id'] : 0 ?>">
   <h2 class="detail-section-title" id="avisTitle">Avis et notes</h2>
   <?php if ($avisSummary['total'] > 0): ?>
    <div class="avis-summary">
     <div class="avis-score"><b><?= e(number_format((float) $avisSummary['moyenne'], 1, ',', '')) ?></b><small>sur 5</small>
      <span class="stars" aria-hidden="true"><?= str_repeat('★', (int) round($avisSummary['moyenne'])) . str_repeat('☆', 5 - (int) round($avisSummary['moyenne'])) ?></span>
      <small><?= (int) $avisSummary['total'] ?> avis</small></div>
     <div class="avis-bars">
      <?php for ($n = 5; $n >= 1; $n--): ?>
       <?php $count = $avisSummary['repartition'][$n]; $pct = (int) round($count / $avisSummary['total'] * 100); ?>
       <div class="avis-bar"><span><?= $n ?> ★</span><progress max="100" value="<?= $pct ?>" aria-label="<?= $n ?> étoiles : <?= $count ?> avis"></progress><span><?= $count ?></span></div>
      <?php endfor; ?>
     </div>
    </div>
   <?php else: ?>
    <p class="avis-empty">Aucun avis pour le moment.</p>
   <?php endif; ?>

   <?php if ($canReview): ?>
    <div class="avis-form" id="avisForm">
     <h3><?= $myAvis ? 'Modifier mon avis' : 'Donner mon avis' ?></h3>
     <fieldset class="star-input">
      <legend class="sr-only">Votre note</legend>
      <?php for ($n = 5; $n >= 1; $n--): ?>
       <input type="radio" name="note" id="note<?= $n ?>" value="<?= $n ?>" <?= $myAvis && $myAvis['note'] === $n ? 'checked' : '' ?>>
       <label for="note<?= $n ?>" title="<?= $n ?> étoile<?= $n > 1 ? 's' : '' ?>"><span aria-hidden="true">★</span><span class="sr-only"><?= $n ?> étoile<?= $n > 1 ? 's' : '' ?></span></label>
      <?php endfor; ?>
     </fieldset>
     <label class="sr-only" for="avisComment">Commentaire</label>
     <textarea id="avisComment" maxlength="<?= \VitaCalc\Evenements\Avis::MAX_COMMENT ?>" rows="3" placeholder="Partagez votre expérience (facultatif)"><?= e($myAvis['commentaire'] ?? '') ?></textarea>
     <div class="avis-form-foot">
      <small id="avisCount">0 / <?= \VitaCalc\Evenements\Avis::MAX_COMMENT ?></small>
      <span class="avis-error" id="avisError" role="alert"></span>
      <button type="button" class="btn" id="avisSubmit"><?= $myAvis ? 'Mettre à jour' : 'Publier mon avis' ?></button>
     </div>
    </div>
   <?php else: ?>
    <p class="avis-note">ⓘ <?= e($reviewReason) ?></p>
   <?php endif; ?>

   <?php if ($avisList): ?>
    <ul class="avis-list">
     <?php foreach ($avisList as $item): ?>
      <li class="avis-item<?= $item['mien'] ? ' is-mine' : '' ?>">
       <div class="avis-head">
        <span class="avatar-mini" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($item['auteur'], 0, 1))) ?></span>
        <b><?= e($item['auteur']) ?><?= $item['mien'] ? ' (vous)' : '' ?></b>
        <span class="stars" aria-label="<?= (int) $item['note'] ?> sur 5"><?= str_repeat('★', $item['note']) . str_repeat('☆', 5 - $item['note']) ?></span>
        <time datetime="<?= e(substr($item['date'], 0, 10)) ?>"><?= e(date('d/m/Y', strtotime($item['date']))) ?></time>
        <?php if ($item['mien']): ?><button type="button" class="avis-delete" data-avis-delete="<?= (int) $item['id'] ?>">Supprimer</button><?php endif; ?>
       </div>
       <?php if ($item['commentaire'] !== ''): ?><p><?= e($item['commentaire']) ?></p><?php endif; ?>
      </li>
     <?php endforeach; ?>
    </ul>
   <?php endif; ?>
  </section>

 </div>

 <!-- ── Sidebar capacité ─────────────────────────────────────────────────── -->
 <aside class="detail-sidebar">

  <!-- Carte capacité -->
  <div class="capacity-card">
   <div class="capacity-header">
    <h3>Gestion des places</h3>
    <span class="detail-status <?= e($statusClass) ?>"><?= e($status) ?></span>
   </div>

   <!-- Compteur inscrits -->
   <div class="capacity-count">
    <span class="capacity-num"><?= $reserved ?></span>
    <span class="capacity-sep">/</span>
    <span class="capacity-total"><?= $capacity ?></span>
    <span class="capacity-label">inscrits</span>
   </div>

   <!-- Barre de progression -->
   <div class="capacity-bar-wrap" role="progressbar"
        aria-valuenow="<?= $fillRate ?>" aria-valuemin="0" aria-valuemax="100"
        aria-label="Taux de remplissage : <?= $fillRate ?>%">
    <progress class="event-progress <?= e($statusClass) ?>" max="100" value="<?= e($fillRate) ?>" aria-label="Taux de remplissage"></progress>
   </div>
   <div class="capacity-bar-labels">
    <span><?= $fillRate ?>% rempli</span>
    <span><?= $remaining ?> place<?= $remaining > 1 ? 's' : '' ?> restante<?= $remaining > 1 ? 's' : '' ?></span>
   </div>

   <!-- Places restantes -->
   <div class="capacity-remaining <?= $isFull ? 'full' : ($fillRate >= 80 ? 'almost' : '') ?>">
    <?php if ($isCancelled): ?>
     <span>⛔ Événement annulé.</span>
    <?php elseif ($event['statut'] === 'en_cours'): ?>
     <span>▶ L’événement est en cours : inscriptions closes.</span>
    <?php elseif ($isPast): ?>
     <span>🔒 Cet événement est terminé.</span>
    <?php elseif ($isFull): ?>
     <span>🔴 Événement complet — toutes les places sont occupées.</span>
    <?php elseif ($fillRate >= 80): ?>
     <span>🟠 Plus que <?= $remaining ?> place<?= $remaining > 1 ? 's' : '' ?> disponible<?= $remaining > 1 ? 's' : '' ?> !</span>
    <?php else: ?>
     <span>🟢 <?= $remaining ?> place<?= $remaining > 1 ? 's' : '' ?> disponible<?= $remaining > 1 ? 's' : '' ?></span>
    <?php endif; ?>
   </div>

   <!-- Bouton inscription -->
   <?php if (!$isPast && !$isFull): ?>
    <a class="btn detail-cta"
       href="index.php?page=evenement-inscription&event=<?= (int)$event['id'] ?>">
     Réserver ma place &rarr;
    </a>
   <?php elseif (!$isPast && $isFull): ?>
    <div class="waitlist-box">
     <div class="waitlist-box-head">
      <span class="waitlist-box-ico">⏳</span>
      <span>
       <b>Liste d’attente</b>
       <small><?= $waitingCount > 0 ? $waitingCount . ' personne' . ($waitingCount > 1 ? 's' : '') . ' en attente' : 'Soyez le premier sur la liste' ?></small>
      </span>
     </div>
     <p>Si une place se libère, la première personne de la liste est inscrite automatiquement.</p>
    </div>
    <a class="btn btn-waitlist detail-cta"
       href="index.php?page=evenement-inscription&event=<?= (int)$event['id'] ?>">
     Rejoindre la liste d’attente &rarr;
    </a>
   <?php else: ?>
    <button class="btn btn-disabled detail-cta" disabled>
     <?= $isCancelled ? 'Événement annulé' : ($event['statut'] === 'en_cours' ? 'Inscriptions closes' : 'Événement terminé') ?>
    </button>
   <?php endif; ?>

   <?php if ($myTicket): ?>
    <a class="btn-outline detail-ticket" href="index.php?page=billet&amp;code=<?= e($myTicket['code_billet']) ?>">🎟 Voir mon billet (QR code)</a>
   <?php endif; ?>

  </div>

  <!-- Récapitulatif infos -->
  <div class="detail-info-card">
   <h3 class="section-title">Informations</h3>
   <ul class="detail-info-list">
    <li>
     <span>Date</span>
     <strong><?= e(ucfirst($dateLabel)) ?></strong>
    </li>
    <li>
     <span>Heure</span>
     <strong><?= e($heure) ?></strong>
    </li>
    <li>
     <span>Lieu</span>
     <strong><?= e($event['lieu']) ?></strong>
    </li>
    <li>
     <span>Format</span>
     <strong><?= e($event['format']) ?></strong>
    </li>
    <li>
     <span>Catégorie</span>
     <strong><?= e($event['categorie']) ?></strong>
    </li>
    <li>
     <span>Tarif</span>
     <strong><?= $event['prix'] > 0 ? e(number_format((float)$event['prix'], 2, ',', ' ')) . ' DT' : 'Gratuit' ?></strong>
    </li>
    <li>
     <span>Capacité</span>
     <strong><?= $capacity ?> personnes</strong>
    </li>
   </ul>
  </div>

  <?php if (!empty($event['lienActivite'])): ?>
   <a class="btn-outline detail-official" href="<?= e($event['lienActivite']) ?>" target="_blank" rel="noopener noreferrer">
    🔗 <?= !empty($event['lien']) ? 'Page officielle de l’événement' : 'Découvrir l’activité' ?> ↗
   </a>
  <?php endif; ?>

  <a class="detail-back" href="index.php?page=evenements">&larr; Retour aux événements</a>

 </aside>

</div>

<?php if (!empty($related)): ?>
<section class="shell related-events" aria-labelledby="relatedHeading">
 <h2 class="section-title" id="relatedHeading">Autres événements à découvrir</h2>
 <div class="related-grid">
  <?php foreach ($related as $other): ?>
   <a class="related-card" href="index.php?page=evenement&amp;id=<?= (int) $other['id'] ?>">
    <img src="<?= e($other['image']) ?>" alt="" loading="lazy">
    <span class="related-body">
     <small><?= e($other['categorie']) ?> · <?= e(date('d/m/Y', strtotime($other['date']))) ?></small>
     <strong><?= e($other['titre']) ?></strong>
     <span class="related-more">Voir les détails &rarr;</span>
    </span>
   </a>
  <?php endforeach; ?>
 </div>
</section>
<?php endif; ?>

</div>
