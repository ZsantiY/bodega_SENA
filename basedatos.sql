-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Versión del servidor:         12.3.3-MariaDB - MariaDB Server
-- SO del servidor:              Win64
-- HeidiSQL Versión:             12.20.0.7320
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Volcando estructura de base de datos para nexagro_db
CREATE DATABASE IF NOT EXISTS `nexagro_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;
USE `nexagro_db`;

-- Volcando estructura para tabla nexagro_db.alertas_inventario
CREATE TABLE IF NOT EXISTS `alertas_inventario` (
  `id_alerta` int(11) NOT NULL AUTO_INCREMENT,
  `id_item_fk` int(11) NOT NULL,
  `tipo_alerta` enum('Stock bajo','Próximo a vencer') NOT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT 1,
  `ultima_actualizacion` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_alerta`),
  UNIQUE KEY `uq_alerta_item_tipo` (`id_item_fk`,`tipo_alerta`),
  CONSTRAINT `1` FOREIGN KEY (`id_item_fk`) REFERENCES `inventario` (`id_item`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla nexagro_db.alertas_inventario: ~0 rows (aproximadamente)
INSERT INTO `alertas_inventario` (`id_alerta`, `id_item_fk`, `tipo_alerta`, `activa`, `ultima_actualizacion`) VALUES
	(1, 1, 'Stock bajo', 0, '2026-12-11 20:51:48'),
	(2, 1, 'Próximo a vencer', 0, '2026-12-11 20:51:48'),
	(3, 2, 'Stock bajo', 0, '2026-12-11 20:51:48'),
	(4, 2, 'Próximo a vencer', 0, '2026-12-11 20:51:48'),
	(5, 3, 'Stock bajo', 0, '2026-12-11 20:51:48'),
	(6, 3, 'Próximo a vencer', 0, '2026-12-11 20:51:48'),
	(7, 4, 'Stock bajo', 0, '2026-12-11 20:51:48'),
	(8, 4, 'Próximo a vencer', 0, '2026-12-11 20:51:48'),
	(9, 5, 'Stock bajo', 0, '2026-12-11 20:51:48'),
	(10, 5, 'Próximo a vencer', 0, '2026-12-11 20:51:48'),
	(11, 6, 'Stock bajo', 0, '2026-12-11 20:51:48'),
	(12, 6, 'Próximo a vencer', 0, '2026-12-11 20:51:49'),
	(13, 7, 'Stock bajo', 0, '2026-12-11 20:51:49'),
	(14, 7, 'Próximo a vencer', 0, '2026-12-11 20:51:49'),
	(15, 8, 'Stock bajo', 0, '2026-12-11 20:51:49'),
	(16, 8, 'Próximo a vencer', 0, '2026-12-11 20:51:49'),
	(17, 9, 'Stock bajo', 0, '2026-12-11 20:51:49'),
	(18, 9, 'Próximo a vencer', 0, '2026-12-11 20:51:49'),
	(19, 10, 'Stock bajo', 0, '2026-12-11 20:51:49'),
	(20, 10, 'Próximo a vencer', 0, '2026-12-11 20:51:49'),
	(21, 11, 'Stock bajo', 1, '2026-12-11 20:51:49'),
	(22, 11, 'Próximo a vencer', 0, '2026-12-11 20:51:49');

-- Volcando estructura para tabla nexagro_db.bodegas
CREATE TABLE IF NOT EXISTS `bodegas` (
  `id_bodega` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id_bodega`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla nexagro_db.bodegas: ~4 rows (aproximadamente)
INSERT INTO `bodegas` (`id_bodega`, `nombre`, `descripcion`, `activo`) VALUES
	(1, 'Vivero', 'Materiales y elementos de propagación', 1),
	(2, 'Flores', 'Insumos de floricultura', 1),
	(3, 'Ganadería', 'Insumos pecuarios y concentrados', 1),
	(4, 'Construcción', 'Herramientas y materiales generales', 1);

-- Volcando estructura para tabla nexagro_db.inventario
CREATE TABLE IF NOT EXISTS `inventario` (
  `id_item` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(30) DEFAULT NULL,
  `nombre` varchar(150) NOT NULL,
  `tipo` enum('Insumo','Herramienta','Concentrado','Material','Otro') NOT NULL DEFAULT 'Insumo',
  `categoria` varchar(100) DEFAULT NULL,
  `unidad` varchar(30) NOT NULL DEFAULT 'unidad',
  `stock` decimal(12,3) NOT NULL DEFAULT 0.000,
  `stock_reservado` decimal(12,3) NOT NULL DEFAULT 0.000,
  `stock_minimo` decimal(12,3) NOT NULL DEFAULT 0.000,
  `fecha_vencimiento` date DEFAULT NULL,
  `ubicacion` varchar(120) DEFAULT NULL,
  `id_bodega_fk` int(11) NOT NULL,
  `activo` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id_item`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `idx_item_nombre` (`nombre`),
  KEY `idx_item_bodega` (`id_bodega_fk`),
  CONSTRAINT `1` FOREIGN KEY (`id_bodega_fk`) REFERENCES `bodegas` (`id_bodega`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla nexagro_db.inventario: ~11 rows (aproximadamente)
INSERT INTO `inventario` (`id_item`, `codigo`, `nombre`, `tipo`, `categoria`, `unidad`, `stock`, `stock_reservado`, `stock_minimo`, `fecha_vencimiento`, `ubicacion`, `id_bodega_fk`, `activo`) VALUES
	(1, 'SEM-001', 'Semilla de maíz', 'Insumo', 'Semillas', 'paquete', 30.000, 0.000, 5.000, NULL, 'Estante A-01', 1, 1),
	(2, 'ABO-001', 'Abono orgánico', 'Insumo', 'Abonos', 'bulto', 24.000, 0.000, 4.000, NULL, 'Estante A-02', 1, 1),
	(3, 'FER-001', 'Fertilizante NPK', 'Insumo', 'Fertilizantes', 'bulto', 18.000, 0.000, 3.000, NULL, 'Estante A-03', 1, 1),
	(4, 'HER-001', 'Azadón', 'Herramienta', 'Herramientas', 'unidad', 12.000, 0.000, 2.000, NULL, 'Rack H-01', 1, 1),
	(5, 'HER-002', 'Machete', 'Herramienta', 'Herramientas', 'unidad', 15.000, 0.000, 3.000, NULL, 'Rack H-02', 1, 1),
	(6, 'HER-003', 'Tijera de podar', 'Herramienta', 'Herramientas', 'unidad', 8.000, 0.000, 2.000, NULL, 'Rack H-03', 2, 1),
	(7, 'INS-001', 'Guantes de protección', 'Material', 'EPP', 'par', 40.000, 0.000, 8.000, NULL, 'Estante E-01', 1, 1),
	(8, 'CON-001', 'Concentrado bovino engorde', 'Concentrado', 'Alimentación animal', 'bulto', 20.000, 0.000, 4.000, NULL, 'Zona C-01', 3, 1),
	(9, 'CON-002', 'Concentrado ponedora', 'Concentrado', 'Alimentación animal', 'bulto', 14.000, 0.000, 3.000, NULL, 'Zona C-02', 3, 1),
	(10, 'MAT-001', 'Manguera de riego', 'Material', 'Riego', 'metro', 80.000, 0.000, 15.000, NULL, 'Estante R-01', 1, 1),
	(11, 'HER-004', 'Carretilla', 'Herramienta', 'Herramientas', 'unidad', 5.000, 0.000, 1.000, NULL, 'Rack H-04', 4, 1);

-- Volcando estructura para tabla nexagro_db.movimientos
CREATE TABLE IF NOT EXISTS `movimientos` (
  `id_movimiento` int(11) NOT NULL AUTO_INCREMENT,
  `id_item_fk` int(11) NOT NULL,
  `id_usuario_fk` int(11) NOT NULL,
  `tipo` enum('Entrada','Salida','Ajuste') NOT NULL,
  `cantidad` decimal(12,3) NOT NULL,
  `detalle` varchar(255) DEFAULT NULL,
  `fecha_movimiento` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_movimiento`),
  KEY `id_item_fk` (`id_item_fk`),
  KEY `id_usuario_fk` (`id_usuario_fk`),
  KEY `idx_mov_fecha` (`fecha_movimiento`),
  CONSTRAINT `1` FOREIGN KEY (`id_item_fk`) REFERENCES `inventario` (`id_item`),
  CONSTRAINT `2` FOREIGN KEY (`id_usuario_fk`) REFERENCES `usuarios` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla nexagro_db.movimientos: ~0 rows (aproximadamente)

-- Volcando estructura para tabla nexagro_db.notificaciones
CREATE TABLE IF NOT EXISTS `notificaciones` (
  `id_notificacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario_fk` int(11) NOT NULL,
  `titulo` varchar(150) NOT NULL,
  `mensaje` varchar(500) NOT NULL,
  `id_solicitud_fk` int(11) DEFAULT NULL,
  `leida` tinyint(1) NOT NULL DEFAULT 0,
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_notificacion`),
  KEY `id_solicitud_fk` (`id_solicitud_fk`),
  KEY `idx_notificacion_usuario_leida` (`id_usuario_fk`,`leida`,`fecha_creacion`),
  CONSTRAINT `1` FOREIGN KEY (`id_usuario_fk`) REFERENCES `usuarios` (`id_usuario`),
  CONSTRAINT `2` FOREIGN KEY (`id_solicitud_fk`) REFERENCES `solicitudes` (`id_solicitud`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla nexagro_db.notificaciones: ~0 rows (aproximadamente)

-- Volcando estructura para tabla nexagro_db.permisos
CREATE TABLE IF NOT EXISTS `permisos` (
  `id_permiso` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(80) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_permiso`),
  UNIQUE KEY `codigo` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla nexagro_db.permisos: ~8 rows (aproximadamente)
INSERT INTO `permisos` (`id_permiso`, `codigo`, `nombre`, `descripcion`) VALUES
	(1, 'acceso_sistema', 'Acceder al sistema', 'Permite iniciar y utilizar la plataforma'),
	(2, 'gestionar_usuarios', 'Gestionar usuarios', 'Registrar y consultar usuarios'),
	(3, 'gestionar_inventario', 'Gestionar inventario', 'Consultar y administrar existencias'),
	(4, 'crear_solicitudes', 'Crear solicitudes', 'Registrar solicitudes de materiales'),
	(5, 'revisar_solicitudes', 'Revisar solicitudes', 'Aprobar o rechazar solicitudes'),
	(6, 'consultar_solicitudes', 'Consultar solicitudes', 'Consultar solicitudes según el rol'),
	(7, 'registrar_entregas', 'Registrar entregas', 'Entregar solicitudes aprobadas'),
	(8, 'consultar_movimientos', 'Consultar movimientos', 'Consultar el historial de inventario');

-- Volcando estructura para tabla nexagro_db.producciones
CREATE TABLE IF NOT EXISTS `producciones` (
  `id_produccion` int(11) NOT NULL AUTO_INCREMENT,
  `id_receta_fk` int(11) NOT NULL,
  `id_usuario_fk` int(11) NOT NULL,
  `cantidad_producida` decimal(12,3) NOT NULL,
  `observacion` varchar(255) DEFAULT NULL,
  `fecha_produccion` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_produccion`),
  KEY `id_receta_fk` (`id_receta_fk`),
  KEY `id_usuario_fk` (`id_usuario_fk`),
  CONSTRAINT `1` FOREIGN KEY (`id_receta_fk`) REFERENCES `recetas` (`id_receta`),
  CONSTRAINT `2` FOREIGN KEY (`id_usuario_fk`) REFERENCES `usuarios` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla nexagro_db.producciones: ~0 rows (aproximadamente)

-- Volcando estructura para tabla nexagro_db.receta_detalles
CREATE TABLE IF NOT EXISTS `receta_detalles` (
  `id_detalle` int(11) NOT NULL AUTO_INCREMENT,
  `id_receta_fk` int(11) NOT NULL,
  `id_insumo_fk` int(11) NOT NULL,
  `cantidad` decimal(12,3) NOT NULL,
  PRIMARY KEY (`id_detalle`),
  UNIQUE KEY `uq_receta_insumo` (`id_receta_fk`,`id_insumo_fk`),
  KEY `id_insumo_fk` (`id_insumo_fk`),
  CONSTRAINT `1` FOREIGN KEY (`id_receta_fk`) REFERENCES `recetas` (`id_receta`) ON DELETE CASCADE,
  CONSTRAINT `2` FOREIGN KEY (`id_insumo_fk`) REFERENCES `inventario` (`id_item`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla nexagro_db.receta_detalles: ~0 rows (aproximadamente)

-- Volcando estructura para tabla nexagro_db.recetas
CREATE TABLE IF NOT EXISTS `recetas` (
  `id_receta` int(11) NOT NULL AUTO_INCREMENT,
  `id_producto_fk` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id_receta`),
  KEY `id_producto_fk` (`id_producto_fk`),
  CONSTRAINT `1` FOREIGN KEY (`id_producto_fk`) REFERENCES `inventario` (`id_item`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla nexagro_db.recetas: ~0 rows (aproximadamente)

-- Volcando estructura para tabla nexagro_db.rol_permisos
CREATE TABLE IF NOT EXISTS `rol_permisos` (
  `id_rol_fk` int(11) NOT NULL,
  `id_permiso_fk` int(11) NOT NULL,
  PRIMARY KEY (`id_rol_fk`,`id_permiso_fk`),
  KEY `id_permiso_fk` (`id_permiso_fk`),
  CONSTRAINT `1` FOREIGN KEY (`id_rol_fk`) REFERENCES `roles` (`id_rol`) ON DELETE CASCADE,
  CONSTRAINT `2` FOREIGN KEY (`id_permiso_fk`) REFERENCES `permisos` (`id_permiso`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla nexagro_db.rol_permisos: ~19 rows (aproximadamente)
INSERT INTO `rol_permisos` (`id_rol_fk`, `id_permiso_fk`) VALUES
	(1, 1),
	(1, 2),
	(1, 3),
	(1, 4),
	(1, 5),
	(1, 6),
	(1, 7),
	(1, 8),
	(2, 1),
	(2, 4),
	(2, 6),
	(3, 1),
	(3, 5),
	(3, 6),
	(4, 1),
	(4, 3),
	(4, 6),
	(4, 7),
	(4, 8);

-- Volcando estructura para tabla nexagro_db.roles
CREATE TABLE IF NOT EXISTS `roles` (
  `id_rol` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_rol` varchar(40) NOT NULL,
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `nombre_rol` (`nombre_rol`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla nexagro_db.roles: ~4 rows (aproximadamente)
INSERT INTO `roles` (`id_rol`, `nombre_rol`) VALUES
	(1, 'Administrador'),
	(2, 'Instructor'),
	(3, 'Coordinador'),
	(4, 'Encargado de bodega');

-- Volcando estructura para tabla nexagro_db.solicitud_detalles
CREATE TABLE IF NOT EXISTS `solicitud_detalles` (
  `id_detalle` int(11) NOT NULL AUTO_INCREMENT,
  `id_solicitud_fk` int(11) NOT NULL,
  `id_item_fk` int(11) NOT NULL,
  `cantidad` decimal(12,3) NOT NULL,
  `cantidad_autorizada` decimal(12,3) DEFAULT NULL,
  `observacion` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_detalle`),
  KEY `id_solicitud_fk` (`id_solicitud_fk`),
  KEY `id_item_fk` (`id_item_fk`),
  CONSTRAINT `1` FOREIGN KEY (`id_solicitud_fk`) REFERENCES `solicitudes` (`id_solicitud`) ON DELETE CASCADE,
  CONSTRAINT `2` FOREIGN KEY (`id_item_fk`) REFERENCES `inventario` (`id_item`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla nexagro_db.solicitud_detalles: ~0 rows (aproximadamente)

-- Volcando estructura para tabla nexagro_db.solicitudes
CREATE TABLE IF NOT EXISTS `solicitudes` (
  `id_solicitud` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(25) DEFAULT NULL,
  `id_usuario_fk` int(11) NOT NULL,
  `id_bodega_fk` int(11) NOT NULL,
  `justificacion` text NOT NULL,
  `fecha_requerida` date DEFAULT NULL,
  `estado` enum('Pendiente','En revisión','Aprobada','Rechazada','En preparación','Entregada','Cancelada') NOT NULL DEFAULT 'Pendiente',
  `observacion_coordinador` varchar(500) DEFAULT NULL,
  `id_usuario_revisa_fk` int(11) DEFAULT NULL,
  `id_usuario_entrega_fk` int(11) DEFAULT NULL,
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NULL DEFAULT NULL,
  `fecha_entrega` datetime DEFAULT NULL,
  PRIMARY KEY (`id_solicitud`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `id_bodega_fk` (`id_bodega_fk`),
  KEY `id_usuario_revisa_fk` (`id_usuario_revisa_fk`),
  KEY `id_usuario_entrega_fk` (`id_usuario_entrega_fk`),
  KEY `idx_sol_estado` (`estado`),
  KEY `idx_sol_usuario` (`id_usuario_fk`),
  CONSTRAINT `1` FOREIGN KEY (`id_usuario_fk`) REFERENCES `usuarios` (`id_usuario`),
  CONSTRAINT `2` FOREIGN KEY (`id_bodega_fk`) REFERENCES `bodegas` (`id_bodega`),
  CONSTRAINT `3` FOREIGN KEY (`id_usuario_revisa_fk`) REFERENCES `usuarios` (`id_usuario`),
  CONSTRAINT `4` FOREIGN KEY (`id_usuario_entrega_fk`) REFERENCES `usuarios` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla nexagro_db.solicitudes: ~0 rows (aproximadamente)

-- Volcando estructura para tabla nexagro_db.usuarios
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `correo` varchar(180) NOT NULL,
  `clave` varchar(255) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `id_rol_fk` int(11) NOT NULL,
  `id_bodega_fk` int(11) DEFAULT NULL,
  `programa_formacion` varchar(120) DEFAULT NULL,
  `fecha_registro` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `correo` (`correo`),
  KEY `id_rol_fk` (`id_rol_fk`),
  KEY `id_bodega_fk` (`id_bodega_fk`),
  CONSTRAINT `1` FOREIGN KEY (`id_rol_fk`) REFERENCES `roles` (`id_rol`),
  CONSTRAINT `2` FOREIGN KEY (`id_bodega_fk`) REFERENCES `bodegas` (`id_bodega`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla nexagro_db.usuarios: ~4 rows (aproximadamente)
INSERT INTO `usuarios` (`id_usuario`, `nombre`, `apellido`, `correo`, `clave`, `activo`, `id_rol_fk`, `id_bodega_fk`, `programa_formacion`, `fecha_registro`) VALUES
	(1, 'Administrador', 'General', 'admin@bodegas.local', '$2y$12$3PkI6Mhbjq53TLwztnodrOg9p0sHMoO5Wwgc01XFBPme4O/mfm8OK', 1, 1, NULL, NULL, '2026-11-27 03:21:08'),
	(2, 'Instructor', 'Agrotecnia', 'instructor@bodegas.local', '$2y$12$4GpX2oWmmZBPwt8YzzL8TOw0qA8QuI50Vl175/gDN4UF9FpW39TuW', 1, 2, NULL, 'Agrotecnia', '2026-11-27 03:21:08'),
	(3, 'Coordinador', 'Formación', 'coordinador@bodegas.local', '$2y$12$138neBQxaSU2haAnk7e0ue2b0uXEaGglWa0bbJy5LLSWQMewcg5DG', 1, 3, NULL, 'Coordinación de Formación', '2026-11-27 03:21:08'),
	(4, 'Encargado', 'Bodega', 'bodega@bodegas.local', '$2y$12$p5xoQtcwk5eDPHoCA7uxKeN/gu5yv4QIpIjD4D0yCSoiDGw8Xc2pa', 1, 4, NULL, NULL, '2026-11-27 03:21:08');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
