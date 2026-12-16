-- Module Utilisateurs (comptes clients et administrateur) : sa propre base, indépendante de la préparation des repas.
-- Les autres modules (repas, boutique, événements, nutrition) ne stockent que l'identifiant `utilisateurs.id`.
CREATE DATABASE IF NOT EXISTS vitacalc_utilisateurs CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vitacalc_utilisateurs;

CREATE TABLE IF NOT EXISTS utilisateurs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(60) NOT NULL,
    prenom VARCHAR(60) NOT NULL,
    email VARCHAR(254) COLLATE utf8mb4_bin NOT NULL UNIQUE,
    telephone VARCHAR(20) NOT NULL DEFAULT '',
    role VARCHAR(20) NOT NULL,
    motDePasseHash VARCHAR(255) NOT NULL,
    dateInscription DATE NOT NULL,
    profilNutritionnel BIGINT UNSIGNED NULL,
    -- Copie du profil nutritionnel : la fiche utilisateur est complète à elle seule.
    genre VARCHAR(24) NULL,
    age TINYINT UNSIGNED NULL,
    poidsKg DECIMAL(4,1) NULL,
    tailleCm DECIMAL(4,1) NULL,
    objectif VARCHAR(12) NULL,
    activite VARCHAR(12) NULL,
    derniereConnexion DATETIME NULL,
    INDEX idx_utilisateurs_role (role)
) ENGINE=InnoDB;
