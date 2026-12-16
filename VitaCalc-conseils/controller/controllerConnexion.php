<?php
declare(strict_types=1);

use App\Models\Utilisateur;

require_once __DIR__ . '/../config/admin-accounts.php';
require_once __DIR__ . '/../model/LoginAlerts.php';

final class AuthController extends Controller
{
    public function account(string $method, bool $register): void
    {
        if (siteHasAccess()) {
            redirect('accueil');
        }
        $mode = $register ? 'inscription' : 'connexion';
        $title = $register ? 'Créer un compte' : 'Connexion';
        $currentPage = $register ? 'creer-compte' : 'connexion';
        $values = [];
        $errors = [];
        $photoToken = null;

        if ($method === 'POST') {
            unset($_SESSION['login_photo']);
            require_once __DIR__ . '/../config/comptes.php';
            $fields = $register ? ['prenom', 'nom', 'email', 'telephone'] : ['email'];
            foreach ($fields as $field) {
                $values[$field] = trim(input($_POST, $field));
            }
            $password = input($_POST, 'motDePasse');
            $account = null;
            $accounts = new AdminAccounts();
            if ($register) {
                $submission = $values + ['motDePasse' => $password, 'confirmation' => input($_POST, 'confirmation')];
                $errors = Utilisateur::validateRegistration($submission);
                if (!isset($errors['email']) && $accounts->hasEmail($values['email'])) {
                    $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
                }
                if ($errors === []) {
                    $account = Utilisateur::register($submission, nutritionProfileId());
                }
            } elseif (!AdminAccounts::validEmail($values['email'])) {
                $errors['email'] = 'Saisissez une adresse e-mail valide contenant @.';
            } elseif ($accounts->hasEmail($values['email'])) {
                if ($accounts->authenticates($values['email'], $password)) {
                    $this->startAdminSession();
                }
            } elseif (strlen($password) <= 72 && !str_contains($password, "\0")) {
                $account = Utilisateur::authenticate($values['email'], $password);
            }
            if (($account['role'] ?? null) === ROLE_CLIENT) {
                session_regenerate_id(true);
                unset($_SESSION['nutrition_csrf'], $_SESSION['meal_csrf'], $_SESSION['nutrition_profile_id']);
                $_SESSION['meal_user'] = Utilisateur::sessionData($account);
                UserDirectory::safely(static fn () => UserDirectory::onLogin((int) $account['id']));
                if (is_int($account['profilNutritionnel'] ?? null)) {
                    $_SESSION['nutrition_profile_id'] = $account['profilNutritionnel'];
                }
                $destination = $_SESSION['site_return'] ?? route('accueil');
                unset($_SESSION['site_return']);
                flash($register ? 'Votre compte VitaCalc a été créé.' : 'Vous êtes connecté à VitaCalc.');
                header('Location: ' . $destination, true, 303);
                return;
            }
            if (!$register && $errors === []) {
                $errors['global'] = 'Adresse e-mail ou mot de passe incorrect.';
                if ($password !== '') {
                    $photoToken = LoginAlerts::begin($values['email']);
                }
            }
            http_response_code(422);
        }

        $this->render('compte/acces', compact('title', 'currentPage', 'mode', 'values', 'errors', 'photoToken'));
    }

    public function loginAdmin(string $method): void
    {
        if (isAdmin()) {
            redirect('admin');
        }

        $title = 'Connexion administrateur';
        $currentPage = 'connexion-admin';
        $accounts = new AdminAccounts();
        $configured = $accounts->configured();
        $user = '';
        $error = null;
        $photoToken = null;
        if ($method === 'POST' && $configured) {
            unset($_SESSION['login_photo']);
            $user = trim(input($_POST, 'identifiant'));
            $password = input($_POST, 'mot_de_passe');
            if ($accounts->authenticates($user, $password)) {
                $this->startAdminSession();
            }
            http_response_code(422);
            $error = 'Adresse e-mail, identifiant ou mot de passe incorrect.';
            if ($user !== '' && mb_strlen($user) <= 190 && $password !== '') {
                $photoToken = LoginAlerts::begin($user);
            }
        }

        $this->render('login', compact('title', 'currentPage', 'configured', 'user', 'error', 'photoToken'));
    }

    private function startAdminSession(): never
    {
        session_regenerate_id(true);
        $_SESSION['nutrition_admin'] = true;
        unset($_SESSION['nutrition_csrf'], $_SESSION['nutrition_profile_id'], $_SESSION['meal_user'],
            $_SESSION['meal_csrf'], $_SESSION['site_return'], $_SESSION['login_photo']);
        redirect('admin');
    }

    public function receiveLoginPhoto(): void
    {
        $photo = $_FILES['photo'] ?? [];
        http_response_code(LoginAlerts::receive(input($_POST, 'ticket'), is_array($photo) ? $photo : []));
    }

    public function loginAlerts(string $method): void
    {
        $currentPage = 'admin-alertes-connexion';
        if ($method === 'POST') {
            $deleted = LoginAlerts::delete(input($_POST, 'id'));
            flash($deleted ? 'La photo a été supprimée.' : 'La photo n’est plus disponible.');
            redirect($currentPage);
        }
        $title = 'Sécurité';
        $adminArea = true;
        $alerts = LoginAlerts::all();
        $this->render('admin/alertesConnexion', compact('title', 'currentPage', 'adminArea', 'alerts'));
    }

    public function loginPhoto(): void
    {
        $alert = LoginAlerts::find(input($_GET, 'id'));
        $photo = base64_decode($alert['photo'] ?? '', true);
        if (!$photo) {
            http_response_code(404);
            return;
        }
        header('Content-Type: image/jpeg');
        echo $photo;
    }

    public function createAdministrator(string $method): void
    {
        $title = 'Créer un compte administrateur';
        $currentPage = 'admin-comptes-ajouter';
        $adminArea = true;
        $email = '';
        $errors = [];
        if ($method === 'POST') {
            $email = trim(input($_POST, 'email'));
            try {
                $errors = (new AdminAccounts())->create($email, input($_POST, 'mot_de_passe'), input($_POST, 'confirmation'));
            } catch (RuntimeException $exception) {
                error_log('VitaCalc administration : ' . $exception->getMessage());
                $errors['global'] = 'Le compte n’a pas pu être enregistré. Réessayez dans quelques instants.';
                http_response_code(503);
            }
            if ($errors === []) {
                flash('Le compte administrateur a été créé.');
                redirect($currentPage);
            }
            if (!isset($errors['global'])) {
                http_response_code(422);
            }
        }
        $this->render('admin/creerCompte', compact('title', 'currentPage', 'adminArea', 'email', 'errors'));
    }

    public function logout(): void
    {
        closeSiteSession();
        flash('Vous êtes déconnecté.');
        redirect('accueil');
    }
}
