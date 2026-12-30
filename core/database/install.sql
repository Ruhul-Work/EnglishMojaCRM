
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
DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `text` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_logs_user_id_foreign` (`user_id`),
  KEY `activity_logs_created_at_index` (`created_at`),
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `books`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `books` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `product_id` bigint unsigned DEFAULT NULL,
  `product_code` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `mrp` decimal(10,2) DEFAULT NULL,
  `stock` int DEFAULT NULL,
  `stock_status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `can_order` tinyint(1) DEFAULT NULL,
  `stock_checked_at` timestamp NULL DEFAULT NULL,
  `synced_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `books_code_unique` (`code`),
  UNIQUE KEY `books_product_id_unique` (`product_id`),
  KEY `books_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `books` WRITE;
/*!40000 ALTER TABLE `books` DISABLE KEYS */;
/*!40000 ALTER TABLE `books` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `broadcast_recipients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `broadcast_recipients` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `broadcast_id` bigint unsigned NOT NULL,
  `partner_id` bigint unsigned NOT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `sent_by` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `broadcast_recipients_broadcast_id_partner_id_unique` (`broadcast_id`,`partner_id`),
  KEY `broadcast_recipients_partner_id_foreign` (`partner_id`),
  KEY `broadcast_recipients_sent_by_foreign` (`sent_by`),
  CONSTRAINT `broadcast_recipients_broadcast_id_foreign` FOREIGN KEY (`broadcast_id`) REFERENCES `broadcasts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `broadcast_recipients_partner_id_foreign` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`) ON DELETE CASCADE,
  CONSTRAINT `broadcast_recipients_sent_by_foreign` FOREIGN KEY (`sent_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `broadcast_recipients` WRITE;
/*!40000 ALTER TABLE `broadcast_recipients` DISABLE KEYS */;
/*!40000 ALTER TABLE `broadcast_recipients` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `broadcasts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `broadcasts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `classes` json DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `broadcasts_user_id_foreign` (`user_id`),
  CONSTRAINT `broadcasts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `broadcasts` WRITE;
/*!40000 ALTER TABLE `broadcasts` DISABLE KEYS */;
/*!40000 ALTER TABLE `broadcasts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `calls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `calls` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `partner_id` bigint unsigned NOT NULL,
  `channel` enum('phone','whatsapp','sms','email') COLLATE utf8mb4_unicode_ci NOT NULL,
  `direction` enum('in','out') COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `follow_up_on` date DEFAULT NULL,
  `follow_up_done` tinyint(1) NOT NULL DEFAULT '0',
  `follow_up_done_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `calls_partner_id_foreign` (`partner_id`),
  KEY `calls_user_id_foreign` (`user_id`),
  KEY `calls_follow_up_done_follow_up_on_index` (`follow_up_done`,`follow_up_on`),
  KEY `calls_created_at_index` (`created_at`),
  CONSTRAINT `calls_partner_id_foreign` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`) ON DELETE CASCADE,
  CONSTRAINT `calls_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `calls` WRITE;
/*!40000 ALTER TABLE `calls` DISABLE KEYS */;
/*!40000 ALTER TABLE `calls` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `class_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `class_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `class_categories_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `class_categories` WRITE;
/*!40000 ALTER TABLE `class_categories` DISABLE KEYS */;
INSERT INTO `class_categories` VALUES (1,'ক্লাস ৬-৭',1,'2026-12-14 10:15:40','2026-12-14 10:15:40');
INSERT INTO `class_categories` VALUES (2,'ক্লাস ৮-৯',2,'2026-12-14 10:15:40','2026-12-14 10:15:40');
INSERT INTO `class_categories` VALUES (3,'ক্লাস ৯-১০',3,'2026-12-14 10:15:40','2026-12-14 10:15:40');
INSERT INTO `class_categories` VALUES (4,'HSC/অ্যাডমিশন',4,'2026-12-14 10:15:40','2026-12-14 10:15:40');
/*!40000 ALTER TABLE `class_categories` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `complaint_updates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `complaint_updates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `complaint_id` bigint unsigned NOT NULL,
  `note` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `channel` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `order_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `complaint_updates_complaint_id_foreign` (`complaint_id`),
  KEY `complaint_updates_order_id_foreign` (`order_id`),
  KEY `complaint_updates_user_id_foreign` (`user_id`),
  CONSTRAINT `complaint_updates_complaint_id_foreign` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `complaint_updates_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `complaint_updates_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `complaint_updates` WRITE;
/*!40000 ALTER TABLE `complaint_updates` DISABLE KEYS */;
/*!40000 ALTER TABLE `complaint_updates` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `complaints`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `complaints` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `partner_id` bigint unsigned NOT NULL,
  `order_id` bigint unsigned DEFAULT NULL,
  `subject` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `detail` text COLLATE utf8mb4_unicode_ci,
  `priority` enum('high','medium','low') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `status` enum('open','progress','resolved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `resolution` text COLLATE utf8mb4_unicode_ci,
  `user_id` bigint unsigned DEFAULT NULL,
  `resolved_by` bigint unsigned DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `complaints_partner_id_foreign` (`partner_id`),
  KEY `complaints_order_id_foreign` (`order_id`),
  KEY `complaints_user_id_foreign` (`user_id`),
  KEY `complaints_resolved_by_foreign` (`resolved_by`),
  KEY `complaints_status_index` (`status`),
  CONSTRAINT `complaints_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `complaints_partner_id_foreign` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`) ON DELETE CASCADE,
  CONSTRAINT `complaints_resolved_by_foreign` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `complaints_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `complaints` WRITE;
/*!40000 ALTER TABLE `complaints` DISABLE KEYS */;
/*!40000 ALTER TABLE `complaints` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `courtesy_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `courtesy_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `courtesy_shipment_id` bigint unsigned NOT NULL,
  `book_id` bigint unsigned NOT NULL,
  `qty` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `courtesy_items_courtesy_shipment_id_foreign` (`courtesy_shipment_id`),
  KEY `courtesy_items_book_id_foreign` (`book_id`),
  CONSTRAINT `courtesy_items_book_id_foreign` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `courtesy_items_courtesy_shipment_id_foreign` FOREIGN KEY (`courtesy_shipment_id`) REFERENCES `courtesy_shipments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `courtesy_items` WRITE;
/*!40000 ALTER TABLE `courtesy_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `courtesy_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `courtesy_shipments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `courtesy_shipments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `partner_id` bigint unsigned NOT NULL,
  `sent_on` date NOT NULL,
  `status` enum('preparing','sent','delivered') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'preparing',
  `stock_state` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `tracking_no` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `district_id` bigint unsigned DEFAULT NULL,
  `upazila_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `courtesy_shipments_partner_id_foreign` (`partner_id`),
  KEY `courtesy_shipments_district_id_foreign` (`district_id`),
  KEY `courtesy_shipments_user_id_foreign` (`user_id`),
  KEY `courtesy_shipments_status_index` (`status`),
  KEY `courtesy_shipments_stock_state_index` (`stock_state`),
  KEY `courtesy_shipments_upazila_id_foreign` (`upazila_id`),
  CONSTRAINT `courtesy_shipments_district_id_foreign` FOREIGN KEY (`district_id`) REFERENCES `districts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `courtesy_shipments_partner_id_foreign` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`) ON DELETE CASCADE,
  CONSTRAINT `courtesy_shipments_upazila_id_foreign` FOREIGN KEY (`upazila_id`) REFERENCES `upazilas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `courtesy_shipments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `courtesy_shipments` WRITE;
/*!40000 ALTER TABLE `courtesy_shipments` DISABLE KEYS */;
/*!40000 ALTER TABLE `courtesy_shipments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `districts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `districts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `division_id` bigint unsigned NOT NULL,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `districts_division_id_name_unique` (`division_id`,`name`),
  CONSTRAINT `districts_division_id_foreign` FOREIGN KEY (`division_id`) REFERENCES `divisions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=65 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `districts` WRITE;
/*!40000 ALTER TABLE `districts` DISABLE KEYS */;
INSERT INTO `districts` VALUES (1,1,'ঢাকা',1);
INSERT INTO `districts` VALUES (2,1,'গাজীপুর',2);
INSERT INTO `districts` VALUES (3,1,'নারায়ণগঞ্জ',3);
INSERT INTO `districts` VALUES (4,1,'নরসিংদী',4);
INSERT INTO `districts` VALUES (5,1,'মানিকগঞ্জ',5);
INSERT INTO `districts` VALUES (6,1,'মুন্সিগঞ্জ',6);
INSERT INTO `districts` VALUES (7,1,'রাজবাড়ী',7);
INSERT INTO `districts` VALUES (8,1,'শরীয়তপুর',8);
INSERT INTO `districts` VALUES (9,1,'টাঙ্গাইল',9);
INSERT INTO `districts` VALUES (10,1,'কিশোরগঞ্জ',10);
INSERT INTO `districts` VALUES (11,1,'ফরিদপুর',11);
INSERT INTO `districts` VALUES (12,1,'মাদারীপুর',12);
INSERT INTO `districts` VALUES (13,1,'গোপালগঞ্জ',13);
INSERT INTO `districts` VALUES (14,2,'চট্টগ্রাম',1);
INSERT INTO `districts` VALUES (15,2,'কক্সবাজার',2);
INSERT INTO `districts` VALUES (16,2,'বান্দরবান',3);
INSERT INTO `districts` VALUES (17,2,'রাঙ্গামাটি',4);
INSERT INTO `districts` VALUES (18,2,'খাগড়াছড়ি',5);
INSERT INTO `districts` VALUES (19,2,'ফেনী',6);
INSERT INTO `districts` VALUES (20,2,'নোয়াখালী',7);
INSERT INTO `districts` VALUES (21,2,'লক্ষ্মীপুর',8);
INSERT INTO `districts` VALUES (22,2,'কুমিল্লা',9);
INSERT INTO `districts` VALUES (23,2,'চাঁদপুর',10);
INSERT INTO `districts` VALUES (24,2,'ব্রাহ্মণবাড়িয়া',11);
INSERT INTO `districts` VALUES (25,3,'রাজশাহী',1);
INSERT INTO `districts` VALUES (26,3,'চাঁপাইনবাবগঞ্জ',2);
INSERT INTO `districts` VALUES (27,3,'নাটোর',3);
INSERT INTO `districts` VALUES (28,3,'নওগাঁ',4);
INSERT INTO `districts` VALUES (29,3,'পাবনা',5);
INSERT INTO `districts` VALUES (30,3,'বগুড়া',6);
INSERT INTO `districts` VALUES (31,3,'সিরাজগঞ্জ',7);
INSERT INTO `districts` VALUES (32,3,'জয়পুরহাট',8);
INSERT INTO `districts` VALUES (33,4,'খুলনা',1);
INSERT INTO `districts` VALUES (34,4,'বাগেরহাট',2);
INSERT INTO `districts` VALUES (35,4,'সাতক্ষীরা',3);
INSERT INTO `districts` VALUES (36,4,'যশোর',4);
INSERT INTO `districts` VALUES (37,4,'ঝিনাইদহ',5);
INSERT INTO `districts` VALUES (38,4,'মাগুরা',6);
INSERT INTO `districts` VALUES (39,4,'নড়াইল',7);
INSERT INTO `districts` VALUES (40,4,'কুষ্টিয়া',8);
INSERT INTO `districts` VALUES (41,4,'চুয়াডাঙ্গা',9);
INSERT INTO `districts` VALUES (42,4,'মেহেরপুর',10);
INSERT INTO `districts` VALUES (43,5,'বরিশাল',1);
INSERT INTO `districts` VALUES (44,5,'পটুয়াখালী',2);
INSERT INTO `districts` VALUES (45,5,'ভোলা',3);
INSERT INTO `districts` VALUES (46,5,'পিরোজপুর',4);
INSERT INTO `districts` VALUES (47,5,'বরগুনা',5);
INSERT INTO `districts` VALUES (48,5,'ঝালকাঠি',6);
INSERT INTO `districts` VALUES (49,6,'সিলেট',1);
INSERT INTO `districts` VALUES (50,6,'মৌলভীবাজার',2);
INSERT INTO `districts` VALUES (51,6,'হবিগঞ্জ',3);
INSERT INTO `districts` VALUES (52,6,'সুনামগঞ্জ',4);
INSERT INTO `districts` VALUES (53,7,'রংপুর',1);
INSERT INTO `districts` VALUES (54,7,'দিনাজপুর',2);
INSERT INTO `districts` VALUES (55,7,'কুড়িগ্রাম',3);
INSERT INTO `districts` VALUES (56,7,'গাইবান্ধা',4);
INSERT INTO `districts` VALUES (57,7,'নীলফামারী',5);
INSERT INTO `districts` VALUES (58,7,'পঞ্চগড়',6);
INSERT INTO `districts` VALUES (59,7,'ঠাকুরগাঁও',7);
INSERT INTO `districts` VALUES (60,7,'লালমনিরহাট',8);
INSERT INTO `districts` VALUES (61,8,'ময়মনসিংহ',1);
INSERT INTO `districts` VALUES (62,8,'জামালপুর',2);
INSERT INTO `districts` VALUES (63,8,'নেত্রকোণা',3);
INSERT INTO `districts` VALUES (64,8,'শেরপুর',4);
/*!40000 ALTER TABLE `districts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `divisions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `divisions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `divisions_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `divisions` WRITE;
/*!40000 ALTER TABLE `divisions` DISABLE KEYS */;
INSERT INTO `divisions` VALUES (1,'ঢাকা',1);
INSERT INTO `divisions` VALUES (2,'চট্টগ্রাম',2);
INSERT INTO `divisions` VALUES (3,'রাজশাহী',3);
INSERT INTO `divisions` VALUES (4,'খুলনা',4);
INSERT INTO `divisions` VALUES (5,'বরিশাল',5);
INSERT INTO `divisions` VALUES (6,'সিলেট',6);
INSERT INTO `divisions` VALUES (7,'রংপুর',7);
INSERT INTO `divisions` VALUES (8,'ময়মনসিংহ',8);
/*!40000 ALTER TABLE `divisions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `intake_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `intake_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `intake_id` bigint unsigned NOT NULL,
  `book_id` bigint unsigned NOT NULL,
  `qty` int unsigned NOT NULL,
  `courtesy_qty` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `intake_items_intake_id_foreign` (`intake_id`),
  KEY `intake_items_book_id_foreign` (`book_id`),
  CONSTRAINT `intake_items_book_id_foreign` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `intake_items_intake_id_foreign` FOREIGN KEY (`intake_id`) REFERENCES `intakes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `intake_items` WRITE;
/*!40000 ALTER TABLE `intake_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `intake_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `intakes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `intakes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `partner_id` bigint unsigned NOT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `status` enum('waiting','placed','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'waiting',
  `order_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `processed_by` bigint unsigned DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `intakes_partner_id_foreign` (`partner_id`),
  KEY `intakes_user_id_foreign` (`user_id`),
  KEY `intakes_processed_by_foreign` (`processed_by`),
  KEY `intakes_status_index` (`status`),
  KEY `intakes_order_id_foreign` (`order_id`),
  CONSTRAINT `intakes_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `intakes_partner_id_foreign` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`) ON DELETE CASCADE,
  CONSTRAINT `intakes_processed_by_foreign` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `intakes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `intakes` WRITE;
/*!40000 ALTER TABLE `intakes` DISABLE KEYS */;
/*!40000 ALTER TABLE `intakes` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1);
INSERT INTO `migrations` VALUES (2,'0001_01_01_000001_create_cache_table',1);
INSERT INTO `migrations` VALUES (3,'0001_01_01_000002_create_jobs_table',1);
INSERT INTO `migrations` VALUES (4,'2026_12_02_000001_create_catalog_tables',1);
INSERT INTO `migrations` VALUES (5,'2026_12_02_000002_create_partners_tables',1);
INSERT INTO `migrations` VALUES (6,'2026_12_02_000003_create_calls_table',1);
INSERT INTO `migrations` VALUES (7,'2026_12_02_000004_create_order_tables',1);
INSERT INTO `migrations` VALUES (8,'2026_12_02_000005_create_engagement_tables',1);
INSERT INTO `migrations` VALUES (9,'2026_12_06_000001_create_stock_sync_tables',1);
INSERT INTO `migrations` VALUES (10,'2026_12_07_000001_add_username_to_users',1);
INSERT INTO `migrations` VALUES (11,'2026_12_09_000001_split_courtesy_copies_on_order_items',1);
INSERT INTO `migrations` VALUES (12,'2026_12_09_000002_add_courtesy_qty_to_intake_items',1);
INSERT INTO `migrations` VALUES (13,'2026_12_09_000003_add_order_edit_and_return',1);
INSERT INTO `migrations` VALUES (14,'2026_12_09_000004_create_complaint_updates',1);
INSERT INTO `migrations` VALUES (15,'2026_12_09_000005_create_class_categories',1);
INSERT INTO `migrations` VALUES (16,'2026_12_14_000001_create_upazilas',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `book_id` bigint unsigned NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `qty` int unsigned NOT NULL,
  `courtesy_qty` int unsigned NOT NULL DEFAULT '0',
  `line_total` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `order_items_book_id_foreign` (`book_id`),
  CONSTRAINT `order_items_book_id_foreign` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `order_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `method` enum('bkash','nagad','rocket','bank','cash') COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `paid_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_payments_order_id_foreign` (`order_id`),
  KEY `order_payments_user_id_foreign` (`user_id`),
  CONSTRAINT `order_payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_payments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `order_payments` WRITE;
/*!40000 ALTER TABLE `order_payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_payments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `order_revisions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_revisions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `summary` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `old_total` decimal(12,2) NOT NULL,
  `new_total` decimal(12,2) NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_revisions_order_id_foreign` (`order_id`),
  KEY `order_revisions_user_id_foreign` (`user_id`),
  CONSTRAINT `order_revisions_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_revisions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `order_revisions` WRITE;
/*!40000 ALTER TABLE `order_revisions` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_revisions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `order_status_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_status_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_status_histories_order_id_foreign` (`order_id`),
  KEY `order_status_histories_user_id_foreign` (`user_id`),
  CONSTRAINT `order_status_histories_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_status_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `order_status_histories` WRITE;
/*!40000 ALTER TABLE `order_status_histories` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_status_histories` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_no` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `partner_id` bigint unsigned NOT NULL,
  `intake_id` bigint unsigned DEFAULT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `complaint_id` bigint unsigned DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `district_id` bigint unsigned NOT NULL,
  `upazila_id` bigint unsigned DEFAULT NULL,
  `payment_method` enum('bkash','nagad','rocket','bank','cash') COLLATE utf8mb4_unicode_ci NOT NULL,
  `delivery_type` enum('normal','consignment') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `revision` smallint unsigned NOT NULL DEFAULT '0',
  `stock_state` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `free_value` decimal(12,2) NOT NULL DEFAULT '0.00',
  `extra_discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `note` text COLLATE utf8mb4_unicode_ci,
  `courier` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tracking_no` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_order_no_unique` (`order_no`),
  KEY `orders_partner_id_foreign` (`partner_id`),
  KEY `orders_intake_id_foreign` (`intake_id`),
  KEY `orders_district_id_foreign` (`district_id`),
  KEY `orders_user_id_foreign` (`user_id`),
  KEY `orders_created_at_index` (`created_at`),
  KEY `orders_status_index` (`status`),
  KEY `orders_stock_state_index` (`stock_state`),
  KEY `orders_parent_id_foreign` (`parent_id`),
  KEY `orders_complaint_id_foreign` (`complaint_id`),
  KEY `orders_upazila_id_foreign` (`upazila_id`),
  CONSTRAINT `orders_complaint_id_foreign` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_district_id_foreign` FOREIGN KEY (`district_id`) REFERENCES `districts` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `orders_intake_id_foreign` FOREIGN KEY (`intake_id`) REFERENCES `intakes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_partner_id_foreign` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `orders_upazila_id_foreign` FOREIGN KEY (`upazila_id`) REFERENCES `upazilas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `partner_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `partner_documents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `partner_id` bigint unsigned NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size` bigint unsigned NOT NULL DEFAULT '0',
  `uploaded_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `partner_documents_partner_id_foreign` (`partner_id`),
  KEY `partner_documents_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `partner_documents_partner_id_foreign` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`) ON DELETE CASCADE,
  CONSTRAINT `partner_documents_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `partner_documents` WRITE;
/*!40000 ALTER TABLE `partner_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `partner_documents` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `partners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `partners` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kind` enum('teacher','library') COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `institution` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `class_level` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `students` int unsigned NOT NULL DEFAULT '0',
  `district_id` bigint unsigned NOT NULL,
  `upazila_id` bigint unsigned DEFAULT NULL,
  `address` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `source` enum('manual','call') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `added_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `partners_phone_unique` (`phone`),
  KEY `partners_district_id_foreign` (`district_id`),
  KEY `partners_added_by_foreign` (`added_by`),
  KEY `partners_kind_index` (`kind`),
  KEY `partners_class_level_index` (`class_level`),
  KEY `partners_upazila_id_foreign` (`upazila_id`),
  CONSTRAINT `partners_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `partners_district_id_foreign` FOREIGN KEY (`district_id`) REFERENCES `districts` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `partners_upazila_id_foreign` FOREIGN KEY (`upazila_id`) REFERENCES `upazilas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `partners` WRITE;
/*!40000 ALTER TABLE `partners` DISABLE KEYS */;
/*!40000 ALTER TABLE `partners` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `permission_role`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permission_role` (
  `role_id` bigint unsigned NOT NULL,
  `permission_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `permission_role_permission_id_foreign` (`permission_id`),
  CONSTRAINT `permission_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `permission_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `permission_role` WRITE;
/*!40000 ALTER TABLE `permission_role` DISABLE KEYS */;
INSERT INTO `permission_role` VALUES (2,1);
INSERT INTO `permission_role` VALUES (2,2);
INSERT INTO `permission_role` VALUES (2,3);
INSERT INTO `permission_role` VALUES (2,4);
INSERT INTO `permission_role` VALUES (2,5);
INSERT INTO `permission_role` VALUES (2,7);
/*!40000 ALTER TABLE `permission_role` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `group` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'calls.manage','কল লগ দেখা ও লেখা','যোগাযোগ',1,'2026-12-14 10:15:41','2026-12-14 10:15:41');
INSERT INTO `permissions` VALUES (2,'whatsapp.send','শিক্ষকদের WhatsApp বার্তা পাঠানো','যোগাযোগ',2,'2026-12-14 10:15:41','2026-12-14 10:15:41');
INSERT INTO `permissions` VALUES (3,'complaints.manage','অভিযোগ যুক্ত ও সমাধান করা','যোগাযোগ',3,'2026-12-14 10:15:41','2026-12-14 10:15:41');
INSERT INTO `permissions` VALUES (4,'partners.create','নতুন শিক্ষক ও লাইব্রেরি যুক্ত করা','পার্টনার',4,'2026-12-14 10:15:41','2026-12-14 10:15:41');
INSERT INTO `permissions` VALUES (5,'partners.update','পার্টনারের তথ্য সম্পাদনা','পার্টনার',5,'2026-12-14 10:15:41','2026-12-14 10:15:41');
INSERT INTO `permissions` VALUES (6,'courtesy.manage','সৌজন্য কপি পাঠানো ও অবস্থা পরিবর্তন','পার্টনার',6,'2026-12-14 10:15:41','2026-12-14 10:15:41');
INSERT INTO `permissions` VALUES (7,'intake.create','অর্ডার রিসিভ করে অ্যাডমিনকে পাঠানো','অর্ডার',7,'2026-12-14 10:15:41','2026-12-14 10:15:41');
INSERT INTO `permissions` VALUES (8,'intake.process','অর্ডার রিসিভ যাচাই, প্লেস বা বাতিল','অর্ডার',8,'2026-12-14 10:15:41','2026-12-14 10:15:41');
INSERT INTO `permissions` VALUES (9,'orders.view','অর্ডার তালিকা, দাম, বকেয়া ও ইনভয়েস দেখা','অর্ডার',9,'2026-12-14 10:15:41','2026-12-14 10:15:41');
INSERT INTO `permissions` VALUES (10,'orders.create','নতুন অর্ডার তৈরি (দর, ফ্রি কপি, ছাড়)','অর্ডার',10,'2026-12-14 10:15:41','2026-12-14 10:15:41');
INSERT INTO `permissions` VALUES (11,'orders.update','অর্ডারের অবস্থা, পেমেন্ট ও কুরিয়ার আপডেট','অর্ডার',11,'2026-12-14 10:15:41','2026-12-14 10:15:41');
INSERT INTO `permissions` VALUES (12,'reports.view','সব রিপোর্ট — সেল, বই, বকেয়া, সৌজন্য, এলাকা, টপ পার্টনার, স্টাফ','রিপোর্ট',12,'2026-12-14 10:15:41','2026-12-14 10:15:41');
INSERT INTO `permissions` VALUES (13,'books.manage','বইয়ের তালিকা ও দাম পরিবর্তন','সেটিংস',13,'2026-12-14 10:15:41','2026-12-14 10:15:41');
INSERT INTO `permissions` VALUES (14,'stock.sync','ওয়েবসাইট থেকে বই ও স্টক সিঙ্ক (ম্যানুয়াল বাটন)','সেটিংস',14,'2026-12-14 10:15:41','2026-12-14 10:15:41');
INSERT INTO `permissions` VALUES (15,'staff.manage','স্টাফ যুক্ত, রোল দেওয়া ও নিষ্ক্রিয় করা','সেটিংস',15,'2026-12-14 10:15:41','2026-12-14 10:15:41');
INSERT INTO `permissions` VALUES (16,'roles.manage','রোল তৈরি ও পারমিশন ঠিক করা','সেটিংস',16,'2026-12-14 10:15:41','2026-12-14 10:15:41');
INSERT INTO `permissions` VALUES (17,'activity.view','অ্যাক্টিভিটি লগ দেখা','সেটিংস',17,'2026-12-14 10:15:41','2026-12-14 10:15:41');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'green',
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'সুপার অ্যাডমিন','admin','সব কিছু দেখতে ও করতে পারেন — অর্ডার, দর, রিপোর্ট, স্টাফ ও রোল।','dark',1,'2026-12-14 10:15:41','2026-12-14 10:15:41');
INSERT INTO `roles` VALUES (2,'কমিউনিকেশন','communication','শিক্ষক ও লাইব্রেরির সাথে যোগাযোগ। দাম, বিক্রি ও রিপোর্ট দেখতে পান না।','green',1,'2026-12-14 10:15:41','2026-12-14 10:15:41');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `stock_operations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_operations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `operation_id` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kind` enum('deduct','restore') COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deduction_operation_id` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_id` bigint unsigned NOT NULL,
  `items` json DEFAULT NULL,
  `status` enum('done','failed','skipped') COLLATE utf8mb4_unicode_ci NOT NULL,
  `http_status` smallint unsigned DEFAULT NULL,
  `error_code` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `request_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `response` json DEFAULT NULL,
  `attempts` smallint unsigned NOT NULL DEFAULT '1',
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stock_operations_operation_id_unique` (`operation_id`),
  KEY `stock_operations_user_id_foreign` (`user_id`),
  KEY `stock_operations_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `stock_operations_created_at_index` (`created_at`),
  KEY `stock_operations_status_index` (`status`),
  CONSTRAINT `stock_operations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `stock_operations` WRITE;
/*!40000 ALTER TABLE `stock_operations` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_operations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `upazilas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `upazilas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `district_id` bigint unsigned NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `upazilas_district_id_name_unique` (`district_id`,`name`),
  CONSTRAINT `upazilas_district_id_foreign` FOREIGN KEY (`district_id`) REFERENCES `districts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=602 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `upazilas` WRITE;
/*!40000 ALTER TABLE `upazilas` DISABLE KEYS */;
INSERT INTO `upazilas` VALUES (1,1,'আদাবর',1);
INSERT INTO `upazilas` VALUES (2,1,'উত্তরখান',2);
INSERT INTO `upazilas` VALUES (3,1,'উত্তরা পশ্চিম',3);
INSERT INTO `upazilas` VALUES (4,1,'উত্তরা পূর্ব',4);
INSERT INTO `upazilas` VALUES (5,1,'ওয়ারী',5);
INSERT INTO `upazilas` VALUES (6,1,'কদমতলী',6);
INSERT INTO `upazilas` VALUES (7,1,'কলাবাগান',7);
INSERT INTO `upazilas` VALUES (8,1,'কাফরুল',8);
INSERT INTO `upazilas` VALUES (9,1,'কামরাঙ্গীরচর',9);
INSERT INTO `upazilas` VALUES (10,1,'কেরাণীগঞ্জ',10);
INSERT INTO `upazilas` VALUES (11,1,'কোতোয়ালী',11);
INSERT INTO `upazilas` VALUES (12,1,'ক্যান্টনমেন্ট',12);
INSERT INTO `upazilas` VALUES (13,1,'খিলক্ষেত',13);
INSERT INTO `upazilas` VALUES (14,1,'খিলগাঁও',14);
INSERT INTO `upazilas` VALUES (15,1,'গুলশান',15);
INSERT INTO `upazilas` VALUES (16,1,'গেন্ডারিয়া',16);
INSERT INTO `upazilas` VALUES (17,1,'চকবাজার',17);
INSERT INTO `upazilas` VALUES (18,1,'ডেমরা',18);
INSERT INTO `upazilas` VALUES (19,1,'তুরাগ',19);
INSERT INTO `upazilas` VALUES (20,1,'তেজগাঁও',20);
INSERT INTO `upazilas` VALUES (21,1,'তেজগাঁও শিল্পাঞ্চল',21);
INSERT INTO `upazilas` VALUES (22,1,'দক্ষিণখান',22);
INSERT INTO `upazilas` VALUES (23,1,'দারুস সালাম',23);
INSERT INTO `upazilas` VALUES (24,1,'দোহার',24);
INSERT INTO `upazilas` VALUES (25,1,'ধানমন্ডি',25);
INSERT INTO `upazilas` VALUES (26,1,'ধামরাই',26);
INSERT INTO `upazilas` VALUES (27,1,'নবাবগঞ্জ',27);
INSERT INTO `upazilas` VALUES (28,1,'নিউমার্কেট',28);
INSERT INTO `upazilas` VALUES (29,1,'পল্টন',29);
INSERT INTO `upazilas` VALUES (30,1,'পল্লবী',30);
INSERT INTO `upazilas` VALUES (31,1,'বংশাল',31);
INSERT INTO `upazilas` VALUES (32,1,'বনানী',32);
INSERT INTO `upazilas` VALUES (33,1,'বাড্ডা',33);
INSERT INTO `upazilas` VALUES (34,1,'বিমানবন্দর',34);
INSERT INTO `upazilas` VALUES (35,1,'ভাটারা',35);
INSERT INTO `upazilas` VALUES (36,1,'ভাসানটেক',36);
INSERT INTO `upazilas` VALUES (37,1,'মতিঝিল',37);
INSERT INTO `upazilas` VALUES (38,1,'মিরপুর',38);
INSERT INTO `upazilas` VALUES (39,1,'মুগদা',39);
INSERT INTO `upazilas` VALUES (40,1,'মোহাম্মদপুর',40);
INSERT INTO `upazilas` VALUES (41,1,'যাত্রাবাড়ী',41);
INSERT INTO `upazilas` VALUES (42,1,'রমনা',42);
INSERT INTO `upazilas` VALUES (43,1,'রামপুরা',43);
INSERT INTO `upazilas` VALUES (44,1,'রূপনগর',44);
INSERT INTO `upazilas` VALUES (45,1,'লালবাগ',45);
INSERT INTO `upazilas` VALUES (46,1,'শাহ আলী',46);
INSERT INTO `upazilas` VALUES (47,1,'শাহজাহানপুর',47);
INSERT INTO `upazilas` VALUES (48,1,'শাহবাগ',48);
INSERT INTO `upazilas` VALUES (49,1,'শেরেবাংলা নগর',49);
INSERT INTO `upazilas` VALUES (50,1,'শ্যামপুর',50);
INSERT INTO `upazilas` VALUES (51,1,'সবুজবাগ',51);
INSERT INTO `upazilas` VALUES (52,1,'সাভার',52);
INSERT INTO `upazilas` VALUES (53,1,'সূত্রাপুর',53);
INSERT INTO `upazilas` VALUES (54,1,'হাজারীবাগ',54);
INSERT INTO `upazilas` VALUES (55,1,'হাতিরঝিল',55);
INSERT INTO `upazilas` VALUES (56,2,'কাপাসিয়া',1);
INSERT INTO `upazilas` VALUES (57,2,'কালিয়াকৈর',2);
INSERT INTO `upazilas` VALUES (58,2,'কালীগঞ্জ',3);
INSERT INTO `upazilas` VALUES (59,2,'কাশিমপুর',4);
INSERT INTO `upazilas` VALUES (60,2,'কোনাবাড়ী',5);
INSERT INTO `upazilas` VALUES (61,2,'গাছা',6);
INSERT INTO `upazilas` VALUES (62,2,'গাজীপুর সদর',7);
INSERT INTO `upazilas` VALUES (63,2,'টঙ্গী পশ্চিম',8);
INSERT INTO `upazilas` VALUES (64,2,'টঙ্গী পূর্ব',9);
INSERT INTO `upazilas` VALUES (65,2,'পূবাইল',10);
INSERT INTO `upazilas` VALUES (66,2,'বাসন',11);
INSERT INTO `upazilas` VALUES (67,2,'শ্রীপুর',12);
INSERT INTO `upazilas` VALUES (68,3,'আড়াইহাজার',1);
INSERT INTO `upazilas` VALUES (69,3,'নারায়নগঞ্জ সদর',2);
INSERT INTO `upazilas` VALUES (70,3,'বন্দর',3);
INSERT INTO `upazilas` VALUES (71,3,'রূপগঞ্জ',4);
INSERT INTO `upazilas` VALUES (72,3,'সোনারগাঁ',5);
INSERT INTO `upazilas` VALUES (73,4,'নরসিংদী সদর',1);
INSERT INTO `upazilas` VALUES (74,4,'পলাশ',2);
INSERT INTO `upazilas` VALUES (75,4,'বেলাবো',3);
INSERT INTO `upazilas` VALUES (76,4,'মনোহরদী',4);
INSERT INTO `upazilas` VALUES (77,4,'রায়পুরা',5);
INSERT INTO `upazilas` VALUES (78,4,'শিবপুর',6);
INSERT INTO `upazilas` VALUES (79,5,'ঘিওর',1);
INSERT INTO `upazilas` VALUES (80,5,'দৌলতপুর',2);
INSERT INTO `upazilas` VALUES (81,5,'মানিকগঞ্জ সদর',3);
INSERT INTO `upazilas` VALUES (82,5,'শিবালয়',4);
INSERT INTO `upazilas` VALUES (83,5,'সাটুরিয়া',5);
INSERT INTO `upazilas` VALUES (84,5,'সিংগাইর',6);
INSERT INTO `upazilas` VALUES (85,5,'হরিরামপুর',7);
INSERT INTO `upazilas` VALUES (86,6,'গজারিয়া',1);
INSERT INTO `upazilas` VALUES (87,6,'টংগীবাড়ি',2);
INSERT INTO `upazilas` VALUES (88,6,'মুন্সিগঞ্জ সদর',3);
INSERT INTO `upazilas` VALUES (89,6,'লৌহজং',4);
INSERT INTO `upazilas` VALUES (90,6,'শ্রীনগর',5);
INSERT INTO `upazilas` VALUES (91,6,'সিরাজদিখান',6);
INSERT INTO `upazilas` VALUES (92,7,'কালুখালী',1);
INSERT INTO `upazilas` VALUES (93,7,'গোয়ালন্দ',2);
INSERT INTO `upazilas` VALUES (94,7,'পাংশা',3);
INSERT INTO `upazilas` VALUES (95,7,'বালিয়াকান্দি',4);
INSERT INTO `upazilas` VALUES (96,7,'রাজবাড়ী সদর',5);
INSERT INTO `upazilas` VALUES (97,8,'গোসাইরহাট',1);
INSERT INTO `upazilas` VALUES (98,8,'জাজিরা',2);
INSERT INTO `upazilas` VALUES (99,8,'ডামুড্যা',3);
INSERT INTO `upazilas` VALUES (100,8,'নড়িয়া',4);
INSERT INTO `upazilas` VALUES (101,8,'ভেদরগঞ্জ',5);
INSERT INTO `upazilas` VALUES (102,8,'শরিয়তপুর সদর',6);
INSERT INTO `upazilas` VALUES (103,9,'কালিহাতী',1);
INSERT INTO `upazilas` VALUES (104,9,'গোপালপুর',2);
INSERT INTO `upazilas` VALUES (105,9,'ঘাটাইল',3);
INSERT INTO `upazilas` VALUES (106,9,'টাঙ্গাইল সদর',4);
INSERT INTO `upazilas` VALUES (107,9,'দেলদুয়ার',5);
INSERT INTO `upazilas` VALUES (108,9,'ধনবাড়ী',6);
INSERT INTO `upazilas` VALUES (109,9,'নাগরপুর',7);
INSERT INTO `upazilas` VALUES (110,9,'বাসাইল',8);
INSERT INTO `upazilas` VALUES (111,9,'ভুয়াপুর',9);
INSERT INTO `upazilas` VALUES (112,9,'মধুপুর',10);
INSERT INTO `upazilas` VALUES (113,9,'মির্জাপুর',11);
INSERT INTO `upazilas` VALUES (114,9,'সখিপুর',12);
INSERT INTO `upazilas` VALUES (115,10,'অষ্টগ্রাম',1);
INSERT INTO `upazilas` VALUES (116,10,'ইটনা',2);
INSERT INTO `upazilas` VALUES (117,10,'কটিয়াদী',3);
INSERT INTO `upazilas` VALUES (118,10,'করিমগঞ্জ',4);
INSERT INTO `upazilas` VALUES (119,10,'কিশোরগঞ্জ সদর',5);
INSERT INTO `upazilas` VALUES (120,10,'কুলিয়ারচর',6);
INSERT INTO `upazilas` VALUES (121,10,'তাড়াইল',7);
INSERT INTO `upazilas` VALUES (122,10,'নিকলী',8);
INSERT INTO `upazilas` VALUES (123,10,'পাকুন্দিয়া',9);
INSERT INTO `upazilas` VALUES (124,10,'বাজিতপুর',10);
INSERT INTO `upazilas` VALUES (125,10,'ভৈরব',11);
INSERT INTO `upazilas` VALUES (126,10,'মিঠামইন',12);
INSERT INTO `upazilas` VALUES (127,10,'হোসেনপুর',13);
INSERT INTO `upazilas` VALUES (128,11,'আলফাডাঙ্গা',1);
INSERT INTO `upazilas` VALUES (129,11,'চরভদ্রাসন',2);
INSERT INTO `upazilas` VALUES (130,11,'নগরকান্দা',3);
INSERT INTO `upazilas` VALUES (131,11,'ফরিদপুর সদর',4);
INSERT INTO `upazilas` VALUES (132,11,'বোয়ালমারী',5);
INSERT INTO `upazilas` VALUES (133,11,'ভাঙ্গা',6);
INSERT INTO `upazilas` VALUES (134,11,'মধুখালী',7);
INSERT INTO `upazilas` VALUES (135,11,'সদরপুর',8);
INSERT INTO `upazilas` VALUES (136,11,'সালথা',9);
INSERT INTO `upazilas` VALUES (137,12,'কালকিনি',1);
INSERT INTO `upazilas` VALUES (138,12,'ডাসার',2);
INSERT INTO `upazilas` VALUES (139,12,'মাদারীপুর সদর',3);
INSERT INTO `upazilas` VALUES (140,12,'রাজৈর',4);
INSERT INTO `upazilas` VALUES (141,12,'শিবচর',5);
INSERT INTO `upazilas` VALUES (142,13,'কাশিয়ানী',1);
INSERT INTO `upazilas` VALUES (143,13,'কোটালীপাড়া',2);
INSERT INTO `upazilas` VALUES (144,13,'গোপালগঞ্জ সদর',3);
INSERT INTO `upazilas` VALUES (145,13,'টুংগীপাড়া',4);
INSERT INTO `upazilas` VALUES (146,13,'মুকসুদপুর',5);
INSERT INTO `upazilas` VALUES (147,14,'আকবর শাহ',1);
INSERT INTO `upazilas` VALUES (148,14,'আনোয়ারা',2);
INSERT INTO `upazilas` VALUES (149,14,'ইপিজেড',3);
INSERT INTO `upazilas` VALUES (150,14,'কর্ণফুলী',4);
INSERT INTO `upazilas` VALUES (151,14,'কোতোয়ালী',5);
INSERT INTO `upazilas` VALUES (152,14,'খুলশী',6);
INSERT INTO `upazilas` VALUES (153,14,'চকবাজার',7);
INSERT INTO `upazilas` VALUES (154,14,'চন্দনাইশ',8);
INSERT INTO `upazilas` VALUES (155,14,'চান্দগাঁও',9);
INSERT INTO `upazilas` VALUES (156,14,'ডবলমুরিং',10);
INSERT INTO `upazilas` VALUES (157,14,'পটিয়া',11);
INSERT INTO `upazilas` VALUES (158,14,'পতেঙ্গা',12);
INSERT INTO `upazilas` VALUES (159,14,'পাঁচলাইশ',13);
INSERT INTO `upazilas` VALUES (160,14,'পাহাড়তলী',14);
INSERT INTO `upazilas` VALUES (161,14,'ফটিকছড়ি',15);
INSERT INTO `upazilas` VALUES (162,14,'বন্দর',16);
INSERT INTO `upazilas` VALUES (163,14,'বাঁশখালী',17);
INSERT INTO `upazilas` VALUES (164,14,'বাকলিয়া',18);
INSERT INTO `upazilas` VALUES (165,14,'বায়েজিদ বোস্তামী',19);
INSERT INTO `upazilas` VALUES (166,14,'বোয়ালখালী',20);
INSERT INTO `upazilas` VALUES (167,14,'মীরসরাই',21);
INSERT INTO `upazilas` VALUES (168,14,'রাউজান',22);
INSERT INTO `upazilas` VALUES (169,14,'রাঙ্গুনিয়া',23);
INSERT INTO `upazilas` VALUES (170,14,'লোহাগাড়া',24);
INSERT INTO `upazilas` VALUES (171,14,'সদরঘাট',25);
INSERT INTO `upazilas` VALUES (172,14,'সন্দ্বীপ',26);
INSERT INTO `upazilas` VALUES (173,14,'সাতকানিয়া',27);
INSERT INTO `upazilas` VALUES (174,14,'সীতাকুন্ড',28);
INSERT INTO `upazilas` VALUES (175,14,'হাটহাজারী',29);
INSERT INTO `upazilas` VALUES (176,14,'হালিশহর',30);
INSERT INTO `upazilas` VALUES (177,15,'ঈদগাঁও',1);
INSERT INTO `upazilas` VALUES (178,15,'উখিয়া',2);
INSERT INTO `upazilas` VALUES (179,15,'কক্সবাজার সদর',3);
INSERT INTO `upazilas` VALUES (180,15,'কুতুবদিয়া',4);
INSERT INTO `upazilas` VALUES (181,15,'চকরিয়া',5);
INSERT INTO `upazilas` VALUES (182,15,'টেকনাফ',6);
INSERT INTO `upazilas` VALUES (183,15,'পেকুয়া',7);
INSERT INTO `upazilas` VALUES (184,15,'মহেশখালী',8);
INSERT INTO `upazilas` VALUES (185,15,'রামু',9);
INSERT INTO `upazilas` VALUES (186,16,'আলীকদম',1);
INSERT INTO `upazilas` VALUES (187,16,'থানচি',2);
INSERT INTO `upazilas` VALUES (188,16,'নাইক্ষ্যংছড়ি',3);
INSERT INTO `upazilas` VALUES (189,16,'বান্দরবান সদর',4);
INSERT INTO `upazilas` VALUES (190,16,'রুমা',5);
INSERT INTO `upazilas` VALUES (191,16,'রোয়াংছড়ি',6);
INSERT INTO `upazilas` VALUES (192,16,'লামা',7);
INSERT INTO `upazilas` VALUES (193,17,'কাউখালী',1);
INSERT INTO `upazilas` VALUES (194,17,'কাপ্তাই',2);
INSERT INTO `upazilas` VALUES (195,17,'জুরাছড়ি',3);
INSERT INTO `upazilas` VALUES (196,17,'নানিয়ারচর',4);
INSERT INTO `upazilas` VALUES (197,17,'বরকল',5);
INSERT INTO `upazilas` VALUES (198,17,'বাঘাইছড়ি',6);
INSERT INTO `upazilas` VALUES (199,17,'বিলাইছড়ি',7);
INSERT INTO `upazilas` VALUES (200,17,'রাঙ্গামাটি সদর',8);
INSERT INTO `upazilas` VALUES (201,17,'রাজস্থলী',9);
INSERT INTO `upazilas` VALUES (202,17,'লংগদু',10);
INSERT INTO `upazilas` VALUES (203,18,'খাগড়াছড়ি সদর',1);
INSERT INTO `upazilas` VALUES (204,18,'গুইমারা',2);
INSERT INTO `upazilas` VALUES (205,18,'দিঘীনালা',3);
INSERT INTO `upazilas` VALUES (206,18,'পানছড়ি',4);
INSERT INTO `upazilas` VALUES (207,18,'মহালছড়ি',5);
INSERT INTO `upazilas` VALUES (208,18,'মাটিরাঙ্গা',6);
INSERT INTO `upazilas` VALUES (209,18,'মানিকছড়ি',7);
INSERT INTO `upazilas` VALUES (210,18,'রামগড়',8);
INSERT INTO `upazilas` VALUES (211,18,'লক্ষীছড়ি',9);
INSERT INTO `upazilas` VALUES (212,19,'ছাগলনাইয়া',1);
INSERT INTO `upazilas` VALUES (213,19,'দাগনভূঞা',2);
INSERT INTO `upazilas` VALUES (214,19,'পরশুরাম',3);
INSERT INTO `upazilas` VALUES (215,19,'ফুলগাজী',4);
INSERT INTO `upazilas` VALUES (216,19,'ফেনী সদর',5);
INSERT INTO `upazilas` VALUES (217,19,'সোনাগাজী',6);
INSERT INTO `upazilas` VALUES (218,20,'কবিরহাট',1);
INSERT INTO `upazilas` VALUES (219,20,'কোম্পানীগঞ্জ',2);
INSERT INTO `upazilas` VALUES (220,20,'চাটখিল',3);
INSERT INTO `upazilas` VALUES (221,20,'নোয়াখালী সদর',4);
INSERT INTO `upazilas` VALUES (222,20,'বেগমগঞ্জ',5);
INSERT INTO `upazilas` VALUES (223,20,'সুবর্ণচর',6);
INSERT INTO `upazilas` VALUES (224,20,'সেনবাগ',7);
INSERT INTO `upazilas` VALUES (225,20,'সোনাইমুড়ী',8);
INSERT INTO `upazilas` VALUES (226,20,'হাতিয়া',9);
INSERT INTO `upazilas` VALUES (227,21,'কমলনগর',1);
INSERT INTO `upazilas` VALUES (228,21,'রামগঞ্জ',2);
INSERT INTO `upazilas` VALUES (229,21,'রামগতি',3);
INSERT INTO `upazilas` VALUES (230,21,'রায়পুর',4);
INSERT INTO `upazilas` VALUES (231,21,'লক্ষ্মীপুর সদর',5);
INSERT INTO `upazilas` VALUES (232,22,'কুমিল্লা আদর্শ সদর',1);
INSERT INTO `upazilas` VALUES (233,22,'চান্দিনা',2);
INSERT INTO `upazilas` VALUES (234,22,'চৌদ্দগ্রাম',3);
INSERT INTO `upazilas` VALUES (235,22,'তিতাস',4);
INSERT INTO `upazilas` VALUES (236,22,'দাউদকান্দি',5);
INSERT INTO `upazilas` VALUES (237,22,'দেবিদ্বার',6);
INSERT INTO `upazilas` VALUES (238,22,'নাঙ্গলকোট',7);
INSERT INTO `upazilas` VALUES (239,22,'বরুড়া',8);
INSERT INTO `upazilas` VALUES (240,22,'বুড়িচং',9);
INSERT INTO `upazilas` VALUES (241,22,'ব্রাহ্মণপাড়া',10);
INSERT INTO `upazilas` VALUES (242,22,'মনোহরগঞ্জ',11);
INSERT INTO `upazilas` VALUES (243,22,'মুরাদনগর',12);
INSERT INTO `upazilas` VALUES (244,22,'মেঘনা',13);
INSERT INTO `upazilas` VALUES (245,22,'লাকসাম',14);
INSERT INTO `upazilas` VALUES (246,22,'লালমাই',15);
INSERT INTO `upazilas` VALUES (247,22,'সদর দক্ষিণ',16);
INSERT INTO `upazilas` VALUES (248,22,'হোমনা',17);
INSERT INTO `upazilas` VALUES (249,23,'কচুয়া',1);
INSERT INTO `upazilas` VALUES (250,23,'চাঁদপুর সদর',2);
INSERT INTO `upazilas` VALUES (251,23,'ফরিদগঞ্জ',3);
INSERT INTO `upazilas` VALUES (252,23,'মতলব উত্তর',4);
INSERT INTO `upazilas` VALUES (253,23,'মতলব দক্ষিণ',5);
INSERT INTO `upazilas` VALUES (254,23,'শাহরাস্তি',6);
INSERT INTO `upazilas` VALUES (255,23,'হাইমচর',7);
INSERT INTO `upazilas` VALUES (256,23,'হাজীগঞ্জ',8);
INSERT INTO `upazilas` VALUES (257,24,'আখাউড়া',1);
INSERT INTO `upazilas` VALUES (258,24,'আশুগঞ্জ',2);
INSERT INTO `upazilas` VALUES (259,24,'কসবা',3);
INSERT INTO `upazilas` VALUES (260,24,'নবীনগর',4);
INSERT INTO `upazilas` VALUES (261,24,'নাসিরনগর',5);
INSERT INTO `upazilas` VALUES (262,24,'বাঞ্ছারামপুর',6);
INSERT INTO `upazilas` VALUES (263,24,'বিজয়নগর',7);
INSERT INTO `upazilas` VALUES (264,24,'ব্রাহ্মণবাড়িয়া সদর',8);
INSERT INTO `upazilas` VALUES (265,24,'সরাইল',9);
INSERT INTO `upazilas` VALUES (266,25,'এয়ারপোর্ট',1);
INSERT INTO `upazilas` VALUES (267,25,'কর্ণহার',2);
INSERT INTO `upazilas` VALUES (268,25,'কাটাখালী',3);
INSERT INTO `upazilas` VALUES (269,25,'কাশিয়াডাঙ্গা',4);
INSERT INTO `upazilas` VALUES (270,25,'গোদাগাড়ী',5);
INSERT INTO `upazilas` VALUES (271,25,'চন্দ্রিমা',6);
INSERT INTO `upazilas` VALUES (272,25,'চারঘাট',7);
INSERT INTO `upazilas` VALUES (273,25,'তানোর',8);
INSERT INTO `upazilas` VALUES (274,25,'দামকুড়া',9);
INSERT INTO `upazilas` VALUES (275,25,'দুর্গাপুর',10);
INSERT INTO `upazilas` VALUES (276,25,'পবা',11);
INSERT INTO `upazilas` VALUES (277,25,'পুঠিয়া',12);
INSERT INTO `upazilas` VALUES (278,25,'বাগমারা',13);
INSERT INTO `upazilas` VALUES (279,25,'বাঘা',14);
INSERT INTO `upazilas` VALUES (280,25,'বেলপুকুর',15);
INSERT INTO `upazilas` VALUES (281,25,'বোয়ালিয়া',16);
INSERT INTO `upazilas` VALUES (282,25,'মতিহার',17);
INSERT INTO `upazilas` VALUES (283,25,'মোহনপুর',18);
INSERT INTO `upazilas` VALUES (284,25,'রাজপাড়া',19);
INSERT INTO `upazilas` VALUES (285,25,'শাহ মখদুম',20);
INSERT INTO `upazilas` VALUES (286,26,'গোমস্তাপুর',1);
INSERT INTO `upazilas` VALUES (287,26,'চাঁপাইনবাবগঞ্জ সদর',2);
INSERT INTO `upazilas` VALUES (288,26,'নাচোল',3);
INSERT INTO `upazilas` VALUES (289,26,'ভোলাহাট',4);
INSERT INTO `upazilas` VALUES (290,26,'শিবগঞ্জ',5);
INSERT INTO `upazilas` VALUES (291,27,'গুরুদাসপুর',1);
INSERT INTO `upazilas` VALUES (292,27,'নলডাঙ্গা',2);
INSERT INTO `upazilas` VALUES (293,27,'নাটোর সদর',3);
INSERT INTO `upazilas` VALUES (294,27,'বড়াইগ্রাম',4);
INSERT INTO `upazilas` VALUES (295,27,'বাগাতিপাড়া',5);
INSERT INTO `upazilas` VALUES (296,27,'লালপুর',6);
INSERT INTO `upazilas` VALUES (297,27,'সিংড়া',7);
INSERT INTO `upazilas` VALUES (298,28,'আত্রাই',1);
INSERT INTO `upazilas` VALUES (299,28,'ধামইরহাট',2);
INSERT INTO `upazilas` VALUES (300,28,'নওগাঁ সদর',3);
INSERT INTO `upazilas` VALUES (301,28,'নিয়ামতপুর',4);
INSERT INTO `upazilas` VALUES (302,28,'পত্নিতলা',5);
INSERT INTO `upazilas` VALUES (303,28,'পোরশা',6);
INSERT INTO `upazilas` VALUES (304,28,'বদলগাছী',7);
INSERT INTO `upazilas` VALUES (305,28,'মহাদেবপুর',8);
INSERT INTO `upazilas` VALUES (306,28,'মান্দা',9);
INSERT INTO `upazilas` VALUES (307,28,'রাণীনগর',10);
INSERT INTO `upazilas` VALUES (308,28,'সাপাহার',11);
INSERT INTO `upazilas` VALUES (309,29,'আটঘরিয়া',1);
INSERT INTO `upazilas` VALUES (310,29,'ঈশ্বরদী',2);
INSERT INTO `upazilas` VALUES (311,29,'চাটমোহর',3);
INSERT INTO `upazilas` VALUES (312,29,'পাবনা সদর',4);
INSERT INTO `upazilas` VALUES (313,29,'ফরিদপুর',5);
INSERT INTO `upazilas` VALUES (314,29,'বেড়া',6);
INSERT INTO `upazilas` VALUES (315,29,'ভাঙ্গুড়া',7);
INSERT INTO `upazilas` VALUES (316,29,'সাঁথিয়া',8);
INSERT INTO `upazilas` VALUES (317,29,'সুজানগর',9);
INSERT INTO `upazilas` VALUES (318,30,'আদমদিঘি',1);
INSERT INTO `upazilas` VALUES (319,30,'কাহালু',2);
INSERT INTO `upazilas` VALUES (320,30,'গাবতলী',3);
INSERT INTO `upazilas` VALUES (321,30,'দুপচাচিঁয়া',4);
INSERT INTO `upazilas` VALUES (322,30,'ধুনট',5);
INSERT INTO `upazilas` VALUES (323,30,'নন্দিগ্রাম',6);
INSERT INTO `upazilas` VALUES (324,30,'বগুড়া সদর',7);
INSERT INTO `upazilas` VALUES (325,30,'শাজাহানপুর',8);
INSERT INTO `upazilas` VALUES (326,30,'শিবগঞ্জ',9);
INSERT INTO `upazilas` VALUES (327,30,'শেরপুর',10);
INSERT INTO `upazilas` VALUES (328,30,'সারিয়াকান্দি',11);
INSERT INTO `upazilas` VALUES (329,30,'সোনাতলা',12);
INSERT INTO `upazilas` VALUES (330,31,'উল্লাপাড়া',1);
INSERT INTO `upazilas` VALUES (331,31,'কাজীপুর',2);
INSERT INTO `upazilas` VALUES (332,31,'কামারখন্দ',3);
INSERT INTO `upazilas` VALUES (333,31,'চৌহালি',4);
INSERT INTO `upazilas` VALUES (334,31,'তাড়াশ',5);
INSERT INTO `upazilas` VALUES (335,31,'বেলকুচি',6);
INSERT INTO `upazilas` VALUES (336,31,'রায়গঞ্জ',7);
INSERT INTO `upazilas` VALUES (337,31,'শাহজাদপুর',8);
INSERT INTO `upazilas` VALUES (338,31,'সিরাজগঞ্জ সদর',9);
INSERT INTO `upazilas` VALUES (339,32,'আক্কেলপুর',1);
INSERT INTO `upazilas` VALUES (340,32,'কালাই',2);
INSERT INTO `upazilas` VALUES (341,32,'ক্ষেতলাল',3);
INSERT INTO `upazilas` VALUES (342,32,'জয়পুরহাট সদর',4);
INSERT INTO `upazilas` VALUES (343,32,'পাঁচবিবি',5);
INSERT INTO `upazilas` VALUES (344,33,'আড়ংঘাটা',1);
INSERT INTO `upazilas` VALUES (345,33,'কয়রা',2);
INSERT INTO `upazilas` VALUES (346,33,'খানজাহান আলী',3);
INSERT INTO `upazilas` VALUES (347,33,'খালিশপুর',4);
INSERT INTO `upazilas` VALUES (348,33,'খুলনা সদর',5);
INSERT INTO `upazilas` VALUES (349,33,'ডুমুরিয়া',6);
INSERT INTO `upazilas` VALUES (350,33,'তেরখাদা',7);
INSERT INTO `upazilas` VALUES (351,33,'দাকোপ',8);
INSERT INTO `upazilas` VALUES (352,33,'দিঘলিয়া',9);
INSERT INTO `upazilas` VALUES (353,33,'দৌলতপুর',10);
INSERT INTO `upazilas` VALUES (354,33,'পাইকগাছা',11);
INSERT INTO `upazilas` VALUES (355,33,'ফুলতলা',12);
INSERT INTO `upazilas` VALUES (356,33,'বটিয়াঘাটা',13);
INSERT INTO `upazilas` VALUES (357,33,'রূপসা',14);
INSERT INTO `upazilas` VALUES (358,33,'লবণচরা',15);
INSERT INTO `upazilas` VALUES (359,33,'সোনাডাঙ্গা',16);
INSERT INTO `upazilas` VALUES (360,33,'হরিণটানা',17);
INSERT INTO `upazilas` VALUES (361,34,'কচুয়া',1);
INSERT INTO `upazilas` VALUES (362,34,'চিতলমারী',2);
INSERT INTO `upazilas` VALUES (363,34,'ফকিরহাট',3);
INSERT INTO `upazilas` VALUES (364,34,'বাগেরহাট সদর',4);
INSERT INTO `upazilas` VALUES (365,34,'মোংলা',5);
INSERT INTO `upazilas` VALUES (366,34,'মোড়েলগঞ্জ',6);
INSERT INTO `upazilas` VALUES (367,34,'মোল্লাহাট',7);
INSERT INTO `upazilas` VALUES (368,34,'রামপাল',8);
INSERT INTO `upazilas` VALUES (369,34,'শরণখোলা',9);
INSERT INTO `upazilas` VALUES (370,35,'আশাশুনি',1);
INSERT INTO `upazilas` VALUES (371,35,'কলারোয়া',2);
INSERT INTO `upazilas` VALUES (372,35,'কালিগঞ্জ',3);
INSERT INTO `upazilas` VALUES (373,35,'তালা',4);
INSERT INTO `upazilas` VALUES (374,35,'দেবহাটা',5);
INSERT INTO `upazilas` VALUES (375,35,'শ্যামনগর',6);
INSERT INTO `upazilas` VALUES (376,35,'সাতক্ষীরা সদর',7);
INSERT INTO `upazilas` VALUES (377,36,'অভয়নগর',1);
INSERT INTO `upazilas` VALUES (378,36,'কেশবপুর',2);
INSERT INTO `upazilas` VALUES (379,36,'চৌগাছা',3);
INSERT INTO `upazilas` VALUES (380,36,'ঝিকরগাছা',4);
INSERT INTO `upazilas` VALUES (381,36,'বাঘারপাড়া',5);
INSERT INTO `upazilas` VALUES (382,36,'মণিরামপুর',6);
INSERT INTO `upazilas` VALUES (383,36,'যশোর সদর',7);
INSERT INTO `upazilas` VALUES (384,36,'শার্শা',8);
INSERT INTO `upazilas` VALUES (385,37,'কালীগঞ্জ',1);
INSERT INTO `upazilas` VALUES (386,37,'কোটচাঁদপুর',2);
INSERT INTO `upazilas` VALUES (387,37,'ঝিনাইদহ সদর',3);
INSERT INTO `upazilas` VALUES (388,37,'মহেশপুর',4);
INSERT INTO `upazilas` VALUES (389,37,'শৈলকুপা',5);
INSERT INTO `upazilas` VALUES (390,37,'হরিণাকুন্ডু',6);
INSERT INTO `upazilas` VALUES (391,38,'মহম্মদপুর',1);
INSERT INTO `upazilas` VALUES (392,38,'মাগুরা সদর',2);
INSERT INTO `upazilas` VALUES (393,38,'শালিখা',3);
INSERT INTO `upazilas` VALUES (394,38,'শ্রীপুর',4);
INSERT INTO `upazilas` VALUES (395,39,'কালিয়া',1);
INSERT INTO `upazilas` VALUES (396,39,'নড়াইল সদর',2);
INSERT INTO `upazilas` VALUES (397,39,'লোহাগড়া',3);
INSERT INTO `upazilas` VALUES (398,40,'কুমারখালী',1);
INSERT INTO `upazilas` VALUES (399,40,'কুষ্টিয়া সদর',2);
INSERT INTO `upazilas` VALUES (400,40,'খোকসা',3);
INSERT INTO `upazilas` VALUES (401,40,'দৌলতপুর',4);
INSERT INTO `upazilas` VALUES (402,40,'ভেড়ামারা',5);
INSERT INTO `upazilas` VALUES (403,40,'মিরপুর',6);
INSERT INTO `upazilas` VALUES (404,41,'আলমডাঙ্গা',1);
INSERT INTO `upazilas` VALUES (405,41,'চুয়াডাঙ্গা সদর',2);
INSERT INTO `upazilas` VALUES (406,41,'জীবননগর',3);
INSERT INTO `upazilas` VALUES (407,41,'দামুড়হুদা',4);
INSERT INTO `upazilas` VALUES (408,42,'গাংনী',1);
INSERT INTO `upazilas` VALUES (409,42,'মুজিবনগর',2);
INSERT INTO `upazilas` VALUES (410,42,'মেহেরপুর সদর',3);
INSERT INTO `upazilas` VALUES (411,43,'আগৈলঝাড়া',1);
INSERT INTO `upazilas` VALUES (412,43,'উজিরপুর',2);
INSERT INTO `upazilas` VALUES (413,43,'এয়ারপোর্ট',3);
INSERT INTO `upazilas` VALUES (414,43,'কাউনিয়া',4);
INSERT INTO `upazilas` VALUES (415,43,'গৌরনদী',5);
INSERT INTO `upazilas` VALUES (416,43,'বন্দর',6);
INSERT INTO `upazilas` VALUES (417,43,'বরিশাল কোতোয়ালী',7);
INSERT INTO `upazilas` VALUES (418,43,'বরিশাল সদর',8);
INSERT INTO `upazilas` VALUES (419,43,'বাকেরগঞ্জ',9);
INSERT INTO `upazilas` VALUES (420,43,'বানারীপাড়া',10);
INSERT INTO `upazilas` VALUES (421,43,'বাবুগঞ্জ',11);
INSERT INTO `upazilas` VALUES (422,43,'মুলাদী',12);
INSERT INTO `upazilas` VALUES (423,43,'মেহেন্দিগঞ্জ',13);
INSERT INTO `upazilas` VALUES (424,43,'হিজলা',14);
INSERT INTO `upazilas` VALUES (425,44,'কলাপাড়া',1);
INSERT INTO `upazilas` VALUES (426,44,'গলাচিপা',2);
INSERT INTO `upazilas` VALUES (427,44,'দশমিনা',3);
INSERT INTO `upazilas` VALUES (428,44,'দুমকি',4);
INSERT INTO `upazilas` VALUES (429,44,'পটুয়াখালী সদর',5);
INSERT INTO `upazilas` VALUES (430,44,'বাউফল',6);
INSERT INTO `upazilas` VALUES (431,44,'মির্জাগঞ্জ',7);
INSERT INTO `upazilas` VALUES (432,44,'রাঙ্গাবালী',8);
INSERT INTO `upazilas` VALUES (433,45,'চরফ্যাশন',1);
INSERT INTO `upazilas` VALUES (434,45,'তজুমদ্দিন',2);
INSERT INTO `upazilas` VALUES (435,45,'দৌলতখান',3);
INSERT INTO `upazilas` VALUES (436,45,'বোরহান উদ্দিন',4);
INSERT INTO `upazilas` VALUES (437,45,'ভোলা সদর',5);
INSERT INTO `upazilas` VALUES (438,45,'মনপুরা',6);
INSERT INTO `upazilas` VALUES (439,45,'লালমোহন',7);
INSERT INTO `upazilas` VALUES (440,46,'ইন্দুরকানী',1);
INSERT INTO `upazilas` VALUES (441,46,'কাউখালী',2);
INSERT INTO `upazilas` VALUES (442,46,'নাজিরপুর',3);
INSERT INTO `upazilas` VALUES (443,46,'নেছারাবাদ',4);
INSERT INTO `upazilas` VALUES (444,46,'পিরোজপুর সদর',5);
INSERT INTO `upazilas` VALUES (445,46,'ভান্ডারিয়া',6);
INSERT INTO `upazilas` VALUES (446,46,'মঠবাড়ীয়া',7);
INSERT INTO `upazilas` VALUES (447,47,'আমতলী',1);
INSERT INTO `upazilas` VALUES (448,47,'তালতলি',2);
INSERT INTO `upazilas` VALUES (449,47,'পাথরঘাটা',3);
INSERT INTO `upazilas` VALUES (450,47,'বরগুনা সদর',4);
INSERT INTO `upazilas` VALUES (451,47,'বামনা',5);
INSERT INTO `upazilas` VALUES (452,47,'বেতাগী',6);
INSERT INTO `upazilas` VALUES (453,48,'কাঠালিয়া',1);
INSERT INTO `upazilas` VALUES (454,48,'ঝালকাঠি সদর',2);
INSERT INTO `upazilas` VALUES (455,48,'নলছিটি',3);
INSERT INTO `upazilas` VALUES (456,48,'রাজাপুর',4);
INSERT INTO `upazilas` VALUES (457,49,'এয়ারপোর্ট',1);
INSERT INTO `upazilas` VALUES (458,49,'ওসমানী নগর',2);
INSERT INTO `upazilas` VALUES (459,49,'কানাইঘাট',3);
INSERT INTO `upazilas` VALUES (460,49,'কোম্পানীগঞ্জ',4);
INSERT INTO `upazilas` VALUES (461,49,'গোয়াইনঘাট',5);
INSERT INTO `upazilas` VALUES (462,49,'গোলাপগঞ্জ',6);
INSERT INTO `upazilas` VALUES (463,49,'জকিগঞ্জ',7);
INSERT INTO `upazilas` VALUES (464,49,'জালালাবাদ',8);
INSERT INTO `upazilas` VALUES (465,49,'জৈন্তাপুর',9);
INSERT INTO `upazilas` VALUES (466,49,'দক্ষিণ সুরমা',10);
INSERT INTO `upazilas` VALUES (467,49,'ফেঞ্চুগঞ্জ',11);
INSERT INTO `upazilas` VALUES (468,49,'বালাগঞ্জ',12);
INSERT INTO `upazilas` VALUES (469,49,'বিয়ানীবাজার',13);
INSERT INTO `upazilas` VALUES (470,49,'বিশ্বনাথ',14);
INSERT INTO `upazilas` VALUES (471,49,'মোগলাবাজার',15);
INSERT INTO `upazilas` VALUES (472,49,'শাহপরাণ',16);
INSERT INTO `upazilas` VALUES (473,49,'সিলেট কোতোয়ালী',17);
INSERT INTO `upazilas` VALUES (474,49,'সিলেট সদর',18);
INSERT INTO `upazilas` VALUES (475,50,'কমলগঞ্জ',1);
INSERT INTO `upazilas` VALUES (476,50,'কুলাউড়া',2);
INSERT INTO `upazilas` VALUES (477,50,'জুড়ী',3);
INSERT INTO `upazilas` VALUES (478,50,'বড়লেখা',4);
INSERT INTO `upazilas` VALUES (479,50,'মৌলভীবাজার সদর',5);
INSERT INTO `upazilas` VALUES (480,50,'রাজনগর',6);
INSERT INTO `upazilas` VALUES (481,50,'শ্রীমঙ্গল',7);
INSERT INTO `upazilas` VALUES (482,51,'আজমিরীগঞ্জ',1);
INSERT INTO `upazilas` VALUES (483,51,'চুনারুঘাট',2);
INSERT INTO `upazilas` VALUES (484,51,'নবীগঞ্জ',3);
INSERT INTO `upazilas` VALUES (485,51,'বানিয়াচং',4);
INSERT INTO `upazilas` VALUES (486,51,'বাহুবল',5);
INSERT INTO `upazilas` VALUES (487,51,'মাধবপুর',6);
INSERT INTO `upazilas` VALUES (488,51,'লাখাই',7);
INSERT INTO `upazilas` VALUES (489,51,'শায়েস্তাগঞ্জ',8);
INSERT INTO `upazilas` VALUES (490,51,'হবিগঞ্জ সদর',9);
INSERT INTO `upazilas` VALUES (491,52,'ছাতক',1);
INSERT INTO `upazilas` VALUES (492,52,'জগন্নাথপুর',2);
INSERT INTO `upazilas` VALUES (493,52,'জামালগঞ্জ',3);
INSERT INTO `upazilas` VALUES (494,52,'তাহিরপুর',4);
INSERT INTO `upazilas` VALUES (495,52,'দিরাই',5);
INSERT INTO `upazilas` VALUES (496,52,'দোয়ারাবাজার',6);
INSERT INTO `upazilas` VALUES (497,52,'ধর্মপাশা',7);
INSERT INTO `upazilas` VALUES (498,52,'বিশ্বম্ভরপুর',8);
INSERT INTO `upazilas` VALUES (499,52,'মধ্যনগর',9);
INSERT INTO `upazilas` VALUES (500,52,'শান্তিগঞ্জ',10);
INSERT INTO `upazilas` VALUES (501,52,'শাল্লা',11);
INSERT INTO `upazilas` VALUES (502,52,'সুনামগঞ্জ সদর',12);
INSERT INTO `upazilas` VALUES (503,53,'কাউনিয়া',1);
INSERT INTO `upazilas` VALUES (504,53,'গংগাচড়া',2);
INSERT INTO `upazilas` VALUES (505,53,'তাজহাট',3);
INSERT INTO `upazilas` VALUES (506,53,'তারাগঞ্জ',4);
INSERT INTO `upazilas` VALUES (507,53,'পরশুরাম',5);
INSERT INTO `upazilas` VALUES (508,53,'পীরগঞ্জ',6);
INSERT INTO `upazilas` VALUES (509,53,'পীরগাছা',7);
INSERT INTO `upazilas` VALUES (510,53,'বদরগঞ্জ',8);
INSERT INTO `upazilas` VALUES (511,53,'মাহিগঞ্জ',9);
INSERT INTO `upazilas` VALUES (512,53,'মিঠাপুকুর',10);
INSERT INTO `upazilas` VALUES (513,53,'রংপুর কোতোয়ালী',11);
INSERT INTO `upazilas` VALUES (514,53,'রংপুর সদর',12);
INSERT INTO `upazilas` VALUES (515,53,'হাজিরহাট',13);
INSERT INTO `upazilas` VALUES (516,53,'হারাগাছ',14);
INSERT INTO `upazilas` VALUES (517,54,'কাহারোল',1);
INSERT INTO `upazilas` VALUES (518,54,'খানসামা',2);
INSERT INTO `upazilas` VALUES (519,54,'ঘোড়াঘাট',3);
INSERT INTO `upazilas` VALUES (520,54,'চিরিরবন্দর',4);
INSERT INTO `upazilas` VALUES (521,54,'দিনাজপুর সদর',5);
INSERT INTO `upazilas` VALUES (522,54,'নবাবগঞ্জ',6);
INSERT INTO `upazilas` VALUES (523,54,'পার্বতীপুর',7);
INSERT INTO `upazilas` VALUES (524,54,'ফুলবাড়ী',8);
INSERT INTO `upazilas` VALUES (525,54,'বিরল',9);
INSERT INTO `upazilas` VALUES (526,54,'বিরামপুর',10);
INSERT INTO `upazilas` VALUES (527,54,'বীরগঞ্জ',11);
INSERT INTO `upazilas` VALUES (528,54,'বোচাগঞ্জ',12);
INSERT INTO `upazilas` VALUES (529,54,'হাকিমপুর',13);
INSERT INTO `upazilas` VALUES (530,55,'উলিপুর',1);
INSERT INTO `upazilas` VALUES (531,55,'কুড়িগ্রাম সদর',2);
INSERT INTO `upazilas` VALUES (532,55,'চর রাজিবপুর',3);
INSERT INTO `upazilas` VALUES (533,55,'চিলমারী',4);
INSERT INTO `upazilas` VALUES (534,55,'নাগেশ্বরী',5);
INSERT INTO `upazilas` VALUES (535,55,'ফুলবাড়ী',6);
INSERT INTO `upazilas` VALUES (536,55,'ভুরুঙ্গামারী',7);
INSERT INTO `upazilas` VALUES (537,55,'রাজারহাট',8);
INSERT INTO `upazilas` VALUES (538,55,'রৌমারী',9);
INSERT INTO `upazilas` VALUES (539,56,'গাইবান্ধা সদর',1);
INSERT INTO `upazilas` VALUES (540,56,'গোবিন্দগঞ্জ',2);
INSERT INTO `upazilas` VALUES (541,56,'পলাশবাড়ী',3);
INSERT INTO `upazilas` VALUES (542,56,'ফুলছড়ি',4);
INSERT INTO `upazilas` VALUES (543,56,'সাঘাটা',5);
INSERT INTO `upazilas` VALUES (544,56,'সাদুল্লাপুর',6);
INSERT INTO `upazilas` VALUES (545,56,'সুন্দরগঞ্জ',7);
INSERT INTO `upazilas` VALUES (546,57,'কিশোরগঞ্জ',1);
INSERT INTO `upazilas` VALUES (547,57,'জলঢাকা',2);
INSERT INTO `upazilas` VALUES (548,57,'ডিমলা',3);
INSERT INTO `upazilas` VALUES (549,57,'ডোমার',4);
INSERT INTO `upazilas` VALUES (550,57,'নীলফামারী সদর',5);
INSERT INTO `upazilas` VALUES (551,57,'সৈয়দপুর',6);
INSERT INTO `upazilas` VALUES (552,58,'আটোয়ারী',1);
INSERT INTO `upazilas` VALUES (553,58,'তেতুলিয়া',2);
INSERT INTO `upazilas` VALUES (554,58,'দেবীগঞ্জ',3);
INSERT INTO `upazilas` VALUES (555,58,'পঞ্চগড় সদর',4);
INSERT INTO `upazilas` VALUES (556,58,'বোদা',5);
INSERT INTO `upazilas` VALUES (557,59,'ঠাকুরগাঁও সদর',1);
INSERT INTO `upazilas` VALUES (558,59,'পীরগঞ্জ',2);
INSERT INTO `upazilas` VALUES (559,59,'বালিয়াডাঙ্গী',3);
INSERT INTO `upazilas` VALUES (560,59,'রাণীশংকৈল',4);
INSERT INTO `upazilas` VALUES (561,59,'হরিপুর',5);
INSERT INTO `upazilas` VALUES (562,60,'আদিতমারী',1);
INSERT INTO `upazilas` VALUES (563,60,'কালীগঞ্জ',2);
INSERT INTO `upazilas` VALUES (564,60,'পাটগ্রাম',3);
INSERT INTO `upazilas` VALUES (565,60,'লালমনিরহাট সদর',4);
INSERT INTO `upazilas` VALUES (566,60,'হাতীবান্ধা',5);
INSERT INTO `upazilas` VALUES (567,61,'ঈশ্বরগঞ্জ',1);
INSERT INTO `upazilas` VALUES (568,61,'গফরগাঁও',2);
INSERT INTO `upazilas` VALUES (569,61,'গৌরীপুর',3);
INSERT INTO `upazilas` VALUES (570,61,'তারাকান্দা',4);
INSERT INTO `upazilas` VALUES (571,61,'ত্রিশাল',5);
INSERT INTO `upazilas` VALUES (572,61,'ধোবাউড়া',6);
INSERT INTO `upazilas` VALUES (573,61,'নান্দাইল',7);
INSERT INTO `upazilas` VALUES (574,61,'ফুলপুর',8);
INSERT INTO `upazilas` VALUES (575,61,'ফুলবাড়ীয়া',9);
INSERT INTO `upazilas` VALUES (576,61,'ভালুকা',10);
INSERT INTO `upazilas` VALUES (577,61,'ময়মনসিংহ সদর',11);
INSERT INTO `upazilas` VALUES (578,61,'মুক্তাগাছা',12);
INSERT INTO `upazilas` VALUES (579,61,'হালুয়াঘাট',13);
INSERT INTO `upazilas` VALUES (580,62,'ইসলামপুর',1);
INSERT INTO `upazilas` VALUES (581,62,'জামালপুর সদর',2);
INSERT INTO `upazilas` VALUES (582,62,'দেওয়ানগঞ্জ',3);
INSERT INTO `upazilas` VALUES (583,62,'বকশীগঞ্জ',4);
INSERT INTO `upazilas` VALUES (584,62,'মাদারগঞ্জ',5);
INSERT INTO `upazilas` VALUES (585,62,'মেলান্দহ',6);
INSERT INTO `upazilas` VALUES (586,62,'সরিষাবাড়ী',7);
INSERT INTO `upazilas` VALUES (587,63,'আটপাড়া',1);
INSERT INTO `upazilas` VALUES (588,63,'কলমাকান্দা',2);
INSERT INTO `upazilas` VALUES (589,63,'কেন্দুয়া',3);
INSERT INTO `upazilas` VALUES (590,63,'খালিয়াজুরী',4);
INSERT INTO `upazilas` VALUES (591,63,'দুর্গাপুর',5);
INSERT INTO `upazilas` VALUES (592,63,'নেত্রকোণা সদর',6);
INSERT INTO `upazilas` VALUES (593,63,'পূর্বধলা',7);
INSERT INTO `upazilas` VALUES (594,63,'বারহাট্টা',8);
INSERT INTO `upazilas` VALUES (595,63,'মদন',9);
INSERT INTO `upazilas` VALUES (596,63,'মোহনগঞ্জ',10);
INSERT INTO `upazilas` VALUES (597,64,'ঝিনাইগাতী',1);
INSERT INTO `upazilas` VALUES (598,64,'নকলা',2);
INSERT INTO `upazilas` VALUES (599,64,'নালিতাবাড়ী',3);
INSERT INTO `upazilas` VALUES (600,64,'শেরপুর সদর',4);
INSERT INTO `upazilas` VALUES (601,64,'শ্রীবরদী',5);
/*!40000 ALTER TABLE `upazilas` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_phone_unique` (`phone`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_username_unique` (`username`),
  KEY `users_role_id_foreign` (`role_id`),
  KEY `users_is_active_index` (`is_active`),
  CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'অ্যাডমিন','admin','01700000001','admin@englishmoja.com','$2y$12$/ydblooBK7ZwbWbx0JptrOIrChAV.PqN8hoM1cJmOXcrgzFAhZ6.i',1,1,NULL,NULL,'2026-12-14 10:15:42','2026-12-14 10:15:42');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

