-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : lun. 28 avr. 2025 à 02:43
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
-- Base de données : `commerce_system`
--

-- --------------------------------------------------------

--
-- Structure de la table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `is_super_admin` tinyint(1) DEFAULT 0,
  `region_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `full_name`, `email`, `is_super_admin`, `region_id`, `created_at`, `is_active`) VALUES
(1, 'Doll Doll', 'DOLLDOLL2025', 'KAMANGALA ISANDA JULIEN', 'kamangalaisanda5@gmail.com', 1, 1, '2025-04-08 12:08:33', 1),
(2, 'Eloi', 'ELOIELOI2025', 'Eloi Eloi', 'eloieloi18@gmail.com', 0, 1, '2025-04-08 13:41:31', 1),
(3, 'Kazi Kazi', '$2y$10$zJE/fv9OziUSMWyEzo9alOuTfOKsnAozrGCD7EB3o13r3x2Nkr9EO', 'Kazimiri', 'kazikazi7@gmail.com', 0, 4, '2025-04-15 12:22:56', 1),
(4, 'Doll2025', '$2y$10$8M/hk/FS3CULCy/u5kl9Wueus4OLvzS58R0SFV5QhOA16da1fMbb6', 'Kamangala', 'kamangala2025@gmail.com', 1, 5, '2025-04-15 13:14:10', 1),
(5, 'Bashi2025', '$2y$10$YVyI9Reg2ctvJqdaMDEfyuks/IujzR2iXp11pd8cCoBcSD/e7L2rO', 'Bashizi', 'bashizi23@gmail.com', 0, 1, '2025-04-26 23:27:52', 1);

-- --------------------------------------------------------

--
-- Structure de la table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Électronique/ Technique', 'Produits électroniques tels que des ordinateurs tactiles'),
(2, 'Vêtements', 'Vêtements pour hommes, femmes et enfants'),
(3, 'Alimentation', 'Produits alimentaires et boissons'),
(4, 'Meubles', 'Mobilier pour la maison et le bureau'),
(5, 'Jardinage', 'Outils et fournitures pour le jardinage'),
(10, 'Materiels construction', 'Materiels utiliser dans la construction et autres materiels a caractere similaire'),
(11, 'Paiement Salaire', 'Paiement des agents de prestations journaliere'),
(12, 'Piece Vehicule', 'Pieces de rechange pour les vehicules de plusieurs marques');

-- --------------------------------------------------------

--
-- Structure de la table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `description` varchar(45) DEFAULT NULL,
  `category` varchar(255) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `region_id` int(11) DEFAULT NULL,
  `status` enum('validated','pending','','') NOT NULL,
  `expense_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `expenses`
--

INSERT INTO `expenses` (`id`, `amount`, `description`, `category`, `admin_id`, `region_id`, `status`, `expense_date`) VALUES
(1, 10000.00, 'Fournitures de bureau', 'Frais de Fonctionnement', 1, 1, 'validated', '2025-04-01 08:00:00'),
(2, 15000.00, 'Publicité en ligne', 'Marketing', 1, 2, 'validated', '2025-04-02 09:00:00'),
(3, 5000.00, 'Services de nettoyage', 'Frais de Fonctionnement', 2, 3, 'pending', '2025-04-03 10:00:00'),
(4, 8000.00, 'Frais d\'électricité', 'Maintenance', 2, 4, 'validated', '2025-04-04 11:00:00'),
(5, 12000.00, 'Salaires du personnel', 'Frais de Fonctionnement', 1, 5, 'pending', '2025-04-05 12:00:00'),
(6, 45000.00, 'Materiel de construction et autres', 'Maintenance', 4, 4, 'validated', '2025-04-16 04:05:53'),
(7, 45000.00, 'Materiel de construction et autres', 'Maintenance', 4, 4, 'validated', '2025-04-16 04:06:49'),
(8, 45000.00, 'Materiel de construction et autres ', 'Maintenance', 2, 4, 'validated', '2025-04-16 04:06:55'),
(9, 45000.00, 'Materiel de construction et autres', 'Maintenance', 3, 4, 'validated', '2025-04-16 04:08:32'),
(10, 45000.00, 'hdjhkewfjkwdfljbhvfwjedbvhdjwfkjh', 'Marketing', 4, 4, 'validated', '2025-04-16 04:09:41'),
(11, 45000.00, 'hdjhkewfjkwdfljbhvfwjedbvhdjwfkjh', 'Marketing', 3, 4, 'validated', '2025-04-16 04:09:50'),
(12, 34000.00, 'ahdvgchiosjjhasdpoinkjas', 'Marketing', 3, 4, 'validated', '2025-04-16 04:12:23'),
(13, 34000.00, 'ahdvgchiosjjhasdpoinkjas', 'Frais de Foncionnement', 3, 4, 'validated', '2025-04-16 04:13:18'),
(14, 175000.00, 'Transport du personnel', 'transport', 4, 5, 'pending', '2025-04-26 17:00:01'),
(15, 175000.00, 'Transport du personnel', 'transport', 3, 5, 'pending', '2025-04-26 17:01:00'),
(16, 500000.00, 'Paiement salaire employee', 'salaries', 3, 4, 'validated', '2025-04-26 17:17:18'),
(17, 235000.00, 'Frais des loyer pour la maison', 'Loyer', 5, 2, 'validated', '2025-04-27 12:41:48'),
(19, 375000.00, 'Frais de loyer pour la maison', 'Loyer', 3, 1, 'validated', '2025-04-27 12:47:55'),
(20, 65000.00, 'Transport du personnels', 'transport', 5, 1, 'validated', '2025-04-27 23:11:04'),
(21, 65000.00, 'Transport du personnels', 'transport', 5, 1, 'validated', '2025-04-27 23:11:21'),
(22, 5000.00, 'Transport pour les courses', 'transport', 5, 1, 'validated', '2025-04-27 23:53:13'),
(23, 5000.00, 'Transport pour les courses', 'transport', 5, 1, 'validated', '2025-04-27 23:53:18');

-- --------------------------------------------------------

--
-- Structure de la table `invoices`
--

CREATE TABLE `invoices` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `discount` decimal(10,2) DEFAULT 0.00,
  `tax` decimal(10,2) DEFAULT 0.00,
  `payment_method` enum('cash','card','mobile_money') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `invoices`
--

INSERT INTO `invoices` (`id`, `admin_id`, `total_amount`, `discount`, `tax`, `payment_method`, `created_at`) VALUES
(1, 3, 100000.00, 5000.00, 10000.00, 'cash', '2025-04-23 12:00:00'),
(2, 4, 75000.00, 2000.00, 7500.00, 'card', '2025-04-23 12:30:00'),
(3, 4, 680500.00, 0.00, 0.00, 'cash', '2025-04-26 13:25:45'),
(4, 4, 236000.00, 0.00, 0.00, 'cash', '2025-04-26 14:01:31'),
(5, 4, 84000.00, 0.00, 0.00, 'cash', '2025-04-26 14:04:30'),
(6, 4, 30500.00, 0.00, 0.00, 'cash', '2025-04-26 14:13:09'),
(7, 4, 30500.00, 0.00, 0.00, 'cash', '2025-04-26 14:15:02'),
(8, 4, 400500.00, 0.00, 0.00, 'cash', '2025-04-26 14:17:45'),
(9, 4, 600500.00, 0.00, 0.00, 'cash', '2025-04-26 14:19:07'),
(10, 4, 400500.00, 0.00, 0.00, 'cash', '2025-04-26 14:23:52'),
(11, 4, 200500.00, 0.00, 0.00, 'cash', '2025-04-26 14:25:20'),
(12, 4, 200500.00, 0.00, 0.00, 'cash', '2025-04-26 14:26:23'),
(13, 4, 15000.00, 0.00, 0.00, 'cash', '2025-04-26 14:27:32'),
(14, 4, 96500.00, 0.00, 0.00, 'cash', '2025-04-26 14:34:36'),
(15, 4, 200500.00, 0.00, 0.00, 'cash', '2025-04-26 14:39:15'),
(16, 4, 121000.00, 0.00, 0.00, 'cash', '2025-04-26 14:41:53'),
(17, 4, 80000.00, 0.00, 0.00, 'cash', '2025-04-26 14:50:55'),
(18, 4, 500.00, 0.00, 0.00, 'cash', '2025-04-26 14:52:17'),
(19, 4, 500.00, 0.00, 0.00, 'cash', '2025-04-26 14:55:36'),
(20, 4, 200500.00, 0.00, 0.00, 'cash', '2025-04-26 14:58:17'),
(21, 4, 15000.00, 0.00, 0.00, 'cash', '2025-04-26 14:59:01'),
(22, 4, 580000.00, 0.00, 80000.00, 'cash', '2025-04-26 15:19:57'),
(23, 4, 146160.00, 0.00, 20160.00, 'cash', '2025-04-26 15:36:00'),
(24, 4, 116000.00, 0.00, 16000.00, 'cash', '2025-04-26 15:36:58'),
(25, 4, 2461520.00, 0.00, 339520.00, 'cash', '2025-04-26 15:37:26'),
(26, 4, 48720.00, 0.00, 6720.00, 'cash', '2025-04-26 15:37:55'),
(27, 4, 116000.00, 0.00, 16000.00, 'cash', '2025-04-26 15:40:54'),
(28, 4, 1856580.00, 0.00, 256080.00, 'cash', '2025-04-26 15:41:26'),
(29, 4, 1104320.00, 0.00, 152320.00, 'cash', '2025-04-26 15:43:28'),
(30, 4, 992380.00, 0.00, 136880.00, 'cash', '2025-04-26 15:49:56'),
(31, 4, 164720.00, 0.00, 22720.00, 'cash', '2025-04-26 15:54:33'),
(32, 4, 116000.00, 0.00, 16000.00, 'cash', '2025-04-26 15:55:28'),
(33, 4, 116000.00, 0.00, 16000.00, 'cash', '2025-04-26 15:55:43'),
(34, 4, 287100.00, 0.00, 39600.00, 'cash', '2025-04-26 16:01:48'),
(35, 4, 82360.00, 0.00, 11360.00, 'cash', '2025-04-26 16:03:48'),
(36, 4, 256360.00, 0.00, 35360.00, 'cash', '2025-04-26 16:05:05'),
(37, 4, 232000.00, 0.00, 32000.00, 'cash', '2025-04-26 16:08:49'),
(38, 4, 19720.00, 0.00, 2720.00, 'cash', '2025-04-26 17:07:27'),
(39, 5, 760380.00, 0.00, 104880.00, 'cash', '2025-04-27 11:30:52'),
(40, 5, 230500.00, 0.00, 36880.00, 'cash', '2025-04-27 11:42:37'),
(41, 4, 299000.00, 0.00, 47840.00, 'cash', '2025-04-27 22:48:41'),
(42, 4, 360000.00, 0.00, 57600.00, 'cash', '2025-04-27 23:14:19');

-- --------------------------------------------------------

--
-- Structure de la table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `barcode` varchar(50) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `cost` decimal(10,2) DEFAULT NULL,
  `quantity` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `products`
--

INSERT INTO `products` (`id`, `name`, `description`, `category_id`, `barcode`, `price`, `cost`, `quantity`) VALUES
(1, 'Smartphone XYZ', 'Un smartphone moderne avec toutes les fonctionnalités', 1, '1234567890123', 50000.00, 30000.00, 70),
(2, 'T-shirt en coton Noir', 'T-shirt confortable en coton et laine', 2, '1234567890124', 15000.00, 8000.00, 172),
(3, 'Bouteille d\'eau', 'Bouteille d\'eau en plastique recyclable', 3, '1234567890125', 500.00, 300.00, 456),
(4, 'Canapé en cuir', 'Canapé en cuir élégant pour le salon', 4, '1234567890126', 200000.00, 150000.00, 15),
(5, 'Tondeuse à gazon Matriculee', 'Tondeuse à gazon électrique', 5, '1234567890127', 80000.00, 60000.00, 10),
(6, 'Pantalon Choir', 'Pantalon ahsgajESDFLHSJDOFJDJODSFJFJDSFDFHJIODFJ', 2, '1234567890128', 21000.00, 18000.00, 2),
(7, 'Cable de sitture', 'Fils de cablage de sitture', 1, '1234567890129', 28000.00, 1200.00, 120),
(9, 'Parchoc Vehicule', 'Parchoc des vehicule de marque Toyota36 a moteur V8', 12, '1234567890139', 230000.00, 20000.00, 37);

-- --------------------------------------------------------

--
-- Structure de la table `regions`
--

CREATE TABLE `regions` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `location` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `regions`
--

INSERT INTO `regions` (`id`, `name`, `location`) VALUES
(1, 'Région Nord', 'Nord du pays'),
(2, 'Région Sud', 'Sud du pays'),
(3, 'Région Est', 'Est du pays'),
(4, 'Région Ouest', 'Ouest du pays'),
(5, 'Région Centre', 'Centre du pays'),
(6, 'DP KADUTU', 'Sud-kivu/Bukavu');

-- --------------------------------------------------------

--
-- Structure de la table `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','card','mobile_money') DEFAULT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `region_id` int(11) NOT NULL,
  `sale_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `invoice_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `sales`
--

INSERT INTO `sales` (`id`, `product_id`, `quantity`, `unit_price`, `total_price`, `payment_method`, `admin_id`, `region_id`, `sale_date`, `invoice_id`) VALUES
(6, 2, 1, 15000.00, 15000.00, 'cash', NULL, 0, '2025-04-14 09:13:02', NULL),
(7, 2, 1, 15000.00, 15000.00, 'cash', NULL, 0, '2025-04-14 09:13:02', NULL),
(8, 5, 1, 80000.00, 80000.00, 'cash', NULL, 0, '2025-04-14 09:13:02', NULL),
(9, 3, 1, 500.00, 500.00, 'cash', NULL, 0, '2025-04-14 09:13:02', NULL),
(10, 2, 1, 15000.00, 15000.00, 'cash', NULL, 0, '2025-04-14 09:13:19', NULL),
(11, 2, 1, 15000.00, 15000.00, 'mobile_money', NULL, 0, '2025-04-14 09:13:19', NULL),
(12, 5, 1, 80000.00, 80000.00, 'mobile_money', NULL, 0, '2025-04-14 09:13:19', NULL),
(13, 3, 1, 500.00, 500.00, 'cash', NULL, 0, '2025-04-14 09:13:19', NULL),
(14, 2, 1, 15000.00, 15000.00, 'cash', NULL, 0, '2025-04-14 10:47:56', NULL),
(15, 3, 1, 500.00, 500.00, 'cash', NULL, 0, '2025-04-14 10:47:56', NULL),
(16, 2, 1, 15000.00, 15000.00, 'card', NULL, 0, '2025-04-14 13:19:34', NULL),
(17, 2, 1, 15000.00, 15000.00, 'mobile_money', NULL, 0, '2025-04-15 11:32:46', NULL),
(18, 3, 1, 500.00, 500.00, 'cash', NULL, 0, '2025-04-15 11:32:46', NULL),
(19, 3, 1, 500.00, 500.00, 'card', NULL, 0, '2025-04-15 11:32:46', NULL),
(20, 2, 1, 15000.00, 15000.00, 'cash', NULL, 0, '2025-04-15 11:32:50', NULL),
(21, 3, 1, 500.00, 500.00, 'cash', NULL, 0, '2025-04-15 11:32:50', NULL),
(22, 3, 1, 500.00, 500.00, 'cash', NULL, 0, '2025-04-15 11:32:50', NULL),
(23, 2, 1, 15000.00, 15000.00, 'mobile_money', NULL, 0, '2025-04-15 11:32:51', NULL),
(24, 3, 1, 500.00, 500.00, 'mobile_money', NULL, 0, '2025-04-15 11:32:51', NULL),
(25, 3, 1, 500.00, 500.00, 'cash', NULL, 0, '2025-04-15 11:32:51', NULL),
(26, 2, 1, 15000.00, 15000.00, 'mobile_money', NULL, 0, '2025-04-15 11:32:52', NULL),
(27, 3, 1, 500.00, 500.00, 'card', NULL, 0, '2025-04-15 11:32:52', NULL),
(28, 3, 1, 500.00, 500.00, 'mobile_money', NULL, 0, '2025-04-15 11:32:52', NULL),
(29, 2, 1, 15000.00, 15000.00, 'cash', NULL, 0, '2025-04-15 11:32:55', NULL),
(30, 3, 1, 500.00, 500.00, 'cash', NULL, 0, '2025-04-15 11:32:55', NULL),
(31, 3, 1, 500.00, 500.00, 'cash', NULL, 0, '2025-04-15 11:32:55', NULL),
(32, 5, 1, 80000.00, 80000.00, 'cash', NULL, 0, '2025-04-15 11:35:23', NULL),
(33, 2, 2, 15000.00, 30000.00, 'cash', NULL, 0, '2025-04-15 11:35:23', NULL),
(34, 5, 1, 80000.00, 80000.00, 'cash', NULL, 0, '2025-04-15 11:35:24', NULL),
(35, 2, 2, 15000.00, 30000.00, 'cash', NULL, 0, '2025-04-15 11:35:24', NULL),
(36, 5, 1, 80000.00, 80000.00, 'cash', NULL, 0, '2025-04-15 11:35:25', NULL),
(37, 2, 2, 15000.00, 30000.00, 'cash', NULL, 0, '2025-04-15 11:35:25', NULL),
(38, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 13:17:46', NULL),
(39, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-15 13:17:46', NULL),
(40, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 13:17:48', NULL),
(41, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-15 13:17:48', NULL),
(43, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 13:59:44', NULL),
(44, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 13:59:44', NULL),
(45, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-15 13:59:44', NULL),
(46, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-15 13:59:46', NULL),
(47, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 13:59:46', NULL),
(48, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 13:59:46', NULL),
(49, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-15 13:59:46', NULL),
(51, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 13:59:47', NULL),
(52, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 13:59:47', NULL),
(53, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-15 13:59:47', NULL),
(55, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 13:59:47', NULL),
(56, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 13:59:47', NULL),
(57, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-15 13:59:47', NULL),
(58, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-15 13:59:47', NULL),
(59, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 13:59:47', NULL),
(60, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 13:59:47', NULL),
(61, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-15 13:59:47', NULL),
(62, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-15 13:59:50', NULL),
(63, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 13:59:50', NULL),
(65, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-15 13:59:50', NULL),
(66, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-15 13:59:50', NULL),
(67, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 13:59:50', NULL),
(68, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 13:59:50', NULL),
(69, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-15 13:59:50', NULL),
(70, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-15 14:00:24', NULL),
(71, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 14:00:24', NULL),
(72, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 14:00:24', NULL),
(73, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-15 14:00:24', NULL),
(74, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-15 14:00:24', NULL),
(75, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 14:00:24', NULL),
(76, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 14:00:24', NULL),
(77, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-15 14:00:24', NULL),
(78, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-15 14:19:26', NULL),
(79, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 14:19:26', NULL),
(80, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-15 14:19:26', NULL),
(81, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 14:19:26', NULL),
(82, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 14:35:14', NULL),
(83, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-15 14:35:14', NULL),
(84, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 14:35:16', NULL),
(85, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-15 14:35:16', NULL),
(86, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 14:35:22', NULL),
(87, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-15 14:35:22', NULL),
(88, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 14:35:23', NULL),
(89, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-15 14:35:23', NULL),
(90, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 14:35:24', NULL),
(91, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-15 14:35:24', NULL),
(92, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 14:35:28', NULL),
(93, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-15 14:35:28', NULL),
(94, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 14:35:28', NULL),
(95, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-15 14:35:28', NULL),
(96, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 14:35:28', NULL),
(97, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-15 14:35:28', NULL),
(98, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 14:35:29', NULL),
(100, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 14:37:08', NULL),
(101, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-15 14:37:08', NULL),
(102, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 14:37:08', NULL),
(103, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-15 14:42:24', NULL),
(104, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-15 14:42:24', NULL),
(105, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-15 14:42:24', NULL),
(106, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 15:46:23', NULL),
(107, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-15 15:46:23', NULL),
(108, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 15:51:41', NULL),
(109, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 15:51:41', NULL),
(110, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-15 15:51:41', NULL),
(111, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-15 15:51:41', NULL),
(112, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-15 15:55:11', NULL),
(113, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 15:55:11', NULL),
(114, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-15 15:55:11', NULL),
(117, 3, 1, 500.00, 500.00, 'cash', 3, 0, '2025-04-16 00:20:44', NULL),
(118, 3, 1, 500.00, 500.00, 'cash', 3, 0, '2025-04-16 00:20:44', NULL),
(120, 5, 1, 80000.00, 80000.00, 'cash', 3, 0, '2025-04-16 00:20:44', NULL),
(121, 5, 1, 80000.00, 80000.00, 'cash', 3, 0, '2025-04-16 00:20:44', NULL),
(123, 3, 1, 500.00, 500.00, 'cash', 3, 0, '2025-04-16 00:30:45', NULL),
(124, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-16 14:09:11', NULL),
(126, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-16 14:09:16', NULL),
(128, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-17 20:12:09', NULL),
(129, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-17 20:12:28', NULL),
(130, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-17 20:13:17', NULL),
(131, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-17 20:13:17', NULL),
(132, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-17 20:13:17', NULL),
(133, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-17 20:13:17', NULL),
(134, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-17 20:13:40', NULL),
(135, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-17 20:14:10', NULL),
(136, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-17 20:14:30', NULL),
(137, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-17 20:14:58', NULL),
(138, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-17 20:14:58', NULL),
(139, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-17 20:14:58', NULL),
(140, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-17 20:15:15', NULL),
(141, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-17 20:15:15', NULL),
(142, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-17 20:15:30', NULL),
(143, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-17 20:15:30', NULL),
(144, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-17 20:15:30', NULL),
(145, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-19 09:34:50', NULL),
(146, 4, 2, 200000.00, 400000.00, 'cash', 4, 0, '2025-04-19 09:34:50', NULL),
(147, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-19 09:34:50', NULL),
(148, 6, 1, 21000.00, 21000.00, 'cash', 4, 0, '2025-04-19 09:34:50', NULL),
(149, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-19 09:41:39', NULL),
(150, 4, 3, 200000.00, 600000.00, 'cash', 4, 0, '2025-04-19 09:41:39', NULL),
(151, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-19 09:41:39', NULL),
(152, 6, 1, 21000.00, 21000.00, 'cash', 4, 0, '2025-04-19 09:41:39', NULL),
(154, 5, 2, 80000.00, 160000.00, 'cash', 4, 0, '2025-04-19 11:23:12', NULL),
(155, 6, 1, 21000.00, 21000.00, 'cash', 4, 0, '2025-04-19 11:23:12', NULL),
(156, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-19 11:23:12', NULL),
(159, 6, 1, 21000.00, 21000.00, 'cash', 3, 0, '2025-04-21 08:36:40', NULL),
(160, 3, 1, 500.00, 500.00, 'cash', 3, 0, '2025-04-21 08:37:11', NULL),
(161, 2, 1, 15000.00, 15000.00, 'cash', 3, 0, '2025-04-21 08:37:11', NULL),
(162, 5, 1, 80000.00, 80000.00, 'cash', 3, 0, '2025-04-21 08:38:22', NULL),
(163, 6, 1, 21000.00, 21000.00, 'cash', 3, 0, '2025-04-21 08:38:22', NULL),
(164, 3, 2, 500.00, 1000.00, 'cash', 3, 0, '2025-04-21 08:38:22', NULL),
(165, 5, 1, 80000.00, 80000.00, 'cash', 3, 0, '2025-04-21 08:47:51', NULL),
(166, 6, 1, 21000.00, 21000.00, 'cash', 3, 0, '2025-04-21 08:47:51', NULL),
(167, 3, 2, 500.00, 1000.00, 'cash', 3, 0, '2025-04-21 08:47:51', NULL),
(168, 5, 1, 80000.00, 80000.00, 'cash', 3, 0, '2025-04-21 08:54:39', NULL),
(169, 6, 1, 21000.00, 21000.00, 'cash', 3, 0, '2025-04-21 08:54:39', NULL),
(170, 3, 2, 500.00, 1000.00, 'cash', 3, 0, '2025-04-21 08:54:39', NULL),
(171, 3, 2, 500.00, 1000.00, 'cash', 4, 0, '2025-04-22 16:43:49', NULL),
(172, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-22 16:43:49', NULL),
(173, 3, 2, 500.00, 1000.00, 'cash', 4, 0, '2025-04-22 17:05:11', NULL),
(174, 2, 2, 15000.00, 30000.00, 'cash', 4, 0, '2025-04-22 17:05:11', NULL),
(175, 4, 2, 200000.00, 400000.00, 'cash', 4, 0, '2025-04-22 17:05:11', NULL),
(176, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-22 17:07:34', NULL),
(177, 6, 2, 21000.00, 42000.00, 'cash', 4, 0, '2025-04-22 17:07:34', NULL),
(178, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-22 17:09:35', NULL),
(180, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-22 17:11:48', NULL),
(182, 5, 3, 80000.00, 240000.00, 'cash', 4, 0, '2025-04-23 06:44:09', NULL),
(183, 6, 4, 21000.00, 84000.00, 'cash', 4, 0, '2025-04-23 06:44:09', NULL),
(184, 5, 3, 80000.00, 240000.00, 'cash', 4, 0, '2025-04-23 09:27:10', NULL),
(185, 6, 5, 21000.00, 105000.00, 'cash', 4, 0, '2025-04-23 09:27:10', NULL),
(186, 5, 6, 80000.00, 480000.00, 'cash', 4, 0, '2025-04-23 11:27:25', NULL),
(187, 6, 6, 21000.00, 126000.00, 'cash', 4, 0, '2025-04-23 11:27:25', NULL),
(188, 5, 7, 80000.00, 560000.00, 'cash', 4, 0, '2025-04-23 11:55:49', NULL),
(190, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-23 11:55:49', NULL),
(191, 5, 7, 80000.00, 560000.00, 'cash', 4, 0, '2025-04-23 11:56:31', NULL),
(192, 6, 6, 21000.00, 126000.00, 'cash', 4, 0, '2025-04-23 11:56:31', NULL),
(193, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-23 11:56:31', NULL),
(194, 5, 7, 80000.00, 560000.00, 'cash', 3, 0, '2025-04-23 13:25:40', NULL),
(195, 6, 6, 21000.00, 126000.00, 'cash', 3, 0, '2025-04-23 13:25:40', NULL),
(197, 5, 7, 80000.00, 560000.00, 'cash', 3, 0, '2025-04-23 13:27:38', NULL),
(198, 6, 6, 21000.00, 126000.00, 'cash', 3, 0, '2025-04-23 13:27:38', NULL),
(200, 5, 7, 80000.00, 560000.00, 'cash', 3, 0, '2025-04-23 13:57:51', NULL),
(201, 6, 6, 21000.00, 126000.00, 'cash', 3, 0, '2025-04-23 13:57:51', NULL),
(203, 5, 7, 80000.00, 560000.00, 'cash', 3, 0, '2025-04-23 13:58:21', NULL),
(204, 6, 6, 21000.00, 126000.00, 'cash', 3, 0, '2025-04-23 13:58:21', NULL),
(206, 5, 7, 80000.00, 560000.00, 'cash', 3, 0, '2025-04-23 14:19:20', NULL),
(207, 6, 6, 21000.00, 126000.00, 'cash', 3, 0, '2025-04-23 14:19:20', NULL),
(208, 2, 2, 15000.00, 30000.00, 'cash', 3, 0, '2025-04-23 14:19:20', NULL),
(209, 4, 1, 200000.00, 200000.00, 'cash', 3, 0, '2025-04-23 14:19:20', NULL),
(210, 4, 1, 200000.00, 200000.00, 'cash', 3, 0, '2025-04-23 14:26:05', NULL),
(211, 5, 2, 80000.00, 160000.00, 'cash', 3, 0, '2025-04-23 14:26:05', NULL),
(212, 4, 1, 200000.00, 200000.00, 'cash', 3, 0, '2025-04-23 14:36:45', NULL),
(213, 5, 3, 80000.00, 240000.00, 'cash', 3, 0, '2025-04-23 14:36:45', NULL),
(214, 3, 1, 500.00, 500.00, 'cash', 3, 0, '2025-04-23 14:36:45', NULL),
(215, 6, 1, 21000.00, 21000.00, 'cash', 3, 0, '2025-04-23 14:36:45', NULL),
(217, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-23 17:25:20', NULL),
(218, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-23 17:25:20', NULL),
(219, 3, 2, 500.00, 1000.00, 'cash', 4, 0, '2025-04-23 17:25:59', NULL),
(220, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-24 12:28:03', NULL),
(221, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-26 13:25:45', 3),
(222, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-26 13:25:45', 3),
(223, 4, 3, 200000.00, 600000.00, 'cash', 4, 0, '2025-04-26 13:25:45', 3),
(224, 6, 1, 21000.00, 21000.00, 'cash', 4, 0, '2025-04-26 14:01:31', 4),
(225, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-26 14:01:31', 4),
(226, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-26 14:01:31', 4),
(227, 6, 2, 21000.00, 42000.00, 'cash', 4, 0, '2025-04-26 14:04:30', 5),
(228, 6, 2, 21000.00, 42000.00, 'cash', 4, 0, '2025-04-26 14:04:30', 5),
(229, 2, 2, 15000.00, 30000.00, 'cash', 4, 0, '2025-04-26 14:13:09', 6),
(230, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-26 14:13:09', 6),
(231, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-26 14:15:02', 7),
(232, 2, 2, 15000.00, 30000.00, 'cash', 4, 0, '2025-04-26 14:15:02', 7),
(233, 4, 2, 200000.00, 400000.00, 'cash', 4, 0, '2025-04-26 14:17:45', 8),
(234, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-26 14:17:45', 8),
(235, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-26 14:19:07', 9),
(236, 4, 3, 200000.00, 600000.00, 'cash', 4, 0, '2025-04-26 14:19:07', 9),
(237, 4, 2, 200000.00, 400000.00, 'cash', 4, 0, '2025-04-26 14:23:52', 10),
(238, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-26 14:23:52', 10),
(239, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-26 14:25:20', 11),
(240, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-26 14:25:20', 11),
(241, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-26 14:26:23', 12),
(242, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-26 14:26:23', 12),
(243, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-26 14:27:32', 13),
(244, 3, 3, 500.00, 1500.00, 'cash', 4, 0, '2025-04-26 14:34:36', 14),
(245, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-26 14:34:36', 14),
(246, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-26 14:34:36', 14),
(247, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-26 14:39:15', 15),
(248, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-26 14:39:15', 15),
(249, 6, 1, 21000.00, 21000.00, 'cash', 4, 0, '2025-04-26 14:41:53', 16),
(250, 1, 2, 50000.00, 100000.00, 'cash', 4, 0, '2025-04-26 14:41:53', 16),
(251, 2, 2, 15000.00, 30000.00, 'cash', 4, 0, '2025-04-26 14:50:55', 17),
(252, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-26 14:50:55', 17),
(253, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-26 14:52:17', 18),
(254, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-26 14:55:36', 19),
(255, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-26 14:58:17', 20),
(256, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-26 14:58:17', 20),
(257, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-26 14:59:01', 21),
(258, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-26 15:19:57', 22),
(259, 1, 3, 50000.00, 150000.00, 'cash', 4, 0, '2025-04-26 15:19:57', 22),
(260, 1, 3, 50000.00, 150000.00, 'cash', 4, 0, '2025-04-26 15:19:57', 22),
(261, 6, 3, 21000.00, 63000.00, 'cash', 4, 0, '2025-04-26 15:36:00', 23),
(262, 6, 3, 21000.00, 63000.00, 'cash', 4, 0, '2025-04-26 15:36:00', 23),
(263, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-26 15:36:58', 24),
(264, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-26 15:36:58', 24),
(265, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-26 15:37:26', 25),
(266, 6, 2, 21000.00, 42000.00, 'cash', 4, 0, '2025-04-26 15:37:26', 25),
(267, 4, 5, 200000.00, 1000000.00, 'cash', 4, 0, '2025-04-26 15:37:26', 25),
(268, 4, 5, 200000.00, 1000000.00, 'cash', 4, 0, '2025-04-26 15:37:26', 25),
(269, 6, 1, 21000.00, 21000.00, 'cash', 4, 0, '2025-04-26 15:37:55', 26),
(270, 6, 1, 21000.00, 21000.00, 'cash', 4, 0, '2025-04-26 15:37:55', 26),
(271, 1, 2, 50000.00, 100000.00, 'cash', 4, 0, '2025-04-26 15:40:54', 27),
(272, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-26 15:41:26', 28),
(273, 4, 4, 200000.00, 800000.00, 'cash', 4, 0, '2025-04-26 15:41:26', 28),
(274, 4, 4, 200000.00, 800000.00, 'cash', 4, 0, '2025-04-26 15:41:26', 28),
(275, 6, 1, 21000.00, 21000.00, 'cash', 4, 0, '2025-04-26 15:43:28', 29),
(276, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-26 15:43:28', 29),
(277, 5, 1, 80000.00, 80000.00, 'cash', 4, 0, '2025-04-26 15:43:28', 29),
(278, 3, 2, 500.00, 1000.00, 'cash', 4, 0, '2025-04-26 15:43:28', 29),
(279, 4, 2, 200000.00, 400000.00, 'cash', 4, 0, '2025-04-26 15:43:28', 29),
(280, 4, 2, 200000.00, 400000.00, 'cash', 4, 0, '2025-04-26 15:43:28', 29),
(281, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-26 15:49:56', 30),
(282, 3, 1, 500.00, 500.00, 'cash', 4, 0, '2025-04-26 15:49:56', 30),
(283, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-26 15:49:56', 30),
(284, 5, 4, 80000.00, 320000.00, 'cash', 4, 0, '2025-04-26 15:49:56', 30),
(285, 5, 4, 80000.00, 320000.00, 'cash', 4, 0, '2025-04-26 15:49:56', 30),
(286, 6, 2, 21000.00, 42000.00, 'cash', 4, 0, '2025-04-26 15:54:33', 31),
(287, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-26 15:54:33', 31),
(288, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-26 15:54:33', 31),
(289, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-26 15:55:28', 32),
(290, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-26 15:55:28', 32),
(291, 1, 2, 50000.00, 100000.00, 'cash', 4, 0, '2025-04-26 15:55:43', 33),
(292, 6, 1, 21000.00, 21000.00, 'cash', 4, 0, '2025-04-26 16:01:48', 34),
(293, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-26 16:01:48', 34),
(294, 3, 3, 500.00, 1500.00, 'cash', 4, 0, '2025-04-26 16:01:48', 34),
(295, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-26 16:01:48', 34),
(296, 5, 2, 80000.00, 160000.00, 'cash', 4, 0, '2025-04-26 16:01:48', 34),
(297, 1, 1, 50000.00, 50000.00, 'cash', 4, 0, '2025-04-26 16:03:48', 35),
(298, 6, 1, 21000.00, 21000.00, 'cash', 4, 0, '2025-04-26 16:03:48', 35),
(299, 6, 1, 21000.00, 21000.00, 'cash', 4, 0, '2025-04-26 16:05:05', 36),
(300, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-26 16:05:05', 36),
(301, 4, 1, 200000.00, 200000.00, 'cash', 4, 0, '2025-04-26 16:08:49', 37),
(302, 2, 1, 15000.00, 15000.00, 'cash', 4, 0, '2025-04-26 17:07:27', 38),
(303, 3, 4, 500.00, 2000.00, 'cash', 4, 0, '2025-04-26 17:07:27', 38),
(304, 3, 1, 500.00, 500.00, 'cash', 5, 1, '2025-04-27 11:30:52', 39),
(305, 4, 2, 200000.00, 400000.00, 'cash', 5, 1, '2025-04-27 11:30:52', 39),
(306, 2, 1, 15000.00, 15000.00, 'cash', 5, 1, '2025-04-27 11:30:52', 39),
(307, 5, 3, 80000.00, 240000.00, 'cash', 5, 1, '2025-04-27 11:30:52', 39),
(308, 3, 1, 500.00, 500.00, 'cash', 5, 1, '2025-04-27 11:42:37', 40),
(309, 4, 1, 200000.00, 200000.00, 'cash', 5, 1, '2025-04-27 11:42:37', 40),
(310, 2, 2, 15000.00, 30000.00, 'cash', 5, 1, '2025-04-27 11:42:37', 40),
(311, 4, 1, 200000.00, 200000.00, 'cash', 4, 5, '2025-04-27 22:48:41', 41),
(312, 6, 4, 21000.00, 84000.00, 'cash', 4, 5, '2025-04-27 22:48:41', 41),
(313, 2, 1, 15000.00, 15000.00, 'cash', 4, 5, '2025-04-27 22:48:41', 41),
(314, 5, 2, 80000.00, 160000.00, 'cash', 4, 5, '2025-04-27 23:14:19', 42),
(315, 4, 1, 200000.00, 200000.00, 'cash', 4, 5, '2025-04-27 23:14:19', 42);

-- --------------------------------------------------------

--
-- Structure de la table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `type` enum('general','financial') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `settings`
--

INSERT INTO `settings` (`id`, `name`, `value`, `type`, `created_at`) VALUES
(1, 'company_name', 'Mon Commerce', 'general', '2025-04-08 17:07:47'),
(2, 'company_address', '123 Rue Principale, Ville', 'general', '2025-04-08 17:07:47'),
(3, 'company_phone', '+237 6XXXXXXXX', 'general', '2025-04-08 17:07:47'),
(4, 'currency', 'FCFA', 'financial', '2025-04-08 17:07:47'),
(5, 'tax_rate', '18', 'financial', '2025-04-08 17:07:47'),
(6, 'default_payment_methods', 'cash,card,mobile_money', 'financial', '2025-04-08 17:07:47');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `expenses_ibfk_1` (`admin_id`),
  ADD KEY `expenses_ibfk_2` (`region_id`);

--
-- Index pour la table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `invoices_ibfk_1` (`admin_id`);

--
-- Index pour la table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `barcode` (`barcode`),
  ADD KEY `products_ibfk_1` (`category_id`);

--
-- Index pour la table `regions`
--
ALTER TABLE `regions`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sales_ibfk_1` (`product_id`),
  ADD KEY `sales_ibfk_2` (`admin_id`);

--
-- Index pour la table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT pour la table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT pour la table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT pour la table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT pour la table `regions`
--
ALTER TABLE `regions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=316;

--
-- AUTO_INCREMENT pour la table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `expenses_ibfk_2` FOREIGN KEY (`region_id`) REFERENCES `regions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `sales_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
