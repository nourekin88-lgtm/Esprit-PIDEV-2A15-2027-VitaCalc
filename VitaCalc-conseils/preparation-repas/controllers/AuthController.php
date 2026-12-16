<?php

namespace App\Controllers;

/** Les anciennes routes de compte du module repas ouvrent le formulaire commun. */
class AuthController extends Controller
{
    public function login(): void
    {
        $this->openAccountPage('connexion');
    }

    public function register(): void
    {
        $this->openAccountPage('creer-compte');
    }

    private function openAccountPage(string $page): void
    {
        if (isLoggedIn()) {
            $this->redirect(isAdmin() ? 'admin' : 'home');
        }
        $intended = safeRedirect($_SESSION['meal_intended'] ?? null, url('recettes'));
        unset($_SESSION['meal_intended']);
        $_SESSION['site_return'] ??= 'preparation-repas/' . $intended;
        $this->redirectTo('../index.php?page=' . $page);
    }

    public function logout(): void
    {
        if ($this->isPost()) {
            closeSiteSession();
            $_SESSION['nutrition_flash'] = 'Vous êtes déconnecté.';
        }
        $this->redirectTo('../index.php?page=accueil');
    }
}
