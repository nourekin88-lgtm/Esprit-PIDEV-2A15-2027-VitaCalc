<?php
/**
 * Point d'entrée unique (front controller).
 *   Visiteur / client : index.php?page=home
 *   Administrateur    : index.php?page=admin
 */
ini_set('display_errors', '0');
ini_set('log_errors', '1');
require_once __DIR__ . '/../config/session.php';
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(self), microphone=(self)');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; img-src 'self' data: blob: https:; style-src 'self' 'unsafe-inline'");

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/helpers.php';

// Autoloader : App\Controllers\X => controllers/X.php  |  App\Models\X => models/X.php
spl_autoload_register(function (string $class): void {
    $map = ['App\\Controllers\\' => 'controllers/', 'App\\Models\\' => 'models/'];
    foreach ($map as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $name = substr($class, strlen($prefix));
            if (!preg_match('/\A[A-Za-z]+\z/', $name)) {
                return;
            }
            $file = BASE_PATH . '/' . $dir . $name . '.php';
            if (is_file($file)) {
                require_once $file;
            }
            return;
        }
    }
});

$routes = require __DIR__ . '/config/routes.php';

// L'accueil du module n'existe plus : l'accueil VitaCalc (vue d'ensemble) le remplace.
if (($_GET['page'] ?? 'home') === 'home') {
    header('Location: ../index.php?page=accueil', true, 303);
    exit;
}
$page   = $_GET['page'] ?? 'home';
$page   = is_string($page) ? $page : 'home';

if (!siteHasAccess() && isset($routes[$page]) && !in_array($page, ['login', 'register', 'logout'], true)) {
    if (str_starts_with($page, 'admin')) {
        header('Location: ../index.php?page=connexion-admin', true, 303);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $_SESSION['site_return'] = 'preparation-repas/' . url($page, $_GET);
    }
    header('Location: ../index.php?page=connexion', true, 303);
    exit;
}

// Protection CSRF : tout formulaire POST doit contenir le jeton de session
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrfValid()) {
    setFlash('danger', 'Votre session a expiré. Veuillez réessayer.');
    header('Location: ' . url('recettes'));
    exit;
}

try {
    if (!isset($routes[$page])) {
        (new App\Controllers\FrontController())->notFound();
    }
    [$class, $method] = $routes[$page];
    (new $class())->$method();
} catch (Throwable $ex) {
    http_response_code(500);
    error_log('VitaCalc repas: ' . $ex->getMessage());
    echo '<h1>Préparation des repas indisponible</h1><p>Réessayez dans quelques instants.</p>';
}
