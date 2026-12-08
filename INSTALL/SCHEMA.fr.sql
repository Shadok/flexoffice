SET time_zone = '+00:00';
SET foreign_key_checks = 0;
SET NAMES utf8mb4;

-- Journalisation des actions de modification
CREATE TABLE `action_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `user_sam` varchar(50) NOT NULL,
  `action_type` enum('office','room','floor','sector','access','user_profile','team','assignment','booking') NOT NULL,
  `action_text` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `created_at` (`created_at`),
  KEY `user_sam` (`user_sam`),
  KEY `idx_type_created` (`action_type`,`created_at`),
  KEY `idx_user_type_created` (`user_sam`,`action_type`,`created_at`),
  KEY `idx_user_sam_created` (`user_sam`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Groupes AD autorisés à accéder à l'application
CREATE TABLE `app_access_rules` (
  `id` int NOT NULL AUTO_INCREMENT,
  `identifier` varchar(255) NOT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `principal_type` enum('group','user') NOT NULL DEFAULT 'group',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_access_rule` (`role`,`principal_type`,`identifier`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Tentatives de connexion
CREATE TABLE login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  username VARCHAR(100) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (ip, attempted_at), INDEX (username, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Salles de réunion
CREATE TABLE `meeting_rooms` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `label` varchar(100) DEFAULT NULL,
  `floor_id` int NOT NULL,
  `sector_id` int NOT NULL,
  `capacity` int DEFAULT '6',
  `status` enum('open','closed') DEFAULT 'open',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `floor_id` (`floor_id`),
  KEY `sector_id` (`sector_id`),
  CONSTRAINT `meeting_rooms_ibfk_1` FOREIGN KEY (`floor_id`) REFERENCES `building_floors` (`id`),
  CONSTRAINT `meeting_rooms_ibfk_2` FOREIGN KEY (`sector_id`) REFERENCES `building_sectors` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Réservations salles de réunion
CREATE TABLE `meeting_rooms_bookings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `room_id` int NOT NULL,
  `user_sam` varchar(100) NOT NULL,
  `user_display_name` varchar(255) DEFAULT NULL,
  `user_email` varchar(255) DEFAULT NULL,
  `booking_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `cancel_token` varchar(64) DEFAULT NULL,
  `booked_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `cancelled_at` datetime DEFAULT NULL,
  `reminder_sent_at` datetime NULL DEFAULT NULL,
  `reminder_imminent_sent_at` dateime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cancel_token` (`cancel_token`),
  KEY `idx_room_date` (`room_id`,`booking_date`),
  CONSTRAINT `room_bookings_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `meeting_rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Bureaux
CREATE TABLE `offices` (
  `id` int NOT NULL AUTO_INCREMENT,
  `number` varchar(20) NOT NULL,
  `floor_id` int NOT NULL,
  `sector_id` int NOT NULL,
  `capacity` int DEFAULT '1',
  `status` enum('fixed','flex_full','flex_partial','closed') DEFAULT 'closed',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `floor_id` (`floor_id`),
  KEY `sector_id` (`sector_id`),
  KEY `number` (`number`),
  CONSTRAINT `offices_ibfk_1` FOREIGN KEY (`floor_id`) REFERENCES `building_floors` (`id`),
  CONSTRAINT `offices_ibfk_2` FOREIGN KEY (`sector_id`) REFERENCES `building_sectors` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Assignation fixe d'une personne à un bureau
CREATE TABLE `offices_assignments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `office_id` int NOT NULL,
  `user_sam` varchar(100) NOT NULL,
  `user_display_name` varchar(255) DEFAULT NULL,
  `assigned_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `office_id` (`office_id`),
  CONSTRAINT `office_assignments_ibfk_1` FOREIGN KEY (`office_id`) REFERENCES `offices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Réservations flex office
CREATE TABLE `offices_bookings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `office_id` int NOT NULL,
  `user_sam` varchar(100) NOT NULL,
  `user_display_name` varchar(255) DEFAULT NULL,
  `user_email` varchar(255) DEFAULT NULL,
  `booking_date` date NOT NULL,
  `period` enum('full','morning','afternoon') DEFAULT 'full',
  `cancel_token` varchar(64) DEFAULT NULL,
  `reminder_sent_at` datetime DEFAULT NULL,
  `booked_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `booked_by_sam` varchar(100) DEFAULT NULL,
  `booked_by_display_name` varchar(255) DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cancel_token` (`cancel_token`),
  UNIQUE KEY `unique_booking` (`office_id`,`booking_date`,`period`,`cancelled_at`),
  CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`office_id`) REFERENCES `offices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Créneaux de disponibilité flex (pour bureaux partiellement flex)
CREATE TABLE `offices_flex_slots` (
  `id` int NOT NULL AUTO_INCREMENT,
  `office_id` int NOT NULL,
  `day_of_week` tinyint NOT NULL,
  `period` enum('full','morning','afternoon') DEFAULT 'full',
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_slot` (`office_id`,`day_of_week`,`period`),
  CONSTRAINT `flex_slots_ibfk_1` FOREIGN KEY (`office_id`) REFERENCES `offices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Étages du bâtiment
CREATE TABLE `building_floors` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(20) NOT NULL,
  `label` varchar(100) DEFAULT NULL,
  `description` text,
  `sort_order` int DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Secteurs (subdivision d'un étage, chacun avec son propre plan HTML)
CREATE TABLE `building_sectors` (
  `id` int NOT NULL AUTO_INCREMENT,
  `floor_id` int NOT NULL,
  `name` varchar(50) NOT NULL,
  `label` varchar(100) DEFAULT NULL,
  `description` text,
  `orientation` enum('nord','sud','est','ouest','nord-est','nord-ouest','sud-est','sud-ouest') DEFAULT NULL,
  `plan_html` text,
  `sort_order` int DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `floor_id` (`floor_id`),
  CONSTRAINT `sectors_ibfk_1` FOREIGN KEY (`floor_id`) REFERENCES `building_floors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Restriction de réservation à certaines équipes
CREATE TABLE `offices_team_restrictions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `office_id` int NOT NULL,
  `team_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_restriction` (`office_id`,`team_id`),
  KEY `team_id` (`team_id`),
  CONSTRAINT `office_team_restrictions_ibfk_1` FOREIGN KEY (`office_id`) REFERENCES `offices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `office_team_restrictions_ibfk_2` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Équipes (liées à un groupe AD)
CREATE TABLE `teams` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `ad_group` varchar(255) NOT NULL,
  `description` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Périodes de congés des utilisateurs (passe le bureau en flex le temps du congé)
CREATE TABLE `user_office_absences` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_sam` varchar(50) NOT NULL,
  `office_id` int NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_sam` (`user_sam`),
  KEY `office_id` (`office_id`),
  KEY `date_range` (`start_date`,`end_date`),
  CONSTRAINT `uoa_office_fk` FOREIGN KEY (`office_id`) REFERENCES `offices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Préférences utilisateur (langue de l'interface et des e-mails)
CREATE TABLE `user_preferences` (
  `user_sam` varchar(100) NOT NULL,
  `locale` varchar(10) NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_sam`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;