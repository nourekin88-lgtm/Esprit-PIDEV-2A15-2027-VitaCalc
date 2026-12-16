CREATE DATABASE IF NOT EXISTS yasmine_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE yasmine_db;

CREATE TABLE IF NOT EXISTS programme (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  objectif VARCHAR(255) NOT NULL,
  niveau ENUM('debutant','intermediaire','avance') NOT NULL,
  duree_semaines INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS exercice (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  type ENUM('cardio','hiit','musculation','gainage','pilates','yoga','mobilite','equilibre','etirement') NOT NULL,
  duree_minutes INT NOT NULL,
  calories INT NOT NULL DEFAULT 0,
  series INT NOT NULL DEFAULT 1,
  repetitions INT NOT NULL DEFAULT 1,
  id_programme INT NOT NULL,
  niveau ENUM('debutant','intermediaire','avance') NOT NULL DEFAULT 'debutant',
  zone ENUM('haut','bas','core','tout') NOT NULL DEFAULT 'tout',
  muscle VARCHAR(120) NOT NULL DEFAULT '',
  equipement ENUM('aucun','halteres') NOT NULL DEFAULT 'aucun',
  objectifs VARCHAR(80) NOT NULL DEFAULT '',
  unite ENUM('reps','secondes') NOT NULL DEFAULT 'reps',
  impact_fort TINYINT(1) NOT NULL DEFAULT 0,
  visuel VARCHAR(40) NULL,
  description TEXT NULL,
  etapes TEXT NULL,
  conseil VARCHAR(255) NULL,
  video_url VARCHAR(255) NULL,
  FOREIGN KEY (id_programme) REFERENCES programme(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS installation_sport (version INT PRIMARY KEY) ENGINE=InnoDB;
START TRANSACTION;
INSERT IGNORE INTO installation_sport (version) VALUES (1);
SET @nouvelle_installation_sport = ROW_COUNT() AND NOT EXISTS (SELECT 1 FROM programme);
INSERT INTO programme (nom, objectif, niveau, duree_semaines)
SELECT nom, objectif, niveau, duree FROM (
    SELECT 'Perte de poids' AS nom, 'Brûler des calories' AS objectif, 'debutant' AS niveau, 8 AS duree
    UNION ALL SELECT 'Prise de masse', 'Gagner du muscle', 'intermediaire', 12
) AS exemples WHERE @nouvelle_installation_sport = 1;
COMMIT;

-- Le catalogue complet (32 exercices avec illustrations, étapes et vidéos) est installé automatiquement
-- au premier accès au module Suivi sportif (voir model/suivi-sportif/SportSchema.php).
