-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: mrc_uvri_lab_audit
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `lab_records`
--

DROP TABLE IF EXISTS `lab_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lab_records` (
  `record_id` int(11) NOT NULL AUTO_INCREMENT,
  `participant_name` varchar(100) NOT NULL,
  `participant_id` varchar(100) DEFAULT NULL,
  `telephone` varchar(100) DEFAULT NULL,
  `clinician_id` varchar(100) DEFAULT NULL,
  `lab_tech_id` varchar(100) DEFAULT NULL,
  `senior_tech_id` varchar(100) DEFAULT NULL,
  `doctor_id` varchar(100) DEFAULT NULL,
  `clinical_notes` text DEFAULT NULL,
  `test_results` text DEFAULT NULL,
  `tested_at` datetime DEFAULT NULL,
  `generated_report` text DEFAULT NULL,
  `report_generated_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `status` enum('Initiated','Tested','Report Generated','Completed') DEFAULT 'Initiated',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`record_id`),
  KEY `clinician_id` (`clinician_id`),
  KEY `lab_tech_id` (`lab_tech_id`),
  KEY `senior_tech_id` (`senior_tech_id`),
  KEY `doctor_id` (`doctor_id`),
  CONSTRAINT `lab_records_ibfk_1` FOREIGN KEY (`clinician_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `lab_records_ibfk_2` FOREIGN KEY (`lab_tech_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `lab_records_ibfk_3` FOREIGN KEY (`senior_tech_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `lab_records_ibfk_4` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lab_records`
--

LOCK TABLES `lab_records` WRITE;
/*!40000 ALTER TABLE `lab_records` DISABLE KEYS */;
INSERT INTO `lab_records` VALUES (14,'','PT-0001','0771234567','MRC-CLIN-01',NULL,NULL,NULL,'Initial audit record for testing the pipeline.',NULL,NULL,NULL,NULL,NULL,'Initiated','2026-08-10 13:03:43');
/*!40000 ALTER TABLE `lab_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `user_id` varchar(100) NOT NULL,
  `username` varchar(100) NOT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` varchar(100) NOT NULL,
  `mfa_secret` varchar(6) NOT NULL,
  `mfa_code` varchar(6) DEFAULT NULL,
  `mfa_code_expires` int(11) DEFAULT NULL,
  `totp_secret` varchar(64) DEFAULT NULL,
  `totp_enabled` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES ('Admin','kevin N',NULL,'$2y$10$.Pr9zis0oYEd1CsmYMQ18OeUWzOG9Mrw3C4isG6dbklwHuGICtxKm','Admin','767183',NULL,NULL,NULL,0),('clin','penn',NULL,'$2y$10$H4K8NYmjxMeR9CiM9dp8ueq6ODdW2GtwWR9bnNQjXO4r.v6mgbrce','Clinician','623031',NULL,NULL,NULL,0),('CLIN09','NAKABIRI',NULL,'$2y$10$YD8HPj.UZjALp3n6mI/0xOt4fzj.Ehm4ia0OoFQ402jLZ5aU5kBFS','Clinician','228197',NULL,NULL,NULL,0),('clin1','pen',NULL,'$2y$10$ppSmSFYZdC.e3FMQD32JG.cU5MBkCJe.4k9IDemLdd4pWRTc9FvMa','Clinician','197682','871349',1786439831,NULL,0),('clin3','Nambooze Anna',NULL,'$2y$10$U8WtRjItgzDWKI6bylOwX.4TLhkRFiuvr8zPTkEBW3XFcjfOY/l/.','Clinician','195679',NULL,NULL,NULL,0),('clin4','Dan',NULL,'$2y$10$hv6AwHN9mGKkz9VLfIGsduNc4Qcpj5dK0SkRVEzdaYsxPsvyeD2Hu','Clinician','284566',NULL,NULL,NULL,0),('clininian2','pen',NULL,'$2y$10$aU5XLUPmjTMRi7xE21SfpOfM6urlaTrZxoVlN9sD/eL5/rer.7uje','Clinician','542303',NULL,NULL,NULL,0),('doctor','Gloria',NULL,'$2y$10$eLg1Avmeq2Gwmh8QecCDi.fp7o9J3lAP9SG41hMH5LSa4cJsHlejC','Doctor','467859',NULL,NULL,NULL,0),('doctor1','mercy',NULL,'$2y$10$eGzhE11z0.lL5eWj2yrX8.2GFnHlI2bGPsyufc.vnRgfBRNnTnRjG','Doctor','746530',NULL,NULL,NULL,0),('headsoflab','Kwagalakwe Rhonitah',NULL,'$2y$10$fllhIRQiadeWdbX4oTTE7O06xjZoN5qkDvC/4aALqhK.TDH0Niec6','Head of Labs','402566',NULL,NULL,NULL,0),('labmanager','pie',NULL,'$2y$10$zUJd1aXvxVN3k2zkoUHCG.9Y.lVhMjHo3WO4XiJ.hIc64chjR5rj.','Lab Manager','186858',NULL,NULL,NULL,0),('labmannager1','lam',NULL,'$2y$10$ngWouG4JAcu92kWak5DpxO65Z5nFl3y0k.FrQv6nYVImuJaj0RlJq','Lab Manager','118761',NULL,NULL,NULL,0),('labtech1','anie',NULL,'$2y$10$ObwT1ZPAdz/YXE4CtwqpBO195uPNDgtVzbjgL9PnAcXK.9KUPLFrO','Lab Technologist','406460',NULL,NULL,NULL,0),('labtechnologist','micheal','0765576502','$2y$10$eDLShfjqHTsyGVXbL1fomuoIrtbf52Hhg2CvK1AW4CJjWU9ecTH8u','Lab Technologist','148662',NULL,NULL,NULL,0),('MRC-ADM-01','Admin','+256712345606','$2y$10$rHf9LonYabd/9r0qzcBvXuV0I0NG/dfjpCg5Q9hDwLYgETNRU69KC','Admin','999999',NULL,NULL,NULL,0),('MRC-CLIN-01','Dr. Alice','0788 123 456','$2y$10$3eNuTL/hqkeNKdMKgirtPOCvgxjLC9Mh.Uy8Zenib2fynw90YcmU2','Clinician','123456',NULL,NULL,NULL,0),('MRC-DOC-01','Dr. Dave',NULL,'$2y$10$3eNuTL/hqkeNKdMKgirtPOCvgxjLC9Mh.Uy8Zenib2fynw90YcmU2','Doctor','333444',NULL,NULL,NULL,0),('MRC-MGR-01','Manager Mary',NULL,'$2y$10$Vioe0ym3Zlvyp6ZMifKDy.asrJSA.9UFrZNpk9sTUD3Ff9zWCLJOO','Lab Manager','555666',NULL,NULL,NULL,0),('MRC-SEN-01','Senior Sara',NULL,'$2y$10$3eNuTL/hqkeNKdMKgirtPOCvgxjLC9Mh.Uy8Zenib2fynw90YcmU2','Senior Lab Technologist','111222',NULL,NULL,NULL,0),('MRC-TECH-01','Tech Bob','+256712345602','$2y$10$3eNuTL/hqkeNKdMKgirtPOCvgxjLC9Mh.Uy8Zenib2fynw90YcmU2','Lab Technologist','654321','704127',1786440256,NULL,0),('mrcc','klin',NULL,'$2y$10$ht5wVlSCBocym6j21od07eM0kMy6jSfMUYo.xd1OhXSzTQFC7nH1W','Clinician','631327',NULL,NULL,NULL,0),('mrcclininian001','klin',NULL,'$2y$10$tFhSUvv0MP5PYqkCMt9Wd.SUo.Jrf9Pcr529P2THldKNCnrRyW.5q','Clinician','875425',NULL,NULL,NULL,0),('seniorlabtech','joe',NULL,'$2y$10$YgOkombC.sEvoPadaekeWODq8EsfP6RPM0VsnxjkOpSJQ7qMIAQTS','Senior Lab Technologist','760136','701563',1786446764,NULL,0),('seniortech1','joe',NULL,'$2y$10$V48GBxFyqUqIQ7kJcD4F8ezu9P1nG32UGorem4iOUtpfyQKAzbWWC','Senior Lab Technologist','244477',NULL,NULL,NULL,0);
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

-- Dump completed on 2026-08-11 14:20:46
