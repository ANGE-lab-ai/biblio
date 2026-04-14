-- Création table profiles
CREATE TABLE IF NOT EXISTS `profiles` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `nom` varchar(100) NOT NULL COMMENT 'Nom du profil (public, cadre, comptable, etc)',
  `description` text DEFAULT NULL,
  `est_actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  UNIQUE KEY `uk_profile_nom` (`nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Création table profile_permissions (permissions par profil)
CREATE TABLE IF NOT EXISTS `profile_permissions` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `profile_id` int(10) UNSIGNED NOT NULL,
  `permission_type` enum('visiblite','emprunt','lecture') NOT NULL COMMENT 'Type de permission',
  `description` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  UNIQUE KEY `uk_profile_permission` (`profile_id`, `permission_type`),
  FOREIGN KEY `fk_profile_permissions_profile` (`profile_id`) REFERENCES `profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Création table livre_profiles (profils autorisés par livre)
CREATE TABLE IF NOT EXISTS `livre_profiles` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `livre_id` int(10) UNSIGNED NOT NULL,
  `profile_id` int(10) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  UNIQUE KEY `uk_livre_profile` (`livre_id`, `profile_id`),
  FOREIGN KEY `fk_livre_profiles_livre` (`livre_id`) REFERENCES `livres` (`id`) ON DELETE CASCADE,
  FOREIGN KEY `fk_livre_profiles_profile` (`profile_id`) REFERENCES `profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ajout de colonne profile_id à la table utilisateurs
ALTER TABLE `utilisateurs` 
ADD COLUMN `profile_id` int(10) UNSIGNED DEFAULT NULL AFTER `role`,
ADD FOREIGN KEY `fk_utilisateurs_profile` (`profile_id`) REFERENCES `profiles` (`id`) ON DELETE SET NULL;

-- Données initiales : profils et permissions
INSERT INTO `profiles` (`nom`, `description`, `est_actif`) VALUES
('public', 'Profil public avec accès à tous les livres publics', 1),
('cadre', 'Profil cadre avec accès aux livres réservés aux cadres', 1),
('comptable', 'Profil comptable avec accès aux livres comptables', 1),
('admin_interne', 'Profil administrateur interne', 1);

-- Permissions pour le profil public
INSERT INTO `profile_permissions` (`profile_id`, `permission_type`, `description`) 
SELECT id, 'visiblite', 'Voir les livres' FROM profiles WHERE nom = 'public'
UNION ALL
SELECT id, 'emprunt', 'Emprunter les livres physiques' FROM profiles WHERE nom = 'public'
UNION ALL
SELECT id, 'lecture', 'Lire les ebooks' FROM profiles WHERE nom = 'public';

-- Permissions pour le profil cadre
INSERT INTO `profile_permissions` (`profile_id`, `permission_type`, `description`) 
SELECT id, 'visiblite', 'Voir les livres' FROM profiles WHERE nom = 'cadre'
UNION ALL
SELECT id, 'emprunt', 'Emprunter les livres physiques' FROM profiles WHERE nom = 'cadre'
UNION ALL
SELECT id, 'lecture', 'Lire les ebooks' FROM profiles WHERE nom = 'cadre';

-- Permissions pour le profil comptable
INSERT INTO `profile_permissions` (`profile_id`, `permission_type`, `description`) 
SELECT id, 'visiblite', 'Voir les livres' FROM profiles WHERE nom = 'comptable'
UNION ALL
SELECT id, 'emprunt', 'Emprunter les livres physiques' FROM profiles WHERE nom = 'comptable'
UNION ALL
SELECT id, 'lecture', 'Lire les ebooks' FROM profiles WHERE nom = 'comptable';

-- Permissions pour admin_interne (tous les accès)
INSERT INTO `profile_permissions` (`profile_id`, `permission_type`, `description`) 
SELECT id, 'visiblite', 'Voir les livres' FROM profiles WHERE nom = 'admin_interne'
UNION ALL
SELECT id, 'emprunt', 'Emprunter les livres physiques' FROM profiles WHERE nom = 'admin_interne'
UNION ALL
SELECT id, 'lecture', 'Lire les ebooks' FROM profiles WHERE nom = 'admin_interne';
