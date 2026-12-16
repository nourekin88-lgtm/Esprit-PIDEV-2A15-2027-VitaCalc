<?php

namespace App\Controllers;

/**
 * Le compte (informations personnelles et mot de passe) appartient à l'espace général VitaCalc :
 * l'ancienne adresse du module repas renvoie vers la page « Mon compte » du site.
 */
class ProfilController extends Controller
{
    protected string $layout = 'front';

    public function index(): void
    {
        header('Location: ../index.php?page=' . (isAdmin() ? 'admin' : 'mon-compte'), true, 303);
        exit;
    }
}
