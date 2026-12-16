<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · VitaCalc</title>
<link rel="icon" href="assets/imges/logo-vitacalc.png" type="image/png">
<link rel="stylesheet" href="assets/CSS/charte.css?v=3">
<link rel="stylesheet" href="assets/CSS/style.css?v=9">
<link rel="stylesheet" href="assets/CSS/styleForm.css?v=4">
<?php if ($adminArea): ?>
    <link rel="stylesheet" href="assets/CSS/styleAdmin.css?v=3">
<?php endif; ?>
<?php if (in_array($currentPage, ['regimes', 'objectifs', 'inscription'], true)): ?>
    <link rel="stylesheet" href="assets/CSS/styleNutrition.css?v=3">
<?php endif; ?>
<?php if (isset($eventsPage)): ?>
    <meta name="event-csrf" content="<?= e(csrfToken()) ?>">
    <?php if (in_array($eventsPage, ['list', 'detail'], true)): ?>
        <link rel="stylesheet" href="assets/lib/leaflet/leaflet.css">
    <?php endif; ?>
    <link rel="stylesheet" href="assets/CSS/styleEvenements.css?v=12">
<?php endif; ?>
<?php if (isset($mode) || $currentPage === 'connexion-admin'): ?>
    <link rel="stylesheet" href="assets/CSS/styleLogin.css?v=5">
<?php endif; ?>
<?php if (isset($moduleDesign)): ?>
    <link rel="stylesheet" href="assets/CSS/styleModules.css?v=5">
<?php endif; ?>
<?php if (isset($sportPage)): ?>
    <link rel="stylesheet" href="assets/CSS/styleSport.css?v=1">
<?php endif; ?>
<?php if (isset($shopPage) || $currentPage === 'admin-mini-shop'): ?>
    <link rel="stylesheet" href="assets/CSS/styleShop.css?v=5">
<?php endif; ?>
<?php if (isset($conseilsPage)): ?>
    <link rel="stylesheet" href="assets/CSS/styleConseils.css?v=2">
<?php endif; ?>
