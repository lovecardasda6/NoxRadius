-- MySQL dump 10.13  Distrib 8.0.30, for Win64 (x86_64)
--
-- Host: localhost    Database: noxradius
-- ------------------------------------------------------
-- Server version	8.0.30

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned DEFAULT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `module` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'employees',
  `action` enum('add','update','delete','approve','process','remit','close','tag_subscriber','run','run_failed','online','offline') COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `prev_record` text COLLATE utf8mb4_unicode_ci,
  `new_record` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_user` (`user_id`),
  KEY `idx_audit_module` (`module`),
  KEY `idx_audit_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=362 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,1,'admin','employees','add','Added demo employee',NULL,'{\"id\":1}','2026-11-29 14:49:39'),(2,1,'admin','subscribers','add','Added demo subscriber',NULL,'{\"id\":1}','2026-11-29 14:49:39'),(3,1,'admin','transactions','add','Added demo transaction',NULL,'{\"id\":1}','2026-11-29 14:49:39');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `branches`
--

DROP TABLE IF EXISTS `branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `branches`
--

LOCK TABLES `branches` WRITE;
/*!40000 ALTER TABLE `branches` DISABLE KEYS */;
INSERT INTO `branches` VALUES (1,'Demo Main Branch','DEMO-MAIN','1 Demo Street','Demo City','active','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL),(2,'Demo North Branch','DEMO-NORTH','2 Demo Avenue','Demo City','active','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL);
/*!40000 ALTER TABLE `branches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cable_spans`
--

DROP TABLE IF EXISTS `cable_spans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cable_spans` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `cable_id` int unsigned NOT NULL,
  `span_id` int unsigned NOT NULL,
  `sequence` int unsigned NOT NULL DEFAULT '1',
  `attachment_height_m` decimal(6,2) DEFAULT NULL,
  `slack_m` decimal(6,2) DEFAULT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cable_spans_pair` (`cable_id`,`span_id`),
  KEY `idx_cable_spans_span` (`span_id`),
  KEY `idx_cable_spans_deleted` (`deleted_at`),
  CONSTRAINT `fk_cable_spans_cable` FOREIGN KEY (`cable_id`) REFERENCES `cables` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cable_spans_span` FOREIGN KEY (`span_id`) REFERENCES `spans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cable_spans`
--

LOCK TABLES `cable_spans` WRITE;
/*!40000 ALTER TABLE `cable_spans` DISABLE KEYS */;
INSERT INTO `cable_spans` VALUES (1,1,1,1,6.00,0.50,'Fictional demo cable span',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `cable_spans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cables`
--

DROP TABLE IF EXISTS `cables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cables` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cable_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'adss',
  `fiber_count` int unsigned NOT NULL DEFAULT '12',
  `diameter_mm` decimal(6,2) DEFAULT NULL,
  `weight_kg_per_m` decimal(6,3) DEFAULT NULL,
  `from_node_id` int unsigned DEFAULT NULL,
  `to_node_id` int unsigned DEFAULT NULL,
  `installed_at` date DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cables_code` (`code`),
  KEY `idx_cables_from_node` (`from_node_id`),
  KEY `idx_cables_to_node` (`to_node_id`),
  KEY `idx_cables_status` (`status`),
  KEY `idx_cables_deleted` (`deleted_at`),
  CONSTRAINT `fk_cables_from_node` FOREIGN KEY (`from_node_id`) REFERENCES `nodes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cables_to_node` FOREIGN KEY (`to_node_id`) REFERENCES `nodes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cables`
--

LOCK TABLES `cables` WRITE;
/*!40000 ALTER TABLE `cables` DISABLE KEYS */;
INSERT INTO `cables` VALUES (1,'CABLE-DEMO-1','adss',12,6.50,0.045,1,2,'2026-02-03','active','Fictional demo cable',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `cables` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `company_info`
--

DROP TABLE IF EXISTS `company_info`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_info` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `company_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'NoxRadius',
  `tagline` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `company_address` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `company_phone` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `company_email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `company_logo` longtext COLLATE utf8mb4_unicode_ci,
  `or_enabled` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'When true, new transactions get an auto-generated OR number',
  `or_prefix` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'OR' COMMENT 'Prefix before the OR number, e.g. OR, ORA, ORB',
  `or_from` int unsigned NOT NULL DEFAULT '1000' COMMENT 'Starting OR number',
  `or_to` int unsigned NOT NULL DEFAULT '9999' COMMENT 'Ending OR number (max allowed)',
  `or_current` int unsigned NOT NULL DEFAULT '1000' COMMENT 'Next OR number to assign',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `company_info`
--

LOCK TABLES `company_info` WRITE;
/*!40000 ALTER TABLE `company_info` DISABLE KEYS */;
INSERT INTO `company_info` VALUES (1,'NoxRadius Demo','Demo build for public release','1 Demo Street, Demo City','000-000-0000','demo@example.test',NULL,1,'DEMO',1000,9999,1001,1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `company_info` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cron_job_runs`
--

DROP TABLE IF EXISTS `cron_job_runs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=562 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cron_job_runs`
--

LOCK TABLES `cron_job_runs` WRITE;
/*!40000 ALTER TABLE `cron_job_runs` DISABLE KEYS */;
INSERT INTO `cron_job_runs` VALUES (1,'demo_health','Demo health check','success','ok',NULL,1,1,1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `cron_job_runs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cron_jobs`
--

DROP TABLE IF EXISTS `cron_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cron_jobs`
--

LOCK TABLES `cron_jobs` WRITE;
/*!40000 ALTER TABLE `cron_jobs` DISABLE KEYS */;
INSERT INTO `cron_jobs` VALUES (1,'Demo health check','php -v','*/5 * * * *','Fictional demo cron job',0,1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `cron_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `db_backups`
--

DROP TABLE IF EXISTS `db_backups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `db_backups`
--

LOCK TABLES `db_backups` WRITE;
/*!40000 ALTER TABLE `db_backups` DISABLE KEYS */;
INSERT INTO `db_backups` VALUES (1,'noxradius_20260819_161753_mysql.sql','C:/laragon/www/NoxRadius/resources/uploads/backups/noxradius_20260819_161753_mysql.sql',0,83,'mysql','success','Sanitized public-release demo backup',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL),(2,'noxradius_20260819_174926_mysql.sql','C:/laragon/www/NoxRadius/resources/uploads/backups/noxradius_20260819_174926_mysql.sql',0,83,'mysql','success','Sanitized public-release demo backup',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL),(3,'noxradius_20260820_181113_mysql.sql','C:/laragon/www/NoxRadius/resources/uploads/backups/noxradius_20260820_181113_mysql.sql',0,83,'mysql','success','Sanitized public-release demo backup',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL),(4,'noxradius_20260821_035459_mysql.sql','C:/laragon/www/NoxRadius/resources/uploads/backups/noxradius_20260821_035459_mysql.sql',0,83,'mysql','success','Sanitized public-release demo backup',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `db_backups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `django_migrations`
--

DROP TABLE IF EXISTS `django_migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `django_migrations` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `app` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `applied` datetime(6) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `django_migrations`
--

LOCK TABLES `django_migrations` WRITE;
/*!40000 ALTER TABLE `django_migrations` DISABLE KEYS */;
INSERT INTO `django_migrations` VALUES (1,'sessions','0001_initial','2026-11-28 19:28:18.554897');
/*!40000 ALTER TABLE `django_migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `django_session`
--

DROP TABLE IF EXISTS `django_session`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `django_session` (
  `session_key` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `session_data` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expire_date` datetime(6) NOT NULL,
  PRIMARY KEY (`session_key`),
  KEY `django_session_expire_date_a5c62663` (`expire_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `django_session`
--

LOCK TABLES `django_session` WRITE;
/*!40000 ALTER TABLE `django_session` DISABLE KEYS */;
/*!40000 ALTER TABLE `django_session` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `drop_cables`
--

DROP TABLE IF EXISTS `drop_cables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `drop_cables` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `node_port_id` int unsigned NOT NULL,
  `subscriber_id` int unsigned NOT NULL,
  `length_m` decimal(10,2) DEFAULT NULL,
  `route_json` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `installed_at` date DEFAULT NULL,
  `installed_by` int unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_drop_cables_code` (`code`),
  KEY `idx_drop_cables_port` (`node_port_id`),
  KEY `idx_drop_cables_subscriber` (`subscriber_id`),
  KEY `idx_drop_cables_status` (`status`),
  KEY `idx_drop_cables_deleted` (`deleted_at`),
  CONSTRAINT `fk_drop_cables_port` FOREIGN KEY (`node_port_id`) REFERENCES `node_ports` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_drop_cables_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `drop_cables`
--

LOCK TABLES `drop_cables` WRITE;
/*!40000 ALTER TABLE `drop_cables` DISABLE KEYS */;
INSERT INTO `drop_cables` VALUES (1,'DROP-DEMO-1',1,1,25.00,'[]','active','2026-03-01',1,'Fictional demo drop cable',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `drop_cables` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `email_gateway_config`
--

DROP TABLE IF EXISTS `email_gateway_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `email_gateway_config` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `gateway_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SMTP Gateway',
  `smtp_host` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `smtp_port` int unsigned NOT NULL DEFAULT '587',
  `smtp_encryption` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tls',
  `smtp_username` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `smtp_password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `from_email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `from_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `email_gateway_config`
--

LOCK TABLES `email_gateway_config` WRITE;
/*!40000 ALTER TABLE `email_gateway_config` DISABLE KEYS */;
INSERT INTO `email_gateway_config` VALUES (1,'Demo SMTP Gateway','',587,'tls','','','no-reply@example.test','NoxRadius Demo',0,'2026-11-29 06:49:39','2026-11-29 06:49:39',NULL);
/*!40000 ALTER TABLE `email_gateway_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `email_logs`
--

DROP TABLE IF EXISTS `email_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `email_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `recipient_email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `body` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `sent_by` int unsigned DEFAULT NULL,
  `response` text COLLATE utf8mb4_unicode_ci,
  `error_message` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_sent_by` (`sent_by`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `email_logs`
--

LOCK TABLES `email_logs` WRITE;
/*!40000 ALTER TABLE `email_logs` DISABLE KEYS */;
INSERT INTO `email_logs` VALUES (1,'demo.subscriber1@example.test','Fictional demo email','Fictional demo email body','sent',1,'OK',NULL,'2026-11-29 06:49:39','2026-11-29 06:49:39',NULL),(2,'demo.subscriber2@example.test','Fictional demo email','Fictional demo email body','sent',1,'OK',NULL,'2026-11-29 06:49:39','2026-11-29 06:49:39',NULL);
/*!40000 ALTER TABLE `email_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employees`
--

DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employees`
--

LOCK TABLES `employees` WRITE;
/*!40000 ALTER TABLE `employees` DISABLE KEYS */;
INSERT INTO `employees` VALUES (1,1,2,'Demo','Staff','demo.staff@example.test','000-000-0001','Demo Technician','active','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL),(2,1,4,'Demo','Leader','demo.leader@example.test','000-000-0002','Demo Field Leader','active','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL);
/*!40000 ALTER TABLE `employees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `internet_plan_check`
--

DROP TABLE IF EXISTS `internet_plan_check`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `internet_plan_check`
--

LOCK TABLES `internet_plan_check` WRITE;
/*!40000 ALTER TABLE `internet_plan_check` DISABLE KEYS */;
/*!40000 ALTER TABLE `internet_plan_check` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `internet_plan_reply`
--

DROP TABLE IF EXISTS `internet_plan_reply`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `internet_plan_reply`
--

LOCK TABLES `internet_plan_reply` WRITE;
/*!40000 ALTER TABLE `internet_plan_reply` DISABLE KEYS */;
/*!40000 ALTER TABLE `internet_plan_reply` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `internet_plans`
--

DROP TABLE IF EXISTS `internet_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `internet_plans`
--

LOCK TABLES `internet_plans` WRITE;
/*!40000 ALTER TABLE `internet_plans` DISABLE KEYS */;
INSERT INTO `internet_plans` VALUES (1,'Demo 50 Mbps','50 Mbps',599.00,'Postpaid',30,'Fictional demo plan',1,1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL),(2,'Demo 100 Mbps','100 Mbps',899.00,'Postpaid',30,'Fictional demo plan',1,1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL),(3,'Demo 200 Mbps','200 Mbps',1299.00,'Postpaid',30,'Fictional demo plan',1,1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `internet_plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ip_configuration_notes`
--

DROP TABLE IF EXISTS `ip_configuration_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ip_configuration_notes`
--

LOCK TABLES `ip_configuration_notes` WRITE;
/*!40000 ALTER TABLE `ip_configuration_notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `ip_configuration_notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ip_configurations`
--

DROP TABLE IF EXISTS `ip_configurations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ip_configurations`
--

LOCK TABLES `ip_configurations` WRITE;
/*!40000 ALTER TABLE `ip_configurations` DISABLE KEYS */;
INSERT INTO `ip_configurations` VALUES (1,'192.0.2.0/24','192.0.2.10','192.0.2.200','Documentation-range demo network',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `ip_configurations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `message_queue`
--

DROP TABLE IF EXISTS `message_queue`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `message_queue` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `type` enum('email','sms') COLLATE utf8mb4_unicode_ci NOT NULL,
  `recipient` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `attachments` text COLLATE utf8mb4_unicode_ci,
  `status` enum('pending','sent','failed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `priority` tinyint unsigned NOT NULL DEFAULT '10',
  `max_retries` tinyint unsigned NOT NULL DEFAULT '3',
  `retry_count` tinyint unsigned NOT NULL DEFAULT '0',
  `next_retry_at` datetime DEFAULT NULL,
  `last_error` text COLLATE utf8mb4_unicode_ci,
  `sent_at` datetime DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_mq_status_type` (`status`,`type`),
  KEY `idx_mq_pending` (`status`,`next_retry_at`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `message_queue`
--

LOCK TABLES `message_queue` WRITE;
/*!40000 ALTER TABLE `message_queue` DISABLE KEYS */;
INSERT INTO `message_queue` VALUES (1,'sms','000-000-0001','Demo SMS','Fictional demo SMS body',NULL,'sent',10,3,0,NULL,NULL,'2026-11-29 14:49:39',1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL),(2,'email','demo.subscriber1@example.test','Demo Email','Fictional demo email body',NULL,'sent',10,3,0,NULL,NULL,'2026-11-29 14:49:39',1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL);
/*!40000 ALTER TABLE `message_queue` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_migrations_filename` (`filename`)
) ENGINE=InnoDB AUTO_INCREMENT=128 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'20260801091651_create_users_table.sql','2026-08-19 22:34:01'),(2,'20260801093147_create_branches_table.sql','2026-08-19 22:34:01'),(3,'20260801093148_create_employees_table.sql','2026-08-19 22:34:01'),(4,'20260801093149_create_audit_logs_table.sql','2026-08-19 22:34:01'),(5,'20260801102131_create_nodes_table.sql','2026-08-19 22:34:01'),(6,'20260801104711_rename_nodes_to_naps.sql','2026-08-19 22:34:01'),(7,'20260801105200_rename_naps_to_nodes.sql','2026-08-19 22:34:01'),(8,'20260801110557_create_freeradius_schema.sql','2026-08-19 22:34:01'),(9,'20260801111752_add_record_audit_columns.sql','2026-08-19 22:34:02'),(10,'20260802071610_create_sms_gateway_tables.sql','2026-08-19 22:34:02'),(11,'20260802075000_create_sms_templates_table.sql','2026-08-19 22:34:02'),(12,'20260803122703_create_internet_plans_and_subscribers.sql','2026-08-19 22:34:02'),(13,'20260803130556_seed_branches.sql','2026-08-19 22:34:02'),(14,'20260803134321_add_general_address_to_subscribers.sql','2026-08-19 22:34:02'),(15,'20260803135816_add_mobile_numbers_to_subscribers.sql','2026-08-19 22:34:02'),(16,'20260803140915_add_expiration_date_to_subscribers.sql','2026-08-19 22:34:02'),(17,'20260803141407_add_additional_notes_to_subscribers.sql','2026-08-19 22:34:02'),(18,'20260803141858_add_node_and_port_to_subscribers.sql','2026-08-19 22:34:02'),(19,'20260803155452_create_olt_devices.sql','2026-08-19 22:34:02'),(20,'20260803155453_create_subscriber_onu.sql','2026-08-19 22:34:02'),(21,'20260803155454_create_onu_link_status.sql','2026-08-19 22:34:02'),(22,'20260804110000_create_tickets.sql','2026-08-19 22:34:02'),(23,'20260804120000_create_zones.sql','2026-08-19 22:34:02'),(24,'20260804123000_add_audit_columns_to_zones.sql','2026-08-19 22:34:02'),(25,'20260804123000_make_subscribers_plan_id_nullable.sql','2026-08-19 22:34:03'),(26,'20260804140000_add_zone_id_to_subscribers.sql','2026-08-19 22:34:03'),(27,'20260804140100_seed_demo_radacct_logouts.sql','2026-08-19 22:34:03'),(28,'20260805100000_add_vlan_and_authorization_to_subscriber_onu.sql','2026-08-19 22:34:03'),(29,'20260805110000_add_vlan_id_to_olt_devices.sql','2026-08-19 22:34:03'),(30,'20260805120000_drop_vlan_id_from_olt_devices.sql','2026-08-19 22:34:03'),(31,'20260805130000_create_vlans_table.sql','2026-08-19 22:34:03'),(32,'20260805150000_create_onu_config_tables.sql','2026-08-19 22:34:03'),(33,'20260805160000_add_wan_setup_to_onu_config.sql','2026-08-19 22:34:03'),(34,'20260806120000_add_audit_columns_to_users.sql','2026-08-19 22:34:03'),(35,'20260806130000_create_roles_and_permissions.sql','2026-08-19 22:34:03'),(36,'20260806150000_technician_ticket_permissions.sql','2026-08-19 22:34:03'),(37,'20260806160000_employee_user_account.sql','2026-08-19 22:34:03'),(38,'20260806170000_ticket_service_tabs.sql','2026-08-19 22:34:03'),(39,'20260807004509_seed_vsol_olt.sql','2026-08-19 22:34:03'),(40,'20260807151214_add_olt_device_fields.sql','2026-08-19 22:34:03'),(41,'20260807153104_add_firmware_version_to_olt_devices.sql','2026-08-19 22:34:03'),(42,'20260807170000_add_items_permissions.sql','2026-08-19 22:34:03'),(43,'20260807180000_add_radreply_attributes_to_internet_plans.sql','2026-08-19 22:34:03'),(44,'20260807202523_add_onu_link_status_time_fields.sql','2026-08-19 22:34:03'),(45,'20260807203347_add_onu_link_status_rx_power.sql','2026-08-19 22:34:03'),(46,'20260807210000_add_unique_serial_to_subscriber_onu.sql','2026-08-19 22:34:03'),(47,'20260807223000_add_board_index_to_olt_devices.sql','2026-08-19 22:34:03'),(48,'20260807234500_add_number_of_boards_to_olt_devices.sql','2026-08-19 22:34:03'),(49,'20260807235500_add_auth_type_and_mac_to_subscribers.sql','2026-08-19 22:34:03'),(50,'20260808000000_add_radius_username_to_subscribers.sql','2026-08-19 22:34:03'),(51,'20260808100000_create_internet_plan_reply.sql','2026-08-19 22:34:03'),(52,'20260808110000_migrate_internet_plan_reply_data.sql','2026-08-19 22:34:03'),(53,'20260808120000_create_subscriber_reply.sql','2026-08-19 22:34:03'),(54,'20260808130000_add_is_removed_to_subscriber_reply.sql','2026-08-19 22:34:03'),(55,'20260808140000_create_subscriber_check.sql','2026-08-19 22:34:03'),(56,'20260808150000_align_freeradius_schema.sql','2026-08-19 22:34:04'),(57,'20260808160000_add_cron_jobs_module.sql','2026-08-19 22:34:04'),(58,'20260808160000_create_internet_plan_check.sql','2026-08-19 22:34:04'),(59,'20260808170000_add_cron_jobs_table.sql','2026-08-19 22:34:04'),(60,'20260808180000_create_ping_targets.sql','2026-08-19 22:34:04'),(61,'20260808190000_create_ip_configurations.sql','2026-08-19 22:34:04'),(62,'20260808200000_add_ip_range_to_ip_configurations.sql','2026-08-19 22:34:04'),(63,'20260808210000_create_ip_configuration_notes.sql','2026-08-19 22:34:04'),(64,'20260808220000_seed_demo_radpostauth.sql','2026-08-19 22:34:04'),(65,'20260808230000_create_onu_alerts_and_config.sql','2026-08-19 22:34:04'),(66,'20260808234000_create_db_backups.sql','2026-08-19 22:34:04'),(67,'20260808235000_add_backups_permissions.sql','2026-08-19 22:34:04'),(68,'20260808235900_create_sms_blasts_table.sql','2026-08-19 22:34:04'),(69,'20260809010000_add_onu_link_status_serial_index.sql','2026-08-19 22:34:04'),(70,'20260809050000_ticket_install_fields.sql','2026-08-19 22:34:04'),(71,'20260809060000_create_field_leader_role.sql','2026-08-19 22:34:04'),(72,'20260809070000_add_reading_fields_to_nodes.sql','2026-08-19 22:34:04'),(73,'20260809080000_add_node_approval.sql','2026-08-19 22:34:04'),(74,'20260809100000_reading_fields_allow_negative.sql','2026-08-19 22:34:04'),(75,'20260810120000_create_ticket_subscribers.sql','2026-08-19 22:34:04'),(76,'20260811080000_ensure_main_office_branch_21.sql','2026-08-19 22:34:04'),(77,'20260811090000_create_teams_technician_role.sql','2026-08-19 22:34:04'),(78,'20260811120000_create_teams_permissions.sql','2026-08-19 22:34:04'),(79,'20260811130000_add_login_credentials_to_nas.sql','2026-08-19 22:34:04'),(80,'20260811140000_add_auth_field_and_device_nas_to_subscribers.sql','2026-08-19 22:34:04'),(81,'20260811150000_create_nas_ppp_profiles.sql','2026-08-19 22:34:05'),(82,'20260811160000_drop_nas_ppp_profile_extra_fields.sql','2026-08-19 22:34:05'),(83,'20260811170000_add_ppp_profile_id_to_subscribers.sql','2026-08-19 22:34:05'),(84,'20260813130000_add_pin_hash_to_users.sql','2026-08-19 22:34:05'),(85,'20260813140000_create_team_rosters.sql','2026-08-19 22:34:05'),(86,'20260813150000_create_team_compositions.sql','2026-08-19 22:34:05'),(87,'20260814100000_add_branch_id_to_users.sql','2026-08-19 22:34:05'),(88,'20260814140000_make_users_full_name_nullable.sql','2026-08-19 22:34:05'),(89,'20260814150000_create_technicians_tracking.sql','2026-08-19 22:34:05'),(90,'20260814160000_create_technician_payments.sql','2026-08-19 22:34:05'),(91,'20260814160500_create_payments_permissions.sql','2026-08-19 22:34:05'),(92,'20260814170000_add_team_composition_to_technician_payments.sql','2026-08-19 22:34:05'),(93,'20260814170000_extend_audit_actions_enum.sql','2026-08-19 22:34:05'),(94,'20260815120000_create_office_payments.sql','2026-08-19 22:34:05'),(95,'20260815130000_add_category_to_internet_plans.sql','2026-08-19 22:34:05'),(96,'20260815140000_add_duration_days_to_internet_plans.sql','2026-08-19 22:34:05'),(97,'20260815150000_make_subscriber_expiration_datetime.sql','2026-08-19 22:34:05'),(98,'20260815160000_create_team_locations.sql','2026-08-19 22:34:05'),(99,'20260815170000_add_branch_id_to_team.sql','2026-08-19 22:34:05'),(100,'20260816120000_add_team_login_credentials.sql','2026-08-19 22:34:05'),(101,'20260817100000_add_mac_address_to_onu_link_status.sql','2026-08-19 22:34:05'),(102,'20260817110000_add_ticket_status_to_tickets.sql','2026-08-19 22:34:05'),(103,'20260817150000_add_ticket_location_to_tickets.sql','2026-08-19 22:34:05'),(104,'20260817160000_add_zone_id_to_nodes.sql','2026-08-19 22:34:06'),(105,'20260818100000_create_ticket_images.sql','2026-08-19 22:34:06'),(106,'20260818110000_create_subscriber_documents.sql','2026-08-19 22:34:06'),(107,'20260818120000_add_soft_delete_to_subscriber_documents.sql','2026-08-19 22:34:06'),(108,'20260819080000_create_node_images.sql','2026-08-19 22:34:06'),(109,'20260819100000_create_email_gateway_tables.sql','2026-08-19 22:34:06'),(110,'20260819110000_add_email_gateway_permissions.sql','2026-08-19 22:34:06'),(111,'20260819150000_add_qos_fields_to_tickets.sql','2026-08-19 22:34:06'),(112,'20260819160000_add_team_composition_to_tickets.sql','2026-08-19 22:34:06'),(113,'20260819170000_add_complete_gps_to_tickets.sql','2026-08-19 22:34:06'),(114,'20260820100000_create_company_info.sql','2026-08-20 18:08:42'),(115,'20260820110000_create_message_queue.sql','2026-08-20 19:03:39'),(116,'20260820120000_add_attachments_to_message_queue.sql','2026-08-21 00:50:49'),(117,'20260821120000_create_transactions_tables.sql','2026-08-21 00:50:53'),(118,'20260821130000_add_collector_id_to_transactions.sql','2026-08-21 00:55:24'),(119,'20260821150000_truncate_transactions_tables.sql','2026-08-21 01:17:13'),(120,'20260821160000_add_or_number_fields.sql','2026-08-21 01:37:50'),(121,'20260821170000_create_retention_interactions.sql','2026-08-21 11:41:58'),(122,'20260823230400_extend_audit_actions_enum_run_close_online_offline.sql','2026-08-23 23:13:43'),(123,'20260824090000_create_subscriber_portal_tables.sql','2026-11-28 18:51:49'),(124,'20261128190000_create_plant_tables.sql','2026-11-28 18:51:49'),(125,'20261128190100_seed_pole_owners.sql','2026-11-28 18:51:49'),(126,'20261128190200_add_plant_permissions.sql','2026-11-28 18:51:49'),(127,'20261129144700_sanitize_personal_data_and_seed_demo_dataset.sql','2026-11-29 14:49:39');
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nas`
--

DROP TABLE IF EXISTS `nas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nas`
--

LOCK TABLES `nas` WRITE;
/*!40000 ALTER TABLE `nas` DISABLE KEYS */;
INSERT INTO `nas` VALUES (1,'192.0.2.10','demo-nas','other',4,'demo-secret',NULL,'demo',NULL,NULL,NULL,'Fictional demo NAS','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL);
/*!40000 ALTER TABLE `nas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nas_ppp_profiles`
--

DROP TABLE IF EXISTS `nas_ppp_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nas_ppp_profiles`
--

LOCK TABLES `nas_ppp_profiles` WRITE;
/*!40000 ALTER TABLE `nas_ppp_profiles` DISABLE KEYS */;
INSERT INTO `nas_ppp_profiles` VALUES (1,1,'demo-profile',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `nas_ppp_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nasreload`
--

DROP TABLE IF EXISTS `nasreload`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `nasreload` (
  `nasipaddress` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reloadtime` datetime NOT NULL,
  PRIMARY KEY (`nasipaddress`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nasreload`
--

LOCK TABLES `nasreload` WRITE;
/*!40000 ALTER TABLE `nasreload` DISABLE KEYS */;
/*!40000 ALTER TABLE `nasreload` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `node_images`
--

DROP TABLE IF EXISTS `node_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `node_images` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `node_id` int unsigned NOT NULL,
  `image_data` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `mime_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'image/jpeg',
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_remarks` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_node_images_node` (`node_id`),
  CONSTRAINT `fk_node_images_node` FOREIGN KEY (`node_id`) REFERENCES `nodes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `node_images`
--

LOCK TABLES `node_images` WRITE;
/*!40000 ALTER TABLE `node_images` DISABLE KEYS */;
/*!40000 ALTER TABLE `node_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `node_ports`
--

DROP TABLE IF EXISTS `node_ports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `node_ports` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `node_id` int unsigned NOT NULL,
  `port_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'free',
  `subscriber_id` int unsigned DEFAULT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_node_ports_no` (`node_id`,`port_no`),
  KEY `idx_node_ports_subscriber` (`subscriber_id`),
  KEY `idx_node_ports_status` (`status`),
  KEY `idx_node_ports_deleted` (`deleted_at`),
  CONSTRAINT `fk_node_ports_node` FOREIGN KEY (`node_id`) REFERENCES `nodes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_node_ports_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `node_ports`
--

LOCK TABLES `node_ports` WRITE;
/*!40000 ALTER TABLE `node_ports` DISABLE KEYS */;
INSERT INTO `node_ports` VALUES (1,1,'1','used',1,'Fictional demo port',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL),(2,1,'2','used',2,'Fictional demo port',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL),(3,1,'3','free',NULL,'Fictional demo port',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL),(4,2,'1','used',3,'Fictional demo port',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `node_ports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nodes`
--

DROP TABLE IF EXISTS `nodes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `nodes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` int unsigned DEFAULT NULL,
  `pole_id` int unsigned DEFAULT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `node_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `ports` int unsigned DEFAULT NULL,
  `in_reading` decimal(12,2) DEFAULT NULL,
  `out_reading` decimal(12,2) DEFAULT NULL,
  `port_reading` int DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `coverage_m` decimal(10,2) DEFAULT NULL,
  `line_color` varchar(9) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#2563eb',
  `qr_token` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `zone_id` int unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `installed_at` date DEFAULT NULL,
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
  UNIQUE KEY `uq_nodes_code` (`node_code`),
  UNIQUE KEY `uq_nodes_qr` (`qr_token`),
  KEY `idx_nodes_parent` (`parent_id`),
  KEY `fk_nodes_zone` (`zone_id`),
  KEY `idx_nodes_pole` (`pole_id`),
  CONSTRAINT `fk_nodes_parent` FOREIGN KEY (`parent_id`) REFERENCES `nodes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_nodes_pole` FOREIGN KEY (`pole_id`) REFERENCES `poles` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_nodes_zone` FOREIGN KEY (`zone_id`) REFERENCES `zones` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=87 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nodes`
--

LOCK TABLES `nodes` WRITE;
/*!40000 ALTER TABLE `nodes` DISABLE KEYS */;
INSERT INTO `nodes` VALUES (1,NULL,1,'Demo NAP Box 1','NAP-DEMO-1','nap',8,-19.50,-18.20,5,14.5995124,120.9842195,150.00,'#2563eb','NODEQRDEMO1',1,1,'active','2026-02-01',1,'Fictional demo node','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL),(2,1,2,'Demo Distribution Node 2','DIST-DEMO-2','distribution',4,-17.10,-16.80,2,14.6006124,120.9853195,200.00,'#16a34a','NODEQRDEMO2',1,1,'active','2026-02-02',1,'Fictional demo node','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL);
/*!40000 ALTER TABLE `nodes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `olt_devices`
--

DROP TABLE IF EXISTS `olt_devices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `olt_devices`
--

LOCK TABLES `olt_devices` WRITE;
/*!40000 ALTER TABLE `olt_devices` DISABLE KEYS */;
INSERT INTO `olt_devices` VALUES (1,1,'Demo OLT 8 Port','DEMO-1.0','VSOL','OLT-DEMO-1','192.0.2.10',23,'telnet','2c','demo','demo','demo',4,0,1,64,1,0,NULL,NULL,'Fictional demo OLT','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL);
/*!40000 ALTER TABLE `olt_devices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `onu_alert_config`
--

DROP TABLE IF EXISTS `onu_alert_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `onu_alert_config`
--

LOCK TABLES `onu_alert_config` WRITE;
/*!40000 ALTER TABLE `onu_alert_config` DISABLE KEYS */;
INSERT INTO `onu_alert_config` VALUES (1,'','',0,0,'demo@example.test','offline_los',5,'DEMO',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `onu_alert_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `onu_alerts`
--

DROP TABLE IF EXISTS `onu_alerts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `onu_alerts`
--

LOCK TABLES `onu_alerts` WRITE;
/*!40000 ALTER TABLE `onu_alerts` DISABLE KEYS */;
INSERT INTO `onu_alerts` VALUES (1,1,1,2,'DEMOONU000002',2,'offline_los','los',NULL,'Demo LOS alert','open',NULL,NULL,NULL,NULL,1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `onu_alerts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `onu_config`
--

DROP TABLE IF EXISTS `onu_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `onu_config`
--

LOCK TABLES `onu_config` WRITE;
/*!40000 ALTER TABLE `onu_config` DISABLE KEYS */;
/*!40000 ALTER TABLE `onu_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `onu_ethernet_ports`
--

DROP TABLE IF EXISTS `onu_ethernet_ports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `onu_ethernet_ports`
--

LOCK TABLES `onu_ethernet_ports` WRITE;
/*!40000 ALTER TABLE `onu_ethernet_ports` DISABLE KEYS */;
/*!40000 ALTER TABLE `onu_ethernet_ports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `onu_link_status`
--

DROP TABLE IF EXISTS `onu_link_status`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=117 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `onu_link_status`
--

LOCK TABLES `onu_link_status` WRITE;
/*!40000 ALTER TABLE `onu_link_status` DISABLE KEYS */;
INSERT INTO `onu_link_status` VALUES (1,1,1,1,'DEMOONU000001','00:11:22:33:44:01','online','working',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-29 14:49:39','2026-11-29 14:49:39','poller','2026-11-29 14:49:39','2026-11-29 14:49:39'),(2,1,1,2,'DEMOONU000002','00:11:22:33:44:02','offline_los','los',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-29 14:49:39','2026-11-29 14:49:39','poller','2026-11-29 14:49:39','2026-11-29 14:49:39');
/*!40000 ALTER TABLE `onu_link_status` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `onu_service_ports`
--

DROP TABLE IF EXISTS `onu_service_ports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `onu_service_ports`
--

LOCK TABLES `onu_service_ports` WRITE;
/*!40000 ALTER TABLE `onu_service_ports` DISABLE KEYS */;
/*!40000 ALTER TABLE `onu_service_ports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `onu_wifi_ssids`
--

DROP TABLE IF EXISTS `onu_wifi_ssids`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `onu_wifi_ssids`
--

LOCK TABLES `onu_wifi_ssids` WRITE;
/*!40000 ALTER TABLE `onu_wifi_ssids` DISABLE KEYS */;
/*!40000 ALTER TABLE `onu_wifi_ssids` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ping_targets`
--

DROP TABLE IF EXISTS `ping_targets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ping_targets`
--

LOCK TABLES `ping_targets` WRITE;
/*!40000 ALTER TABLE `ping_targets` DISABLE KEYS */;
INSERT INTO `ping_targets` VALUES (1,'Demo Gateway','192.0.2.1',4,30,'log','log',1,'online',NULL,NULL,1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `ping_targets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `plant_events`
--

DROP TABLE IF EXISTS `plant_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `plant_events` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `entity_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` int unsigned NOT NULL,
  `event_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fault',
  `fault_type` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `root_cause` text COLLATE utf8mb4_unicode_ci,
  `started_at` datetime NOT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `ticket_id` int unsigned DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `photos_json` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_plant_events_entity` (`entity_type`,`entity_id`),
  KEY `idx_plant_events_started` (`started_at`),
  KEY `idx_plant_events_resolved` (`resolved_at`),
  KEY `idx_plant_events_ticket` (`ticket_id`),
  KEY `idx_plant_events_deleted` (`deleted_at`),
  CONSTRAINT `fk_plant_events_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `plant_events`
--

LOCK TABLES `plant_events` WRITE;
/*!40000 ALTER TABLE `plant_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `plant_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `plant_photos`
--

DROP TABLE IF EXISTS `plant_photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `plant_photos` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `entity_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` int unsigned NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `caption` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `taken_at` datetime DEFAULT NULL,
  `uploaded_by` int unsigned DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_plant_photos_entity` (`entity_type`,`entity_id`),
  KEY `idx_plant_photos_deleted` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `plant_photos`
--

LOCK TABLES `plant_photos` WRITE;
/*!40000 ALTER TABLE `plant_photos` DISABLE KEYS */;
/*!40000 ALTER TABLE `plant_photos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pole_owners`
--

DROP TABLE IF EXISTS `pole_owners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pole_owners` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `contact_person` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_no` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rental_rate_per_position` decimal(10,2) DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pole_owners_code` (`code`),
  KEY `idx_pole_owners_deleted` (`deleted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pole_owners`
--

LOCK TABLES `pole_owners` WRITE;
/*!40000 ALTER TABLE `pole_owners` DISABLE KEYS */;
INSERT INTO `pole_owners` VALUES (1,'DEMO-OWNER-1','Demo Utility Owner','utility','Demo Contact','000-000-0000','1 Demo Road',0.00,'Fictional demo record',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `pole_owners` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `poles`
--

DROP TABLE IF EXISTS `poles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `poles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `owner_id` int unsigned DEFAULT NULL,
  `owner_pole_no` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `branch_id` int unsigned DEFAULT NULL,
  `zone_id` int unsigned DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `barangay` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lgu` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pole_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'concrete',
  `height_m` decimal(6,2) DEFAULT NULL,
  `condition_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'good',
  `attachment_height_m` decimal(6,2) DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `qr_token` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `installed_at` date DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_poles_code` (`code`),
  UNIQUE KEY `uq_poles_qr` (`qr_token`),
  KEY `idx_poles_owner` (`owner_id`),
  KEY `idx_poles_branch` (`branch_id`),
  KEY `idx_poles_zone` (`zone_id`),
  KEY `idx_poles_status` (`status`),
  KEY `idx_poles_coords` (`latitude`,`longitude`),
  KEY `idx_poles_deleted` (`deleted_at`),
  CONSTRAINT `fk_poles_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_poles_owner` FOREIGN KEY (`owner_id`) REFERENCES `pole_owners` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_poles_zone` FOREIGN KEY (`zone_id`) REFERENCES `zones` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `poles`
--

LOCK TABLES `poles` WRITE;
/*!40000 ALTER TABLE `poles` DISABLE KEYS */;
INSERT INTO `poles` VALUES (1,'DEMO-POLE-1',1,'DEMO-P-1',1,1,14.5995124,120.9842195,'1 Demo Street','Demo Barangay','Demo City','concrete',9.00,'good',6.00,'active','POLEQRDEMO1','2026-01-01','Fictional demo record',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL),(2,'DEMO-POLE-2',1,'DEMO-P-2',1,1,14.6006124,120.9853195,'2 Demo Street','Demo Barangay','Demo City','concrete',9.00,'good',6.00,'active','POLEQRDEMO2','2026-01-01','Fictional demo record',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `poles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `radacct`
--

DROP TABLE IF EXISTS `radacct`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `radacct`
--

LOCK TABLES `radacct` WRITE;
/*!40000 ALTER TABLE `radacct` DISABLE KEYS */;
INSERT INTO `radacct` VALUES (1,'DEMOSESSION1','DEMOUNIQUE1','demo_user_1','','192.0.2.10','1','Ethernet','2026-11-29 14:49:39','2026-11-29 14:49:39','2026-11-29 14:49:39',300,3600,NULL,NULL,NULL,1000000,2000000,'DEMO-NAS','00:11:22:33:44:01','User-Request','Framed-User','PPP','192.0.2.101','','','','',NULL,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL,NULL,NULL),(2,'DEMOSESSION2','DEMOUNIQUE2','demo_user_2','','192.0.2.10','2','Ethernet','2026-11-29 14:49:39','2026-11-29 14:49:39','2026-11-29 14:49:39',300,1800,NULL,NULL,NULL,500000,1000000,'DEMO-NAS','00:11:22:33:44:02','User-Request','Framed-User','PPP','192.0.2.102','','','','',NULL,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `radacct` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `radcheck`
--

DROP TABLE IF EXISTS `radcheck`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=323 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `radcheck`
--

LOCK TABLES `radcheck` WRITE;
/*!40000 ALTER TABLE `radcheck` DISABLE KEYS */;
INSERT INTO `radcheck` VALUES (1,'demo_user_1','Cleartext-Password',':=','demo123','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL),(2,'demo_user_2','Cleartext-Password',':=','demo123','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL),(3,'demo_user_3','Cleartext-Password',':=','demo123','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL);
/*!40000 ALTER TABLE `radcheck` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `radgroupcheck`
--

DROP TABLE IF EXISTS `radgroupcheck`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `radgroupcheck`
--

LOCK TABLES `radgroupcheck` WRITE;
/*!40000 ALTER TABLE `radgroupcheck` DISABLE KEYS */;
/*!40000 ALTER TABLE `radgroupcheck` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `radgroupmember`
--

DROP TABLE IF EXISTS `radgroupmember`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `radgroupmember`
--

LOCK TABLES `radgroupmember` WRITE;
/*!40000 ALTER TABLE `radgroupmember` DISABLE KEYS */;
/*!40000 ALTER TABLE `radgroupmember` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `radgroupreply`
--

DROP TABLE IF EXISTS `radgroupreply`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `radgroupreply`
--

LOCK TABLES `radgroupreply` WRITE;
/*!40000 ALTER TABLE `radgroupreply` DISABLE KEYS */;
/*!40000 ALTER TABLE `radgroupreply` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `radippool`
--

DROP TABLE IF EXISTS `radippool`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `radippool`
--

LOCK TABLES `radippool` WRITE;
/*!40000 ALTER TABLE `radippool` DISABLE KEYS */;
/*!40000 ALTER TABLE `radippool` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `radpostauth`
--

DROP TABLE IF EXISTS `radpostauth`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `radpostauth`
--

LOCK TABLES `radpostauth` WRITE;
/*!40000 ALTER TABLE `radpostauth` DISABLE KEYS */;
INSERT INTO `radpostauth` VALUES (1,'demo_user_1','demo123','Access-Accept','2026-11-29 06:49:39.485676','DEMOCLASS1','2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL,NULL,NULL),(2,'demo_user_2','demo123','Access-Accept','2026-11-29 06:49:39.485676','DEMOCLASS2','2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `radpostauth` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `radreply`
--

DROP TABLE IF EXISTS `radreply`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=130 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `radreply`
--

LOCK TABLES `radreply` WRITE;
/*!40000 ALTER TABLE `radreply` DISABLE KEYS */;
INSERT INTO `radreply` VALUES (1,'demo_user_1','Mikrotik-Rate-Limit','=','50M/50M','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL),(2,'demo_user_2','Mikrotik-Rate-Limit','=','100M/100M','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL),(3,'demo_user_3','Mikrotik-Rate-Limit','=','200M/200M','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL);
/*!40000 ALTER TABLE `radreply` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `radusergroup`
--

DROP TABLE IF EXISTS `radusergroup`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `radusergroup`
--

LOCK TABLES `radusergroup` WRITE;
/*!40000 ALTER TABLE `radusergroup` DISABLE KEYS */;
/*!40000 ALTER TABLE `radusergroup` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `retention_interactions`
--

DROP TABLE IF EXISTS `retention_interactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `retention_interactions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `subscriber_id` int unsigned NOT NULL,
  `interaction_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'call',
  `contact_value` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `outcome` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'contacted',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_retention_interactions_subscriber` (`subscriber_id`),
  KEY `idx_retention_interactions_created` (`created_at`),
  CONSTRAINT `fk_ri_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `retention_interactions`
--

LOCK TABLES `retention_interactions` WRITE;
/*!40000 ALTER TABLE `retention_interactions` DISABLE KEYS */;
INSERT INTO `retention_interactions` VALUES (1,1,'call','000-000-0001','contacted','Fictional demo retention call',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL),(2,2,'sms','000-000-0002','contacted','Fictional demo retention SMS',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `retention_interactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_permissions`
--

DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_permissions` (
  `role_id` int unsigned NOT NULL,
  `permission` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`role_id`,`permission`),
  CONSTRAINT `fk_role_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_permissions`
--

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
INSERT INTO `role_permissions` VALUES (1,'payments.collect','2026-08-19 22:34:05'),(1,'plant.manage','2026-11-28 18:51:49'),(1,'plant.view','2026-11-28 18:51:49'),(1,'teams.view','2026-08-19 22:34:04'),(2,'payments.collect','2026-08-19 22:34:05'),(2,'plant.manage','2026-11-28 18:51:49'),(2,'plant.view','2026-11-28 18:51:49'),(2,'teams.view','2026-08-19 22:34:04'),(3,'*','2026-08-19 22:34:11'),(4,'audit.view','2026-08-19 22:34:11'),(4,'backups.manage','2026-08-19 22:34:11'),(4,'backups.view','2026-08-19 22:34:11'),(4,'branches.manage','2026-08-19 22:34:11'),(4,'branches.view','2026-08-19 22:34:11'),(4,'cron_jobs.manage','2026-08-19 22:34:11'),(4,'cron_jobs.view','2026-08-19 22:34:11'),(4,'employees.manage','2026-08-19 22:34:11'),(4,'employees.view','2026-08-19 22:34:11'),(4,'internal.manage','2026-08-19 22:34:11'),(4,'internal.view','2026-08-19 22:34:11'),(4,'items.manage','2026-08-19 22:34:11'),(4,'items.view','2026-08-19 22:34:11'),(4,'networks.manage','2026-08-19 22:34:11'),(4,'networks.view','2026-08-19 22:34:11'),(4,'payments.reconcile','2026-08-19 22:34:11'),(4,'plant.export','2026-11-28 18:51:49'),(4,'plant.import','2026-11-28 18:51:49'),(4,'plant.manage','2026-11-28 18:51:49'),(4,'plant.view','2026-11-28 18:51:49'),(4,'roles.view','2026-08-19 22:34:11'),(4,'sms_gateway.manage','2026-08-19 22:34:11'),(4,'sms_gateway.view','2026-08-19 22:34:11'),(4,'subscribers.manage','2026-08-19 22:34:11'),(4,'subscribers.view','2026-08-19 22:34:11'),(4,'teams.manage','2026-08-19 22:34:11'),(4,'teams.view','2026-08-19 22:34:11'),(4,'tickets.process','2026-08-19 22:34:11'),(4,'tickets.view','2026-08-19 22:34:11'),(4,'users.view','2026-08-19 22:34:11'),(5,'backups.view','2026-08-19 22:34:11'),(5,'branches.view','2026-08-19 22:34:11'),(5,'cron_jobs.view','2026-08-19 22:34:11'),(5,'employees.view','2026-08-19 22:34:11'),(5,'internal.view','2026-08-19 22:34:11'),(5,'items.view','2026-08-19 22:34:11'),(5,'networks.view','2026-08-19 22:34:11'),(5,'plant.export','2026-11-28 18:51:49'),(5,'plant.view','2026-11-28 18:51:49'),(5,'roles.view','2026-08-19 22:34:11'),(5,'sms_gateway.view','2026-08-19 22:34:11'),(5,'subscribers.view','2026-08-19 22:34:11'),(5,'tickets.view','2026-08-19 22:34:11'),(5,'users.view','2026-08-19 22:34:11');
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'field_leader','Field leader (technician) ΓÇö executes assigned tickets',1,1,NULL,NULL,'2026-08-19 22:34:04','2026-08-19 22:34:04',NULL,NULL,NULL),(2,'technician','Technician ΓÇö executes assigned tickets',1,1,NULL,NULL,'2026-08-19 22:34:04','2026-08-19 22:34:04',NULL,NULL,NULL),(3,'admin','Full system access',1,1,NULL,NULL,'2026-08-19 22:34:11','2026-08-19 22:34:11',NULL,NULL,NULL),(4,'staff','Operational staff',1,1,NULL,NULL,'2026-08-19 22:34:11','2026-08-19 22:34:11',NULL,NULL,NULL),(5,'viewer','Read-only access',1,1,NULL,NULL,'2026-08-19 22:34:11','2026-08-19 22:34:11',NULL,NULL,NULL);
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sms_blasts`
--

DROP TABLE IF EXISTS `sms_blasts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sms_blasts`
--

LOCK TABLES `sms_blasts` WRITE;
/*!40000 ALTER TABLE `sms_blasts` DISABLE KEYS */;
/*!40000 ALTER TABLE `sms_blasts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sms_gateway_config`
--

DROP TABLE IF EXISTS `sms_gateway_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sms_gateway_config`
--

LOCK TABLES `sms_gateway_config` WRITE;
/*!40000 ALTER TABLE `sms_gateway_config` DISABLE KEYS */;
INSERT INTO `sms_gateway_config` VALUES (1,'Demo SMS Gateway','','','','','Fictional demo notification',0,1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `sms_gateway_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sms_logs`
--

DROP TABLE IF EXISTS `sms_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sms_logs`
--

LOCK TABLES `sms_logs` WRITE;
/*!40000 ALTER TABLE `sms_logs` DISABLE KEYS */;
INSERT INTO `sms_logs` VALUES (1,'000-000-0001','Fictional demo SMS','sent','OK',NULL,1,1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL),(2,'000-000-0002','Fictional demo SMS','sent','OK',NULL,1,1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `sms_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sms_templates`
--

DROP TABLE IF EXISTS `sms_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sms_templates`
--

LOCK TABLES `sms_templates` WRITE;
/*!40000 ALTER TABLE `sms_templates` DISABLE KEYS */;
INSERT INTO `sms_templates` VALUES (1,'Demo Notice','Fictional demo notice for subscriber.',1,1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `sms_templates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `spans`
--

DROP TABLE IF EXISTS `spans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `spans` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `from_pole_id` int unsigned NOT NULL,
  `to_pole_id` int unsigned NOT NULL,
  `length_m` decimal(10,2) DEFAULT NULL,
  `geometry_json` text COLLATE utf8mb4_unicode_ci,
  `span_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aerial',
  `road_crossing` tinyint(1) NOT NULL DEFAULT '0',
  `railway_crossing` tinyint(1) NOT NULL DEFAULT '0',
  `clearance_m` decimal(6,2) DEFAULT NULL,
  `sag_m` decimal(6,2) DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_spans_code` (`code`),
  KEY `idx_spans_from` (`from_pole_id`),
  KEY `idx_spans_to` (`to_pole_id`),
  KEY `idx_spans_status` (`status`),
  KEY `idx_spans_deleted` (`deleted_at`),
  CONSTRAINT `fk_spans_from` FOREIGN KEY (`from_pole_id`) REFERENCES `poles` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_spans_to` FOREIGN KEY (`to_pole_id`) REFERENCES `poles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `spans`
--

LOCK TABLES `spans` WRITE;
/*!40000 ALTER TABLE `spans` DISABLE KEYS */;
INSERT INTO `spans` VALUES (1,'DEMO-SPAN-1',1,2,120.00,'[]','aerial',0,0,NULL,NULL,'active','Fictional demo span',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `spans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscriber_check`
--

DROP TABLE IF EXISTS `subscriber_check`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscriber_check`
--

LOCK TABLES `subscriber_check` WRITE;
/*!40000 ALTER TABLE `subscriber_check` DISABLE KEYS */;
INSERT INTO `subscriber_check` VALUES (1,1,'Fiber-Indicator',':=','Demo-Check',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `subscriber_check` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscriber_documents`
--

DROP TABLE IF EXISTS `subscriber_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscriber_documents` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `subscriber_id` int unsigned NOT NULL,
  `ticket_id` int unsigned DEFAULT NULL,
  `document_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'image',
  `image_data` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `mime_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'image/jpeg',
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_remarks` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_subscriber_documents_subscriber` (`subscriber_id`),
  KEY `idx_subscriber_documents_ticket` (`ticket_id`),
  CONSTRAINT `fk_sd_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sd_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscriber_documents`
--

LOCK TABLES `subscriber_documents` WRITE;
/*!40000 ALTER TABLE `subscriber_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `subscriber_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscriber_onu`
--

DROP TABLE IF EXISTS `subscriber_onu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscriber_onu`
--

LOCK TABLES `subscriber_onu` WRITE;
/*!40000 ALTER TABLE `subscriber_onu` DISABLE KEYS */;
INSERT INTO `subscriber_onu` VALUES (1,1,1,1,1,'DEMOONU000001',100,'2026-03-01 08:00:00',1,'Fictional demo ONU','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1),(2,2,1,1,2,'DEMOONU000002',100,'2026-03-01 08:05:00',1,'Fictional demo ONU','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1),(3,3,1,2,1,'DEMOONU000003',200,NULL,NULL,'Fictional demo ONU','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1);
/*!40000 ALTER TABLE `subscriber_onu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscriber_portal_accounts`
--

DROP TABLE IF EXISTS `subscriber_portal_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscriber_portal_accounts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `portal_user_id` int unsigned NOT NULL,
  `subscriber_id` int unsigned NOT NULL,
  `created_by` int unsigned DEFAULT NULL COMMENT 'Portal user id who linked the account',
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_subscriber_portal_accounts_pair` (`portal_user_id`,`subscriber_id`),
  KEY `idx_subscriber_portal_accounts_subscriber` (`subscriber_id`),
  CONSTRAINT `fk_spa_portal_user` FOREIGN KEY (`portal_user_id`) REFERENCES `subscriber_portal_users` (`id`),
  CONSTRAINT `fk_spa_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscriber_portal_accounts`
--

LOCK TABLES `subscriber_portal_accounts` WRITE;
/*!40000 ALTER TABLE `subscriber_portal_accounts` DISABLE KEYS */;
INSERT INTO `subscriber_portal_accounts` VALUES (1,1,1,1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `subscriber_portal_accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscriber_portal_users`
--

DROP TABLE IF EXISTS `subscriber_portal_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscriber_portal_users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_login_at` datetime DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_subscriber_portal_users_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscriber_portal_users`
--

LOCK TABLES `subscriber_portal_users` WRITE;
/*!40000 ALTER TABLE `subscriber_portal_users` DISABLE KEYS */;
INSERT INTO `subscriber_portal_users` VALUES (1,'demo.portal@example.test','$2y$10$xk91hpsTqE.vYAR/W0EoouQHV3KTy1RvnJ2z8WgZ6IDtlMG3dgjCC','Demo Portal User',1,NULL,1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `subscriber_portal_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscriber_reply`
--

DROP TABLE IF EXISTS `subscriber_reply`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscriber_reply`
--

LOCK TABLES `subscriber_reply` WRITE;
/*!40000 ALTER TABLE `subscriber_reply` DISABLE KEYS */;
INSERT INTO `subscriber_reply` VALUES (1,1,'Demo-Reply','=','Demo-Value',0,1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `subscriber_reply` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscribers`
--

DROP TABLE IF EXISTS `subscribers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=204 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscribers`
--

LOCK TABLES `subscribers` WRITE;
/*!40000 ALTER TABLE `subscribers` DISABLE KEYS */;
INSERT INTO `subscribers` VALUES (1,'Demo','','Subscriber One','','','Philippines','demo.subscriber1@example.test','000-000-0001','000-000-0001','','1','Demo Street','Demo Subdivision','Demo Barangay','Demo City','Demo Province','1990-01-01','Demo City',14.5995124,120.9842195,'1 Demo Street, Demo City','Residential',1,1,1,1,'1','2027-01-01 00:00:00','active','Fictional demo subscriber','Demo notes','demo_user_1','demo123',1,'pppoe','radius',NULL,NULL,'00:11:22:33:44:01','demo_user_1',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL),(2,'Demo','','Subscriber Two','','','Philippines','demo.subscriber2@example.test','000-000-0002','000-000-0002','','2','Demo Street','Demo Subdivision','Demo Barangay','Demo City','Demo Province','1991-02-02','Demo City',14.5996124,120.9853195,'2 Demo Street, Demo City','Residential',1,2,1,1,'2','2027-02-02 00:00:00','active','Fictional demo subscriber','Demo notes','demo_user_2','demo123',1,'pppoe','radius',NULL,NULL,'00:11:22:33:44:02','demo_user_2',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL),(3,'Demo','','Subscriber Three','','','Philippines','demo.subscriber3@example.test','000-000-0003','000-000-0003','','3','Demo Street','Demo Subdivision','Demo Barangay','Demo City','Demo Province','1992-03-03','Demo City',14.5997124,120.9854195,'3 Demo Street, Demo City','Residential',2,3,2,2,'3','2027-03-03 00:00:00','pending','Fictional demo subscriber','Demo notes','demo_user_3','demo123',1,'pppoe','radius',NULL,NULL,'00:11:22:33:44:03','demo_user_3',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `subscribers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team`
--

DROP TABLE IF EXISTS `team`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team`
--

LOCK TABLES `team` WRITE;
/*!40000 ALTER TABLE `team` DISABLE KEYS */;
INSERT INTO `team` VALUES (1,4,1,120.9842195,14.5995124,'2026-11-29 14:49:39','2026-11-29 14:49:39','2026-11-29 14:49:39');
/*!40000 ALTER TABLE `team` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_composition`
--

DROP TABLE IF EXISTS `team_composition`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_composition`
--

LOCK TABLES `team_composition` WRITE;
/*!40000 ALTER TABLE `team_composition` DISABLE KEYS */;
INSERT INTO `team_composition` VALUES (1,4,'leader',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `team_composition` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_compositions`
--

DROP TABLE IF EXISTS `team_compositions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_compositions`
--

LOCK TABLES `team_compositions` WRITE;
/*!40000 ALTER TABLE `team_compositions` DISABLE KEYS */;
INSERT INTO `team_compositions` VALUES (1,2,'team_leader',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `team_compositions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_members`
--

DROP TABLE IF EXISTS `team_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_members`
--

LOCK TABLES `team_members` WRITE;
/*!40000 ALTER TABLE `team_members` DISABLE KEYS */;
INSERT INTO `team_members` VALUES (1,1,1,'team_member',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL),(2,1,2,'team_leader',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `team_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_rosters`
--

DROP TABLE IF EXISTS `team_rosters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_rosters`
--

LOCK TABLES `team_rosters` WRITE;
/*!40000 ALTER TABLE `team_rosters` DISABLE KEYS */;
INSERT INTO `team_rosters` VALUES (1,'2026-11-29',1,2,'team_leader',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `team_rosters` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `teams`
--

DROP TABLE IF EXISTS `teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teams`
--

LOCK TABLES `teams` WRITE;
/*!40000 ALTER TABLE `teams` DISABLE KEYS */;
INSERT INTO `teams` VALUES (1,1,'Demo Field Team','Fictional demo team','team_demo','$2y$10$xk91hpsTqE.vYAR/W0EoouQHV3KTy1RvnJ2z8WgZ6IDtlMG3dgjCC',120.9842195,14.5995124,1,1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `teams` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `technician_locations`
--

DROP TABLE IF EXISTS `technician_locations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `technician_locations`
--

LOCK TABLES `technician_locations` WRITE;
/*!40000 ALTER TABLE `technician_locations` DISABLE KEYS */;
INSERT INTO `technician_locations` VALUES (1,NULL,1,'member',14.5995124,120.9842195,1,'2026-11-29 14:49:39');
/*!40000 ALTER TABLE `technician_locations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `technicians`
--

DROP TABLE IF EXISTS `technicians`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `technicians`
--

LOCK TABLES `technicians` WRITE;
/*!40000 ALTER TABLE `technicians` DISABLE KEYS */;
INSERT INTO `technicians` VALUES (1,1,'14.5995124,120.9842195','member',1,'2026-11-29',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `technicians` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ticket_images`
--

DROP TABLE IF EXISTS `ticket_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ticket_images` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` int unsigned NOT NULL,
  `image_data` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `mime_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'image/jpeg',
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ticket_images_ticket` (`ticket_id`),
  CONSTRAINT `fk_ticket_images_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ticket_images`
--

LOCK TABLES `ticket_images` WRITE;
/*!40000 ALTER TABLE `ticket_images` DISABLE KEYS */;
/*!40000 ALTER TABLE `ticket_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ticket_plant_links`
--

DROP TABLE IF EXISTS `ticket_plant_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ticket_plant_links` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` int unsigned NOT NULL,
  `entity_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` int unsigned NOT NULL,
  `role` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'affected',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_by` int unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ticket_plant` (`ticket_id`,`entity_type`,`entity_id`),
  KEY `idx_ticket_plant_entity` (`entity_type`,`entity_id`),
  KEY `idx_ticket_plant_deleted` (`deleted_at`),
  CONSTRAINT `fk_ticket_plant_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ticket_plant_links`
--

LOCK TABLES `ticket_plant_links` WRITE;
/*!40000 ALTER TABLE `ticket_plant_links` DISABLE KEYS */;
/*!40000 ALTER TABLE `ticket_plant_links` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ticket_qos_images`
--

DROP TABLE IF EXISTS `ticket_qos_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ticket_qos_images` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` int unsigned NOT NULL,
  `image_data` mediumblob NOT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'image/jpeg',
  `created_by` int unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ticket` (`ticket_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ticket_qos_images`
--

LOCK TABLES `ticket_qos_images` WRITE;
/*!40000 ALTER TABLE `ticket_qos_images` DISABLE KEYS */;
/*!40000 ALTER TABLE `ticket_qos_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ticket_subscribers`
--

DROP TABLE IF EXISTS `ticket_subscribers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ticket_subscribers`
--

LOCK TABLES `ticket_subscribers` WRITE;
/*!40000 ALTER TABLE `ticket_subscribers` DISABLE KEYS */;
INSERT INTO `ticket_subscribers` VALUES (1,1,1,'online','2026-11-29 14:49:39','2026-11-29 14:49:39',1,'Fictional demo link','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL);
/*!40000 ALTER TABLE `ticket_subscribers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tickets`
--

DROP TABLE IF EXISTS `tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tickets` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `subscriber_id` int unsigned DEFAULT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `ticket_status` enum('on_going','delayed','rescheduled','cancelled','escalate','complete') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `priority` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `category` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'repair',
  `scheduled_at` datetime DEFAULT NULL,
  `contact_person` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_number` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `location_longitude` decimal(10,7) DEFAULT NULL,
  `location_latitude` decimal(10,7) DEFAULT NULL,
  `branch_id` int unsigned DEFAULT NULL,
  `plan_id` int unsigned DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `agent_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `assigned_to` int unsigned DEFAULT NULL,
  `team_id` int unsigned DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `technician_rating` tinyint unsigned DEFAULT NULL,
  `close_notes` text COLLATE utf8mb4_unicode_ci,
  `team_composition` json DEFAULT NULL,
  `complete_latitude` decimal(10,7) DEFAULT NULL,
  `complete_longitude` decimal(10,7) DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `closed_by` int unsigned DEFAULT NULL,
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
) ENGINE=InnoDB AUTO_INCREMENT=75 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tickets`
--

LOCK TABLES `tickets` WRITE;
/*!40000 ALTER TABLE `tickets` DISABLE KEYS */;
INSERT INTO `tickets` VALUES (1,1,'Demo connectivity check','Fictional demo ticket description','open','on_going','medium','network','repair','2026-11-30 09:00:00','Demo Subscriber One','000-000-0001','1 Demo Street, Demo City',120.9842195,14.5995124,1,1,'Fictional demo ticket','Staff Demo',2,1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL),(2,2,'Demo LOS follow-up','Fictional demo LOS ticket','open','on_going','high','network','repair','2026-12-01 09:00:00','Demo Subscriber Two','000-000-0002','2 Demo Street, Demo City',120.9853195,14.6006124,1,2,'Fictional demo ticket','Staff Demo',2,1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL);
/*!40000 ALTER TABLE `tickets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transaction_mode_information`
--

DROP TABLE IF EXISTS `transaction_mode_information`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transaction_mode_information` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `transaction_id` int unsigned NOT NULL,
  `payment_reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `provider` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cardholder_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tmi_transaction` (`transaction_id`),
  CONSTRAINT `fk_tmi_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transaction_mode_information`
--

LOCK TABLES `transaction_mode_information` WRITE;
/*!40000 ALTER TABLE `transaction_mode_information` DISABLE KEYS */;
INSERT INTO `transaction_mode_information` VALUES (1,1,'DEMO-REF-001','Demo Provider','Demo Cardholder');
/*!40000 ALTER TABLE `transaction_mode_information` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transaction_proof`
--

DROP TABLE IF EXISTS `transaction_proof`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transaction_proof` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `transaction_id` int unsigned NOT NULL,
  `image` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tp_transaction` (`transaction_id`),
  CONSTRAINT `fk_tp_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transaction_proof`
--

LOCK TABLES `transaction_proof` WRITE;
/*!40000 ALTER TABLE `transaction_proof` DISABLE KEYS */;
/*!40000 ALTER TABLE `transaction_proof` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transactions`
--

DROP TABLE IF EXISTS `transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transactions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `subscriber_id` int unsigned NOT NULL,
  `plan_id` int unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `date_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'paid' COMMENT 'paid, cancelled',
  `period_from` date DEFAULT NULL,
  `period_to` date DEFAULT NULL,
  `source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'office, technician',
  `created_by` json DEFAULT NULL COMMENT 'Team composition JSON when source=technician',
  `collector_id` int unsigned DEFAULT NULL,
  `deleted_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_mode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cash' COMMENT 'cash, ecash, card, other',
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_remitted` tinyint(1) NOT NULL DEFAULT '0',
  `or_number` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signature_data` longtext COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `idx_tx_subscriber` (`subscriber_id`),
  KEY `idx_tx_date` (`date_time`),
  KEY `idx_tx_status` (`status`),
  KEY `idx_tx_source` (`source`),
  KEY `idx_tx_remitted` (`is_remitted`),
  KEY `idx_tx_collector_date` (`date_time`,`source`),
  KEY `fk_tx_plan` (`plan_id`),
  KEY `fk_tx_deleted_by` (`deleted_by`),
  KEY `fk_tx_updated_by` (`updated_by`),
  KEY `idx_tx_collector` (`collector_id`),
  CONSTRAINT `fk_tx_collector` FOREIGN KEY (`collector_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tx_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tx_plan` FOREIGN KEY (`plan_id`) REFERENCES `internet_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tx_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`),
  CONSTRAINT `fk_tx_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transactions`
--

LOCK TABLES `transactions` WRITE;
/*!40000 ALTER TABLE `transactions` DISABLE KEYS */;
INSERT INTO `transactions` VALUES (1,1,1,599.00,'2026-11-01 09:00:00','paid','2026-11-01','2026-11-30','office',NULL,2,NULL,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,'cash','Fictional demo payment',1,'OR-DEMO-1001',NULL),(2,2,2,899.00,'2026-11-02 09:00:00','paid','2026-11-01','2026-11-30','office',NULL,2,NULL,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,'cash','Fictional demo payment',1,'OR-DEMO-1002',NULL),(3,3,3,1299.00,'2026-11-03 09:00:00','paid','2026-11-01','2026-11-30','office',NULL,2,NULL,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,'cash','Fictional demo payment',0,'OR-DEMO-1003',NULL);
/*!40000 ALTER TABLE `transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','$2y$10$xk91hpsTqE.vYAR/W0EoouQHV3KTy1RvnJ2z8WgZ6IDtlMG3dgjCC',NULL,'Administrator','admin@noxradius.local',NULL,'admin',1,'2026-11-29 11:34:19','2026-08-19 22:34:12','2026-11-29 14:49:39',NULL,NULL,NULL,NULL,NULL),(2,'staff_demo','$2y$10$xk91hpsTqE.vYAR/W0EoouQHV3KTy1RvnJ2z8WgZ6IDtlMG3dgjCC',NULL,'Staff Demo','staff.demo@example.test',1,'staff',1,NULL,'2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL),(3,'viewer_demo','$2y$10$xk91hpsTqE.vYAR/W0EoouQHV3KTy1RvnJ2z8WgZ6IDtlMG3dgjCC',NULL,'Viewer Demo','viewer.demo@example.test',1,'viewer',1,NULL,'2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL),(4,'leader_demo','$2y$10$xk91hpsTqE.vYAR/W0EoouQHV3KTy1RvnJ2z8WgZ6IDtlMG3dgjCC',NULL,'Field Leader Demo','leader.demo@example.test',1,'field_leader',1,NULL,'2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL),(5,'admin_demo','$2y$10$xk91hpsTqE.vYAR/W0EoouQHV3KTy1RvnJ2z8WgZ6IDtlMG3dgjCC',NULL,'Admin Demo','admin.demo@example.test',1,'admin',1,NULL,'2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vlans`
--

DROP TABLE IF EXISTS `vlans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vlans`
--

LOCK TABLES `vlans` WRITE;
/*!40000 ALTER TABLE `vlans` DISABLE KEYS */;
INSERT INTO `vlans` VALUES (1,100,'Demo Management','Fictional demo VLAN',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL),(2,200,'Demo Subscriber','Fictional demo VLAN',1,1,'2026-11-29 14:49:39','2026-11-29 14:49:39',NULL,NULL,NULL);
/*!40000 ALTER TABLE `vlans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `zones`
--

DROP TABLE IF EXISTS `zones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `zones`
--

LOCK TABLES `zones` WRITE;
/*!40000 ALTER TABLE `zones` DISABLE KEYS */;
INSERT INTO `zones` VALUES (1,'DEMO-ZONE-1','Fictional demo zone 1','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL),(2,'DEMO-ZONE-2','Fictional demo zone 2','2026-11-29 14:49:39','2026-11-29 14:49:39',1,1,NULL,NULL,NULL);
/*!40000 ALTER TABLE `zones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'noxradius'
--

--
-- Dumping routines for database 'noxradius'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-29 14:50:21
