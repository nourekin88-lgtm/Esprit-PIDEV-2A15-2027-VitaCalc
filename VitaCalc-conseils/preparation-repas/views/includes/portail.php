<nav class="meal-portal" aria-label="Modules VitaCalc">
    <div class="container meal-portal-links">
        <a href="../index.php?page=accueil"><i class="bi bi-house" aria-hidden="true"></i> Vue d’ensemble</a>
        <a href="<?= url('recettes') ?>" aria-current="true"><i class="bi bi-basket2" aria-hidden="true"></i> Préparation des repas</a>
        <?php if (isAdmin()): ?>
            <a href="../index.php?page=admin"><i class="bi bi-grid" aria-hidden="true"></i> Administration VitaCalc</a>
        <?php endif; ?>
    </div>
</nav>
