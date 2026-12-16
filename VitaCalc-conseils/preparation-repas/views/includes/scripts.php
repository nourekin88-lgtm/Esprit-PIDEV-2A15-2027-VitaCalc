<!-- JavaScript Libraries -->
<script src="assets/lib/bootstrap/js/bootstrap.bundle.min.js"></script>

<!-- Template Javascript -->
<script src="assets/js/front.js"></script>
<script src="../assets/JS/ambiance.js?v=1" defer></script>
<script src="../assets/JS/controle-saisie.js?v=1" defer></script>

<?php if (!empty($extraScripts)): ?>
    <!-- Scripts spécifiques à la page -->
    <?= $extraScripts ?>
<?php endif; ?>
