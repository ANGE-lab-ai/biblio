-- ============================================================
--  BIBLIOTHÈQUE NUMÉRIQUE - Schéma de base de données
--  Moteur : MySQL 8.0+  |  Encodage : UTF-8 (utf8mb4)
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. CATÉGORIES
-- ------------------------------------------------------------
CREATE TABLE categories (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    nom         VARCHAR(100)    NOT NULL,
    slug        VARCHAR(110)    NOT NULL,
    description TEXT            NULL,
    parent_id   INT UNSIGNED    NULL COMMENT 'Sous-catégorie (auto-référence)',
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE  KEY uq_categories_slug   (slug),
    KEY         fk_categories_parent (parent_id),

    CONSTRAINT fk_categories_parent
        FOREIGN KEY (parent_id) REFERENCES categories (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. AUTEURS
-- ------------------------------------------------------------
CREATE TABLE auteurs (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    prenom      VARCHAR(100)    NOT NULL,
    nom         VARCHAR(100)    NOT NULL,
    biographie  TEXT            NULL,
    photo       VARCHAR(255)    NULL COMMENT 'Chemin vers l\'image',
    nationalite VARCHAR(100)    NULL,
    date_naissance DATE         NULL,
    date_deces  DATE            NULL,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_auteurs_nom (nom, prenom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. LIVRES
-- ------------------------------------------------------------
CREATE TABLE livres (
    id               INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    titre            VARCHAR(255)    NOT NULL,
    isbn             VARCHAR(20)     NULL,
    isbn13           VARCHAR(17)     NULL,
    description      TEXT            NULL,
    couverture       VARCHAR(255)    NULL COMMENT 'Chemin vers l\'image de couverture',
    categorie_id     INT UNSIGNED    NULL,
    date_publication DATE            NULL,
    editeur          VARCHAR(150)    NULL,
    langue           CHAR(5)         NOT NULL DEFAULT 'fr',
    nombre_pages     SMALLINT UNSIGNED NULL,
    exemplaires_total   TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Nb total d\'exemplaires physiques',
    exemplaires_dispo   TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Nb disponibles à l\'emprunt',
    fichier_numerique   VARCHAR(255) NULL COMMENT 'Chemin vers le PDF/ePub',
    est_numerique    TINYINT(1)      NOT NULL DEFAULT 0,
    est_mis_en_avant TINYINT(1)      NOT NULL DEFAULT 0,
    est_actif        TINYINT(1)      NOT NULL DEFAULT 1,
    created_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE  KEY uq_livres_isbn    (isbn),
    UNIQUE  KEY uq_livres_isbn13  (isbn13),
    KEY         idx_livres_titre  (titre),
    KEY         fk_livres_categorie (categorie_id),

    CONSTRAINT fk_livres_categorie
        FOREIGN KEY (categorie_id) REFERENCES categories (id)
        ON DELETE SET NULL ON UPDATE CASCADE,

    CONSTRAINT chk_livres_exemplaires
        CHECK (exemplaires_dispo <= exemplaires_total)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. LIVRES ↔ AUTEURS  (relation n:m)
-- ------------------------------------------------------------
CREATE TABLE livres_auteurs (
    livre_id    INT UNSIGNED    NOT NULL,
    auteur_id   INT UNSIGNED    NOT NULL,
    role        ENUM('principal','coauteur','traducteur','editeur_scientifique')
                                NOT NULL DEFAULT 'principal',
    ordre       TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Ordre d\'affichage',

    PRIMARY KEY (livre_id, auteur_id),
    KEY fk_la_auteur (auteur_id),

    CONSTRAINT fk_la_livre
        FOREIGN KEY (livre_id)  REFERENCES livres  (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_la_auteur
        FOREIGN KEY (auteur_id) REFERENCES auteurs (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. UTILISATEURS
-- ------------------------------------------------------------
CREATE TABLE utilisateurs (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    nom             VARCHAR(100)    NOT NULL,
    prenom          VARCHAR(100)    NOT NULL,
    email           VARCHAR(180)    NOT NULL,
    mot_de_passe    VARCHAR(255)    NOT NULL COMMENT 'Hash bcrypt',
    role            ENUM('admin','bibliothecaire','utilisateur')
                                    NOT NULL DEFAULT 'utilisateur',
    avatar          VARCHAR(255)    NULL,
    telephone       VARCHAR(20)     NULL,
    adresse         TEXT            NULL,
    date_naissance  DATE            NULL,
    est_actif       TINYINT(1)      NOT NULL DEFAULT 1,
    email_verifie   TINYINT(1)      NOT NULL DEFAULT 0,
    token_verification VARCHAR(100) NULL,
    token_reset     VARCHAR(100)    NULL,
    token_reset_expire DATETIME     NULL,
    dernier_connexion  DATETIME     NULL,
    tentatives_echouees TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bloque_jusqua      DATETIME     NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE  KEY uq_utilisateurs_email (email),
    KEY         idx_utilisateurs_role  (role),
    KEY         idx_utilisateurs_actif (est_actif)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6b. TOKENS DE RAPPEL (Se souvenir de moi)
-- ------------------------------------------------------------
CREATE TABLE tokens_rappel (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    utilisateur_id  INT UNSIGNED    NOT NULL,
    selector        CHAR(12)        NOT NULL,
    hashed_validator CHAR(64)       NOT NULL,
    expires_at      DATETIME        NOT NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_tokens_rappel_selector (selector),
    KEY fk_tokens_rappel_user (utilisateur_id),

    CONSTRAINT fk_tokens_rappel_user
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. EMPRUNTS
-- ------------------------------------------------------------
CREATE TABLE emprunts (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    livre_id        INT UNSIGNED    NOT NULL,
    utilisateur_id  INT UNSIGNED    NOT NULL,
    statut          ENUM('en_cours','rendu','en_retard','perdu')
                                    NOT NULL DEFAULT 'en_cours',
    date_emprunt    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_retour_prevue DATE         NOT NULL,
    date_retour_effective DATE      NULL,
    renouvellements TINYINT UNSIGNED NOT NULL DEFAULT 0,
    note_utilisateur TINYINT UNSIGNED NULL COMMENT 'Note de 1 à 5',
    commentaire     TEXT            NULL,
    traite_par      INT UNSIGNED    NULL COMMENT 'Bibliothécaire ayant validé',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_emprunts_statut  (statut),
    KEY idx_emprunts_dates   (date_emprunt, date_retour_prevue),
    KEY fk_emprunts_livre    (livre_id),
    KEY fk_emprunts_user     (utilisateur_id),
    KEY fk_emprunts_traite   (traite_par),

    CONSTRAINT fk_emprunts_livre
        FOREIGN KEY (livre_id)        REFERENCES livres        (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_emprunts_user
        FOREIGN KEY (utilisateur_id)  REFERENCES utilisateurs  (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_emprunts_traite
        FOREIGN KEY (traite_par)      REFERENCES utilisateurs  (id) ON DELETE SET NULL ON UPDATE CASCADE,

    CONSTRAINT chk_note_utilisateur
        CHECK (note_utilisateur IS NULL OR note_utilisateur BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. RÉSERVATIONS
-- ------------------------------------------------------------
CREATE TABLE reservations (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    livre_id        INT UNSIGNED    NOT NULL,
    utilisateur_id  INT UNSIGNED    NOT NULL,
    statut          ENUM('en_attente','disponible','annulee','expiree','confirmee')
                                    NOT NULL DEFAULT 'en_attente',
    date_reservation DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_disponible DATETIME        NULL COMMENT 'Date où le livre est devenu dispo',
    date_expiration DATETIME        NULL COMMENT 'Délai pour venir chercher le livre',
    position_file   SMALLINT UNSIGNED NULL COMMENT 'Position dans la liste d\'attente',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    -- Un utilisateur ne peut réserver le même livre qu'une seule fois à la fois
    UNIQUE KEY uq_reservation_active (livre_id, utilisateur_id, statut),
    KEY idx_reservations_statut (statut),
    KEY fk_reservations_livre   (livre_id),
    KEY fk_reservations_user    (utilisateur_id),

    CONSTRAINT fk_reservations_livre
        FOREIGN KEY (livre_id)       REFERENCES livres       (id) ON DELETE CASCADE  ON UPDATE CASCADE,
    CONSTRAINT fk_reservations_user
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id) ON DELETE CASCADE  ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. AMENDES  (pénalités de retard)
-- ------------------------------------------------------------
CREATE TABLE amendes (
    id              INT UNSIGNED        NOT NULL AUTO_INCREMENT,
    emprunt_id      INT UNSIGNED        NOT NULL,
    utilisateur_id  INT UNSIGNED        NOT NULL,
    montant         DECIMAL(8,2)        NOT NULL DEFAULT 0.00,
    motif           VARCHAR(255)        NOT NULL DEFAULT 'Retard de retour',
    statut          ENUM('impayee','payee','annulee') NOT NULL DEFAULT 'impayee',
    date_creation   DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_paiement   DATETIME            NULL,
    created_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY fk_amendes_emprunt (emprunt_id),
    KEY fk_amendes_user    (utilisateur_id),
    KEY idx_amendes_statut (statut),

    CONSTRAINT fk_amendes_emprunt
        FOREIGN KEY (emprunt_id)     REFERENCES emprunts     (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_amendes_user
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  DONNÉES INITIALES
-- ============================================================

-- Catégories de base
INSERT INTO categories (nom, slug) VALUES
    ('Roman',           'roman'),
    ('Science-Fiction',  'science-fiction'),
    ('Policier',         'policier'),
    ('Histoire',         'histoire'),
    ('Sciences',         'sciences'),
    ('Informatique',     'informatique'),
    ('Jeunesse',         'jeunesse'),
    ('Biographie',       'biographie');

-- Compte administrateur par défaut
-- Mot de passe : Admin@1234  (à changer immédiatement !)
-- Hash bcrypt généré avec password_hash('Admin@1234', PASSWORD_BCRYPT)
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, est_actif, email_verifie)
VALUES (
    'Admin',
    'Système',
    'admin@bibliotheque.local',
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- Admin@1234
    'admin',
    1,
    1
);

SET FOREIGN_KEY_CHECKS = 1;
