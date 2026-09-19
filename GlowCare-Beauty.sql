CREATE DATABASE glowcare_db;
USE glowcare_db;
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categorie_id INT,
    nom VARCHAR(255) NOT NULL,
    description TEXT,
    prix DECIMAL(10,2) NOT NULL,
    ancien_prix DECIMAL(10,2) DEFAULT NULL,
    image VARCHAR(255),
    stock INT DEFAULT 0,
    populaire TINYINT(1) DEFAULT 0,
    nouveaute TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (categorie_id)
    REFERENCES categories(id)
    ON DELETE SET NULL
);
CREATE TABLE clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    telephone VARCHAR(50),
    email VARCHAR(150),
    adresse TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE commandes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT,
    total DECIMAL(10,2),
    statut VARCHAR(50) DEFAULT 'En attente',
    mode_paiement VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (client_id)
    REFERENCES clients(id)
    ON DELETE CASCADE
);
CREATE TABLE commande_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commande_id INT,
    produit_id INT,
    quantite INT NOT NULL,
    prix DECIMAL(10,2) NOT NULL,

    FOREIGN KEY (commande_id)
    REFERENCES commandes(id)
    ON DELETE CASCADE,

    FOREIGN KEY (produit_id)
    REFERENCES produits(id)
    ON DELETE CASCADE
);
CREATE TABLE paiements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commande_id INT,
    montant DECIMAL(10,2),
    methode VARCHAR(50),
    statut VARCHAR(50) DEFAULT 'En attente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    transaction_id VARCHAR(255) NULL,
    reference VARCHAR(255) NULL,
    date_paiement DATETIME NULL,

    FOREIGN KEY (commande_id)
    REFERENCES commandes(id)
    ON DELETE CASCADE
);
INSERT INTO categories (nom, image) VALUES
('Soins Visage', 'Section-visage.png'),
('Corps', 'Section-corp.png'),
('Soins Cheveux', 'Section-cheuveux.png'),
('Skin Care Coréen', 'section-coreen-2.png'),
('Parapharmacie', 'Section-parapharma.png'),
('Maquillage', 'Section-maquillage.png');

INSERT INTO produits
(categorie_id, nom, description, prix, ancien_prix, image, stock, populaire, nouveaute)

VALUES

(1,
'Crème Hydratante',
'Crème visage hydratante',
18000,
25000,
'produit-1.png',
50,
1,
1),

(1,
'Sérum Vitamine C',
'Sérum éclat du visage',
22000,
NULL,
'produit-2.png',
30,
1,
0),

(2,
'Lait Corporel',
'Soin hydratant corps',
15000,
NULL,
'produit-3.png',
20,
0,
1);
CREATE TABLE administrateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO administrateurs
(nom, email, mot_de_passe)
VALUES
(
    'Administrateur',
    'admin@glowcare.com',
    '$2y$10$0ul1p/THgVCLkSj6xwFqfOr9myfyY396sFN/o.iQSe.SuEiaNwF22'
);
CREATE TABLE newsletter (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);