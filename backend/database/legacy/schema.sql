-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Hôte : ghostyfrplprod.mysql.db
-- Généré le : lun. 30 nov. 2026 à 11:48
-- Version du serveur : 8.0.46-37
-- Version de PHP : 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `ghostyfrplprod`
--
CREATE DATABASE IF NOT EXISTS `ghostyfrplprod` DEFAULT CHARACTER SET latin1 COLLATE latin1_swedish_ci;
USE `ghostyfrplprod`;

-- --------------------------------------------------------

--
-- Structure de la table `t_alerte`
--

CREATE TABLE `t_alerte` (
  `ale_id` int NOT NULL,
  `ale_intitule` varchar(500) COLLATE utf8mb3_unicode_ci NOT NULL,
  `ale_modo` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `t_commentaire`
--

CREATE TABLE `t_commentaire` (
  `com_id` tinyint NOT NULL,
  `com_id_posteur` tinyint NOT NULL,
  `com_id_oeuvre` int NOT NULL,
  `com_commentaire` text COLLATE utf8mb3_unicode_ci NOT NULL,
  `com_date` datetime NOT NULL,
  `com_id_parent` tinyint DEFAULT '0',
  `com_id_reponse` int NOT NULL DEFAULT '0',
  `com_nb_reponse` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `t_config_lecture`
--

CREATE TABLE `t_config_lecture` (
  `conf_id` int NOT NULL,
  `conf_id_user` int NOT NULL,
  `conf_div_width` int NOT NULL,
  `conf_font_size` int NOT NULL,
  `conf_font_family` int NOT NULL,
  `conf_supp` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `t_cumule_point`
--

CREATE TABLE `t_cumule_point` (
  `cum_id` int NOT NULL,
  `cum_id_auteur` int NOT NULL,
  `cum_id_genre` int NOT NULL DEFAULT '0',
  `cum_point` int NOT NULL DEFAULT '0',
  `cum_type` int NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `t_favoris`
--

CREATE TABLE `t_favoris` (
  `fav_id` int NOT NULL,
  `fav_statut` tinyint(1) NOT NULL DEFAULT '1',
  `fav_id_user` int NOT NULL,
  `fav_id_roman` int NOT NULL,
  `fav_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fav_new` tinyint NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `t_genre`
--

CREATE TABLE `t_genre` (
  `gen_id` int NOT NULL,
  `gen_genre` varchar(255) COLLATE utf8mb3_unicode_ci NOT NULL,
  `gen_accueil` int NOT NULL,
  `gen_nom_modif` varchar(255) COLLATE utf8mb3_unicode_ci NOT NULL,
  `gen_date_modif` date NOT NULL,
  `gen_supplogiq` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `t_history`
--

CREATE TABLE `t_history` (
  `his_id` int NOT NULL,
  `his_id_oeuvre` int NOT NULL,
  `his_contenu` text NOT NULL,
  `his_nb_modif` int NOT NULL,
  `his_branche` int NOT NULL,
  `his_date` datetime NOT NULL,
  `his_supp` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `t_modif`
--

CREATE TABLE `t_modif` (
  `mod_id` int NOT NULL,
  `mod_id_oeuvre` int NOT NULL,
  `mod_action` varchar(10) COLLATE utf8mb3_unicode_ci NOT NULL,
  `mod_key` char(1) COLLATE utf8mb3_unicode_ci NOT NULL,
  `mod_position` int NOT NULL,
  `mod_date` date NOT NULL,
  `mod_supp` int NOT NULL DEFAULT '0'
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `t_notification`
--

CREATE TABLE `t_notification` (
  `not_id` int NOT NULL,
  `not_id_user` int NOT NULL,
  `not_notification` varchar(5000) COLLATE utf8mb3_unicode_ci NOT NULL,
  `not_type` int NOT NULL,
  `not_statut` tinyint(1) NOT NULL DEFAULT '0',
  `not_new` tinyint(1) NOT NULL DEFAULT '1',
  `not_date` date NOT NULL,
  `not_date_supp` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `t_oeuvre`
--

CREATE TABLE `t_oeuvre` (
  `oeu_ID` int NOT NULL,
  `oeu_titre` varchar(255) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `oeu_contenu` text COLLATE utf8mb3_unicode_ci NOT NULL,
  `oeu_resume` varchar(500) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `oeu_order` int NOT NULL,
  `oeu_end` tinyint(1) NOT NULL DEFAULT '0',
  `oeu_nb_modif` int NOT NULL DEFAULT '0',
  `oeu_nb_com` int NOT NULL DEFAULT '0',
  `oeu_ID_auteur` int NOT NULL,
  `oeu_ID_roman` int NOT NULL,
  `oeu_vote` int NOT NULL DEFAULT '0',
  `oeu_nb_vote` int NOT NULL DEFAULT '0',
  `oeu_type` int NOT NULL,
  `oeu_statut` tinyint(1) NOT NULL DEFAULT '2',
  `oeu_date_statut` date NOT NULL,
  `oeu_date_publi` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `t_point`
--

CREATE TABLE `t_point` (
  `poi_id` int NOT NULL,
  `poi_id_user` int NOT NULL,
  `poi_id_oeuvre` int NOT NULL,
  `poi_point` int NOT NULL,
  `poi_debut` tinyint(1) NOT NULL DEFAULT '0',
  `poi_fin` tinyint(1) NOT NULL DEFAULT '0',
  `poi_type` int NOT NULL,
  `poi_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `t_rapport`
--

CREATE TABLE `t_rapport` (
  `rap_id` int NOT NULL,
  `rap_id_user` int NOT NULL,
  `rap_id_oeuvre` int NOT NULL,
  `rap_id_cause` int NOT NULL,
  `rap_rapport` text COLLATE utf8mb3_unicode_ci,
  `rap_id_sanction` int NOT NULL,
  `rap_id_type` int NOT NULL,
  `rap_id_modo` int NOT NULL,
  `rap_date_sanction` date DEFAULT NULL,
  `rap_date_redaction` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `t_roman`
--

CREATE TABLE `t_roman` (
  `rom_id` int NOT NULL,
  `rom_titre` varchar(250) COLLATE utf8mb3_unicode_ci NOT NULL,
  `rom_id_cover` int DEFAULT '0',
  `rom_id_auteur` int NOT NULL,
  `rom_id_genre` int NOT NULL,
  `rom_nb_suite` int NOT NULL DEFAULT '0',
  `rom_favoris` int NOT NULL DEFAULT '0',
  `rom_vote` int NOT NULL DEFAULT '0',
  `rom_nb_vote` int NOT NULL DEFAULT '0',
  `rom_statut` tinyint NOT NULL DEFAULT '0',
  `rom_date_statut` date NOT NULL,
  `rom_date_publi` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `t_signalement`
--

CREATE TABLE `t_signalement` (
  `sig_id` int NOT NULL,
  `sig_id_oeuvre` tinyint NOT NULL,
  `sig_id_poster` int NOT NULL,
  `sig_id_cause` int NOT NULL,
  `sig_description` varchar(500) COLLATE utf8mb3_unicode_ci NOT NULL,
  `sig_statut` int NOT NULL DEFAULT '0',
  `sig_date_statut` date DEFAULT NULL,
  `sig_date_signalement` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `t_user`
--

CREATE TABLE `t_user` (
  `use_id` int NOT NULL,
  `use_pseudo` varchar(50) COLLATE utf8mb3_unicode_ci NOT NULL,
  `use_mail` varchar(255) COLLATE utf8mb3_unicode_ci NOT NULL,
  `use_nom` varchar(255) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `use_prenom` varchar(255) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `use_birth` date DEFAULT NULL,
  `use_banque` varchar(255) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `use_iban` varchar(34) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `use_photo` varchar(500) COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'photo_default.jpg',
  `use_notif` tinyint(1) NOT NULL DEFAULT '1',
  `use_mdp` varchar(255) COLLATE utf8mb3_unicode_ci NOT NULL,
  `use_cle` varchar(255) COLLATE utf8mb3_unicode_ci NOT NULL,
  `use_droit` int NOT NULL DEFAULT '0',
  `use_brouillon` int NOT NULL DEFAULT '0',
  `use_new_message` int NOT NULL DEFAULT '0',
  `use_avertissement` int NOT NULL DEFAULT '0',
  `use_nom_modif` varchar(255) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `use_date_modif` datetime DEFAULT NULL,
  `use_supplogiq` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `t_vote`
--

CREATE TABLE `t_vote` (
  `vot_id` bigint NOT NULL,
  `vot_id_user` int NOT NULL,
  `vot_id_roman` int NOT NULL,
  `vot_id_oeuvre` int NOT NULL,
  `vot_vote` int NOT NULL,
  `vot_type` int NOT NULL,
  `vot_statut` tinyint NOT NULL DEFAULT '0',
  `vot_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `t_alerte`
--
ALTER TABLE `t_alerte`
  ADD PRIMARY KEY (`ale_id`);

--
-- Index pour la table `t_commentaire`
--
ALTER TABLE `t_commentaire`
  ADD PRIMARY KEY (`com_id`);

--
-- Index pour la table `t_config_lecture`
--
ALTER TABLE `t_config_lecture`
  ADD PRIMARY KEY (`conf_id`);

--
-- Index pour la table `t_cumule_point`
--
ALTER TABLE `t_cumule_point`
  ADD PRIMARY KEY (`cum_id`);

--
-- Index pour la table `t_favoris`
--
ALTER TABLE `t_favoris`
  ADD PRIMARY KEY (`fav_id`);

--
-- Index pour la table `t_genre`
--
ALTER TABLE `t_genre`
  ADD PRIMARY KEY (`gen_id`);

--
-- Index pour la table `t_history`
--
ALTER TABLE `t_history`
  ADD PRIMARY KEY (`his_id`);

--
-- Index pour la table `t_modif`
--
ALTER TABLE `t_modif`
  ADD PRIMARY KEY (`mod_id`);

--
-- Index pour la table `t_notification`
--
ALTER TABLE `t_notification`
  ADD PRIMARY KEY (`not_id`);

--
-- Index pour la table `t_oeuvre`
--
ALTER TABLE `t_oeuvre`
  ADD PRIMARY KEY (`oeu_ID`),
  ADD KEY `cha_ID_auteur` (`oeu_ID_auteur`);

--
-- Index pour la table `t_point`
--
ALTER TABLE `t_point`
  ADD PRIMARY KEY (`poi_id`);

--
-- Index pour la table `t_rapport`
--
ALTER TABLE `t_rapport`
  ADD PRIMARY KEY (`rap_id`);

--
-- Index pour la table `t_roman`
--
ALTER TABLE `t_roman`
  ADD PRIMARY KEY (`rom_id`);

--
-- Index pour la table `t_signalement`
--
ALTER TABLE `t_signalement`
  ADD PRIMARY KEY (`sig_id`);

--
-- Index pour la table `t_user`
--
ALTER TABLE `t_user`
  ADD PRIMARY KEY (`use_id`);

--
-- Index pour la table `t_vote`
--
ALTER TABLE `t_vote`
  ADD PRIMARY KEY (`vot_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `t_alerte`
--
ALTER TABLE `t_alerte`
  MODIFY `ale_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `t_commentaire`
--
ALTER TABLE `t_commentaire`
  MODIFY `com_id` tinyint NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `t_config_lecture`
--
ALTER TABLE `t_config_lecture`
  MODIFY `conf_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `t_cumule_point`
--
ALTER TABLE `t_cumule_point`
  MODIFY `cum_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `t_favoris`
--
ALTER TABLE `t_favoris`
  MODIFY `fav_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `t_genre`
--
ALTER TABLE `t_genre`
  MODIFY `gen_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `t_history`
--
ALTER TABLE `t_history`
  MODIFY `his_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `t_modif`
--
ALTER TABLE `t_modif`
  MODIFY `mod_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `t_notification`
--
ALTER TABLE `t_notification`
  MODIFY `not_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `t_oeuvre`
--
ALTER TABLE `t_oeuvre`
  MODIFY `oeu_ID` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `t_point`
--
ALTER TABLE `t_point`
  MODIFY `poi_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `t_rapport`
--
ALTER TABLE `t_rapport`
  MODIFY `rap_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `t_roman`
--
ALTER TABLE `t_roman`
  MODIFY `rom_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `t_signalement`
--
ALTER TABLE `t_signalement`
  MODIFY `sig_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `t_user`
--
ALTER TABLE `t_user`
  MODIFY `use_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `t_vote`
--
ALTER TABLE `t_vote`
  MODIFY `vot_id` bigint NOT NULL AUTO_INCREMENT;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `t_oeuvre`
--
ALTER TABLE `t_oeuvre`
  ADD CONSTRAINT `ID user` FOREIGN KEY (`oeu_ID_auteur`) REFERENCES `t_user` (`use_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
