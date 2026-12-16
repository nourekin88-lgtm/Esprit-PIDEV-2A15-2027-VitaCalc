CREATE DATABASE IF NOT EXISTS mini_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mini_shop;

CREATE TABLE IF NOT EXISTS produit (
  id_produit INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(150) NOT NULL,
  description TEXT,
  prix DECIMAL(10,2) NOT NULL DEFAULT 0,
  quantite_stock INT NOT NULL DEFAULT 0,
  CHECK (prix >= 0),
  CHECK (quantite_stock >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS panier (
  id_panier INT AUTO_INCREMENT PRIMARY KEY,
  id_produit INT NOT NULL,
  id_utilisateur INT NOT NULL DEFAULT 0,
  date_creation DATETIME NOT NULL,
  quantite INT NOT NULL,
  pack VARCHAR(30) NOT NULL DEFAULT '',
  remise_pack DECIMAL(5,2) NOT NULL DEFAULT 0,
  statut ENUM('en_attente','commande') NOT NULL DEFAULT 'en_attente',
  CONSTRAINT fk_panier_produit FOREIGN KEY (id_produit) REFERENCES produit(id_produit)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CHECK (quantite >= 1)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS commande (
  id_commande INT AUTO_INCREMENT PRIMARY KEY,
  id_panier INT NOT NULL,
  id_utilisateur INT NOT NULL DEFAULT 0,
  reference VARCHAR(30) NULL,
  date_commande DATETIME NOT NULL,
  montant_total DECIMAL(10,2) NOT NULL,
  statut ENUM('confirmee','annulee','livree') NOT NULL DEFAULT 'confirmee',
  INDEX idx_commande_reference (reference),
  CONSTRAINT fk_commande_panier FOREIGN KEY (id_panier) REFERENCES panier(id_panier)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CHECK (montant_total >= 0)
) ENGINE=InnoDB;

-- Une livraison par commande : mode, coordonnées du destinataire et date d'arrivée prévue.
CREATE TABLE IF NOT EXISTS livraison (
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
  confirmation VARCHAR(12) NOT NULL DEFAULT 'attente',
  date_confirmation DATETIME NULL,
  INDEX idx_livraison_utilisateur (id_utilisateur)
) ENGINE=InnoDB;

INSERT INTO produit(nom, description, prix, quantite_stock)
SELECT 'Whey Protein', 'Exemple de produit nutritionnel', 120.00, 15
WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom='Whey Protein');
INSERT INTO produit(nom, description, prix, quantite_stock)
SELECT 'Shaker', 'Bouteille pour préparation', 25.00, 30
WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom='Shaker');
INSERT INTO produit(nom, description, prix, quantite_stock)
SELECT 'Barre protéinée', 'Snack protéiné', 8.50, 40
WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom='Barre protéinée');

-- Messages « VitaCalc » envoyés au client (confirmation de commande, etc.).
CREATE TABLE IF NOT EXISTS notification (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_utilisateur INT NOT NULL,
  expediteur VARCHAR(40) NOT NULL DEFAULT 'VitaCalc',
  titre VARCHAR(120) NOT NULL,
  message TEXT NOT NULL,
  reference VARCHAR(30) NOT NULL DEFAULT '',
  lu TINYINT(1) NOT NULL DEFAULT 0,
  date_creation DATETIME NOT NULL,
  INDEX idx_notification_utilisateur (id_utilisateur, lu)
) ENGINE=InnoDB;
