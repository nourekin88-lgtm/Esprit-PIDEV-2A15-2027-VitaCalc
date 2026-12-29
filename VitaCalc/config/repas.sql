CREATE DATABASE IF NOT EXISTS vitacalc_repas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vitacalc_repas;

CREATE TABLE IF NOT EXISTS compteurs (
    entite VARCHAR(30) PRIMARY KEY,
    prochainId BIGINT UNSIGNED NOT NULL
) ENGINE=InnoDB;

-- Les comptes utilisateurs ne sont plus ici : ils ont leur propre module et leur propre base (config/utilisateurs.sql).
-- `idUtilisateur` ci-dessous est l'identifiant `vitacalc_utilisateurs.utilisateurs.id` (sans clé étrangère entre bases).

CREATE TABLE IF NOT EXISTS ingredients (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    image TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS recettes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    description MEDIUMTEXT NOT NULL,
    instructions MEDIUMTEXT NOT NULL,
    tempsPreparation BIGINT UNSIGNED NOT NULL,
    nombrePortions BIGINT UNSIGNED NOT NULL,
    moment VARCHAR(30) NOT NULL,
    image TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS recette_ingredients (
    idRecette BIGINT UNSIGNED NOT NULL,
    idIngredient BIGINT UNSIGNED NOT NULL,
    quantite DOUBLE NOT NULL,
    unite VARCHAR(40) NOT NULL,
    position INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (idRecette, idIngredient, position),
    FOREIGN KEY (idRecette) REFERENCES recettes(id) ON DELETE CASCADE,
    FOREIGN KEY (idIngredient) REFERENCES ingredients(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS favoris (
    idUtilisateur BIGINT UNSIGNED NOT NULL,
    idRecette BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (idUtilisateur, idRecette),
    FOREIGN KEY (idRecette) REFERENCES recettes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS avis (
    idUtilisateur BIGINT UNSIGNED NOT NULL,
    idRecette BIGINT UNSIGNED NOT NULL,
    note TINYINT UNSIGNED NOT NULL,
    commentaire TEXT NOT NULL,
    date DATE NOT NULL,
    PRIMARY KEY (idUtilisateur, idRecette),
    FOREIGN KEY (idRecette) REFERENCES recettes(id) ON DELETE CASCADE
) ENGINE=InnoDB;
