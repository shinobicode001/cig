-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : dim. 13 déc. 2026 à 03:51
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
-- Base de données : `gestion_etat_civil`
--

-- --------------------------------------------------------

--
-- Structure de la table `attestation_deces`
--

CREATE TABLE `attestation_deces` (
  `num_attestation_deces` int(11) NOT NULL,
  `date_delivrance_attestation` date NOT NULL,
  `id_bureau` int(11) NOT NULL,
  `num_acte_deces` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `attestation_deces`
--

INSERT INTO `attestation_deces` (`num_attestation_deces`, `date_delivrance_attestation`, `id_bureau`, `num_acte_deces`) VALUES
(1, '2026-11-09', 1, 1);

-- --------------------------------------------------------

--
-- Structure de la table `bureau_etat_civil`
--

CREATE TABLE `bureau_etat_civil` (
  `id_bureau` int(11) NOT NULL,
  `num_commune` varchar(20) NOT NULL,
  `nom_ville` varchar(100) NOT NULL,
  `id_commune` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `bureau_etat_civil`
--

INSERT INTO `bureau_etat_civil` (`id_bureau`, `num_commune`, `nom_ville`, `id_commune`) VALUES
(1, 'COM-001', 'Pikine', 1),
(4, 'COM-002', 'Guediawaye', 3);

-- --------------------------------------------------------

--
-- Structure de la table `certificat_deces`
--

CREATE TABLE `certificat_deces` (
  `num_certificat` int(11) NOT NULL,
  `date_de_delivrance` date NOT NULL,
  `nom_medecin` varchar(100) NOT NULL,
  `id_declarant` int(11) NOT NULL,
  `id_etablissement_sante` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `certificat_deces`
--

INSERT INTO `certificat_deces` (`num_certificat`, `date_de_delivrance`, `nom_medecin`, `id_declarant`, `id_etablissement_sante`) VALUES
(1, '2025-05-06', 'Dr Esther', 2, 2);

-- --------------------------------------------------------

--
-- Structure de la table `certificat_naissance`
--

CREATE TABLE `certificat_naissance` (
  `numero_certificat` int(11) NOT NULL,
  `date_de_delivrance` date NOT NULL,
  `id_declarant` int(11) NOT NULL,
  `id_etablissement_sante` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `certificat_naissance`
--

INSERT INTO `certificat_naissance` (`numero_certificat`, `date_de_delivrance`, `id_declarant`, `id_etablissement_sante`) VALUES
(1, '2025-07-25', 1, 1);

-- --------------------------------------------------------

--
-- Structure de la table `commune`
--

CREATE TABLE `commune` (
  `id_commune` int(11) NOT NULL,
  `nom_commune` varchar(100) NOT NULL,
  `id_departement` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `commune`
--

INSERT INTO `commune` (`id_commune`, `nom_commune`, `id_departement`) VALUES
(1, 'Dalifort', 2),
(2, 'Thiaroye-sur-mer', 2),
(3, 'Golf Sud', 3),
(4, 'Medina Gounass', 3),
(5, 'Rufisque Est', 1);

-- --------------------------------------------------------

--
-- Structure de la table `deces`
--

CREATE TABLE `deces` (
  `num_acte_deces` int(11) NOT NULL,
  `date_deces` date NOT NULL,
  `lieu_deces` varchar(150) NOT NULL,
  `id_registre` int(11) NOT NULL,
  `num_certificat` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `deces`
--

INSERT INTO `deces` (`num_acte_deces`, `date_deces`, `lieu_deces`, `id_registre`, `num_certificat`) VALUES
(1, '2025-02-10', 'ToubaOuakam', 1, 1);

-- --------------------------------------------------------

--
-- Structure de la table `declarant`
--

CREATE TABLE `declarant` (
  `id_declarant` int(11) NOT NULL,
  `nom_declarant` varchar(100) NOT NULL,
  `prenom_declarant` varchar(100) NOT NULL,
  `lien_parente` varchar(50) NOT NULL,
  `adresse` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `declarant`
--

INSERT INTO `declarant` (`id_declarant`, `nom_declarant`, `prenom_declarant`, `lien_parente`, `adresse`) VALUES
(1, 'Diop', 'Fatou Camara', 'Tutrice', 'Sedima'),
(2, 'Kane', 'Assane', 'Père', 'ToubaOuakam'),
(3, 'Mballo', 'Mamadou', 'Père', 'ToubaOuakam'),
(4, 'Sane', 'marie', 'Tutrice', 'almadie'),
(5, 'Saizonou', 'Esther', 'Tutrice', 'Amitie 3'),
(6, 'Thiam', 'Aliou', 'Tuteur', 'Amo 4'),
(7, 'Ba', 'Moustapha', 'Père', 'Medina'),
(8, '(<script>alert(\'Faille XSS détectée !\')</script>)', 'Emmanuel', 'Père', 'Cite royal');

-- --------------------------------------------------------

--
-- Structure de la table `departement`
--

CREATE TABLE `departement` (
  `id_departement` int(11) NOT NULL,
  `nom_departement` varchar(100) NOT NULL,
  `id_region` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `departement`
--

INSERT INTO `departement` (`id_departement`, `nom_departement`, `id_region`) VALUES
(1, 'Rufisque', 1),
(2, 'Pikine', 1),
(3, 'Guediawaye', 1),
(4, 'Keur Massar', 1);

-- --------------------------------------------------------

--
-- Structure de la table `enregistrement_nouveau_ne`
--

CREATE TABLE `enregistrement_nouveau_ne` (
  `num_enregistrement` int(11) NOT NULL,
  `nom_enfant` varchar(100) NOT NULL,
  `prenom_enfant` varchar(100) NOT NULL,
  `date_naissance` date NOT NULL,
  `ville_naissance` varchar(100) NOT NULL,
  `pays_naissance` varchar(100) NOT NULL,
  `nom_pere` varchar(100) NOT NULL,
  `prenom_pere` varchar(100) NOT NULL,
  `nom_mere` varchar(100) NOT NULL,
  `prenom_mere` varchar(100) NOT NULL,
  `prenom_grand_pere_paternel` varchar(100) NOT NULL,
  `prenom_grand_mere_paternelle` varchar(100) NOT NULL,
  `prenom_grand_mere_maternelle` varchar(100) NOT NULL,
  `prenom_grand_pere_maternel` varchar(100) NOT NULL,
  `id_registre` int(11) NOT NULL,
  `numero_certificat` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `enregistrement_nouveau_ne`
--

INSERT INTO `enregistrement_nouveau_ne` (`num_enregistrement`, `nom_enfant`, `prenom_enfant`, `date_naissance`, `ville_naissance`, `pays_naissance`, `nom_pere`, `prenom_pere`, `nom_mere`, `prenom_mere`, `prenom_grand_pere_paternel`, `prenom_grand_mere_paternelle`, `prenom_grand_mere_maternelle`, `prenom_grand_pere_maternel`, `id_registre`, `numero_certificat`) VALUES
(1, 'Kane', 'Mouhamed', '2025-07-25', 'Dakar', 'Senegal', 'Kane', 'Assane', 'Saizonou', 'Esther', 'Fallou', 'Mariama', 'Angel', 'Charles', 1, 1);

-- --------------------------------------------------------

--
-- Structure de la table `etablissement_sante`
--

CREATE TABLE `etablissement_sante` (
  `id_etablissement_sante` int(11) NOT NULL,
  `nom_etablissement` varchar(150) NOT NULL,
  `type_etablissement` varchar(50) NOT NULL,
  `adresse_etablissement` varchar(250) NOT NULL,
  `ville_etablissement` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `etablissement_sante`
--

INSERT INTO `etablissement_sante` (`id_etablissement_sante`, `nom_etablissement`, `type_etablissement`, `adresse_etablissement`, `ville_etablissement`) VALUES
(1, 'Hôpital Principal', 'Hôpital', 'Centre ville', 'Dakar'),
(2, 'Hôpital FANN', 'Hôpital', 'Point E', 'Dakar'),
(3, 'Hopital Roi Baudouin', 'Hôpital', 'guediawaye', 'Dakar'),
(4, 'Clinique de la Madeleine', 'Clinique', 'av. des diambars', 'Dakar');

-- --------------------------------------------------------

--
-- Structure de la table `extrait_naissance`
--

CREATE TABLE `extrait_naissance` (
  `num_extrait_naissance` int(11) NOT NULL,
  `date_delivrance_extrait` date NOT NULL,
  `id_bureau` int(11) NOT NULL,
  `num_enregistrement` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `extrait_naissance`
--

INSERT INTO `extrait_naissance` (`num_extrait_naissance`, `date_delivrance_extrait`, `id_bureau`, `num_enregistrement`) VALUES
(1, '2025-07-27', 1, 1);

-- --------------------------------------------------------

--
-- Structure de la table `journal_connexions`
--

CREATE TABLE `journal_connexions` (
  `id` int(11) NOT NULL,
  `id_utilisateur` int(11) DEFAULT NULL,
  `nom_utilisateur` varchar(100) NOT NULL,
  `evenement` varchar(30) NOT NULL,
  `adresse_ip` varchar(45) NOT NULL,
  `date_heure` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `journal_connexions`
--

INSERT INTO `journal_connexions` (`id`, `id_utilisateur`, `nom_utilisateur`, `evenement`, `adresse_ip`, `date_heure`) VALUES
(1, 3, 'assanekane', 'connexion_echouee', '::1', '2026-12-12 19:18:28'),
(2, 1, 'mamadoumballo', 'connexion_reussie', '::1', '2026-12-12 19:44:50'),
(3, 1, 'mamadoumballo', 'connexion_reussie', '::1', '2026-12-12 22:52:13'),
(4, 2, 'fatoucamaradiop', 'code_2fa_incorrect', '::1', '2026-12-12 22:54:25'),
(5, 2, 'fatoucamaradiop', 'connexion_reussie', '::1', '2026-12-12 22:54:37'),
(6, 1, 'mamadoumballo', 'connexion_reussie', '::1', '2026-12-12 23:03:40'),
(7, 1, 'mamadoumballo', 'code_2fa_incorrect', '::1', '2026-12-13 01:06:28'),
(8, 1, 'mamadoumballo', 'code_2fa_incorrect', '::1', '2026-12-13 01:06:31'),
(9, 1, 'mamadoumballo', 'code_2fa_incorrect', '::1', '2026-12-13 01:06:34'),
(10, 1, 'mamadoumballo', 'code_2fa_incorrect', '::1', '2026-12-13 01:06:38'),
(11, 1, 'mamadoumballo', 'code_2fa_incorrect', '::1', '2026-12-13 01:06:49'),
(12, 1, 'mamadoumballo', 'code_2fa_incorrect', '::1', '2026-12-13 01:06:53'),
(13, 1, 'mamadoumballo', 'connexion_reussie', '::1', '2026-12-13 01:07:09'),
(14, 1, 'mamadoumballo', 'connexion_echouee', '::1', '2026-12-13 01:07:33'),
(15, 1, 'mamadoumballo', 'connexion_echouee', '::1', '2026-12-13 01:07:39'),
(16, 1, 'mamadoumballo', 'connexion_echouee', '::1', '2026-12-13 01:07:42'),
(17, 1, 'mamadoumballo', 'connexion_echouee', '::1', '2026-12-13 01:07:45'),
(18, 1, 'mamadoumballo', 'connexion_echouee', '::1', '2026-12-13 01:07:48'),
(19, 1, 'mamadoumballo', 'connexion_reussie', '::1', '2026-12-13 01:14:53'),
(20, 1, 'mamadoumballo', 'connexion_reussie', '::1', '2026-12-13 01:21:55'),
(21, 1, 'mamadoumballo', 'connexion_reussie', '::1', '2026-12-13 01:23:30'),
(22, 1, 'mamadoumballo', 'connexion_reussie', '::1', '2026-12-13 01:23:51'),
(23, NULL, '\' OR \'1\'=\'1\' #', 'connexion_echouee', '::1', '2026-12-13 01:55:50'),
(24, NULL, '\' OR \'1\'=\'1\' #', 'connexion_echouee', '::1', '2026-12-13 01:58:00'),
(25, 1, 'mamadoumballo', 'connexion_reussie', '::1', '2026-12-13 01:58:12'),
(26, 2, 'fatoucamaradiop', 'connexion_reussie', '::1', '2026-12-13 02:00:20'),
(27, 4, 'esthersaizonou', 'connexion_reussie', '::1', '2026-12-13 02:04:11');

-- --------------------------------------------------------

--
-- Structure de la table `officier_etat_civil`
--

CREATE TABLE `officier_etat_civil` (
  `matricule_officier` varchar(30) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `date_prise_service` date NOT NULL,
  `id_bureau` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `officier_etat_civil`
--

INSERT INTO `officier_etat_civil` (`matricule_officier`, `nom`, `prenom`, `date_prise_service`, `id_bureau`) VALUES
('OFF-001', 'Mballo', 'Mamadou', '2025-01-15', 1),
('OFF-002', 'Kane', 'Assane', '2026-12-12', 4),
('OFF-003', 'Diop', 'Fatou Camara', '2026-01-11', 1),
('OFF-004', 'Saizonou', 'Esther', '2026-01-11', 4);

-- --------------------------------------------------------

--
-- Structure de la table `recevoir`
--

CREATE TABLE `recevoir` (
  `id_bureau` int(11) NOT NULL,
  `id_declarant` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `recevoir`
--

INSERT INTO `recevoir` (`id_bureau`, `id_declarant`) VALUES
(1, 3),
(1, 4),
(1, 5),
(1, 7),
(4, 2),
(4, 4),
(4, 6),
(4, 7),
(4, 8);

-- --------------------------------------------------------

--
-- Structure de la table `region`
--

CREATE TABLE `region` (
  `id_region` int(11) NOT NULL,
  `nom_region` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `region`
--

INSERT INTO `region` (`id_region`, `nom_region`) VALUES
(1, 'Dakar'),
(2, 'Thies');

-- --------------------------------------------------------

--
-- Structure de la table `registre`
--

CREATE TABLE `registre` (
  `id_registre` int(11) NOT NULL,
  `num_registre` int(11) NOT NULL,
  `annee` int(11) NOT NULL,
  `id_bureau` int(11) NOT NULL,
  `matricule_officier` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `registre`
--

INSERT INTO `registre` (`id_registre`, `num_registre`, `annee`, `id_bureau`, `matricule_officier`) VALUES
(1, 1, 2025, 1, 'OFF-001'),
(2, 1, 2025, 1, 'OFF-001'),
(3, 2, 2026, 4, 'OFF-002'),
(4, 2, 2026, 1, 'OFF-003');

-- --------------------------------------------------------

--
-- Structure de la table `tentatives_connexion`
--

CREATE TABLE `tentatives_connexion` (
  `id` int(11) NOT NULL,
  `nom_utilisateur` varchar(100) NOT NULL,
  `adresse_ip` varchar(45) NOT NULL,
  `nombre_echecs` int(11) NOT NULL DEFAULT 0,
  `blocage_jusqua` datetime DEFAULT NULL,
  `derniere_tentative` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `tentatives_connexion`
--

INSERT INTO `tentatives_connexion` (`id`, `nom_utilisateur`, `adresse_ip`, `nombre_echecs`, `blocage_jusqua`, `derniere_tentative`) VALUES
(1, 'assanekane', '::1', 1, NULL, '2026-12-12 19:18:28'),
(3, '\' OR \'1\'=\'1\' #', '::1', 2, NULL, '2026-12-13 01:58:00');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur`
--

CREATE TABLE `utilisateur` (
  `id_utilisateur` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `nom_utilisateur` varchar(50) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `role` enum('administrateur','agent') NOT NULL,
  `id_bureau` int(11) DEFAULT NULL,
  `matricule_officier` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `statut` enum('actif','desactive') NOT NULL DEFAULT 'actif',
  `secret_2fa` varchar(32) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `utilisateur`
--

INSERT INTO `utilisateur` (`id_utilisateur`, `nom`, `prenom`, `nom_utilisateur`, `mot_de_passe`, `role`, `id_bureau`, `matricule_officier`, `statut`, `secret_2fa`) VALUES
(1, 'mballo', 'mamadou', 'mamadoumballo', '$2y$12$nyAWcViR5hNWUQANUerXD.Srtwclba7hWJGQrH/SEBLS3sEwwIcdC', 'administrateur', NULL, NULL, 'actif', 'PYGKBTOEOPHXXWQL'),
(2, 'Diop', 'Fatou Camara', 'fatoucamaradiop', '$2y$12$ik2GWq7wUmsbDWGEErUb3eZnUzQJzdDz7s99tPeCXdXC7PNl4uGSi', 'agent', 1, 'OFF-003', 'actif', 'VNB3G5BPZK2Q7JCW'),
(3, 'Kane', 'Assane', 'assanekane', '$2y$12$mZy1jYoreLNm0m5FNon9LutoC4tJc3shqTW/jkOrfcEdMaopfHBYG', 'agent', 4, 'OFF-002', 'actif', '67LXPEC4WAS7AQGF'),
(4, 'Saizonou', 'Esther', 'esthersaizonou', '$2y$12$U5kL22RQYGlplmEQ3eWA7evWrjSloYZEO9rhHDBmenn.hIC.AlzS6', 'agent', 4, 'OFF-004', 'actif', 'YFZ65F2G3WQQK4QF');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `attestation_deces`
--
ALTER TABLE `attestation_deces`
  ADD PRIMARY KEY (`num_attestation_deces`),
  ADD UNIQUE KEY `ATTESTATION_deces_UQ` (`num_acte_deces`),
  ADD KEY `ATTESTATION_bureau_FK` (`id_bureau`);

--
-- Index pour la table `bureau_etat_civil`
--
ALTER TABLE `bureau_etat_civil`
  ADD PRIMARY KEY (`id_bureau`),
  ADD UNIQUE KEY `BUREAU_COMMUNE_UQ` (`id_commune`);

--
-- Index pour la table `certificat_deces`
--
ALTER TABLE `certificat_deces`
  ADD PRIMARY KEY (`num_certificat`),
  ADD KEY `CERT_DECES_declarant_FK` (`id_declarant`),
  ADD KEY `CERT_DECES_etablissement_FK` (`id_etablissement_sante`);

--
-- Index pour la table `certificat_naissance`
--
ALTER TABLE `certificat_naissance`
  ADD PRIMARY KEY (`numero_certificat`),
  ADD KEY `CERT_NAISSANCE_declarant_FK` (`id_declarant`),
  ADD KEY `CERT_NAISSANCE_etablissement_FK` (`id_etablissement_sante`);

--
-- Index pour la table `commune`
--
ALTER TABLE `commune`
  ADD PRIMARY KEY (`id_commune`),
  ADD KEY `COMMUNE_id_departement_FK` (`id_departement`);

--
-- Index pour la table `deces`
--
ALTER TABLE `deces`
  ADD PRIMARY KEY (`num_acte_deces`),
  ADD UNIQUE KEY `DECES_certificat_UQ` (`num_certificat`),
  ADD KEY `DECES_registre_FK` (`id_registre`);

--
-- Index pour la table `declarant`
--
ALTER TABLE `declarant`
  ADD PRIMARY KEY (`id_declarant`);

--
-- Index pour la table `departement`
--
ALTER TABLE `departement`
  ADD PRIMARY KEY (`id_departement`),
  ADD KEY `DEPARTEMENT_id_region_FK` (`id_region`);

--
-- Index pour la table `enregistrement_nouveau_ne`
--
ALTER TABLE `enregistrement_nouveau_ne`
  ADD PRIMARY KEY (`num_enregistrement`),
  ADD UNIQUE KEY `NAISSANCE_certificat_UQ` (`numero_certificat`),
  ADD KEY `NAISSANCE_registre_FK` (`id_registre`);

--
-- Index pour la table `etablissement_sante`
--
ALTER TABLE `etablissement_sante`
  ADD PRIMARY KEY (`id_etablissement_sante`);

--
-- Index pour la table `extrait_naissance`
--
ALTER TABLE `extrait_naissance`
  ADD PRIMARY KEY (`num_extrait_naissance`),
  ADD UNIQUE KEY `EXTRAIT_naissance_UQ` (`num_enregistrement`),
  ADD KEY `EXTRAIT_bureau_FK` (`id_bureau`);

--
-- Index pour la table `journal_connexions`
--
ALTER TABLE `journal_connexions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_date_heure` (`date_heure`),
  ADD KEY `idx_utilisateur` (`nom_utilisateur`);

--
-- Index pour la table `officier_etat_civil`
--
ALTER TABLE `officier_etat_civil`
  ADD PRIMARY KEY (`matricule_officier`),
  ADD KEY `OFFICIER_id_bureau_FK` (`id_bureau`);

--
-- Index pour la table `recevoir`
--
ALTER TABLE `recevoir`
  ADD PRIMARY KEY (`id_bureau`,`id_declarant`),
  ADD KEY `RECEVOIR_id_declarant_FK` (`id_declarant`);

--
-- Index pour la table `region`
--
ALTER TABLE `region`
  ADD PRIMARY KEY (`id_region`);

--
-- Index pour la table `registre`
--
ALTER TABLE `registre`
  ADD PRIMARY KEY (`id_registre`),
  ADD KEY `REGISTRE_bureau_FK` (`id_bureau`),
  ADD KEY `REGISTRE_officier_FK` (`matricule_officier`);

--
-- Index pour la table `tentatives_connexion`
--
ALTER TABLE `tentatives_connexion`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_tentative` (`nom_utilisateur`,`adresse_ip`);

--
-- Index pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD PRIMARY KEY (`id_utilisateur`),
  ADD UNIQUE KEY `nom_utilisateur` (`nom_utilisateur`),
  ADD KEY `fk_utilisateur_bureau` (`id_bureau`),
  ADD KEY `fk_utilisateur_officier` (`matricule_officier`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `attestation_deces`
--
ALTER TABLE `attestation_deces`
  MODIFY `num_attestation_deces` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `bureau_etat_civil`
--
ALTER TABLE `bureau_etat_civil`
  MODIFY `id_bureau` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `certificat_deces`
--
ALTER TABLE `certificat_deces`
  MODIFY `num_certificat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `certificat_naissance`
--
ALTER TABLE `certificat_naissance`
  MODIFY `numero_certificat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `commune`
--
ALTER TABLE `commune`
  MODIFY `id_commune` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `deces`
--
ALTER TABLE `deces`
  MODIFY `num_acte_deces` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `declarant`
--
ALTER TABLE `declarant`
  MODIFY `id_declarant` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `departement`
--
ALTER TABLE `departement`
  MODIFY `id_departement` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `enregistrement_nouveau_ne`
--
ALTER TABLE `enregistrement_nouveau_ne`
  MODIFY `num_enregistrement` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `etablissement_sante`
--
ALTER TABLE `etablissement_sante`
  MODIFY `id_etablissement_sante` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `extrait_naissance`
--
ALTER TABLE `extrait_naissance`
  MODIFY `num_extrait_naissance` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `journal_connexions`
--
ALTER TABLE `journal_connexions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT pour la table `region`
--
ALTER TABLE `region`
  MODIFY `id_region` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `registre`
--
ALTER TABLE `registre`
  MODIFY `id_registre` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `tentatives_connexion`
--
ALTER TABLE `tentatives_connexion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  MODIFY `id_utilisateur` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `attestation_deces`
--
ALTER TABLE `attestation_deces`
  ADD CONSTRAINT `ATTESTATION_bureau_FK` FOREIGN KEY (`id_bureau`) REFERENCES `bureau_etat_civil` (`id_bureau`),
  ADD CONSTRAINT `ATTESTATION_deces_FK` FOREIGN KEY (`num_acte_deces`) REFERENCES `deces` (`num_acte_deces`);

--
-- Contraintes pour la table `bureau_etat_civil`
--
ALTER TABLE `bureau_etat_civil`
  ADD CONSTRAINT `BUREAU_ETAT_CIVIL_id_commune_FK` FOREIGN KEY (`id_commune`) REFERENCES `commune` (`id_commune`);

--
-- Contraintes pour la table `certificat_deces`
--
ALTER TABLE `certificat_deces`
  ADD CONSTRAINT `CERT_DECES_declarant_FK` FOREIGN KEY (`id_declarant`) REFERENCES `declarant` (`id_declarant`),
  ADD CONSTRAINT `CERT_DECES_etablissement_FK` FOREIGN KEY (`id_etablissement_sante`) REFERENCES `etablissement_sante` (`id_etablissement_sante`);

--
-- Contraintes pour la table `certificat_naissance`
--
ALTER TABLE `certificat_naissance`
  ADD CONSTRAINT `CERT_NAISSANCE_declarant_FK` FOREIGN KEY (`id_declarant`) REFERENCES `declarant` (`id_declarant`),
  ADD CONSTRAINT `CERT_NAISSANCE_etablissement_FK` FOREIGN KEY (`id_etablissement_sante`) REFERENCES `etablissement_sante` (`id_etablissement_sante`);

--
-- Contraintes pour la table `commune`
--
ALTER TABLE `commune`
  ADD CONSTRAINT `COMMUNE_id_departement_FK` FOREIGN KEY (`id_departement`) REFERENCES `departement` (`id_departement`);

--
-- Contraintes pour la table `deces`
--
ALTER TABLE `deces`
  ADD CONSTRAINT `DECES_certificat_FK` FOREIGN KEY (`num_certificat`) REFERENCES `certificat_deces` (`num_certificat`),
  ADD CONSTRAINT `DECES_registre_FK` FOREIGN KEY (`id_registre`) REFERENCES `registre` (`id_registre`);

--
-- Contraintes pour la table `departement`
--
ALTER TABLE `departement`
  ADD CONSTRAINT `DEPARTEMENT_id_region_FK` FOREIGN KEY (`id_region`) REFERENCES `region` (`id_region`);

--
-- Contraintes pour la table `enregistrement_nouveau_ne`
--
ALTER TABLE `enregistrement_nouveau_ne`
  ADD CONSTRAINT `NAISSANCE_certificat_FK` FOREIGN KEY (`numero_certificat`) REFERENCES `certificat_naissance` (`numero_certificat`),
  ADD CONSTRAINT `NAISSANCE_registre_FK` FOREIGN KEY (`id_registre`) REFERENCES `registre` (`id_registre`);

--
-- Contraintes pour la table `extrait_naissance`
--
ALTER TABLE `extrait_naissance`
  ADD CONSTRAINT `EXTRAIT_bureau_FK` FOREIGN KEY (`id_bureau`) REFERENCES `bureau_etat_civil` (`id_bureau`),
  ADD CONSTRAINT `EXTRAIT_naissance_FK` FOREIGN KEY (`num_enregistrement`) REFERENCES `enregistrement_nouveau_ne` (`num_enregistrement`);

--
-- Contraintes pour la table `officier_etat_civil`
--
ALTER TABLE `officier_etat_civil`
  ADD CONSTRAINT `OFFICIER_id_bureau_FK` FOREIGN KEY (`id_bureau`) REFERENCES `bureau_etat_civil` (`id_bureau`);

--
-- Contraintes pour la table `recevoir`
--
ALTER TABLE `recevoir`
  ADD CONSTRAINT `RECEVOIR_id_bureau_FK` FOREIGN KEY (`id_bureau`) REFERENCES `bureau_etat_civil` (`id_bureau`),
  ADD CONSTRAINT `RECEVOIR_id_declarant_FK` FOREIGN KEY (`id_declarant`) REFERENCES `declarant` (`id_declarant`);

--
-- Contraintes pour la table `registre`
--
ALTER TABLE `registre`
  ADD CONSTRAINT `REGISTRE_bureau_FK` FOREIGN KEY (`id_bureau`) REFERENCES `bureau_etat_civil` (`id_bureau`),
  ADD CONSTRAINT `REGISTRE_officier_FK` FOREIGN KEY (`matricule_officier`) REFERENCES `officier_etat_civil` (`matricule_officier`);

--
-- Contraintes pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD CONSTRAINT `fk_utilisateur_bureau` FOREIGN KEY (`id_bureau`) REFERENCES `bureau_etat_civil` (`id_bureau`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_utilisateur_officier` FOREIGN KEY (`matricule_officier`) REFERENCES `officier_etat_civil` (`matricule_officier`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
