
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

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `bdsabimedicjesus` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `bdsabimedicjesus`;
DROP TABLE IF EXISTS `ajustes_inventario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ajustes_inventario` (
  `id_ajuste` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `numero_ajuste` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_sucursal` int(10) unsigned NOT NULL,
  `id_usuario_responsable` int(10) unsigned NOT NULL,
  `id_usuario_aprueba` int(10) unsigned DEFAULT NULL,
  `fecha_ajuste` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `motivo` enum('Conteo_Fisico','Diferencia_Registro','Deterioro','Error_Captura','Otro') COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` enum('Borrador','Pendiente_Aprobacion','Confirmado','Rechazado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Borrador',
  `fecha_aprobacion` datetime DEFAULT NULL,
  `cantidad_enviada` int(10) unsigned DEFAULT NULL,
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  `fecha_aplicacion` datetime DEFAULT NULL,
  `id_usuario_aplica` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id_ajuste`),
  UNIQUE KEY `numero_ajuste` (`numero_ajuste`),
  KEY `id_sucursal` (`id_sucursal`),
  KEY `id_usuario_responsable` (`id_usuario_responsable`),
  KEY `id_usuario_aprueba` (`id_usuario_aprueba`),
  CONSTRAINT `ajustes_inventario_ibfk_1` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`) ON UPDATE CASCADE,
  CONSTRAINT `ajustes_inventario_ibfk_2` FOREIGN KEY (`id_usuario_responsable`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE,
  CONSTRAINT `ajustes_inventario_ibfk_3` FOREIGN KEY (`id_usuario_aprueba`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `ajustes_inventario` WRITE;
/*!40000 ALTER TABLE `ajustes_inventario` DISABLE KEYS */;
/*!40000 ALTER TABLE `ajustes_inventario` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `ajustes_inventario_detalle`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ajustes_inventario_detalle` (
  `id_detalle_ajuste` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_ajuste` int(10) unsigned NOT NULL,
  `id_producto` int(10) unsigned NOT NULL,
  `cantidad_sistema` int(10) unsigned NOT NULL,
  `cantidad_fisica` int(10) unsigned NOT NULL,
  `diferencia` int(11) GENERATED ALWAYS AS ((cast(`cantidad_fisica` as signed) - cast(`cantidad_sistema` as signed))) STORED,
  `motivo_detalle` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_detalle_ajuste`),
  KEY `id_ajuste` (`id_ajuste`),
  KEY `id_producto` (`id_producto`),
  CONSTRAINT `ajustes_inventario_detalle_ibfk_1` FOREIGN KEY (`id_ajuste`) REFERENCES `ajustes_inventario` (`id_ajuste`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `ajustes_inventario_detalle_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `insumos` (`id_producto`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `ajustes_inventario_detalle` WRITE;
/*!40000 ALTER TABLE `ajustes_inventario_detalle` DISABLE KEYS */;
/*!40000 ALTER TABLE `ajustes_inventario_detalle` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `alertas_inventario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `alertas_inventario` (
  `id_alerta` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_sucursal` int(10) unsigned NOT NULL,
  `id_producto` int(10) unsigned NOT NULL,
  `tipo_alerta` enum('Stock_Bajo','Stock_Critico') COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_generacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_resolucion` datetime DEFAULT NULL,
  `estado` enum('Abierta','En Gestion','Resuelta','Descartada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Abierta',
  `mensaje` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_alerta`),
  KEY `id_sucursal` (`id_sucursal`),
  KEY `id_producto` (`id_producto`),
  KEY `ix_alerta_estado_tipo` (`estado`,`tipo_alerta`),
  CONSTRAINT `alertas_inventario_ibfk_1` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`) ON UPDATE CASCADE,
  CONSTRAINT `alertas_inventario_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `insumos` (`id_producto`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `alertas_inventario` WRITE;
/*!40000 ALTER TABLE `alertas_inventario` DISABLE KEYS */;
/*!40000 ALTER TABLE `alertas_inventario` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `ingresos_insumos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ingresos_insumos` (
  `id_ingreso` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `numero_ingreso` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_ingreso` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_sucursal` int(10) unsigned NOT NULL,
  `id_producto` int(10) unsigned NOT NULL,
  `cantidad` int(10) unsigned NOT NULL,
  `id_proveedor` int(10) unsigned NOT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `id_usuario_registra` int(10) unsigned NOT NULL,
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id_ingreso`),
  UNIQUE KEY `numero_ingreso` (`numero_ingreso`),
  KEY `id_sucursal` (`id_sucursal`),
  KEY `id_producto` (`id_producto`),
  KEY `id_proveedor` (`id_proveedor`),
  KEY `id_usuario_registra` (`id_usuario_registra`),
  KEY `ix_ingreso_fecha` (`fecha_ingreso`),
  CONSTRAINT `ingresos_insumos_ibfk_1` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`) ON UPDATE CASCADE,
  CONSTRAINT `ingresos_insumos_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `insumos` (`id_producto`) ON UPDATE CASCADE,
  CONSTRAINT `ingresos_insumos_ibfk_3` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id_proveedor`) ON UPDATE CASCADE,
  CONSTRAINT `ingresos_insumos_ibfk_4` FOREIGN KEY (`id_usuario_registra`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=111 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `ingresos_insumos` WRITE;
/*!40000 ALTER TABLE `ingresos_insumos` DISABLE KEYS */;
/*!40000 ALTER TABLE `ingresos_insumos` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `insumos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `insumos` (
  `id_producto` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `categoria` enum('Insumos Descartables','Insumos Reutilizables') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Insumos Descartables',
  `id_sucursal` int(10) unsigned DEFAULT NULL,
  `codigo_interno` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre_comercial` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion_tecnica` text COLLATE utf8mb4_unicode_ci,
  `fecha_vencimiento` date DEFAULT NULL,
  `estado` enum('Activo','Inactivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  PRIMARY KEY (`id_producto`),
  UNIQUE KEY `codigo_interno` (`codigo_interno`),
  KEY `ix_producto_nombre` (`nombre_comercial`),
  KEY `insumos_ibfk_sucursal` (`id_sucursal`),
  CONSTRAINT `insumos_ibfk_sucursal` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `insumos` WRITE;
/*!40000 ALTER TABLE `insumos` DISABLE KEYS */;
/*!40000 ALTER TABLE `insumos` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 */ /*!50003 TRIGGER insumos_codigo_automatico BEFORE INSERT ON insumos
FOR EACH ROW
BEGIN
  DECLARE v_n INT DEFAULT 1;
  IF NEW.categoria='Insumos Descartables' THEN
    SELECT COALESCE(MAX(CAST(SUBSTRING(codigo_interno,6) AS UNSIGNED)),0)+1 INTO v_n
      FROM insumos WHERE codigo_interno LIKE 'DESC-%';
    SET NEW.codigo_interno=CONCAT('DESC-',LPAD(v_n,4,'0'));
  ELSE
    SELECT COALESCE(MAX(CAST(SUBSTRING(codigo_interno,6) AS UNSIGNED)),0)+1 INTO v_n
      FROM insumos WHERE codigo_interno LIKE 'REUT-%';
    SET NEW.codigo_interno=CONCAT('REUT-',LPAD(v_n,4,'0'));
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 */ /*!50003 TRIGGER insumos_codigo_inmutable BEFORE UPDATE ON insumos
FOR EACH ROW SET NEW.codigo_interno=OLD.codigo_interno */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
DROP TABLE IF EXISTS `intentos_login`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `intentos_login` (
  `id_intento` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `usuario_ingresado` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_intento` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resultado` enum('Exitoso','Fallido','Bloqueado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Fallido',
  `motivo` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_intento`),
  KEY `ix_intentos_usuario` (`usuario_ingresado`),
  KEY `ix_intentos_fecha` (`fecha_intento`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `intentos_login` WRITE;
/*!40000 ALTER TABLE `intentos_login` DISABLE KEYS */;
/*!40000 ALTER TABLE `intentos_login` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `inventario_sucursal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventario_sucursal` (
  `id_inventario` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_sucursal` int(10) unsigned NOT NULL,
  `id_producto` int(10) unsigned NOT NULL,
  `stock_actual` int(10) unsigned NOT NULL DEFAULT '0',
  `stock_minimo` int(10) unsigned NOT NULL DEFAULT '5',
  `actualizado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_inventario`),
  UNIQUE KEY `uq_inv_sede_producto` (`id_sucursal`,`id_producto`),
  KEY `id_producto` (`id_producto`),
  CONSTRAINT `inventario_sucursal_ibfk_1` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`) ON UPDATE CASCADE,
  CONSTRAINT `inventario_sucursal_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `insumos` (`id_producto`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=124 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `inventario_sucursal` WRITE;
/*!40000 ALTER TABLE `inventario_sucursal` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventario_sucursal` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `movimientos_inventario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `movimientos_inventario` (
  `id_movimiento` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tipo_movimiento` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_producto` int(10) unsigned NOT NULL,
  `id_sucursal` int(10) unsigned NOT NULL,
  `cantidad` int(11) NOT NULL,
  `stock_anterior` int(11) DEFAULT NULL,
  `stock_posterior` int(11) DEFAULT NULL,
  `id_usuario` int(10) unsigned DEFAULT NULL,
  `fecha_movimiento` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `motivo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referencia` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `operacion` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_movimiento`),
  KEY `ix_mov_producto` (`id_producto`),
  KEY `ix_mov_sede` (`id_sucursal`),
  KEY `ix_mov_fecha` (`fecha_movimiento`),
  KEY `ix_mov_tipo` (`tipo_movimiento`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `movimientos_inventario` WRITE;
/*!40000 ALTER TABLE `movimientos_inventario` DISABLE KEYS */;
/*!40000 ALTER TABLE `movimientos_inventario` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `proveedores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `proveedores` (
  `id_proveedor` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `identificacion_fiscal` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contacto` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `correo` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('Activo','Inactivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  PRIMARY KEY (`id_proveedor`),
  UNIQUE KEY `identificacion_fiscal` (`identificacion_fiscal`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `proveedores` WRITE;
/*!40000 ALTER TABLE `proveedores` DISABLE KEYS */;
/*!40000 ALTER TABLE `proveedores` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `salidas_inventario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `salidas_inventario` (
  `id_salida` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `numero_salida` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_salida` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_sucursal` int(10) unsigned NOT NULL,
  `id_producto` int(10) unsigned NOT NULL,
  `cantidad` int(10) unsigned NOT NULL,
  `id_usuario_envia` int(10) unsigned NOT NULL,
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  `devuelto` tinyint(4) DEFAULT NULL,
  `devuelta` tinyint(4) NOT NULL DEFAULT '0',
  `cantidad_devuelta` int(10) unsigned DEFAULT NULL,
  `fecha_devolucion` datetime DEFAULT NULL,
  `id_usuario_devuelve` int(10) unsigned DEFAULT NULL,
  `observaciones_devolucion` text COLLATE utf8mb4_unicode_ci,
  `destinatario` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_salida`),
  UNIQUE KEY `numero_salida` (`numero_salida`),
  KEY `id_sucursal` (`id_sucursal`),
  KEY `id_producto` (`id_producto`),
  KEY `id_usuario_envia` (`id_usuario_envia`),
  KEY `ix_salida_fecha` (`fecha_salida`),
  CONSTRAINT `salidas_inventario_ibfk_1` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`) ON UPDATE CASCADE,
  CONSTRAINT `salidas_inventario_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `insumos` (`id_producto`) ON UPDATE CASCADE,
  CONSTRAINT `salidas_inventario_ibfk_3` FOREIGN KEY (`id_usuario_envia`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `salidas_inventario` WRITE;
/*!40000 ALTER TABLE `salidas_inventario` DISABLE KEYS */;
/*!40000 ALTER TABLE `salidas_inventario` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sesiones_usuario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sesiones_usuario` (
  `id_sesion` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_usuario` int(10) unsigned NOT NULL,
  `fecha_inicio` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ultima_actividad` datetime DEFAULT NULL,
  `fecha_fin` datetime DEFAULT NULL,
  `direccion_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_sesion`),
  KEY `ix_sesion_usuario` (`id_usuario`,`fecha_inicio`),
  KEY `ix_sesion_activa` (`activa`),
  KEY `ix_sesion_actividad` (`ultima_actividad`),
  CONSTRAINT `sesiones_usuario_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=223 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sesiones_usuario` WRITE;
/*!40000 ALTER TABLE `sesiones_usuario` DISABLE KEYS */;
/*!40000 ALTER TABLE `sesiones_usuario` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sucursales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sucursales` (
  `id_sucursal` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `direccion` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('Activa','Inactiva') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activa',
  `fecha_creacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_sucursal`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sucursales` WRITE;
/*!40000 ALTER TABLE `sucursales` DISABLE KEYS */;
/*!40000 ALTER TABLE `sucursales` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios` (
  `id_usuario` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `dni_cedula` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `area` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `correo` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contrasenia_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` enum('Activo','Inactivo','Bloqueado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  `ultimo_acceso` datetime DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `dni_cedula` (`dni_cedula`),
  UNIQUE KEY `correo` (`correo`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `vw_existencias_sucursal`;
/*!50001 DROP VIEW IF EXISTS `vw_existencias_sucursal`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `vw_existencias_sucursal` AS SELECT 
 1 AS `id_sucursal`,
 1 AS `sucursal`,
 1 AS `id_producto`,
 1 AS `codigo_interno`,
 1 AS `producto`,
 1 AS `stock_actual`,
 1 AS `stock_minimo`,
 1 AS `estado_stock`*/;
SET character_set_client = @saved_cs_client;

USE `bdsabimedicjesus`;
/*!50001 DROP VIEW IF EXISTS `vw_existencias_sucursal`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 SQL SECURITY DEFINER */
/*!50001 VIEW `vw_existencias_sucursal` AS select `s`.`id_sucursal` AS `id_sucursal`,`s`.`nombre` AS `sucursal`,`i`.`id_producto` AS `id_producto`,`i`.`codigo_interno` AS `codigo_interno`,`i`.`nombre_comercial` AS `producto`,`inv`.`stock_actual` AS `stock_actual`,`inv`.`stock_minimo` AS `stock_minimo`,(case when (`inv`.`stock_actual` = 0) then 'SIN STOCK' when (`inv`.`stock_actual` <= `inv`.`stock_minimo`) then 'STOCK BAJO' else 'NORMAL' end) AS `estado_stock` from ((`inventario_sucursal` `inv` join `sucursales` `s` on((`s`.`id_sucursal` = `inv`.`id_sucursal`))) join `insumos` `i` on((`i`.`id_producto` = `inv`.`id_producto`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

