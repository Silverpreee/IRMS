-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 06, 2026 at 12:42 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `irms_estancia`
--

-- --------------------------------------------------------

--
-- Table structure for table `addresses`
--

CREATE TABLE `addresses` (
  `id` int(11) NOT NULL,
  `municipality_id` int(11) NOT NULL DEFAULT 1,
  `barangay_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `addresses`
--

INSERT INTO `addresses` (`id`, `municipality_id`, `barangay_name`) VALUES
(43, 0, 'Barangay Adcadarao'),
(44, 0, 'Barangay Agbobolo'),
(268, 0, 'Barangay Agpipili'),
(333, 0, 'Barangay Aguirre'),
(269, 0, 'Barangay Alcantara'),
(334, 0, 'Barangay Aldeguer'),
(335, 0, 'Barangay Alibayog'),
(270, 0, 'Barangay Almeñana (Tuguis)'),
(271, 0, 'Barangay Anabo'),
(336, 0, 'Barangay Anoring'),
(337, 0, 'Barangay Apelo'),
(338, 0, 'Barangay Apologista'),
(339, 0, 'Barangay Aposaga'),
(106, 0, 'Barangay Aranjuez'),
(340, 0, 'Barangay Arante'),
(341, 0, 'Barangay Ardemil'),
(325, 0, 'Barangay Aripdip'),
(342, 0, 'Barangay Aspera'),
(343, 0, 'Barangay Aswe-Pabriaga'),
(107, 0, 'Barangay Bacolod'),
(45, 0, 'Barangay Badiangan'),
(326, 0, 'Barangay Bagacay'),
(344, 0, 'Barangay Bagaygay'),
(345, 0, 'Barangay Bakabak'),
(108, 0, 'Barangay Balanti-an'),
(272, 0, 'Barangay Bankal'),
(46, 0, 'Barangay Barrido'),
(346, 0, 'Barangay Batitao'),
(347, 0, 'Barangay Bato'),
(47, 0, 'Barangay Bato Biasong'),
(109, 0, 'Barangay Batuan'),
(48, 0, 'Barangay Bay-ang'),
(49, 0, 'Barangay Bucana Bunglas'),
(273, 0, 'Barangay Buenavista'),
(137, 0, 'Barangay Bugnay'),
(110, 0, 'Barangay Cabalic'),
(274, 0, 'Barangay Cabantohan'),
(327, 0, 'Barangay Calaigang'),
(138, 0, 'Barangay California'),
(111, 0, 'Barangay Camambugan'),
(275, 0, 'Barangay Capiñahan'),
(348, 0, 'Barangay Castor'),
(50, 0, 'Barangay Central'),
(349, 0, 'Barangay Crespo'),
(51, 0, 'Barangay Culasi'),
(276, 0, 'Barangay Dalipe'),
(277, 0, 'Barangay Dapdapan'),
(139, 0, 'Barangay De la Peña'),
(350, 0, 'Barangay Del Castillo'),
(140, 0, 'Barangay Del Pilar'),
(351, 0, 'Barangay Devera'),
(112, 0, 'Barangay Dolores'),
(352, 0, 'Barangay Domingo'),
(353, 0, 'Barangay Ferraris'),
(141, 0, 'Barangay General Luna'),
(278, 0, 'Barangay Gerongan'),
(354, 0, 'Barangay Gildore'),
(113, 0, 'Barangay Gimamanay'),
(328, 0, 'Barangay Ilongbukid'),
(279, 0, 'Barangay Imbaulan'),
(355, 0, 'Barangay Improgo'),
(114, 0, 'Barangay Ipil'),
(356, 0, 'Barangay Juaneza'),
(115, 0, 'Barangay Kinalkalan'),
(142, 0, 'Barangay La Fortuna'),
(357, 0, 'Barangay Labigan'),
(358, 0, 'Barangay Lanciola'),
(52, 0, 'Barangay Lanjagan'),
(359, 0, 'Barangay Latawan'),
(116, 0, 'Barangay Lawis'),
(280, 0, 'Barangay Layogbato'),
(143, 0, 'Barangay Lipata'),
(53, 0, 'Barangay Luca'),
(360, 0, 'Barangay Malapaya'),
(117, 0, 'Barangay Malapoc'),
(54, 0, 'Barangay Malayu-an'),
(118, 0, 'Barangay Mamhut Norte'),
(119, 0, 'Barangay Mamhut Sur'),
(55, 0, 'Barangay Mangorocoro'),
(281, 0, 'Barangay Marapal'),
(120, 0, 'Barangay Maya'),
(282, 0, 'Barangay Milan'),
(361, 0, 'Barangay Muyco'),
(283, 0, 'Barangay Nagsulang'),
(284, 0, 'Barangay Nasapahan'),
(56, 0, 'Barangay Nasidman'),
(144, 0, 'Barangay Natividad'),
(145, 0, 'Barangay Nueva Invencion'),
(146, 0, 'Barangay Nueva Sevilla'),
(285, 0, 'Barangay Omio'),
(286, 0, 'Barangay Pacuan'),
(362, 0, 'Barangay Padios'),
(121, 0, 'Barangay Pani-an'),
(57, 0, 'Barangay Pantalan Nabaye'),
(58, 0, 'Barangay Pantalan Navarro'),
(363, 0, 'Barangay Pasig'),
(59, 0, 'Barangay Pedada'),
(60, 0, 'Barangay Pili'),
(61, 0, 'Barangay Pinantan Diel'),
(62, 0, 'Barangay Pinantan Elizalde'),
(63, 0, 'Barangay Pinay Espinosa'),
(64, 0, 'Barangay Poblacion'),
(147, 0, 'Barangay Poblacion Barotac Viejo'),
(364, 0, 'Barangay Poblacion Ilawod'),
(365, 0, 'Barangay Poblacion Ilaya'),
(366, 0, 'Barangay Poblacion Market'),
(122, 0, 'Barangay Poblacion Norte'),
(287, 0, 'Barangay Poblacion NW Zone'),
(288, 0, 'Barangay Poblacion SE Zone'),
(123, 0, 'Barangay Poblacion Sur'),
(289, 0, 'Barangay Pontoc'),
(367, 0, 'Barangay Posadas'),
(329, 0, 'Barangay Poscolon'),
(368, 0, 'Barangay Preciosa'),
(65, 0, 'Barangay Progreso'),
(66, 0, 'Barangay Puente Bunglas'),
(148, 0, 'Barangay Puerto Princesa'),
(67, 0, 'Barangay Punta Buri'),
(124, 0, 'Barangay Quiasan'),
(149, 0, 'Barangay Rizal'),
(68, 0, 'Barangay Rojas'),
(369, 0, 'Barangay Salcedo'),
(125, 0, 'Barangay Salong'),
(126, 0, 'Barangay Salvacion'),
(330, 0, 'Barangay San Andres'),
(69, 0, 'Barangay San Antonio'),
(290, 0, 'Barangay San Diego'),
(331, 0, 'Barangay San Dionisio'),
(150, 0, 'Barangay San Fernando'),
(332, 0, 'Barangay San Florentino'),
(151, 0, 'Barangay San Francisco'),
(152, 0, 'Barangay San Geronimo'),
(291, 0, 'Barangay San Jose Moto'),
(153, 0, 'Barangay San Juan'),
(154, 0, 'Barangay San Lucas'),
(370, 0, 'Barangay San Luis'),
(155, 0, 'Barangay San Miguel'),
(156, 0, 'Barangay San Roque'),
(157, 0, 'Barangay Santiago'),
(158, 0, 'Barangay Santo Domingo'),
(71, 0, 'Barangay Santo Rosario'),
(159, 0, 'Barangay Santo Tomas'),
(292, 0, 'Barangay Sepanton'),
(70, 0, 'Barangay Silagon'),
(293, 0, 'Barangay Sincua'),
(294, 0, 'Barangay Tabunan'),
(371, 0, 'Barangay Tady'),
(72, 0, 'Barangay Tagubanhan'),
(73, 0, 'Barangay Taguhangin'),
(74, 0, 'Barangay Tanduyan'),
(372, 0, 'Barangay Tentay'),
(127, 0, 'Barangay Tingui-an'),
(75, 0, 'Barangay Tipacla'),
(76, 0, 'Barangay Tubogan'),
(295, 0, 'Barangay Tugas'),
(160, 0, 'Barangay Ugasan'),
(296, 0, 'Barangay Velasco'),
(373, 0, 'Barangay Villahermosa'),
(161, 0, 'Barangay Vista Alegre'),
(297, 0, 'Barangay Yawyawan'),
(128, 0, 'Barangay Zaragosa'),
(374, 0, 'Barangay Zerrudo'),
(1, 1, 'Barangay Bayas'),
(2, 1, 'Barangay Bayuyan'),
(3, 1, 'Barangay Botongon'),
(4, 1, 'Barangay Buenavista'),
(253, 1, 'Barangay Bulaqueña'),
(254, 1, 'Barangay Calapdan'),
(5, 1, 'Barangay Cano-an'),
(6, 1, 'Barangay Daan-banwa'),
(255, 1, 'Barangay Daculan'),
(256, 1, 'Barangay Gogo'),
(257, 1, 'Barangay Jolog'),
(258, 1, 'Barangay Loguingot'),
(259, 1, 'Barangay Lonoy (Roman Mosqueda)'),
(260, 1, 'Barangay Lumbia (Ana Cuenca)'),
(7, 1, 'Barangay Lumbo'),
(8, 1, 'Barangay Malbog'),
(9, 1, 'Barangay Manipulon'),
(261, 1, 'Barangay Pa-on'),
(10, 1, 'Barangay Panal'),
(11, 1, 'Barangay Poblacion'),
(262, 1, 'Barangay Poblacion Zone I'),
(263, 1, 'Barangay Poblacion Zone II'),
(264, 1, 'Barangay Poblacion Zone III'),
(265, 1, 'Barangay San Roque'),
(266, 1, 'Barangay Santa Ana'),
(14, 1, 'Barangay Tabu-an'),
(13, 1, 'Barangay Tacbuyan'),
(12, 1, 'Barangay Tanza'),
(267, 1, 'Barangay Villa Pani-an'),
(15, 2, 'Barangay Agba-o'),
(16, 2, 'Barangay Agtabo'),
(17, 2, 'Barangay Agtabu'),
(168, 2, 'Barangay Alapasco'),
(169, 2, 'Barangay Alinsolong'),
(170, 2, 'Barangay Banban'),
(18, 2, 'Barangay Batad Viejo'),
(19, 2, 'Barangay Binogao'),
(171, 2, 'Barangay Binon-an'),
(172, 2, 'Barangay Bolhog'),
(173, 2, 'Barangay Bulak Norte'),
(174, 2, 'Barangay Bulak Sur'),
(20, 2, 'Barangay Buyo'),
(175, 2, 'Barangay Cabagohan'),
(176, 2, 'Barangay Calangag'),
(21, 2, 'Barangay Calapdan'),
(177, 2, 'Barangay Caw-i'),
(22, 2, 'Barangay Dalicanan'),
(178, 2, 'Barangay Drancalan'),
(179, 2, 'Barangay Embarcadero'),
(180, 2, 'Barangay Hamod'),
(181, 2, 'Barangay Malico'),
(182, 2, 'Barangay Nangka'),
(183, 2, 'Barangay Pasayan'),
(23, 2, 'Barangay Poblacion Batad'),
(184, 2, 'Barangay Quiazan Florete'),
(185, 2, 'Barangay Quiazan Lopez'),
(186, 2, 'Barangay Salong'),
(187, 2, 'Barangay Santa Ana'),
(188, 2, 'Barangay Tanao'),
(189, 2, 'Barangay Tapi-an'),
(24, 3, 'Barangay Abong'),
(199, 3, 'Barangay Alipata (Sicogon Island)'),
(200, 3, 'Barangay Asluman (Gigantes Norte)'),
(201, 3, 'Barangay Bancal'),
(202, 3, 'Barangay Barangcalan'),
(25, 3, 'Barangay Barosbos'),
(204, 3, 'Barangay Binuluangan'),
(205, 3, 'Barangay Bito-on'),
(206, 3, 'Barangay Bolo'),
(207, 3, 'Barangay Buaya (Sicogon Island)'),
(208, 3, 'Barangay Buenavista'),
(26, 3, 'Barangay Bugtong Lumangan'),
(210, 3, 'Barangay Cabilao Grande'),
(211, 3, 'Barangay Cabilao Pequeño'),
(212, 3, 'Barangay Cabuguana'),
(27, 3, 'Barangay Camanci Norte'),
(28, 3, 'Barangay Camanci Sur'),
(213, 3, 'Barangay Cawayan'),
(214, 3, 'Barangay Dayhagan'),
(215, 3, 'Barangay Gabi (Gigantes Sur)'),
(29, 3, 'Barangay Gogo'),
(216, 3, 'Barangay Granada (Gigantes Norte)'),
(217, 3, 'Barangay Guinticgan'),
(209, 3, 'Barangay Isla De Cana'),
(218, 3, 'Barangay Lantangan (Gigantes Sur)'),
(219, 3, 'Barangay Manlot (Manlot Island)'),
(220, 3, 'Barangay Nalumsan'),
(221, 3, 'Barangay Pantalan'),
(30, 3, 'Barangay Poblacion Carles'),
(222, 3, 'Barangay Punta (Bolocawe)'),
(203, 3, 'Barangay Punta Batuanan'),
(223, 3, 'Barangay San Fernando (Sicogon Island)'),
(224, 3, 'Barangay Tabugon'),
(225, 3, 'Barangay Talingting'),
(226, 3, 'Barangay Tarong'),
(227, 3, 'Barangay Tinigban'),
(228, 3, 'Barangay Tupaz'),
(298, 4, 'Barangay Agdaliran'),
(31, 4, 'Barangay Aglalana'),
(299, 4, 'Barangay Amayong'),
(32, 4, 'Barangay Bagacay'),
(33, 4, 'Barangay Bahit'),
(34, 4, 'Barangay Batuan'),
(300, 4, 'Barangay Bondulan'),
(301, 4, 'Barangay Boroñgon'),
(35, 4, 'Barangay Cabugao'),
(302, 4, 'Barangay Canas'),
(303, 4, 'Barangay Capinang'),
(304, 4, 'Barangay Cubay'),
(305, 4, 'Barangay Cudionan'),
(306, 4, 'Barangay Dugman'),
(307, 4, 'Barangay Hacienda Conchita'),
(308, 4, 'Barangay Madanlog'),
(309, 4, 'Barangay Mandu-awak'),
(310, 4, 'Barangay Moto'),
(311, 4, 'Barangay Naborot'),
(312, 4, 'Barangay Nipa'),
(313, 4, 'Barangay Odiongan'),
(314, 4, 'Barangay Pangi'),
(315, 4, 'Barangay Pase'),
(316, 4, 'Barangay Poblacion'),
(36, 4, 'Barangay Poblacion San Dionisio'),
(317, 4, 'Barangay San Nicolas'),
(318, 4, 'Barangay Santol'),
(319, 4, 'Barangay Siempreviva'),
(320, 4, 'Barangay Sua'),
(321, 4, 'Barangay Talo-ato'),
(322, 4, 'Barangay Tamangi'),
(323, 4, 'Barangay Tiabas'),
(324, 4, 'Barangay Tuble'),
(37, 5, 'Barangay Aglosong'),
(38, 5, 'Barangay Agnaga'),
(230, 5, 'Barangay Bacjawan Norte'),
(231, 5, 'Barangay Bacjawan Sur'),
(232, 5, 'Barangay Bagongon'),
(233, 5, 'Barangay Batiti'),
(247, 5, 'Barangay Botlog'),
(39, 5, 'Barangay Bugtong Naulid'),
(234, 5, 'Barangay Calamigan'),
(235, 5, 'Barangay Dungon'),
(248, 5, 'Barangay Igbon'),
(236, 5, 'Barangay Jamul-awon'),
(237, 5, 'Barangay Lo-ong'),
(238, 5, 'Barangay Macalbang'),
(239, 5, 'Barangay Macatunao'),
(249, 5, 'Barangay Malangabang'),
(240, 5, 'Barangay Maliogliog'),
(241, 5, 'Barangay Niño'),
(242, 5, 'Barangay Nipa'),
(243, 5, 'Barangay Plandico'),
(244, 5, 'Barangay Poblacion'),
(40, 5, 'Barangay Poblacion Concepcion'),
(250, 5, 'Barangay Polopiña (Bulubadiangan Island)'),
(245, 5, 'Barangay Salvacion'),
(251, 5, 'Barangay Talotu-an'),
(252, 5, 'Barangay Tambaliza (Pan de Azucar Island)'),
(246, 5, 'Barangay Tamis-ac'),
(41, 5, 'Barangay Tipolo'),
(42, 6, 'Others');

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` date NOT NULL,
  `event_time` time DEFAULT NULL,
  `category` enum('Drill','Meeting','Duty Shift','Deployment','Others') NOT NULL DEFAULT 'Others',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `title`, `description`, `event_date`, `event_time`, `category`, `created_at`) VALUES
(1, 'sdgfhj', NULL, '2026-07-12', '13:00:00', 'Meeting', '2026-07-05 14:17:07');

-- --------------------------------------------------------

--
-- Table structure for table `incidents`
--

CREATE TABLE `incidents` (
  `id` int(11) NOT NULL,
  `reference_number` varchar(20) DEFAULT NULL,
  `incident_date` date NOT NULL,
  `incident_time` time NOT NULL,
  `name` varchar(255) NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `municipality` varchar(100) NOT NULL DEFAULT '',
  `address` varchar(255) NOT NULL,
  `street` varchar(255) DEFAULT NULL,
  `incident_type` set('Medical','Vehicular','Others') NOT NULL,
  `vehicle_type` varchar(100) DEFAULT NULL,
  `helmet` enum('Yes','No') DEFAULT NULL,
  `nature_of_illness` text DEFAULT NULL,
  `mechanism_of_injury` varchar(255) DEFAULT NULL,
  `place_of_incident` varchar(255) NOT NULL,
  `driver` varchar(255) DEFAULT NULL,
  `responder` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `municipalities`
--

CREATE TABLE `municipalities` (
  `id` int(11) NOT NULL,
  `municipality_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `municipalities`
--

INSERT INTO `municipalities` (`id`, `municipality_name`) VALUES
(0, 'Ajuy'),
(0, 'Balasan'),
(0, 'Barotac Viejo'),
(2, 'Batad'),
(3, 'Carles'),
(5, 'Concepcion'),
(1, 'Estancia'),
(0, 'Lemery'),
(6, 'Others'),
(4, 'San Dionisio'),
(0, 'San Rafael'),
(0, 'Sara');

-- --------------------------------------------------------

--
-- Table structure for table `places`
--

CREATE TABLE `places` (
  `id` int(11) NOT NULL,
  `place_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `places`
--

INSERT INTO `places` (`id`, `place_name`) VALUES
(1, 'Botongon'),
(2, 'Daan Banwa'),
(3, 'Tanza'),
(4, 'Tacbuyan'),
(5, 'Bayuyan'),
(6, 'Pob. Zone 1'),
(7, 'Pob. Zone II'),
(8, 'Pob. Zone III'),
(9, 'Others');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `addresses`
--
ALTER TABLE `addresses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_municipality_barangay` (`municipality_id`,`barangay_name`),
  ADD KEY `idx_municipality_id` (`municipality_id`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_event_date` (`event_date`),
  ADD KEY `idx_category` (`category`);

--
-- Indexes for table `incidents`
--
ALTER TABLE `incidents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reference_number` (`reference_number`),
  ADD KEY `idx_incident_date` (`incident_date`),
  ADD KEY `idx_incident_type` (`incident_type`),
  ADD KEY `idx_name` (`name`(50)),
  ADD KEY `idx_place` (`place_of_incident`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `municipalities`
--
ALTER TABLE `municipalities`
  ADD UNIQUE KEY `idx_municipality_name` (`municipality_name`);

--
-- Indexes for table `places`
--
ALTER TABLE `places`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `addresses`
--
ALTER TABLE `addresses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=375;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `incidents`
--
ALTER TABLE `incidents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `places`
--
ALTER TABLE `places`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
