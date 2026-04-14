-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : lun. 13 avr. 2026 à 02:50
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `biblio`
--

-- --------------------------------------------------------

--
-- Structure de la table `amendes`
--

CREATE TABLE `amendes` (
  `id` int(10) UNSIGNED NOT NULL,
  `emprunt_id` int(10) UNSIGNED NOT NULL,
  `utilisateur_id` int(10) UNSIGNED NOT NULL,
  `montant` decimal(8,2) NOT NULL DEFAULT 0.00,
  `motif` varchar(255) NOT NULL DEFAULT 'Retard de retour',
  `statut` enum('impayee','payee','annulee') NOT NULL DEFAULT 'impayee',
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_paiement` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `utilisateur_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `contexte` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `utilisateur_id`, `action`, `contexte`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 2, 'login_success', 'Utilisateur connecté: angel@biblio.ca', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:149.0) Gecko/20100101 Firefox/149.0', '2026-04-13 00:47:58');

-- --------------------------------------------------------

--
-- Structure de la table `auteurs`
--

CREATE TABLE `auteurs` (
  `id` int(10) UNSIGNED NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `biographie` text DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL COMMENT 'Chemin vers l''image',
  `nationalite` varchar(100) DEFAULT NULL,
  `date_naissance` date DEFAULT NULL,
  `date_deces` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `auteurs`
--

INSERT INTO `auteurs` (`id`, `prenom`, `nom`, `biographie`, `photo`, `nationalite`, `date_naissance`, `date_deces`, `created_at`, `updated_at`) VALUES
(1, 'KIYOSAKI', 'ROBERT T.', NULL, NULL, NULL, NULL, NULL, '2026-03-04 11:41:56', '2026-03-04 11:41:56'),
(2, 'Napoleon', 'Hill', NULL, NULL, NULL, NULL, NULL, '2026-03-04 11:47:08', '2026-03-04 11:47:08'),
(3, 'Mathieu', 'NEBRA', NULL, NULL, NULL, NULL, NULL, '2026-03-04 11:57:27', '2026-03-04 11:57:27'),
(4, 'OHADA', '', NULL, NULL, NULL, NULL, NULL, '2026-03-04 13:08:57', '2026-03-04 13:08:57'),
(5, 'KOUAME', 'Ange', NULL, NULL, NULL, NULL, NULL, '2026-03-07 10:36:38', '2026-03-07 10:36:38');

-- --------------------------------------------------------

--
-- Structure de la table `avis`
--

CREATE TABLE `avis` (
  `id` int(10) UNSIGNED NOT NULL,
  `livre_id` int(10) UNSIGNED NOT NULL,
  `utilisateur_id` int(10) UNSIGNED NOT NULL,
  `note` tinyint(3) UNSIGNED NOT NULL CHECK (`note` between 1 and 5),
  `commentaire` text DEFAULT NULL,
  `statut` enum('en_attente','approuve','rejete') DEFAULT 'en_attente',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `nom` varchar(100) NOT NULL,
  `slug` varchar(110) NOT NULL,
  `description` text DEFAULT NULL,
  `parent_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'Sous-catégorie (auto-référence)',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `categories`
--

INSERT INTO `categories` (`id`, `nom`, `slug`, `description`, `parent_id`, `created_at`, `updated_at`) VALUES
(1, 'Roman', 'roman', NULL, NULL, '2026-03-02 20:10:36', '2026-03-02 20:10:36'),
(2, 'Science-Fiction', 'science-fiction', NULL, NULL, '2026-03-02 20:10:36', '2026-03-02 20:10:36'),
(3, 'Policier', 'policier', NULL, NULL, '2026-03-02 20:10:36', '2026-03-02 20:10:36'),
(4, 'Histoire', 'histoire', NULL, NULL, '2026-03-02 20:10:36', '2026-03-02 20:10:36'),
(5, 'Sciences', 'sciences', NULL, NULL, '2026-03-02 20:10:36', '2026-03-02 20:10:36'),
(6, 'Informatique', 'informatique', NULL, NULL, '2026-03-02 20:10:36', '2026-03-02 20:10:36'),
(7, 'Jeunesse', 'jeunesse', NULL, NULL, '2026-03-02 20:10:36', '2026-03-02 20:10:36'),
(8, 'Biographie', 'biographie', NULL, NULL, '2026-03-02 20:10:36', '2026-03-02 20:10:36'),
(9, 'Finance', 'finance', '', NULL, '2026-03-04 11:49:36', '2026-03-04 11:49:36'),
(10, 'Developpement personnel', 'developpement-personnel', '', NULL, '2026-03-04 11:51:15', '2026-03-04 11:51:15'),
(11, 'Santé', 'sante', '', NULL, '2026-03-04 11:51:39', '2026-03-04 11:51:39'),
(12, 'Education financière', 'education-financiere', '', NULL, '2026-03-04 11:52:16', '2026-03-04 11:52:16'),
(14, 'Bien être', 'bien-etre', '', NULL, '2026-03-07 10:53:32', '2026-03-07 10:53:32');

-- --------------------------------------------------------

--
-- Structure de la table `emprunts`
--

CREATE TABLE `emprunts` (
  `id` int(10) UNSIGNED NOT NULL,
  `livre_id` int(10) UNSIGNED NOT NULL,
  `utilisateur_id` int(10) UNSIGNED NOT NULL,
  `statut` enum('en_attente','en_cours','en_retard','rendu','retour_demande','perdu') NOT NULL DEFAULT 'en_cours',
  `date_emprunt` datetime NOT NULL DEFAULT current_timestamp(),
  `date_retour_prevue` date NOT NULL,
  `date_retour_effective` date DEFAULT NULL,
  `renouvellements` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `note_utilisateur` tinyint(3) UNSIGNED DEFAULT NULL COMMENT 'Note de 1 à 5',
  `commentaire` text DEFAULT NULL,
  `traite_par` int(10) UNSIGNED DEFAULT NULL COMMENT 'Bibliothécaire ayant validé',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Structure de la table `favoris`
--

CREATE TABLE `favoris` (
  `id` int(10) UNSIGNED NOT NULL,
  `utilisateur_id` int(10) UNSIGNED NOT NULL,
  `livre_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `livres`
--

CREATE TABLE `livres` (
  `id` int(10) UNSIGNED NOT NULL,
  `titre` varchar(255) NOT NULL,
  `isbn` varchar(20) DEFAULT NULL,
  `isbn13` varchar(17) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `couverture` varchar(255) DEFAULT NULL COMMENT 'Chemin vers l''image de couverture',
  `categorie_id` int(10) UNSIGNED DEFAULT NULL,
  `date_publication` date DEFAULT NULL,
  `editeur` varchar(150) DEFAULT NULL,
  `langue` char(5) NOT NULL DEFAULT 'fr',
  `nombre_pages` smallint(5) UNSIGNED DEFAULT NULL,
  `exemplaires_total` tinyint(3) UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Nb total d''exemplaires physiques',
  `exemplaires_dispo` tinyint(3) UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Nb disponibles à l''emprunt',
  `fichier_numerique` varchar(255) DEFAULT NULL COMMENT 'Chemin vers le PDF/ePub',
  `est_numerique` tinyint(1) NOT NULL DEFAULT 0,
  `est_mis_en_avant` tinyint(1) NOT NULL DEFAULT 0,
  `est_actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Déchargement des données de la table `livres`
--

INSERT INTO `livres` (`id`, `titre`, `isbn`, `isbn13`, `description`, `couverture`, `categorie_id`, `date_publication`, `editeur`, `langue`, `nombre_pages`, `exemplaires_total`, `exemplaires_dispo`, `fichier_numerique`, `est_numerique`, `est_mis_en_avant`, `est_actif`, `created_at`, `updated_at`) VALUES
(1, 'Père riche, Père pauvre', '289225955X', '978-2892259551', 'Père riche, Père pauvre – un livre qui :\r\nBrise le mythe selon lequel il faut gagner beaucoup d\'argent pour devenir riche.\r\nRemet en question cette croyance voulant que votre maison est un actif.\r\nExplique aux parents pourquoi ils ne doivent pas se fier au système d\'éducation pour enseigner les rudiments de l\'argent à leurs enfants.\r\nVous enseigne ce qu\'il faut enseigner à vos enfants afin qu\'ils connaissent plus tard la réussite financière.\r\nCette édition comprend 9 sections de séances d\'étude que vous pourrez utiliser comme guides pendant vos lectures, vos relectures, vos discussions et votre étude de cet ouvrage avec vos amis.', '/uploads/couvertures/book_69a80c747c40e8.51252181.jpg', 1, '2017-12-01', 'Un monde different', 'fr', 336, 1, 1, NULL, 0, 0, 1, '2026-03-04 11:41:56', '2026-04-11 16:26:25'),
(2, 'Réfléchissez et devenez riche', '9782922405309', '978-2922405309', 'Grâce aux révélations qu\'il contient, découvrez des moyens concrets de multiplier vos richesses. Vous serez ébahi de la facilité avec laquelle vous surmonterez les obstacles qui vous ont jusqu\'ici tenu loin de la prospérité. Soixante millions de lecteurs de partout dans le monde le savent déjà !\r\n\r\nDes milliers de personnes se sont enrichies en mettant en pratique l\'illustre philosophie exposée dans le présent ouvrage. Ses secrets sont aussi actuels et pratiques qu\'au moment de sa première parution, en 1937. La présente édition offre des philosophies et des formules de réussite à tous ceux qui désirent ardemment faire de l\'argent et jouir de la riche satisfaction spirituelle qui accompagne l\'accomplissement de soi.\r\n\r\nRéfléchissez et devenez riche est avant tout un guide pratique qui divulgue la magie de la direction de soi, de la planification organisée, de l\'autosuggestion, de l\'association de \" grands esprits \", d\'un système d\'analyse de soi incroyablement révélateur, de plans détaillés pour la vente de services personnalisés, de même qu\'une panoplie d\'autres aides tirées de l\'expérience de grands hommes qui en ont prouvé la valeur.\r\n\r\nParmi les richesses à votre portée, certaines ne sont pas quantifiables en argent. Il suffit de penser aux amitiés durables, aux relations familiales harmonieuses, à la sympathie et à la compréhension entre partenaires d\'affaires, et à l\'harmonie intérieure qui procure la paix de l\'esprit, dont la valeur n\'est autre que spirituelle.\r\n\r\nLa philosophie que propose Réfléchissez et devenez riche vous aidera à vous attirer ces choses nobles qui n\'appartiennent qu\'à ceux qui sont prêts à les recevoir, et à en jouir. Lorsque vous appliquerez cette philosophie, soyez prêt, puisque vous ferez l\'expérience d\'une vie transformée qui atténuera non seulement les épreuves et les tensions de la vie, mais encore qui vous préparera à jouir d\'abondantes richesses matérielles.', '/uploads/couvertures/book_69a80dac2c4881.97307784.jpg', 9, '0000-00-00', '', 'fr', 254, 1, 1, NULL, 0, 0, 1, '2026-03-04 11:47:08', '2026-04-12 10:50:47'),
(3, 'Concevez votre site web avec PHP et MySQL', '2212674759', '978-2212674750', 'Vous connaissez le HTML et vous avez toujours rêvé de créer un site web dynamique, avec votre propre blog, vos forums et votre espace membres ? Ne cherchez plus ! Découvrez dans ce livre dédié aux débutants comment utiliser les langages les plus célèbres du web dynamique : PHP et MySQL.', '/uploads/couvertures/book_69a810174d5646.66858902.jpg', 6, '2017-11-02', 'EYROLLES', 'fr', 398, 2, 1, NULL, 0, 0, 1, '2026-03-04 11:57:27', '2026-04-12 13:28:48'),
(4, 'ACTE UNIFORME PORTANT ORGANISATION DES PROCÉDURES SIMPLIFIÉES DE RECOUVREMENT ET DES VOIES D\'EXÉCUTION', '2409041485', '978-2409041488', '', '/uploads/couvertures/book_69a90b56f13f43.00586019.png', 12, '2023-11-13', 'OHADA', 'fr', 122, 255, 255, '/private/ebooks/ebook_69a90b56f16ae9.16670858.pdf', 1, 0, 1, '2026-03-04 13:44:30', '2026-03-11 10:12:20'),
(5, 'Réussir sa vie professionnelle', '', '978-2892259553', 'Prendre sa vie professionnelle car elle dépend profondement de la vie sociale', '/uploads/couvertures/book_69abf1a61576d7.91350059.jpg', 12, '2023-12-01', 'ANGEL CORP', 'fr', 145, 255, 255, '/private/ebooks/ebook_69abf1a615a844.74917658.pdf', 1, 0, 1, '2026-03-07 10:36:38', '2026-03-07 10:36:38'),
(7, 'Introduction à l\'Algorithmique', '978-2892259557', NULL, '', '/uploads/couvertures/book_69da59109fe6c6.04756060.png', 6, '2020-02-01', '', 'fr', 47, 255, 255, '/private/ebooks/ebook_69da5910a02a81.50229664.pdf', 1, 0, 1, '2026-04-11 16:22:08', '2026-04-12 12:08:56'),
(10, 'Architecture des ordinateurs', NULL, NULL, '', NULL, 6, '2008-04-12', '', 'fr', 90, 255, 255, '/private/ebooks/ebook_69db6e592e39f0.29576680.pdf', 1, 0, 1, '2026-04-12 12:05:13', '2026-04-12 12:05:13');

-- --------------------------------------------------------

--
-- Structure de la table `livres_auteurs`
--

CREATE TABLE `livres_auteurs` (
  `livre_id` int(10) UNSIGNED NOT NULL,
  `auteur_id` int(10) UNSIGNED NOT NULL,
  `role` enum('principal','coauteur','traducteur','editeur_scientifique') NOT NULL DEFAULT 'principal',
  `ordre` tinyint(3) UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Ordre d''affichage'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `livres_auteurs`
--

INSERT INTO `livres_auteurs` (`livre_id`, `auteur_id`, `role`, `ordre`) VALUES
(1, 1, 'principal', 1),
(2, 2, 'principal', 1),
(3, 3, 'principal', 1),
(4, 4, 'principal', 1),
(5, 5, 'principal', 1),
(7, 5, 'principal', 1),
(10, 5, 'principal', 1);

-- --------------------------------------------------------

--
-- Structure de la table `livre_profiles`
--

CREATE TABLE `livre_profiles` (
  `id` int(10) UNSIGNED NOT NULL,
  `livre_id` int(10) UNSIGNED NOT NULL,
  `profile_id` int(10) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `livre_profiles`
--

INSERT INTO `livre_profiles` (`id`, `livre_id`, `profile_id`, `created_at`) VALUES
(6, 4, 1, '2026-03-11 11:10:35'),
(11, 2, 2, '2026-04-05 23:22:52'),
(12, 2, 1, '2026-04-05 23:22:52'),
(13, 1, 2, '2026-04-05 23:23:12'),
(14, 1, 1, '2026-04-05 23:23:12'),
(15, 5, 2, '2026-04-11 10:52:45'),
(16, 5, 1, '2026-04-11 10:52:45'),
(24, 10, 2, '2026-04-12 12:05:13'),
(25, 10, 1, '2026-04-12 12:05:13'),
(26, 7, 2, '2026-04-12 12:08:56'),
(27, 7, 1, '2026-04-12 12:08:56'),
(30, 3, 2, '2026-04-12 13:16:34'),
(31, 3, 1, '2026-04-12 13:16:34');

-- --------------------------------------------------------

--
-- Structure de la table `profiles`
--

CREATE TABLE `profiles` (
  `id` int(10) UNSIGNED NOT NULL,
  `nom` varchar(100) NOT NULL COMMENT 'Nom du profil (public, cadre, comptable, etc)',
  `description` text DEFAULT NULL,
  `est_actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `profiles`
--

INSERT INTO `profiles` (`id`, `nom`, `description`, `est_actif`, `created_at`, `updated_at`) VALUES
(1, 'public', 'Accès à tous les livres', 1, '2026-03-11 09:55:16', '2026-03-11 09:55:16'),
(2, 'admin', 'Administrateur profil', 1, '2026-03-11 09:56:05', '2026-03-11 09:56:05');

-- --------------------------------------------------------

--
-- Structure de la table `profile_permissions`
--

CREATE TABLE `profile_permissions` (
  `id` int(10) UNSIGNED NOT NULL,
  `profile_id` int(10) UNSIGNED NOT NULL,
  `permission_type` enum('visiblite','emprunt','lecture') NOT NULL COMMENT 'Type de permission',
  `description` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `profile_permissions`
--

INSERT INTO `profile_permissions` (`id`, `profile_id`, `permission_type`, `description`, `created_at`) VALUES
(1, 1, 'visiblite', '', '2026-03-11 09:55:16'),
(2, 1, 'emprunt', '', '2026-03-11 09:55:16'),
(3, 1, 'lecture', '', '2026-03-11 09:55:16'),
(4, 2, 'visiblite', '', '2026-03-11 09:56:05'),
(5, 2, 'emprunt', '', '2026-03-11 09:56:05'),
(6, 2, 'lecture', '', '2026-03-11 09:56:05');

-- --------------------------------------------------------

--
-- Structure de la table `reservations`
--

CREATE TABLE `reservations` (
  `id` int(10) UNSIGNED NOT NULL,
  `livre_id` int(10) UNSIGNED NOT NULL,
  `utilisateur_id` int(10) UNSIGNED NOT NULL,
  `statut` enum('en_attente','disponible','annulee','expiree','confirmee') NOT NULL DEFAULT 'en_attente',
  `date_reservation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_disponible` datetime DEFAULT NULL COMMENT 'Date où le livre est devenu dispo',
  `date_expiration` datetime DEFAULT NULL COMMENT 'Délai pour venir chercher le livre',
  `position_file` smallint(5) UNSIGNED DEFAULT NULL COMMENT 'Position dans la liste d''attente',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `tokens_rappel`
--

CREATE TABLE `tokens_rappel` (
  `id` int(10) UNSIGNED NOT NULL,
  `utilisateur_id` int(10) UNSIGNED NOT NULL,
  `selector` char(12) NOT NULL,
  `hashed_validator` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

CREATE TABLE `utilisateurs` (
  `id` int(10) UNSIGNED NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(180) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL COMMENT 'Hash bcrypt',
  `role` enum('admin','bibliothecaire','utilisateur') NOT NULL DEFAULT 'utilisateur',
  `profile_id` int(10) UNSIGNED DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `adresse` text DEFAULT NULL,
  `date_naissance` date DEFAULT NULL,
  `est_actif` tinyint(1) NOT NULL DEFAULT 1,
  `email_verifie` tinyint(1) NOT NULL DEFAULT 0,
  `token_verification` varchar(100) DEFAULT NULL,
  `token_reset` varchar(100) DEFAULT NULL,
  `token_reset_expire` datetime DEFAULT NULL,
  `dernier_connexion` datetime DEFAULT NULL,
  `tentatives_echouees` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `bloque_jusqua` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id`, `nom`, `prenom`, `email`, `mot_de_passe`, `role`, `profile_id`, `avatar`, `telephone`, `adresse`, `date_naissance`, `est_actif`, `email_verifie`, `token_verification`, `token_reset`, `token_reset_expire`, `dernier_connexion`, `tentatives_echouees`, `bloque_jusqua`, `created_at`, `updated_at`) VALUES
(1, 'Admin', 'Système', 'admin@bibliotheque.local', '$2y$10$nJ6h57ajxyWBDSj87jBOEOLi9Y61OCCiSaScdlxXU/GIu.YcZyKJW', 'admin', 2, '/uploads/avatars/avatar_1_1775989675.png', NULL, NULL, NULL, 1, 1, NULL, NULL, NULL, '2026-04-12 13:28:31', 0, NULL, '2026-03-02 20:10:36', '2026-04-12 13:28:31'),
(2, 'KOUAME', 'Ange', 'angel@biblio.ca', '$2y$10$iWdbFT7DoambC7OmhBLfM.dtvUKtbfHSt58fbe7X16NtialQa8k0S', 'bibliothecaire', 1, NULL, NULL, NULL, NULL, 1, 1, NULL, NULL, NULL, '2026-04-13 02:47:58', 0, NULL, '2026-03-07 10:40:37', '2026-04-13 02:47:58');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `amendes`
--
ALTER TABLE `amendes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_amendes_emprunt` (`emprunt_id`),
  ADD KEY `fk_amendes_user` (`utilisateur_id`),
  ADD KEY `idx_amendes_statut` (`statut`);

--
-- Index pour la table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `utilisateur_id` (`utilisateur_id`);

--
-- Index pour la table `auteurs`
--
ALTER TABLE `auteurs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_auteurs_nom` (`nom`,`prenom`);

--
-- Index pour la table `avis`
--
ALTER TABLE `avis`
  ADD PRIMARY KEY (`id`),
  ADD KEY `utilisateur_id` (`utilisateur_id`),
  ADD KEY `idx_livre_statut` (`livre_id`,`statut`);

--
-- Index pour la table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_categories_slug` (`slug`),
  ADD KEY `fk_categories_parent` (`parent_id`);

--
-- Index pour la table `emprunts`
--
ALTER TABLE `emprunts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_emprunts_statut` (`statut`),
  ADD KEY `idx_emprunts_dates` (`date_emprunt`,`date_retour_prevue`),
  ADD KEY `fk_emprunts_livre` (`livre_id`),
  ADD KEY `fk_emprunts_user` (`utilisateur_id`),
  ADD KEY `fk_emprunts_traite` (`traite_par`),
  ADD KEY `idx_emprunts_user_status` (`utilisateur_id`,`statut`);

--
-- Index pour la table `favoris`
--
ALTER TABLE `favoris`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_favori` (`utilisateur_id`,`livre_id`),
  ADD KEY `livre_id` (`livre_id`);

--
-- Index pour la table `livres`
--
ALTER TABLE `livres`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_livres_isbn` (`isbn`),
  ADD UNIQUE KEY `uq_livres_isbn13` (`isbn13`),
  ADD KEY `idx_livres_titre` (`titre`),
  ADD KEY `fk_livres_categorie` (`categorie_id`),
  ADD KEY `idx_livres_filter` (`categorie_id`,`est_actif`,`created_at`);
ALTER TABLE `livres` ADD FULLTEXT KEY `idx_livres_fulltext` (`titre`,`description`);

--
-- Index pour la table `livres_auteurs`
--
ALTER TABLE `livres_auteurs`
  ADD PRIMARY KEY (`livre_id`,`auteur_id`),
  ADD KEY `fk_la_auteur` (`auteur_id`);

--
-- Index pour la table `livre_profiles`
--
ALTER TABLE `livre_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_livre_profile` (`livre_id`,`profile_id`),
  ADD KEY `fk_livre_profiles_profile` (`profile_id`);

--
-- Index pour la table `profiles`
--
ALTER TABLE `profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_profile_nom` (`nom`);

--
-- Index pour la table `profile_permissions`
--
ALTER TABLE `profile_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_profile_permission` (`profile_id`,`permission_type`);

--
-- Index pour la table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_reservation_active` (`livre_id`,`utilisateur_id`,`statut`),
  ADD KEY `idx_reservations_statut` (`statut`),
  ADD KEY `fk_reservations_livre` (`livre_id`),
  ADD KEY `fk_reservations_user` (`utilisateur_id`);

--
-- Index pour la table `tokens_rappel`
--
ALTER TABLE `tokens_rappel`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tokens_rappel_selector` (`selector`),
  ADD KEY `fk_tokens_rappel_user` (`utilisateur_id`);

--
-- Index pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_utilisateurs_email` (`email`),
  ADD KEY `idx_utilisateurs_role` (`role`),
  ADD KEY `idx_utilisateurs_actif` (`est_actif`),
  ADD KEY `fk_utilisateurs_profile` (`profile_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `amendes`
--
ALTER TABLE `amendes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `auteurs`
--
ALTER TABLE `auteurs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `avis`
--
ALTER TABLE `avis`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT pour la table `emprunts`
--
ALTER TABLE `emprunts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `favoris`
--
ALTER TABLE `favoris`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `livres`
--
ALTER TABLE `livres`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `livre_profiles`
--
ALTER TABLE `livre_profiles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT pour la table `profiles`
--
ALTER TABLE `profiles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `profile_permissions`
--
ALTER TABLE `profile_permissions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `tokens_rappel`
--
ALTER TABLE `tokens_rappel`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `amendes`
--
ALTER TABLE `amendes`
  ADD CONSTRAINT `fk_amendes_emprunt` FOREIGN KEY (`emprunt_id`) REFERENCES `emprunts` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_amendes_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `avis`
--
ALTER TABLE `avis`
  ADD CONSTRAINT `avis_ibfk_1` FOREIGN KEY (`livre_id`) REFERENCES `livres` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `avis_ibfk_2` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `fk_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Contraintes pour la table `emprunts`
--
ALTER TABLE `emprunts`
  ADD CONSTRAINT `fk_emprunts_livre` FOREIGN KEY (`livre_id`) REFERENCES `livres` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_emprunts_traite` FOREIGN KEY (`traite_par`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_emprunts_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `favoris`
--
ALTER TABLE `favoris`
  ADD CONSTRAINT `favoris_ibfk_1` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favoris_ibfk_2` FOREIGN KEY (`livre_id`) REFERENCES `livres` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `livres`
--
ALTER TABLE `livres`
  ADD CONSTRAINT `fk_livres_categorie` FOREIGN KEY (`categorie_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Contraintes pour la table `livres_auteurs`
--
ALTER TABLE `livres_auteurs`
  ADD CONSTRAINT `fk_la_auteur` FOREIGN KEY (`auteur_id`) REFERENCES `auteurs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_la_livre` FOREIGN KEY (`livre_id`) REFERENCES `livres` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `livre_profiles`
--
ALTER TABLE `livre_profiles`
  ADD CONSTRAINT `fk_livre_profiles_livre` FOREIGN KEY (`livre_id`) REFERENCES `livres` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_livre_profiles_profile` FOREIGN KEY (`profile_id`) REFERENCES `profiles` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `profile_permissions`
--
ALTER TABLE `profile_permissions`
  ADD CONSTRAINT `fk_profile_permissions_profile` FOREIGN KEY (`profile_id`) REFERENCES `profiles` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `fk_reservations_livre` FOREIGN KEY (`livre_id`) REFERENCES `livres` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reservations_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `tokens_rappel`
--
ALTER TABLE `tokens_rappel`
  ADD CONSTRAINT `fk_tokens_rappel_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD CONSTRAINT `fk_utilisateurs_profile` FOREIGN KEY (`profile_id`) REFERENCES `profiles` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
