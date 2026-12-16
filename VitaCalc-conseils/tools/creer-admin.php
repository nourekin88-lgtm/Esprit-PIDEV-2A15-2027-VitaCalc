<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/admin-accounts.php';

function prompt(string $label): string
{
    fwrite(STDOUT, $label);
    return rtrim((string) fgets(STDIN), "\r\n");
}

$email = trim(prompt('Adresse e-mail administrateur : '));
$password = prompt('Mot de passe (saisie visible dans ce terminal) : ');
$confirmation = prompt('Confirmez le mot de passe : ');

try {
    $errors = (new AdminAccounts())->create($email, $password, $confirmation);
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Compte administrateur enregistré." . PHP_EOL);
