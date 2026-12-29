-- =============================================================================
-- VitaCalc Events — Mise à jour : 3 nouveaux métiers (facultatif)
--   • Check-in par QR code    (Inscription.codeBillet / statutPresence / heureCheckin)
--   • Statut automatique + annulation  (Evenement.annule / motifAnnulation / dateAnnulation, table Annulation)
--   • Avis et notes           (table Avis)
-- IMPORTANT : le site applique déjà ces changements automatiquement à la première visite
-- (model/evenements/Database.php). Ce script ne sert que si vous préférez les exécuter à la main
-- dans phpMyAdmin (base vitacalc_events). Il est sans danger si les colonnes existent déjà
-- (MySQL 8 : retirer « IF NOT EXISTS » des ALTER si votre version ne le supporte pas).
-- =============================================================================
USE vitacalc_events;

ALTER TABLE Inscription ADD COLUMN IF NOT EXISTS codeBillet     VARCHAR(16) NULL;
ALTER TABLE Inscription ADD COLUMN IF NOT EXISTS statutPresence VARCHAR(12) NOT NULL DEFAULT 'inscrit';
ALTER TABLE Inscription ADD COLUMN IF NOT EXISTS heureCheckin   DATETIME NULL;
UPDATE Inscription SET codeBillet = UPPER(SUBSTRING(MD5(CONCAT(id, RAND(), NOW())), 1, 12)) WHERE codeBillet IS NULL;
ALTER TABLE Inscription ADD UNIQUE KEY uq_inscription_billet (codeBillet);

ALTER TABLE Evenement ADD COLUMN IF NOT EXISTS annule          TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE Evenement ADD COLUMN IF NOT EXISTS motifAnnulation VARCHAR(255) NULL;
ALTER TABLE Evenement ADD COLUMN IF NOT EXISTS dateAnnulation  DATETIME NULL;
ALTER TABLE ListeAttente ADD COLUMN IF NOT EXISTS idUtilisateur BIGINT UNSIGNED NULL;

CREATE TABLE IF NOT EXISTS Avis (
    id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    idEvenement   INT UNSIGNED     NOT NULL,
    idUtilisateur BIGINT UNSIGNED  NOT NULL,
    auteur        VARCHAR(120)     NOT NULL,
    note          TINYINT UNSIGNED NOT NULL,
    commentaire   VARCHAR(600)     NOT NULL DEFAULT '',
    dateAvis      DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_avis (idEvenement, idUtilisateur),
    CONSTRAINT chk_avis_note CHECK (note BETWEEN 1 AND 5),
    CONSTRAINT fk_avis_evenement FOREIGN KEY (idEvenement) REFERENCES Evenement (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Annulation (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    idEvenement    INT UNSIGNED NOT NULL,
    prenom         VARCHAR(80)  NOT NULL,
    nom            VARCHAR(80)  NOT NULL,
    email          VARCHAR(190) NOT NULL,
    codeBillet     VARCHAR(16)  NULL,
    origine        VARCHAR(12)  NOT NULL DEFAULT 'participant',
    dateAnnulation DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_annulation_evenement (idEvenement),
    CONSTRAINT fk_annulation_evenement FOREIGN KEY (idEvenement) REFERENCES Evenement (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- Démo : un événement déjà terminé avec des avis (pour montrer la note moyenne).
INSERT INTO Evenement (titre, description, dateEvenement, heure, lieu, categorie, capacite, prix, format, image, placesReservees)
SELECT 'Atelier hydratation et smoothies (terminé)',
       'Atelier découverte autour de l’hydratation et des smoothies maison, animé par une diététicienne.',
       DATE_SUB(CURDATE(), INTERVAL 10 DAY), '17:00:00', 'Espace Vita, Ariana', 'Nutrition', 20, 0.00, 'Présentiel',
       'assets/imges/evenements/89460830e5df26d5.webp', 0
WHERE NOT EXISTS (SELECT 1 FROM Evenement WHERE titre = 'Atelier hydratation et smoothies (terminé)');
INSERT IGNORE INTO Avis (idEvenement, idUtilisateur, auteur, note, commentaire)
SELECT e.id, v.u, v.a, v.n, v.c FROM Evenement e JOIN (
    SELECT 900001 AS u, 'Sarra B.' AS a, 5 AS n, 'Très instructif, les recettes sont faciles à refaire.' AS c
    UNION ALL SELECT 900002, 'Mehdi K.', 4, 'Bonne ambiance, un peu court à mon goût.'
    UNION ALL SELECT 900003, 'Ines T.', 5, 'Animatrice passionnante, je recommande.'
) v WHERE e.titre = 'Atelier hydratation et smoothies (terminé)';
