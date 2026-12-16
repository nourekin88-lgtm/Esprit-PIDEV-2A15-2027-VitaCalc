<?php
declare(strict_types=1);

namespace App\Models;

use PDO;
use RuntimeException;
use Throwable;

require_once __DIR__ . '/roles.php';
require_once dirname(__DIR__) . '/Model.php';

/**
 * Module Utilisateurs : comptes CLIENT et ADMIN, mot de passe haché.
 * Les données vivent dans leur propre base (`vitacalc_utilisateurs`), séparée des recettes, des favoris et des avis,
 * qui ne gardent que l'identifiant de l'utilisateur.
 */
class Utilisateur
{
    /** Hash factice : évite de révéler si l'e-mail existe (temps de réponse identique). */
    private const DUMMY_HASH = '$2y$10$FBpOVvYYajeZcrpkEYi2PudQKRyK8QEbZA4SYRbpvQBCexy0SjJnO';

    /** Ancienne base : les comptes y étaient mélangés aux données de préparation des repas. */
    private const ANCIENNE_BASE = 'vitacalc_repas';

    /** Colonnes de la fiche (hors identifiant). */
    private const COLONNES = ['nom', 'prenom', 'email', 'telephone', 'role', 'motDePasseHash', 'dateInscription', 'profilNutritionnel',
        'genre', 'age', 'poidsKg', 'tailleCm', 'objectif', 'activite', 'derniereConnexion'];

    private static ?PDO $pdo = null;

    /** Connexion à la base des utilisateurs ; crée le schéma et reprend les anciens comptes au premier appel. */
    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }
        $pdo = \database(USERS_DB_NAME);
        self::installer($pdo);
        return self::$pdo = $pdo;
    }

    private static function installer(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS utilisateurs (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                nom VARCHAR(60) NOT NULL, prenom VARCHAR(60) NOT NULL,
                email VARCHAR(254) COLLATE utf8mb4_bin NOT NULL UNIQUE,
                telephone VARCHAR(20) NOT NULL DEFAULT '', role VARCHAR(20) NOT NULL,
                motDePasseHash VARCHAR(255) NOT NULL, dateInscription DATE NOT NULL,
                profilNutritionnel BIGINT UNSIGNED NULL,
                genre VARCHAR(24) NULL, age TINYINT UNSIGNED NULL, poidsKg DECIMAL(4,1) NULL, tailleCm DECIMAL(4,1) NULL,
                objectif VARCHAR(12) NULL, activite VARCHAR(12) NULL, derniereConnexion DATETIME NULL,
                INDEX idx_utilisateurs_role (role)
            ) ENGINE=InnoDB"
        );
        \ensureColumns($pdo, 'utilisateurs', [
            'genre' => 'VARCHAR(24) NULL', 'age' => 'TINYINT UNSIGNED NULL', 'poidsKg' => 'DECIMAL(4,1) NULL',
            'tailleCm' => 'DECIMAL(4,1) NULL', 'objectif' => 'VARCHAR(12) NULL', 'activite' => 'VARCHAR(12) NULL',
            'derniereConnexion' => 'DATETIME NULL',
        ]);
        self::reprendreAncienneBase($pdo);
    }

    /**
     * Reprise unique des comptes qui se trouvaient dans `vitacalc_repas.utilisateurs` (mêmes identifiants, donc les
     * favoris et les avis restent valides). Une fois les comptes copiés dans `vitacalc_utilisateurs`, les clés étrangères
     * vers cette table sont retirées et la table est supprimée de la base des repas : celle-ci ne contient plus
     * aucune table d'utilisateurs, ni `utilisateurs`, ni `utilisateurs_archive` (créée par une version précédente).
     */
    private static function reprendreAncienneBase(PDO $pdo): void
    {
        $source = self::ANCIENNE_BASE;
        $tables = static function () use ($pdo, $source): array {
            $s = $pdo->prepare('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME IN (?, ?)');
            $s->execute([$source, 'utilisateurs', 'utilisateurs_archive']);
            return $s->fetchAll(PDO::FETCH_COLUMN);
        };
        if ($tables() === []) {
            return;
        }
        $pdo->query("SELECT GET_LOCK('vitacalc_utilisateurs.reprise', 15)")->fetchColumn();
        try {
            $presentes = $tables();
            if (in_array('utilisateurs', $presentes, true)) {
                $s = $pdo->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
                $s->execute([$source, 'utilisateurs']);
                $colonnes = array_values(array_intersect($s->fetchAll(PDO::FETCH_COLUMN), array_merge(['id'], self::COLONNES)));
                if (in_array('id', $colonnes, true) && in_array('email', $colonnes, true)) {
                    $liste = '`' . implode('`, `', $colonnes) . '`';
                    $pdo->exec("INSERT IGNORE INTO `utilisateurs` ($liste) SELECT $liste FROM `$source`.`utilisateurs`");
                    if (self::tousRepris($pdo, $source, 'utilisateurs') === false) {
                        return; // doublons d'e-mail ou erreur : on garde l'ancienne table intacte
                    }
                }
                $fk = $pdo->prepare(
                    'SELECT TABLE_NAME, CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                     WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME = ?'
                );
                $fk->execute([$source, $source, 'utilisateurs']);
                foreach ($fk->fetchAll() as $row) {
                    $pdo->exec("ALTER TABLE `$source`.`{$row['TABLE_NAME']}` DROP FOREIGN KEY `{$row['CONSTRAINT_NAME']}`");
                }
                $pdo->exec("DROP TABLE `$source`.`utilisateurs`");
            }
            // Ancienne archive (version précédente) : supprimée seulement si tous ses comptes sont bien dans le module Utilisateurs.
            if (in_array('utilisateurs_archive', $presentes, true) && self::tousRepris($pdo, $source, 'utilisateurs_archive') !== false) {
                $pdo->exec("DROP TABLE `$source`.`utilisateurs_archive`");
            }
        } catch (Throwable $erreur) {
            error_log('VitaCalc reprise des utilisateurs : ' . $erreur->getMessage());
        } finally {
            $pdo->query("SELECT RELEASE_LOCK('vitacalc_utilisateurs.reprise')")->fetchColumn();
        }
    }

    /** Vrai si chaque compte de `$source`.`$table` existe (même identifiant) dans la base des utilisateurs. */
    private static function tousRepris(PDO $pdo, string $source, string $table): bool
    {
        $total = (int) $pdo->query("SELECT COUNT(*) FROM `$source`.`$table`")->fetchColumn();
        $repris = (int) $pdo->query("SELECT COUNT(*) FROM `utilisateurs` u WHERE EXISTS (SELECT 1 FROM `$source`.`$table` o WHERE o.id = u.id)")->fetchColumn();
        return $repris >= $total;
    }

    /** Importe les comptes d'une ancienne sauvegarde (fichier JSON de la première version) si la base est vide. */
    public static function importerAncienFichier(array $comptes): void
    {
        $pdo = self::pdo();
        if ($comptes === [] || (int) $pdo->query('SELECT COUNT(*) FROM utilisateurs')->fetchColumn() > 0) {
            return;
        }
        $colonnes = array_merge(['id'], self::COLONNES);
        $liste = '`' . implode('`, `', $colonnes) . '`';
        $insert = $pdo->prepare("INSERT IGNORE INTO utilisateurs ($liste) VALUES (:" . implode(', :', $colonnes) . ')');
        foreach ($comptes as $compte) {
            $ligne = [];
            foreach ($colonnes as $colonne) {
                $ligne[$colonne] = $compte[$colonne] ?? ($colonne === 'telephone' ? '' : null);
            }
            $insert->execute($ligne);
        }
    }

    /** Normalise les types d'une ligne SQL. */
    private static function ligne(array|false $row): ?array
    {
        if ($row === false) {
            return null;
        }
        $row['id'] = (int) $row['id'];
        $row['profilNutritionnel'] = $row['profilNutritionnel'] === null ? null : (int) $row['profilNutritionnel'];
        return $row;
    }

    public static function all(): array
    {
        return array_map(static fn (array $r): array => self::ligne($r), self::pdo()->query('SELECT * FROM utilisateurs ORDER BY id')->fetchAll());
    }

    public static function administrator(): array
    {
        $pdo = self::pdo();
        $s = $pdo->prepare('SELECT * FROM utilisateurs WHERE role = ? ORDER BY id LIMIT 1');
        $s->execute([ROLE_ADMIN]);
        if ($account = self::ligne($s->fetch())) {
            return $account;
        }
        $pdo->prepare(
            'INSERT INTO utilisateurs (nom, prenom, email, telephone, role, motDePasseHash, dateInscription) VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute(['VitaCalc', 'Admin', 'administration@vitacalc.local', '', ROLE_ADMIN,
            password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), date('Y-m-d')]);
        return self::find((int) $pdo->lastInsertId());
    }

    public static function find(int $id): ?array
    {
        $s = self::pdo()->prepare('SELECT * FROM utilisateurs WHERE id = ?');
        $s->execute([$id]);
        return self::ligne($s->fetch());
    }

    /** Fiches de plusieurs utilisateurs, indexées par identifiant. */
    public static function findMany(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            return [];
        }
        $s = self::pdo()->prepare('SELECT * FROM utilisateurs WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
        $s->execute($ids);
        $out = [];
        foreach ($s->fetchAll() as $row) {
            $out[(int) $row['id']] = self::ligne($row);
        }
        return $out;
    }

    public static function findByEmail(string $email): ?array
    {
        $s = self::pdo()->prepare('SELECT * FROM utilisateurs WHERE email = ?');
        $s->execute([mb_strtolower(trim($email))]);
        return self::ligne($s->fetch());
    }

    public static function countByRole(string $role): int
    {
        $s = self::pdo()->prepare('SELECT COUNT(*) FROM utilisateurs WHERE role = ?');
        $s->execute([$role]);
        return (int) $s->fetchColumn();
    }

    /** Retourne l'utilisateur si l'e-mail et le mot de passe sont corrects, sinon null. */
    public static function authenticate(string $email, string $password): ?array
    {
        $user = self::findByEmail($email);
        $ok   = password_verify($password, $user['motDePasseHash'] ?? self::DUMMY_HASH);
        return ($user && $ok) ? $user : null;
    }

    /** Données stockées en session (jamais le hash). */
    public static function sessionData(array $u): array
    {
        return ['id' => $u['id'], 'nom' => $u['nom'], 'prenom' => $u['prenom'], 'email' => $u['email'], 'role' => $u['role']];
    }

    public static function saveNutritionProfile(int $clientId, int $profileId): void
    {
        self::pdo()->prepare('UPDATE utilisateurs SET profilNutritionnel = ? WHERE id = ? AND role = ?')
            ->execute([$profileId, $clientId, ROLE_CLIENT]);
    }

    /** Inscription : le rôle est toujours CLIENT (jamais choisi par le formulaire). */
    public static function register(array $d, ?int $profileId = null): array
    {
        $pdo = self::pdo();
        $pdo->prepare(
            'INSERT INTO utilisateurs (nom, prenom, email, telephone, role, motDePasseHash, dateInscription, profilNutritionnel)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            trim($d['nom']), trim($d['prenom']), mb_strtolower(trim($d['email'])), trim($d['telephone'] ?? ''), ROLE_CLIENT,
            password_hash($d['motDePasse'], PASSWORD_DEFAULT), date('Y-m-d'), $profileId,
        ]);
        $user = self::find((int) $pdo->lastInsertId());
        if ($user === null) {
            throw new RuntimeException('Le compte n’a pas pu être créé.');
        }
        return $user;
    }

    public static function validateRegistration(array $d): array
    {
        $errors = [];
        self::validateIdentity($d, $errors);

        $email = trim($d['email'] ?? '');
        if ($email === '') {
            $errors['email'] = "L'adresse e-mail est obligatoire.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Cette adresse e-mail n'est pas valide.";
        } elseif (self::findByEmail($email)) {
            $errors['email'] = 'Un compte existe déjà avec cet e-mail. Connectez-vous.';
        }

        $pwd = (string) ($d['motDePasse'] ?? '');
        if (($msg = self::passwordError($pwd)) !== null) {
            $errors['motDePasse'] = $msg;
        }
        if ($pwd !== (string) ($d['confirmation'] ?? '')) {
            $errors['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
        }
        return $errors;
    }

    public static function validateProfile(int $id, array $d): array
    {
        $errors = [];
        self::validateIdentity($d, $errors);

        $new = (string) ($d['nouveauMotDePasse'] ?? '');
        if ($new !== '') {
            $user = self::find($id);
            if (!$user || !password_verify((string) ($d['motDePasseActuel'] ?? ''), $user['motDePasseHash'])) {
                $errors['motDePasseActuel'] = 'Le mot de passe actuel est incorrect.';
            }
            if (($msg = self::passwordError($new)) !== null) {
                $errors['nouveauMotDePasse'] = $msg;
            }
            if ($new !== (string) ($d['confirmation'] ?? '')) {
                $errors['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
            }
        }
        return $errors;
    }

    public static function updateProfile(int $id, array $d): ?array
    {
        $champs = ['nom' => trim($d['nom']), 'prenom' => trim($d['prenom']), 'telephone' => trim($d['telephone'] ?? '')];
        if (($d['nouveauMotDePasse'] ?? '') !== '') {
            $champs['motDePasseHash'] = password_hash($d['nouveauMotDePasse'], PASSWORD_DEFAULT);
        }
        $set = implode(', ', array_map(static fn (string $c): string => "`$c` = :$c", array_keys($champs)));
        self::pdo()->prepare("UPDATE utilisateurs SET $set WHERE id = :id")->execute($champs + ['id' => $id]);
        return self::find($id);
    }

    private static function validateIdentity(array $d, array &$errors): void
    {
        foreach (['prenom' => 'Le prénom', 'nom' => 'Le nom'] as $field => $label) {
            $v = trim($d[$field] ?? '');
            if ($v === '') {
                $errors[$field] = $label . ' est obligatoire.';
            } elseif (mb_strlen($v) > 60) {
                $errors[$field] = $label . ' ne doit pas dépasser 60 caractères.';
            }
        }
        $tel = trim($d['telephone'] ?? '');
        if ($tel !== '' && !preg_match('/^[0-9+\s().-]{8,20}$/', $tel)) {
            $errors['telephone'] = 'Numéro invalide (8 chiffres minimum, ex : 20 123 456).';
        }
    }

    private static function passwordError(string $pwd): ?string
    {
        if (strlen($pwd) > 72 || str_contains($pwd, "\0")) {
            return 'Le mot de passe est trop long ou contient un caractère incompatible.';
        }
        if (mb_strlen($pwd) < 8) {
            return 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if (!preg_match('/\p{Lu}/u', $pwd) || !preg_match('/[\p{P}\p{S}]/u', $pwd)) {
            return 'Ajoutez au moins une lettre majuscule et un symbole.';
        }
        return null;
    }
}
