CREATE DATABASE oeufs_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE oeufs_db;

-- Table des gérants (utilisateurs)
CREATE TABLE gerants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100),
  email VARCHAR(100) UNIQUE,
  mot_de_passe VARCHAR(255)
);

-- Table des entreprises
CREATE TABLE entreprises (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(150),
  region VARCHAR(100),
  logo VARCHAR(255),
  prix_plateau DECIMAL(10,2),
  quantite INT,
  en_solde BOOLEAN DEFAULT 0,
  remise INT DEFAULT 0,
  gerant_id INT,
  FOREIGN KEY (gerant_id) REFERENCES gerants(id)
);

-- Table des commandes
CREATE TABLE commandes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  entreprise_id INT,
  client_nom VARCHAR(100),
  quantite INT,
  mode_paiement VARCHAR(50),
  total DECIMAL(10,2),
  date_commande DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (entreprise_id) REFERENCES entreprises(id)
);
