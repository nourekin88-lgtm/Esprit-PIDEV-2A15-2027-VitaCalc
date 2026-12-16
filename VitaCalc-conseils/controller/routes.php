<?php
declare(strict_types=1);

$page = array_key_exists('page', $_GET) ? input($_GET, 'page') : 'accueil';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$controller = new Controller();
$nutrition = new NutritionController();
$admin = new AdminController();
$auth = new AuthController();
$events = new VitaCalc\Evenements\EventsController();
$conseils = new ConseilController();
$gestionConseils = new GestionConseilsController();
$miniShop = new MiniShopController();
$suiviSportif = new SuiviSportifController();
$account = new AccountController();

$routes = [
    'accueil' => ['GET', false, fn () => $nutrition->home()],
    'inscription' => ['GET|POST', false, fn () => (new ProfileController())->register($method)],
    'mon-compte' => ['GET|POST', false, fn () => $account->profile($method)],
    'notifications' => ['GET', false, fn () => $nutrition->reminders()],
    'preparation-repas' => ['GET', false, static fn () => header('Location: preparation-repas/index.php?page=recettes', true, 302)],
    'admin-repas' => ['GET', true, static fn () => header('Location: preparation-repas/index.php?page=admin', true, 302)],
    'admin-repas-recettes' => ['GET', true, static fn () => header('Location: preparation-repas/index.php?page=admin-recettes', true, 302)],
    'admin-repas-ingredients' => ['GET', true, static fn () => header('Location: preparation-repas/index.php?page=admin-ingredients', true, 302)],
    'suivi-sportif' => ['GET', false, fn () => $suiviSportif->catalogue()],
    'suivi-sportif-programme' => ['GET', false, fn () => $suiviSportif->programme()],
    'suivi-sportif-exercices' => ['GET', false, fn () => $suiviSportif->bibliotheque()],
    'suivi-sportif-exercice' => ['GET', false, fn () => $suiviSportif->exercice()],
    'suivi-sportif-mon-programme' => ['GET', false, fn () => $suiviSportif->monProgramme()],
    'mini-shop' => ['GET|POST', false, fn () => $miniShop->boutique($method)],
    'admin-mini-shop' => ['GET|POST', true, fn () => $miniShop->admin($method)],
    'evenements' => ['GET', false, fn () => $events->index()],
    'evenement' => ['GET', false, fn () => $events->detail()],
    'evenement-inscription' => ['GET', false, fn () => $events->signup()],
    'billet' => ['GET', false, fn () => $events->ticket()],
    'mes-billets' => ['GET', false, fn () => $events->myTickets()],
    'conseils' => ['GET|POST', false, fn () => $conseils->index($method)],
    'admin-conseils' => ['GET', true, fn () => $gestionConseils->dashboard()],
    'admin-evenements' => ['GET', true, fn () => $events->admin()],
    'admin' => ['GET', true, fn () => $admin->dashboard()],
    'admin-utilisateurs' => ['GET', true, fn () => $admin->users()],
    'admin-comptes-ajouter' => ['GET|POST', true, fn () => $auth->createAdministrator($method)],
    'admin-alertes-connexion' => ['GET|POST', true, fn () => $auth->loginAlerts($method)],
    'admin-photo-connexion' => ['GET', true, fn () => $auth->loginPhoto()],
    'connexion' => ['GET|POST', false, fn () => $method === 'POST' && array_key_exists('identifiant', $_POST)
        ? $auth->loginAdmin($method) : $auth->account($method, false)],
    'creer-compte' => ['GET|POST', false, fn () => $auth->account($method, true)],
    'connexion-admin' => ['GET|POST', false, fn () => $auth->loginAdmin($method)],
    'connexion-photo' => ['POST', false, fn () => $auth->receiveLoginPhoto()],
    'deconnexion' => ['POST', false, fn () => $auth->logout()],
];

foreach (['admin-conseils-liste' => false, 'admin-conseils-categories' => true] as $key => $isCategory) {
    $routes[$key] = ['GET', true, fn () => $gestionConseils->liste($isCategory)];
    $routes[$key . '-ajouter'] = ['GET|POST', true, fn () => $gestionConseils->formulaire($isCategory, false, $method)];
    $routes[$key . '-modifier'] = ['GET|POST', true, fn () => $gestionConseils->formulaire($isCategory, true, $method)];
    $routes[$key . '-supprimer'] = ['GET|POST', true, fn () => $gestionConseils->supprimer($isCategory, $method)];
}

foreach (['admin-sport-programmes' => false, 'admin-sport-exercices' => true] as $key => $isExercise) {
    $routes[$key] = ['GET', true, fn () => $suiviSportif->liste($isExercise)];
    $routes[$key . '-ajouter'] = ['GET|POST', true, fn () => $suiviSportif->formulaire($isExercise, false, $method)];
    $routes[$key . '-modifier'] = ['GET|POST', true, fn () => $suiviSportif->formulaire($isExercise, true, $method)];
    $routes[$key . '-supprimer'] = ['POST', true, fn () => $suiviSportif->supprimer($isExercise)];
}

foreach (array_keys(NutritionController::EXTRA_SECTIONS) as $section) {
    $routes[$section] ??= ['GET', false, fn () => $nutrition->blankSection($section)];
}

foreach (array_keys(NutritionRepository::collections()) as $collection) {
    $routes[$collection] = ['GET', false, fn () => $nutrition->catalog($collection)];
    $routes[$collection . '-fiche'] = ['GET', false, fn () => $nutrition->detail($collection)];
    $routes['admin-' . $collection] = ['GET', true, fn () => $nutrition->catalog($collection, true)];
    $routes[$collection . '-ajouter'] = ['GET|POST', true, fn () => $admin->form($collection, false, $method)];
    $routes[$collection . '-modifier'] = ['GET|POST', true, fn () => $admin->form($collection, true, $method)];
    $routes[$collection . '-supprimer'] = ['GET|POST', true, fn () => $admin->delete($collection, $method)];
}

if (!isset($routes[$page])) {
    $controller->error(404, 'Page introuvable', 'Cette adresse ne correspond à aucune page de VitaCalc.');
    return;
}

[$verbs, $requiresAdmin, $action] = $routes[$page];
$allowed = explode('|', $verbs);
if (!in_array($method, $allowed, true) && !($method === 'HEAD' && in_array('GET', $allowed, true))) {
    header('Allow: ' . str_replace('GET', 'GET, HEAD', implode(', ', $allowed)));
    $controller->error(405, 'Action indisponible', 'Cette méthode ne convient pas à cette page.');
    return;
}

if ($requiresAdmin && !isAdmin()) {
    redirect('connexion-admin');
}
if (!siteHasAccess() && !in_array($page, ['accueil', 'connexion', 'creer-compte', 'connexion-admin', 'connexion-photo', 'deconnexion'], true)) {
    if ($method === 'GET') {
        $_SESSION['site_return'] = route($page, $_GET);
    }
    redirect('connexion');
}
if ($method === 'POST' && !validCsrf()) {
    $controller->error(403, 'Formulaire expiré', 'Revenez au formulaire et réessayez.', $requiresAdmin);
    return;
}

try {
    $action();
} catch (PDOException $exception) {
    error_log('VitaCalc PDO: ' . $exception->getMessage());
    $detail = 'Vérifiez que MySQL est démarré dans XAMPP. Les bases VitaCalc (dont Mini Shop et Suivi sportif) se créent automatiquement au premier accès ; '
        . 'si le problème persiste, consultez le journal Apache (error.log) et le fichier config/db.local.php.';
    $controller->error(503, 'Base de données indisponible', $detail, $requiresAdmin);
}
