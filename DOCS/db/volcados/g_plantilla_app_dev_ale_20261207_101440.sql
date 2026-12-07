-- MySQL dump 10.13  Distrib 9.1.0, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: g_plantilla_app
-- ------------------------------------------------------
-- Server version	9.1.0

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
-- Table structure for table `auditoria_operacion`
--

DROP TABLE IF EXISTS `auditoria_operacion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `auditoria_operacion` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_usuario` bigint unsigned DEFAULT NULL,
  `id_sucursal` bigint unsigned DEFAULT NULL,
  `operacion` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `referencia` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `datos` json NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `request_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `auditoria_operacion_id_sucursal_fecha_index` (`id_sucursal`,`fecha`),
  KEY `auditoria_operacion_id_usuario_fecha_index` (`id_usuario`,`fecha`),
  CONSTRAINT `auditoria_operacion_id_sucursal_foreign` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursal` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `auditoria_operacion_id_usuario_foreign` FOREIGN KEY (`id_usuario`) REFERENCES `persona` (`id_persona`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `auditoria_operacion`
--

LOCK TABLES `auditoria_operacion` WRITE;
/*!40000 ALTER TABLE `auditoria_operacion` DISABLE KEYS */;
INSERT INTO `auditoria_operacion` VALUES (1,NULL,NULL,'usuario.aprovisionar','persona:1','{\"rol\": \"administrador\", \"usuario\": \"admin\"}',NULL,NULL,'de1eb888-6265-44a9-974e-7a8613515804','2026-12-07 17:23:44'),(2,NULL,NULL,'usuario.aprovisionar','persona:2','{\"rol\": \"administrador\", \"usuario\": \"revisor\"}',NULL,NULL,'88fc0822-27f5-497c-89a1-95eb88e197f8','2026-12-07 17:23:46'),(3,NULL,NULL,'usuario.aprovisionar','persona:3','{\"rol\": \"operador-sucursal\", \"usuario\": \"operador\"}',NULL,NULL,'1dbc3448-2c93-4ea5-92cc-52ff8d180f36','2026-12-07 17:23:46'),(8,1,NULL,'sesion.iniciar','persona:1','[]','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','b9685587-16e0-49a2-a585-aa1d470257d8','2026-12-07 17:43:25'),(9,1,NULL,'usuario.cambiar_password','persona:1','[]','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','ce04c84e-15bd-4546-95d3-7adf3fee37e0','2026-12-07 17:45:23'),(10,1,NULL,'menu.actualizar','menu_item:14','{\"antes\": {\"icono\": null, \"orden\": 100, \"status\": 1, \"titulo\": \"Módulos\", \"visible\": 1, \"modulo_id\": 10, \"parent_id\": 11, \"created_at\": \"2026-12-07T12:39:19.000000Z\", \"updated_at\": \"2026-12-07T12:39:19.000000Z\", \"idmenu_item\": 14, \"implemented\": 1, \"ruta_nombre\": \"modulos.index\"}, \"despues\": {\"icono\": null, \"orden\": \"100\", \"status\": 1, \"titulo\": \"Módulos\", \"visible\": \"1\", \"modulo_id\": 10, \"parent_id\": \"11\", \"created_at\": \"2026-12-07T12:39:19.000000Z\", \"updated_at\": \"2026-12-07T12:39:19.000000Z\", \"idmenu_item\": 14, \"implemented\": 1, \"ruta_nombre\": \"modulos.index\"}}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','35334e8d-d3e1-472c-b553-23d0de7f7daa','2026-12-07 17:47:21'),(11,1,2,'contexto.cambiar_sucursal','sucursal:2','[]','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','7b5bbbe7-4f3e-408a-9ce4-a0eaf06ae248','2026-12-07 17:47:44'),(12,1,1,'contexto.cambiar_sucursal','sucursal:1','[]','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','76d0e2b9-c533-4837-aa46-ed3563ed9d44','2026-12-07 17:47:47'),(13,1,2,'contexto.cambiar_sucursal','sucursal:2','[]','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','46002bc0-efb8-4fd4-bbcc-cf9a4b3431d4','2026-12-07 17:47:49'),(14,1,NULL,'sesion.cerrar','persona:1','[]','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','c38d9cac-81ab-44e6-92dd-e756b10c0d09','2026-12-07 17:51:25'),(15,1,NULL,'sesion.iniciar','persona:1','[]','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','929ac114-0573-43ae-879c-06f3891a1e87','2026-12-07 17:51:53'),(16,1,NULL,'usuario.actualizar','persona:1','{\"antes\": {\"ci\": null, \"cel\": null, \"rol\": {\"idrol\": 1, \"codigo\": \"administrador\", \"status\": true, \"nombrerol\": \"Administrador\", \"created_at\": \"2026-12-07T12:39:19.000000Z\", \"updated_at\": \"2026-12-07T12:39:19.000000Z\", \"descripcion\": \"Perfil administrativo de la primera entrega\", \"version_permisos\": 1}, \"cargo\": null, \"email\": \"admin@example.test\", \"id_rol\": 1, \"nombre\": \"Admin\", \"status\": 1, \"usuario\": \"admin\", \"apellido\": \"Plantilla\", \"created_at\": \"2026-12-07T13:23:43.000000Z\", \"id_persona\": 1, \"sucursales\": [1, 2], \"terminales\": [], \"updated_at\": \"2026-12-07T13:45:23.000000Z\", \"auth_version\": 2, \"email_verified_at\": null, \"id_sucursal_default\": 1, \"two_factor_confirmed_at\": null}, \"despues\": {\"ci\": null, \"cel\": null, \"rol\": {\"idrol\": 1, \"codigo\": \"administrador\", \"status\": true, \"nombrerol\": \"Administrador\", \"created_at\": \"2026-12-07T12:39:19.000000Z\", \"updated_at\": \"2026-12-07T12:39:19.000000Z\", \"descripcion\": \"Perfil administrativo de la primera entrega\", \"version_permisos\": 1}, \"cargo\": null, \"email\": \"admin@example.test\", \"id_rol\": 1, \"nombre\": \"Admin\", \"status\": 1, \"usuario\": \"admin\", \"apellido\": \"Plantilla\", \"created_at\": \"2026-12-07T13:23:43.000000Z\", \"id_persona\": 1, \"updated_at\": \"2026-12-07T13:52:46.000000Z\", \"auth_version\": 3, \"email_verified_at\": null, \"id_sucursal_default\": \"1\", \"two_factor_confirmed_at\": null}, \"sucursales\": [1, 2], \"terminales\": []}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','5a33745b-a4fe-4f90-be51-907f65310b5c','2026-12-07 17:52:46'),(17,1,NULL,'sesion.iniciar','persona:1','[]','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','f558e7f4-152a-433a-a4c7-ff654999c8b5','2026-12-07 17:54:54');
/*!40000 ALTER TABLE `auditoria_operacion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `autorizacion_operacion`
--

DROP TABLE IF EXISTS `autorizacion_operacion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `autorizacion_operacion` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_sucursal` bigint unsigned DEFAULT NULL,
  `solicitante` bigint unsigned NOT NULL,
  `aprobador` bigint unsigned DEFAULT NULL,
  `ejecutor` bigint unsigned DEFAULT NULL,
  `accion` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `documento` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `motivo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` json NOT NULL,
  `huella` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` enum('solicitada','autorizada','rechazada','ejecutada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'solicitada',
  `version` bigint unsigned NOT NULL DEFAULT '1',
  `fecha` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expira_en` timestamp NOT NULL,
  `fecha_aprobacion` timestamp NULL DEFAULT NULL,
  `fecha_ejecucion` timestamp NULL DEFAULT NULL,
  `resultado` json DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `autorizacion_operacion_id_sucursal_foreign` (`id_sucursal`),
  KEY `autorizacion_operacion_solicitante_foreign` (`solicitante`),
  KEY `autorizacion_operacion_aprobador_foreign` (`aprobador`),
  KEY `autorizacion_operacion_ejecutor_foreign` (`ejecutor`),
  CONSTRAINT `autorizacion_operacion_aprobador_foreign` FOREIGN KEY (`aprobador`) REFERENCES `persona` (`id_persona`) ON DELETE RESTRICT,
  CONSTRAINT `autorizacion_operacion_ejecutor_foreign` FOREIGN KEY (`ejecutor`) REFERENCES `persona` (`id_persona`) ON DELETE RESTRICT,
  CONSTRAINT `autorizacion_operacion_id_sucursal_foreign` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursal` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `autorizacion_operacion_solicitante_foreign` FOREIGN KEY (`solicitante`) REFERENCES `persona` (`id_persona`) ON DELETE RESTRICT,
  CONSTRAINT `aprobador_distinto_check` CHECK (((`aprobador` is null) or (`aprobador` <> `solicitante`)))
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `autorizacion_operacion`
--

LOCK TABLES `autorizacion_operacion` WRITE;
/*!40000 ALTER TABLE `autorizacion_operacion` DISABLE KEYS */;
/*!40000 ALTER TABLE `autorizacion_operacion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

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

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('naraservices-cache-1c31ecdcf43a4c45335e125fdd661c66','i:1;',1796651754),('naraservices-cache-1c31ecdcf43a4c45335e125fdd661c66:timer','i:1796651754;',1796651754),('naraservices-cache-94d92f976fd06fd3e8cf53ec4e03d646','i:1;',1796651754),('naraservices-cache-94d92f976fd06fd3e8cf53ec4e03d646:timer','i:1796651754;',1796651754);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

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

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `capacidad`
--

DROP TABLE IF EXISTS `capacidad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `capacidad` (
  `codigo` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `capacidad`
--

LOCK TABLES `capacidad` WRITE;
/*!40000 ALTER TABLE `capacidad` DISABLE KEYS */;
INSERT INTO `capacidad` VALUES ('audit','audit',1),('branches','branches',1),('configuration','configuration',1),('configuration.approve','Aprobar parámetros institucionales protegidos',1),('dashboard','dashboard',1),('organization','organization',1),('security','security',1),('users','users',1);
/*!40000 ALTER TABLE `capacidad` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `configuracion`
--

DROP TABLE IF EXISTS `configuracion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `configuracion` (
  `id_config` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_institucion` bigint unsigned NOT NULL,
  `id_sucursal` bigint unsigned DEFAULT NULL,
  `scope_sucursal` bigint unsigned GENERATED ALWAYS AS (coalesce(`id_sucursal`,0)) STORED,
  `clave` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `grupo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_dato` enum('string','boolean','integer','decimal','json') COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` json NOT NULL,
  `permite_sobrescritura` tinyint(1) NOT NULL DEFAULT '0',
  `protegido` tinyint(1) NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `version` bigint unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_config`),
  UNIQUE KEY `configuracion_ambito_clave_unique` (`id_institucion`,`scope_sucursal`,`clave`),
  KEY `configuracion_id_sucursal_foreign` (`id_sucursal`),
  KEY `configuracion_id_institucion_id_sucursal_foreign` (`id_institucion`,`id_sucursal`),
  CONSTRAINT `configuracion_id_institucion_foreign` FOREIGN KEY (`id_institucion`) REFERENCES `institucion` (`id_institucion`) ON DELETE RESTRICT,
  CONSTRAINT `configuracion_id_institucion_id_sucursal_foreign` FOREIGN KEY (`id_institucion`, `id_sucursal`) REFERENCES `sucursal` (`id_institucion`, `id`) ON DELETE RESTRICT,
  CONSTRAINT `configuracion_id_sucursal_foreign` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursal` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `configuracion`
--

LOCK TABLES `configuracion` WRITE;
/*!40000 ALTER TABLE `configuracion` DISABLE KEYS */;
INSERT INTO `configuracion` (`id_config`, `id_institucion`, `id_sucursal`, `clave`, `grupo`, `tipo_dato`, `valor`, `permite_sobrescritura`, `protegido`, `status`, `version`, `created_at`, `updated_at`) VALUES (1,1,NULL,'sistema.idioma','sistema','string','\"es\"',1,0,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(2,1,NULL,'sistema.zona_horaria','sistema','string','\"America/La_Paz\"',1,0,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(3,1,NULL,'interfaz.nombre_corto','interfaz','string','\"NaraServices\"',1,0,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(4,1,NULL,'interfaz.mostrar_contacto','interfaz','boolean','true',1,0,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(5,1,NULL,'seguridad.sesion_minutos','seguridad','integer','120',0,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19');
/*!40000 ALTER TABLE `configuracion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `correlativo`
--

DROP TABLE IF EXISTS `correlativo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `correlativo` (
  `id_correlativo` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_sucursal` bigint unsigned NOT NULL,
  `gestion` smallint unsigned NOT NULL,
  `clave` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ultimo` bigint unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_correlativo`),
  UNIQUE KEY `correlativo_id_sucursal_clave_gestion_unique` (`id_sucursal`,`clave`,`gestion`),
  KEY `correlativo_id_sucursal_gestion_foreign` (`id_sucursal`,`gestion`),
  CONSTRAINT `correlativo_id_sucursal_foreign` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursal` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `correlativo_id_sucursal_gestion_foreign` FOREIGN KEY (`id_sucursal`, `gestion`) REFERENCES `gestion_sucursal` (`id_sucursal`, `gestion`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `correlativo`
--

LOCK TABLES `correlativo` WRITE;
/*!40000 ALTER TABLE `correlativo` DISABLE KEYS */;
INSERT INTO `correlativo` VALUES (1,1,2026,'PRUEBA_ADMINISTRATIVA',0),(2,2,2026,'PRUEBA_ADMINISTRATIVA',0);
/*!40000 ALTER TABLE `correlativo` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gestion`
--

DROP TABLE IF EXISTS `gestion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `gestion` (
  `gestion` smallint unsigned NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`gestion`),
  CONSTRAINT `gestion_fechas_check` CHECK ((`fecha_inicio` <= `fecha_fin`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gestion`
--

LOCK TABLES `gestion` WRITE;
/*!40000 ALTER TABLE `gestion` DISABLE KEYS */;
INSERT INTO `gestion` VALUES (2026,'2026-01-01','2026-12-31','Gestión administrativa',1);
/*!40000 ALTER TABLE `gestion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gestion_sucursal`
--

DROP TABLE IF EXISTS `gestion_sucursal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `gestion_sucursal` (
  `id_sucursal` bigint unsigned NOT NULL,
  `gestion` smallint unsigned NOT NULL,
  `cerrada` tinyint(1) NOT NULL DEFAULT '0',
  `cerrada_en` timestamp NULL DEFAULT NULL,
  `cerrada_por` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id_sucursal`,`gestion`),
  KEY `gestion_sucursal_gestion_foreign` (`gestion`),
  KEY `gestion_sucursal_cerrada_por_foreign` (`cerrada_por`),
  CONSTRAINT `gestion_sucursal_cerrada_por_foreign` FOREIGN KEY (`cerrada_por`) REFERENCES `persona` (`id_persona`) ON DELETE RESTRICT,
  CONSTRAINT `gestion_sucursal_gestion_foreign` FOREIGN KEY (`gestion`) REFERENCES `gestion` (`gestion`) ON DELETE RESTRICT,
  CONSTRAINT `gestion_sucursal_id_sucursal_foreign` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursal` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gestion_sucursal`
--

LOCK TABLES `gestion_sucursal` WRITE;
/*!40000 ALTER TABLE `gestion_sucursal` DISABLE KEYS */;
INSERT INTO `gestion_sucursal` VALUES (1,2026,0,NULL,NULL),(2,2026,0,NULL,NULL);
/*!40000 ALTER TABLE `gestion_sucursal` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `institucion`
--

DROP TABLE IF EXISTS `institucion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `institucion` (
  `id_institucion` bigint unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `razon_social` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `identificacion_tributaria` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_institucion`),
  UNIQUE KEY `institucion_codigo_unique` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `institucion`
--

LOCK TABLES `institucion` WRITE;
/*!40000 ALTER TABLE `institucion` DISABLE KEYS */;
INSERT INTO `institucion` VALUES (1,'NARA','NaraServices','Organización de prueba',NULL,NULL,NULL,'contacto@example.test',NULL,1,'2026-12-07 16:39:19','2026-12-07 16:39:19');
/*!40000 ALTER TABLE `institucion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `institucion_contacto`
--

DROP TABLE IF EXISTS `institucion_contacto`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `institucion_contacto` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_institucion` bigint unsigned NOT NULL,
  `tipo` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `institucion_contacto_id_institucion_foreign` (`id_institucion`),
  CONSTRAINT `institucion_contacto_id_institucion_foreign` FOREIGN KEY (`id_institucion`) REFERENCES `institucion` (`id_institucion`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `institucion_contacto`
--

LOCK TABLES `institucion_contacto` WRITE;
/*!40000 ALTER TABLE `institucion_contacto` DISABLE KEYS */;
/*!40000 ALTER TABLE `institucion_contacto` ENABLE KEYS */;
UNLOCK TABLES;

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

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_intentos`
--

DROP TABLE IF EXISTS `login_intentos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_intentos` (
  `id_intento` bigint unsigned NOT NULL AUTO_INCREMENT,
  `usuario` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `exitoso` tinyint(1) NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_intento` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_intento`),
  KEY `login_intentos_usuario_fecha_intento_index` (`usuario`,`fecha_intento`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_intentos`
--

LOCK TABLES `login_intentos` WRITE;
/*!40000 ALTER TABLE `login_intentos` DISABLE KEYS */;
INSERT INTO `login_intentos` VALUES (1,'admin',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','2026-12-07 17:43:25'),(2,'admin',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','2026-12-07 17:51:53'),(3,'admin',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','2026-12-07 17:54:54');
/*!40000 ALTER TABLE `login_intentos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `menu_item`
--

DROP TABLE IF EXISTS `menu_item`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `menu_item` (
  `idmenu_item` bigint unsigned NOT NULL AUTO_INCREMENT,
  `modulo_id` bigint unsigned DEFAULT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `titulo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ruta_nombre` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `icono` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `orden` int unsigned NOT NULL DEFAULT '0',
  `visible` tinyint(1) NOT NULL DEFAULT '1',
  `implemented` tinyint(1) NOT NULL DEFAULT '1',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idmenu_item`),
  KEY `menu_item_modulo_id_foreign` (`modulo_id`),
  KEY `menu_item_parent_id_foreign` (`parent_id`),
  CONSTRAINT `menu_item_modulo_id_foreign` FOREIGN KEY (`modulo_id`) REFERENCES `modulo` (`idmodulo`) ON DELETE RESTRICT,
  CONSTRAINT `menu_item_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `menu_item` (`idmenu_item`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `menu_item`
--

LOCK TABLES `menu_item` WRITE;
/*!40000 ALTER TABLE `menu_item` DISABLE KEYS */;
INSERT INTO `menu_item` VALUES (1,NULL,NULL,'Inicio',NULL,NULL,0,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(2,1,1,'Resumen general','dashboard.index',NULL,10,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(3,NULL,NULL,'Organización',NULL,NULL,10,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(4,2,3,'Institución','institucion.index',NULL,20,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(5,3,3,'Contactos','contactos.index',NULL,30,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(6,4,3,'Sucursales','sucursales.index',NULL,40,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(7,5,3,'Terminales','terminales.index',NULL,50,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(8,NULL,NULL,'Configuración',NULL,NULL,20,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(9,6,8,'Parámetros','parametros.index',NULL,60,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(10,7,8,'Gestiones y contadores','gestiones.index',NULL,70,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(11,NULL,NULL,'Seguridad',NULL,NULL,30,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(12,8,11,'Usuarios y asignaciones','usuarios.index',NULL,80,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(13,9,11,'Roles y permisos','roles.index',NULL,90,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(14,10,11,'Módulos','modulos.index',NULL,100,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(15,11,11,'Navegación','menu.index',NULL,110,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(16,12,11,'Sesiones','sesiones.index',NULL,120,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(17,NULL,NULL,'Trazabilidad',NULL,NULL,40,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(18,13,17,'Intentos de acceso','accesos.index',NULL,130,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(19,14,17,'Autorizaciones','autorizaciones.index',NULL,140,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(20,15,17,'Auditoría','auditoria.index',NULL,150,1,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19');
/*!40000 ALTER TABLE `menu_item` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_foundation_tables',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `modulo`
--

DROP TABLE IF EXISTS `modulo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `modulo` (
  `idmodulo` bigint unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `titulo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capacidad_base` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ruta_nombre` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `implemented` tinyint(1) NOT NULL DEFAULT '1',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idmodulo`),
  UNIQUE KEY `modulo_codigo_unique` (`codigo`),
  KEY `modulo_capacidad_base_foreign` (`capacidad_base`),
  KEY `modulo_parent_id_foreign` (`parent_id`),
  CONSTRAINT `modulo_capacidad_base_foreign` FOREIGN KEY (`capacidad_base`) REFERENCES `capacidad` (`codigo`) ON DELETE RESTRICT,
  CONSTRAINT `modulo_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `modulo` (`idmodulo`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `modulo`
--

LOCK TABLES `modulo` WRITE;
/*!40000 ALTER TABLE `modulo` DISABLE KEYS */;
INSERT INTO `modulo` VALUES (1,'dashboard','Resumen general','dashboard','dashboard.index',NULL,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(2,'institucion','Institución','organization','institucion.index',NULL,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(3,'contactos','Contactos','organization','contactos.index',NULL,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(4,'sucursales','Sucursales','branches','sucursales.index',NULL,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(5,'terminales','Terminales','branches','terminales.index',NULL,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(6,'parametros','Parámetros','configuration','parametros.index',NULL,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(7,'gestiones','Gestiones y contadores','configuration','gestiones.index',NULL,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(8,'usuarios','Usuarios y asignaciones','users','usuarios.index',NULL,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(9,'roles','Roles y permisos','security','roles.index',NULL,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(10,'modulos','Módulos','security','modulos.index',NULL,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(11,'menu','Navegación','security','menu.index',NULL,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(12,'sesiones','Sesiones','security','sesiones.index',NULL,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(13,'accesos','Intentos de acceso','audit','accesos.index',NULL,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(14,'autorizaciones','Autorizaciones','configuration','autorizaciones.index',NULL,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(15,'auditoria','Auditoría','audit','auditoria.index',NULL,1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19');
/*!40000 ALTER TABLE `modulo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `operacion_idempotente`
--

DROP TABLE IF EXISTS `operacion_idempotente`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `operacion_idempotente` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_usuario` bigint unsigned NOT NULL,
  `id_sucursal` bigint unsigned DEFAULT NULL,
  `scope_sucursal` bigint unsigned GENERATED ALWAYS AS (coalesce(`id_sucursal`,0)) STORED,
  `operacion` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `clave` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `huella` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `resultado` json DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idempotencia_ambito_unique` (`id_usuario`,`scope_sucursal`,`operacion`,`clave`),
  KEY `operacion_idempotente_id_sucursal_foreign` (`id_sucursal`),
  CONSTRAINT `operacion_idempotente_id_sucursal_foreign` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursal` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `operacion_idempotente_id_usuario_foreign` FOREIGN KEY (`id_usuario`) REFERENCES `persona` (`id_persona`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `operacion_idempotente`
--

LOCK TABLES `operacion_idempotente` WRITE;
/*!40000 ALTER TABLE `operacion_idempotente` DISABLE KEYS */;
/*!40000 ALTER TABLE `operacion_idempotente` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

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

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permisos`
--

DROP TABLE IF EXISTS `permisos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permisos` (
  `idpermiso` bigint unsigned NOT NULL AUTO_INCREMENT,
  `rolid` bigint unsigned NOT NULL,
  `moduloid` bigint unsigned NOT NULL,
  `r` tinyint(1) NOT NULL DEFAULT '0',
  `w` tinyint(1) NOT NULL DEFAULT '0',
  `u` tinyint(1) NOT NULL DEFAULT '0',
  `d` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`idpermiso`),
  UNIQUE KEY `permisos_rolid_moduloid_unique` (`rolid`,`moduloid`),
  KEY `permisos_moduloid_foreign` (`moduloid`),
  CONSTRAINT `permisos_moduloid_foreign` FOREIGN KEY (`moduloid`) REFERENCES `modulo` (`idmodulo`) ON DELETE RESTRICT,
  CONSTRAINT `permisos_rolid_foreign` FOREIGN KEY (`rolid`) REFERENCES `rol` (`idrol`) ON DELETE RESTRICT,
  CONSTRAINT `permisos_flags_check` CHECK (((`r` in (0,1)) and (`w` in (0,1)) and (`u` in (0,1)) and (`d` in (0,1))))
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permisos`
--

LOCK TABLES `permisos` WRITE;
/*!40000 ALTER TABLE `permisos` DISABLE KEYS */;
INSERT INTO `permisos` VALUES (1,1,1,1,1,1,1),(2,4,1,1,0,0,0),(3,5,1,1,0,0,0),(4,1,2,1,1,1,1),(5,4,2,0,0,0,0),(6,5,2,0,0,0,0),(7,1,3,1,1,1,1),(8,4,3,0,0,0,0),(9,5,3,0,0,0,0),(10,1,4,1,1,1,1),(11,4,4,0,0,0,0),(12,5,4,1,0,0,0),(13,1,5,1,1,1,1),(14,4,5,0,0,0,0),(15,5,5,1,0,0,0),(16,1,6,1,1,1,1),(17,4,6,0,0,0,0),(18,5,6,1,0,1,0),(19,1,7,1,1,1,1),(20,4,7,0,0,0,0),(21,5,7,0,0,0,0),(22,1,8,1,1,1,1),(23,4,8,0,0,0,0),(24,5,8,0,0,0,0),(25,1,9,1,1,1,1),(26,4,9,0,0,0,0),(27,5,9,0,0,0,0),(28,1,10,1,1,1,1),(29,4,10,0,0,0,0),(30,5,10,0,0,0,0),(31,1,11,1,1,1,1),(32,4,11,0,0,0,0),(33,5,11,0,0,0,0),(34,1,12,1,1,1,1),(35,4,12,0,0,0,0),(36,5,12,0,0,0,0),(37,1,13,1,1,1,1),(38,4,13,0,0,0,0),(39,5,13,0,0,0,0),(40,1,14,1,1,1,1),(41,4,14,0,0,0,0),(42,5,14,0,0,0,0),(43,1,15,1,1,1,1),(44,4,15,0,0,0,0),(45,5,15,0,0,0,0);
/*!40000 ALTER TABLE `permisos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `persona`
--

DROP TABLE IF EXISTS `persona`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `persona` (
  `id_persona` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ci` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `usuario` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cel` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cargo` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` tinyint unsigned NOT NULL DEFAULT '1',
  `id_rol` bigint unsigned NOT NULL,
  `id_sucursal_default` bigint unsigned DEFAULT NULL,
  `auth_version` bigint unsigned NOT NULL DEFAULT '1',
  `must_change_password` tinyint(1) NOT NULL DEFAULT '1',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `two_factor_secret` text COLLATE utf8mb4_unicode_ci,
  `two_factor_recovery_codes` text COLLATE utf8mb4_unicode_ci,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_persona`),
  UNIQUE KEY `persona_email_unique` (`email`),
  UNIQUE KEY `persona_usuario_unique` (`usuario`),
  UNIQUE KEY `persona_ci_unique` (`ci`),
  KEY `persona_id_rol_foreign` (`id_rol`),
  KEY `persona_id_sucursal_default_foreign` (`id_sucursal_default`),
  KEY `persona_status_id_rol_index` (`status`,`id_rol`),
  CONSTRAINT `persona_id_rol_foreign` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`idrol`) ON DELETE RESTRICT,
  CONSTRAINT `persona_id_sucursal_default_foreign` FOREIGN KEY (`id_sucursal_default`) REFERENCES `sucursal` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `persona_status_check` CHECK ((`status` in (0,1,2)))
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `persona`
--

LOCK TABLES `persona` WRITE;
/*!40000 ALTER TABLE `persona` DISABLE KEYS */;
INSERT INTO `persona` VALUES (1,NULL,'Admin','Plantilla','admin@example.test','admin','$2y$12$jFL5IwXLB.F.7JxUTHeIPOvyt9wzYu10q.CdiUFqmwRzmVjLN6zlm',NULL,NULL,1,1,1,3,0,NULL,NULL,NULL,NULL,NULL,'2026-12-07 17:23:43','2026-12-07 17:52:46'),(2,NULL,'Revisor','Plantilla','revisor@example.test','revisor','$2y$12$f42nfHjrCiWdWfZVTj1j9e5jN73PJcTbzlzGwc3RoCm/vSLYCGmYe',NULL,NULL,1,1,1,1,1,NULL,NULL,NULL,NULL,NULL,'2026-12-07 17:23:45','2026-12-07 17:23:45'),(3,NULL,'Operador','Plantilla','operador@example.test','operador','$2y$12$3IBqL7ocxupuyGaS4C4l8./i63ChVhDOhBexipVlbIAaShYV8DNpq',NULL,NULL,1,5,2,1,1,NULL,NULL,NULL,NULL,NULL,'2026-12-07 17:23:46','2026-12-07 17:23:46');
/*!40000 ALTER TABLE `persona` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `persona_sucursal`
--

DROP TABLE IF EXISTS `persona_sucursal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `persona_sucursal` (
  `id_usuario` bigint unsigned NOT NULL,
  `id_sucursal` bigint unsigned NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_usuario`,`id_sucursal`),
  KEY `persona_sucursal_id_sucursal_id_usuario_index` (`id_sucursal`,`id_usuario`),
  CONSTRAINT `persona_sucursal_id_sucursal_foreign` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursal` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `persona_sucursal_id_usuario_foreign` FOREIGN KEY (`id_usuario`) REFERENCES `persona` (`id_persona`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `persona_sucursal`
--

LOCK TABLES `persona_sucursal` WRITE;
/*!40000 ALTER TABLE `persona_sucursal` DISABLE KEYS */;
INSERT INTO `persona_sucursal` VALUES (1,1,1,'2026-12-07 17:23:43','2026-12-07 17:52:46'),(1,2,1,'2026-12-07 17:23:43','2026-12-07 17:52:46'),(2,1,1,'2026-12-07 17:23:46','2026-12-07 17:23:46'),(2,2,1,'2026-12-07 17:23:46','2026-12-07 17:23:46'),(3,2,1,'2026-12-07 17:23:46','2026-12-07 17:23:46');
/*!40000 ALTER TABLE `persona_sucursal` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rol`
--

DROP TABLE IF EXISTS `rol`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rol` (
  `idrol` bigint unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombrerol` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `version_permisos` bigint unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idrol`),
  UNIQUE KEY `rol_codigo_unique` (`codigo`),
  UNIQUE KEY `rol_nombrerol_unique` (`nombrerol`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rol`
--

LOCK TABLES `rol` WRITE;
/*!40000 ALTER TABLE `rol` DISABLE KEYS */;
INSERT INTO `rol` VALUES (1,'administrador','Administrador','Perfil administrativo de la primera entrega',1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(2,'cajero','Cajero','Perfil administrativo de la primera entrega',1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(3,'bodeguero','Bodeguero','Perfil administrativo de la primera entrega',1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(4,'usuario','Usuario','Perfil administrativo de la primera entrega',1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(5,'operador-sucursal','Operador de sucursal','Perfil administrativo de la primera entrega',1,1,'2026-12-07 16:39:19','2026-12-07 16:39:19');
/*!40000 ALTER TABLE `rol` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rol_capacidad`
--

DROP TABLE IF EXISTS `rol_capacidad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rol_capacidad` (
  `id_rol` bigint unsigned NOT NULL,
  `capacidad` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alcance` enum('propio','sucursal','global') COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_rol`,`capacidad`),
  KEY `rol_capacidad_capacidad_foreign` (`capacidad`),
  CONSTRAINT `rol_capacidad_capacidad_foreign` FOREIGN KEY (`capacidad`) REFERENCES `capacidad` (`codigo`) ON DELETE RESTRICT,
  CONSTRAINT `rol_capacidad_id_rol_foreign` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`idrol`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rol_capacidad`
--

LOCK TABLES `rol_capacidad` WRITE;
/*!40000 ALTER TABLE `rol_capacidad` DISABLE KEYS */;
INSERT INTO `rol_capacidad` VALUES (1,'audit','global'),(1,'branches','global'),(1,'configuration','global'),(1,'configuration.approve','global'),(1,'dashboard','global'),(1,'organization','global'),(1,'security','global'),(1,'users','global'),(4,'dashboard','sucursal'),(5,'branches','sucursal'),(5,'configuration','sucursal'),(5,'dashboard','sucursal');
/*!40000 ALTER TABLE `rol_capacidad` ENABLE KEYS */;
UNLOCK TABLES;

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
  KEY `sessions_user_id_foreign` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`),
  CONSTRAINT `sessions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `persona` (`id_persona`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('i1TqCaAqX5zCDYAgIyPl5qfOG6NV6VggCGO0dJBT',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0','eyJfdG9rZW4iOiIwaWpDT21Jc1dHeHlnV0FHZ0ZYMFUwZlFpVG9yRDFVcWdTZk1ZNW1jIiwidXJsIjpbXSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDEzXC9hdWRpdG9yaWEiLCJyb3V0ZSI6ImF1ZGl0b3JpYS5pbmRleCJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjoxLCJwYXNzd29yZF9oYXNoX3dlYiI6IjdjMjFiZGVjNjBhNjA0ZGU4MjZhMjM3NzA0ZjdmYjdiYjM1NTFlZGY3ZTYyMWI1ZjQzYzc4OTMzNDJmODc2OTAiLCJhdXRoX3ZlcnNpb24iOlszLDEsMV0sInN1Y3Vyc2FsX2lkIjoxLCJ1bHRpbWFfYWN0aXZpZGFkIjoxNzk2NjUxODg5fQ==',1796651889),('plADslQr8nxLjzYnmtYLY8pl7m4VlaQSECykfC77',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT; Windows NT 10.0; es-BO) WindowsPowerShell/5.1.26100.9818','eyJfdG9rZW4iOiJHOVA0WGJRYjFUWTQ4aHpGU2VqTmhockRrZG9LUGZJRVM0M1dOOTBJIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDEzIiwicm91dGUiOiJob21lIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=',1796650607);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sucursal`
--

DROP TABLE IF EXISTS `sucursal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sucursal` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_institucion` bigint unsigned NOT NULL,
  `codigo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `direccion` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `zona_horaria` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'America/La_Paz',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sucursal_id_institucion_codigo_unique` (`id_institucion`,`codigo`),
  UNIQUE KEY `sucursal_id_institucion_id_unique` (`id_institucion`,`id`),
  CONSTRAINT `sucursal_id_institucion_foreign` FOREIGN KEY (`id_institucion`) REFERENCES `institucion` (`id_institucion`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sucursal`
--

LOCK TABLES `sucursal` WRITE;
/*!40000 ALTER TABLE `sucursal` DISABLE KEYS */;
INSERT INTO `sucursal` VALUES (1,1,'CENTRAL','Casa matriz','Dirección por configurar',NULL,'America/La_Paz',1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(2,1,'NORTE','Sucursal Norte','Dirección por configurar',NULL,'America/La_Paz',1,'2026-12-07 16:39:19','2026-12-07 16:39:19');
/*!40000 ALTER TABLE `sucursal` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `terminal`
--

DROP TABLE IF EXISTS `terminal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `terminal` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_sucursal` bigint unsigned NOT NULL,
  `codigo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `terminal_id_sucursal_codigo_unique` (`id_sucursal`,`codigo`),
  UNIQUE KEY `terminal_id_sucursal_nombre_unique` (`id_sucursal`,`nombre`),
  CONSTRAINT `terminal_id_sucursal_foreign` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursal` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `terminal`
--

LOCK TABLES `terminal` WRITE;
/*!40000 ALTER TABLE `terminal` DISABLE KEYS */;
INSERT INTO `terminal` VALUES (1,1,'T01','Terminal administrativa 1',1,'2026-12-07 16:39:19','2026-12-07 16:39:19'),(2,2,'T01','Terminal administrativa 1',1,'2026-12-07 16:39:19','2026-12-07 16:39:19');
/*!40000 ALTER TABLE `terminal` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `terminal_usuario`
--

DROP TABLE IF EXISTS `terminal_usuario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `terminal_usuario` (
  `id_terminal` bigint unsigned NOT NULL,
  `id_usuario` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_terminal`,`id_usuario`),
  KEY `terminal_usuario_id_usuario_foreign` (`id_usuario`),
  CONSTRAINT `terminal_usuario_id_terminal_foreign` FOREIGN KEY (`id_terminal`) REFERENCES `terminal` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `terminal_usuario_id_usuario_foreign` FOREIGN KEY (`id_usuario`) REFERENCES `persona` (`id_persona`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `terminal_usuario`
--

LOCK TABLES `terminal_usuario` WRITE;
/*!40000 ALTER TABLE `terminal_usuario` DISABLE KEYS */;
/*!40000 ALTER TABLE `terminal_usuario` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'g_plantilla_app'
--

--
-- Dumping routines for database 'g_plantilla_app'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-07 10:14:41
