<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
require_once __DIR__ . '/session.php';
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../model/Model.php';
require_once __DIR__ . '/../model/ModelNutrition.php';
require_once __DIR__ . '/../model/ModelProfil.php';
require_once __DIR__ . '/../model/NutritionPlan.php';
require_once __DIR__ . '/../model/ModelPlanNutrition.php';
require_once __DIR__ . '/../model/MenuPlanner.php';
require_once __DIR__ . '/../model/UserDirectory.php';
require_once __DIR__ . '/../model/Showcase.php';
require_once __DIR__ . '/../controller/Controller.php';
require_once __DIR__ . '/../controller/controllerNutrition.php';
require_once __DIR__ . '/../controller/controllerAdmin.php';
require_once __DIR__ . '/../controller/controllerConnexion.php';
require_once __DIR__ . '/../controller/controllerProfil.php';
require_once __DIR__ . '/../controller/controllerCompte.php';
require_once __DIR__ . '/../controller/controllerConseils.php';
require_once __DIR__ . '/../controller/controllerMiniShop.php';
require_once __DIR__ . '/../controller/controllerSuiviSportif.php';
require_once __DIR__ . '/../controller/controllerGestionConseils.php';
require_once __DIR__ . '/evenements.php';
