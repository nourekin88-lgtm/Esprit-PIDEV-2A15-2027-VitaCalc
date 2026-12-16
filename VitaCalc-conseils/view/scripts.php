<script src="assets/JS/controle-saisie.js?v=1" defer></script>
<script src="assets/JS/script.js?v=3" defer></script>
<script src="assets/JS/ambiance.js?v=1" defer></script>
<?php if ($currentPage === 'inscription'): ?>
    <script src="assets/JS/profil-graph.js?v=1" defer></script>
<?php endif; ?>
<?php if (siteClientId() !== null): ?>
    <script src="assets/JS/compte-menu.js?v=1" defer></script>
<?php endif; ?>
<?php if (!$adminArea && siteHasAccess()): ?>
    <script src="assets/JS/reminders.js?v=1" defer></script>
<?php endif; ?>
<?php if (isset($mode)): ?>
    <script src="assets/JS/compte.js?v=1" defer></script>
<?php endif; ?>
<?php if (($mode ?? null) === 'connexion' || $currentPage === 'connexion-admin'): ?>
    <script src="assets/JS/connexion-photo.js?v=2" defer></script>
<?php endif; ?>
<?php if (isset($moduleDesign)): ?>
    <script src="assets/JS/modules.js?v=1" defer></script>
<?php endif; ?>
<?php if (isset($sportPage)): ?>
    <script src="assets/JS/sport.js?v=1" defer></script>
<?php endif; ?>
<?php if (isset($shopPage)): ?>
    <script src="assets/JS/shop.js?v=3" defer></script>
<?php endif; ?>
<?php if (isset($conseilsPage)): ?>
    <script src="assets/JS/conseils.js?v=1" defer></script>
<?php endif; ?>
<?php if (isset($eventsPage)): ?>
    <script src="assets/JS/sons.js?v=1" defer></script>
    <?php if ($eventsPage === 'admin'): ?>
        <script src="assets/JS/evenements-admin.js?v=7" defer></script>
    <?php else: ?>
        <script src="assets/JS/evenements.js?v=7" defer></script>
        <?php if ($eventsPage === 'detail'): ?>
            <script src="assets/lib/leaflet/leaflet.js" defer></script>
            <script src="assets/JS/evenements-detail.js?v=2" defer></script>
        <?php endif; ?>
        <?php if ($eventsPage === 'ticket'): ?>
            <script src="assets/lib/qr/qrcode.js" defer></script>
            <script src="assets/JS/evenements-billet.js?v=1" defer></script>
        <?php endif; ?>
        <?php if ($eventsPage === 'list'): ?>
            <script src="assets/lib/leaflet/leaflet.js" defer></script>
            <script src="assets/JS/evenements-carte.js?v=3" defer></script>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
