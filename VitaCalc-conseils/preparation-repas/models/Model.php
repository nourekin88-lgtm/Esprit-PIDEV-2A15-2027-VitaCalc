<?php
declare(strict_types=1);

namespace App\Models;

use RuntimeException;

abstract class Model
{
    private const DATA_HEADER = "<?php exit; ?>\n";
    private static ?array $store = null;
    private static ?StockageRepas $stockage = null;
    private static bool $grouped = false;

    protected static function load(): array
    {
        if (self::$store !== null) {
            return self::$store;
        }
        require_once dirname(BASE_PATH) . '/model/Model.php';
        require_once __DIR__ . '/StockageRepas.php';
        $stockage = new StockageRepas(\database(REPAS_DB_NAME));
        $data = $stockage->read();
        if ($data === null) {
            // Empêcher une dernière écriture de l'ancienne version pendant l'import.
            $lock = fopen(DATA_FILE . '.lock', 'c');
            if ($lock === false) {
                throw new RuntimeException('Impossible d’ouvrir le verrou des anciennes données repas.');
            }
            try {
                if (!flock($lock, LOCK_EX)) {
                    throw new RuntimeException('Impossible de verrouiller les anciennes données repas.');
                }
                $data = self::readLegacy();
                // Les comptes de l'ancien fichier rejoignent le module Utilisateurs (leur propre base).
                Utilisateur::importerAncienFichier($data['utilisateurs'] ?? []);
                self::migrate($data);
                $stockage->write([], $data);
                $data = $stockage->read();
            } finally {
                fclose($lock);
            }
        } else {
            $previous = $data;
            if (self::migrate($data)) {
                $stockage->write($previous, $data);
            }
        }
        self::$stockage = $stockage;
        return self::$store = $data;
    }

    private static function readLegacy(): array
    {
        $installed = is_file(DATA_FILE);
        $legacyFile = BASE_PATH . '/data/vitacalc.json';
        $original = is_file($legacyFile) ? $legacyFile : DATA_SEED;
        $contents = file_get_contents($installed ? DATA_FILE : $original);
        if ($contents === false || ($installed && !str_starts_with($contents, self::DATA_HEADER))) {
            throw new RuntimeException('Fichier de données repas illisible.');
        }
        $data = json_decode($installed ? substr($contents, strlen(self::DATA_HEADER)) : $contents, true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($data) || !isset($data['next'], $data['utilisateurs'], $data['ingredients'], $data['recettes'], $data['recette_ingredients'], $data['favoris'])) {
            throw new RuntimeException('Structure de données repas invalide.');
        }

        return $data;
    }

    private static function migrate(array &$data): bool
    {
        $changed = false;
        if (!isset($data['avis']) || !is_array($data['avis'])) {
            $data['avis'] = [];
            $changed = true;
        }
        foreach ($data['recettes'] as $key => $recipe) {
            if (!isset(Recette::MOMENTS[$recipe['moment'] ?? ''])) {
                $data['recettes'][$key]['moment'] = Recette::guessMoment((string) ($recipe['nom'] ?? ''));
                $changed = true;
            }
        }
        return $changed;
    }

    protected static function save(array $store): void
    {
        if (!self::$grouped) {
            self::$stockage->write(self::$store, $store);
        }
        self::$store = $store;
    }

    /** Enregistre une recette et ses ingrédients dans la même transaction. */
    protected static function groupChanges(callable $change): mixed
    {
        $previous = self::load();
        self::$grouped = true;
        try {
            $result = $change();
            self::$stockage->write($previous, self::$store);
            return $result;
        } catch (\Throwable $error) {
            self::$store = $previous;
            throw $error;
        } finally {
            self::$grouped = false;
        }
    }
}

