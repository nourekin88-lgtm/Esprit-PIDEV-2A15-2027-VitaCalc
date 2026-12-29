<?php
// $currentPage est défini par le Controller (voir Controller::render) : il sert à marquer le lien actif.
$currentPage = $currentPage ?? 'home';
$navUser     = currentUser();
$navFavoris  = $navUser ? \App\Models\Favori::countForUser((int) $navUser['id']) : 0;
?>
<!-- Navbar Start -->
<nav class="navbar navbar-expand-lg vita-nav sticky-top">
    <div class="container">
        <a href="../index.php?page=accueil" class="navbar-brand d-lg-none" aria-label="VitaCalc, vue d’ensemble">
            <img src="assets/images/logo/vitacalc-logo.png" alt="VitaCalc - Your Health, Your Balance." class="site-logo">
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <span class="mx-lg-auto"></span>

            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2 pb-3 pb-lg-0">
                <?php if (!$navUser): ?>
                    <a href="<?= url('login') ?>" class="btn btn-outline-primary">Se connecter</a>
                    <a href="<?= url('register') ?>" class="btn btn-primary">S'inscrire</a>
                <?php else: ?>
                    <?php if (isAdmin()): ?>
                        <a href="<?= url('admin') ?>" class="btn btn-dark"><i class="bi bi-speedometer2 me-1"></i>Back Office</a>
                    <?php endif; ?>
                    <div class="dropdown">
                        <button class="user-chip dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="avatar"><?= e(initials($navUser)) ?></span>
                            <span><?= e($navUser['prenom']) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                            <li><span class="dropdown-header"><?= e($navUser['email']) ?></span></li>
                            <li><a class="dropdown-item" href="../index.php?page=<?= isAdmin() ? 'admin' : 'mon-compte' ?>"><i class="bi bi-person me-2"></i>Mon compte</a></li>
                            <li><a class="dropdown-item" href="../index.php?page=inscription"><i class="bi bi-bullseye me-2"></i>Mon profil nutritionnel</a></li>
                            <li><a class="dropdown-item" href="<?= url('favoris') ?>"><i class="bi bi-heart me-2"></i>Mes favoris</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="post" action="<?= url('logout') ?>">
                                    <?= csrfField() ?>
                                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Se déconnecter</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<!-- Navbar End -->
