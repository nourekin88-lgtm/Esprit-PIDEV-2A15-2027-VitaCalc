<?php
declare(strict_types=1);

namespace VitaCalc\Evenements;

final class Database
{
    public static function getInstance(): \PDO
    {
        static $connection;
        if ($connection === null) {
            $connection = \database('vitacalc_events');
            self::migrate($connection);
        }
        return $connection;
    }

    /**
     * Met à jour automatiquement les bases déjà installées :
     *  - Inscription : idUtilisateur, codeBillet, statutPresence, heureCheckin   (check-in QR code)
     *  - Evenement   : annule, motifAnnulation, dateAnnulation                   (statut + annulation)
     *  - ListeAttente: idUtilisateur
     *  - tables Avis et Annulation                                               (avis et notes, historique)
     * Une seule requête de contrôle quand tout est déjà en place.
     */
    private static function migrate(\PDO $db): void
    {
        $ready = (int) $db->query(
            "SELECT COUNT(*) FROM (
                SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                    AND ((TABLE_NAME = 'Inscription' AND COLUMN_NAME IN ('codeBillet', 'statutPresence', 'heureCheckin', 'idUtilisateur'))
                      OR (TABLE_NAME = 'Evenement' AND COLUMN_NAME IN ('annule', 'motifAnnulation', 'dateAnnulation'))
                      OR (TABLE_NAME = 'ListeAttente' AND COLUMN_NAME = 'idUtilisateur'))
                UNION ALL
                SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('Avis', 'Annulation', 'Utilisateur', 'Favori')
            ) AS t"
        )->fetchColumn();
        if ($ready === 12) {
            return;
        }

        // Favoris : tables créées automatiquement si elles manquent (évite « temporairement indisponible »).
        $db->exec(
            'CREATE TABLE IF NOT EXISTS Utilisateur (
                id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
                token        CHAR(32)     NOT NULL,
                dateCreation DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_utilisateur_token (token)
            ) ENGINE=InnoDB'
        );
        $db->exec(
            'CREATE TABLE IF NOT EXISTS Favori (
                id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
                idUtilisateur INT UNSIGNED NOT NULL,
                idEvenement   INT UNSIGNED NOT NULL,
                dateAjout     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_favori (idUtilisateur, idEvenement),
                INDEX idx_favori_evenement (idEvenement),
                CONSTRAINT fk_favori_utilisateur FOREIGN KEY (idUtilisateur)
                    REFERENCES Utilisateur (id) ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_favori_evenement FOREIGN KEY (idEvenement)
                    REFERENCES Evenement (id) ON UPDATE CASCADE ON DELETE CASCADE
            ) ENGINE=InnoDB'
        );

        \ensureColumns($db, 'Inscription', [
            'idUtilisateur'  => 'BIGINT UNSIGNED NULL',
            'codeBillet'     => 'VARCHAR(16) NULL',
            'statutPresence' => "VARCHAR(12) NOT NULL DEFAULT 'inscrit'",
            'heureCheckin'   => 'DATETIME NULL',
        ]);
        \ensureColumns($db, 'Evenement', [
            'annule'          => 'TINYINT(1) NOT NULL DEFAULT 0',
            'motifAnnulation' => 'VARCHAR(255) NULL',
            'dateAnnulation'  => 'DATETIME NULL',
        ]);
        \ensureColumns($db, 'ListeAttente', ['idUtilisateur' => 'BIGINT UNSIGNED NULL']);

        $db->exec(
            'CREATE TABLE IF NOT EXISTS Avis (
                id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
                idEvenement   INT UNSIGNED     NOT NULL,
                idUtilisateur BIGINT UNSIGNED  NOT NULL,
                auteur        VARCHAR(120)     NOT NULL,
                note          TINYINT UNSIGNED NOT NULL,
                commentaire   VARCHAR(600)     NOT NULL DEFAULT \'\',
                dateAvis      DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_avis (idEvenement, idUtilisateur),
                CONSTRAINT chk_avis_note CHECK (note BETWEEN 1 AND 5),
                CONSTRAINT fk_avis_evenement FOREIGN KEY (idEvenement)
                    REFERENCES Evenement (id) ON UPDATE CASCADE ON DELETE CASCADE
            ) ENGINE=InnoDB'
        );
        $db->exec(
            'CREATE TABLE IF NOT EXISTS Annulation (
                id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
                idEvenement      INT UNSIGNED NOT NULL,
                prenom           VARCHAR(80)  NOT NULL,
                nom              VARCHAR(80)  NOT NULL,
                email            VARCHAR(190) NOT NULL,
                codeBillet       VARCHAR(16)  NULL,
                origine          VARCHAR(12)  NOT NULL DEFAULT \'participant\',
                dateAnnulation   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_annulation_evenement (idEvenement),
                CONSTRAINT fk_annulation_evenement FOREIGN KEY (idEvenement)
                    REFERENCES Evenement (id) ON UPDATE CASCADE ON DELETE CASCADE
            ) ENGINE=InnoDB'
        );

        // Billets pour les inscriptions existantes.
        $missing = $db->query('SELECT id FROM Inscription WHERE codeBillet IS NULL')->fetchAll(\PDO::FETCH_COLUMN);
        $update = $db->prepare('UPDATE Inscription SET codeBillet = ? WHERE id = ?');
        foreach ($missing as $id) {
            $update->execute([strtoupper(bin2hex(random_bytes(6))), (int) $id]);
        }
        $index = $db->query(
            "SELECT COUNT(*) FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Inscription' AND INDEX_NAME = 'uq_inscription_billet'"
        )->fetchColumn();
        if ((int) $index === 0) {
            try {
                $db->exec('ALTER TABLE Inscription ADD UNIQUE KEY uq_inscription_billet (codeBillet)');
            } catch (\PDOException) {
                // index créé en parallèle par une autre requête
            }
        }
    }
}
