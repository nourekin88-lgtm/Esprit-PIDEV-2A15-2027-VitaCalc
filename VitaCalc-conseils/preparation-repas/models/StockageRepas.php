<?php
declare(strict_types=1);

namespace App\Models;

use PDO;
use RuntimeException;
use Throwable;

final class StockageRepas
{
    // Les parents précèdent les tables qui les référencent.
    private const KEYS = [
        'compteurs' => ['entite'],
        'ingredients' => ['id'],
        'recettes' => ['id'],
        'recette_ingredients' => ['idRecette', 'idIngredient', 'position'],
        'favoris' => ['idUtilisateur', 'idRecette'],
        'avis' => ['idUtilisateur', 'idRecette'],
    ];

    private const FIELDS = [
        'compteurs' => ['prochainId'],
        'ingredients' => ['nom', 'image'],
        'recettes' => ['nom', 'description', 'instructions', 'tempsPreparation', 'nombrePortions', 'moment', 'image'],
        'recette_ingredients' => ['quantite', 'unite'],
        'favoris' => [],
        'avis' => ['note', 'commentaire', 'date'],
    ];

    /**
     * Les comptes ne sont plus dans cette base : le module Utilisateurs reprend l'ancienne table `utilisateurs`
     * (et retire les clés étrangères qui y menaient) avant tout accès aux favoris et aux avis.
     */
    public static function ensureSchema(PDO $db): void
    {
        Utilisateur::pdo();
    }

    public function __construct(private PDO $db)
    {
        self::ensureSchema($db);
        if ((int) $db->query("SELECT GET_LOCK(CONCAT(DATABASE(), '.stockage'), 10)")->fetchColumn() !== 1) {
            throw new RuntimeException('Impossible de verrouiller la base de préparation des repas.');
        }
    }

    public function read(): ?array
    {
        $this->db->beginTransaction();
        try {
            $store = ['next' => []];
            foreach (self::KEYS as $table => $keys) {
                $order = $table === 'recette_ingredients' ? 'idRecette, position, idIngredient' : implode(', ', $keys);
                $columns = implode('`, `', array_merge($keys, self::FIELDS[$table]));
                $rows = $this->db->query("SELECT `$columns` FROM `$table` ORDER BY $order")->fetchAll();
                if ($table === 'compteurs') {
                    $store['next'] = array_column($rows, 'prochainId', 'entite');
                    continue;
                }
                $store[$table] = $rows;
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }

        if ($store['next'] === []) {
            if (array_filter($store) !== []) {
                throw new RuntimeException('Les compteurs de la base repas sont manquants.');
            }
            return null;
        }
        foreach (['ingredient' => 'ingredients', 'recette' => 'recettes'] as $entity => $table) {
            // Les ajouts dans phpMyAdmin peuvent avoir attribué un identifiant plus récent.
            $lastId = $store[$table] === [] ? 0 : (int) end($store[$table])['id'];
            $store['next'][$entity] = max($store['next'][$entity] ?? 1, $lastId + 1);
        }

        return $store;
    }

    public function write(array $before, array $after): void
    {
        $before = self::indexedRows($before);
        $after = self::indexedRows($after);
        $this->db->beginTransaction();
        try {
            foreach (array_reverse(self::KEYS, true) as $table => $keys) {
                $removed = array_diff_key($before[$table], $after[$table]);
                if ($removed === []) {
                    continue;
                }
                $where = self::assignments($keys, ' AND ');
                $delete = $this->db->prepare("DELETE FROM `$table` WHERE $where");
                foreach ($removed as $row) {
                    $delete->execute(array_intersect_key($row, array_flip($keys)));
                }
            }
            foreach (self::KEYS as $table => $keys) {
                foreach ($after[$table] as $id => $row) {
                    $previous = $before[$table][$id] ?? null;
                    if ($previous === null) {
                        $columns = implode('`, `', array_keys($row));
                        $parameters = ':' . implode(', :', array_keys($row));
                        $this->db->prepare("INSERT INTO `$table` (`$columns`) VALUES ($parameters)")->execute($row);
                        continue;
                    }
                    $changes = array_diff_assoc($row, $previous);
                    if ($changes !== []) {
                        $where = self::assignments($keys, ' AND ');
                        $set = self::assignments(array_keys($changes), ', ');
                        $this->db->prepare("UPDATE `$table` SET $set WHERE $where")
                            ->execute($changes + array_intersect_key($row, array_flip($keys)));
                    }
                }
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    private static function indexedRows(array $store): array
    {
        $store['compteurs'] = [];
        foreach ($store['next'] ?? [] as $entity => $nextId) {
            $store['compteurs'][] = ['entite' => $entity, 'prochainId' => $nextId];
        }

        $tables = [];
        $positions = [];
        foreach (self::KEYS as $table => $keys) {
            $tables[$table] = [];
            $columns = array_flip(array_merge($keys, self::FIELDS[$table]));
            foreach ($store[$table] ?? [] as $row) {
                if ($table === 'recette_ingredients') {
                    $recipeId = $row['idRecette'];
                    $positions[$recipeId] = ($positions[$recipeId] ?? 0) + 1;
                    $row['position'] ??= $positions[$recipeId];
                }
                $id = implode(':', array_map(static fn (string $key) => $row[$key], $keys));
                if (isset($tables[$table][$id])) {
                    throw new RuntimeException("Données en double dans la table $table.");
                }
                $tables[$table][$id] = array_intersect_key($row, $columns);
            }
        }

        return $tables;
    }

    private static function assignments(array $columns, string $separator): string
    {
        return implode($separator, array_map(static fn (string $column) => "`$column` = :$column", $columns));
    }
}
