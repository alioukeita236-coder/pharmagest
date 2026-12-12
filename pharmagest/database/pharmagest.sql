-- =====================================================
-- PharmaGest : base de données complète
-- =====================================================
CREATE DATABASE IF NOT EXISTS pharmagest
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE pharmagest;

-- On supprime d'abord les tables enfants, puis les parents
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS details_ventes, ventes, details_prescriptions, prescriptions,
  details_commandes, commandes, mouvements_stock, medicaments, fournisseurs, utilisateurs;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. UTILISATEURS
CREATE TABLE utilisateurs (
  id_utilisateur INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(50) NOT NULL,
  prenom VARCHAR(50) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  mot_de_passe VARCHAR(255) NOT NULL,
  role ENUM('admin','pharmacien','vendeur') NOT NULL DEFAULT 'vendeur',
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. FOURNISSEURS
CREATE TABLE fournisseurs (
  id_fournisseur INT AUTO_INCREMENT PRIMARY KEY,
  nom_fournisseur VARCHAR(100) NOT NULL,
  telephone VARCHAR(20),
  email VARCHAR(100),
  adresse VARCHAR(150)
) ENGINE=InnoDB;

-- 3. MEDICAMENTS
CREATE TABLE medicaments (
  id_medicament INT AUTO_INCREMENT PRIMARY KEY,
  nom_medicament VARCHAR(100) NOT NULL,
  categorie VARCHAR(50),
  prix_achat DECIMAL(10,2) NOT NULL DEFAULT 0,
  prix_vente DECIMAL(10,2) NOT NULL DEFAULT 0,
  quantite_stock INT NOT NULL DEFAULT 0,
  seuil_alerte INT NOT NULL DEFAULT 10,
  date_peremption DATE,
  id_fournisseur INT NULL,
  FOREIGN KEY (id_fournisseur) REFERENCES fournisseurs(id_fournisseur)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 4. MOUVEMENTS DE STOCK
CREATE TABLE mouvements_stock (
  id_mouvement INT AUTO_INCREMENT PRIMARY KEY,
  id_medicament INT NOT NULL,
  id_utilisateur INT NOT NULL,
  type_mouvement ENUM('entree','sortie') NOT NULL,
  quantite INT NOT NULL,
  motif VARCHAR(150),
  date_mouvement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_medicament) REFERENCES medicaments(id_medicament),
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id_utilisateur)
) ENGINE=InnoDB;

-- 5. COMMANDES
CREATE TABLE commandes (
  id_commande INT AUTO_INCREMENT PRIMARY KEY,
  id_fournisseur INT NOT NULL,
  id_utilisateur INT NOT NULL,
  date_commande DATE NOT NULL,
  statut ENUM('en_attente','recue','annulee') NOT NULL DEFAULT 'en_attente',
  FOREIGN KEY (id_fournisseur) REFERENCES fournisseurs(id_fournisseur),
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id_utilisateur)
) ENGINE=InnoDB;

-- 6. DETAILS DES COMMANDES
CREATE TABLE details_commandes (
  id_detail_commande INT AUTO_INCREMENT PRIMARY KEY,
  id_commande INT NOT NULL,
  id_medicament INT NOT NULL,
  quantite INT NOT NULL,
  prix_unitaire DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (id_commande) REFERENCES commandes(id_commande) ON DELETE CASCADE,
  FOREIGN KEY (id_medicament) REFERENCES medicaments(id_medicament)
) ENGINE=InnoDB;

-- 7. PRESCRIPTIONS
CREATE TABLE prescriptions (
  id_prescription INT AUTO_INCREMENT PRIMARY KEY,
  nom_patient VARCHAR(100) NOT NULL,
  nom_medecin VARCHAR(100) NOT NULL,
  date_prescription DATE NOT NULL,
  id_utilisateur INT NOT NULL,
  remarque TEXT,
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id_utilisateur)
) ENGINE=InnoDB;

-- 8. DETAILS DES PRESCRIPTIONS
CREATE TABLE details_prescriptions (
  id_detail_prescription INT AUTO_INCREMENT PRIMARY KEY,
  id_prescription INT NOT NULL,
  id_medicament INT NOT NULL,
  quantite INT NOT NULL,
  posologie VARCHAR(150),
  FOREIGN KEY (id_prescription) REFERENCES prescriptions(id_prescription) ON DELETE CASCADE,
  FOREIGN KEY (id_medicament) REFERENCES medicaments(id_medicament)
) ENGINE=InnoDB;

-- 9. VENTES
CREATE TABLE ventes (
  id_vente INT AUTO_INCREMENT PRIMARY KEY,
  id_utilisateur INT NOT NULL,
  id_prescription INT NULL,
  date_vente DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  montant_total DECIMAL(10,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id_utilisateur),
  FOREIGN KEY (id_prescription) REFERENCES prescriptions(id_prescription) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 10. DETAILS DES VENTES
CREATE TABLE details_ventes (
  id_detail_vente INT AUTO_INCREMENT PRIMARY KEY,
  id_vente INT NOT NULL,
  id_medicament INT NOT NULL,
  quantite INT NOT NULL,
  prix_unitaire DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (id_vente) REFERENCES ventes(id_vente) ON DELETE CASCADE,
  FOREIGN KEY (id_medicament) REFERENCES medicaments(id_medicament)
) ENGINE=InnoDB;

-- =====================================================
-- DONNÉES DE TEST
-- Mot de passe de TOUS les comptes de test : password
-- =====================================================
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES
('Admin', 'Principal', 'admin@pharmagest.ml',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Diarra', 'Mariam', 'pharmacien@pharmagest.ml',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pharmacien'),
('Coulibaly', 'Sekou', 'vendeur@pharmagest.ml',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vendeur');

INSERT INTO fournisseurs (nom_fournisseur, telephone, email, adresse) VALUES
('PharmaSahel SARL', '20221010', 'contact@pharmasahel.ml', 'ACI 2000, Bamako'),
('Médic Bamako', '20224545', 'commandes@medicbamako.ml', 'Hamdallaye, Bamako'),
('Distri-Santé Mali', '20227788', 'info@distrisante.ml', 'Badalabougou, Bamako');

INSERT INTO medicaments (nom_medicament, categorie, prix_achat, prix_vente,
  quantite_stock, seuil_alerte, date_peremption, id_fournisseur) VALUES
('Paracétamol 500 mg', 'Antidouleur', 150, 300, 120, 20, '2028-03-31', 1),
('Amoxicilline 500 mg', 'Antibiotique', 400, 750, 60, 15, '2027-06-30', 1),
('Ibuprofène 400 mg', 'Anti-inflammatoire', 200, 400, 8, 15, '2027-09-30', 2),
('Artéméther-Luméfantrine', 'Antipaludique', 1200, 2000, 45, 10, '2027-01-20', 2),
('Sirop contre la toux', 'Sirop', 900, 1500, 5, 10, '2026-12-31', 3),
('Vitamine C 500 mg', 'Vitamine', 250, 500, 80, 20, '2028-01-31', 3),
('Oméprazole 20 mg', 'Gastro-entérologie', 350, 700, 30, 10, '2027-11-30', 1),
('Sérum de réhydratation orale', 'Réhydratation', 100, 250, 100, 25, '2026-11-30', 2),
('Métronidazole 250 mg', 'Antibiotique', 300, 600, 3, 10, '2027-08-31', 1),
('Cétirizine 10 mg', 'Antiallergique', 220, 450, 40, 10, '2028-05-31', 3);

INSERT INTO commandes (id_fournisseur, id_utilisateur, date_commande, statut) VALUES
(1, 2, '2026-12-01', 'recue'),
(2, 2, '2026-12-10', 'en_attente');

INSERT INTO details_commandes (id_commande, id_medicament, quantite, prix_unitaire) VALUES
(1, 1, 100, 150), (1, 2, 50, 400),
(2, 3, 50, 200),  (2, 8, 100, 100);

INSERT INTO prescriptions (nom_patient, nom_medecin, date_prescription, id_utilisateur, remarque) VALUES
('Fatoumata Diarra', 'Dr Moussa Traoré', '2026-12-09', 2, 'Traitement de 5 jours'),
('Ibrahim Coulibaly', 'Dr Aminata Keïta', '2026-12-10', 2, 'Suspicion de paludisme');

INSERT INTO details_prescriptions (id_prescription, id_medicament, quantite, posologie) VALUES
(1, 2, 2, '1 comprimé matin et soir pendant 5 jours'),
(1, 7, 1, '1 gélule le matin à jeun'),
(2, 4, 1, '2 fois par jour pendant 3 jours'),
(2, 1, 1, '1 comprimé en cas de fièvre');

INSERT INTO ventes (id_utilisateur, id_prescription, date_vente, montant_total) VALUES
(3, NULL, '2026-12-08 10:15:00', 1100),
(3, 1,    '2026-12-09 15:40:00', 2200);

INSERT INTO details_ventes (id_vente, id_medicament, quantite, prix_unitaire) VALUES
(1, 1, 2, 300), (1, 6, 1, 500),
(2, 2, 2, 750), (2, 7, 1, 700);

INSERT INTO mouvements_stock (id_medicament, id_utilisateur, type_mouvement, quantite, motif, date_mouvement) VALUES
(1, 2, 'entree', 100, 'Réception commande 1', '2026-12-05 09:00:00'),
(1, 3, 'sortie', 2, 'Vente 1', '2026-12-08 10:15:00'),
(6, 3, 'sortie', 1, 'Vente 1', '2026-12-08 10:15:00'),
(2, 3, 'sortie', 2, 'Vente 2', '2026-12-09 15:40:00'),
(7, 3, 'sortie', 1, 'Vente 2', '2026-12-09 15:40:00');