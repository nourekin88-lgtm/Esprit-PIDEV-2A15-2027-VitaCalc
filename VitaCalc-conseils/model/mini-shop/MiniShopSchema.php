<?php
declare(strict_types=1);

/**
 * Met à niveau la base `mini_shop` déjà installée : paniers et commandes rattachés à un utilisateur,
 * livraison (mode, adresse, date prévue) et statut « livrée ». Sans effet quand tout est déjà en place.
 */
require_once __DIR__ . '/Notification.php';

final class MiniShopSchema
{
    private static bool $done = false;

    public static function ensure(PDO $db): void
    {
        if (self::$done) {
            return;
        }
        self::$done = true;

        $db->exec(
            "CREATE TABLE IF NOT EXISTS livraison (
                reference VARCHAR(30) NOT NULL PRIMARY KEY,
                id_utilisateur INT NOT NULL DEFAULT 0,
                mode ENUM('standard','express','relais') NOT NULL DEFAULT 'standard',
                frais DECIMAL(10,2) NOT NULL DEFAULT 0,
                nom_client VARCHAR(140) NOT NULL DEFAULT '',
                telephone VARCHAR(30) NOT NULL DEFAULT '',
                adresse VARCHAR(255) NOT NULL DEFAULT '',
                ville VARCHAR(80) NOT NULL DEFAULT '',
                note VARCHAR(255) NOT NULL DEFAULT '',
                date_commande DATETIME NOT NULL,
                date_livraison_prevue DATETIME NOT NULL,
                statut ENUM('confirmee','annulee','livree') NOT NULL DEFAULT 'confirmee',
                INDEX idx_livraison_utilisateur (id_utilisateur)
            ) ENGINE=InnoDB"
        );
        // Messages « VitaCalc » envoyés au client (confirmation de commande, etc.).
        $db->exec(
            "CREATE TABLE IF NOT EXISTS notification (
                id INT AUTO_INCREMENT PRIMARY KEY,
                id_utilisateur INT NOT NULL,
                expediteur VARCHAR(40) NOT NULL DEFAULT 'VitaCalc',
                titre VARCHAR(120) NOT NULL,
                message TEXT NOT NULL,
                reference VARCHAR(30) NOT NULL DEFAULT '',
                lu TINYINT(1) NOT NULL DEFAULT 0,
                date_creation DATETIME NOT NULL,
                INDEX idx_notification_utilisateur (id_utilisateur, lu)
            ) ENGINE=InnoDB"
        );
        // Confirmation de la commande par la boutique (paiement à la livraison) : 'attente' puis 'confirmee'.
        ensureColumns($db, 'livraison', [
            'confirmation' => "VARCHAR(12) NOT NULL DEFAULT 'attente'",
            'date_confirmation' => 'DATETIME NULL',
        ]);
        ensureColumns($db, 'produit', ['categorie' => "VARCHAR(30) NOT NULL DEFAULT ''"]);
        self::categorise($db);
        ensureColumns($db, 'panier', [
            'id_utilisateur' => 'INT NOT NULL DEFAULT 0',
            'pack' => "VARCHAR(30) NOT NULL DEFAULT ''",          // clé du pack d'où vient la ligne ('' = achat simple)
            'remise_pack' => 'DECIMAL(5,2) NOT NULL DEFAULT 0',   // remise du pack en %
        ]);
        self::addVitamins($db);
        ensureColumns($db, 'commande', [
            'id_utilisateur' => 'INT NOT NULL DEFAULT 0',
            'reference' => 'VARCHAR(30) NULL',
        ]);

        $type = $db->query(
            "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND COLUMN_NAME = 'statut'"
        )->fetchColumn();
        if (is_string($type) && !str_contains($type, 'livree')) {
            $db->exec("ALTER TABLE commande MODIFY statut ENUM('confirmee','annulee','livree') NOT NULL DEFAULT 'confirmee'");
        }

        // Commandes passées avant la mise à jour : chaque ligne devient une commande livrée.
        if ((int) $db->query('SELECT COUNT(*) FROM commande WHERE reference IS NULL')->fetchColumn() > 0) {
            $db->exec("UPDATE commande SET reference = CONCAT('VC-ANC-', id_commande) WHERE reference IS NULL");
            $db->exec(
                "INSERT IGNORE INTO livraison (reference, id_utilisateur, mode, frais, date_commande, date_livraison_prevue, statut)
                 SELECT reference, 0, 'standard', 0, date_commande, DATE_ADD(date_commande, INTERVAL 72 HOUR),
                        IF(statut = 'annulee', 'annulee', 'livree')
                 FROM commande WHERE reference LIKE 'VC-ANC-%'"
            );
        }
    }

    /**
     * Range les produits existants par catégorie et, à la première mise à niveau, ajoute un catalogue complet
     * (protéines, compléments alimentaires, équipements de sport).
     */
    private static function categorise(PDO $db): void
    {
        $uncategorised = $db->query("SELECT id_produit, nom FROM produit WHERE categorie = ''")->fetchAll();
        $total = (int) $db->query('SELECT COUNT(*) FROM produit')->fetchColumn();
        $firstUpgrade = $total === count($uncategorised);
        $update = $db->prepare('UPDATE produit SET categorie = ? WHERE id_produit = ?');
        foreach ($uncategorised as $row) {
            $update->execute([Produit::categoryFor((string) $row['nom']), $row['id_produit']]);
        }
        if (!$firstUpgrade && $total > 0) {
            return;
        }
        $exists = $db->prepare('SELECT COUNT(*) FROM produit WHERE nom = ?');
        $insert = $db->prepare('INSERT INTO produit (nom, description, prix, quantite_stock, categorie) VALUES (?, ?, ?, ?, ?)');
        foreach (self::catalogue() as [$nom, $description, $prix, $stock, $categorie]) {
            $exists->execute([$nom]);
            if ((int) $exists->fetchColumn() === 0) {
                $insert->execute([$nom, $description, $prix, $stock, $categorie]);
            }
        }
    }

    /**
     * Ajoute une seule fois les vitamines vendues à l'unité (chacune a sa propre illustration).
     * Un marqueur évite de les recréer si l'administrateur les supprime ensuite.
     */
    private static function addVitamins(PDO $db): void
    {
        $db->exec("CREATE TABLE IF NOT EXISTS shop_migration (cle VARCHAR(40) NOT NULL PRIMARY KEY) ENGINE=InnoDB");
        $done = $db->prepare('SELECT COUNT(*) FROM shop_migration WHERE cle = ?');
        $done->execute(['vitamines-v1']);
        if ((int) $done->fetchColumn() > 0) {
            return;
        }
        $exists = $db->prepare('SELECT COUNT(*) FROM produit WHERE nom = ?');
        $insert = $db->prepare('INSERT INTO produit (nom, description, prix, quantite_stock, categorie) VALUES (?, ?, ?, ?, ?)');
        foreach (self::vitamins() as [$nom, $description, $prix, $stock]) {
            $exists->execute([$nom]);
            if ((int) $exists->fetchColumn() === 0) {
                $insert->execute([$nom, $description, $prix, $stock, 'complements']);
            }
        }
        $db->prepare('INSERT IGNORE INTO shop_migration (cle) VALUES (?)')->execute(['vitamines-v1']);
    }

    /** @return list<array{0: string, 1: string, 2: float, 3: int}> */
    private static function vitamins(): array
    {
        return [
            ['Vitamine C 1000 mg (60 comprimés)', 'Soutient les défenses naturelles et réduit la fatigue.', 28.0, 60],
            ['Vitamine D3 2000 UI (90 gélules)', 'Contribue au maintien d’os et de muscles normaux.', 34.0, 45],
            ['Vitamine B12 1000 µg (60 comprimés)', 'Participe à la production d’énergie et au bon fonctionnement des nerfs.', 31.0, 40],
            ['Zinc 25 mg (90 comprimés)', 'Contribue à une peau normale et au bon fonctionnement du système immunitaire.', 24.0, 50],
        ];
    }

    /** @return list<array{0: string, 1: string, 2: float, 3: int, 4: string}> */
    private static function catalogue(): array
    {
        return [
            ['Whey Protein Vanille 900 g', 'Protéines de lactosérum, 25 g par dose : idéal après l’entraînement.', 89.0, 40, 'proteines'],
            ['Whey Isolate Chocolat 750 g', 'Isolat très pauvre en sucres et en lipides, digestion facile.', 119.0, 25, 'proteines'],
            ['Caséine Micellaire Vanille 900 g', 'Protéine à digestion lente, parfaite en collation du soir.', 99.0, 18, 'proteines'],
            ['Gainer Masse Chocolat 2 kg', 'Mélange de protéines et de glucides pour accompagner une prise de poids.', 105.0, 15, 'proteines'],
            ['Barres protéinées Noisette (boîte de 12)', '20 g de protéines par barre, pratique en déplacement.', 54.0, 60, 'proteines'],
            ['Créatine Monohydrate 300 g', 'Créatine pure, 100 % monohydrate, pour soutenir l’effort intense.', 59.0, 35, 'complements'],
            ['BCAA 2:1:1 Citron 400 g', 'Acides aminés ramifiés à boire pendant la séance.', 69.0, 22, 'complements'],
            ['Vitamines et minéraux Complexe (90 capsules)', 'Complexe multivitaminé pour compléter une alimentation variée.', 39.0, 50, 'complements'],
            ['Oméga-3 Huile de poisson (120 capsules)', 'Source d’EPA et de DHA, en capsules faciles à avaler.', 45.0, 40, 'complements'],
            ['Magnésium Marin (60 gélules)', 'Magnésium d’origine marine, pour le tonus musculaire et la détente.', 32.0, 45, 'complements'],
            ['Collagène Marin (poudre 250 g)', 'Collagène hydrolysé à diluer dans une boisson, sans sucres ajoutés.', 79.0, 20, 'complements'],
            ['Haltères réglables 2 × 10 kg', 'Paire d’haltères à disques amovibles pour la maison.', 129.0, 12, 'equipements'],
            ['Tapis de yoga antidérapant 6 mm', 'Tapis confortable pour yoga, pilates et étirements.', 49.0, 30, 'equipements'],
            ['Corde à sauter lestée', 'Poignées ergonomiques, longueur réglable : cardio à emporter partout.', 19.0, 55, 'equipements'],
            ['Bandes élastiques de résistance (lot de 3)', 'Trois niveaux de résistance pour tout le corps.', 29.0, 40, 'equipements'],
            ['Montre connectée sport', 'Pas, fréquence cardiaque et sommeil suivis jour et nuit.', 159.0, 14, 'equipements'],
            ['Sac de sport 35 L', 'Sac robuste avec compartiment chaussures.', 59.0, 28, 'equipements'],
            ['Bouteille isotherme 750 ml', 'Garde l’eau fraîche pendant des heures.', 25.0, 70, 'equipements'],
            ['Shaker 700 ml avec grille', 'Pour des shakes sans grumeaux, couvercle étanche.', 15.0, 80, 'equipements'],
        ];
    }
}
