-- ==========================================================
-- database.sql : Base de données Université de Moundou
-- ==========================================================

CREATE DATABASE IF NOT EXISTS universite_moundou
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE universite_moundou;

-- 1. Table des utilisateurs / étudiants (avec rôle admin ou etudiant)
CREATE TABLE IF NOT EXISTS etudiants (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  nom              VARCHAR(100) NOT NULL,
  matricule        VARCHAR(40)  DEFAULT NULL,
  email            VARCHAR(150) NOT NULL UNIQUE,
  mot_de_passe     VARCHAR(255) NOT NULL,
  role             ENUM('etudiant', 'admin') NOT NULL DEFAULT 'etudiant',
  date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Compte Administrateur initial (mot de passe : Admin@2026)
-- Hash généré avec PASSWORD_DEFAULT ; tu pourras le changer après connexion
INSERT IGNORE INTO etudiants (nom, matricule, email, mot_de_passe, role)
VALUES (
  'Administrateur Bibliothèque',
  'ADMIN-UM-001',
  'admin.biblio@umoundou.td',
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
  'admin'
);

-- 2. Table des documents de la bibliothèque (Ouvrages & Mémoires/Thèses)
CREATE TABLE IF NOT EXISTS documents_bibliotheque (
  id                  INT AUTO_INCREMENT PRIMARY KEY,
  categorie           ENUM('ouvrage', 'memoire') NOT NULL,
  titre               VARCHAR(255) NOT NULL,
  auteur              VARCHAR(150) NOT NULL,
  format_doc          ENUM('PDF', 'physique') NOT NULL,
  fichier_pdf         VARCHAR(255) DEFAULT NULL,
  exemplaires_total   INT DEFAULT NULL,
  exemplaires_dispo   INT DEFAULT NULL,
  duree_jours         INT NOT NULL DEFAULT 7,
  date_ajout          TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Table des emprunts et accès PDF
CREATE TABLE IF NOT EXISTS emprunts_bibliotheque (
  id                  INT AUTO_INCREMENT PRIMARY KEY,
  document_id         INT NOT NULL,
  etudiant_id         INT DEFAULT NULL,
  nom_etudiant        VARCHAR(120) NOT NULL,
  matricule_etudiant  VARCHAR(40)  NOT NULL,
  motif               TEXT NOT NULL,
  duree_allouee_jours INT NOT NULL,
  date_validation     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_expiration     DATETIME NOT NULL,
  statut              ENUM('actif', 'expire', 'restitue') NOT NULL DEFAULT 'actif',
  CONSTRAINT fk_emprunt_doc FOREIGN KEY (document_id)
    REFERENCES documents_bibliotheque(id) ON DELETE CASCADE,
  CONSTRAINT fk_emprunt_etudiant FOREIGN KEY (etudiant_id)
    REFERENCES etudiants(id) ON DELETE SET NULL
);