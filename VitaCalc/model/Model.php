<?php
declare(strict_types=1);

/**
 * Ouvre la connexion PDO d'une base VitaCalc.
 * Si la base n'existe pas encore (erreur MySQL 1049), son script SQL est exécuté
 * automatiquement une seule fois, puis la connexion est rétablie.
 */
function database(?string $schema = null): PDO
{
    $config = require __DIR__ . '/../config/Conf.php';
    $schema ??= $config['name'];
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $dsn = static fn (?string $name): string => "mysql:host={$config['host']};port={$config['port']};"
        . ($name === null ? '' : "dbname={$name};") . 'charset=utf8mb4';

    try {
        return new PDO($dsn($schema), $config['user'], $config['password'], $options);
    } catch (PDOException $error) {
        $file = databaseInstallFile($schema);
        if ((int) ($error->errorInfo[1] ?? 0) !== 1049 || $file === null) {
            throw $error;
        }
        $server = new PDO($dsn(null), $config['user'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => true,
        ]);
        $server->exec((string) file_get_contents($file));
        $server = null;
        return new PDO($dsn($schema), $config['user'], $config['password'], $options);
    }
}

/** Script SQL qui crée la base demandée, ou null si elle n'est pas gérée par VitaCalc. */
function databaseInstallFile(string $schema): ?string
{
    $root = dirname(__DIR__);
    $files = [
        'vitacalc_nutrition' => $root . '/VitaCalc.sql',
        'vitacalc_utilisateurs' => $root . '/config/utilisateurs.sql',
        'vitacalc_repas' => $root . '/config/repas.sql',
        'vitacalc_events' => $root . '/config/evenements.sql',
        'vitacalc_conseils' => $root . '/config/conseils.sql',
        'mini_shop' => $root . '/config/mini-shop.sql',
        'yasmine_db' => $root . '/config/suivi-sportif.sql',
    ];
    $file = $files[$schema] ?? null;
    return $file !== null && is_file($file) ? $file : null;
}

/**
 * Ajoute à une table existante les colonnes manquantes (mise à jour automatique des bases déjà installées).
 * $columns : ['nomColonne' => 'DEFINITION SQL']. Sans effet si la table n'existe pas encore.
 */
function ensureColumns(PDO $pdo, string $table, array $columns): void
{
    $statement = $pdo->prepare(
        'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $statement->execute([$table]);
    $existing = array_map('strtolower', $statement->fetchAll(PDO::FETCH_COLUMN));
    if ($existing === []) {
        return;
    }
    foreach ($columns as $name => $definition) {
        if (in_array(strtolower($name), $existing, true)) {
            continue;
        }
        try {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$name` $definition");
        } catch (PDOException $error) {
            // 1060 : colonne déjà ajoutée par une requête simultanée.
            if ((int) ($error->errorInfo[1] ?? 0) !== 1060) {
                throw $error;
            }
        }
    }
}
