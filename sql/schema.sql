




CREATE DATABASE IF NOT EXISTS monkapi_communaute
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE monkapi_communaute;




CREATE TABLE suggestions (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titre              VARCHAR(160)  NOT NULL,
  description        TEXT          NOT NULL,
  categorie          ENUM('App','Paiement','Transport','Livraison','Marchand','Autre') NOT NULL DEFAULT 'Autre',
  votes              INT UNSIGNED  NOT NULL DEFAULT 0,
  statut             ENUM('recue','a_letude','prevue','realisee','refusee') NOT NULL DEFAULT 'recue',
  reponse_officielle TEXT          NULL,
  moderation         ENUM('publie','masque') NOT NULL DEFAULT 'publie',
  ip_hash            VARCHAR(64)   NOT NULL,
  created_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;




CREATE TABLE votes (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  suggestion_id  INT UNSIGNED NOT NULL,
  ip_hash        VARCHAR(64)  NOT NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_vote (suggestion_id, ip_hash),
  FOREIGN KEY (suggestion_id) REFERENCES suggestions(id) ON DELETE CASCADE
) ENGINE=InnoDB;




CREATE TABLE faqs (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  categorie   ENUM('Compte','Paiement','Transport','Livraison','Marchand','Chauffeur','Autre') NOT NULL DEFAULT 'Autre',
  question    VARCHAR(255) NOT NULL,
  reponse     TEXT         NOT NULL,
  ordre       SMALLINT     NOT NULL DEFAULT 0,
  utile_oui   INT UNSIGNED NOT NULL DEFAULT 0,
  utile_non   INT UNSIGNED NOT NULL DEFAULT 0,
  statut      ENUM('publie','masque') NOT NULL DEFAULT 'publie',
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;




CREATE TABLE admins (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom        VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,   
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;





INSERT INTO admins (nom, email, password) VALUES (
  'Admin MonKapi',
  'admin@monkapi.com',
  '$2y$10$67ugImqEOfixAlm.O3sWduXG8E8zl/PDZQDDBnd3hXr4PxGSCbfXm'
);




CREATE INDEX idx_suggestions_statut    ON suggestions(statut);
CREATE INDEX idx_suggestions_categorie ON suggestions(categorie);
CREATE INDEX idx_suggestions_votes     ON suggestions(votes DESC);
CREATE INDEX idx_faq_categorie         ON faq(categorie, ordre);
