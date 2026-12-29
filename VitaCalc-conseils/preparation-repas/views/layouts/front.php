<?php
/**
 * Layout FRONT OFFICE : assemble les includes dans l'ordre (voir workshop).
 * Variables : $title, $currentPage, $content, $extraScripts
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once BASE_PATH . '/views/includes/head.php'; ?>
</head>
<body class="vita-meals">
    <?php
    require BASE_PATH . '/views/includes/ambiance.php';
    require_once BASE_PATH . '/views/includes/spinner.php';
    require BASE_PATH . '/views/includes/sidebar.php';
    ?>
    <div class="meal-workspace">
    <?php require_once BASE_PATH . '/views/includes/navbar.php'; ?>

    <main>
        <?php require BASE_PATH . '/views/includes/flash.php'; ?>
        <?= $content ?>
    </main>

    <?php
    require_once BASE_PATH . '/views/includes/footer.php';
    echo '</div>';
    require_once BASE_PATH . '/views/includes/scripts.php';
    ?>
</body>
</html>
