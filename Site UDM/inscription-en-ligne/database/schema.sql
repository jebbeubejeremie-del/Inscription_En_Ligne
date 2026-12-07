CREATE DATABASE IF NOT EXISTS inscriptions CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE inscriptions;

CREATE TABLE IF NOT EXISTS candidatures (
  id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference             VARCHAR(20)  NULL UNIQUE,
  nom                   VARCHAR(80)  NOT NULL,
  prenom                VARCHAR(80)  NOT NULL,
  date_naissance        DATE         NOT NULL,
  lieu_naissance        VARCHAR(100) NOT NULL,
  sexe                  ENUM('F','M') NOT NULL,
  nationalite           VARCHAR(60)  NOT NULL DEFAULT 'Tchadienne',
  email                 VARCHAR(150) NOT NULL,
  telephone             VARCHAR(30)  NOT NULL,
  tuteur_nom            VARCHAR(120) NOT NULL,
  tuteur_tel            VARCHAR(30)  NOT NULL,
  etablissement_origine VARCHAR(150) NOT NULL,
  classe_demandee       VARCHAR(40)  NOT NULL,
  moyenne_declaree      DECIMAL(4,2) NULL,
  bulletin_fichier      VARCHAR(64)  NOT NULL,
  bulletin_nom_original VARCHAR(190) NOT NULL,
  statut                ENUM('en_attente','retenu','non_retenu') NOT NULL DEFAULT 'en_attente',
  motif                 TEXT NULL,
  decide_par            INT UNSIGNED NULL,
  decide_le             DATETIME NULL,
  notifie_le            DATETIME NULL,
  notif_ok              TINYINT(1) NULL,
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_statut (statut),
  INDEX idx_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admins (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  identifiant  VARCHAR(60)  NOT NULL UNIQUE,
  nom_complet  VARCHAR(120) NOT NULL,
  mot_de_passe VARCHAR(255) NOT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
