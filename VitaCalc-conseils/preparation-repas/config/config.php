<?php
/**
 * Configuration générale de VitaCalc (Module Meal Prep).
 * La base repas s’initialise à partir des données existantes ou du catalogue fourni.
 */

define('APP_NAME', 'VitaCalc');
define('BASE_PATH', dirname(__DIR__));

// Stockage
define('REPAS_DB_NAME', 'vitacalc_repas');
define('DATA_FILE', BASE_PATH . '/data/vitacalc.local.php');
define('DATA_SEED', BASE_PATH . '/data/catalogue.json');
define('UPLOAD_DIR', BASE_PATH . '/assets/uploads');
define('UPLOAD_MAX_BYTES', 3 * 1024 * 1024); // 3 Mo

// Les comptes appartiennent au module Utilisateurs (base vitacalc_utilisateurs), pas à la préparation des repas.
// Rôles ROLE_CLIENT / ROLE_ADMIN et classe App\Models\Utilisateur : model/utilisateurs/.
require_once dirname(BASE_PATH) . '/model/utilisateurs/Utilisateur.php';

