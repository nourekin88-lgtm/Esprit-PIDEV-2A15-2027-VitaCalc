<div class="event-module">
<?php /** Vue : « Mes billets » — Variables : $tickets (registration + event) */ ?>
<header class="pagehero">
 <div class="shell">
  <div class="crumb"><a href="index.php?page=accueil">Accueil</a> / <a href="index.php?page=evenements">Événements</a> / Mes billets</div>
  <h1>Mes billets</h1>
  <p>Retrouvez le QR code de chacune de vos inscriptions.</p>
 </div>
</header>
<div class="shell my-tickets">
 <?php if (!$tickets): ?>
  <div class="empty">Vous n’avez pas encore d’inscription. <a href="index.php?page=evenements">Découvrir les événements</a></div>
 <?php else: ?>
  <div class="my-tickets-grid">
   <?php foreach ($tickets as ['registration' => $r, 'event' => $ev]): ?>
    <a class="my-ticket<?= $ev['annule'] ? ' is-cancelled' : '' ?>" href="index.php?page=billet&amp;code=<?= e($r['code_billet']) ?>">
     <img src="<?= e($ev['image']) ?>" alt="" loading="lazy">
     <span class="my-ticket-body">
      <small><?= e(date('d/m/Y', strtotime($ev['date']))) ?> · <?= e(substr($ev['heure'], 0, 5)) ?></small>
      <strong><?= e($ev['titre']) ?></strong>
      <span class="ev-badges">
       <span class="ev-badge ev-badge-<?= $ev['annule'] ? 'full' : ($r['presence'] === 'present' ? 'free' : 'soon') ?>">
        <?= $ev['annule'] ? 'Annulé' : ($r['presence'] === 'present' ? '✓ Présent' : e($ev['statutLabel'])) ?>
       </span>
       <span class="ev-badge"><?= e($r['code_billet']) ?></span>
      </span>
      <span class="related-more">Voir le billet →</span>
     </span>
    </a>
   <?php endforeach; ?>
  </div>
 <?php endif; ?>
</div>
</div>
