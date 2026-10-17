
-- =====================================================
-- GLOWCARE BEAUTY
-- Structure de la base de données
-- MySQL / MariaDB
-- =====================================================


-- 1. CATEGORIES

CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 2. PRODUITS

CREATE TABLE produits (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    categorie_id INT UNSIGNED DEFAULT NULL,
    nom VARCHAR(255) NOT NULL,
    description TEXT DEFAULT NULL,
    prix DECIMAL(10,2) NOT NULL,
    ancien_prix DECIMAL(10,2) DEFAULT NULL,
    image VARCHAR(255) DEFAULT NULL,
    stock INT NOT NULL DEFAULT 0,
    populaire TINYINT(1) NOT NULL DEFAULT 0,
    nouveaute TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_produits_categorie (categorie_id),

    CONSTRAINT fk_produits_categories
        FOREIGN KEY (categorie_id)
        REFERENCES categories(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 3. CLIENTS

CREATE TABLE clients (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    telephone VARCHAR(50) DEFAULT NULL,
    email VARCHAR(150) DEFAULT NULL,
    adresse TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 4. COMMANDES

CREATE TABLE commandes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id INT UNSIGNED DEFAULT NULL,
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    statut VARCHAR(50) NOT NULL DEFAULT 'En attente',
    mode_paiement VARCHAR(50) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_commandes_client (client_id),
    INDEX idx_commandes_statut (statut),

    CONSTRAINT fk_commandes_clients
        FOREIGN KEY (client_id)
        REFERENCES clients(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 5. DETAILS DES COMMANDES

CREATE TABLE commande_details (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    commande_id INT UNSIGNED NOT NULL,
    produit_id INT UNSIGNED DEFAULT NULL,
    quantite INT UNSIGNED NOT NULL,
    prix DECIMAL(10,2) NOT NULL,

    INDEX idx_details_commande (commande_id),
    INDEX idx_details_produit (produit_id),

    CONSTRAINT fk_details_commandes
        FOREIGN KEY (commande_id)
        REFERENCES commandes(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_details_produits
        FOREIGN KEY (produit_id)
        REFERENCES produits(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 6. PAIEMENTS

CREATE TABLE paiements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    commande_id INT UNSIGNED NOT NULL,
    montant DECIMAL(10,2) NOT NULL,
    methode VARCHAR(50) DEFAULT NULL,
    statut VARCHAR(50) NOT NULL DEFAULT 'En attente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    transaction_id VARCHAR(255) DEFAULT NULL,
    reference VARCHAR(255) DEFAULT NULL,
    date_paiement DATETIME DEFAULT NULL,

    INDEX idx_paiements_commande (commande_id),
    INDEX idx_paiements_reference (reference),
    INDEX idx_paiements_transaction (transaction_id),

    CONSTRAINT fk_paiements_commandes
        FOREIGN KEY (commande_id)
        REFERENCES commandes(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 7. ADMINISTRATEURS

CREATE TABLE administrateurs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 8. NEWSLETTER

CREATE TABLE newsletter (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- 9. CATEGORIES INITIALES

INSERT INTO categories (nom, image) VALUES
('Soins Visage', 'Section-visage.png'),
('Corps', 'Section-corp.png'),
('Soins Cheveux', 'Section-cheuveux.png'),
('Skin Care Coréen', 'section-coreen-2.png'),
('Parapharmacie', 'Section-parapharma.png'),
('Maquillage', 'Section-maquillage.png');


-- 10. PRODUITS DE DEMONSTRATION
-- A conserver uniquement si ces produits sont souhaités.

INSERT INTO produits
(categorie_id, nom, description, prix, ancien_prix, image, stock, populaire, nouveaute)
VALUES
(1, 'Crème Hydratante', 'Crème visage hydratante',
 18000.00, 25000.00, 'produit-1.png', 50, 1, 1),

(1, 'Sérum Vitamine C', 'Sérum éclat du visage',
 22000.00, NULL, 'produit-2.png', 30, 1, 0),

(2, 'Lait Corporel', 'Soin hydratant corps',
 15000.00, NULL, 'produit-3.png', 20, 0, 1);
