-- NoxRadius database backup
-- Generated: 2026-08-17 03:08:22
-- Driver: mysql
-- Tables: 60

SET FOREIGN_KEY_CHECKS = 0;

--
-- Table: audit_logs
--
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned DEFAULT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `module` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'employees',
  `action` enum('add','update','delete','approve','process','remit') COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `prev_record` text COLLATE utf8mb4_unicode_ci,
  `new_record` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_user` (`user_id`),
  KEY `idx_audit_module` (`module`),
  KEY `idx_audit_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `audit_logs` (`id`, `user_id`, `username`, `module`, `action`, `description`, `prev_record`, `new_record`, `created_at`) VALUES
(1, 1, 'admin', 'subscribers', 'update', 'Prepaid load: Test Prepaid Flex a49c02f0 (+7 day(s)) for subscriber #1, expires 2026-08-23 23:59:59', '\"{\\\"plan_id\\\":8,\\\"status\\\":\\\"pending\\\",\\\"expiration_date\\\":null}\"', '\"{\\\"plan_id\\\":7,\\\"expiration_date\\\":\\\"2026-08-23 23:59:59\\\",\\\"status\\\":\\\"active\\\"}\"', '2026-08-16 14:27:01'),
(2, 1, 'admin', 'subscribers', 'update', 'Prepaid load: Test Prepaid Flex a49c02f0 (+7 day(s)) for subscriber #1, expires 2026-08-23 23:59:59', '\"{\\\"plan_id\\\":7,\\\"status\\\":\\\"active\\\",\\\"expiration_date\\\":\\\"2026-08-23 23:59:59\\\"}\"', '\"{\\\"plan_id\\\":7,\\\"expiration_date\\\":\\\"2026-08-23 23:59:59\\\",\\\"status\\\":\\\"active\\\"}\"', '2026-08-16 14:27:01'),
(3, 1, 'admin', 'subscribers', 'update', 'Prepaid load: Test Prepaid Flex 53cd126b (+7 day(s)) for subscriber #2, expires 2026-08-23 23:59:59', '\"{\\\"plan_id\\\":10,\\\"status\\\":\\\"pending\\\",\\\"expiration_date\\\":null}\"', '\"{\\\"plan_id\\\":9,\\\"expiration_date\\\":\\\"2026-08-23 23:59:59\\\",\\\"status\\\":\\\"active\\\"}\"', '2026-08-16 14:27:18'),
(4, 1, 'admin', 'subscribers', 'update', 'Prepaid load: Test Prepaid Flex 53cd126b (+7 day(s)) for subscriber #2, expires 2026-08-23 23:59:59', '\"{\\\"plan_id\\\":9,\\\"status\\\":\\\"active\\\",\\\"expiration_date\\\":\\\"2026-08-23 23:59:59\\\"}\"', '\"{\\\"plan_id\\\":9,\\\"expiration_date\\\":\\\"2026-08-23 23:59:59\\\",\\\"status\\\":\\\"active\\\"}\"', '2026-08-16 14:27:18'),
(5, 1, 'admin', 'subscribers', 'update', 'Prepaid load: Test Prepaid Flex b6e4c09b (+7 day(s)) for subscriber #3, expires 2026-08-23 23:59:59', '\"{\\\"plan_id\\\":12,\\\"status\\\":\\\"pending\\\",\\\"expiration_date\\\":null}\"', '\"{\\\"plan_id\\\":11,\\\"expiration_date\\\":\\\"2026-08-23 23:59:59\\\",\\\"status\\\":\\\"active\\\"}\"', '2026-08-16 14:27:34'),
(6, 1, 'admin', 'subscribers', 'update', 'Prepaid load: Test Prepaid Flex b6e4c09b (+7 day(s)) for subscriber #3, expires 2026-08-23 23:59:59', '\"{\\\"plan_id\\\":11,\\\"status\\\":\\\"active\\\",\\\"expiration_date\\\":\\\"2026-08-23 23:59:59\\\"}\"', '\"{\\\"plan_id\\\":11,\\\"expiration_date\\\":\\\"2026-08-23 23:59:59\\\",\\\"status\\\":\\\"active\\\"}\"', '2026-08-16 14:27:34'),
(18, 5, 'tech', 'payments', 'add', 'Collected payment of PHP 1,399.00 from ACCT-100010 (subscriber #10)', NULL, '\"{\\\"payment_id\\\":6,\\\"subscriber_id\\\":10,\\\"amount\\\":1399,\\\"collected_by\\\":5,\\\"team_leader_id\\\":3,\\\"team_member_ids\\\":[4],\\\"prepaid_extension\\\":null,\\\"sms_sent\\\":0,\\\"sms_failed\\\":1}\"', '2026-08-16 14:27:39'),
(38, 12, 'tech', 'technicians', 'update', 'Updated today\'s composition for 2026-08-16', '[]', '[{\"id\":3,\"employee_id\":15,\"gps_coordinate\":\"14.6011,120.9842\",\"team_role\":\"leader\",\"work_date\":\"2026-08-16\",\"by_user_id\":12,\"name\":\"Leader One16784\",\"position\":\"Team Leader\",\"employee_status\":\"active\"},{\"id\":4,\"employee_id\":16,\"gps_coordinate\":\"14.6011,120.9842\",\"team_role\":\"member\",\"work_date\":\"2026-08-16\",\"by_user_id\":12,\"name\":\"Member Two16784\",\"position\":\"Technician\",\"employee_status\":\"active\"}]', '2026-08-16 14:36:00'),
(39, 12, 'tech', 'technicians', 'update', 'Updated today\'s composition for 2026-08-16', '[{\"id\":3,\"employee_id\":15,\"gps_coordinate\":\"14.6011,120.9842\",\"team_role\":\"leader\",\"work_date\":\"2026-08-16\",\"by_user_id\":12,\"name\":\"Leader One16784\",\"position\":\"Team Leader\",\"employee_status\":\"active\"},{\"id\":4,\"employee_id\":16,\"gps_coordinate\":\"14.6011,120.9842\",\"team_role\":\"member\",\"work_date\":\"2026-08-16\",\"by_user_id\":12,\"name\":\"Member Two16784\",\"position\":\"Technician\",\"employee_status\":\"active\"}]', '[{\"id\":5,\"employee_id\":15,\"gps_coordinate\":\"14.61,121\",\"team_role\":\"leader\",\"work_date\":\"2026-08-16\",\"by_user_id\":12,\"name\":\"Leader One16784\",\"position\":\"Team Leader\",\"employee_status\":\"active\"}]', '2026-08-16 14:36:01'),
(44, 13, 'tech', 'technicians', 'update', 'Updated today\'s composition for 2026-08-16', '[]', '[{\"id\":6,\"employee_id\":25,\"gps_coordinate\":\"14.6011,120.9842\",\"team_role\":\"leader\",\"work_date\":\"2026-08-16\",\"by_user_id\":13,\"name\":\"Leader One11216\",\"position\":\"Team Leader\",\"employee_status\":\"active\"},{\"id\":7,\"employee_id\":26,\"gps_coordinate\":\"14.6011,120.9842\",\"team_role\":\"member\",\"work_date\":\"2026-08-16\",\"by_user_id\":13,\"name\":\"Member Two11216\",\"position\":\"Technician\",\"employee_status\":\"active\"}]', '2026-08-16 14:45:27'),
(45, 13, 'tech', 'technicians', 'update', 'Updated today\'s composition for 2026-08-16', '[{\"id\":6,\"employee_id\":25,\"gps_coordinate\":\"14.6011,120.9842\",\"team_role\":\"leader\",\"work_date\":\"2026-08-16\",\"by_user_id\":13,\"name\":\"Leader One11216\",\"position\":\"Team Leader\",\"employee_status\":\"active\"},{\"id\":7,\"employee_id\":26,\"gps_coordinate\":\"14.6011,120.9842\",\"team_role\":\"member\",\"work_date\":\"2026-08-16\",\"by_user_id\":13,\"name\":\"Member Two11216\",\"position\":\"Technician\",\"employee_status\":\"active\"}]', '[{\"id\":8,\"employee_id\":25,\"gps_coordinate\":\"14.61,121\",\"team_role\":\"leader\",\"work_date\":\"2026-08-16\",\"by_user_id\":13,\"name\":\"Leader One11216\",\"position\":\"Team Leader\",\"employee_status\":\"active\"}]', '2026-08-16 14:45:27'),
(51, 1, 'admin', 'users', 'add', 'Added user leader1', NULL, '\"{\\\"id\\\":16,\\\"username\\\":\\\"leader1\\\",\\\"password_hash\\\":\\\"$2y$10$XoTuq2yGm88zHGFfcfJzJuHiYsk59AN.uYP1LqC9RJ0X02v2HjdMK\\\",\\\"pin_hash\\\":\\\"$2y$10$4ncT21sdjY7MIiWPuWEmhOCEmCjBtqEIb77IZngA5gcLF2iFpHQFG\\\",\\\"full_name\\\":null,\\\"email\\\":\\\"\\\",\\\"branch_id\\\":21,\\\"role\\\":\\\"field_leader\\\",\\\"is_active\\\":1,\\\"last_login_at\\\":null,\\\"created_at\\\":\\\"2026-08-16 14:48:40\\\",\\\"updated_at\\\":\\\"2026-08-16 14:48:40\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-16 14:48:40'),
(52, 1, 'admin', 'users', 'add', 'Added user leader2', NULL, '\"{\\\"id\\\":17,\\\"username\\\":\\\"leader2\\\",\\\"password_hash\\\":\\\"$2y$10$VuirhJJtmQIP3J8wENA95ePF9feTEhG\\\\\\/Ap3sMywAx9LFFcTxZIQ5G\\\",\\\"pin_hash\\\":\\\"$2y$10$0Ah3h7NOmvJmuXLWOjfdBu37INupmbNr8hW8a4jtzkCE6MGSH7b8K\\\",\\\"full_name\\\":null,\\\"email\\\":\\\"\\\",\\\"branch_id\\\":21,\\\"role\\\":\\\"field_leader\\\",\\\"is_active\\\":1,\\\"last_login_at\\\":null,\\\"created_at\\\":\\\"2026-08-16 14:48:52\\\",\\\"updated_at\\\":\\\"2026-08-16 14:48:52\\\",\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-16 14:48:52'),
(53, 1, 'admin', 'teams', 'add', 'Added team Save Test Team', NULL, '\"{\\\"id\\\":5,\\\"branch_id\\\":21,\\\"name\\\":\\\"Save Test Team\\\",\\\"description\\\":\\\"Test save\\\",\\\"username\\\":\\\"savetest\\\",\\\"password_hash\\\":\\\"$2y$10$JKZHtyNtuaK.mTjUhOo9e.DODRHffKOPWJeM1g\\\\\\/5pouaCsr24d\\\\\\/g2\\\",\\\"longitude\\\":null,\\\"latitude\\\":null,\\\"is_active\\\":1,\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"created_at\\\":\\\"2026-08-17 09:18:27\\\",\\\"updated_at\\\":\\\"2026-08-17 09:18:27\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-17 09:18:27'),
(54, 1, 'admin', 'teams', 'add', 'Added team team1', NULL, '\"{\\\"id\\\":6,\\\"branch_id\\\":21,\\\"name\\\":\\\"team1\\\",\\\"description\\\":\\\"\\\",\\\"username\\\":\\\"team1\\\",\\\"password_hash\\\":\\\"$2y$10$TZsc8D\\\\\\/CjIbxLtuxT27Z6eErVxkPUABVk4VbEFZwf7s79txvAzxz2\\\",\\\"longitude\\\":null,\\\"latitude\\\":null,\\\"is_active\\\":1,\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"created_at\\\":\\\"2026-08-17 09:50:25\\\",\\\"updated_at\\\":\\\"2026-08-17 09:50:25\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-17 09:50:25'),
(55, 1, 'admin', 'teams', 'add', 'Added team team2', NULL, '\"{\\\"id\\\":7,\\\"branch_id\\\":21,\\\"name\\\":\\\"team2\\\",\\\"description\\\":\\\"\\\",\\\"username\\\":\\\"team2\\\",\\\"password_hash\\\":\\\"$2y$10$znrv\\\\\\/gDchbFwRTpW0\\\\\\/LbyexmuX1tlVdasDc.LQ1eaV\\\\\\/hGcdTmIXyK\\\",\\\"longitude\\\":null,\\\"latitude\\\":null,\\\"is_active\\\":1,\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"created_at\\\":\\\"2026-08-17 10:06:44\\\",\\\"updated_at\\\":\\\"2026-08-17 10:06:44\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-17 10:06:44'),
(56, 1, 'admin', 'teams', 'update', 'Team Main Office Team disabled', '\"{\\\"is_active\\\":0}\"', NULL, '2026-08-17 10:06:50'),
(57, 1, 'admin', 'teams', 'add', 'Added team team3', NULL, '\"{\\\"id\\\":8,\\\"branch_id\\\":2,\\\"name\\\":\\\"team3\\\",\\\"description\\\":\\\"\\\",\\\"username\\\":\\\"team3\\\",\\\"password_hash\\\":\\\"$2y$10$W9bmyT1KAH8Ly9eHQ0sYjeQ\\\\\\/TPKO0zCjrswWYbIFRNAg74mqxmrtW\\\",\\\"longitude\\\":null,\\\"latitude\\\":null,\\\"is_active\\\":1,\\\"created_by\\\":1,\\\"updated_by\\\":null,\\\"created_at\\\":\\\"2026-08-17 10:07:01\\\",\\\"updated_at\\\":\\\"2026-08-17 10:07:01\\\",\\\"deleted_by\\\":null,\\\"deleted_at\\\":null,\\\"deleted_remarks\\\":null}\"', '2026-08-17 10:07:01');

--
-- Table: branches
--
DROP TABLE IF EXISTS `branches`;
CREATE TABLE `branches` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `city` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_branches_code` (`code`),
  KEY `idx_branches_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `branches` (`id`, `name`, `code`, `address`, `city`, `status`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(2, 'North Branch', 'NORTH', '456 Mabini St.', 'Malaybalay City', 'active', '2026-08-16 14:17:31', '2026-08-16 14:17:31', NULL, NULL, NULL, NULL, NULL),
(3, 'South Branch', 'SOUTH', '789 Rizal Ave.', 'Davao City', 'active', '2026-08-16 14:17:31', '2026-08-16 14:17:31', NULL, NULL, NULL, NULL, NULL),
(21, 'Main Office', 'MAIN', '123 National Highway', 'Cagayan de Oro City', 'active', '2026-08-16 14:17:31', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL);

--
-- Table: cron_job_runs
--
DROP TABLE IF EXISTS `cron_job_runs`;
CREATE TABLE `cron_job_runs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `script_key` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `script_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('success','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'success',
  `output` text COLLATE utf8mb4_unicode_ci,
  `error_message` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `duration_ms` int unsigned DEFAULT NULL,
  `ran_by` int unsigned DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cron_job_runs_script` (`script_key`),
  KEY `idx_cron_job_runs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: cron_jobs
--
DROP TABLE IF EXISTS `cron_jobs`;
CREATE TABLE `cron_jobs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `job_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `command` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `schedule` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cron_jobs_deleted` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: db_backups
--
DROP TABLE IF EXISTS `db_backups`;
CREATE TABLE `db_backups` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_size` int unsigned NOT NULL DEFAULT '0',
  `table_count` int unsigned NOT NULL DEFAULT '0',
  `format` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'mysql',
  `status` enum('success','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'success',
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_db_backups_created` (`created_at`),
  KEY `idx_db_backups_status` (`status`),
  KEY `idx_db_backups_deleted` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: employees
--
DROP TABLE IF EXISTS `employees`;
CREATE TABLE `employees` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int unsigned DEFAULT NULL,
  `user_id` int unsigned DEFAULT NULL,
  `first_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `position` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_employees_branch` (`branch_id`),
  KEY `fk_employees_user` (`user_id`),
  CONSTRAINT `fk_employees_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_employees_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `employees` (`id`, `branch_id`, `user_id`, `first_name`, `last_name`, `email`, `phone`, `position`, `status`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, 21, NULL, 'Ramon', 'Bautista', 'ramon.bautista@noxradius.test', '09171234501', 'Technician Team Leader', 'active', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(2, 21, NULL, 'Carlo', 'Reyes', 'carlo.reyes@noxradius.test', '09171234502', 'Technician', 'active', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL);

--
-- Table: internet_plan_check
--
DROP TABLE IF EXISTS `internet_plan_check`;
CREATE TABLE `internet_plan_check` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `internet_plan_id` int unsigned NOT NULL,
  `attribute_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `op` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT ':=',
  `value` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_internet_plan_check_plan` (`internet_plan_id`),
  CONSTRAINT `fk_internet_plan_check_plan` FOREIGN KEY (`internet_plan_id`) REFERENCES `internet_plans` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: internet_plan_reply
--
DROP TABLE IF EXISTS `internet_plan_reply`;
CREATE TABLE `internet_plan_reply` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `internet_plan_id` int unsigned NOT NULL,
  `attribute_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `op` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '=',
  `value` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_internet_plan_reply_plan` (`internet_plan_id`),
  CONSTRAINT `fk_internet_plan_reply_plan` FOREIGN KEY (`internet_plan_id`) REFERENCES `internet_plans` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: internet_plans
--
DROP TABLE IF EXISTS `internet_plans`;
CREATE TABLE `internet_plans` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `speed` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `monthly_fee` decimal(10,2) NOT NULL DEFAULT '0.00',
  `category` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Postpaid',
  `duration_days` int unsigned DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_internet_plans_name` (`name`),
  KEY `idx_internet_plans_active` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `internet_plans` (`id`, `name`, `speed`, `monthly_fee`, `category`, `duration_days`, `description`, `is_active`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, 'Fiber 25', '25 Mbps', '1299.00', 'Postpaid', NULL, '25 Mbps fiber broadband', 1, NULL, NULL, '2026-08-16 14:17:31', '2026-08-16 14:17:31', NULL, NULL, NULL),
(2, 'Fiber 50', '50 Mbps', '1699.00', 'Postpaid', NULL, '50 Mbps fiber broadband', 1, NULL, NULL, '2026-08-16 14:17:31', '2026-08-16 14:17:31', NULL, NULL, NULL),
(3, 'Fiber 100', '100 Mbps', '2299.00', 'Postpaid', NULL, '100 Mbps fiber broadband', 1, NULL, NULL, '2026-08-16 14:17:31', '2026-08-16 14:17:31', NULL, NULL, NULL),
(4, 'Fiber 200', '200 Mbps', '3299.00', 'Postpaid', NULL, '200 Mbps fiber broadband', 1, NULL, NULL, '2026-08-16 14:17:31', '2026-08-16 14:17:31', NULL, NULL, NULL);

--
-- Table: ip_configuration_notes
--
DROP TABLE IF EXISTS `ip_configuration_notes`;
CREATE TABLE `ip_configuration_notes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ip_configuration_id` int unsigned NOT NULL,
  `cidr` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_range_from` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_range_to` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ipcfg_note_parent` (`ip_configuration_id`,`sort_order`),
  KEY `idx_ipcfg_note_deleted` (`deleted_at`),
  CONSTRAINT `fk_ipcfg_note_parent` FOREIGN KEY (`ip_configuration_id`) REFERENCES `ip_configurations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: ip_configurations
--
DROP TABLE IF EXISTS `ip_configurations`;
CREATE TABLE `ip_configurations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `cidr` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_range_from` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_range_to` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ip_config_deleted` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: migrations
--
DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_migrations_filename` (`filename`)
) ENGINE=InnoDB AUTO_INCREMENT=102 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`id`, `filename`, `applied_at`) VALUES
(1, '20260801091651_create_users_table.sql', '2026-08-16 14:17:30'),
(2, '20260801093147_create_branches_table.sql', '2026-08-16 14:17:30'),
(3, '20260801093148_create_employees_table.sql', '2026-08-16 14:17:30'),
(4, '20260801093149_create_audit_logs_table.sql', '2026-08-16 14:17:30'),
(5, '20260801102131_create_nodes_table.sql', '2026-08-16 14:17:30'),
(6, '20260801104711_rename_nodes_to_naps.sql', '2026-08-16 14:17:30'),
(7, '20260801105200_rename_naps_to_nodes.sql', '2026-08-16 14:17:30'),
(8, '20260801110557_create_freeradius_schema.sql', '2026-08-16 14:17:30'),
(9, '20260801111752_add_record_audit_columns.sql', '2026-08-16 14:17:31'),
(10, '20260802071610_create_sms_gateway_tables.sql', '2026-08-16 14:17:31'),
(11, '20260802075000_create_sms_templates_table.sql', '2026-08-16 14:17:31'),
(12, '20260803122703_create_internet_plans_and_subscribers.sql', '2026-08-16 14:17:31'),
(13, '20260803130556_seed_branches.sql', '2026-08-16 14:17:31'),
(14, '20260803134321_add_general_address_to_subscribers.sql', '2026-08-16 14:17:31'),
(15, '20260803135816_add_mobile_numbers_to_subscribers.sql', '2026-08-16 14:17:31'),
(16, '20260803140915_add_expiration_date_to_subscribers.sql', '2026-08-16 14:17:31'),
(17, '20260803141407_add_additional_notes_to_subscribers.sql', '2026-08-16 14:17:31'),
(18, '20260803141858_add_node_and_port_to_subscribers.sql', '2026-08-16 14:17:31'),
(19, '20260803155452_create_olt_devices.sql', '2026-08-16 14:17:31'),
(20, '20260803155453_create_subscriber_onu.sql', '2026-08-16 14:17:31'),
(21, '20260803155454_create_onu_link_status.sql', '2026-08-16 14:17:31'),
(22, '20260804110000_create_tickets.sql', '2026-08-16 14:17:31'),
(23, '20260804120000_create_zones.sql', '2026-08-16 14:17:31'),
(24, '20260804123000_add_audit_columns_to_zones.sql', '2026-08-16 14:17:31'),
(25, '20260804123000_make_subscribers_plan_id_nullable.sql', '2026-08-16 14:17:31'),
(26, '20260804140000_add_zone_id_to_subscribers.sql', '2026-08-16 14:17:32'),
(27, '20260804140100_seed_demo_radacct_logouts.sql', '2026-08-16 14:17:32'),
(28, '20260805100000_add_vlan_and_authorization_to_subscriber_onu.sql', '2026-08-16 14:17:32'),
(29, '20260805110000_add_vlan_id_to_olt_devices.sql', '2026-08-16 14:17:32'),
(30, '20260805120000_drop_vlan_id_from_olt_devices.sql', '2026-08-16 14:17:32'),
(31, '20260805130000_create_vlans_table.sql', '2026-08-16 14:17:32'),
(32, '20260805150000_create_onu_config_tables.sql', '2026-08-16 14:17:32'),
(33, '20260805160000_add_wan_setup_to_onu_config.sql', '2026-08-16 14:17:32'),
(34, '20260806120000_add_audit_columns_to_users.sql', '2026-08-16 14:17:32'),
(35, '20260806130000_create_roles_and_permissions.sql', '2026-08-16 14:17:32'),
(36, '20260806150000_technician_ticket_permissions.sql', '2026-08-16 14:17:32'),
(37, '20260806160000_employee_user_account.sql', '2026-08-16 14:17:32'),
(38, '20260806170000_ticket_service_tabs.sql', '2026-08-16 14:17:32'),
(39, '20260807004509_seed_vsol_olt.sql', '2026-08-16 14:17:32'),
(40, '20260807151214_add_olt_device_fields.sql', '2026-08-16 14:17:32'),
(41, '20260807153104_add_firmware_version_to_olt_devices.sql', '2026-08-16 14:17:32'),
(42, '20260807170000_add_items_permissions.sql', '2026-08-16 14:17:32'),
(43, '20260807180000_add_radreply_attributes_to_internet_plans.sql', '2026-08-16 14:17:32'),
(44, '20260807202523_add_onu_link_status_time_fields.sql', '2026-08-16 14:17:32'),
(45, '20260807203347_add_onu_link_status_rx_power.sql', '2026-08-16 14:17:32'),
(46, '20260807210000_add_unique_serial_to_subscriber_onu.sql', '2026-08-16 14:17:32'),
(47, '20260807223000_add_board_index_to_olt_devices.sql', '2026-08-16 14:17:32'),
(48, '20260807234500_add_number_of_boards_to_olt_devices.sql', '2026-08-16 14:17:32'),
(49, '20260807235500_add_auth_type_and_mac_to_subscribers.sql', '2026-08-16 14:17:32'),
(50, '20260808000000_add_radius_username_to_subscribers.sql', '2026-08-16 14:17:32'),
(51, '20260808100000_create_internet_plan_reply.sql', '2026-08-16 14:17:32'),
(52, '20260808110000_migrate_internet_plan_reply_data.sql', '2026-08-16 14:17:32'),
(53, '20260808120000_create_subscriber_reply.sql', '2026-08-16 14:17:32'),
(54, '20260808130000_add_is_removed_to_subscriber_reply.sql', '2026-08-16 14:17:32'),
(55, '20260808140000_create_subscriber_check.sql', '2026-08-16 14:17:32'),
(56, '20260808150000_align_freeradius_schema.sql', '2026-08-16 14:17:32'),
(57, '20260808160000_add_cron_jobs_module.sql', '2026-08-16 14:17:33'),
(58, '20260808160000_create_internet_plan_check.sql', '2026-08-16 14:17:33'),
(59, '20260808170000_add_cron_jobs_table.sql', '2026-08-16 14:17:33'),
(60, '20260808180000_create_ping_targets.sql', '2026-08-16 14:17:33'),
(61, '20260808190000_create_ip_configurations.sql', '2026-08-16 14:17:33'),
(62, '20260808200000_add_ip_range_to_ip_configurations.sql', '2026-08-16 14:17:33'),
(63, '20260808210000_create_ip_configuration_notes.sql', '2026-08-16 14:17:33'),
(64, '20260808220000_seed_demo_radpostauth.sql', '2026-08-16 14:17:33'),
(65, '20260808230000_create_onu_alerts_and_config.sql', '2026-08-16 14:17:33'),
(66, '20260808234000_create_db_backups.sql', '2026-08-16 14:17:33'),
(67, '20260808235000_add_backups_permissions.sql', '2026-08-16 14:17:33'),
(68, '20260808235900_create_sms_blasts_table.sql', '2026-08-16 14:17:33'),
(69, '20260809010000_add_onu_link_status_serial_index.sql', '2026-08-16 14:17:33'),
(70, '20260809050000_ticket_install_fields.sql', '2026-08-16 14:17:33'),
(71, '20260809060000_create_field_leader_role.sql', '2026-08-16 14:17:33'),
(72, '20260809070000_add_reading_fields_to_nodes.sql', '2026-08-16 14:17:33'),
(73, '20260809080000_add_node_approval.sql', '2026-08-16 14:17:33'),
(74, '20260809100000_reading_fields_allow_negative.sql', '2026-08-16 14:17:33'),
(75, '20260810120000_create_ticket_subscribers.sql', '2026-08-16 14:17:33'),
(76, '20260811080000_ensure_main_office_branch_21.sql', '2026-08-16 14:17:33'),
(77, '20260811090000_create_teams_technician_role.sql', '2026-08-16 14:17:33'),
(78, '20260811120000_create_teams_permissions.sql', '2026-08-16 14:17:33'),
(79, '20260811130000_add_login_credentials_to_nas.sql', '2026-08-16 14:17:33'),
(80, '20260811140000_add_auth_field_and_device_nas_to_subscribers.sql', '2026-08-16 14:17:33'),
(81, '20260811150000_create_nas_ppp_profiles.sql', '2026-08-16 14:17:33'),
(82, '20260811160000_drop_nas_ppp_profile_extra_fields.sql', '2026-08-16 14:17:33'),
(83, '20260811170000_add_ppp_profile_id_to_subscribers.sql', '2026-08-16 14:17:33'),
(84, '20260813130000_add_pin_hash_to_users.sql', '2026-08-16 14:17:33'),
(85, '20260813140000_create_team_rosters.sql', '2026-08-16 14:17:33'),
(86, '20260813150000_create_team_compositions.sql', '2026-08-16 14:17:33'),
(87, '20260814100000_add_branch_id_to_users.sql', '2026-08-16 14:17:33'),
(88, '20260814140000_make_users_full_name_nullable.sql', '2026-08-16 14:17:33'),
(89, '20260814150000_create_technicians_tracking.sql', '2026-08-16 14:17:34'),
(90, '20260814160000_create_technician_payments.sql', '2026-08-16 14:17:34'),
(91, '20260814160500_create_payments_permissions.sql', '2026-08-16 14:17:34'),
(92, '20260814170000_add_team_composition_to_technician_payments.sql', '2026-08-16 14:17:34'),
(93, '20260814170000_extend_audit_actions_enum.sql', '2026-08-16 14:17:34'),
(94, '20260815120000_create_office_payments.sql', '2026-08-16 14:17:34'),
(95, '20260815130000_add_category_to_internet_plans.sql', '2026-08-16 14:17:34'),
(96, '20260815140000_add_duration_days_to_internet_plans.sql', '2026-08-16 14:17:34'),
(97, '20260815150000_make_subscriber_expiration_datetime.sql', '2026-08-16 14:17:34'),
(98, '20260817100000_add_mac_address_to_onu_link_status.sql', '2026-08-17 08:52:24'),
(99, '20260815160000_create_team_locations.sql', '2026-08-17 09:11:46'),
(100, '20260815170000_add_branch_id_to_team.sql', '2026-08-17 09:11:46'),
(101, '20260816120000_add_team_login_credentials.sql', '2026-08-17 09:11:47');

--
-- Table: nas
--
DROP TABLE IF EXISTS `nas`;
CREATE TABLE `nas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nasname` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `shortname` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT 'other',
  `ports` int DEFAULT NULL,
  `secret` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'secret',
  `server` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `community` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `login_protocol` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `login_username` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `login_password` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT 'RADIUS Client',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `nasname` (`nasname`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: nas_ppp_profiles
--
DROP TABLE IF EXISTS `nas_ppp_profiles`;
CREATE TABLE `nas_ppp_profiles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nas_id` int unsigned NOT NULL,
  `name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_nas_ppp_profiles_nas` (`nas_id`),
  KEY `idx_nas_ppp_profiles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: nasreload
--
DROP TABLE IF EXISTS `nasreload`;
CREATE TABLE `nasreload` (
  `nasipaddress` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reloadtime` datetime NOT NULL,
  PRIMARY KEY (`nasipaddress`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: nodes
--
DROP TABLE IF EXISTS `nodes`;
CREATE TABLE `nodes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` int unsigned DEFAULT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `ports` int unsigned DEFAULT NULL,
  `in_reading` decimal(12,2) DEFAULT NULL,
  `out_reading` decimal(12,2) DEFAULT NULL,
  `port_reading` int DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `coverage_m` decimal(10,2) DEFAULT NULL,
  `line_color` varchar(9) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#2563eb',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_approved` tinyint(1) NOT NULL DEFAULT '1',
  `note` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_nodes_parent` (`parent_id`),
  CONSTRAINT `fk_nodes_parent` FOREIGN KEY (`parent_id`) REFERENCES `nodes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: office_payments
--
DROP TABLE IF EXISTS `office_payments`;
CREATE TABLE `office_payments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `subscriber_id` int unsigned NOT NULL,
  `plan_id` int unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `payment_mode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cash',
  `payment_reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `provider_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `card_holder` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `received_by` int unsigned NOT NULL,
  `branch_id` int unsigned DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'confirmed',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_office_payments_date` (`payment_date`),
  KEY `idx_office_payments_mode` (`payment_mode`),
  KEY `idx_office_payments_subscriber` (`subscriber_id`),
  KEY `fk_office_payments_plan` (`plan_id`),
  KEY `fk_office_payments_received_by` (`received_by`),
  KEY `fk_office_payments_branch` (`branch_id`),
  CONSTRAINT `fk_office_payments_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_office_payments_plan` FOREIGN KEY (`plan_id`) REFERENCES `internet_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_office_payments_received_by` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_office_payments_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: olt_devices
--
DROP TABLE IF EXISTS `olt_devices`;
CREATE TABLE `olt_devices` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `node_id` int unsigned DEFAULT NULL,
  `model` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `firmware_version` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `device_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'VSOL',
  `device_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `management_ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `management_port` int unsigned DEFAULT NULL,
  `management_protocol` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'telnet',
  `snmp_version` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '2c',
  `snmp_community` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ssh_username` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ssh_password` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pon_port_count` int unsigned NOT NULL DEFAULT '1',
  `board_index` int unsigned NOT NULL DEFAULT '0',
  `number_of_boards` int unsigned NOT NULL DEFAULT '1',
  `onu_max` int unsigned NOT NULL DEFAULT '64',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `poller_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `last_polled_at` datetime DEFAULT NULL,
  `last_poll_error` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_olt_node` (`node_id`),
  KEY `idx_olt_deleted` (`deleted_at`),
  CONSTRAINT `fk_olt_node` FOREIGN KEY (`node_id`) REFERENCES `nodes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `olt_devices` (`id`, `node_id`, `model`, `firmware_version`, `device_type`, `device_code`, `management_ip`, `management_port`, `management_protocol`, `snmp_version`, `snmp_community`, `ssh_username`, `ssh_password`, `pon_port_count`, `board_index`, `number_of_boards`, `onu_max`, `is_active`, `poller_enabled`, `last_polled_at`, `last_poll_error`, `note`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_at`, `deleted_by`) VALUES
(1, NULL, 'VSOL V1600GS-F', '', 'VSOL', '', '10.99.0.254', 23, 'telnet', '2c', NULL, 'paul', 'Cartajena12!', 1, 0, 1, 64, 1, 1, NULL, NULL, 'VSOL GPON OLT (V1.2.1). Telnet-only access: SSH and SNMP are disabled on the device. username/password = telnet login.', '2026-08-16 14:17:32', '2026-08-16 14:17:32', NULL, NULL, NULL, NULL);

--
-- Table: onu_alert_config
--
DROP TABLE IF EXISTS `onu_alert_config`;
CREATE TABLE `onu_alert_config` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `webhook_url` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `webhook_secret` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `webhook_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `sms_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `alert_recipients` text COLLATE utf8mb4_unicode_ci,
  `trigger_states` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'offline_los',
  `poll_interval_minutes` int unsigned NOT NULL DEFAULT '5',
  `message_prefix` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `onu_alert_config` (`id`, `webhook_url`, `webhook_secret`, `webhook_enabled`, `sms_enabled`, `alert_recipients`, `trigger_states`, `poll_interval_minutes`, `message_prefix`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, '', '', 0, 0, NULL, 'offline_los', 5, '', NULL, NULL, '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL);

--
-- Table: onu_alerts
--
DROP TABLE IF EXISTS `onu_alerts`;
CREATE TABLE `onu_alerts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `olt_id` int unsigned NOT NULL,
  `pon_port` int unsigned NOT NULL DEFAULT '1',
  `onu_index` int unsigned NOT NULL,
  `ont_serial` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subscriber_id` int unsigned DEFAULT NULL,
  `state` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'offline_los',
  `raw_state` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deregist_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `status` enum('open','resolved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `sent_at` datetime DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `resolved_by` int unsigned DEFAULT NULL,
  `resolve_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_onu_alerts_status` (`status`),
  KEY `idx_onu_alerts_onu` (`olt_id`,`pon_port`,`onu_index`),
  KEY `idx_onu_alerts_created` (`created_at`),
  KEY `fk_alert_subscriber` (`subscriber_id`),
  CONSTRAINT `fk_alert_olt` FOREIGN KEY (`olt_id`) REFERENCES `olt_devices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_alert_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: onu_config
--
DROP TABLE IF EXISTS `onu_config`;
CREATE TABLE `onu_config` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `olt_id` int unsigned NOT NULL,
  `pon_port` int unsigned NOT NULL,
  `onu_index` int unsigned NOT NULL,
  `onu_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `config_preset` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rx_signal` decimal(6,2) DEFAULT NULL,
  `olt_rx_signal` decimal(6,2) DEFAULT NULL,
  `distance` int unsigned DEFAULT NULL,
  `attached_vlan` int unsigned DEFAULT NULL,
  `onu_mode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `wan_mode` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `wan_vlan` int unsigned DEFAULT NULL,
  `wan_username` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `wan_password` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tr069_profile` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mgmt_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `last_pushed_at` datetime DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_onu_cfg_key` (`olt_id`,`pon_port`,`onu_index`),
  CONSTRAINT `fk_onu_cfg_olt` FOREIGN KEY (`olt_id`) REFERENCES `olt_devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: onu_ethernet_ports
--
DROP TABLE IF EXISTS `onu_ethernet_ports`;
CREATE TABLE `onu_ethernet_ports` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `olt_id` int unsigned NOT NULL,
  `pon_port` int unsigned NOT NULL,
  `onu_index` int unsigned NOT NULL,
  `port_name` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `admin_state` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Enabled',
  `port_mode` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dhcp` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_eth_key` (`olt_id`,`pon_port`,`onu_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: onu_link_status
--
DROP TABLE IF EXISTS `onu_link_status`;
CREATE TABLE `onu_link_status` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `olt_id` int unsigned NOT NULL,
  `pon_port` int unsigned NOT NULL DEFAULT '1',
  `onu_index` int unsigned NOT NULL,
  `ont_serial` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mac_address` varchar(17) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'offline_unknown',
  `raw_state` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_regist_at` datetime DEFAULT NULL,
  `last_deregist_at` datetime DEFAULT NULL,
  `last_deregist_reason` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alive_time` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `onu_rx` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `olt_rx` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_seen` datetime DEFAULT NULL,
  `last_change` datetime DEFAULT NULL,
  `source` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'poller',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_link` (`olt_id`,`pon_port`,`onu_index`),
  KEY `idx_link_state` (`state`),
  KEY `idx_link_serial` (`olt_id`,`ont_serial`),
  CONSTRAINT `fk_link_olt` FOREIGN KEY (`olt_id`) REFERENCES `olt_devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: onu_service_ports
--
DROP TABLE IF EXISTS `onu_service_ports`;
CREATE TABLE `onu_service_ports` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `olt_id` int unsigned NOT NULL,
  `pon_port` int unsigned NOT NULL,
  `onu_index` int unsigned NOT NULL,
  `service_port_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cvlan` int unsigned DEFAULT NULL,
  `user_vlan` int unsigned DEFAULT NULL,
  `download` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `upload` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_svc_key` (`olt_id`,`pon_port`,`onu_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: onu_wifi_ssids
--
DROP TABLE IF EXISTS `onu_wifi_ssids`;
CREATE TABLE `onu_wifi_ssids` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `olt_id` int unsigned NOT NULL,
  `pon_port` int unsigned NOT NULL,
  `onu_index` int unsigned NOT NULL,
  `band` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `port_name` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `admin_state` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Enabled',
  `port_mode` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ssid` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dhcp` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_wifi_key` (`olt_id`,`pon_port`,`onu_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: ping_targets
--
DROP TABLE IF EXISTS `ping_targets`;
CREATE TABLE `ping_targets` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `packet_count` int unsigned NOT NULL DEFAULT '4',
  `interval_seconds` int unsigned NOT NULL DEFAULT '30',
  `timeout_action` text COLLATE utf8mb4_unicode_ci,
  `success_action` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_status` enum('unknown','online','offline') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unknown',
  `last_checked_at` datetime DEFAULT NULL,
  `last_change_at` datetime DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ping_targets_deleted` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: radacct
--
DROP TABLE IF EXISTS `radacct`;
CREATE TABLE `radacct` (
  `radacctid` bigint NOT NULL AUTO_INCREMENT,
  `acctsessionid` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `acctuniqueid` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `username` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `realm` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `nasipaddress` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `nasportid` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nasporttype` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `acctstarttime` datetime DEFAULT NULL,
  `acctupdatetime` datetime DEFAULT NULL,
  `acctstoptime` datetime DEFAULT NULL,
  `acctinterval` int DEFAULT NULL,
  `acctsessiontime` int unsigned DEFAULT NULL,
  `acctauthentic` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `connectinfo_start` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `connectinfo_stop` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `acctinputoctets` bigint DEFAULT NULL,
  `acctoutputoctets` bigint DEFAULT NULL,
  `calledstationid` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `callingstationid` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `acctterminatecause` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `servicetype` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `framedprotocol` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `framedipaddress` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `framedipv6address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `framedipv6prefix` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `framedinterfaceid` varchar(44) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `delegatedipv6prefix` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `class` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`radacctid`),
  UNIQUE KEY `acctuniqueid` (`acctuniqueid`),
  KEY `acctsessionid` (`acctsessionid`),
  KEY `acctsessiontime` (`acctsessiontime`),
  KEY `acctstarttime` (`acctstarttime`),
  KEY `acctinterval` (`acctinterval`),
  KEY `acctstoptime` (`acctstoptime`),
  KEY `nasipaddress` (`nasipaddress`),
  KEY `framedipaddress` (`framedipaddress`),
  KEY `username` (`username`),
  KEY `framedipv6address` (`framedipv6address`),
  KEY `framedipv6prefix` (`framedipv6prefix`),
  KEY `framedinterfaceid` (`framedinterfaceid`),
  KEY `delegatedipv6prefix` (`delegatedipv6prefix`),
  KEY `class` (`class`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `radacct` (`radacctid`, `acctsessionid`, `acctuniqueid`, `username`, `realm`, `nasipaddress`, `nasportid`, `nasporttype`, `acctstarttime`, `acctupdatetime`, `acctstoptime`, `acctinterval`, `acctsessiontime`, `acctauthentic`, `connectinfo_start`, `connectinfo_stop`, `acctinputoctets`, `acctoutputoctets`, `calledstationid`, `callingstationid`, `acctterminatecause`, `servicetype`, `framedprotocol`, `framedipaddress`, `framedipv6address`, `framedipv6prefix`, `framedinterfaceid`, `delegatedipv6prefix`, `class`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, 'demo0001', 'demo0000000000000000000000000001', 'pauljamesmcartajena', '', '192.168.1.1', '0', NULL, '2026-08-01 08:12:00', NULL, '2026-08-01 20:45:00', NULL, 45180, NULL, NULL, NULL, NULL, NULL, '00-00-00-00-00-00', '00-11-22-33-44-01', 'User-Request', NULL, NULL, '10.0.1.18', '', '', '', '', NULL, '2026-08-16 14:17:32', '2026-08-16 14:17:32', NULL, NULL, NULL, NULL, NULL),
(2, 'demo0002', 'demo0000000000000000000000000002', 'pauljamesmcartajena', '', '192.168.1.1', '0', NULL, '2026-08-02 07:50:00', NULL, '2026-08-02 22:03:00', NULL, 51180, NULL, NULL, NULL, NULL, NULL, '00-00-00-00-00-00', '00-11-22-33-44-01', 'User-Request', NULL, NULL, '10.0.1.18', '', '', '', '', NULL, '2026-08-16 14:17:32', '2026-08-16 14:17:32', NULL, NULL, NULL, NULL, NULL),
(3, 'demo0003', 'demo0000000000000000000000000003', 'pauljamesmcartajena', '', '192.168.1.1', '0', NULL, '2026-08-03 08:05:00', NULL, '2026-08-03 23:30:00', NULL, 55500, NULL, NULL, NULL, NULL, NULL, '00-00-00-00-00-00', '00-11-22-33-44-01', 'Lost-Carrier', NULL, NULL, '10.0.1.18', '', '', '', '', NULL, '2026-08-16 14:17:32', '2026-08-16 14:17:32', NULL, NULL, NULL, NULL, NULL),
(4, 'demo0004', 'demo0000000000000000000000000004', 'pauljamesmcartajena', '', '192.168.1.1', '0', NULL, '2026-08-04 07:30:00', NULL, '2026-08-04 18:22:00', NULL, 39120, NULL, NULL, NULL, NULL, NULL, '00-00-00-00-00-00', '00-11-22-33-44-01', 'User-Request', NULL, NULL, '10.0.1.18', '', '', '', '', NULL, '2026-08-16 14:17:32', '2026-08-16 14:17:32', NULL, NULL, NULL, NULL, NULL),
(5, 'demo0005', 'demo0000000000000000000000000005', 'khristiancamarillo', '', '192.168.1.1', '0', NULL, '2026-08-02 09:00:00', NULL, '2026-08-02 19:00:00', NULL, 36000, NULL, NULL, NULL, NULL, NULL, '00-00-00-00-00-00', '00-11-22-33-44-02', 'User-Request', NULL, NULL, '10.0.1.65', '', '', '', '', NULL, '2026-08-16 14:17:32', '2026-08-16 14:17:32', NULL, NULL, NULL, NULL, NULL),
(6, 'demo0006', 'demo0000000000000000000000000006', 'khristiancamarillo', '', '192.168.1.1', '0', NULL, '2026-08-03 08:30:00', NULL, '2026-08-03 21:15:00', NULL, 45900, NULL, NULL, NULL, NULL, NULL, '00-00-00-00-00-00', '00-11-22-33-44-02', 'User-Request', NULL, NULL, '10.0.1.65', '', '', '', '', NULL, '2026-08-16 14:17:32', '2026-08-16 14:17:32', NULL, NULL, NULL, NULL, NULL),
(7, 'demo0007', 'demo0000000000000000000000000007', 'mariajeanparedes', '', '192.168.1.1', '0', NULL, '2026-08-03 10:00:00', NULL, '2026-08-03 18:40:00', NULL, 31200, NULL, NULL, NULL, NULL, NULL, '00-00-00-00-00-00', '00-11-22-33-44-03', 'Lost-Carrier', NULL, NULL, '10.0.1.70', '', '', '', '', NULL, '2026-08-16 14:17:32', '2026-08-16 14:17:32', NULL, NULL, NULL, NULL, NULL),
(8, 'demo0008', 'demo0000000000000000000000000008', 'mariajeanparedes', '', '192.168.1.1', '0', NULL, '2026-08-04 09:10:00', NULL, '2026-08-04 17:55:00', NULL, 31500, NULL, NULL, NULL, NULL, NULL, '00-00-00-00-00-00', '00-11-22-33-44-03', 'User-Request', NULL, NULL, '10.0.1.70', '', '', '', '', NULL, '2026-08-16 14:17:32', '2026-08-16 14:17:32', NULL, NULL, NULL, NULL, NULL);

--
-- Table: radcheck
--
DROP TABLE IF EXISTS `radcheck`;
CREATE TABLE `radcheck` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `attribute` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `op` char(2) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '==',
  `value` varchar(253) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: radgroupcheck
--
DROP TABLE IF EXISTS `radgroupcheck`;
CREATE TABLE `radgroupcheck` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `groupname` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `attribute` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `op` char(2) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '==',
  `value` varchar(253) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `groupname` (`groupname`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: radgroupmember
--
DROP TABLE IF EXISTS `radgroupmember`;
CREATE TABLE `radgroupmember` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `groupname` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `username` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `priority` int NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `groupname` (`groupname`),
  KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: radgroupreply
--
DROP TABLE IF EXISTS `radgroupreply`;
CREATE TABLE `radgroupreply` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `groupname` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `attribute` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `op` char(2) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '=',
  `value` varchar(253) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `groupname` (`groupname`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: radippool
--
DROP TABLE IF EXISTS `radippool`;
CREATE TABLE `radippool` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `pool_name` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `framedipaddress` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `nasipaddress` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `calledstationid` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `callingstationid` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `expiry_time` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `radippool_poolname_expire` (`pool_name`,`expiry_time`),
  KEY `framedipaddress` (`framedipaddress`),
  KEY `radippool_naspip` (`nasipaddress`,`pool_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: radpostauth
--
DROP TABLE IF EXISTS `radpostauth`;
CREATE TABLE `radpostauth` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `pass` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `reply` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `authdate` timestamp(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `class` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `username` (`username`),
  KEY `class` (`class`)
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `radpostauth` (`id`, `username`, `pass`, `reply`, `authdate`, `class`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-06 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(2, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-06 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(3, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-06 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(4, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-07 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(5, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-07 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(6, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-07 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(7, 'josefpadilla', '********', 'Access-Accept', '2026-08-07 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(8, 'demo-wrongpass', '********', 'Access-Reject', '2026-08-07 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(9, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-08 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(10, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-08 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(11, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-08 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(12, 'josefpadilla', '********', 'Access-Accept', '2026-08-08 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(13, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-09 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(14, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-09 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(15, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-09 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(16, 'josefpadilla', '********', 'Access-Accept', '2026-08-09 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(17, 'lydiamaligaya', '********', 'Access-Accept', '2026-08-09 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(18, 'demo-expired', '********', 'Access-Reject', '2026-08-09 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(19, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-10 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(20, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-10 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(21, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-10 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(22, 'josefpadilla', '********', 'Access-Accept', '2026-08-10 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(23, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-11 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(24, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-11 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(25, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-11 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(26, 'josefpadilla', '********', 'Access-Accept', '2026-08-11 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(27, 'lydiamaligaya', '********', 'Access-Accept', '2026-08-11 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(28, 'renatomorales', '********', 'Access-Accept', '2026-08-11 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(29, 'demo-wrongpass', '********', 'Access-Reject', '2026-08-11 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(30, 'demo-locked', '********', 'Access-Reject', '2026-08-11 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(31, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-12 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(32, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-12 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(33, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-12 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(34, 'josefpadilla', '********', 'Access-Accept', '2026-08-12 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(35, 'renatomorales', '********', 'Access-Accept', '2026-08-12 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(36, 'demo-expired', '********', 'Access-Reject', '2026-08-12 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(37, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-13 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(38, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-13 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(39, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-13 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(40, 'josefpadilla', '********', 'Access-Accept', '2026-08-13 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(41, 'lydiamaligaya', '********', 'Access-Accept', '2026-08-13 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(42, 'renatomorales', '********', 'Access-Accept', '2026-08-13 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(43, 'carlosrondero', '********', 'Access-Accept', '2026-08-13 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(44, 'annasoriano', '********', 'Access-Accept', '2026-08-13 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(45, 'brianosorio', '********', 'Access-Accept', '2026-08-13 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(46, 'demo-wrongpass', '********', 'Access-Reject', '2026-08-13 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(47, 'demo-locked', '********', 'Access-Reject', '2026-08-13 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(48, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-14 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(49, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-14 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(50, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-14 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(51, 'josefpadilla', '********', 'Access-Accept', '2026-08-14 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(52, 'lydiamaligaya', '********', 'Access-Accept', '2026-08-14 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(53, 'annasoriano', '********', 'Access-Accept', '2026-08-14 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(54, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-15 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(55, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-15 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(56, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-15 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(57, 'josefpadilla', '********', 'Access-Accept', '2026-08-15 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(58, 'renatomorales', '********', 'Access-Accept', '2026-08-15 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(59, 'demo-locked', '********', 'Access-Reject', '2026-08-15 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(60, 'pauljamesmcartajena', '********', 'Access-Accept', '2026-08-16 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(61, 'khristiancamarillo', '********', 'Access-Accept', '2026-08-16 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL),
(62, 'mariajeanparedes', '********', 'Access-Accept', '2026-08-16 14:17:33.000000', 'pppoe', '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL, NULL, NULL);

--
-- Table: radreply
--
DROP TABLE IF EXISTS `radreply`;
CREATE TABLE `radreply` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `attribute` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `op` char(2) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '=',
  `value` varchar(253) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: radusergroup
--
DROP TABLE IF EXISTS `radusergroup`;
CREATE TABLE `radusergroup` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `groupname` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `priority` int NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: role_permissions
--
DROP TABLE IF EXISTS `role_permissions`;
CREATE TABLE `role_permissions` (
  `role_id` int unsigned NOT NULL,
  `permission` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`role_id`,`permission`),
  CONSTRAINT `fk_role_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `role_permissions` (`role_id`, `permission`, `created_at`) VALUES
(1, 'payments.collect', '2026-08-16 14:17:34'),
(1, 'teams.view', '2026-08-16 14:17:33'),
(2, 'payments.collect', '2026-08-16 14:17:34'),
(2, 'teams.view', '2026-08-16 14:17:33'),
(3, '*', '2026-08-16 14:22:29'),
(4, 'audit.view', '2026-08-16 14:22:29'),
(4, 'backups.manage', '2026-08-16 14:22:29'),
(4, 'backups.view', '2026-08-16 14:22:29'),
(4, 'branches.manage', '2026-08-16 14:22:29'),
(4, 'branches.view', '2026-08-16 14:22:29'),
(4, 'cron_jobs.manage', '2026-08-16 14:22:29'),
(4, 'cron_jobs.view', '2026-08-16 14:22:29'),
(4, 'employees.manage', '2026-08-16 14:22:29'),
(4, 'employees.view', '2026-08-16 14:22:29'),
(4, 'internal.manage', '2026-08-16 14:22:29'),
(4, 'internal.view', '2026-08-16 14:22:29'),
(4, 'items.manage', '2026-08-16 14:22:29'),
(4, 'items.view', '2026-08-16 14:22:29'),
(4, 'networks.manage', '2026-08-16 14:22:29'),
(4, 'networks.view', '2026-08-16 14:22:29'),
(4, 'payments.reconcile', '2026-08-16 14:22:29'),
(4, 'roles.view', '2026-08-16 14:22:29'),
(4, 'sms_gateway.manage', '2026-08-16 14:22:29'),
(4, 'sms_gateway.view', '2026-08-16 14:22:29'),
(4, 'subscribers.manage', '2026-08-16 14:22:29'),
(4, 'subscribers.view', '2026-08-16 14:22:29'),
(4, 'teams.manage', '2026-08-16 14:22:29'),
(4, 'teams.view', '2026-08-16 14:22:29'),
(4, 'tickets.process', '2026-08-16 14:22:29'),
(4, 'tickets.view', '2026-08-16 14:22:29'),
(4, 'users.view', '2026-08-16 14:22:29'),
(5, 'backups.view', '2026-08-16 14:22:29'),
(5, 'branches.view', '2026-08-16 14:22:29'),
(5, 'cron_jobs.view', '2026-08-16 14:22:29'),
(5, 'employees.view', '2026-08-16 14:22:29'),
(5, 'internal.view', '2026-08-16 14:22:29'),
(5, 'items.view', '2026-08-16 14:22:29'),
(5, 'networks.view', '2026-08-16 14:22:29'),
(5, 'roles.view', '2026-08-16 14:22:29'),
(5, 'sms_gateway.view', '2026-08-16 14:22:29'),
(5, 'subscribers.view', '2026-08-16 14:22:29'),
(5, 'tickets.view', '2026-08-16 14:22:29'),
(5, 'users.view', '2026-08-16 14:22:29');

--
-- Table: roles
--
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_name` (`name`),
  KEY `idx_roles_deleted` (`deleted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`id`, `name`, `description`, `is_system`, `is_active`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, 'field_leader', 'Field leader (technician) — executes assigned tickets', 1, 1, NULL, NULL, '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL),
(2, 'technician', 'Technician — executes assigned tickets', 1, 1, NULL, NULL, '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL),
(3, 'admin', 'Full system access', 1, 1, NULL, NULL, '2026-08-16 14:22:29', '2026-08-16 14:22:29', NULL, NULL, NULL),
(4, 'staff', 'Operational staff', 1, 1, NULL, NULL, '2026-08-16 14:22:29', '2026-08-16 14:22:29', NULL, NULL, NULL),
(5, 'viewer', 'Read-only access', 1, 1, NULL, NULL, '2026-08-16 14:22:29', '2026-08-16 14:22:29', NULL, NULL, NULL);

--
-- Table: sms_blasts
--
DROP TABLE IF EXISTS `sms_blasts`;
CREATE TABLE `sms_blasts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `zone_id` int unsigned DEFAULT NULL,
  `zone_code` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `recipient_count` int unsigned NOT NULL DEFAULT '0',
  `sent_count` int unsigned NOT NULL DEFAULT '0',
  `failed_count` int unsigned NOT NULL DEFAULT '0',
  `status` enum('sent','partial','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sent',
  `sent_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `sent_by` int unsigned DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sms_blasts_zone` (`zone_code`),
  KEY `idx_sms_blasts_sent_at` (`sent_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: sms_gateway_config
--
DROP TABLE IF EXISTS `sms_gateway_config`;
CREATE TABLE `sms_gateway_config` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `gateway_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Traccar SMS Gateway',
  `gateway_url` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `auth_token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `username` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `sms_template` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: sms_logs
--
DROP TABLE IF EXISTS `sms_logs`;
CREATE TABLE `sms_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `recipient` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('sent','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sent',
  `response` text COLLATE utf8mb4_unicode_ci,
  `error_message` text COLLATE utf8mb4_unicode_ci,
  `sent_by` int unsigned DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sms_logs_recipient` (`recipient`),
  KEY `idx_sms_logs_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sms_logs` (`id`, `recipient`, `message`, `status`, `response`, `error_message`, `sent_by`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(3, '+639190475303', 'Hi Pay17564, NoxRadius: Payment received PHP 1,399.00 for Fiber 25 (Acct ACCT-100010). Thank you!', 'failed', NULL, 'SMS gateway is not configured.', 5, 5, NULL, '2026-08-16 14:27:39', '2026-08-16 14:27:39', NULL, NULL, NULL);

--
-- Table: sms_templates
--
DROP TABLE IF EXISTS `sms_templates`;
CREATE TABLE `sms_templates` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `template_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sms_templates_active` (`is_active`),
  KEY `idx_sms_templates_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: subscriber_check
--
DROP TABLE IF EXISTS `subscriber_check`;
CREATE TABLE `subscriber_check` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `subscriber_id` int unsigned NOT NULL,
  `attribute_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `op` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '=',
  `value` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_subscriber_check_subscriber` (`subscriber_id`),
  CONSTRAINT `fk_subscriber_check_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: subscriber_onu
--
DROP TABLE IF EXISTS `subscriber_onu`;
CREATE TABLE `subscriber_onu` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `subscriber_id` int unsigned NOT NULL,
  `olt_id` int unsigned DEFAULT NULL,
  `pon_port` int unsigned DEFAULT NULL,
  `onu_index` int unsigned DEFAULT NULL,
  `ont_serial` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vlan` int unsigned DEFAULT NULL,
  `authorized_at` datetime DEFAULT NULL,
  `authorized_by` int DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sub_onu_subscriber` (`subscriber_id`),
  UNIQUE KEY `uq_sub_onu_serial` (`ont_serial`),
  KEY `idx_sub_onu_olt` (`olt_id`,`pon_port`,`onu_index`),
  KEY `idx_sub_onu_authorized` (`authorized_at`),
  CONSTRAINT `fk_sub_onu_olt` FOREIGN KEY (`olt_id`) REFERENCES `olt_devices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sub_onu_sub` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: subscriber_reply
--
DROP TABLE IF EXISTS `subscriber_reply`;
CREATE TABLE `subscriber_reply` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `subscriber_id` int unsigned NOT NULL,
  `attribute_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `op` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '=',
  `value` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_removed` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_subscriber_reply_subscriber` (`subscriber_id`),
  CONSTRAINT `fk_subscriber_reply_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: subscribers
--
DROP TABLE IF EXISTS `subscribers`;
CREATE TABLE `subscribers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `first_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `middle_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `last_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `suffix` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `gender` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Philippines',
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `mobile_number` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `secondary_mobile_number` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `house_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `street` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `subdivision` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `barangay` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `city` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `province` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `place_of_birth` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `general_address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `client_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Residential',
  `branch_id` int unsigned DEFAULT NULL,
  `plan_id` int unsigned DEFAULT NULL,
  `zone_id` int unsigned DEFAULT NULL,
  `node_id` int unsigned DEFAULT NULL,
  `port_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expiration_date` datetime DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `additional_notes` text COLLATE utf8mb4_unicode_ci,
  `pppoe_username` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `radius_password` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `simultaneous_use` int NOT NULL DEFAULT '1',
  `auth_type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pppoe',
  `auth_field` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'radius',
  `device_nas_id` int unsigned DEFAULT NULL,
  `ppp_profile_id` int unsigned DEFAULT NULL,
  `mac_address` varchar(17) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `radius_username` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_subscribers_pppoe_username` (`pppoe_username`),
  KEY `idx_subscribers_name` (`last_name`,`first_name`),
  KEY `idx_subscribers_status` (`status`),
  KEY `idx_subscribers_branch` (`branch_id`),
  KEY `idx_subscribers_plan` (`plan_id`),
  KEY `idx_subscribers_node` (`node_id`),
  KEY `idx_subscribers_zone` (`zone_id`),
  CONSTRAINT `fk_subscribers_zone` FOREIGN KEY (`zone_id`) REFERENCES `zones` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: team
--
DROP TABLE IF EXISTS `team`;
CREATE TABLE `team` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `branch_id` int unsigned DEFAULT NULL,
  `longitude` decimal(11,7) NOT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `recorded_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_team_user_recorded` (`user_id`,`recorded_at`),
  KEY `idx_team_branch_recorded` (`branch_id`,`recorded_at`),
  CONSTRAINT `fk_team_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_team_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: team_composition
--
DROP TABLE IF EXISTS `team_composition`;
CREATE TABLE `team_composition` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `position` enum('leader','member') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'member',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_team_composition_user` (`user_id`),
  CONSTRAINT `fk_team_composition_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: team_compositions
--
DROP TABLE IF EXISTS `team_compositions`;
CREATE TABLE `team_compositions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` int unsigned NOT NULL,
  `team_role` enum('team_leader','team_member') COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_team_compositions_employee` (`employee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: team_members
--
DROP TABLE IF EXISTS `team_members`;
CREATE TABLE `team_members` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `team_id` int unsigned NOT NULL,
  `employee_id` int unsigned NOT NULL,
  `team_role` enum('team_leader','team_member') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'team_member',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_team_members_team_employee` (`team_id`,`employee_id`),
  KEY `idx_team_members_employee` (`employee_id`),
  CONSTRAINT `fk_team_members_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_team_members_team` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `team_members` (`id`, `team_id`, `employee_id`, `team_role`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, 1, 1, 'team_leader', NULL, NULL, '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL),
(2, 1, 2, 'team_member', NULL, NULL, '2026-08-16 14:17:33', '2026-08-16 14:17:33', NULL, NULL, NULL);

--
-- Table: team_rosters
--
DROP TABLE IF EXISTS `team_rosters`;
CREATE TABLE `team_rosters` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `roster_date` date NOT NULL,
  `team_id` int unsigned DEFAULT NULL,
  `employee_id` int unsigned NOT NULL,
  `team_role` enum('team_leader','team_member') COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roster_date_employee` (`roster_date`,`employee_id`),
  KEY `idx_roster_date` (`roster_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: teams
--
DROP TABLE IF EXISTS `teams`;
CREATE TABLE `teams` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int unsigned DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `username` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `longitude` decimal(11,7) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_teams_branch` (`branch_id`),
  KEY `idx_teams_username` (`username`),
  CONSTRAINT `fk_teams_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `teams` (`id`, `branch_id`, `name`, `description`, `username`, `password_hash`, `longitude`, `latitude`, `is_active`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, 21, 'Main Office Team', 'Field technicians assigned to the Main Office', NULL, NULL, NULL, NULL, 0, NULL, 1, '2026-08-16 14:17:33', '2026-08-17 10:06:50', NULL, NULL, NULL),
(6, 21, 'team1', '', 'team1', '$2y$10$TZsc8D/CjIbxLtuxT27Z6eErVxkPUABVk4VbEFZwf7s79txvAzxz2', '123.8654024', '9.6413613', 1, 1, NULL, '2026-08-17 09:50:25', '2026-08-17 11:06:29', NULL, NULL, NULL),
(7, 21, 'team2', '', 'team2', '$2y$10$znrv/gDchbFwRTpW0/LbyexmuX1tlVdasDc.LQ1eaV/hGcdTmIXyK', '123.8656280', '9.6176280', 1, 1, NULL, '2026-08-17 10:06:44', '2026-08-17 11:00:45', NULL, NULL, NULL),
(8, 2, 'team3', '', 'team3', '$2y$10$W9bmyT1KAH8Ly9eHQ0sYjeQ/TPKO0zCjrswWYbIFRNAg74mqxmrtW', NULL, NULL, 1, 1, NULL, '2026-08-17 10:07:01', '2026-08-17 10:07:01', NULL, NULL, NULL);

--
-- Table: technician_locations
--
DROP TABLE IF EXISTS `technician_locations`;
CREATE TABLE `technician_locations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `technician_id` int unsigned DEFAULT NULL,
  `employee_id` int unsigned DEFAULT NULL,
  `team_role` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(11,7) NOT NULL,
  `by_user_id` int unsigned NOT NULL,
  `recorded_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tech_locations_by_user` (`by_user_id`,`recorded_at`),
  KEY `idx_tech_locations_employee` (`employee_id`),
  CONSTRAINT `fk_tech_locations_by_user` FOREIGN KEY (`by_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tech_locations_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: technician_payment_proofs
--
DROP TABLE IF EXISTS `technician_payment_proofs`;
CREATE TABLE `technician_payment_proofs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `payment_id` int unsigned NOT NULL,
  `image_data` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mime_type` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_payment_proofs_payment` (`payment_id`),
  CONSTRAINT `fk_payment_proofs_payment` FOREIGN KEY (`payment_id`) REFERENCES `technician_payments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: technician_payments
--
DROP TABLE IF EXISTS `technician_payments`;
CREATE TABLE `technician_payments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `subscriber_id` int unsigned NOT NULL,
  `plan_id` int unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `collected_by` int unsigned NOT NULL,
  `branch_id` int unsigned DEFAULT NULL,
  `signature_data` longtext COLLATE utf8mb4_unicode_ci,
  `team_leader_id` int unsigned DEFAULT NULL,
  `team_member_ids` text COLLATE utf8mb4_unicode_ci,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'collected',
  `remitted_amount` decimal(12,2) DEFAULT NULL,
  `remitted_by` int unsigned DEFAULT NULL,
  `remitted_at` datetime DEFAULT NULL,
  `remittance_ref` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remittance_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_payments_collector_date` (`collected_by`,`payment_date`),
  KEY `idx_payments_status` (`status`),
  KEY `idx_payments_date` (`payment_date`),
  KEY `idx_payments_subscriber` (`subscriber_id`),
  KEY `fk_payments_plan` (`plan_id`),
  KEY `fk_payments_branch` (`branch_id`),
  KEY `fk_payments_remitted_by` (`remitted_by`),
  CONSTRAINT `fk_payments_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_payments_collected_by` FOREIGN KEY (`collected_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_payments_plan` FOREIGN KEY (`plan_id`) REFERENCES `internet_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_payments_remitted_by` FOREIGN KEY (`remitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_payments_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: technicians
--
DROP TABLE IF EXISTS `technicians`;
CREATE TABLE `technicians` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` int unsigned DEFAULT NULL,
  `gps_coordinate` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `team_role` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'member',
  `by_user_id` int unsigned NOT NULL,
  `work_date` date NOT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_technicians_by_user_date` (`by_user_id`,`work_date`),
  KEY `idx_technicians_employee` (`employee_id`),
  KEY `idx_technicians_role` (`team_role`),
  CONSTRAINT `fk_technicians_by_user` FOREIGN KEY (`by_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_technicians_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: ticket_subscribers
--
DROP TABLE IF EXISTS `ticket_subscribers`;
CREATE TABLE `ticket_subscribers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` int unsigned NOT NULL,
  `subscriber_id` int unsigned NOT NULL,
  `link_state` varchar(24) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `link_last_seen` datetime DEFAULT NULL,
  `link_checked_at` datetime DEFAULT NULL,
  `checked_by` int unsigned DEFAULT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int DEFAULT NULL,
  `deleted_remarks` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ticket_sub_subscriber` (`ticket_id`,`subscriber_id`),
  KEY `idx_ticket_sub_ticket` (`ticket_id`),
  KEY `idx_ticket_sub_subscriber` (`subscriber_id`),
  CONSTRAINT `fk_ticket_sub_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ticket_sub_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: tickets
--
DROP TABLE IF EXISTS `tickets`;
CREATE TABLE `tickets` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `subscriber_id` int unsigned DEFAULT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `priority` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `category` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'repair',
  `scheduled_at` datetime DEFAULT NULL,
  `contact_person` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_number` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `branch_id` int unsigned DEFAULT NULL,
  `plan_id` int unsigned DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `agent_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `assigned_to` int unsigned DEFAULT NULL,
  `team_id` int unsigned DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int DEFAULT NULL,
  `deleted_remarks` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tickets_subscriber` (`subscriber_id`),
  KEY `idx_tickets_status` (`status`),
  KEY `idx_tickets_priority` (`priority`),
  KEY `idx_tickets_deleted` (`deleted_at`),
  KEY `idx_tickets_team` (`team_id`),
  CONSTRAINT `fk_tickets_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tickets_team` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=72 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: users
--
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pin_hash` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `branch_id` int unsigned DEFAULT NULL,
  `role` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'viewer',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  KEY `idx_users_email` (`email`),
  KEY `idx_users_branch` (`branch_id`),
  CONSTRAINT `fk_users_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `username`, `password_hash`, `pin_hash`, `full_name`, `email`, `branch_id`, `role`, `is_active`, `last_login_at`, `created_at`, `updated_at`, `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `deleted_remarks`) VALUES
(1, 'admin', '$2y$10$TbTZatlXsS.iZNp4UYVP2.jSpWlovx.dC7DiXXXFNANyafOo03ZYW', NULL, 'Administrator', 'admin@noxradius.local', NULL, 'admin', 1, '2026-08-17 01:08:06', '2026-08-16 14:22:29', '2026-08-17 09:08:06', NULL, NULL, NULL, NULL, NULL),
(2, 'staff', '$2y$10$JWPHKXMdZJ1eyh5ZiRFKtew3y6.bkcu5thomgaR8PuTvIW58pOl0m', NULL, 'Staff Member', 'staff@noxradius.local', NULL, 'staff', 1, NULL, '2026-08-16 14:22:30', '2026-08-16 14:22:30', NULL, NULL, NULL, NULL, NULL),
(3, 'viewer', '$2y$10$aLcbvrk6WktehzfXhs9eCOaNiGNW2a4MFuOHeMJmXst3/g4j23Zli', NULL, 'View Only User', 'viewer@noxradius.local', NULL, 'viewer', 1, NULL, '2026-08-16 14:22:30', '2026-08-16 14:22:30', NULL, NULL, NULL, NULL, NULL),
(16, 'leader1', '$2y$10$XoTuq2yGm88zHGFfcfJzJuHiYsk59AN.uYP1LqC9RJ0X02v2HjdMK', '$2y$10$4ncT21sdjY7MIiWPuWEmhOCEmCjBtqEIb77IZngA5gcLF2iFpHQFG', NULL, '', 21, 'field_leader', 1, NULL, '2026-08-16 14:48:40', '2026-08-16 14:48:40', 1, NULL, NULL, NULL, NULL),
(17, 'leader2', '$2y$10$VuirhJJtmQIP3J8wENA95ePF9feTEhG/Ap3sMywAx9LFFcTxZIQ5G', '$2y$10$0Ah3h7NOmvJmuXLWOjfdBu37INupmbNr8hW8a4jtzkCE6MGSH7b8K', NULL, '', 21, 'field_leader', 1, NULL, '2026-08-16 14:48:52', '2026-08-16 14:48:52', 1, NULL, NULL, NULL, NULL);

--
-- Table: vlans
--
DROP TABLE IF EXISTS `vlans`;
CREATE TABLE `vlans` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `vlan_id` int unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vlans_id` (`vlan_id`),
  KEY `idx_vlans_deleted` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table: zones
--
DROP TABLE IF EXISTS `zones`;
CREATE TABLE `zones` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `zone_code` varchar(50) NOT NULL,
  `zone_description` text,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int DEFAULT NULL,
  `deleted_remarks` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_zones_code` (`zone_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

SET FOREIGN_KEY_CHECKS = 1;
