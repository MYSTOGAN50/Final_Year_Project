-- MySQL dump 10.13  Distrib 8.0.29, for Win64 (x86_64)
--
-- Host: localhost    Database: banking_management
-- ------------------------------------------------------
-- Server version	8.0.29

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `acc_types`
--

DROP TABLE IF EXISTS `acc_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `acc_types` (
  `acctype_id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `description` longtext NOT NULL,
  `rate` varchar(200) NOT NULL,
  `code` varchar(200) NOT NULL,
  PRIMARY KEY (`acctype_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `acc_types`
--

LOCK TABLES `acc_types` WRITE;
/*!40000 ALTER TABLE `acc_types` DISABLE KEYS */;
INSERT INTO `acc_types` VALUES (1,'Savings','<p>Savings accounts&nbsp;are typically the first official bank account anybody opens. Children may open an account with a parent to begin a pattern of saving. Teenagers open accounts to stash cash earned&nbsp;from a first job&nbsp;or household chores.</p...','20','ACC-CAT-4EZFO'),(2,'Retirement','<p>Retirement accounts&nbsp;offer&nbsp;tax advantages. In very general terms, you get to&nbsp;avoid paying income tax on interest&nbsp;you earn from a savings account or CD each year. But you may have to pay taxes on those earnings at a later date. Still...','10','ACC-CAT-1QYDV'),(4,'Recurring Deposit','<p><strong>Recurring deposit account or RD account</strong> is opened by those who want to save certain amount of money regularly for a certain period of time and earn a higher interest rate.&nbsp;In RD&nbsp;account a&nbsp;fixed amount is deposited&nbsp;...','15','ACC-CAT-VBQLE'),(5,'Fixed Deposit Account','<p>In <strong>Fixed Deposit Account</strong> (also known as <strong>FD Account</strong>), a particular sum of money is deposited in a bank for specific&nbsp;period of time. It&rsquo;s one time deposit and one time take away (withdraw) account.&nbsp;The m...','40','ACC-CAT-A86GO'),(7,'Current Account','<p><strong>Current account</strong> is mainly for business persons, firms, companies, public enterprises etc and are never used for the purpose of investment or savings.These deposits are the most liquid deposits and there are no limits for number of tra...','20','ACC-CAT-4O8QW');
/*!40000 ALTER TABLE `acc_types` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `admin`
--

DROP TABLE IF EXISTS `admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin` (
  `admin_id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `age` int DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `address` text,
  `fullname` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `idx_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin`
--

LOCK TABLES `admin` WRITE;
/*!40000 ALTER TABLE `admin` DISABLE KEYS */;
INSERT INTO `admin` VALUES (1,'Admin_01','$2y$10$oiXckL./9wt7pTDA6SeG9uypJ6gMtGlfH4e6efKzMN9YaK94GpoYe','Male','1234567890',28,'2003-07-03','Ghy','Ritam Ozah'),(2,'Admin_02','$2y$10$f13Lf.88bFJIt7.pd5RYdOen/yBbZ91Iliawo8QnxGzGE8KUBURWS','Male','1234567890',25,'2004-08-31','Kharguli','Partha Kalita'),(3,'Admin_03','$2y$10$po01Or7RzszSW/iWxLWc..qVhN0F7c7ViTWKL80E568p0U1I7lfuq','Male','1234567890',25,'2004-02-26','Rajgarh','Bhargav Choudhury');
/*!40000 ALTER TABLE `admin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bank_accounts`
--

DROP TABLE IF EXISTS `bank_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bank_accounts` (
  `account_id` int NOT NULL AUTO_INCREMENT,
  `acc_name` varchar(200) NOT NULL,
  `account_number` varchar(200) NOT NULL,
  `acc_type` varchar(200) NOT NULL,
  `acc_rates` varchar(200) NOT NULL,
  `acc_amount` varchar(200) NOT NULL,
  `client_id` varchar(200) NOT NULL,
  `client_name` varchar(200) NOT NULL,
  `client_phone` varchar(200) NOT NULL,
  `client_email` varchar(200) NOT NULL,
  `client_adr` varchar(200) NOT NULL,
  `created_at` timestamp(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`account_id`)
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bank_accounts`
--

LOCK TABLES `bank_accounts` WRITE;
/*!40000 ALTER TABLE `bank_accounts` DISABLE KEYS */;
INSERT INTO `bank_accounts` VALUES (31,'Zach','648430749','Current Account','20','45','iBank-CLIENT-2003','Zach','1234567890','xyz@gmail.com','GHY','2024-12-29 09:27:23.693070'),(32,'Zach','884237933','Savings','20','565','iBank-CLIENT-2003','Zach','1234567890','xyz@gmail.com','GHY','2024-12-29 09:24:23.586415'),(33,'Zach','847554479','Recurring Deposit','15','5','iBank-CLIENT-2003','Zach','1234567890','xyz@gmail.com','GHY','2024-12-18 06:41:56.480260'),(34,'Zach','815960362','Fixed Deposit Account','40','217','iBank-CLIENT-2003','Zach','1234567890','xyz@gmail.com','GHY','2025-01-01 11:34:35.159925'),(35,'Manisha ','579388702','Savings','20','2312','iBank-CLIENT-7409','Manisha Kumari','1234567890','mk@gmail.com','GHY','2025-01-01 11:57:35.678480'),(36,'Manisha','189864160','Current Account','20','45','iBank-CLIENT-7409','Manisha Kumari','1234567890','mk@gmail.com','GHY','2024-12-16 00:05:32.204195'),(40,'Manisha (R)','408634542','Retirement','10','915','iBank-CLIENT-7409','Manisha Kumari','1234567890','mk@gmail.com','GHY','2024-12-31 21:14:20.315124'),(41,'Manisha (FD)','444804314','Fixed Deposit Account','40','0.00','iBank-CLIENT-7409','Manisha Kumari','1234567890','mk@gmail.com','GHY','2024-12-17 23:31:28.000000'),(45,'Zach (Rm)','963542476','Retirement','10','0.00','iBank-CLIENT-2003','Zach','1234567890','xyz@gmail.com','GHY','2024-12-29 10:49:40.083616');
/*!40000 ALTER TABLE `bank_accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transactions`
--

DROP TABLE IF EXISTS `transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transactions` (
  `transaction_id` int NOT NULL AUTO_INCREMENT,
  `fullname` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `transaction_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `type` varchar(20) NOT NULL,
  `recipient_acc_no` varchar(255) DEFAULT NULL,
  `account_number` varchar(200) DEFAULT NULL,
  `tr_code` varchar(200) NOT NULL,
  `recipient_name` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`transaction_id`)
) ENGINE=InnoDB AUTO_INCREMENT=133 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transactions`
--

LOCK TABLES `transactions` WRITE;
/*!40000 ALTER TABLE `transactions` DISABLE KEYS */;
INSERT INTO `transactions` VALUES (50,'Manisha Kumari',5.00,'2024-12-14 20:39:30','Deposit',NULL,'579388702','07eJ2y4rIiXKyfBbHMJV',NULL),(51,'Manisha Kumari',20.00,'2024-12-14 21:00:08','Deposit',NULL,'579388702','zqtpIz3vjjfqdoWexIOg',NULL),(52,'Manisha Kumari',5.00,'2024-12-14 21:00:51','Deposit',NULL,'579388702','iysBP7uDgGeVg1p6hhkK',NULL),(53,'Manisha Kumari',5.00,'2024-12-14 21:07:51','Deposit',NULL,'579388702','E3bxe3Vf5ZuTsEBkzEIU',NULL),(54,'Manisha Kumari',5.00,'2024-12-14 21:08:18','Deposit',NULL,'579388702','ozHirth0fLcGGYaq7WW0',NULL),(55,'Manisha Kumari',500.00,'2024-12-14 21:08:25','Deposit',NULL,'579388702','QO0eF5YplhJoCh8KP7Mx',NULL),(56,'Manisha Kumari',500.00,'2024-12-14 21:10:03','Deposit',NULL,'579388702','yiIeG3BCRgKtEgbMSRyg',NULL),(57,'Manisha Kumari',500.00,'2024-12-14 21:10:39','Deposit',NULL,'579388702','D6iA5j52LyA58vGYDKTy',NULL),(58,'Manisha Kumari',20.00,'2024-12-14 21:16:57','Deposit',NULL,'579388702','njpkt4Vxq6hd2OXYf3MB',NULL),(59,'Manisha Kumari',20.00,'2024-12-14 21:17:33','Deposit',NULL,'579388702','G7aLumPNdiyyLvWFJvQy',NULL),(60,'Manisha Kumari',20.00,'2024-12-14 21:17:36','Deposit',NULL,'579388702','G7aLumPNdiyyLvWFJvQy',NULL),(61,'Manisha Kumari',20.00,'2024-12-14 21:17:38','Deposit',NULL,'579388702','G7aLumPNdiyyLvWFJvQy',NULL),(62,'Manisha Kumari',15.00,'2024-12-14 21:21:52','Deposit',NULL,'579388702','uKmvjQvgLZ0GOM7GJIkW',NULL),(63,'Manisha Kumari',15.00,'2024-12-14 21:22:24','Deposit',NULL,'579388702','WJpDM6c4LW2THOYSU9mC',NULL),(64,'Manisha Kumari',50.00,'2024-12-14 21:56:35','Withdrawal',NULL,'579388702','2dwd9TfFxtPbZMHOfgK1',NULL),(65,'Manisha Kumari',5.00,'2024-12-14 22:21:21','Deposit',NULL,'579388702','Gqa8uls5m9R5UqqEgyU8',NULL),(66,'Manisha Kumari',500.00,'2024-12-15 00:58:18','Deposit',NULL,'408634542','JPpr06w1LHeKBGpY9yZI',NULL),(67,'Manisha Kumari',500.00,'2024-12-15 00:58:25','Deposit',NULL,'408634542','JPpr06w1LHeKBGpY9yZI',NULL),(68,'Manisha Kumari',500.00,'2024-12-15 00:58:27','Deposit',NULL,'408634542','JPpr06w1LHeKBGpY9yZI',NULL),(69,'Manisha Kumari',5.00,'2024-12-15 00:58:33','Withdrawal',NULL,'408634542','89Q5gM3FLvKyrUc6mENn',NULL),(70,'Manisha Kumari',60.00,'2024-12-15 00:58:37','Withdrawal',NULL,'408634542','89Q5gM3FLvKyrUc6mENn',NULL),(71,'Manisha Kumari',600.00,'2024-12-15 00:58:41','Withdrawal',NULL,'408634542','89Q5gM3FLvKyrUc6mENn',NULL),(73,'Manisha Kumari',50.00,'2024-12-15 21:31:49','Transfer Out',NULL,'579388702','MoEolynVEoPHP2wkBHy4',NULL),(74,'Zach',50.00,'2024-12-15 21:31:49','Transfer In',NULL,'648430749','MoEolynVEoPHP2wkBHy4',NULL),(75,'Manisha Kumari',50.00,'2024-12-15 23:47:34','Transfer Out',NULL,'579388702','KmOKSWa7JM5cctPo2pyr',NULL),(76,'Manisha Kumari',50.00,'2024-12-15 23:47:34','Transfer In',NULL,'408634542','KmOKSWa7JM5cctPo2pyr',NULL),(77,'Manisha Kumari',50.00,'2024-12-15 23:47:58','Transfer Out',NULL,'579388702','noEmH7yqh7FOxUg5CsIH',NULL),(78,'Manisha Kumari',50.00,'2024-12-15 23:47:58','Transfer In',NULL,'408634542','noEmH7yqh7FOxUg5CsIH',NULL),(79,'Manisha Kumari',50.00,'2024-12-15 23:48:17','Transfer Out',NULL,'579388702','ZzMzEQEfkgXMKFksOK31',NULL),(80,'Manisha Kumari',50.00,'2024-12-15 23:48:17','Transfer In',NULL,'189864160','ZzMzEQEfkgXMKFksOK31',NULL),(81,'Manisha Kumari',5.00,'2024-12-15 23:50:41','Transfer Out',NULL,'579388702','t4lo7dOL0RWU6jyXxFXw',NULL),(82,'Zach',5.00,'2024-12-15 23:50:41','Transfer In',NULL,'648430749','t4lo7dOL0RWU6jyXxFXw',NULL),(83,'Manisha Kumari',5.00,'2024-12-15 23:51:01','Transfer Out',NULL,'408634542','xkrPsxtqBPwHLqCiTp36',NULL),(84,'Zach',5.00,'2024-12-15 23:51:01','Transfer In',NULL,'815960362','xkrPsxtqBPwHLqCiTp36',NULL),(85,'Manisha Kumari',5.00,'2024-12-16 00:05:32','Transfer Out',NULL,'189864160','ZvMW4avsAmi11Rct9N3y',NULL),(86,'Zach',5.00,'2024-12-16 00:05:32','Transfer In',NULL,'815960362','ZvMW4avsAmi11Rct9N3y',NULL),(87,'Manisha Kumari',50.00,'2024-12-16 00:30:34','Deposit',NULL,'579388702','Z3UFaVHZrUiIQ5kAsoz9',NULL),(88,'Manisha Kumari',50.00,'2024-12-17 23:24:37','Deposit',NULL,'579388702','Q6EAWQN9rVA0cV9QD3q4',NULL),(89,'Manisha Kumari',5.00,'2024-12-18 06:41:29','Deposit',NULL,'579388702','GV9pw9n1trRp1P7nqmqf',NULL),(90,'Manisha Kumari',5.00,'2024-12-18 06:41:35','Withdrawal',NULL,'579388702','m1igKWFopDRUbOUiJRZX',NULL),(91,'Manisha Kumari',5.00,'2024-12-18 06:41:56','Transfer Out','847554479','579388702','COGEJ8xsV9UvIW2qvEUJ','Zach'),(92,'Zach',5.00,'2024-12-18 06:41:56','Transfer In','579388702','847554479','COGEJ8xsV9UvIW2qvEUJ','Manisha Kumari'),(93,'Manisha Kumari',5.00,'2024-12-18 06:46:06','Transfer Out','815960362','579388702','TngkCmuX7koGgaNM8vxt','Zach'),(94,'Zach',5.00,'2024-12-18 06:46:06','Transfer In','579388702','815960362','TngkCmuX7koGgaNM8vxt','Manisha Kumari'),(95,'Manisha Kumari',15.00,'2024-12-18 06:50:03','Transfer Out','815960362','579388702','caWfsSOcGmPCYve4Ht57','Zach'),(96,'Zach',15.00,'2024-12-18 06:50:03','Transfer In','579388702','815960362','caWfsSOcGmPCYve4Ht57','Manisha Kumari'),(97,'Manisha Kumari',5.00,'2024-12-18 07:09:07','Transfer Out','815960362','579388702','j45k0kh1bsqRnmIlFyf0','Zach'),(98,'Zach',5.00,'2024-12-18 07:09:07','Transfer In','579388702','815960362','j45k0kh1bsqRnmIlFyf0','Manisha Kumari'),(99,'Manisha Kumari',50.00,'2024-12-19 18:03:57','Deposit',NULL,'579388702','vd1rkb34v6gt7ALsiF22',NULL),(100,'Manisha Kumari',5.00,'2024-12-19 18:04:29','Withdrawal',NULL,'579388702','7eqEX9mCsdvBmzZYLUL8',NULL),(101,'Manisha Kumari',5.00,'2024-12-19 18:05:06','Transfer Out','815960362','579388702','K1IASyOApqTKZUqB5Li7','Zach'),(102,'Zach',5.00,'2024-12-19 18:05:06','Transfer In','579388702','815960362','K1IASyOApqTKZUqB5Li7','Manisha Kumari'),(103,'Zach',5.00,'2024-12-27 19:18:53','Transfer Out','579388702','648430749','7AKMkl3gZBE72RfKxZSv','Manisha Kumari'),(104,'Manisha Kumari',5.00,'2024-12-27 19:18:53','Transfer In','648430749','579388702','7AKMkl3gZBE72RfKxZSv','Zach'),(105,'Manisha Kumari ',5.00,'2024-12-28 13:55:36','Deposit',NULL,'579388702','YJbIkMKZ6Jc4XbjXjBPd',NULL),(106,'Zach',500.00,'2024-12-29 09:24:14','Deposit',NULL,'884237933','kpDpqOIrsxdSyGbOiA38',NULL),(107,'Zach',50.00,'2024-12-29 09:24:17','Deposit',NULL,'884237933','kpDpqOIrsxdSyGbOiA38',NULL),(108,'Zach',15.00,'2024-12-29 09:24:23','Deposit',NULL,'884237933','kpDpqOIrsxdSyGbOiA38',NULL),(109,'Zach',5.00,'2024-12-29 09:27:23','Withdrawal',NULL,'648430749','daLktc88tqKYm2bsj0JX',NULL),(110,'Manisha Kumari ',5.00,'2024-12-31 21:14:17','Withdrawal',NULL,'408634542','HxE1zkjDaKWBGimIol0B',NULL),(111,'Manisha Kumari ',5.00,'2024-12-31 21:14:18','Withdrawal',NULL,'408634542','HxE1zkjDaKWBGimIol0B',NULL),(112,'Manisha Kumari ',5.00,'2024-12-31 21:14:20','Withdrawal',NULL,'408634542','HxE1zkjDaKWBGimIol0B',NULL),(113,'Manisha Kumari ',5.00,'2024-12-31 21:14:27','Withdrawal',NULL,'579388702','ETDQeBPNG0Pz5HJ08ccC',NULL),(114,'Manisha Kumari ',5.00,'2024-12-31 21:14:34','Withdrawal',NULL,'579388702','ETDQeBPNG0Pz5HJ08ccC',NULL),(115,'Manisha Kumari ',10.00,'2024-12-31 21:14:37','Withdrawal',NULL,'579388702','ETDQeBPNG0Pz5HJ08ccC',NULL),(116,'Manisha Kumari ',10.00,'2024-12-31 21:14:38','Withdrawal',NULL,'579388702','ETDQeBPNG0Pz5HJ08ccC',NULL),(117,'Manisha Kumari ',10.00,'2024-12-31 21:14:40','Withdrawal',NULL,'579388702','ETDQeBPNG0Pz5HJ08ccC',NULL),(118,'Manisha Kumari ',1000.00,'2024-12-31 21:14:48','Deposit',NULL,'579388702','ha9PDLmkH2LAdeplChS0',NULL),(119,'Manisha Kumari ',15.00,'2025-01-01 10:58:28','Deposit',NULL,'579388702','D4zEAxu1LkThLCFNiM01',NULL),(120,'Manisha Kumari ',5.00,'2025-01-01 11:24:22','Deposit',NULL,'579388702','g1TzSy7ehAJu9JYXp8IV',NULL),(121,'Manisha Kumari ',5.00,'2025-01-01 11:25:50','Deposit',NULL,'579388702','8C2oJW0XRt0z8Yz4dD1d',NULL),(122,'Manisha Kumari ',50.00,'2025-01-01 11:26:53','Deposit',NULL,'579388702','491XRRUkx4kpS82lveLs',NULL),(123,'Manisha Kumari ',56.00,'2025-01-01 11:31:47','Withdrawal',NULL,'579388702','ENOPkHJr3UsA1NcCgDcv',NULL),(124,'Manisha Kumari ',5.00,'2025-01-01 11:33:10','Transfer Out','815960362','579388702','jkwVDWmgjzQCJXJVQsLp','Zach'),(125,'Zach',5.00,'2025-01-01 11:33:10','Transfer In','579388702','815960362','jkwVDWmgjzQCJXJVQsLp','Manisha Kumari '),(126,'Manisha Kumari ',54.00,'2025-01-01 11:33:42','Transfer Out','815960362','579388702','gjnxUrCMzcBenRbhYTY6','Zach'),(127,'Zach',54.00,'2025-01-01 11:33:42','Transfer In','579388702','815960362','gjnxUrCMzcBenRbhYTY6','Manisha Kumari '),(128,'Manisha Kumari ',54.00,'2025-01-01 11:33:50','Transfer Out','815960362','579388702','M3O0anFlbvi7MpVT9qbq','Zach'),(129,'Zach',54.00,'2025-01-01 11:33:50','Transfer In','579388702','815960362','M3O0anFlbvi7MpVT9qbq','Manisha Kumari '),(130,'Manisha Kumari ',14.00,'2025-01-01 11:34:35','Transfer Out','815960362','579388702','7p7NFzC8Yi1lVaCMpt6i','Zach'),(131,'Zach',14.00,'2025-01-01 11:34:35','Transfer In','579388702','815960362','7p7NFzC8Yi1lVaCMpt6i','Manisha Kumari '),(132,'Manisha Kumari ',10.00,'2025-01-01 11:35:12','Withdrawal',NULL,'579388702','KbCz3SjzfodTiFST7Ko4',NULL);
/*!40000 ALTER TABLE `transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `ID` int NOT NULL AUTO_INCREMENT,
  `email` varchar(255) DEFAULT NULL,
  `fullname` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `age` int DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `address` text,
  `client_id` varchar(30) NOT NULL,
  `joined_on` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID`),
  UNIQUE KEY `idx_username` (`fullname`),
  UNIQUE KEY `client_id_UNIQUE` (`client_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (17,'abc@gmail.com','Ritam Ozah','$2y$10$M0Ia8TFkLQyq.3UomiQ92uNfpkWPmr5.q3PCkbrptrIhRTOUW1nAG','Male','1234567890',21,'2003-07-03','New Guwahati','iBank-CLIENT-1698','2024-12-06 17:31:28'),(18,'xyz@gmail.com','Zach','$2y$10$icH3O5uBtFXXuldKD1Yzru2E09ImvTOMHfXJqEQRZ0nCRwd2yZb1m','Male','1234567890',19,'2006-11-01','GHY','iBank-CLIENT-2003','2024-12-06 17:31:28'),(19,'mgk@gmail.com','Manish Kr Gupta','$2y$10$OlikKXmd7KvipN4KoBrI5OOkRbE1Qgde1ZBvbyTIgDYk8/M.wfRM.','Male','1234567890',20,'2004-07-06','Ghy','iBank-CLIENT-6969','2024-12-06 17:31:28'),(20,'bca@gmail.com','ABC','$2y$10$hB2z4UkGlL7cFdOizgdPK.5H3TrkEk0PBIhvoVBqEjLWeb6VZk1.m','Male','1234567890',25,'2006-11-01','ABC','iBank-CLIENT-5287','2024-12-06 17:31:28'),(22,'ppk@gmail.com','Partha P Kalita','$2y$10$Cdv81XOv3G3hWOP9aNaGneJSFGlgeXhZNT2YbeCmeS/LNrXiYwTK2','Male','1234567890',20,'2004-08-31','Ghy','iBank-CLIENT-3000','2024-12-06 17:38:22'),(23,'mk@gmail.com','Manisha Kumari ','$2y$10$48hYIs4baovAIYKKjwMMDO.Zc.f2QJAD.nJB2JDhFwMOVKezkCdhS','Male','1234567890',18,'2006-12-01','GHY','iBank-CLIENT-7409','2024-12-13 01:51:57'),(24,'oz@gmail.com','OZ','$2y$10$shEBo0gzlwGRAlPDddkhTOtbIOUBHA0grmYeJTfgnMyTT5DsQE4.6','Male','1234567890',21,'2003-01-02','New Guwahati','iBank-CLIENT-6506','2024-12-31 21:54:34');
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

-- Dump completed on 2025-01-01 17:55:11
