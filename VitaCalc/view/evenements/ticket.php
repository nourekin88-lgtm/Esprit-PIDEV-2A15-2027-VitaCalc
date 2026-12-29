<div class="event-module">
<?php
/**
 * Vue : billet d'un participant (QR code, présence, annulation).
 * Variables : $registration, $event, $cancellable, $cancelReason, $deadline
 */
$dateLabel = date('d/m/Y', strtotime($event['date'])) . ' à ' . substr($event['heure'], 0, 5);
$present   = $registration['presence'] === 'present';
$cancelled = $event['annule'];
?>
<header class="pagehero">
 <div class="shell">
  <div class="crumb">
   <a href="index.php?page=accueil">Accueil</a> /
   <a href="index.php?page=evenements">Événements</a> /
   <a href="index.php?page=mes-billets">Mes billets</a> / Billet
  </div>
 </div>
</header>

<div class="shell ticket-page">
 <article class="ticket-card<?= $cancelled ? ' is-cancelled' : '' ?>" id="ticketCard"
          data-code="<?= e($registration['code_billet']) ?>" data-event="<?= (int) $event['id'] ?>">
  <div class="ticket-main">
   <span class="detail-status <?= $cancelled ? 'status-full' : ($present ? 'status-open' : 'status-almost') ?>" id="ticketStatus">
    <?= $cancelled ? 'Événement annulé' : ($present ? '✓ Présent' : 'Inscrit') ?>
   </span>
   <h1><?= e($event['titre']) ?></h1>
   <ul class="ticket-info">
    <li><span>Participant</span><strong><?= e($registration['prenom'] . ' ' . $registration['nom']) ?></strong></li>
    <li><span>Date</span><strong><?= e($dateLabel) ?></strong></li>
    <li><span>Lieu</span><strong><?= e($event['lieu']) ?></strong></li>
    <li><span>Code</span><strong class="ticket-code"><?= e($registration['code_billet']) ?></strong></li>
    <?php if ($present && $registration['heure_checkin']): ?>
     <li><span>Entrée enregistrée</span><strong><?= e(date('H:i', strtotime($registration['heure_checkin']))) ?></strong></li>
    <?php endif; ?>
   </ul>
   <?php if ($cancelled): ?>
    <p class="ticket-alert">⛔ <?= e($event['motifAnnulation'] ? 'Événement annulé : ' . $event['motifAnnulation'] : 'Cet événement a été annulé.') ?> Ce billet n’est plus valable.</p>
   <?php endif; ?>
  </div>
  <div class="ticket-qr">
   <canvas id="ticketQr" width="220" height="220" role="img" aria-label="QR code du billet <?= e($registration['code_billet']) ?>"></canvas>
   <small>Présentez ce QR code à l’entrée</small>
   <button type="button" class="btn-outline" id="ticketPrint">🖨 Imprimer</button>
  </div>
 </article>

 <section class="ticket-cancel" aria-labelledby="cancelTitle">
  <h2 id="cancelTitle">Annuler mon inscription</h2>
  <?php if ($cancellable): ?>
   <p>Vous pouvez annuler jusqu’au <b><?= e(date('d/m/Y à H:i', strtotime($deadline))) ?></b>
      (<?= \VitaCalc\Evenements\Registration::CANCEL_DEADLINE_HOURS ?> h avant l’événement). Votre place sera proposée à la première personne de la liste d’attente.</p>
   <button type="button" class="btn btn-danger" id="ticketCancel">Annuler mon inscription</button>
  <?php else: ?>
   <p class="ticket-note">ⓘ <?= e($cancelReason) ?><?= $deadline && !$cancelled && !$present ? ' Date limite : ' . e(date('d/m/Y à H:i', strtotime($deadline))) . '.' : '' ?></p>
  <?php endif; ?>
  <p class="ticket-feedback" id="ticketFeedback" role="status"></p>
 </section>
 <p><a class="detail-back" href="index.php?page=mes-billets">&larr; Tous mes billets</a></p>
</div>
</div>
