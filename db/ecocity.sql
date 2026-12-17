-- MySQL dump 10.13  Distrib 8.4.7, for Win64 (x86_64)
--
-- Host: MySQL-8.4    Database: ecocity
-- ------------------------------------------------------
-- Server version	8.4.7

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
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_type` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `directions`
--

DROP TABLE IF EXISTS `directions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `directions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `placeholder` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `directions_name_unique` (`name`),
  UNIQUE KEY `directions_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `directions`
--

LOCK TABLES `directions` WRITE;
/*!40000 ALTER TABLE `directions` DISABLE KEYS */;
INSERT INTO `directions` VALUES (1,'Уборка парков и скверов','parks','Очищаем зелёные зоны от мусора, листвы и сухих веток.','park.jpg','tree',1,'2026-12-17 10:05:23','2026-12-17 10:05:23'),(2,'Очистка берегов водоёмов','rivers','Собираем пластик и бытовые отходы на берегах рек и озёр.','river.jpg','water',2,'2026-12-17 10:05:23','2026-12-17 10:05:23'),(3,'Уборка городских улиц','streets','Наводим порядок во дворах, на улицах и в общественных пространствах.','street.jpg','broom',3,'2026-12-17 10:05:23','2026-12-17 10:05:23'),(4,'Озеленение территорий','greening','Сажаем деревья, кустарники и цветы, ухаживаем за посадками.','greening.jpg','sprout',4,'2026-12-17 10:05:23','2026-12-17 10:05:23');
/*!40000 ALTER TABLE `directions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_status_histories`
--

DROP TABLE IF EXISTS `event_status_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_status_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `from_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `comment` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `event_status_histories_event_id_foreign` (`event_id`),
  KEY `event_status_histories_user_id_foreign` (`user_id`),
  KEY `event_status_histories_created_at_index` (`created_at`),
  CONSTRAINT `event_status_histories_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `event_status_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_status_histories`
--

LOCK TABLES `event_status_histories` WRITE;
/*!40000 ALTER TABLE `event_status_histories` DISABLE KEYS */;
INSERT INTO `event_status_histories` VALUES (1,4,1,NULL,'draft','Мероприятие создано','2026-12-05 07:00:00'),(2,4,1,'draft','open',NULL,'2026-12-07 04:00:00'),(3,4,1,'open','closed',NULL,'2026-12-16 13:00:00'),(4,5,1,NULL,'draft','Мероприятие создано','2026-11-10 07:00:00'),(5,5,1,'draft','open',NULL,'2026-11-12 04:00:00'),(6,5,1,'open','closed',NULL,'2026-11-25 13:00:00'),(7,5,1,'closed','completed',NULL,'2026-11-27 09:00:00'),(8,6,1,NULL,'draft','Мероприятие создано','2026-12-06 07:00:00'),(9,6,1,'draft','open',NULL,'2026-12-07 04:00:00'),(10,6,1,'open','cancelled','Неблагоприятный прогноз погоды: штормовое предупреждение','2026-12-17 05:05:23'),(11,1,1,NULL,'draft','Мероприятие создано','2026-12-11 04:00:00'),(12,1,1,'draft','open',NULL,'2026-12-12 04:00:00'),(13,2,1,NULL,'draft','Мероприятие создано','2026-12-11 04:00:00'),(14,2,1,'draft','open',NULL,'2026-12-12 04:00:00'),(15,3,1,NULL,'draft','Мероприятие создано','2026-12-13 04:00:00'),(16,3,1,'draft','open',NULL,'2026-12-14 04:00:00'),(17,8,1,NULL,'draft','Мероприятие создано','2026-12-16 14:05:23'),(18,8,1,'draft','open',NULL,'2026-12-16 15:05:23');
/*!40000 ALTER TABLE `event_status_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `direction_id` bigint unsigned NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `max_participants` int unsigned NOT NULL,
  `registration_starts_at` datetime NOT NULL,
  `registration_ends_at` datetime NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `cancel_reason` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `events_direction_id_foreign` (`direction_id`),
  KEY `events_created_by_foreign` (`created_by`),
  KEY `events_status_starts_at_index` (`status`,`starts_at`),
  KEY `events_starts_at_index` (`starts_at`),
  KEY `events_registration_ends_at_index` (`registration_ends_at`),
  KEY `events_title_index` (`title`),
  CONSTRAINT `events_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `events_direction_id_foreign` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `events_dates_check` CHECK ((`ends_at` > `starts_at`)),
  CONSTRAINT `events_max_participants_check` CHECK ((`max_participants` > 0)),
  CONSTRAINT `events_registration_dates_check` CHECK ((`registration_ends_at` >= `registration_starts_at`)),
  CONSTRAINT `events_status_check` CHECK ((`status` in (_utf8mb4'draft',_utf8mb4'open',_utf8mb4'closed',_utf8mb4'completed',_utf8mb4'cancelled')))
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `events`
--

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES (1,1,'Субботник в Центральном парке','Весенняя уборка аллей и газонов Центрального парка после зимы.\nСобираем мусор, прошлогоднюю листву и сухие ветки, приводим в порядок зоны отдыха. Перчатки, мешки и инвентарь выдаём на месте, перед началом проводим инструктаж по технике безопасности.','2026-12-24 05:00:00','2026-12-24 09:00:00','г. Астана, Центральный парк, главный вход со стороны ул. Бейбитшилик',20,'2026-12-12 04:00:00','2026-12-22 13:00:00','open',NULL,NULL,1,1,'2026-12-10 04:00:00','2026-12-17 10:05:25'),(2,2,'Очистка берега реки Есиль','Очищаем береговую линию Есиля от пластика и бытовых отходов, которые попадают в воду.\nСобранный пластик сортируем на месте и отправляем на переработку. Возьмите удобную обувь и одежду по погоде.','2026-12-24 08:00:00','2026-12-24 12:00:00','г. Астана, набережная реки Есиль, у моста Атырау',15,'2026-12-12 04:00:00','2026-12-23 13:00:00','open',NULL,NULL,1,1,'2026-12-10 04:00:00','2026-12-17 10:05:25'),(3,3,'Чистые улицы Старого города','Убираем тротуары, газоны и остановки общественного транспорта в Старом городе.\nРаботаем небольшими группами по кварталам, в конце акции — общая фотография и чай для участников.','2026-12-29 04:00:00','2026-12-29 07:00:00','г. Астана, ул. Кенесары, от пересечения с пр. Абая',10,'2026-12-14 04:00:00','2026-12-27 13:00:00','open',NULL,NULL,1,1,'2026-12-12 04:00:00','2026-12-17 10:05:25'),(4,4,'Высадка деревьев в сквере Победы','Высаживаем молодые деревья и кустарники, разбиваем цветники в сквере Победы.\nEcoCity обеспечивает саженцы, лопаты и лейки. Каждый участник получит именную табличку у своего дерева.','2026-12-19 05:00:00','2026-12-19 10:00:00','г. Астана, сквер Победы',30,'2026-12-07 04:00:00','2026-12-16 13:00:00','closed',NULL,NULL,1,1,'2026-12-05 04:00:00','2026-12-17 10:05:25'),(5,2,'Весенняя уборка набережной','Уборка набережной и прибрежной зелёной зоны.\nСобрали более 60 мешков мусора, отдельно отсортировали пластик и стекло для переработки.','2026-11-27 05:00:00','2026-11-27 08:00:00','г. Астана, набережная Есиля, Водно-зелёный бульвар',25,'2026-11-12 04:00:00','2026-11-25 13:00:00','completed',NULL,NULL,1,1,'2026-11-10 04:00:00','2026-12-17 10:05:25'),(6,3,'Эко-марафон','Большой городской марафон чистоты: команды соревнуются, кто соберёт больше мусора на своём участке.\nПобедители получат призы от партнёров EcoCity.','2027-01-01 03:00:00','2027-01-01 07:00:00','г. Астана, пр. Мангилик Ел, площадь у ЭКСПО',50,'2026-12-07 04:00:00','2026-12-27 13:00:00','cancelled','Неблагоприятный прогноз погоды: штормовое предупреждение',NULL,1,1,'2026-12-05 04:00:00','2026-12-17 10:05:25'),(7,4,'Озеленение школьного двора','Вместе с выпускниками школы №45 высаживаем аллею деревьев и разбиваем клумбы во дворе школы.\nУстанавливаем памятные таблички от выпуска этого года.','2027-01-16 05:00:00','2027-01-16 08:00:00','г. Астана, ул. Сарайшык, 12, школа-лицей №45',20,'2026-12-22 04:00:00','2027-01-11 13:00:00','draft',NULL,NULL,1,1,'2026-12-17 10:05:23','2026-12-17 10:05:25'),(8,1,'Уборка лесопарка','Наводим порядок в лесопарковой зоне: убираем мусор вдоль прогулочных троп и у мест отдыха.\nМаршрут проходит по живописным местам, возьмите воду и удобную обувь.','2027-01-11 05:00:00','2027-01-11 09:00:00','г. Астана, лесопарк «Жасыл Ел», вход со стороны Кургальджинского шоссе',40,'2026-12-19 04:00:00','2027-01-06 13:00:00','open',NULL,NULL,1,1,'2026-12-17 04:00:00','2026-12-17 10:05:25');
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invites`
--

DROP TABLE IF EXISTS `invites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `created_by` bigint unsigned NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `max_uses` smallint unsigned NOT NULL,
  `uses` smallint unsigned NOT NULL DEFAULT '0',
  `revoked_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invites_token_hash_unique` (`token_hash`),
  KEY `invites_team_id_foreign` (`team_id`),
  KEY `invites_created_by_foreign` (`created_by`),
  KEY `invites_expires_at_index` (`expires_at`),
  CONSTRAINT `invites_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `invites_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `invites_uses_check` CHECK (((`uses` <= `max_uses`) and (`max_uses` > 0)))
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invites`
--

LOCK TABLES `invites` WRITE;
/*!40000 ALTER TABLE `invites` DISABLE KEYS */;
INSERT INTO `invites` VALUES (1,2,8,'cbd8f1b417015a1fc501b5f27bf3ec16a9d7bf1339ee6a2d7010785cbfd72049','2026-12-20 10:05:23',5,0,NULL,'2026-12-17 10:05:23','2026-12-17 10:05:25'),(2,2,8,'81c799a9f61191b9b7fd95abc388644848070f5c6e54e6716675239ea526ae04','2026-12-15 10:05:23',5,0,NULL,'2026-12-12 10:05:23','2026-12-17 10:05:25');
/*!40000 ALTER TABLE `invites` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `join_requests`
--

DROP TABLE IF EXISTS `join_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `join_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `message` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `captain_comment` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `decided_by` bigint unsigned DEFAULT NULL,
  `pending_team_id` bigint unsigned GENERATED ALWAYS AS (if((`status` = _utf8mb4'pending'),`team_id`,NULL)) STORED,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `join_requests_user_id_pending_team_id_unique` (`user_id`,`pending_team_id`),
  KEY `join_requests_decided_by_foreign` (`decided_by`),
  KEY `join_requests_team_id_status_index` (`team_id`,`status`),
  KEY `join_requests_user_id_status_index` (`user_id`,`status`),
  CONSTRAINT `join_requests_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `join_requests_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `join_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `join_requests_status_check` CHECK ((`status` in (_utf8mb4'pending',_utf8mb4'approved',_utf8mb4'rejected',_utf8mb4'withdrawn',_utf8mb4'annulled')))
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `join_requests`
--

LOCK TABLES `join_requests` WRITE;
/*!40000 ALTER TABLE `join_requests` DISABLE KEYS */;
INSERT INTO `join_requests` (`id`, `team_id`, `user_id`, `status`, `message`, `captain_comment`, `decided_at`, `decided_by`, `created_at`, `updated_at`) VALUES (1,4,29,'pending',NULL,NULL,NULL,NULL,'2026-12-16 10:05:23','2026-12-17 10:05:25'),(2,1,30,'pending',NULL,NULL,NULL,NULL,'2026-12-15 10:05:23','2026-12-17 10:05:25'),(3,3,30,'pending',NULL,NULL,NULL,NULL,'2026-12-15 10:05:23','2026-12-17 10:05:25'),(4,2,31,'rejected',NULL,'Сейчас состав укомплектован, попробуйте позже.','2026-12-17 08:05:23',8,'2026-12-16 10:05:23','2026-12-17 10:05:25');
/*!40000 ALTER TABLE `join_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_17_000100_create_directions_table',1),(5,'2026_12_17_000200_create_teams_tables',1),(6,'2026_12_17_000300_create_join_requests_table',1),(7,'2026_12_17_000400_create_invites_table',1),(8,'2026_12_17_000500_create_events_tables',1),(9,'2026_12_17_000600_create_registrations_tables',1),(10,'2026_12_17_000700_create_volunteer_applications_table',1),(11,'2026_12_17_000800_create_notifications_table',1),(12,'2026_12_17_000900_create_audit_logs_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`),
  KEY `notifications_notifiable_type_notifiable_id_read_at_index` (`notifiable_type`,`notifiable_id`,`read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES ('240d5697-ad84-4b03-843a-7e8dc7213c90','App\\Notifications\\SystemNotification','App\\Models\\User',3,'{\"event\":\"registration.confirmed\",\"text\":\"\\u0420\\u0435\\u0433\\u0438\\u0441\\u0442\\u0440\\u0430\\u0446\\u0438\\u044f \\u043a\\u043e\\u043c\\u0430\\u043d\\u0434\\u044b \\u00ab\\u0417\\u0435\\u043b\\u0451\\u043d\\u044b\\u0439 \\u043f\\u0430\\u0442\\u0440\\u0443\\u043b\\u044c\\u00bb \\u043d\\u0430 \\u043c\\u0435\\u0440\\u043e\\u043f\\u0440\\u0438\\u044f\\u0442\\u0438\\u0435 \\u00ab\\u0421\\u0443\\u0431\\u0431\\u043e\\u0442\\u043d\\u0438\\u043a \\u0432 \\u0426\\u0435\\u043d\\u0442\\u0440\\u0430\\u043b\\u044c\\u043d\\u043e\\u043c \\u043f\\u0430\\u0440\\u043a\\u0435\\u00bb \\u043f\\u043e\\u0434\\u0442\\u0432\\u0435\\u0440\\u0436\\u0434\\u0435\\u043d\\u0430.\",\"url\":\"\\/events\\/1\"}','2026-12-13 10:05:23','2026-12-12 10:05:23','2026-12-12 10:05:23'),('9f22df6a-c5cb-4b1d-a30a-41e996521ebc','App\\Notifications\\SystemNotification','App\\Models\\User',3,'{\"event\":\"join_request.created\",\"text\":\"\\u041d\\u043e\\u0432\\u0430\\u044f \\u0437\\u0430\\u044f\\u0432\\u043a\\u0430 \\u043d\\u0430 \\u0432\\u0441\\u0442\\u0443\\u043f\\u043b\\u0435\\u043d\\u0438\\u0435 \\u0432 \\u043a\\u043e\\u043c\\u0430\\u043d\\u0434\\u0443 \\u00ab\\u0417\\u0435\\u043b\\u0451\\u043d\\u044b\\u0439 \\u043f\\u0430\\u0442\\u0440\\u0443\\u043b\\u044c\\u00bb \\u043e\\u0442 \\u043f\\u043e\\u043b\\u044c\\u0437\\u043e\\u0432\\u0430\\u0442\\u0435\\u043b\\u044f \\u0420\\u0438\\u043d\\u0430\\u0442 \\u0428\\u0430\\u0440\\u0438\\u043f\\u043e\\u0432.\",\"url\":\"\\/teams\\/1\"}',NULL,'2026-12-15 10:05:23','2026-12-15 10:05:23'),('baab0f29-eda3-43b0-b58e-1d22bba7a34a','App\\Notifications\\SystemNotification','App\\Models\\User',3,'{\"event\":\"registration.waitlisted\",\"text\":\"\\u041a\\u043e\\u043c\\u0430\\u043d\\u0434\\u0430 \\u00ab\\u0417\\u0435\\u043b\\u0451\\u043d\\u044b\\u0439 \\u043f\\u0430\\u0442\\u0440\\u0443\\u043b\\u044c\\u00bb \\u043f\\u043e\\u0441\\u0442\\u0430\\u0432\\u043b\\u0435\\u043d\\u0430 \\u0432 \\u043b\\u0438\\u0441\\u0442 \\u043e\\u0436\\u0438\\u0434\\u0430\\u043d\\u0438\\u044f \\u043c\\u0435\\u0440\\u043e\\u043f\\u0440\\u0438\\u044f\\u0442\\u0438\\u044f \\u00ab\\u0427\\u0438\\u0441\\u0442\\u044b\\u0435 \\u0443\\u043b\\u0438\\u0446\\u044b \\u0421\\u0442\\u0430\\u0440\\u043e\\u0433\\u043e \\u0433\\u043e\\u0440\\u043e\\u0434\\u0430\\u00bb.\",\"url\":\"\\/events\\/3\"}',NULL,'2026-12-16 10:05:23','2026-12-16 10:05:23');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `registration_members`
--

DROP TABLE IF EXISTS `registration_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `registration_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `registration_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `attended` tinyint(1) DEFAULT NULL,
  `attendance_marked_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `registration_members_registration_id_user_id_unique` (`registration_id`,`user_id`),
  KEY `registration_members_user_id_foreign` (`user_id`),
  CONSTRAINT `registration_members_registration_id_foreign` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `registration_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `registration_members`
--

LOCK TABLES `registration_members` WRITE;
/*!40000 ALTER TABLE `registration_members` DISABLE KEYS */;
INSERT INTO `registration_members` VALUES (1,1,3,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(2,1,4,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(3,1,5,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(4,1,6,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(5,1,7,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(6,2,8,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(7,2,9,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(8,2,10,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(9,2,11,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(10,2,12,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(11,2,13,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(12,2,14,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(13,3,15,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(14,3,16,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(15,3,17,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(16,3,18,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(17,3,19,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(18,3,20,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(19,3,21,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(20,3,22,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(21,4,15,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(22,4,16,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(23,4,17,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(24,4,18,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(25,4,19,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(26,4,20,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(27,4,21,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(28,4,22,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(29,6,23,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(30,6,24,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(31,6,25,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(32,7,26,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(33,7,27,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(34,8,3,1,'2026-11-27 10:00:00','2026-12-17 10:05:25','2026-12-17 10:05:25'),(35,8,4,1,'2026-11-27 10:00:00','2026-12-17 10:05:25','2026-12-17 10:05:25'),(36,8,5,1,'2026-11-27 10:00:00','2026-12-17 10:05:25','2026-12-17 10:05:25'),(37,8,6,1,'2026-11-27 10:00:00','2026-12-17 10:05:25','2026-12-17 10:05:25'),(38,9,15,1,'2026-11-27 10:00:00','2026-12-17 10:05:25','2026-12-17 10:05:25'),(39,9,16,1,'2026-11-27 10:00:00','2026-12-17 10:05:25','2026-12-17 10:05:25'),(40,9,17,1,'2026-11-27 10:00:00','2026-12-17 10:05:25','2026-12-17 10:05:25'),(41,9,18,1,'2026-11-27 10:00:00','2026-12-17 10:05:25','2026-12-17 10:05:25'),(42,9,19,1,'2026-11-27 10:00:00','2026-12-17 10:05:25','2026-12-17 10:05:25'),(43,9,20,1,'2026-11-27 10:00:00','2026-12-17 10:05:25','2026-12-17 10:05:25'),(44,9,21,0,'2026-11-27 10:00:00','2026-12-17 10:05:25','2026-12-17 10:05:25'),(45,9,22,0,'2026-11-27 10:00:00','2026-12-17 10:05:25','2026-12-17 10:05:25'),(46,10,8,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(47,10,9,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(48,10,10,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(49,10,11,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(50,10,12,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(51,10,13,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(52,10,14,NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25');
/*!40000 ALTER TABLE `registration_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `registrations`
--

DROP TABLE IF EXISTS `registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `registrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `team_id` bigint unsigned NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `team_size` smallint unsigned NOT NULL,
  `waitlisted_at` datetime(6) DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `ended_at` datetime DEFAULT NULL,
  `end_reason` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `active_team_id` bigint unsigned GENERATED ALWAYS AS (if((`status` in (_utf8mb4'confirmed',_utf8mb4'waitlisted')),`team_id`,NULL)) STORED,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `registrations_event_id_active_team_id_unique` (`event_id`,`active_team_id`),
  KEY `registrations_created_by_foreign` (`created_by`),
  KEY `registrations_event_id_status_index` (`event_id`,`status`),
  KEY `registrations_team_id_status_index` (`team_id`,`status`),
  KEY `registrations_waitlisted_at_index` (`waitlisted_at`),
  CONSTRAINT `registrations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `registrations_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `registrations_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `registrations_status_check` CHECK ((`status` in (_utf8mb4'confirmed',_utf8mb4'waitlisted',_utf8mb4'cancelled_by_team',_utf8mb4'excluded_by_admin',_utf8mb4'cancelled_by_event',_utf8mb4'waitlist_expired'))),
  CONSTRAINT `registrations_team_size_check` CHECK ((`team_size` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `registrations`
--

LOCK TABLES `registrations` WRITE;
/*!40000 ALTER TABLE `registrations` DISABLE KEYS */;
INSERT INTO `registrations` (`id`, `event_id`, `team_id`, `status`, `team_size`, `waitlisted_at`, `confirmed_at`, `ended_at`, `end_reason`, `created_by`, `created_at`, `updated_at`) VALUES (1,1,1,'confirmed',5,NULL,'2026-12-12 06:00:00',NULL,NULL,3,'2026-12-12 06:00:00','2026-12-17 10:05:25'),(2,1,2,'confirmed',7,NULL,'2026-12-12 06:00:00',NULL,NULL,8,'2026-12-12 06:00:00','2026-12-17 10:05:25'),(3,2,3,'confirmed',8,NULL,'2026-12-12 06:00:00',NULL,NULL,15,'2026-12-12 06:00:00','2026-12-17 10:05:26'),(4,3,3,'confirmed',8,NULL,'2026-12-14 06:00:00',NULL,NULL,15,'2026-12-14 06:00:00','2026-12-17 10:05:26'),(5,3,1,'waitlisted',5,'2026-12-16 04:05:23.950293',NULL,NULL,NULL,3,'2026-12-16 04:05:24','2026-12-17 10:05:26'),(6,4,4,'confirmed',3,NULL,'2026-12-07 06:00:00',NULL,NULL,23,'2026-12-07 06:00:00','2026-12-17 10:05:26'),(7,4,5,'confirmed',2,NULL,'2026-12-07 06:00:00',NULL,NULL,26,'2026-12-07 06:00:00','2026-12-17 10:05:26'),(8,5,1,'confirmed',4,NULL,'2026-11-12 06:00:00',NULL,NULL,3,'2026-11-12 06:00:00','2026-12-17 10:05:26'),(9,5,3,'confirmed',8,NULL,'2026-11-12 06:00:00',NULL,NULL,15,'2026-11-12 06:00:00','2026-12-17 10:05:26'),(10,6,2,'cancelled_by_event',7,NULL,'2026-12-07 06:00:00','2026-12-17 05:05:24','Неблагоприятный прогноз погоды: штормовое предупреждение',8,'2026-12-07 06:00:00','2026-12-17 10:05:26');
/*!40000 ALTER TABLE `registrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_members`
--

DROP TABLE IF EXISTS `team_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `is_captain` tinyint(1) NOT NULL DEFAULT '0',
  `joined_at` datetime NOT NULL,
  `left_at` datetime DEFAULT NULL,
  `end_reason` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `active_user_id` bigint unsigned GENERATED ALWAYS AS (if((`left_at` is null),`user_id`,NULL)) STORED,
  `active_captain_team_id` bigint unsigned GENERATED ALWAYS AS (if(((`left_at` is null) and (`is_captain` = 1)),`team_id`,NULL)) STORED,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_members_active_user_id_unique` (`active_user_id`),
  UNIQUE KEY `team_members_active_captain_team_id_unique` (`active_captain_team_id`),
  KEY `team_members_user_id_foreign` (`user_id`),
  KEY `team_members_team_id_left_at_index` (`team_id`,`left_at`),
  CONSTRAINT `team_members_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `team_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_members`
--

LOCK TABLES `team_members` WRITE;
/*!40000 ALTER TABLE `team_members` DISABLE KEYS */;
INSERT INTO `team_members` (`id`, `team_id`, `user_id`, `is_captain`, `joined_at`, `left_at`, `end_reason`, `created_at`, `updated_at`) VALUES (1,1,3,1,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(2,1,4,0,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(3,1,5,0,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(4,1,6,0,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(5,1,7,0,'2026-12-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(6,2,8,1,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(7,2,9,0,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(8,2,10,0,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(9,2,11,0,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(10,2,12,0,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(11,2,13,0,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(12,2,14,0,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(13,3,15,1,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(14,3,16,0,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(15,3,17,0,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(16,3,18,0,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(17,3,19,0,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(18,3,20,0,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(19,3,21,0,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(20,3,22,0,'2026-11-07 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(21,4,23,1,'2026-11-17 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(22,4,24,0,'2026-11-17 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(23,4,25,0,'2026-11-17 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(24,5,26,1,'2026-11-27 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(25,5,27,0,'2026-11-27 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(26,6,28,1,'2026-12-02 10:05:23',NULL,NULL,'2026-12-17 10:05:25','2026-12-17 10:05:25'),(27,7,29,1,'2026-10-08 10:05:23','2026-11-17 10:05:23','team_disbanded','2026-12-17 10:05:25','2026-12-17 10:05:25');
/*!40000 ALTER TABLE `team_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `teams`
--

DROP TABLE IF EXISTS `teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `teams` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `disbanded_at` datetime DEFAULT NULL,
  `active_name_key` varchar(50) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if((`disbanded_at` is null),lower(trim(regexp_replace(`name`,_utf8mb4'[[:space:]]+',_utf8mb4' '))),NULL)) STORED,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `teams_active_name_key_unique` (`active_name_key`),
  KEY `teams_name_index` (`name`),
  KEY `teams_disbanded_at_index` (`disbanded_at`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teams`
--

LOCK TABLES `teams` WRITE;
/*!40000 ALTER TABLE `teams` DISABLE KEYS */;
INSERT INTO `teams` (`id`, `name`, `description`, `disbanded_at`, `created_at`, `updated_at`) VALUES (1,'Зелёный патруль','Убираем парки и скверы по выходным. Берём с собой хорошее настроение и перчатки.',NULL,'2026-11-07 10:05:23','2026-12-17 10:05:25'),(2,'Чистый берег','Команда, которая очищает берега Есиля и городских озёр от пластика.',NULL,'2026-11-02 10:05:23','2026-12-17 10:05:25'),(3,'Эко-десант','Быстро и слаженно наводим порядок там, где это нужнее всего.',NULL,'2026-10-28 10:05:23','2026-12-17 10:05:25'),(4,'Листопад','Осенние и весенние субботники в скверах и дворах.',NULL,'2026-11-12 10:05:23','2026-12-17 10:05:25'),(5,'Городские садовники','Сажаем деревья и цветы, ухаживаем за посадками.',NULL,'2026-11-22 10:05:23','2026-12-17 10:05:25'),(6,'Одиночка','Пока в команде один человек — присоединяйтесь!',NULL,'2026-12-02 10:05:23','2026-12-17 10:05:25'),(7,'Старая гвардия','Команда ветеранов первых субботников.','2026-11-17 10:05:23','2026-10-08 10:05:23','2026-12-17 10:05:25');
/*!40000 ALTER TABLE `teams` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `is_blocked` tinyint(1) NOT NULL DEFAULT '0',
  `blocked_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `blocked_at` datetime DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_phone_unique` (`phone`),
  KEY `users_created_at_index` (`created_at`),
  KEY `users_name_index` (`name`),
  KEY `users_role_index` (`role`),
  KEY `users_is_blocked_index` (`is_blocked`),
  CONSTRAINT `users_role_check` CHECK ((`role` in (_utf8mb4'user',_utf8mb4'admin')))
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Администратор EcoCity','admin@ecocity.wsk','+77010000001','$2y$12$6qi9qMAsGtuiRZ2hVUtu8u0jVHnh4N9RLRdpAuF3HC.uYu6sQwbH6','admin',0,NULL,NULL,0,NULL,'2026-09-18 10:05:23','2026-12-17 10:05:24'),(2,'Второй администратор','admin2@ecocity.wsk','+77010000002','$2y$12$Fm4CxNCyo4KwSH5omGmRv.ZRTHKHK3rK3fi.AP6MVZ3Kjw3s.bHCy','admin',0,NULL,NULL,0,NULL,'2026-09-18 10:05:23','2026-12-17 10:05:24'),(3,'Айгерим Садыкова','user01@ecocity.wsk','+77011001371','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-10-19 10:05:23','2026-10-19 10:05:23'),(4,'Нурлан Абенов','user02@ecocity.wsk','+77011002742','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-10-20 10:05:23','2026-10-20 10:05:23'),(5,'Дана Касымова','user03@ecocity.wsk','+77011004113','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-10-21 10:05:23','2026-10-21 10:05:23'),(6,'Ерлан Жумабеков','user04@ecocity.wsk','+77011005484','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-10-22 10:05:23','2026-10-22 10:05:23'),(7,'Алия Нурланова','user05@ecocity.wsk','+77011006855','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-10-23 10:05:23','2026-10-23 10:05:23'),(8,'Тимур Ахметов','user06@ecocity.wsk','+77011008226','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-10-24 10:05:23','2026-10-24 10:05:23'),(9,'Камила Исаева','user07@ecocity.wsk','+77011009597','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-10-25 10:05:23','2026-10-25 10:05:23'),(10,'Арман Сейткали','user08@ecocity.wsk','+77011010968','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-10-26 10:05:23','2026-10-26 10:05:23'),(11,'Жанна Омарова','user09@ecocity.wsk','+77011012339','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-10-27 10:05:23','2026-10-27 10:05:23'),(12,'Руслан Беков','user10@ecocity.wsk','+77011013710','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-10-28 10:05:23','2026-10-28 10:05:23'),(13,'Асель Тулегенова','user11@ecocity.wsk','+77011015081','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-10-29 10:05:23','2026-10-29 10:05:23'),(14,'Данияр Мусин','user12@ecocity.wsk','+77011016452','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-10-30 10:05:23','2026-10-30 10:05:23'),(15,'Мадина Ержанова','user13@ecocity.wsk','+77011017823','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-10-31 10:05:23','2026-10-31 10:05:23'),(16,'Санжар Калиев','user14@ecocity.wsk','+77011019194','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-11-01 10:05:23','2026-11-01 10:05:23'),(17,'Ольга Петрова','user15@ecocity.wsk','+77011020565','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-11-02 10:05:23','2026-11-02 10:05:23'),(18,'Бауыржан Утепов','user16@ecocity.wsk','+77011021936','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-11-03 10:05:23','2026-11-03 10:05:23'),(19,'Айдана Смагулова','user17@ecocity.wsk','+77011023307','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-11-04 10:05:23','2026-11-04 10:05:23'),(20,'Ильяс Рахимов','user18@ecocity.wsk','+77011024678','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-11-05 10:05:23','2026-11-05 10:05:23'),(21,'Гульнара Ибраева','user19@ecocity.wsk','+77011026049','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-11-06 10:05:23','2026-11-06 10:05:23'),(22,'Максим Ковалёв','user20@ecocity.wsk','+77011027420','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-11-07 10:05:23','2026-11-07 10:05:23'),(23,'Сабина Жакупова','user21@ecocity.wsk','+77011028791','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-11-08 10:05:23','2026-11-08 10:05:23'),(24,'Азамат Темирханов','user22@ecocity.wsk','+77011030162','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-11-09 10:05:23','2026-11-09 10:05:23'),(25,'Лаура Бекмуханова','user23@ecocity.wsk','+77011031533','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-11-10 10:05:23','2026-11-10 10:05:23'),(26,'Олжас Нургалиев','user24@ecocity.wsk','+77011032904','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-11-11 10:05:23','2026-11-11 10:05:23'),(27,'Виктория Ким','user25@ecocity.wsk','+77011034275','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-11-12 10:05:23','2026-11-12 10:05:23'),(28,'Ринат Шарипов','user26@ecocity.wsk','+77011035646','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-11-13 10:05:23','2026-11-13 10:05:23'),(29,'Әсем Төлеуова','user27@ecocity.wsk','+77011037017','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-11-14 10:05:23','2026-11-14 10:05:23'),(30,'Дмитрий Соколов','user28@ecocity.wsk','+77011038388','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-11-15 10:05:23','2026-11-15 10:05:23'),(31,'Арайлым Есенова','user29@ecocity.wsk','+77011039759','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',0,NULL,NULL,0,NULL,'2026-11-16 10:05:23','2026-11-16 10:05:23'),(32,'Кайрат Мамыров','user30@ecocity.wsk','+77011041130','$2y$12$D8H.OMFAyENKMNJuxSY2SuIxNQ2.nA0ZKZtQiamp5Wm8DnSvT.OxC','user',1,'Нарушение правил сообщества','2026-12-14 10:05:23',0,NULL,'2026-11-17 10:05:23','2026-11-17 10:05:23');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `volunteer_applications`
--

DROP TABLE IF EXISTS `volunteer_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `volunteer_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `participation` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `team_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direction_id` bigint unsigned NOT NULL,
  `time_slots` json NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `reject_reason` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `volunteer_applications_direction_id_foreign` (`direction_id`),
  KEY `volunteer_applications_reviewed_by_foreign` (`reviewed_by`),
  KEY `volunteer_applications_user_id_foreign` (`user_id`),
  KEY `volunteer_applications_status_created_at_index` (`status`,`created_at`),
  KEY `volunteer_applications_full_name_index` (`full_name`),
  KEY `volunteer_applications_email_index` (`email`),
  CONSTRAINT `volunteer_applications_direction_id_foreign` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `volunteer_applications_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `volunteer_applications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `volunteer_applications_participation_check` CHECK ((`participation` in (_utf8mb4'individual',_utf8mb4'team'))),
  CONSTRAINT `volunteer_applications_status_check` CHECK ((`status` in (_utf8mb4'pending',_utf8mb4'approved',_utf8mb4'rejected')))
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `volunteer_applications`
--

LOCK TABLES `volunteer_applications` WRITE;
/*!40000 ALTER TABLE `volunteer_applications` DISABLE KEYS */;
INSERT INTO `volunteer_applications` VALUES (1,'Мария Иванова','maria.ivanova@example.com','+77051112233','individual',NULL,1,'[\"weekend\"]','Хочу участвовать в уборках по выходным.','pending',NULL,NULL,NULL,NULL,'127.0.0.1','2026-12-14 10:05:23','2026-12-17 10:05:25'),(2,'Ержан Сапаров','erzhan.saparov@example.com','+77052223344','team','Листопад',4,'[\"weekday_evening\", \"weekend\"]','Друзья уже в команде «Листопад».','pending',NULL,NULL,NULL,NULL,'127.0.0.1','2026-12-15 10:05:23','2026-12-17 10:05:25'),(3,'Алина Цой','alina.tsoy@example.com','+77053334455','team','Новые лица',3,'[\"weekday_morning\"]',NULL,'pending',NULL,NULL,NULL,NULL,'127.0.0.1','2026-12-16 10:05:23','2026-12-17 10:05:25'),(4,'Арайлым Есенова','user29@ecocity.wsk','+77011039759','individual',NULL,2,'[\"weekend\", \"weekday_evening\"]','Люблю работать у воды.','approved',NULL,1,'2026-11-28 10:05:23',31,'127.0.0.1','2026-11-27 10:05:23','2026-12-17 10:05:25'),(5,'Пётр Сидоров','petr.sidorov@example.com','+77054445566','individual',NULL,1,'[\"weekday_morning\"]','Готов помочь.','rejected','Указанный телефон не отвечает, а письма возвращаются. Подайте заявку повторно с актуальными контактами.',1,'2026-12-08 10:05:23',NULL,'127.0.0.1','2026-12-07 10:05:23','2026-12-17 10:05:25');
/*!40000 ALTER TABLE `volunteer_applications` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed
-- MySQL dump 10.13  Distrib 8.4.7, for Win64 (x86_64)
--
-- Host: MySQL-8.4    Database: ecocity
-- ------------------------------------------------------
-- Server version	8.4.7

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
-- Table structure for table `sessions`
--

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

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `job_batches`
--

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
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed
