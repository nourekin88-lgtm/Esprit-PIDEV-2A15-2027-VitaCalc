<?php
declare(strict_types=1);

use App\Models\Utilisateur;

/**
 * « Mon compte » : informations personnelles et mot de passe du client.
 * La page appartient à l'espace général VitaCalc (menu du compte en haut de chaque rubrique),
 * elle n'est plus rattachée au module Préparation des repas.
 */
final class AccountController extends Controller
{
    public function profile(string $method): void
    {
        $clientId = siteClientId();
        if ($clientId === null) {
            redirect(isAdmin() ? 'admin' : 'connexion');
        }
        require_once __DIR__ . '/../config/comptes.php';
        require_once BASE_PATH . '/models/Favori.php';

        $account = Utilisateur::find($clientId);
        if ($account === null) {
            closeSiteSession();
            redirect('connexion');
        }

        $values = [
            'prenom' => (string) $account['prenom'],
            'nom' => (string) $account['nom'],
            'telephone' => (string) ($account['telephone'] ?? ''),
        ];
        $errors = [];

        if ($method === 'POST') {
            $submitted = [];
            foreach (['prenom', 'nom', 'telephone', 'motDePasseActuel', 'nouveauMotDePasse', 'confirmation'] as $field) {
                $submitted[$field] = in_array($field, ['prenom', 'nom', 'telephone'], true)
                    ? trim(input($_POST, $field)) : input($_POST, $field);
            }
            $values = array_intersect_key($submitted, $values);
            $errors = Utilisateur::validateProfile($clientId, $submitted);
            if ($errors === []) {
                $updated = Utilisateur::updateProfile($clientId, $submitted);
                if ($updated !== null) {
                    $_SESSION['meal_user'] = Utilisateur::sessionData($updated);
                    UserDirectory::safely(static fn () => UserDirectory::syncProfile($clientId));
                }
                flash('Votre compte a été mis à jour.');
                redirect('mon-compte');
            }
            http_response_code(422);
        }

        $title = 'Mon compte';
        $currentPage = 'mon-compte';
        $favorites = \App\Models\Favori::countForUser($clientId);
        $since = strtotime((string) ($account['dateInscription'] ?? '')) ?: null;
        $this->render('compte/monCompte', compact('title', 'currentPage', 'account', 'values', 'errors', 'favorites', 'since'));
    }
}
