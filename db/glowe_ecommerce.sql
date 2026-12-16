-- MySQL dump 10.13  Distrib 8.0.30, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: glowe_ecommerce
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
-- Table structure for table `addresses`
--

DROP TABLE IF EXISTS `addresses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `addresses` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `label` enum('Rumah','Kantor','Kos','Apartemen','Lainnya') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Rumah',
  `recipient_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_general_ci NOT NULL,
  `district_id` int NOT NULL,
  `address_line` text COLLATE utf8mb4_general_ci NOT NULL,
  `landmark` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `notes` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `is_default` tinyint(1) DEFAULT '0',
  `verification_status` enum('pending','verified','rejected') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `is_verified` tinyint(1) NOT NULL DEFAULT '0',
  `verification_note` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `verified_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `idx_addresses_district` (`district_id`),
  KEY `idx_addresses_verified_by` (`verified_by`),
  CONSTRAINT `addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_addresses_district` FOREIGN KEY (`district_id`) REFERENCES `districts` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_addresses_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `addresses`
--

LOCK TABLES `addresses` WRITE;
/*!40000 ALTER TABLE `addresses` DISABLE KEYS */;
INSERT INTO `addresses` VALUES (1,2,'Rumah','Zulian','081234567890',1,'Jl. Raya Telang No. 12, Perumahan Telang Indah','Dekat Kampus UTM','',1,'verified',1,'Wilayah & kode pos 69162 terverifikasi','2026-04-06 07:15:14',NULL,'2026-04-06 07:15:14','2026-04-06 07:15:14'),(2,3,'Rumah','Kipli','081234567891',2,'Jl. Soekarno Hatta No. 18, Kel. Mlajah','Sebelah Masjid Agung','',1,'verified',1,'Wilayah & kode pos 69112 terverifikasi','2026-04-07 02:19:26',NULL,'2026-04-07 02:19:26','2026-04-07 02:19:26'),(3,4,'Rumah','Assep','083456789012',2,'Jl. Pemuda Kaffa No. 5, Bangkalan','Dekat Alun-Alun','',1,'verified',1,'Wilayah & kode pos 69112 terverifikasi','2026-04-07 02:42:20',NULL,'2026-04-07 02:42:20','2026-04-07 02:42:20'),(4,1,'Kantor','Zulfikar Fauzi','081234567892',1,'Jl. Raya Telang No. 25, Kamal','Gerbang Utama UTM','',1,'verified',1,'Wilayah & kode pos 69162 terverifikasi','2026-04-20 15:26:59',NULL,'2026-04-20 15:26:59','2026-04-20 15:26:59'),(5,5,'Rumah','Zulfikar Fauzi','081234567892',1,'Jl. Trunojoyo Telang No. 8, Kamal','Depan Indomaret Telang','',1,'verified',1,'Wilayah & kode pos 69162 terverifikasi','2026-04-20 15:39:32',NULL,'2026-04-20 15:39:32','2026-04-20 15:39:32'),(6,6,'Rumah','Zulfikar Fauzi','085735514152',3,'Desa Campor RT 02 RW 01, Kec. Socah','Dekat Balai Desa Campor','',1,'verified',1,'Wilayah & kode pos 69161 terverifikasi','2026-05-04 19:04:25',NULL,'2026-05-04 19:04:25','2026-05-04 19:04:25'),(7,7,'Rumah','Jihad','081234567893',2,'Jl. Halim Perdana Kusuma No. 10','Dekat RSUD Bangkalan','',1,'verified',1,'Wilayah & kode pos 69112 terverifikasi','2026-05-11 01:16:59',NULL,'2026-05-11 01:16:59','2026-05-11 01:16:59'),(8,8,'Kos','Achmad Jihad','085172280957',20,'Jl. Dharmawangsa No. 33, Gubeng','Dekat RSUD Dr. Soetomo','',1,'verified',1,'Wilayah & kode pos 60281 terverifikasi','2026-06-02 01:02:35',NULL,'2026-06-02 01:02:35','2026-06-02 01:02:35'),(9,10,'Rumah','Rendi','08974879695',19,'Jl. Tambak Wedi Baru No. 14, Kenjeran','Dekat Jembatan Suramadu','',1,'verified',1,'Wilayah & kode pos 60126 terverifikasi','2026-06-11 15:06:30',NULL,'2026-06-11 15:06:30','2026-06-11 15:06:30'),(10,11,'Rumah','Renday','085612763182',20,'Jl. Airlangga No. 45, Gubeng','Dekat Kampus UNAIR B','',1,'verified',1,'Wilayah & kode pos 60281 terverifikasi','2026-06-12 06:47:52',NULL,'2026-06-12 06:47:52','2026-06-12 06:47:52'),(14,15,'Rumah','Achmad Junaidi Syafaruddin','082337236078',2,'Jl. Nusa indah no 27 Bangkalan','dekat ps','tititip sebelah',1,'verified',1,'Terverifikasi saat pendaftaran (Kode Pos 69112)','2026-12-09 09:01:07',NULL,'2026-12-09 02:01:07','2026-12-09 02:01:07'),(21,22,'Rumah','Nadia Putri','081234567890',1,'Jl. Raya Telang Indah No. 12, RT 02 RW 03','Dekat Kampus UTM','Titip ke penerima jika tidak ada di tempat',1,'verified',1,'Terverifikasi otomatis akun tes','2026-12-16 19:18:56',1,'2026-12-16 12:18:56','2026-12-16 12:18:56');
/*!40000 ALTER TABLE `addresses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `admin_logs`
--

DROP TABLE IF EXISTS `admin_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `activity` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `context` text COLLATE utf8mb4_general_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `admin_id` (`admin_id`),
  CONSTRAINT `admin_logs_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin_logs`
--

LOCK TABLES `admin_logs` WRITE;
/*!40000 ALTER TABLE `admin_logs` DISABLE KEYS */;
INSERT INTO `admin_logs` VALUES (1,1,'Login administrator','{\"email\":\"admin@glowe.test\"}','2026-12-09 01:56:18'),(2,1,'Login administrator','{\"email\":\"admin@glowe.test\"}','2026-12-09 01:56:53'),(3,1,'Login administrator','{\"email\":\"admin@glowe.test\"}','2026-12-09 01:57:26'),(4,1,'Login administrator','{\"email\":\"admin@glowe.test\"}','2026-12-09 01:58:36'),(5,1,'Login administrator','{\"email\":\"admin@glowe.test\"}','2026-12-09 02:03:17'),(6,1,'Login administrator','{\"email\":\"admin@glowe.test\"}','2026-12-09 02:13:06'),(7,1,'Login administrator','{\"email\":\"admin@glowe.test\"}','2026-12-09 02:18:47'),(8,1,'Login administrator','{\"email\":\"admin@glowe.test\"}','2026-12-09 02:19:39'),(9,1,'Login administrator','{\"email\":\"admin@glowe.test\"}','2026-12-09 02:21:15'),(10,1,'Login administrator','{\"email\":\"admin@glowe.test\"}','2026-12-16 00:37:37'),(11,1,'Login administrator','{\"email\":\"admin@glowe.test\"}','2026-12-16 00:39:09'),(12,1,'Login administrator','{\"email\":\"admin@glowe.test\"}','2026-12-16 04:52:18');
/*!40000 ALTER TABLE `admin_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `brands`
--

DROP TABLE IF EXISTS `brands`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `brands` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `description` text COLLATE utf8mb4_general_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_brands_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `brands`
--

LOCK TABLES `brands` WRITE;
/*!40000 ALTER TABLE `brands` DISABLE KEYS */;
INSERT INTO `brands` VALUES (1,'Glowé','Brand utama Glowe','2026-04-05 05:26:38'),(2,'SkinMuse','Partner brand skincare','2026-04-05 05:26:38'),(3,'Pureveil','Brand perawatan kulit premium','2026-04-05 05:26:38'),(5,'Scarlett Whitening','Reveal Your Beauty','2026-04-07 08:01:09');
/*!40000 ALTER TABLE `brands` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cart_items`
--

DROP TABLE IF EXISTS `cart_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cart_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cart_id` int NOT NULL,
  `product_id` int NOT NULL,
  `qty` int NOT NULL DEFAULT '1',
  `price_at_added` decimal(12,2) NOT NULL,
  `line_total` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cart_product` (`cart_id`,`product_id`),
  KEY `idx_cart_items_product` (`product_id`),
  CONSTRAINT `fk_cart_items_cart` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cart_items`
--

LOCK TABLES `cart_items` WRITE;
/*!40000 ALTER TABLE `cart_items` DISABLE KEYS */;
INSERT INTO `cart_items` VALUES (3,3,6,1,239000.00,239000.00,'2026-12-09 02:03:36','2026-12-09 02:03:36');
/*!40000 ALTER TABLE `cart_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `carts`
--

DROP TABLE IF EXISTS `carts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `carts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cart_user` (`user_id`),
  CONSTRAINT `fk_carts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `carts`
--

LOCK TABLES `carts` WRITE;
/*!40000 ALTER TABLE `carts` DISABLE KEYS */;
INSERT INTO `carts` VALUES (2,15,'2026-12-09 02:01:26','2026-12-09 02:01:26'),(3,1,'2026-12-09 02:03:36','2026-12-09 02:03:36');
/*!40000 ALTER TABLE `carts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_categories_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Serum','2026-04-05 05:26:39'),(2,'Cleanser','2026-04-05 05:26:39'),(3,'Moisturizer','2026-04-05 05:26:39'),(4,'Sunscreen','2026-04-05 05:26:39');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cities`
--

DROP TABLE IF EXISTS `cities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cities` (
  `id` int NOT NULL AUTO_INCREMENT,
  `province_id` int NOT NULL,
  `type` enum('Kota','Kabupaten') COLLATE utf8mb4_general_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_city_province_type_name` (`province_id`,`type`,`name`),
  KEY `idx_cities_province` (`province_id`),
  CONSTRAINT `fk_cities_province` FOREIGN KEY (`province_id`) REFERENCES `provinces` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cities`
--

LOCK TABLES `cities` WRITE;
/*!40000 ALTER TABLE `cities` DISABLE KEYS */;
INSERT INTO `cities` VALUES (1,1,'Kabupaten','Bangkalan','2026-12-09 01:54:21'),(2,1,'Kabupaten','Sampang','2026-12-09 01:54:21'),(3,1,'Kabupaten','Pamekasan','2026-12-09 01:54:21'),(4,1,'Kabupaten','Sumenep','2026-12-09 01:54:21'),(5,1,'Kota','Surabaya','2026-12-09 01:54:21'),(6,1,'Kabupaten','Sidoarjo','2026-12-09 01:54:21'),(7,1,'Kabupaten','Gresik','2026-12-09 01:54:21'),(8,1,'Kota','Malang','2026-12-09 01:54:21'),(9,2,'Kota','Jakarta Selatan','2026-12-09 01:54:21'),(10,2,'Kota','Jakarta Pusat','2026-12-09 01:54:21'),(11,2,'Kota','Jakarta Barat','2026-12-09 01:54:21'),(12,2,'Kota','Jakarta Timur','2026-12-09 01:54:21'),(13,2,'Kota','Jakarta Utara','2026-12-09 01:54:21'),(14,3,'Kota','Bandung','2026-12-09 01:54:21'),(15,3,'Kota','Bekasi','2026-12-09 01:54:21'),(16,3,'Kota','Depok','2026-12-09 01:54:21'),(17,3,'Kota','Bogor','2026-12-09 01:54:21'),(18,4,'Kota','Semarang','2026-12-09 01:54:21'),(19,4,'Kota','Surakarta','2026-12-09 01:54:21'),(20,5,'Kota','Yogyakarta','2026-12-09 01:54:21'),(21,5,'Kabupaten','Sleman','2026-12-09 01:54:21'),(22,6,'Kota','Tangerang','2026-12-09 01:54:21'),(23,6,'Kota','Tangerang Selatan','2026-12-09 01:54:21'),(24,7,'Kota','Denpasar','2026-12-09 01:54:21'),(25,8,'Kota','Medan','2026-12-09 01:54:21'),(26,9,'Kota','Makassar','2026-12-09 01:54:21'),(27,1,'Kota','Kediri','2026-12-09 02:10:00'),(28,1,'Kabupaten','Jember','2026-12-09 02:10:00'),(29,1,'Kabupaten','Banyuwangi','2026-12-09 02:10:00'),(30,1,'Kota','Mojokerto','2026-12-09 02:10:00'),(31,10,'Kota','Padang','2026-12-09 02:10:00'),(32,11,'Kota','Palembang','2026-12-09 02:10:00'),(33,12,'Kota','Pekanbaru','2026-12-09 02:10:00'),(34,13,'Kota','Bandar Lampung','2026-12-09 02:10:00'),(35,14,'Kota','Balikpapan','2026-12-09 02:10:00'),(36,14,'Kota','Samarinda','2026-12-09 02:10:00'),(37,15,'Kota','Banjarmasin','2026-12-09 02:10:00'),(38,16,'Kota','Manado','2026-12-09 02:10:00'),(39,17,'Kota','Mataram','2026-12-09 02:10:00');
/*!40000 ALTER TABLE `cities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `districts`
--

DROP TABLE IF EXISTS `districts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `districts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `city_id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `postal_code` char(5) COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_district_postal_code` (`postal_code`),
  UNIQUE KEY `uk_district_city_name` (`city_id`,`name`),
  KEY `idx_districts_city` (`city_id`),
  CONSTRAINT `fk_districts_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=85 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `districts`
--

LOCK TABLES `districts` WRITE;
/*!40000 ALTER TABLE `districts` DISABLE KEYS */;
INSERT INTO `districts` VALUES (1,1,'Kamal','69162','2026-12-09 01:54:21'),(2,1,'Bangkalan','69112','2026-12-09 01:54:21'),(3,1,'Socah','69161','2026-12-09 01:54:21'),(4,1,'Burneh','69121','2026-12-09 01:54:21'),(5,1,'Arosbaya','69151','2026-12-09 01:54:21'),(6,1,'Labang','69163','2026-12-09 01:54:21'),(7,1,'Kwanyar','69164','2026-12-09 01:54:21'),(8,1,'Blega','69174','2026-12-09 01:54:21'),(9,2,'Sampang','69211','2026-12-09 01:54:21'),(10,2,'Torjun','69271','2026-12-09 01:54:21'),(11,2,'Camplong','69281','2026-12-09 01:54:21'),(12,2,'Ketapang','69261','2026-12-09 01:54:21'),(13,3,'Pamekasan','69311','2026-12-09 01:54:21'),(14,3,'Tlanakan','69371','2026-12-09 01:54:21'),(15,3,'Pademawu','69321','2026-12-09 01:54:21'),(16,4,'Kota Sumenep','69411','2026-12-09 01:54:21'),(17,4,'Kalianget','69471','2026-12-09 01:54:21'),(18,4,'Bluto','69466','2026-12-09 01:54:21'),(19,5,'Kenjeran','60126','2026-12-09 01:54:21'),(20,5,'Gubeng','60281','2026-12-09 01:54:21'),(21,5,'Tegalsari','60262','2026-12-09 01:54:21'),(22,5,'Sukolilo','60111','2026-12-09 01:54:21'),(23,5,'Rungkut','60293','2026-12-09 01:54:21'),(24,5,'Wonokromo','60243','2026-12-09 01:54:21'),(25,5,'Genteng','60275','2026-12-09 01:54:21'),(26,6,'Sidoarjo','61212','2026-12-09 01:54:21'),(27,6,'Waru','61256','2026-12-09 01:54:21'),(28,6,'Taman','61257','2026-12-09 01:54:21'),(29,7,'Gresik','61111','2026-12-09 01:54:21'),(30,7,'Kebomas','61124','2026-12-09 01:54:21'),(31,8,'Klojen','65111','2026-12-09 01:54:21'),(32,8,'Lowokwaru','65141','2026-12-09 01:54:21'),(33,8,'Blimbing','65126','2026-12-09 01:54:21'),(34,9,'Setiabudi','12910','2026-12-09 01:54:21'),(35,9,'Tebet','12810','2026-12-09 01:54:21'),(36,9,'Kebayoran Baru','12110','2026-12-09 01:54:21'),(37,10,'Menteng','10310','2026-12-09 01:54:21'),(38,10,'Gambir','10110','2026-12-09 01:54:21'),(39,11,'Grogol Petamburan','11440','2026-12-09 01:54:21'),(40,12,'Matraman','13110','2026-12-09 01:54:21'),(41,13,'Kelapa Gading','14240','2026-12-09 01:54:21'),(42,14,'Coblong','40132','2026-12-09 01:54:21'),(43,14,'Bandung Wetan','40114','2026-12-09 01:54:21'),(44,14,'Buahbatu','40286','2026-12-09 01:54:21'),(45,15,'Bekasi Selatan','17141','2026-12-09 01:54:21'),(46,16,'Beji','16421','2026-12-09 01:54:21'),(47,17,'Bogor Tengah','16121','2026-12-09 01:54:21'),(48,18,'Semarang Tengah','50131','2026-12-09 01:54:21'),(49,18,'Tembalang','50275','2026-12-09 01:54:21'),(50,19,'Laweyan','57141','2026-12-09 01:54:21'),(51,20,'Gondokusuman','55222','2026-12-09 01:54:21'),(52,21,'Depok','55281','2026-12-09 01:54:21'),(53,22,'Tangerang','15111','2026-12-09 01:54:21'),(54,23,'Serpong','15310','2026-12-09 01:54:21'),(55,24,'Denpasar Selatan','80221','2026-12-09 01:54:21'),(56,25,'Medan Baru','20153','2026-12-09 01:54:21'),(57,26,'Panakkukang','90231','2026-12-09 01:54:21'),(58,1,'Modung','69166','2026-12-09 02:10:00'),(59,1,'Konang','69175','2026-12-09 02:10:00'),(60,1,'Galis','69173','2026-12-09 02:10:00'),(61,1,'Tanah Merah','69172','2026-12-09 02:10:00'),(62,1,'Tragah','69165','2026-12-09 02:10:00'),(63,1,'Kokop','69155','2026-12-09 02:10:00'),(64,1,'Tanjung Bumi','69156','2026-12-09 02:10:00'),(65,1,'Sepulu','69154','2026-12-09 02:10:00'),(66,1,'Klampis','69153','2026-12-09 02:10:00'),(67,1,'Geger','69152','2026-12-09 02:10:00'),(68,5,'Tambaksari','60131','2026-12-09 02:10:00'),(69,5,'Mulyorejo','60115','2026-12-09 02:10:00'),(70,5,'Wiyung','60228','2026-12-09 02:10:00'),(71,5,'Tandes','60186','2026-12-09 02:10:00'),(72,27,'Mojoroto','64112','2026-12-09 02:10:00'),(73,28,'Sumbersari','68121','2026-12-09 02:10:00'),(74,29,'Banyuwangi','68411','2026-12-09 02:10:00'),(75,30,'Magersari','61318','2026-12-09 02:10:00'),(76,31,'Padang Barat','25115','2026-12-09 02:10:00'),(77,32,'Ilir Timur I','30121','2026-12-09 02:10:00'),(78,33,'Tampan','28293','2026-12-09 02:10:00'),(79,34,'Tanjungkarang Pusat','35111','2026-12-09 02:10:00'),(80,35,'Balikpapan Kota','76111','2026-12-09 02:10:00'),(81,36,'Samarinda Kota','75111','2026-12-09 02:10:00'),(82,37,'Banjarmasin Tengah','70111','2026-12-09 02:10:00'),(83,38,'Wenang','95111','2026-12-09 02:10:00'),(84,39,'Selaparang','83125','2026-12-09 02:10:00');
/*!40000 ALTER TABLE `districts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoices` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `invoice_number` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `invoice_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `total_amount` decimal(12,2) NOT NULL,
  `pdf_file` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_invoice_order` (`order_id`),
  UNIQUE KEY `uk_invoice_number` (`invoice_number`),
  CONSTRAINT `fk_invoices_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES (2,31,'INV/20260611/000031','2026-06-11 22:14:36',140000.00,NULL,'2026-06-11 15:14:36'),(4,35,'INV/20261209/000035','2026-12-09 09:12:24',85000.00,NULL,'2026-12-09 02:12:24');
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `messages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `subject` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `message` text COLLATE utf8mb4_general_ci NOT NULL,
  `status` enum('open','replied','closed') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'open',
  `replied_by` int DEFAULT NULL,
  `reply_message` text COLLATE utf8mb4_general_ci,
  `replied_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_messages_user` (`user_id`),
  KEY `idx_messages_replied_by` (`replied_by`),
  CONSTRAINT `fk_messages_admin` FOREIGN KEY (`replied_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_messages_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `product_id` int NOT NULL,
  `product_name` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `product_price` decimal(12,2) NOT NULL,
  `qty` int NOT NULL,
  `line_total` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
INSERT INTO `order_items` VALUES (31,31,8,'Azarine Hydrasoothe Sunscreen Gel SPF 45 PA++++',120000.00,1,120000.00),(33,33,7,'hadalabo',60000.00,1,60000.00),(35,35,7,'hadalabo',60000.00,1,60000.00);
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_code` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `user_id` int NOT NULL,
  `address_id` int NOT NULL,
  `recipient_name_snapshot` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `phone_snapshot` varchar(30) COLLATE utf8mb4_general_ci NOT NULL,
  `address_line_snapshot` text COLLATE utf8mb4_general_ci NOT NULL,
  `district_snapshot` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `city_snapshot` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `province_snapshot` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `postal_code_snapshot` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `shipping_cost` decimal(12,2) NOT NULL,
  `tracking_number` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `received_confirmed_at` datetime DEFAULT NULL,
  `total` decimal(12,2) NOT NULL,
  `payment_method` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `courier` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `shipping_service` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `payment_status` enum('pending','waiting_verification','paid','rejected') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `order_status` enum('new','processed','shipped','in_transit','completed','cancelled') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'new',
  `notes` text COLLATE utf8mb4_general_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_code` (`order_code`),
  KEY `user_id` (`user_id`),
  KEY `address_id` (`address_id`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`address_id`) REFERENCES `addresses` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (31,'INV-20260611221014-977',10,9,'Rendi','08974879695','Jl. Tambak Wedi Baru No. 14, Kenjeran','Kenjeran','Kota Surabaya','Jawa Timur','60126',120000.00,20000.00,NULL,NULL,140000.00,'qris',NULL,'Reguler','paid','processed','','2026-06-11 15:10:14','2026-06-11 16:05:05'),(33,'INV-20260612135036-441',11,10,'Renday','085612763182','Jl. Airlangga No. 45, Gubeng','Gubeng','Kota Surabaya','Jawa Timur','60281',60000.00,20000.00,'JNE127132718','2026-06-12 13:52:31',80000.00,'qris','JNE','Reguler','paid','completed','aku jawa','2026-06-12 06:50:36','2026-06-12 06:52:31'),(35,'INV-20261209091216-146',15,14,'Achmad Junaidi Syafaruddin','082337236078','Jl. Nusa indah no 27 Bangkalan','Bangkalan','Kabupaten Bangkalan','Jawa Timur','69112',60000.00,25000.00,NULL,NULL,85000.00,'cod',NULL,'Reguler (2-3 hari)','pending','new','','2026-12-09 02:12:16','2026-12-09 02:12:16');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payment_confirmations`
--

DROP TABLE IF EXISTS `payment_confirmations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payment_confirmations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `sender_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `bank_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `transfer_amount` decimal(12,2) NOT NULL,
  `proof_image` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `verification_status` enum('pending','verified','rejected') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `admin_notes` text COLLATE utf8mb4_general_ci,
  `verified_by` int DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `idx_payment_verified_by` (`verified_by`),
  CONSTRAINT `fk_payment_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payment_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payment_confirmations`
--

LOCK TABLES `payment_confirmations` WRITE;
/*!40000 ALTER TABLE `payment_confirmations` DISABLE KEYS */;
INSERT INTO `payment_confirmations` VALUES (6,31,'Rendi','QRIS',140000.00,'img_6a2ad038486ce5.14587751.jpg','verified','',1,'2026-06-11 23:05:07','2026-06-11 15:11:52'),(7,33,'Rendi','QRIS',80000.00,'img_6a2bac53828a14.37091708.jpg','verified','mbg',1,'2026-06-12 13:51:21','2026-06-12 06:50:59');
/*!40000 ALTER TABLE `payment_confirmations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_images`
--

DROP TABLE IF EXISTS `product_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_images` (
  `id` int NOT NULL AUTO_INCREMENT,
  `product_id` int NOT NULL,
  `image` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `is_primary` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `fk_product_images_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_images`
--

LOCK TABLES `product_images` WRITE;
/*!40000 ALTER TABLE `product_images` DISABLE KEYS */;
INSERT INTO `product_images` VALUES (1,8,'img_69d4b7c59be035.01897333.jpg',0,'2026-04-07 07:52:37'),(4,1,'img_6a0ba9a06de491.75948866.jpeg',1,'2026-05-19 00:06:56'),(5,7,'img_6a1e33a7111139.27977298.jpeg',1,'2026-06-02 01:36:39');
/*!40000 ALTER TABLE `product_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `brand_id` int NOT NULL,
  `category_id` int NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `slug` varchar(180) COLLATE utf8mb4_general_ci NOT NULL,
  `description` text COLLATE utf8mb4_general_ci NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `stock` int NOT NULL DEFAULT '0',
  `expired_date` date DEFAULT NULL,
  `sku` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `image` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `brand_id` (`brand_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `fk_products_brand` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,1,1,'Hydrating Glow Serum','hydrating-glow-serum','Serum ringan dengan hyaluronic acid untuk menjaga kelembapan kulit.',189000.00,49,NULL,'SERUM-001','img_6a1e38dce151e2.00761650.jpeg',1,'2026-04-05 05:26:39','2026-12-16 00:39:15'),(2,1,2,'Gentle Facial Cleanser','gentle-facial-cleanser','Cleanser lembut untuk mengangkat kotoran tanpa membuat kulit kering.',149000.00,60,NULL,'CLEANSER-001','img_6a1e38bca41a94.83663930.jpeg',1,'2026-04-05 05:26:39','2026-12-16 00:39:15'),(3,2,3,'Brightening Day Cream','brightening-day-cream','Krim siang dengan niacinamide untuk membantu kulit tampak cerah.',219000.00,35,NULL,'MOIST-001','img_6a1e34f60138d8.73099811.jpeg',1,'2026-04-05 05:26:39','2026-06-02 01:42:14'),(4,3,4,'Daily UV Shield SPF 50','daily-uv-shield-spf-50','Sunscreen nyaman untuk perlindungan harian dari sinar UV.',179000.00,40,NULL,'SUN-001','img_6a1e34db67a585.59768689.jpeg',1,'2026-04-05 05:26:39','2026-06-02 01:46:19'),(5,2,1,'Barrier Repair Serum','barrier-repair-serum','Serum untuk membantu memperkuat skin barrier.',205000.00,19,NULL,'SERUM-002','img_6a1e34c6e3f162.84380209.jpeg',1,'2026-04-05 05:26:39','2026-06-02 01:41:26'),(6,3,3,'Overnight Renewal Cream','overnight-renewal-cream','Night cream lembut untuk pemakaian malam hari.',239000.00,9,NULL,'MOIST-002','img_6a1e34737e0fd6.27525474.jpeg',1,'2026-04-05 05:26:39','2026-06-11 15:12:56'),(7,1,3,'hadalabo','hadalabo-1775540460','Hada Labo Gokujyun Ultimate Moisturizing (seri garis oranye/putih) adalah rangkaian skincare Jepang yang berfokus pada hidrasi intensif. Mengandung beberapa jenis Hyaluronic Acid untuk melembapkan, menghaluskan, dan menjaga elastisitas kulit tanpa alkohol, pewangi, atau pewarna. Teksturnya ringan, cepat meresap, dan aman untuk kulit sensitif.',60000.00,5,NULL,'MOIST-003','img_6a1e346040eca2.64578252.jpeg',1,'2026-04-07 05:41:00','2026-12-09 02:12:16'),(8,1,4,'Azarine Hydrasoothe Sunscreen Gel SPF 45 PA++++','azarine-hydrasoothe-sunscreen-gel-spf-45-pa-1775546859','Tabir surya dengan tekstur gel ringan berbasis air tanpa white cast, menjaga kulit tetap lembap dan terlindungi dari sinar UV.',120000.00,26,NULL,'SUNSCREEN-001','img_6a1e33df654861.39018212.jpeg',1,'2026-04-07 07:27:39','2026-06-11 15:10:14');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `provinces`
--

DROP TABLE IF EXISTS `provinces`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `provinces` (
  `id` int NOT NULL AUTO_INCREMENT,
  `code` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_provinces_code` (`code`),
  UNIQUE KEY `uk_provinces_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `provinces`
--

LOCK TABLES `provinces` WRITE;
/*!40000 ALTER TABLE `provinces` DISABLE KEYS */;
INSERT INTO `provinces` VALUES (1,'35','Jawa Timur','2026-12-09 01:54:21'),(2,'31','DKI Jakarta','2026-12-09 01:54:21'),(3,'32','Jawa Barat','2026-12-09 01:54:21'),(4,'33','Jawa Tengah','2026-12-09 01:54:21'),(5,'34','DI Yogyakarta','2026-12-09 01:54:21'),(6,'36','Banten','2026-12-09 01:54:21'),(7,'51','Bali','2026-12-09 01:54:21'),(8,'12','Sumatera Utara','2026-12-09 01:54:21'),(9,'73','Sulawesi Selatan','2026-12-09 01:54:21'),(10,'13','Sumatera Barat','2026-12-09 02:10:00'),(11,'16','Sumatera Selatan','2026-12-09 02:10:00'),(12,'14','Riau','2026-12-09 02:10:00'),(13,'18','Lampung','2026-12-09 02:10:00'),(14,'64','Kalimantan Timur','2026-12-09 02:10:00'),(15,'63','Kalimantan Selatan','2026-12-09 02:10:00'),(16,'71','Sulawesi Utara','2026-12-09 02:10:00'),(17,'52','Nusa Tenggara Barat','2026-12-09 02:10:00');
/*!40000 ALTER TABLE `provinces` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `setting_value` text COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'bank_name','BCA'),(2,'bank_account_name','PT Glowe Skincare'),(3,'bank_account_number','1234567890');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `shipping_rates`
--

DROP TABLE IF EXISTS `shipping_rates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `shipping_rates` (
  `id` int NOT NULL AUTO_INCREMENT,
  `city_id` int NOT NULL,
  `label` enum('Reguler','Express','Same Day','Kargo') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Reguler',
  `cost` decimal(12,2) NOT NULL,
  `estimated_days` varchar(30) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '2-3 hari',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_shipping_city_label` (`city_id`,`label`),
  KEY `idx_shipping_city` (`city_id`),
  CONSTRAINT `fk_shipping_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shipping_rates`
--

LOCK TABLES `shipping_rates` WRITE;
/*!40000 ALTER TABLE `shipping_rates` DISABLE KEYS */;
INSERT INTO `shipping_rates` VALUES (1,1,'Reguler',25000.00,'2-3 hari',1,'2026-12-09 01:54:22'),(2,2,'Reguler',25000.00,'2-4 hari',1,'2026-12-09 01:54:22'),(3,5,'Reguler',20000.00,'1-2 hari',1,'2026-12-09 01:54:22'),(4,5,'Express',32000.00,'1 hari',1,'2026-12-09 01:54:22'),(5,3,'Reguler',28000.00,'2-4 hari',1,'2026-12-09 01:54:22'),(6,4,'Reguler',30000.00,'3-5 hari',1,'2026-12-09 01:54:22'),(7,6,'Reguler',20000.00,'1-2 hari',1,'2026-12-09 01:54:22'),(8,7,'Reguler',22000.00,'1-3 hari',1,'2026-12-09 01:54:22'),(9,8,'Reguler',24000.00,'2-3 hari',1,'2026-12-09 01:54:22'),(10,9,'Reguler',35000.00,'2-4 hari',1,'2026-12-09 01:54:22'),(11,14,'Reguler',35000.00,'2-4 hari',1,'2026-12-09 01:54:22');
/*!40000 ALTER TABLE `shipping_rates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_movements`
--

DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_movements` (
  `id` int NOT NULL AUTO_INCREMENT,
  `product_id` int NOT NULL,
  `movement_type` enum('in','out','adjustment') COLLATE utf8mb4_general_ci NOT NULL,
  `qty` int NOT NULL,
  `note` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  KEY `idx_stock_movements_created_by` (`created_by`),
  CONSTRAINT `fk_stock_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_stock_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_movements`
--

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
INSERT INTO `stock_movements` VALUES (3,7,'out',1,'Pengurangan stok otomatis untuk order INV-20261209091216-146',15,'2026-12-09 02:12:16');
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `gender` enum('L','P') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `skin_type` enum('Normal','Kering','Berminyak','Kombinasi','Sensitif') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `role` enum('admin','user') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `reset_token` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reset_expires_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `uk_users_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Admin Glowe','adminglowe','admin@glowe.test','082337236078','P','1998-01-15','Normal','$2y$10$xo7EpdcguJ/buiAeYJEj2.SW8tiIA9gyFXCeWAUoaOBsGLETLbbNm','admin','2026-04-05 05:26:39','2026-04-05 06:26:50',NULL,NULL),(2,'zulian','zulian','zulian@gmail.com','081234567890','L','2003-05-10','Normal','$2y$10$7jMeKOSNxYXhK3TX5G2YOuU3FCvgUu6UXIawQohWHgaHTxmDDGh8.','user','2026-04-06 07:14:05','2026-04-06 07:14:05',NULL,NULL),(3,'kipli','kipli','kipli@gmail.com','081234567891','L','2003-07-20','Kombinasi','$2y$10$AxpQe3XjtPENd8TlMWHPaeFktolNT86Frmjr9l.Gy.PEe7Kr2qF/W','user','2026-04-07 02:18:14','2026-04-07 02:18:14',NULL,NULL),(4,'assep','assep','assep@gmail.com','083456789012','L','2002-11-12','Berminyak','$2y$10$EK0k54fWgxzN3TZSz7AFouBdNTh.jwDpqk7ciT9rEAtxWa5l9ANx6','user','2026-04-07 02:41:33','2026-04-07 02:41:33',NULL,NULL),(5,'Zulfikar Fauzi','zulfikar','kasazta@gmail.com','081234567892','L','2004-02-14','Normal','$2y$10$AOrZ27gT1AupTianCXVfDu3wN9nWzQ85L9rMdAcvLwTaqC/AaDM.q','user','2026-04-20 15:36:38','2026-04-20 15:36:38',NULL,NULL),(6,'Zulfikar Fauzi','zulvkr','zulvkr@gmail.com','085735514152','L','2004-03-01','Kombinasi','$2y$10$Wy.aGV6YD/Er1dRwQB/X4eU9viWVTng0WrPT7us885rGEvDqZO7J2','user','2026-05-04 19:03:42','2026-05-04 19:03:42',NULL,NULL),(7,'jihad','jihad','jihad@gmail.com','081234567893','L','2003-09-09','Normal','$2y$10$oQ23xbk2PDT/wXD.KKxLy.SO.J.UnAH1Ijg7y3cVjo6pZYOPLxz7C','user','2026-05-11 01:11:21','2026-06-02 00:55:22',NULL,NULL),(8,'Achmad Jihad','achmadjihad','achmadjihadfisabilillah123@gmail.com','085172280957','L','2003-10-05','Normal','$2y$10$nD/tIhf5TQRwbqsCdFz8JOpMlKFM7M8FYucNvZCBlfQkk0jXWscZa','user','2026-05-19 00:43:54','2026-06-02 01:00:33',NULL,NULL),(9,'jih','jihuser','jih@gmail.com','089445687897','P','2004-01-22','Sensitif','$2y$10$NtuuFfG.rU9M7cdqX/GV9OA7Wt8kpiG61RIYvccRDYAB64EjuOjr2','user','2026-06-02 00:24:31','2026-06-02 00:24:31',NULL,NULL),(10,'Rendi','rendi','rendiyf@gmail.com','08974879695','L','2003-08-17','Normal','$2y$10$h9hGrNk7sEQ0d8MIkVe8vucnQySk2TIz80/.BOzRnn8.79DP2DOya','user','2026-06-11 15:04:47','2026-06-11 15:04:47',NULL,NULL),(11,'Renday','renday','coba@gmail.com','085612763182','L','2003-04-12','Kering','$2y$10$LD7wH75zwMbblCoxi.rV/.gbsZMTFvneX3.5nJl7rdQZIQvdTcjny','user','2026-06-12 06:46:48','2026-06-12 06:47:16',NULL,NULL),(15,'Achmad Junaidi Syafaruddin','acjusy','ytta@gmail.com','082337236078','L','2009-02-09','Normal','$2y$10$kepOrFtIbYz4hN.nwcNKBusTBtsywFsemcF0fp1J7I.kj.kESdgC.','user','2026-12-09 02:01:07','2026-12-09 02:01:07',NULL,NULL),(22,'Nadia Putri','user_tes','usertest@beautycare.test','081234567890','P','2001-08-17','Normal','$2y$10$LCWoo.9FugaSL2QT0nTnTuhLMeCi52pjgkvo3JBGlLA6/YUJHoaY2','user','2026-12-16 12:18:56','2026-12-16 12:18:56',NULL,NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'glowe_ecommerce'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-16 19:18:56
