<?php
declare(strict_types=1);

/**
 * Fiche utilisateur complète.
 *
 * VitaCalc répartit ses données dans plusieurs bases MySQL (comptes, profil nutritionnel,
 * événements, boutique). Cette classe relie tout au compte de l'utilisateur :
 *  - le profil nutritionnel (genre, âge, poids, taille, objectif, activité) est recopié dans
 *    `vitacalc_utilisateurs.utilisateurs` (module Utilisateurs), et `ProfilNutritionnel.idUtilisateur` pointe vers le compte ;
 *  - les inscriptions aux événements et les commandes portent l'identifiant de l'utilisateur ;
 *  - l'administration dispose d'un annuaire qui réunit toutes ces informations.
 */
final class UserDirectory
{
    /** Base du module Utilisateurs (comptes et fiches). */
    private static function comptes(): PDO
    {
        require_once __DIR__ . '/utilisateurs/Utilisateur.php';
        return App\Models\Utilisateur::pdo();
    }

    private static function nutrition(): PDO
    {
        $pdo = database();
        ensureColumns($pdo, 'ProfilNutritionnel', ['idUtilisateur' => 'BIGINT UNSIGNED NULL']);
        return $pdo;
    }

    /**
     * Recopie le profil nutritionnel et l'objectif de l'utilisateur dans sa fiche compte
     * et relie le profil au compte. À appeler après chaque modification du profil.
     */
    public static function syncProfile(int $userId): void
    {
        $comptes = self::comptes();
        $statement = $comptes->prepare('SELECT profilNutritionnel FROM utilisateurs WHERE id = ?');
        $statement->execute([$userId]);
        $profileId = $statement->fetchColumn();
        if ($profileId === false || $profileId === null) {
            return;
        }

        $nutrition = self::nutrition();
        $nutrition->prepare('UPDATE ProfilNutritionnel SET idUtilisateur = ? WHERE idProfil = ?')
            ->execute([$userId, (int) $profileId]);
        $statement = $nutrition->prepare(
            'SELECT p.genre, p.age, p.poidsKg, p.tailleCm, c.objectif, c.activite
             FROM ProfilNutritionnel p LEFT JOIN ChoixNutritionnel c ON c.idProfil = p.idProfil
             WHERE p.idProfil = ?'
        );
        $statement->execute([(int) $profileId]);
        $profile = $statement->fetch();
        if (!$profile) {
            return;
        }
        $comptes->prepare(
            'UPDATE utilisateurs SET genre = :genre, age = :age, poidsKg = :poidsKg, tailleCm = :tailleCm,
                    objectif = :objectif, activite = :activite WHERE id = :id'
        )->execute($profile + ['id' => $userId]);
    }

    /** Enregistre la dernière connexion et complète la fiche (comptes créés avant la mise à jour). */
    public static function onLogin(int $userId): void
    {
        self::comptes()->prepare('UPDATE utilisateurs SET derniereConnexion = NOW() WHERE id = ?')->execute([$userId]);
        self::syncProfile($userId);
    }

    /** Sans erreur visible : une panne de synchronisation ne doit jamais empêcher la connexion. */
    public static function safely(callable $action): void
    {
        try {
            $action();
        } catch (Throwable $error) {
            error_log('VitaCalc fiche utilisateur : ' . $error->getMessage());
        }
    }

    /**
     * Annuaire administrateur : comptes clients avec leur profil, leurs commandes et leurs inscriptions,
     * plus les profils nutritionnels qui n'ont pas (encore) de compte.
     *
     * @return array{users: list<array<string, mixed>>, orphans: list<array<string, mixed>>, totals: array<string, int>}
     */
    public static function directory(): array
    {
        $comptes = self::comptes();
        // Reprise des comptes existants : chaque fiche est complétée avant l'affichage.
        $linked = $comptes->query("SELECT id FROM utilisateurs WHERE role = 'CLIENT' AND profilNutritionnel IS NOT NULL")
            ->fetchAll(PDO::FETCH_COLUMN);
        foreach ($linked as $id) {
            self::syncProfile((int) $id);
        }

        $users = $comptes->query(
            "SELECT id, prenom, nom, email, telephone, dateInscription, derniereConnexion, profilNutritionnel,
                    genre, age, poidsKg, tailleCm, objectif, activite
             FROM utilisateurs WHERE role = 'CLIENT' ORDER BY id DESC"
        )->fetchAll();

        $orders = [];
        $registrations = [];
        try {
            require_once __DIR__ . '/mini-shop/MiniShopSchema.php';
            $shop = database('mini_shop');
            MiniShopSchema::ensure($shop);
            foreach ($shop->query(
                "SELECT id_utilisateur, COUNT(DISTINCT reference) AS nb, SUM(montant_total) AS total
                 FROM commande WHERE statut <> 'annulee' AND id_utilisateur > 0 GROUP BY id_utilisateur"
            ) as $row) {
                $orders[(int) $row['id_utilisateur']] = $row;
            }
        } catch (Throwable $error) {
            error_log('VitaCalc annuaire (boutique) : ' . $error->getMessage());
        }
        try {
            $events = database('vitacalc_events');
            ensureColumns($events, 'Inscription', ['idUtilisateur' => 'BIGINT UNSIGNED NULL']);
            foreach ($events->query(
                'SELECT LOWER(email) AS email, COUNT(*) AS nb FROM Inscription GROUP BY LOWER(email)'
            ) as $row) {
                $registrations[$row['email']] = (int) $row['nb'];
            }
        } catch (Throwable $error) {
            error_log('VitaCalc annuaire (événements) : ' . $error->getMessage());
        }

        foreach ($users as &$user) {
            $id = (int) $user['id'];
            $user['commandes'] = (int) ($orders[$id]['nb'] ?? 0);
            $user['totalCommandes'] = (float) ($orders[$id]['total'] ?? 0);
            $user['evenements'] = $registrations[mb_strtolower((string) $user['email'])] ?? 0;
        }
        unset($user);

        $orphans = self::nutrition()->query(
            'SELECT p.idProfil, p.genre, p.age, p.poidsKg, p.tailleCm, c.objectif, c.activite
             FROM ProfilNutritionnel p LEFT JOIN ChoixNutritionnel c ON c.idProfil = p.idProfil
             WHERE p.idUtilisateur IS NULL ORDER BY p.idProfil DESC'
        )->fetchAll();

        return [
            'users' => $users,
            'orphans' => $orphans,
            'totals' => [
                'users' => count($users),
                'withProfile' => count(array_filter($users, static fn (array $u): bool => $u['age'] !== null)),
                'orphans' => count($orphans),
            ],
        ];
    }
}
