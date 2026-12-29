<?php
declare(strict_types=1);

/** Constantes du module Utilisateurs, partagées par tous les modules. */
if (!defined('USERS_DB_NAME')) {
    define('USERS_DB_NAME', 'vitacalc_utilisateurs');
}
if (!defined('ROLE_CLIENT')) {
    define('ROLE_CLIENT', 'CLIENT');
    define('ROLE_ADMIN', 'ADMIN');
}
