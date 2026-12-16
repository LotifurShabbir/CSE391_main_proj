-- Multi-Store Inventory & Asset Management System
-- Fresh export of: php artisan migrate:fresh --seed (generated 2026-12-16)
-- Import into an empty database: mysql -u root inventory_db < database/inventory_db.sql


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
DROP TABLE IF EXISTS `asset_loans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `asset_loans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` bigint unsigned NOT NULL,
  `store_id` bigint unsigned NOT NULL,
  `staff_user_id` bigint unsigned NOT NULL,
  `assigned_by` bigint unsigned NOT NULL,
  `loaned_at` datetime NOT NULL,
  `expected_return_date` date DEFAULT NULL,
  `returned_at` datetime DEFAULT NULL,
  `return_condition` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','returned') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `asset_loans_asset_id_foreign` (`asset_id`),
  KEY `asset_loans_store_id_foreign` (`store_id`),
  KEY `asset_loans_staff_user_id_foreign` (`staff_user_id`),
  KEY `asset_loans_assigned_by_foreign` (`assigned_by`),
  KEY `asset_loans_status_index` (`status`),
  CONSTRAINT `asset_loans_asset_id_foreign` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `asset_loans_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`),
  CONSTRAINT `asset_loans_staff_user_id_foreign` FOREIGN KEY (`staff_user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `asset_loans_store_id_foreign` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `asset_loans` WRITE;
/*!40000 ALTER TABLE `asset_loans` DISABLE KEYS */;
INSERT INTO `asset_loans` VALUES (1,8,1,4,2,'2026-11-01 10:30:00','2026-12-01','2026-11-13 10:30:00','Good','Assigned for daily store operations.','returned','2026-12-16 10:32:09','2026-12-16 10:32:09'),(2,2,1,4,2,'2026-11-25 10:30:00','2026-12-25',NULL,NULL,'Assigned for daily store operations.','active','2026-12-16 10:32:09','2026-12-16 10:32:09'),(3,5,1,4,2,'2026-12-07 10:30:00','2027-01-06',NULL,NULL,'Assigned for daily store operations.','active','2026-12-16 10:32:09','2026-12-16 10:32:09'),(4,14,2,5,3,'2026-12-02 10:30:00','2027-01-01',NULL,NULL,'Assigned for daily store operations.','active','2026-12-16 10:32:09','2026-12-16 10:32:09');
/*!40000 ALTER TABLE `asset_loans` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `asset_tag_sequences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `asset_tag_sequences` (
  `store_id` bigint unsigned NOT NULL,
  `last_number` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`store_id`),
  CONSTRAINT `asset_tag_sequences_store_id_foreign` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `asset_tag_sequences` WRITE;
/*!40000 ALTER TABLE `asset_tag_sequences` DISABLE KEYS */;
INSERT INTO `asset_tag_sequences` VALUES (1,12,'2026-12-16 10:32:06','2026-12-16 10:32:09'),(2,9,'2026-12-16 10:32:06','2026-12-16 10:32:09'),(3,8,'2026-12-16 10:32:06','2026-12-16 10:32:09');
/*!40000 ALTER TABLE `asset_tag_sequences` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `asset_transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `asset_transfers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` bigint unsigned NOT NULL,
  `from_store_id` bigint unsigned NOT NULL,
  `to_store_id` bigint unsigned NOT NULL,
  `initiated_by` bigint unsigned NOT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `status` enum('pending','accepted','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `initiated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `asset_transfers_asset_id_foreign` (`asset_id`),
  KEY `asset_transfers_from_store_id_foreign` (`from_store_id`),
  KEY `asset_transfers_to_store_id_foreign` (`to_store_id`),
  KEY `asset_transfers_initiated_by_foreign` (`initiated_by`),
  KEY `asset_transfers_reviewed_by_foreign` (`reviewed_by`),
  KEY `asset_transfers_status_index` (`status`),
  CONSTRAINT `asset_transfers_asset_id_foreign` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `asset_transfers_from_store_id_foreign` FOREIGN KEY (`from_store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `asset_transfers_initiated_by_foreign` FOREIGN KEY (`initiated_by`) REFERENCES `users` (`id`),
  CONSTRAINT `asset_transfers_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`),
  CONSTRAINT `asset_transfers_to_store_id_foreign` FOREIGN KEY (`to_store_id`) REFERENCES `stores` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `asset_transfers` WRITE;
/*!40000 ALTER TABLE `asset_transfers` DISABLE KEYS */;
/*!40000 ALTER TABLE `asset_transfers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `assets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `assets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `store_id` bigint unsigned NOT NULL,
  `department_id` bigint unsigned NOT NULL,
  `asset_tag` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `equipment_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `serial_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `model_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `manufacturer` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `purchase_price` decimal(12,2) DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `payment_voucher_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('available','on_loan','decommissioned') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available',
  `decommission_reason` text COLLATE utf8mb4_unicode_ci,
  `decommissioned_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `assets_asset_tag_unique` (`asset_tag`),
  KEY `assets_store_id_foreign` (`store_id`),
  KEY `assets_department_id_foreign` (`department_id`),
  KEY `assets_created_by_foreign` (`created_by`),
  KEY `assets_status_index` (`status`),
  CONSTRAINT `assets_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `assets_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  CONSTRAINT `assets_store_id_foreign` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `assets` WRITE;
/*!40000 ALTER TABLE `assets` DISABLE KEYS */;
INSERT INTO `assets` VALUES (1,1,1,'DHK-0001','Network switch (24-port)','FOC2231X0AB','WS-C2960X-24TS-L','Cisco',92500.00,'2023-02-14','PV-2023-0118','available',NULL,NULL,2,'2026-12-16 10:32:08','2026-12-16 10:32:08',NULL),(2,1,1,'DHK-0002','Laptop','DL5440-7HQ2KX3','Latitude 5440','Dell',118000.00,'2024-07-03','PV-2024-0412','on_loan',NULL,NULL,2,'2026-12-16 10:32:08','2026-12-16 10:32:09',NULL),(3,1,5,'DHK-0003','Laser printer','PHBQ8C1D2F','LaserJet Pro M404dn','HP',38500.00,'2023-05-22','PV-2023-0231','available',NULL,NULL,2,'2026-12-16 10:32:08','2026-12-16 10:32:08',NULL),(4,1,3,'DHK-0004','Desktop computer','8CG1234XYZ','EliteDesk 800 G6','HP',74000.00,'2022-11-09','PV-2022-0587','available',NULL,NULL,2,'2026-12-16 10:32:08','2026-12-16 10:32:08',NULL),(5,1,4,'DHK-0005','Barcode scanner','S21094523017','DS2208','Zebra',15800.00,'2024-01-18','PV-2024-0027','on_loan',NULL,NULL,2,'2026-12-16 10:32:08','2026-12-16 10:32:09',NULL),(6,1,2,'DHK-0006','POS receipt printer','X4RF019283','TM-T82X','Epson',22400.00,'2024-03-11','PV-2024-0133','available',NULL,NULL,2,'2026-12-16 10:32:08','2026-12-16 10:32:08',NULL),(7,1,3,'DHK-0007','Cash counting machine','GL800-55120','GFB-800','Glory',34000.00,'2022-08-25','PV-2022-0402','available',NULL,NULL,2,'2026-12-16 10:32:08','2026-12-16 10:32:08',NULL),(8,1,5,'DHK-0008','Multimedia projector','X5EB710245','EB-X51','Epson',61500.00,'2023-09-30','PV-2023-0506','available',NULL,NULL,2,'2026-12-16 10:32:08','2026-12-16 10:32:08',NULL),(9,1,1,'DHK-0009','UPS 1500VA','AS2204118832','SMT1500I','APC',52000.00,'2023-02-14','PV-2023-0118','available',NULL,NULL,2,'2026-12-16 10:32:08','2026-12-16 10:32:08',NULL),(10,1,2,'DHK-0010','Split air conditioner 1.5 ton',NULL,'FTKF50','Daikin',86000.00,'2021-04-17','PV-2021-0211','available',NULL,NULL,2,'2026-12-16 10:32:08','2026-12-16 10:32:08',NULL),(11,1,4,'DHK-0011','Electric forklift','8FBE15-60231','8FBE15','Toyota',2150000.00,'2021-10-05','PV-2021-0640','available',NULL,NULL,2,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(12,1,5,'DHK-0012','24\" LED monitor',NULL,'LS24C310','Samsung',NULL,NULL,NULL,'available',NULL,NULL,2,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(13,2,1,'CTG-0001','Laptop','PF4K2L9M','ThinkPad T14 Gen 4','Lenovo',124000.00,'2024-05-20','PV-2024-0301','available',NULL,NULL,3,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(14,2,4,'CTG-0002','Barcode scanner','S21094523388','DS2208','Zebra',15800.00,'2024-01-18','PV-2024-0028','on_loan',NULL,NULL,3,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(15,2,4,'CTG-0003','Pallet jack','JH22-118930','AM 22','Jungheinrich',48000.00,'2022-06-13','PV-2022-0344','available',NULL,NULL,3,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(16,2,1,'CTG-0004','Wi-Fi router','2236107004512','Archer AX55','TP-Link',11900.00,'2024-02-02','PV-2024-0061','available',NULL,NULL,3,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(17,2,2,'CTG-0005','CCTV IP camera','J12345678','DS-2CD1043G0-I','Hikvision',8700.00,'2023-08-08','PV-2023-0444','available',NULL,NULL,3,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(18,2,3,'CTG-0006','Fireproof safe','GDA-20931','Defender Aurum','Godrej',78000.00,'2021-12-01','PV-2021-0702','available',NULL,NULL,3,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(19,2,2,'CTG-0007','Display refrigerator','WT3D8-77120','WFC-3D8-GDEL','Walton',64500.00,'2023-03-27','PV-2023-0175','available',NULL,NULL,3,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(20,2,5,'CTG-0008','Photocopier','2PJ01577','imageRUNNER 2425','Canon',185000.00,'2022-02-16','PV-2022-0092','available',NULL,NULL,3,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(21,2,2,'CTG-0009','POS receipt printer','X4RF020117','TM-T82X','Epson',22400.00,'2024-03-11','PV-2024-0134','available',NULL,NULL,3,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(22,3,5,'SYL-0001','Desktop computer','8CG5678ABC','EliteDesk 800 G6','HP',74000.00,'2023-01-10','PV-2023-0012','available',NULL,NULL,1,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(23,3,1,'SYL-0002','Laptop','DL5440-9KM3RT1','Latitude 5440','Dell',118000.00,'2024-07-03','PV-2024-0413','available',NULL,NULL,1,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(24,3,1,'SYL-0003','Network switch (24-port)','FOC2231X0CD','WS-C2960X-24TS-L','Cisco',92500.00,'2023-02-14','PV-2023-0119','available',NULL,NULL,1,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(25,3,2,'SYL-0004','Split air conditioner 1.5 ton',NULL,'FTKF50','Daikin',86000.00,'2022-05-30','PV-2022-0290','available',NULL,NULL,1,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(26,3,3,'SYL-0005','Cash counting machine','GL800-55377','GFB-800','Glory',34000.00,'2023-11-21','PV-2023-0611','available',NULL,NULL,1,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(27,3,5,'SYL-0006','Laser printer','PHBQ9D4E5G','LaserJet Pro M404dn','HP',38500.00,'2023-05-22','PV-2023-0232','available',NULL,NULL,1,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(28,3,2,'SYL-0007','CCTV IP camera','J12345901','DS-2CD1043G0-I','Hikvision',8700.00,'2023-08-08','PV-2023-0445','available',NULL,NULL,1,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL),(29,3,5,'SYL-0008','Multimedia projector','X5EB700981','EB-X51','Epson',61500.00,'2019-06-15','PV-2019-0318','decommissioned','Lamp and main board failed; repair cost exceeds replacement value.','2026-11-06 10:32:09',1,'2026-12-16 10:32:09','2026-12-16 10:32:09',NULL);
/*!40000 ALTER TABLE `assets` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` bigint unsigned DEFAULT NULL,
  `store_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `action_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_asset_id_foreign` (`asset_id`),
  KEY `audit_logs_store_id_foreign` (`store_id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_action_type_index` (`action_type`),
  CONSTRAINT `audit_logs_asset_id_foreign` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE SET NULL,
  CONSTRAINT `audit_logs_store_id_foreign` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,1,1,2,'asset.created',NULL,'{\"store_id\": 1, \"asset_tag\": \"DHK-0001\", \"manufacturer\": \"Cisco\", \"model_number\": \"WS-C2960X-24TS-L\", \"department_id\": 1, \"purchase_date\": \"2023-02-14 00:00:00\", \"serial_number\": \"FOC2231X0AB\", \"equipment_name\": \"Network switch (24-port)\", \"purchase_price\": 92500, \"payment_voucher_number\": \"PV-2023-0118\"}','Created DHK-0001 — Network switch (24-port)','2026-12-16 10:32:08','2026-12-16 10:32:08'),(2,2,1,2,'asset.created',NULL,'{\"store_id\": 1, \"asset_tag\": \"DHK-0002\", \"manufacturer\": \"Dell\", \"model_number\": \"Latitude 5440\", \"department_id\": 1, \"purchase_date\": \"2024-07-03 00:00:00\", \"serial_number\": \"DL5440-7HQ2KX3\", \"equipment_name\": \"Laptop\", \"purchase_price\": 118000, \"payment_voucher_number\": \"PV-2024-0412\"}','Created DHK-0002 — Laptop','2026-12-16 10:32:08','2026-12-16 10:32:08'),(3,3,1,2,'asset.created',NULL,'{\"store_id\": 1, \"asset_tag\": \"DHK-0003\", \"manufacturer\": \"HP\", \"model_number\": \"LaserJet Pro M404dn\", \"department_id\": 5, \"purchase_date\": \"2023-05-22 00:00:00\", \"serial_number\": \"PHBQ8C1D2F\", \"equipment_name\": \"Laser printer\", \"purchase_price\": 38500, \"payment_voucher_number\": \"PV-2023-0231\"}','Created DHK-0003 — Laser printer','2026-12-16 10:32:08','2026-12-16 10:32:08'),(4,4,1,2,'asset.created',NULL,'{\"store_id\": 1, \"asset_tag\": \"DHK-0004\", \"manufacturer\": \"HP\", \"model_number\": \"EliteDesk 800 G6\", \"department_id\": 3, \"purchase_date\": \"2022-11-09 00:00:00\", \"serial_number\": \"8CG1234XYZ\", \"equipment_name\": \"Desktop computer\", \"purchase_price\": 74000, \"payment_voucher_number\": \"PV-2022-0587\"}','Created DHK-0004 — Desktop computer','2026-12-16 10:32:08','2026-12-16 10:32:08'),(5,5,1,2,'asset.created',NULL,'{\"store_id\": 1, \"asset_tag\": \"DHK-0005\", \"manufacturer\": \"Zebra\", \"model_number\": \"DS2208\", \"department_id\": 4, \"purchase_date\": \"2024-01-18 00:00:00\", \"serial_number\": \"S21094523017\", \"equipment_name\": \"Barcode scanner\", \"purchase_price\": 15800, \"payment_voucher_number\": \"PV-2024-0027\"}','Created DHK-0005 — Barcode scanner','2026-12-16 10:32:08','2026-12-16 10:32:08'),(6,6,1,2,'asset.created',NULL,'{\"store_id\": 1, \"asset_tag\": \"DHK-0006\", \"manufacturer\": \"Epson\", \"model_number\": \"TM-T82X\", \"department_id\": 2, \"purchase_date\": \"2024-03-11 00:00:00\", \"serial_number\": \"X4RF019283\", \"equipment_name\": \"POS receipt printer\", \"purchase_price\": 22400, \"payment_voucher_number\": \"PV-2024-0133\"}','Created DHK-0006 — POS receipt printer','2026-12-16 10:32:08','2026-12-16 10:32:08'),(7,7,1,2,'asset.created',NULL,'{\"store_id\": 1, \"asset_tag\": \"DHK-0007\", \"manufacturer\": \"Glory\", \"model_number\": \"GFB-800\", \"department_id\": 3, \"purchase_date\": \"2022-08-25 00:00:00\", \"serial_number\": \"GL800-55120\", \"equipment_name\": \"Cash counting machine\", \"purchase_price\": 34000, \"payment_voucher_number\": \"PV-2022-0402\"}','Created DHK-0007 — Cash counting machine','2026-12-16 10:32:08','2026-12-16 10:32:08'),(8,8,1,2,'asset.created',NULL,'{\"store_id\": 1, \"asset_tag\": \"DHK-0008\", \"manufacturer\": \"Epson\", \"model_number\": \"EB-X51\", \"department_id\": 5, \"purchase_date\": \"2023-09-30 00:00:00\", \"serial_number\": \"X5EB710245\", \"equipment_name\": \"Multimedia projector\", \"purchase_price\": 61500, \"payment_voucher_number\": \"PV-2023-0506\"}','Created DHK-0008 — Multimedia projector','2026-12-16 10:32:08','2026-12-16 10:32:08'),(9,9,1,2,'asset.created',NULL,'{\"store_id\": 1, \"asset_tag\": \"DHK-0009\", \"manufacturer\": \"APC\", \"model_number\": \"SMT1500I\", \"department_id\": 1, \"purchase_date\": \"2023-02-14 00:00:00\", \"serial_number\": \"AS2204118832\", \"equipment_name\": \"UPS 1500VA\", \"purchase_price\": 52000, \"payment_voucher_number\": \"PV-2023-0118\"}','Created DHK-0009 — UPS 1500VA','2026-12-16 10:32:08','2026-12-16 10:32:08'),(10,10,1,2,'asset.created',NULL,'{\"store_id\": 1, \"asset_tag\": \"DHK-0010\", \"manufacturer\": \"Daikin\", \"model_number\": \"FTKF50\", \"department_id\": 2, \"purchase_date\": \"2021-04-17 00:00:00\", \"serial_number\": null, \"equipment_name\": \"Split air conditioner 1.5 ton\", \"purchase_price\": 86000, \"payment_voucher_number\": \"PV-2021-0211\"}','Created DHK-0010 — Split air conditioner 1.5 ton','2026-12-16 10:32:08','2026-12-16 10:32:08'),(11,11,1,2,'asset.created',NULL,'{\"store_id\": 1, \"asset_tag\": \"DHK-0011\", \"manufacturer\": \"Toyota\", \"model_number\": \"8FBE15\", \"department_id\": 4, \"purchase_date\": \"2021-10-05 00:00:00\", \"serial_number\": \"8FBE15-60231\", \"equipment_name\": \"Electric forklift\", \"purchase_price\": 2150000, \"payment_voucher_number\": \"PV-2021-0640\"}','Created DHK-0011 — Electric forklift','2026-12-16 10:32:09','2026-12-16 10:32:09'),(12,12,1,2,'asset.created',NULL,'{\"store_id\": 1, \"asset_tag\": \"DHK-0012\", \"manufacturer\": \"Samsung\", \"model_number\": \"LS24C310\", \"department_id\": 5, \"purchase_date\": null, \"serial_number\": null, \"equipment_name\": \"24\\\" LED monitor\", \"purchase_price\": null, \"payment_voucher_number\": null}','Created DHK-0012 — 24\" LED monitor','2026-12-16 10:32:09','2026-12-16 10:32:09'),(13,13,2,3,'asset.created',NULL,'{\"store_id\": 2, \"asset_tag\": \"CTG-0001\", \"manufacturer\": \"Lenovo\", \"model_number\": \"ThinkPad T14 Gen 4\", \"department_id\": 1, \"purchase_date\": \"2024-05-20 00:00:00\", \"serial_number\": \"PF4K2L9M\", \"equipment_name\": \"Laptop\", \"purchase_price\": 124000, \"payment_voucher_number\": \"PV-2024-0301\"}','Created CTG-0001 — Laptop','2026-12-16 10:32:09','2026-12-16 10:32:09'),(14,14,2,3,'asset.created',NULL,'{\"store_id\": 2, \"asset_tag\": \"CTG-0002\", \"manufacturer\": \"Zebra\", \"model_number\": \"DS2208\", \"department_id\": 4, \"purchase_date\": \"2024-01-18 00:00:00\", \"serial_number\": \"S21094523388\", \"equipment_name\": \"Barcode scanner\", \"purchase_price\": 15800, \"payment_voucher_number\": \"PV-2024-0028\"}','Created CTG-0002 — Barcode scanner','2026-12-16 10:32:09','2026-12-16 10:32:09'),(15,15,2,3,'asset.created',NULL,'{\"store_id\": 2, \"asset_tag\": \"CTG-0003\", \"manufacturer\": \"Jungheinrich\", \"model_number\": \"AM 22\", \"department_id\": 4, \"purchase_date\": \"2022-06-13 00:00:00\", \"serial_number\": \"JH22-118930\", \"equipment_name\": \"Pallet jack\", \"purchase_price\": 48000, \"payment_voucher_number\": \"PV-2022-0344\"}','Created CTG-0003 — Pallet jack','2026-12-16 10:32:09','2026-12-16 10:32:09'),(16,16,2,3,'asset.created',NULL,'{\"store_id\": 2, \"asset_tag\": \"CTG-0004\", \"manufacturer\": \"TP-Link\", \"model_number\": \"Archer AX55\", \"department_id\": 1, \"purchase_date\": \"2024-02-02 00:00:00\", \"serial_number\": \"2236107004512\", \"equipment_name\": \"Wi-Fi router\", \"purchase_price\": 11900, \"payment_voucher_number\": \"PV-2024-0061\"}','Created CTG-0004 — Wi-Fi router','2026-12-16 10:32:09','2026-12-16 10:32:09'),(17,17,2,3,'asset.created',NULL,'{\"store_id\": 2, \"asset_tag\": \"CTG-0005\", \"manufacturer\": \"Hikvision\", \"model_number\": \"DS-2CD1043G0-I\", \"department_id\": 2, \"purchase_date\": \"2023-08-08 00:00:00\", \"serial_number\": \"J12345678\", \"equipment_name\": \"CCTV IP camera\", \"purchase_price\": 8700, \"payment_voucher_number\": \"PV-2023-0444\"}','Created CTG-0005 — CCTV IP camera','2026-12-16 10:32:09','2026-12-16 10:32:09'),(18,18,2,3,'asset.created',NULL,'{\"store_id\": 2, \"asset_tag\": \"CTG-0006\", \"manufacturer\": \"Godrej\", \"model_number\": \"Defender Aurum\", \"department_id\": 3, \"purchase_date\": \"2021-12-01 00:00:00\", \"serial_number\": \"GDA-20931\", \"equipment_name\": \"Fireproof safe\", \"purchase_price\": 78000, \"payment_voucher_number\": \"PV-2021-0702\"}','Created CTG-0006 — Fireproof safe','2026-12-16 10:32:09','2026-12-16 10:32:09'),(19,19,2,3,'asset.created',NULL,'{\"store_id\": 2, \"asset_tag\": \"CTG-0007\", \"manufacturer\": \"Walton\", \"model_number\": \"WFC-3D8-GDEL\", \"department_id\": 2, \"purchase_date\": \"2023-03-27 00:00:00\", \"serial_number\": \"WT3D8-77120\", \"equipment_name\": \"Display refrigerator\", \"purchase_price\": 64500, \"payment_voucher_number\": \"PV-2023-0175\"}','Created CTG-0007 — Display refrigerator','2026-12-16 10:32:09','2026-12-16 10:32:09'),(20,20,2,3,'asset.created',NULL,'{\"store_id\": 2, \"asset_tag\": \"CTG-0008\", \"manufacturer\": \"Canon\", \"model_number\": \"imageRUNNER 2425\", \"department_id\": 5, \"purchase_date\": \"2022-02-16 00:00:00\", \"serial_number\": \"2PJ01577\", \"equipment_name\": \"Photocopier\", \"purchase_price\": 185000, \"payment_voucher_number\": \"PV-2022-0092\"}','Created CTG-0008 — Photocopier','2026-12-16 10:32:09','2026-12-16 10:32:09'),(21,21,2,3,'asset.created',NULL,'{\"store_id\": 2, \"asset_tag\": \"CTG-0009\", \"manufacturer\": \"Epson\", \"model_number\": \"TM-T82X\", \"department_id\": 2, \"purchase_date\": \"2024-03-11 00:00:00\", \"serial_number\": \"X4RF020117\", \"equipment_name\": \"POS receipt printer\", \"purchase_price\": 22400, \"payment_voucher_number\": \"PV-2024-0134\"}','Created CTG-0009 — POS receipt printer','2026-12-16 10:32:09','2026-12-16 10:32:09'),(22,22,3,1,'asset.created',NULL,'{\"store_id\": 3, \"asset_tag\": \"SYL-0001\", \"manufacturer\": \"HP\", \"model_number\": \"EliteDesk 800 G6\", \"department_id\": 5, \"purchase_date\": \"2023-01-10 00:00:00\", \"serial_number\": \"8CG5678ABC\", \"equipment_name\": \"Desktop computer\", \"purchase_price\": 74000, \"payment_voucher_number\": \"PV-2023-0012\"}','Created SYL-0001 — Desktop computer','2026-12-16 10:32:09','2026-12-16 10:32:09'),(23,23,3,1,'asset.created',NULL,'{\"store_id\": 3, \"asset_tag\": \"SYL-0002\", \"manufacturer\": \"Dell\", \"model_number\": \"Latitude 5440\", \"department_id\": 1, \"purchase_date\": \"2024-07-03 00:00:00\", \"serial_number\": \"DL5440-9KM3RT1\", \"equipment_name\": \"Laptop\", \"purchase_price\": 118000, \"payment_voucher_number\": \"PV-2024-0413\"}','Created SYL-0002 — Laptop','2026-12-16 10:32:09','2026-12-16 10:32:09'),(24,24,3,1,'asset.created',NULL,'{\"store_id\": 3, \"asset_tag\": \"SYL-0003\", \"manufacturer\": \"Cisco\", \"model_number\": \"WS-C2960X-24TS-L\", \"department_id\": 1, \"purchase_date\": \"2023-02-14 00:00:00\", \"serial_number\": \"FOC2231X0CD\", \"equipment_name\": \"Network switch (24-port)\", \"purchase_price\": 92500, \"payment_voucher_number\": \"PV-2023-0119\"}','Created SYL-0003 — Network switch (24-port)','2026-12-16 10:32:09','2026-12-16 10:32:09'),(25,25,3,1,'asset.created',NULL,'{\"store_id\": 3, \"asset_tag\": \"SYL-0004\", \"manufacturer\": \"Daikin\", \"model_number\": \"FTKF50\", \"department_id\": 2, \"purchase_date\": \"2022-05-30 00:00:00\", \"serial_number\": null, \"equipment_name\": \"Split air conditioner 1.5 ton\", \"purchase_price\": 86000, \"payment_voucher_number\": \"PV-2022-0290\"}','Created SYL-0004 — Split air conditioner 1.5 ton','2026-12-16 10:32:09','2026-12-16 10:32:09'),(26,26,3,1,'asset.created',NULL,'{\"store_id\": 3, \"asset_tag\": \"SYL-0005\", \"manufacturer\": \"Glory\", \"model_number\": \"GFB-800\", \"department_id\": 3, \"purchase_date\": \"2023-11-21 00:00:00\", \"serial_number\": \"GL800-55377\", \"equipment_name\": \"Cash counting machine\", \"purchase_price\": 34000, \"payment_voucher_number\": \"PV-2023-0611\"}','Created SYL-0005 — Cash counting machine','2026-12-16 10:32:09','2026-12-16 10:32:09'),(27,27,3,1,'asset.created',NULL,'{\"store_id\": 3, \"asset_tag\": \"SYL-0006\", \"manufacturer\": \"HP\", \"model_number\": \"LaserJet Pro M404dn\", \"department_id\": 5, \"purchase_date\": \"2023-05-22 00:00:00\", \"serial_number\": \"PHBQ9D4E5G\", \"equipment_name\": \"Laser printer\", \"purchase_price\": 38500, \"payment_voucher_number\": \"PV-2023-0232\"}','Created SYL-0006 — Laser printer','2026-12-16 10:32:09','2026-12-16 10:32:09'),(28,28,3,1,'asset.created',NULL,'{\"store_id\": 3, \"asset_tag\": \"SYL-0007\", \"manufacturer\": \"Hikvision\", \"model_number\": \"DS-2CD1043G0-I\", \"department_id\": 2, \"purchase_date\": \"2023-08-08 00:00:00\", \"serial_number\": \"J12345901\", \"equipment_name\": \"CCTV IP camera\", \"purchase_price\": 8700, \"payment_voucher_number\": \"PV-2023-0445\"}','Created SYL-0007 — CCTV IP camera','2026-12-16 10:32:09','2026-12-16 10:32:09'),(29,29,3,1,'asset.created',NULL,'{\"store_id\": 3, \"asset_tag\": \"SYL-0008\", \"manufacturer\": \"Epson\", \"model_number\": \"EB-X51\", \"department_id\": 5, \"purchase_date\": \"2019-06-15 00:00:00\", \"serial_number\": \"X5EB700981\", \"equipment_name\": \"Multimedia projector\", \"purchase_price\": 61500, \"payment_voucher_number\": \"PV-2019-0318\"}','Created SYL-0008 — Multimedia projector','2026-12-16 10:32:09','2026-12-16 10:32:09'),(30,29,3,1,'asset.decommissioned','{\"status\": \"available\"}','{\"status\": \"decommissioned\"}','Decommissioned SYL-0008: Lamp and main board failed; repair cost exceeds replacement value.','2026-12-16 10:32:09','2026-12-16 10:32:09'),(31,8,1,2,'loan.created',NULL,NULL,'Loaned DHK-0008 to Nusrat Jahan','2026-12-16 10:32:09','2026-12-16 10:32:09'),(32,8,1,2,'loan.returned',NULL,NULL,'Nusrat Jahan returned DHK-0008 (condition: Good)','2026-12-16 10:32:09','2026-12-16 10:32:09'),(33,2,1,2,'loan.created',NULL,NULL,'Loaned DHK-0002 to Nusrat Jahan','2026-12-16 10:32:09','2026-12-16 10:32:09'),(34,5,1,2,'loan.created',NULL,NULL,'Loaned DHK-0005 to Nusrat Jahan','2026-12-16 10:32:09','2026-12-16 10:32:09'),(35,14,2,3,'loan.created',NULL,NULL,'Loaned CTG-0002 to Tanvir Hasan','2026-12-16 10:32:09','2026-12-16 10:32:09');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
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
DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `departments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `departments_name_unique` (`name`),
  KEY `departments_created_by_foreign` (`created_by`),
  CONSTRAINT `departments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` VALUES (1,'IT & Networking',1,1,'2026-12-16 10:32:08','2026-12-16 10:32:08'),(2,'Operations',1,1,'2026-12-16 10:32:08','2026-12-16 10:32:08'),(3,'Finance & Accounts',1,1,'2026-12-16 10:32:08','2026-12-16 10:32:08'),(4,'Logistics & Warehouse',1,1,'2026-12-16 10:32:08','2026-12-16 10:32:08'),(5,'Administration',1,1,'2026-12-16 10:32:08','2026-12-16 10:32:08');
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000001_create_cache_table',1),(2,'0001_01_01_000002_create_jobs_table',1),(3,'2026_12_07_000001_create_roles_table',1),(4,'2026_12_07_000002_create_stores_table',1),(5,'2026_12_07_000003_create_users_table',1),(6,'2026_12_07_000004_create_departments_table',1),(7,'2026_12_07_000005_create_asset_tag_sequences_table',1),(8,'2026_12_07_000006_create_assets_table',1),(9,'2026_12_07_000007_create_asset_loans_table',1),(10,'2026_12_07_000008_create_asset_transfers_table',1),(11,'2026_12_07_000009_create_audit_logs_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `role_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_role_code_unique` (`role_code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'hq_admin','Main Office / HQ','Full access to all stores, users, departments and assets.','2026-12-16 10:32:06','2026-12-16 10:32:06'),(2,'store_manager','Local Store Manager','Manages assets, staff, loans and transfers for their own store.','2026-12-16 10:32:06','2026-12-16 10:32:06'),(3,'store_staff','Store-Level Staff','Views assets loaned to them and their loan history.','2026-12-16 10:32:06','2026-12-16 10:32:06');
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
DROP TABLE IF EXISTS `stores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stores` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `store_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stores_store_code_unique` (`store_code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `stores` WRITE;
/*!40000 ALTER TABLE `stores` DISABLE KEYS */;
INSERT INTO `stores` VALUES (1,'DHK','Dhaka Main Branch','Motijheel, Dhaka',1,'2026-12-16 10:32:06','2026-12-16 10:32:06'),(2,'CTG','Chattogram Branch','Agrabad, Chattogram',1,'2026-12-16 10:32:06','2026-12-16 10:32:06'),(3,'SYL','Sylhet Branch','Zindabazar, Sylhet',1,'2026-12-16 10:32:06','2026-12-16 10:32:06');
/*!40000 ALTER TABLE `stores` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `role_id` bigint unsigned NOT NULL,
  `store_id` bigint unsigned DEFAULT NULL,
  `employee_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_id_foreign` (`role_id`),
  KEY `users_store_id_foreign` (`store_id`),
  CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
  CONSTRAINT `users_store_id_foreign` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,1,NULL,'HQ-001','HQ Administrator','hq@inventory.test','$2y$12$eaZxOVs4X12JwAJWlpVwauoHWDTJ6gdI2.PGonHSxuExo8JG5ZwmG',1,NULL,'2026-12-16 10:32:07','2026-12-16 10:32:07'),(2,2,1,'DHK-M01','Rahim Uddin','manager.dhk@inventory.test','$2y$12$WDJxMaowxwVCqBtpRecMwuRHnrtK/8QsUj9SjfxBGidtUhedngD3C',1,NULL,'2026-12-16 10:32:07','2026-12-16 10:32:07'),(3,2,2,'CTG-M01','Karim Chowdhury','manager.ctg@inventory.test','$2y$12$p76lfUd5o9NM6VR5sV1ZSue8baM9k1CIFNUrRN5k3OqCuzvE8vWyq',1,NULL,'2026-12-16 10:32:07','2026-12-16 10:32:07'),(4,3,1,'DHK-S01','Nusrat Jahan','staff.dhk@inventory.test','$2y$12$JMIpsLRcLrOsEXMH8G.WTetQ48a0YSuW4LSQyPnm9XTTlcvxb.20a',1,NULL,'2026-12-16 10:32:08','2026-12-16 10:32:08'),(5,3,2,'CTG-S01','Tanvir Hasan','staff.ctg@inventory.test','$2y$12$RIc3UopkivqQgqcOJWVmX.dwie9NX6tQ1bCTAxfqQEiHY9c0P//km',1,NULL,'2026-12-16 10:32:08','2026-12-16 10:32:08'),(6,3,1,'DHK-S02','Farhana Akter','pending.staff@inventory.test','$2y$12$BWenw2ehZt8EYIwpP2pBCe3oxNrHi23.ya2zaeeYm1HQGxUEuRgaO',0,NULL,'2026-12-16 10:32:08','2026-12-16 10:32:08');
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

