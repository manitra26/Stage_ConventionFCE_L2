-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : mer. 13 mai 2026 à 15:27
-- Version du serveur : 9.1.0
-- Version de PHP : 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `location_fce`
--

-- --------------------------------------------------------

--
-- Structure de la table `bailleur`
--

DROP TABLE IF EXISTS `bailleur`;
CREATE TABLE IF NOT EXISTS `bailleur` (
  `Id_bail` varchar(10) NOT NULL,
  `Nom_struct` varchar(100) NOT NULL,
  `Representant` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`Id_bail`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `bailleur`
--

INSERT INTO `bailleur` (`Id_bail`, `Nom_struct`, `Representant`) VALUES
('BAIL_68930', 'Fianarantsoa Côte Est (FCE)', 'RAJAOBELISON Rova');

-- --------------------------------------------------------

--
-- Structure de la table `conditions`
--

DROP TABLE IF EXISTS `conditions`;
CREATE TABLE IF NOT EXISTS `conditions` (
  `Id_con` int NOT NULL AUTO_INCREMENT,
  `Id_loc` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `Delai_des` varchar(50) DEFAULT NULL,
  `Penalites` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`Id_con`),
  UNIQUE KEY `Id_loc` (`Id_loc`)
) ENGINE=MyISAM AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `conditions`
--

INSERT INTO `conditions` (`Id_con`, `Id_loc`, `Delai_des`, `Penalites`) VALUES
(9, '100-015/PARK/2025', 'cgffff5566322', 'hyt111221111'),
(5, '210-010/PARK/2025', '12 h après l\'événnement', 'Amande en cas de retard');

-- --------------------------------------------------------

--
-- Structure de la table `corbeille`
--

DROP TABLE IF EXISTS `corbeille`;
CREATE TABLE IF NOT EXISTS `corbeille` (
  `id` int NOT NULL AUTO_INCREMENT,
  `table_origine` varchar(50) NOT NULL,
  `id_origine` varchar(50) NOT NULL,
  `donnees` json NOT NULL,
  `date_suppression` datetime DEFAULT CURRENT_TIMESTAMP,
  `supprime_par` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `corbeille`
--

INSERT INTO `corbeille` (`id`, `table_origine`, `id_origine`, `donnees`, `date_suppression`, `supprime_par`) VALUES
(2, 'location', '011-012/PARK/2025', '{\"Type\": \"Parking\", \"Objet\": \"Fast food\", \"Place\": \"Parking devant la Gare\", \"Id_con\": \"\", \"Id_loc\": \"011-012/PARK/2025\", \"Id_pre\": \"PRE_6889bf\", \"Statut\": \"Acompte versé\", \"Id_bail\": \"BAIL_68930\", \"Id_fact\": \"560\", \"Montant\": 150000, \"Date_deb\": \"2025-08-28\", \"Date_fin\": \"2025-08-30\", \"Delai_des\": \"12 h après l\'événnement\", \"Penalites\": \"Amande en cas de retard\", \"Montant_reste\": 100000, \"Montant_avance\": 50000}', '2025-09-01 13:46:34', 'System');

-- --------------------------------------------------------

--
-- Structure de la table `facture`
--

DROP TABLE IF EXISTS `facture`;
CREATE TABLE IF NOT EXISTS `facture` (
  `Id_fact` varchar(10) NOT NULL,
  `Id_loc` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `Montant_avance` int DEFAULT NULL,
  `Montant_reste` int DEFAULT NULL,
  `Date_emission` date DEFAULT NULL,
  `Date_echeance` date DEFAULT NULL,
  `Depart` varchar(50) DEFAULT NULL,
  `Code_gare` varchar(10) DEFAULT NULL,
  `Exercice` varchar(10) DEFAULT NULL,
  `DM` varchar(10) DEFAULT NULL,
  `TVA_20` decimal(5,2) DEFAULT NULL,
  `Mois` varchar(10) DEFAULT NULL,
  `Compte_A_Debuter` varchar(20) DEFAULT NULL,
  `Description` varchar(100) DEFAULT NULL,
  `Nom_Responsable_Patrimoine` varchar(100) DEFAULT NULL,
  `Montant_hors_taxe` int DEFAULT NULL,
  `Statut_paiement` varchar(50) DEFAULT NULL,
  `Frais_banquaires` int DEFAULT '0',
  `Destination` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`Id_fact`),
  KEY `Id_loc` (`Id_loc`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `facture`
--

INSERT INTO `facture` (`Id_fact`, `Id_loc`, `Montant_avance`, `Montant_reste`, `Date_emission`, `Date_echeance`, `Depart`, `Code_gare`, `Exercice`, `DM`, `TVA_20`, `Mois`, `Compte_A_Debuter`, `Description`, `Nom_Responsable_Patrimoine`, `Montant_hors_taxe`, `Statut_paiement`, `Frais_banquaires`, `Destination`) VALUES
('585', '210-010/PARK/2025', 0, 0, '2025-08-27', '2025-08-31', 'FIANARANTSOA', '011', '2025', '4', 0.00, 'Août', '41580001', 'Location mois Août 2025', 'RANDRIAMIALISOA Fanjanirina Bertrand', 0, 'Impayé', 0, 'FIANARANTSOA'),
('fact455', '100-015/PARK/2025', 6200, 622, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `location`
--

DROP TABLE IF EXISTS `location`;
CREATE TABLE IF NOT EXISTS `location` (
  `Id_loc` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `Type` varchar(50) DEFAULT NULL,
  `Objet` varchar(200) DEFAULT NULL,
  `Place` varchar(100) DEFAULT NULL,
  `Date_deb` date DEFAULT NULL,
  `Date_fin` date DEFAULT NULL,
  `Montant` int DEFAULT NULL,
  `Statut` varchar(50) DEFAULT NULL,
  `Id_pre` varchar(10) NOT NULL,
  `Id_bail` varchar(10) NOT NULL,
  `Id_con` varchar(10) NOT NULL,
  PRIMARY KEY (`Id_loc`),
  KEY `Id_pre` (`Id_pre`),
  KEY `Id_bail` (`Id_bail`),
  KEY `Id_con` (`Id_con`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `location`
--

INSERT INTO `location` (`Id_loc`, `Type`, `Objet`, `Place`, `Date_deb`, `Date_fin`, `Montant`, `Statut`, `Id_pre`, `Id_bail`, `Id_con`) VALUES
('032-012/PARK/2025', 'Parking', 'Fast food', 'Parking devant la Gare', '2025-08-28', '2025-08-30', 10000, 'Acompte versé', 'PRE_688a24', 'BAIL_68930', ''),
('481-012/PARK/2025', 'ghghghghhh', 'Organisation du gouvernement', 'devant la Gare', '2026-01-28', '2026-01-30', 5000, 'Acompte versé', 'PRE_6889bf', 'BAIL_68930', ''),
('100-015/PARK/2025', 'ccfghh', '553', 'gghjhjh', '2026-06-05', '2026-08-04', 50000, 'Acompte versé', 'PRE_6892fc', 'BAIL_68930', ''),
('210-010/PARK/2025', 'Parkign', 'Organisation du gouvernement', 'Parking devant la Gare', '2025-08-24', '2025-08-30', 350000, 'Vendu', 'PRE_688a24', 'BAIL_68930', '');

-- --------------------------------------------------------

--
-- Structure de la table `preneur`
--

DROP TABLE IF EXISTS `preneur`;
CREATE TABLE IF NOT EXISTS `preneur` (
  `Id_pre` varchar(10) NOT NULL,
  `Nom_org` varchar(100) NOT NULL,
  `Representant` varchar(100) DEFAULT NULL,
  `Adresse` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`Id_pre`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `preneur`
--

INSERT INTO `preneur` (`Id_pre`, `Nom_org`, `Representant`, `Adresse`) VALUES
('PRE_6884ae', 'Evennement TAFITASOA', 'Nomenjanahary Marie Henintsoa', 'Ambalavao Fianarantsoa'),
('PRE_6889bf', 'Fianara Events', 'RAKOTONIRINA Tahiry Niaina', 'FIA Fianarantsoa\r\n'),
('PRE_688a24', 'ANDAO LEKA NTSIKA', 'RANDRIAMAHERY Henintsoa Andraina', 'LOT NS/225/Fianarantsoa'),
('PRE_6892fc', 'Kerimesy Bevata', 'RAKOTONDRAFARA Jean ', 'Anjoma 145BP/12\r\n');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
