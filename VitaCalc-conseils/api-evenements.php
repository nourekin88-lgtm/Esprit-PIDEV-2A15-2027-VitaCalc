<?php
declare(strict_types=1);

require __DIR__ . '/config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
if (!siteHasAccess()) {
    http_response_code(401);
    echo json_encode(['error' => 'Connectez-vous pour accéder aux événements.'], JSON_UNESCAPED_UNICODE);
    return;
}
try {
    (new VitaCalc\Evenements\ApiController())->handle();
} catch (Throwable $error) {
    error_log('VitaCalc Événements : ' . $error->getMessage());
    http_response_code($error instanceof PDOException ? 503 : 500);
    echo json_encode(['error' => 'Le module Événements est temporairement indisponible.'], JSON_UNESCAPED_UNICODE);
}
