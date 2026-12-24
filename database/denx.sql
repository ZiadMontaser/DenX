-- DenX database schema (fresh install).
--
-- Creates the `denx` database with every table the application uses. It does
-- not create any login: run `php bin/create-admin.php` afterwards.
-- To bring an EXISTING database up to date, run `php bin/migrate.php` instead.

-- Unknown birthdates are stored as 0000-00-00, which MySQL's stricter modes reject.
SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION';

CREATE DATABASE IF NOT EXISTS `denx` DEFAULT CHARACTER SET utf8mb4;
USE `denx`;

-- Staff ---------------------------------------------------------------------

-- type: 1 = admin, 2 = receptionist, 3 = dentist, 4 = super admin
CREATE TABLE `staff` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `password` varchar(255) NOT NULL,
  `sex` varchar(22) NOT NULL DEFAULT '',
  `birthdate` date NOT NULL DEFAULT '0000-00-00',
  `address` varchar(512) NOT NULL DEFAULT '',
  `nationality` varchar(120) NOT NULL DEFAULT '',
  `phone` varchar(60) NOT NULL DEFAULT '',
  `ssn` varchar(60) NOT NULL DEFAULT '',
  `hidden` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `admins_ibfk_1` FOREIGN KEY (`id`) REFERENCES `staff` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `dentists` (
  `id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `dentists_ibfk_1` FOREIGN KEY (`id`) REFERENCES `staff` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `receptionists` (
  `id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `receptionists_ibfk_1` FOREIGN KEY (`id`) REFERENCES `staff` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Patients and visits --------------------------------------------------------

-- `ssn` holds the patient's PHONE number and `sn` the social security number.
-- The names are historical; the whole application relies on them.
CREATE TABLE `patients` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `ssn` varchar(20) NOT NULL,
  `Comment` text NOT NULL,
  `sex` varchar(22) NOT NULL,
  `birthdate` date NOT NULL,
  `address` varchar(512) NOT NULL,
  `nationality` varchar(120) NOT NULL,
  `sn` varchar(60) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `ssn` (`ssn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- `payment` is the entry fee; treatment prices live in `surgeries`.
CREATE TABLE `visits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patientId` int(11) NOT NULL,
  `dentistId` int(11) NOT NULL,
  `start` datetime NOT NULL,
  `end` datetime NOT NULL,
  `done` int(11) NOT NULL DEFAULT 0,
  `payment` double NOT NULL DEFAULT 0,
  `Comment` text NOT NULL,
  `entry` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `visits_ibfk_1` (`patientId`),
  KEY `visits_ibfk_2` (`dentistId`),
  KEY `visits_start` (`start`),
  CONSTRAINT `visits_ibfk_1` FOREIGN KEY (`patientId`) REFERENCES `patients` (`id`),
  CONSTRAINT `visits_ibfk_2` FOREIGN KEY (`dentistId`) REFERENCES `dentists` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Per-visit lists ------------------------------------------------------------

CREATE TABLE `diagnosis` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `visitId` int(11) NOT NULL,
  `tooth` varchar(22) NOT NULL,
  `diagnosis` varchar(512) NOT NULL,
  `price` double NOT NULL DEFAULT 0,
  `Comment` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `visitId` (`visitId`),
  CONSTRAINT `diagnosis_ibfk_1` FOREIGN KEY (`visitId`) REFERENCES `visits` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `surgeries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `visitId` int(11) NOT NULL,
  `tooth` varchar(512) NOT NULL,
  `surgery` varchar(512) NOT NULL,
  `price` double NOT NULL DEFAULT 0,
  `Comment` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `visitId` (`visitId`),
  CONSTRAINT `surgeries_ibfk_1` FOREIGN KEY (`visitId`) REFERENCES `visits` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `prescription` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `visitId` int(11) NOT NULL,
  `medicine` varchar(120) NOT NULL,
  `mg` int(11) NOT NULL DEFAULT 0,
  `dose` varchar(200) NOT NULL,
  `medicineId` int(11) DEFAULT NULL,
  `Comment` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `visitId` (`visitId`),
  CONSTRAINT `prescription_ibfk_3` FOREIGN KEY (`visitId`) REFERENCES `visits` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Clinic information -----------------------------------------------------------

CREATE TABLE `fd` (
  `cr` text NOT NULL,
  `code` text NOT NULL,
  `box` text NOT NULL,
  `name` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `fd` (`cr`, `code`, `box`, `name`) VALUES ('0', '411', '699', 'alkamil clinic');

CREATE TABLE `phones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `phone` text NOT NULL,
  `description` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Per-visit notes: one row per visit, saving again updates it ------------------

CREATE TABLE `complaints` (
  `Patient_ID` int(11) NOT NULL,
  `Visit_ID` int(11) NOT NULL,
  `Complaint` text NOT NULL,
  `Frequency` text NOT NULL,
  `Duration` text NOT NULL,
  PRIMARY KEY (`Patient_ID`, `Visit_ID`),
  KEY `Visit_ID` (`Visit_ID`),
  CONSTRAINT `complaints_patient` FOREIGN KEY (`Patient_ID`) REFERENCES `patients` (`id`),
  CONSTRAINT `complaints_visit` FOREIGN KEY (`Visit_ID`) REFERENCES `visits` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `vital_signs` (
  `Patient_ID` int(11) NOT NULL,
  `Visit_ID` int(11) NOT NULL,
  `Temp` varchar(60) NOT NULL,
  `GCS` varchar(60) NOT NULL,
  `Pulse` varchar(60) NOT NULL,
  `Resp` varchar(60) NOT NULL,
  `BP_sys` varchar(60) NOT NULL,
  `BP_dia` varchar(60) NOT NULL,
  PRIMARY KEY (`Patient_ID`, `Visit_ID`),
  KEY `Visit_ID` (`Visit_ID`),
  CONSTRAINT `vital_signs_patient` FOREIGN KEY (`Patient_ID`) REFERENCES `patients` (`id`),
  CONSTRAINT `vital_signs_visit` FOREIGN KEY (`Visit_ID`) REFERENCES `visits` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `treatment_plan` (
  `Patient_ID` int(11) NOT NULL,
  `Visit_ID` int(11) NOT NULL,
  `Plan` text NOT NULL,
  `Advice` text NOT NULL,
  PRIMARY KEY (`Patient_ID`, `Visit_ID`),
  KEY `Visit_ID` (`Visit_ID`),
  CONSTRAINT `treatment_plan_patient` FOREIGN KEY (`Patient_ID`) REFERENCES `patients` (`id`),
  CONSTRAINT `treatment_plan_visit` FOREIGN KEY (`Visit_ID`) REFERENCES `visits` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `examinations` (
  `Patient_ID` int(11) NOT NULL,
  `Visit_ID` int(11) NOT NULL,
  `Dental` text NOT NULL,
  `Intra_oral` text NOT NULL,
  `extra_oral` text NOT NULL,
  `dental_findings` text NOT NULL,
  `dental_procedures` text NOT NULL,
  `OMFS` text NOT NULL,
  `Orthodontic` text NOT NULL,
  PRIMARY KEY (`Patient_ID`, `Visit_ID`),
  KEY `Visit_ID` (`Visit_ID`),
  CONSTRAINT `examinations_patient` FOREIGN KEY (`Patient_ID`) REFERENCES `patients` (`id`),
  CONSTRAINT `examinations_visit` FOREIGN KEY (`Visit_ID`) REFERENCES `visits` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `soc_hist` (
  `Patient_ID` int(11) NOT NULL,
  `Visit_ID` int(11) NOT NULL,
  `Family` text NOT NULL,
  `soc` text NOT NULL,
  `travel` text NOT NULL,
  PRIMARY KEY (`Patient_ID`, `Visit_ID`),
  KEY `Visit_ID` (`Visit_ID`),
  CONSTRAINT `soc_hist_patient` FOREIGN KEY (`Patient_ID`) REFERENCES `patients` (`id`),
  CONSTRAINT `soc_hist_visit` FOREIGN KEY (`Visit_ID`) REFERENCES `visits` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `med_hist` (
  `Patient_ID` int(11) NOT NULL,
  `Visit_ID` int(11) NOT NULL,
  `Medication` text NOT NULL,
  `Allergies` text NOT NULL,
  PRIMARY KEY (`Patient_ID`, `Visit_ID`),
  KEY `Visit_ID` (`Visit_ID`),
  CONSTRAINT `med_hist_patient` FOREIGN KEY (`Patient_ID`) REFERENCES `patients` (`id`),
  CONSTRAINT `med_hist_visit` FOREIGN KEY (`Visit_ID`) REFERENCES `visits` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

