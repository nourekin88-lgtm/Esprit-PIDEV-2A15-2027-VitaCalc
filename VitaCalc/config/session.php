<?php
declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
session_name('vitacalc_nutrition');
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_cache_limiter('');
session_start();

function siteHasAccess(): bool
{
    return ($_SESSION['nutrition_admin'] ?? false) === true || siteClientId() !== null;
}

function siteClientId(): ?int
{
    $client = $_SESSION['meal_user'] ?? null;
    return ($client['role'] ?? null) === 'CLIENT' && is_int($client['id'] ?? null) ? $client['id'] : null;
}

function closeSiteSession(): void
{
    unset($_SESSION['nutrition_admin'], $_SESSION['nutrition_profile_id'], $_SESSION['nutrition_csrf'],
        $_SESSION['meal_user'], $_SESSION['meal_csrf'], $_SESSION['meal_intended'], $_SESSION['site_return'],
        $_SESSION['login_photo'], $_SESSION['conseils_questionnaire'], $_SESSION['conseils_erreur']);
    session_regenerate_id(true);
}
