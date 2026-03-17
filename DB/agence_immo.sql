CREATE DATABASE agence_immo;
USE agence_immo;


CREATE TABLE utilisateur (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100),
    prenom VARCHAR(100),
    email VARCHAR(150) UNIQUE,
    telephone VARCHAR(20),
    mot_de_passe VARCHAR(255),
    role ENUM('locataire','bailleur','gerant','agence','admin')
);


CREATE TABLE bien (
    id_bien INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(50),
    description TEXT,
    adresse VARCHAR(255),
    image VARCHAR(255),
    prix DOUBLE,
    statut VARCHAR(50),
    id_proprietaire INT,
    FOREIGN KEY (id_proprietaire) REFERENCES utilisateur(id)
);

 
CREATE TABLE contrat (
    id_contrat INT AUTO_INCREMENT PRIMARY KEY,
    date_debut DATE,
    date_fin DATE,
    montant DOUBLE,
    statut VARCHAR(50),
    id_bien INT,
    id_locataire INT,
    FOREIGN KEY (id_bien) REFERENCES bien(id_bien),
    FOREIGN KEY (id_locataire) REFERENCES utilisateur(id)
);


CREATE TABLE paiement (
    id_paiement INT AUTO_INCREMENT PRIMARY KEY,
    date_paiement DATE,
    montant DOUBLE,
    mode_paiement VARCHAR(50),
    statut VARCHAR(50),
    id_contrat INT,
    FOREIGN KEY (id_contrat) REFERENCES contrat(id_contrat)
);


CREATE TABLE facture (
    id_facture INT AUTO_INCREMENT PRIMARY KEY,
    date_emission DATE,
    montant DOUBLE,
    statut VARCHAR(50),
    id_paiement INT,
    FOREIGN KEY (id_paiement) REFERENCES paiement(id_paiement)
);


CREATE TABLE notification (
    id_notification INT AUTO_INCREMENT PRIMARY KEY,
    message TEXT,
    date_envoi DATETIME,
    id_utilisateur INT,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id)
);


CREATE TABLE messages (
    id_message INT AUTO_INCREMENT PRIMARY KEY,
    contenu TEXT,
    lu BOOLEAN,
    id_conversation INT,
    id_utilisateur INT,
    date_envoi DATETIME,
    FOREIGN KEY (id_conversation) REFERENCES conversation(id_conversation),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id)
);


CREATE TABLE conversation_utilisateur (
    id_conversation INT NOT NULL,
    id_utilisateur INT NOT NULL,
    PRIMARY KEY (id_conversation, id_utilisateur),
    FOREIGN KEY (id_conversation) REFERENCES conversation(id_conversation),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id)
);


CREATE TABLE conversation (
    id_conversation INT AUTO_INCREMENT PRIMARY KEY,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('active','archive') DEFAULT 'active'
);

-- insertion
insert into bien (type,description,adresse,image,prix,statut,id_proprietaire) values ("maison","3 chambres 2 pieces", "douala, cameroun", "pexels-bertellifotografia-2980955.jpg", 140000, "disponible",1);
insert into contrat (date_debut,date_fin,montant,statut,id_bien,id_locataire) values("2026-02-02","2027-02-02",140000,"actif",3,3);