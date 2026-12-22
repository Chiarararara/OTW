-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Erstellungszeit: 22. Dez 2026 um 14:00
-- Server-Version: 10.6.23-MariaDB-0ubuntu0.22.04.1
-- PHP-Version: 8.4.29

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Datenbank: `otw`
--

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `Bestellposition`
--

CREATE TABLE `Bestellposition` (
  `PositionID` int(11) NOT NULL,
  `BestellID` int(11) NOT NULL,
  `ProduktID` int(11) NOT NULL,
  `Einzelpreis` decimal(8,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Daten für Tabelle `Bestellposition`
--

INSERT INTO `Bestellposition` (`PositionID`, `BestellID`, `ProduktID`, `Einzelpreis`) VALUES
(1, 1, 6, 32.90),
(2, 1, 26, 24.90),
(3, 1, 38, 12.90),
(4, 1, 58, 26.90),
(5, 5, 6, 32.90),
(6, 5, 26, 24.90),
(7, 5, 38, 12.90),
(8, 5, 58, 26.90),
(9, 2, 1, 24.90),
(10, 2, 21, 29.90),
(11, 2, 41, 14.90),
(12, 2, 61, 24.90),
(13, 6, 1, 24.90),
(14, 6, 21, 29.90),
(15, 6, 41, 14.90),
(16, 6, 61, 24.90),
(17, 3, 15, 29.90),
(18, 3, 35, 19.90),
(19, 3, 51, 15.90),
(20, 3, 55, 22.90),
(21, 7, 15, 29.90),
(22, 7, 35, 19.90),
(23, 7, 51, 15.90),
(24, 7, 55, 22.90),
(25, 4, 12, 27.90),
(26, 4, 32, 27.90),
(27, 4, 48, 11.90),
(28, 4, 68, 21.90),
(29, 8, 12, 27.90),
(30, 8, 32, 27.90),
(31, 8, 48, 11.90),
(32, 8, 68, 21.90),
(64, 9, 22, 29.90);

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `Bestellung`
--

CREATE TABLE `Bestellung` (
  `BestellID` int(11) NOT NULL,
  `Bestelldatum` date NOT NULL,
  `Versanddatum` date DEFAULT NULL,
  `Bestellstatus` varchar(30) DEFAULT 'offen',
  `KundenID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Daten für Tabelle `Bestellung`
--

INSERT INTO `Bestellung` (`BestellID`, `Bestelldatum`, `Versanddatum`, `Bestellstatus`, `KundenID`) VALUES
(1, '2026-09-02', '2026-09-04', 'geliefert', 1),
(2, '2026-09-02', '2026-09-04', 'geliefert', 2),
(3, '2026-10-15', '2026-10-17', 'geliefert', 6),
(4, '2026-11-11', '2026-11-13', 'retourniert', 3),
(5, '2026-11-12', '2026-11-14', 'geliefert', 4),
(6, '2026-11-18', '2026-11-20', 'geliefert', 5),
(7, '2026-11-28', '2026-12-01', 'versendet', 9),
(8, '2026-12-02', NULL, 'offen', 8),
(9, '2026-12-05', '2026-12-08', 'versendet', 2);

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `Bezahlung`
--

CREATE TABLE `Bezahlung` (
  `BezahlungID` int(11) NOT NULL,
  `Betrag` decimal(8,2) NOT NULL,
  `Bezahldatum` date NOT NULL,
  `Bezahlart` varchar(30) DEFAULT NULL,
  `BestellID` int(11) NOT NULL,
  CONSTRAINT `chk_betrag` CHECK (`Betrag` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Daten für Tabelle `Bezahlung`
--

INSERT INTO `Bezahlung` (`BezahlungID`, `Betrag`, `Bezahldatum`, `Bezahlart`, `BestellID`) VALUES
(1, 20.00, '2026-09-02', 'Kreditkarte', 1),
(2, 20.00, '2026-09-02', 'Rechnung', 2),
(3, 88.60, '2026-10-15', 'Twint', 3),
(4, 20.00, '2026-11-11', 'Kreditkarte', 4),
(5, 20.00, '2026-11-12', 'Rechnung', 5),
(6, 20.00, '2026-11-18', 'Twint', 6),
(7, 88.60, '2026-11-28', 'Kreditkarte', 7),
(8, 29.90, '2026-12-05', 'Rechnung', 9),
(9, 20.00, '2026-12-02', 'Twint', 8);

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `Challenge`
--

CREATE TABLE `Challenge` (
  `ChallengeID` int(11) NOT NULL,
  `Name` varchar(100) NOT NULL,
  `Challenge_Status` varchar(30) DEFAULT 'geplant',
  `Hashtag` varchar(50) DEFAULT NULL,
  `Mindestalter` int(11) DEFAULT 16
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Daten für Tabelle `Challenge`
--

INSERT INTO `Challenge` (`ChallengeID`, `Name`, `Challenge_Status`, `Hashtag`, `Mindestalter`) VALUES
(1, 'Lunch with a view', 'laufend', '#TakeOTWfurther', 18);

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `Kunde`
--

CREATE TABLE `Kunde` (
  `KundenID` int(11) NOT NULL,
  `Vorname` varchar(50) NOT NULL,
  `Nachname` varchar(50) NOT NULL,
  `Telefon` varchar(20) DEFAULT NULL,
  `Strasse` varchar(100) DEFAULT NULL,
  `PLZ` varchar(10) DEFAULT NULL,
  `Ort` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Daten für Tabelle `Kunde`
--

INSERT INTO `Kunde` (`KundenID`, `Vorname`, `Nachname`, `Telefon`, `Strasse`, `PLZ`, `Ort`) VALUES
(1, 'Lena', 'Meier', '079 111 22 33', 'Bahnhofstrasse 12', '6210', 'Sursee'),
(2, 'Noah', 'Keller', '078 222 33 44', 'Seestrasse 5', '6003', 'Luzern'),
(3, 'Mia', 'Huber', '076 333 44 55', 'Dorfstrasse 8', '6020', 'Emmenbrücke'),
(4, 'Luca', 'Schmid', '079 444 55 66', 'Kirchweg 3', '6280', 'Hochdorf'),
(5, 'Sara', 'Brunner', '078 555 66 77', 'Hauptstrasse 21', '6130', 'Willisau'),
(6, 'Elias', 'Fischer', '076 666 77 88', 'Rosenweg 14', '6260', 'Reiden'),
(7, 'Emma', 'Weber', '079 777 88 99', 'Lindenstrasse 2', '6017', 'Ruswil'),
(8, 'Jonas', 'Steiner', '078 888 99 00', 'Mühleweg 9', '6210', 'Sursee'),
(9, 'Anna', 'Baumann', '076 999 00 11', 'Gartenstrasse 6', '6005', 'Luzern'),
(10, 'Leon', 'Graf', '079 123 45 67', 'Schulhausweg 1', '6214', 'Schenkon');

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `Produkt`
--

CREATE TABLE `Produkt` (
  `ProduktID` int(11) NOT NULL,
  `Artikelnummer` varchar(20) NOT NULL,
  `Produktname` varchar(100) NOT NULL,
  `Kategorie` varchar(50) DEFAULT NULL,
  `Material` varchar(50) DEFAULT NULL,
  `Farbe` varchar(30) DEFAULT NULL,
  `Groesse` varchar(10) DEFAULT NULL,
  `Preis` decimal(8,2) NOT NULL,
  `Bild` varchar(255) DEFAULT NULL,
  `SetID` int(11) DEFAULT NULL,
  CONSTRAINT `chk_produkt_preis` CHECK (`Preis` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Daten für Tabelle `Produkt`
--

INSERT INTO `Produkt` (`ProduktID`, `Artikelnummer`, `Produktname`, `Kategorie`, `Material`, `Farbe`, `Groesse`, `Preis`, `Bild`, `SetID`) VALUES
(1, 'LB-BAM-BEI', 'Lunchbox Bambus Vanilla Beige', 'Lunchbox', 'Bambus', 'Vanilla Beige', '1000 ml', 24.90, 'img/produkte/lb-bam-bei.webp', 2),
(2, 'LB-BAM-GRN', 'Lunchbox Bambus Fresh Green', 'Lunchbox', 'Bambus', 'Fresh Green', '1000 ml', 24.90, 'img/produkte/lb-bam-grn.webp', NULL),
(3, 'LB-BAM-PNK', 'Lunchbox Bambus Berry Pink', 'Lunchbox', 'Bambus', 'Berry Pink', '1000 ml', 24.90, 'img/produkte/lb-bam-pnk.webp', NULL),
(4, 'LB-BAM-GRY', 'Lunchbox Bambus Cloud Grey', 'Lunchbox', 'Bambus', 'Cloud Grey', '1000 ml', 24.90, 'img/produkte/lb-bam-gry.webp', NULL),
(5, 'LB-EDS-BEI', 'Lunchbox Edelstahl Vanilla Beige', 'Lunchbox', 'Edelstahl', 'Vanilla Beige', '1000 ml', 32.90, 'img/produkte/lb-eds-bei.webp', NULL),
(6, 'LB-EDS-GRN', 'Lunchbox Edelstahl Fresh Green', 'Lunchbox', 'Edelstahl', 'Fresh Green', '1000 ml', 32.90, 'img/produkte/lb-eds-grn.webp', 1),
(7, 'LB-EDS-PNK', 'Lunchbox Edelstahl Berry Pink', 'Lunchbox', 'Edelstahl', 'Berry Pink', '1000 ml', 32.90, 'img/produkte/lb-eds-pnk.webp', NULL),
(8, 'LB-EDS-GRY', 'Lunchbox Edelstahl Cloud Grey', 'Lunchbox', 'Edelstahl', 'Cloud Grey', '1000 ml', 32.90, 'img/produkte/lb-eds-gry.webp', NULL),
(9, 'LB-GLA-BEI', 'Lunchbox Glas Vanilla Beige', 'Lunchbox', 'Glas', 'Vanilla Beige', '1000 ml', 27.90, 'img/produkte/lb-gla-bei.webp', NULL),
(10, 'LB-GLA-GRN', 'Lunchbox Glas Fresh Green', 'Lunchbox', 'Glas', 'Fresh Green', '1000 ml', 27.90, 'img/produkte/lb-gla-grn.webp', NULL),
(11, 'LB-GLA-PNK', 'Lunchbox Glas Berry Pink', 'Lunchbox', 'Glas', 'Berry Pink', '1000 ml', 27.90, 'img/produkte/lb-gla-pnk.webp', NULL),
(12, 'LB-GLA-GRY', 'Lunchbox Glas Cloud Grey', 'Lunchbox', 'Glas', 'Cloud Grey', '1000 ml', 27.90, 'img/produkte/lb-gla-gry.webp', 4),
(13, 'LB-HOL-BEI', 'Lunchbox Holz Vanilla Beige', 'Lunchbox', 'Holz', 'Vanilla Beige', '1000 ml', 29.90, 'img/produkte/lb-hol-bei.webp', NULL),
(14, 'LB-HOL-GRN', 'Lunchbox Holz Fresh Green', 'Lunchbox', 'Holz', 'Fresh Green', '1000 ml', 29.90, 'img/produkte/lb-hol-grn.webp', NULL),
(15, 'LB-HOL-PNK', 'Lunchbox Holz Berry Pink', 'Lunchbox', 'Holz', 'Berry Pink', '1000 ml', 29.90, 'img/produkte/lb-hol-pnk.webp', 3),
(16, 'LB-HOL-GRY', 'Lunchbox Holz Cloud Grey', 'Lunchbox', 'Holz', 'Cloud Grey', '1000 ml', 29.90, 'img/produkte/lb-hol-gry.webp', NULL),
(17, 'LB-KOR-BEI', 'Lunchbox Kork Vanilla Beige', 'Lunchbox', 'Kork', 'Vanilla Beige', '1000 ml', 26.90, 'img/produkte/lb-kor-bei.webp', NULL),
(18, 'LB-KOR-GRN', 'Lunchbox Kork Fresh Green', 'Lunchbox', 'Kork', 'Fresh Green', '1000 ml', 26.90, 'img/produkte/lb-kor-grn.webp', NULL),
(19, 'LB-KOR-PNK', 'Lunchbox Kork Berry Pink', 'Lunchbox', 'Kork', 'Berry Pink', '1000 ml', 26.90, 'img/produkte/lb-kor-pnk.webp', NULL),
(20, 'LB-KOR-GRY', 'Lunchbox Kork Cloud Grey', 'Lunchbox', 'Kork', 'Cloud Grey', '1000 ml', 26.90, 'img/produkte/lb-kor-gry.webp', NULL),
(21, 'TF-EDS-BEI', 'Trinkflasche Edelstahl Vanilla Beige', 'Trinkflasche', 'Edelstahl', 'Vanilla Beige', '500 ml', 29.90, 'img/produkte/tf-eds-bei.webp', 2),
(22, 'TF-EDS-GRN', 'Trinkflasche Edelstahl Fresh Green', 'Trinkflasche', 'Edelstahl', 'Fresh Green', '500 ml', 29.90, 'img/produkte/tf-eds-grn.webp', NULL),
(23, 'TF-EDS-PNK', 'Trinkflasche Edelstahl Berry Pink', 'Trinkflasche', 'Edelstahl', 'Berry Pink', '500 ml', 29.90, 'img/produkte/tf-eds-pnk.webp', NULL),
(24, 'TF-EDS-GRY', 'Trinkflasche Edelstahl Cloud Grey', 'Trinkflasche', 'Edelstahl', 'Cloud Grey', '500 ml', 29.90, 'img/produkte/tf-eds-gry.webp', NULL),
(25, 'TF-GLA-BEI', 'Trinkflasche Glas Vanilla Beige', 'Trinkflasche', 'Glas', 'Vanilla Beige', '500 ml', 24.90, 'img/produkte/tf-gla-bei.webp', NULL),
(26, 'TF-GLA-GRN', 'Trinkflasche Glas Fresh Green', 'Trinkflasche', 'Glas', 'Fresh Green', '500 ml', 24.90, 'img/produkte/tf-gla-grn.webp', 1),
(27, 'TF-GLA-PNK', 'Trinkflasche Glas Berry Pink', 'Trinkflasche', 'Glas', 'Berry Pink', '500 ml', 24.90, 'img/produkte/tf-gla-pnk.webp', NULL),
(28, 'TF-GLA-GRY', 'Trinkflasche Glas Cloud Grey', 'Trinkflasche', 'Glas', 'Cloud Grey', '500 ml', 24.90, 'img/produkte/tf-gla-gry.webp', NULL),
(29, 'TF-BAM-BEI', 'Trinkflasche Bambus Vanilla Beige', 'Trinkflasche', 'Bambus', 'Vanilla Beige', '500 ml', 27.90, 'img/produkte/tf-bam-bei.webp', NULL),
(30, 'TF-BAM-GRN', 'Trinkflasche Bambus Fresh Green', 'Trinkflasche', 'Bambus', 'Fresh Green', '500 ml', 27.90, 'img/produkte/tf-bam-grn.webp', NULL),
(31, 'TF-BAM-PNK', 'Trinkflasche Bambus Berry Pink', 'Trinkflasche', 'Bambus', 'Berry Pink', '500 ml', 27.90, 'img/produkte/tf-bam-pnk.webp', NULL),
(32, 'TF-BAM-GRY', 'Trinkflasche Bambus Cloud Grey', 'Trinkflasche', 'Bambus', 'Cloud Grey', '500 ml', 27.90, 'img/produkte/tf-bam-gry.webp', 4),
(33, 'TF-BIO-BEI', 'Trinkflasche Bio-Kunststoff Vanilla Beige', 'Trinkflasche', 'Bio-Kunststoff', 'Vanilla Beige', '500 ml', 19.90, 'img/produkte/tf-bio-bei.webp', NULL),
(34, 'TF-BIO-GRN', 'Trinkflasche Bio-Kunststoff Fresh Green', 'Trinkflasche', 'Bio-Kunststoff', 'Fresh Green', '500 ml', 19.90, 'img/produkte/tf-bio-grn.webp', NULL),
(35, 'TF-BIO-PNK', 'Trinkflasche Bio-Kunststoff Berry Pink', 'Trinkflasche', 'Bio-Kunststoff', 'Berry Pink', '500 ml', 19.90, 'img/produkte/tf-bio-pnk.webp', 3),
(36, 'TF-BIO-GRY', 'Trinkflasche Bio-Kunststoff Cloud Grey', 'Trinkflasche', 'Bio-Kunststoff', 'Cloud Grey', '500 ml', 19.90, 'img/produkte/tf-bio-gry.webp', NULL),
(37, 'BH-BBW-BEI', 'Besteckhuelle Bio-Baumwolle Vanilla Beige', 'Besteckhuelle', 'Bio-Baumwolle', 'Vanilla Beige', 'Standard', 12.90, 'img/produkte/bh-bbw-bei.webp', NULL),
(38, 'BH-BBW-GRN', 'Besteckhuelle Bio-Baumwolle Fresh Green', 'Besteckhuelle', 'Bio-Baumwolle', 'Fresh Green', 'Standard', 12.90, 'img/produkte/bh-bbw-grn.webp', 1),
(39, 'BH-BBW-PNK', 'Besteckhuelle Bio-Baumwolle Berry Pink', 'Besteckhuelle', 'Bio-Baumwolle', 'Berry Pink', 'Standard', 12.90, 'img/produkte/bh-bbw-pnk.webp', NULL),
(40, 'BH-BBW-GRY', 'Besteckhuelle Bio-Baumwolle Cloud Grey', 'Besteckhuelle', 'Bio-Baumwolle', 'Cloud Grey', 'Standard', 12.90, 'img/produkte/bh-bbw-gry.webp', NULL),
(41, 'BH-LEI-BEI', 'Besteckhuelle Leinen Vanilla Beige', 'Besteckhuelle', 'Leinen', 'Vanilla Beige', 'Standard', 14.90, 'img/produkte/bh-lei-bei.webp', 2),
(42, 'BH-LEI-GRN', 'Besteckhuelle Leinen Fresh Green', 'Besteckhuelle', 'Leinen', 'Fresh Green', 'Standard', 14.90, 'img/produkte/bh-lei-grn.webp', NULL),
(43, 'BH-LEI-PNK', 'Besteckhuelle Leinen Berry Pink', 'Besteckhuelle', 'Leinen', 'Berry Pink', 'Standard', 14.90, 'img/produkte/bh-lei-pnk.webp', NULL),
(44, 'BH-LEI-GRY', 'Besteckhuelle Leinen Cloud Grey', 'Besteckhuelle', 'Leinen', 'Cloud Grey', 'Standard', 14.90, 'img/produkte/bh-lei-gry.webp', NULL),
(45, 'BH-FIL-BEI', 'Besteckhuelle Filz Vanilla Beige', 'Besteckhuelle', 'Filz', 'Vanilla Beige', 'Standard', 11.90, 'img/produkte/bh-fil-bei.webp', NULL),
(46, 'BH-FIL-GRN', 'Besteckhuelle Filz Fresh Green', 'Besteckhuelle', 'Filz', 'Fresh Green', 'Standard', 11.90, 'img/produkte/bh-fil-grn.webp', NULL),
(47, 'BH-FIL-PNK', 'Besteckhuelle Filz Berry Pink', 'Besteckhuelle', 'Filz', 'Berry Pink', 'Standard', 11.90, 'img/produkte/bh-fil-pnk.webp', NULL),
(48, 'BH-FIL-GRY', 'Besteckhuelle Filz Cloud Grey', 'Besteckhuelle', 'Filz', 'Cloud Grey', 'Standard', 11.90, 'img/produkte/bh-fil-gry.webp', 4),
(49, 'BH-KOR-BEI', 'Besteckhuelle Kork Vanilla Beige', 'Besteckhuelle', 'Kork', 'Vanilla Beige', 'Standard', 15.90, 'img/produkte/bh-kor-bei.webp', NULL),
(50, 'BH-KOR-GRN', 'Besteckhuelle Kork Fresh Green', 'Besteckhuelle', 'Kork', 'Fresh Green', 'Standard', 15.90, 'img/produkte/bh-kor-grn.webp', NULL),
(51, 'BH-KOR-PNK', 'Besteckhuelle Kork Berry Pink', 'Besteckhuelle', 'Kork', 'Berry Pink', 'Standard', 15.90, 'img/produkte/bh-kor-pnk.webp', 3),
(52, 'BH-KOR-GRY', 'Besteckhuelle Kork Cloud Grey', 'Besteckhuelle', 'Kork', 'Cloud Grey', 'Standard', 15.90, 'img/produkte/bh-kor-gry.webp', NULL),
(53, 'TA-JUT-BEI', 'Tasche Jute Vanilla Beige', 'Tasche', 'Jute', 'Vanilla Beige', '10 L', 22.90, 'img/produkte/ta-jut-bei.webp', NULL),
(54, 'TA-JUT-GRN', 'Tasche Jute Fresh Green', 'Tasche', 'Jute', 'Fresh Green', '10 L', 22.90, 'img/produkte/ta-jut-grn.webp', NULL),
(55, 'TA-JUT-PNK', 'Tasche Jute Berry Pink', 'Tasche', 'Jute', 'Berry Pink', '10 L', 22.90, 'img/produkte/ta-jut-pnk.webp', 3),
(56, 'TA-JUT-GRY', 'Tasche Jute Cloud Grey', 'Tasche', 'Jute', 'Cloud Grey', '10 L', 22.90, 'img/produkte/ta-jut-gry.webp', NULL),
(57, 'TA-HAN-BEI', 'Tasche Hanf Vanilla Beige', 'Tasche', 'Hanf', 'Vanilla Beige', '10 L', 26.90, 'img/produkte/ta-han-bei.webp', NULL),
(58, 'TA-HAN-GRN', 'Tasche Hanf Fresh Green', 'Tasche', 'Hanf', 'Fresh Green', '10 L', 26.90, 'img/produkte/ta-han-grn.webp', 1),
(59, 'TA-HAN-PNK', 'Tasche Hanf Berry Pink', 'Tasche', 'Hanf', 'Berry Pink', '10 L', 26.90, 'img/produkte/ta-han-pnk.webp', NULL),
(60, 'TA-HAN-GRY', 'Tasche Hanf Cloud Grey', 'Tasche', 'Hanf', 'Cloud Grey', '10 L', 26.90, 'img/produkte/ta-han-gry.webp', NULL),
(61, 'TA-BBW-BEI', 'Tasche Bio-Baumwolle Vanilla Beige', 'Tasche', 'Bio-Baumwolle', 'Vanilla Beige', '10 L', 24.90, 'img/produkte/ta-bbw-bei.webp', 2),
(62, 'TA-BBW-GRN', 'Tasche Bio-Baumwolle Fresh Green', 'Tasche', 'Bio-Baumwolle', 'Fresh Green', '10 L', 24.90, 'img/produkte/ta-bbw-grn.webp', NULL),
(63, 'TA-BBW-PNK', 'Tasche Bio-Baumwolle Berry Pink', 'Tasche', 'Bio-Baumwolle', 'Berry Pink', '10 L', 24.90, 'img/produkte/ta-bbw-pnk.webp', NULL),
(64, 'TA-BBW-GRY', 'Tasche Bio-Baumwolle Cloud Grey', 'Tasche', 'Bio-Baumwolle', 'Cloud Grey', '10 L', 24.90, 'img/produkte/ta-bbw-gry.webp', NULL),
(65, 'TA-PET-BEI', 'Tasche Recyceltes PET Vanilla Beige', 'Tasche', 'Recyceltes PET', 'Vanilla Beige', '10 L', 21.90, 'img/produkte/ta-pet-bei.webp', NULL),
(66, 'TA-PET-GRN', 'Tasche Recyceltes PET Fresh Green', 'Tasche', 'Recyceltes PET', 'Fresh Green', '10 L', 21.90, 'img/produkte/ta-pet-grn.webp', NULL),
(67, 'TA-PET-PNK', 'Tasche Recyceltes PET Berry Pink', 'Tasche', 'Recyceltes PET', 'Berry Pink', '10 L', 21.90, 'img/produkte/ta-pet-pnk.webp', NULL),
(68, 'TA-PET-GRY', 'Tasche Recyceltes PET Cloud Grey', 'Tasche', 'Recyceltes PET', 'Cloud Grey', '10 L', 21.90, 'img/produkte/ta-pet-gry.webp', 4);

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `Produktset`
--

CREATE TABLE `Produktset` (
  `SetID` int(11) NOT NULL,
  `Setname` varchar(50) NOT NULL,
  `Farbe` varchar(30) NOT NULL,
  `Setpreis` decimal(8,2) NOT NULL,
  `Bild` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Daten für Tabelle `Produktset`
--

INSERT INTO `Produktset` (`SetID`, `Setname`, `Farbe`, `Setpreis`, `Bild`) VALUES
(1, 'Fresh Green Set', 'Fresh Green', 97.60, 'img/sets/otw-set-fresh-green.webp'),
(2, 'Vanilla Beige Set', 'Vanilla Beige', 94.60, 'img/sets/otw-set-vanilla-beige.webp'),
(3, 'Berry Pink Set', 'Berry Pink', 88.60, 'img/sets/otw-set-berry-pink.webp'),
(4, 'Cloud Grey Set', 'Cloud Grey', 89.60, 'img/sets/otw-set-cloud-grey.webp');

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `Retoure`
--

CREATE TABLE `Retoure` (
  `RetoureID` int(11) NOT NULL,
  `BestellID` int(11) NOT NULL,
  `Retourdatum` date NOT NULL,
  `Retourgrund` varchar(255) DEFAULT NULL,
  `Retourstatus` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Daten für Tabelle `Retoure`
--

INSERT INTO `Retoure` (`RetoureID`, `BestellID`, `Retourdatum`, `Retourgrund`, `Retourstatus`) VALUES
(1, 4, '2026-11-20', 'Farbe gefällt nicht', 'erstattet');

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `SocialMediaBeitrag`
--

CREATE TABLE `SocialMediaBeitrag` (
  `BeitragID` int(11) NOT NULL,
  `Plattform` varchar(30) NOT NULL,
  `URL` varchar(255) NOT NULL,
  `Veroeffentlicht_am` date DEFAULT NULL,
  `Geprueft` tinyint(1) DEFAULT 0,
  `TeilnahmeID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Daten für Tabelle `SocialMediaBeitrag`
--

INSERT INTO `SocialMediaBeitrag` (`BeitragID`, `Plattform`, `URL`, `Veroeffentlicht_am`, `Geprueft`, `TeilnahmeID`) VALUES
(1, 'Instagram', 'https://instagram.com/p/otw001', '2026-09-08', 1, 1),
(3, 'Instagram', 'https://instagram.com/p/otw002', '2026-09-09', 1, 2),
(4, 'Instagram', 'https://instagram.com/p/otw003', '2026-11-18', 0, 4),
(6, 'Instagram', 'https://instagram.com/p/otw004', '2026-11-24', 0, 5);

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `Teilnahme`
--

CREATE TABLE `Teilnahme` (
  `TeilnahmeID` int(11) NOT NULL,
  `KundenID` int(11) NOT NULL,
  `ChallengeID` int(11) NOT NULL,
  `Anmeldedatum` date DEFAULT NULL,
  `Instagram_Name` varchar(50) DEFAULT NULL,
  `BestellID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Daten für Tabelle `Teilnahme`
--

INSERT INTO `Teilnahme` (`TeilnahmeID`, `KundenID`, `ChallengeID`, `Anmeldedatum`, `Instagram_Name`, `BestellID`) VALUES
(1, 1, 1, '2026-09-02', 'green.lunch.days', 1),
(2, 2, 1, '2026-09-02', 'unterwegs.mit.otw', 2),
(3, 3, 1, '2026-11-11', 'lunchbox.love', 4),
(4, 4, 1, '2026-11-12', 'mia.takes.otw', 5),
(5, 5, 1, '2026-11-18', 'take.it.further', 6),
(6, 8, 1, '2026-12-02', 'daily.otw.vibes', 8);

--
-- Indizes der exportierten Tabellen
--

--
-- Indizes für die Tabelle `Bestellposition`
--
ALTER TABLE `Bestellposition`
  ADD PRIMARY KEY (`PositionID`),
  ADD KEY `fk_position_bestellung` (`BestellID`),
  ADD KEY `fk_position_produkt` (`ProduktID`);

--
-- Indizes für die Tabelle `Bestellung`
--
ALTER TABLE `Bestellung`
  ADD PRIMARY KEY (`BestellID`),
  ADD KEY `KundenID` (`KundenID`);

--
-- Indizes für die Tabelle `Bezahlung`
--
ALTER TABLE `Bezahlung`
  ADD PRIMARY KEY (`BezahlungID`),
  ADD KEY `fk_bezahlung_bestellung` (`BestellID`);

--
-- Indizes für die Tabelle `Challenge`
--
ALTER TABLE `Challenge`
  ADD PRIMARY KEY (`ChallengeID`);

--
-- Indizes für die Tabelle `Kunde`
--
ALTER TABLE `Kunde`
  ADD PRIMARY KEY (`KundenID`);

--
-- Indizes für die Tabelle `Produkt`
--
ALTER TABLE `Produkt`
  ADD PRIMARY KEY (`ProduktID`),
  ADD UNIQUE KEY `Artikelnummer` (`Artikelnummer`),
  ADD KEY `fk_produkt_set` (`SetID`);

--
-- Indizes für die Tabelle `Produktset`
--
ALTER TABLE `Produktset`
  ADD PRIMARY KEY (`SetID`);

--
-- Indizes für die Tabelle `Retoure`
--
ALTER TABLE `Retoure`
  ADD PRIMARY KEY (`RetoureID`),
  ADD KEY `fk_retoure_bestellung` (`BestellID`);

--
-- Indizes für die Tabelle `SocialMediaBeitrag`
--
ALTER TABLE `SocialMediaBeitrag`
  ADD PRIMARY KEY (`BeitragID`),
  ADD KEY `fk_beitrag_teilnahme` (`TeilnahmeID`);

--
-- Indizes für die Tabelle `Teilnahme`
--
ALTER TABLE `Teilnahme`
  ADD PRIMARY KEY (`TeilnahmeID`),
  ADD UNIQUE KEY `uq_teilnahme` (`KundenID`,`ChallengeID`),
  ADD UNIQUE KEY `uq_teilnahme_bestellung` (`BestellID`),
  ADD KEY `fk_teilnahme_challenge` (`ChallengeID`);

--
-- AUTO_INCREMENT für exportierte Tabellen
--

--
-- AUTO_INCREMENT für Tabelle `Bestellposition`
--
ALTER TABLE `Bestellposition`
  MODIFY `PositionID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT für Tabelle `Bestellung`
--
ALTER TABLE `Bestellung`
  MODIFY `BestellID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT für Tabelle `Bezahlung`
--
ALTER TABLE `Bezahlung`
  MODIFY `BezahlungID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `Challenge`
--
ALTER TABLE `Challenge`
  MODIFY `ChallengeID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT für Tabelle `Kunde`
--
ALTER TABLE `Kunde`
  MODIFY `KundenID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT für Tabelle `Produkt`
--
ALTER TABLE `Produkt`
  MODIFY `ProduktID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT für Tabelle `Produktset`
--
ALTER TABLE `Produktset`
  MODIFY `SetID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT für Tabelle `Retoure`
--
ALTER TABLE `Retoure`
  MODIFY `RetoureID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT für Tabelle `SocialMediaBeitrag`
--
ALTER TABLE `SocialMediaBeitrag`
  MODIFY `BeitragID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT für Tabelle `Teilnahme`
--
ALTER TABLE `Teilnahme`
  MODIFY `TeilnahmeID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints der exportierten Tabellen
--

--
-- Constraints der Tabelle `Bestellposition`
--
ALTER TABLE `Bestellposition`
  ADD CONSTRAINT `fk_position_bestellung` FOREIGN KEY (`BestellID`) REFERENCES `Bestellung` (`BestellID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_position_produkt` FOREIGN KEY (`ProduktID`) REFERENCES `Produkt` (`ProduktID`);

--
-- Constraints der Tabelle `Bestellung`
--
ALTER TABLE `Bestellung`
  ADD CONSTRAINT `Bestellung_ibfk_1` FOREIGN KEY (`KundenID`) REFERENCES `Kunde` (`KundenID`);

--
-- Constraints der Tabelle `Bezahlung`
--
ALTER TABLE `Bezahlung`
  ADD CONSTRAINT `fk_bezahlung_bestellung` FOREIGN KEY (`BestellID`) REFERENCES `Bestellung` (`BestellID`);

--
-- Constraints der Tabelle `Produkt`
--
ALTER TABLE `Produkt`
  ADD CONSTRAINT `fk_produkt_set` FOREIGN KEY (`SetID`) REFERENCES `Produktset` (`SetID`);

--
-- Constraints der Tabelle `Retoure`
--
ALTER TABLE `Retoure`
  ADD CONSTRAINT `fk_retoure_bestellung` FOREIGN KEY (`BestellID`) REFERENCES `Bestellung` (`BestellID`) ON DELETE CASCADE;

--
-- Constraints der Tabelle `SocialMediaBeitrag`
--
ALTER TABLE `SocialMediaBeitrag`
  ADD CONSTRAINT `fk_beitrag_teilnahme` FOREIGN KEY (`TeilnahmeID`) REFERENCES `Teilnahme` (`TeilnahmeID`) ON DELETE CASCADE;

--
-- Constraints der Tabelle `Teilnahme`
--
ALTER TABLE `Teilnahme`
  ADD CONSTRAINT `fk_teilnahme_bestellung` FOREIGN KEY (`BestellID`) REFERENCES `Bestellung` (`BestellID`),
  ADD CONSTRAINT `fk_teilnahme_challenge` FOREIGN KEY (`ChallengeID`) REFERENCES `Challenge` (`ChallengeID`),
  ADD CONSTRAINT `fk_teilnahme_kunde` FOREIGN KEY (`KundenID`) REFERENCES `Kunde` (`KundenID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
