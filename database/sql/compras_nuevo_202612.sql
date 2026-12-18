-- =============================================================================
-- Script BD: Logística de Vagones + Embarques Ventas/Compras + Producción Explosivos
-- Generado: 2026-12-18 11:41:01
-- =============================================================================
SET FOREIGN_KEY_CHECKS = 0;

-- Tabla: tbl_vagones_importaciones
CREATE TABLE IF NOT EXISTS `tbl_vagones_importaciones` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `archivo_nombre` varchar(255) NOT NULL,
  `archivo_hash` varchar(64) DEFAULT NULL,
  `filas_leidas` int(10) unsigned NOT NULL DEFAULT 0,
  `insertados` int(10) unsigned NOT NULL DEFAULT 0,
  `actualizados` int(10) unsigned NOT NULL DEFAULT 0,
  `sin_cambio` int(10) unsigned NOT NULL DEFAULT 0,
  `errores` int(10) unsigned NOT NULL DEFAULT 0,
  `detalle_errores` text DEFAULT NULL,
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: tbl_vagones
CREATE TABLE IF NOT EXISTS `tbl_vagones` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `equipo` varchar(40) NOT NULL,
  `estacion` varchar(80) DEFAULT NULL,
  `via` varchar(40) DEFAULT NULL,
  `sec` varchar(20) DEFAULT NULL,
  `tipo_embarque` varchar(80) DEFAULT NULL,
  `entregar_a` varchar(80) DEFAULT NULL,
  `numero_guia` varchar(40) DEFAULT NULL,
  `numero_bol` varchar(40) DEFAULT NULL,
  `tipo_especifico_equipo` varchar(40) DEFAULT NULL,
  `tipo_generico_equipo` varchar(40) DEFAULT NULL,
  `tipo_especifico_equipo_2` varchar(40) DEFAULT NULL,
  `l_e` varchar(10) DEFAULT NULL,
  `producto` varchar(120) DEFAULT NULL,
  `grupo_producto` varchar(80) DEFAULT NULL,
  `ferrocarril_actual` varchar(40) DEFAULT NULL,
  `ultimo_movimiento` varchar(40) DEFAULT NULL,
  `estacion_ultimo_movimiento` varchar(120) DEFAULT NULL,
  `fecha_ultimo_movimiento` datetime DEFAULT NULL,
  `eta` datetime DEFAULT NULL,
  `eti` datetime DEFAULT NULL,
  `estatus_viaje` varchar(80) DEFAULT NULL,
  `excepcion` varchar(120) DEFAULT NULL,
  `ferrocarril` varchar(40) DEFAULT NULL,
  `dia_remitido` datetime DEFAULT NULL,
  `estacion_origen` varchar(120) DEFAULT NULL,
  `remitente` varchar(160) DEFAULT NULL,
  `estacion_destino` varchar(120) DEFAULT NULL,
  `consignatario` varchar(160) DEFAULT NULL,
  `ruta` varchar(160) DEFAULT NULL,
  `indicador_actividad` varchar(20) DEFAULT NULL,
  `disponible` varchar(20) DEFAULT NULL,
  `destino_en_linea` varchar(80) DEFAULT NULL,
  `estatus_situado` varchar(40) DEFAULT NULL,
  `fecha_situado` datetime DEFAULT NULL,
  `fecha_descarga` datetime DEFAULT NULL,
  `longitud_carro` varchar(40) DEFAULT NULL,
  `ton_neta` decimal(12,2) DEFAULT NULL,
  `peso_tara` decimal(14,2) DEFAULT NULL,
  `peso_bruto` decimal(14,2) DEFAULT NULL,
  `sobrepeso` varchar(20) DEFAULT NULL,
  `limite_carga` decimal(14,2) DEFAULT NULL,
  `peso_total_carro` decimal(14,2) DEFAULT NULL,
  `id_tren` varchar(40) DEFAULT NULL,
  `contenido_hash` varchar(64) DEFAULT NULL,
  `campos_manuales` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`campos_manuales`)),
  `ultima_importacion_id` bigint(20) unsigned DEFAULT NULL,
  `ultima_actualizacion_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_vagones_equipo_unique` (`equipo`),
  KEY `tbl_vagones_tipo_embarque_index` (`tipo_embarque`),
  KEY `tbl_vagones_estatus_viaje_index` (`estatus_viaje`),
  KEY `tbl_vagones_estacion_index` (`estacion`),
  KEY `tbl_vagones_fecha_ultimo_movimiento_index` (`fecha_ultimo_movimiento`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: tbl_vagones_columnas
CREATE TABLE IF NOT EXISTS `tbl_vagones_columnas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clave` varchar(60) NOT NULL,
  `etiqueta` varchar(80) DEFAULT NULL,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `editable` tinyint(1) NOT NULL DEFAULT 0,
  `orden` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_vagones_columnas_clave_unique` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: tbl_vagones_historial
CREATE TABLE IF NOT EXISTS `tbl_vagones_historial` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `vagon_id` bigint(20) unsigned NOT NULL,
  `equipo` varchar(40) NOT NULL,
  `origen` varchar(20) NOT NULL,
  `importacion_id` bigint(20) unsigned DEFAULT NULL,
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `snapshot_anterior` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`snapshot_anterior`)),
  `cambios` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`cambios`)),
  `cambio_estatus` tinyint(1) NOT NULL DEFAULT 0,
  `estatus_viaje_anterior` varchar(80) DEFAULT NULL,
  `estatus_viaje_nuevo` varchar(80) DEFAULT NULL,
  `tipo_embarque_anterior` varchar(80) DEFAULT NULL,
  `tipo_embarque_nuevo` varchar(80) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tbl_vagones_historial_vagon_id_index` (`vagon_id`),
  KEY `tbl_vagones_historial_equipo_index` (`equipo`),
  KEY `tbl_vagones_historial_importacion_id_index` (`importacion_id`),
  KEY `tbl_vagones_historial_cambio_estatus_index` (`cambio_estatus`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: tbl_vagones_estatus
CREATE TABLE IF NOT EXISTS `tbl_vagones_estatus` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  `clase` varchar(40) NOT NULL DEFAULT 'vg-est-neutro',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `orden` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_vagones_estatus_nombre_unique` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: tbl_prog_productos
CREATE TABLE IF NOT EXISTS `tbl_prog_productos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) NOT NULL,
  `sap_item_code` varchar(80) DEFAULT NULL,
  `sap_item_name` varchar(220) DEFAULT NULL,
  `orden` int(10) unsigned NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_prog_productos_nombre_unique` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: tbl_prog_producto_tipos
CREATE TABLE IF NOT EXISTS `tbl_prog_producto_tipos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `producto_id` bigint(20) unsigned NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `sap_item_code` varchar(80) DEFAULT NULL,
  `sap_item_name` varchar(220) DEFAULT NULL,
  `orden` int(10) unsigned NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_prog_producto_tipos_producto_id_nombre_unique` (`producto_id`,`nombre`),
  CONSTRAINT `tbl_prog_producto_tipos_producto_id_foreign` FOREIGN KEY (`producto_id`) REFERENCES `tbl_prog_productos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: tbl_prog_embarques
CREATE TABLE IF NOT EXISTS `tbl_prog_embarques` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(160) NOT NULL,
  `mes` tinyint(3) unsigned DEFAULT NULL,
  `anio` smallint(5) unsigned DEFAULT NULL,
  `tipo_hoja` varchar(30) NOT NULL DEFAULT 'EXPLOSIVO',
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: tbl_prog_embarque_columnas
CREATE TABLE IF NOT EXISTS `tbl_prog_embarque_columnas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `programa_id` bigint(20) unsigned NOT NULL,
  `producto_id` bigint(20) unsigned NOT NULL,
  `producto_tipo_id` bigint(20) unsigned DEFAULT NULL,
  `orden` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tbl_prog_embarque_columnas_producto_id_foreign` (`producto_id`),
  KEY `tbl_prog_embarque_columnas_producto_tipo_id_foreign` (`producto_tipo_id`),
  KEY `tbl_prog_embarque_columnas_programa_id_orden_index` (`programa_id`,`orden`),
  CONSTRAINT `tbl_prog_embarque_columnas_producto_id_foreign` FOREIGN KEY (`producto_id`) REFERENCES `tbl_prog_productos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tbl_prog_embarque_columnas_producto_tipo_id_foreign` FOREIGN KEY (`producto_tipo_id`) REFERENCES `tbl_prog_producto_tipos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tbl_prog_embarque_columnas_programa_id_foreign` FOREIGN KEY (`programa_id`) REFERENCES `tbl_prog_embarques` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: tbl_prog_embarque_filas
CREATE TABLE IF NOT EXISTS `tbl_prog_embarque_filas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `programa_id` bigint(20) unsigned NOT NULL,
  `empresa` varchar(40) DEFAULT NULL,
  `cliente_codigo` varchar(40) DEFAULT NULL,
  `cliente_nombre` varchar(180) NOT NULL,
  `referencia` varchar(160) DEFAULT NULL,
  `fecha_embarque` date DEFAULT NULL,
  `paga_flete_custodia` varchar(100) DEFAULT NULL,
  `comentarios` text DEFAULT NULL,
  `orden` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tbl_prog_embarque_filas_programa_id_fecha_embarque_index` (`programa_id`,`fecha_embarque`),
  CONSTRAINT `tbl_prog_embarque_filas_programa_id_foreign` FOREIGN KEY (`programa_id`) REFERENCES `tbl_prog_embarques` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: tbl_prog_embarque_cantidades
CREATE TABLE IF NOT EXISTS `tbl_prog_embarque_cantidades` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fila_id` bigint(20) unsigned NOT NULL,
  `columna_id` bigint(20) unsigned NOT NULL,
  `cantidad` decimal(14,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_prog_embarque_cantidades_fila_id_columna_id_unique` (`fila_id`,`columna_id`),
  KEY `tbl_prog_embarque_cantidades_columna_id_foreign` (`columna_id`),
  CONSTRAINT `tbl_prog_embarque_cantidades_columna_id_foreign` FOREIGN KEY (`columna_id`) REFERENCES `tbl_prog_embarque_columnas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tbl_prog_embarque_cantidades_fila_id_foreign` FOREIGN KEY (`fila_id`) REFERENCES `tbl_prog_embarque_filas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: tbl_prog_prod_programas
CREATE TABLE IF NOT EXISTS `tbl_prog_prod_programas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(160) NOT NULL,
  `mes` tinyint(3) unsigned DEFAULT NULL,
  `anio` smallint(5) unsigned DEFAULT NULL,
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `embarque_origen_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: tbl_prog_prod_columnas
CREATE TABLE IF NOT EXISTS `tbl_prog_prod_columnas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `programa_id` bigint(20) unsigned NOT NULL,
  `producto_id` bigint(20) unsigned NOT NULL,
  `producto_tipo_id` bigint(20) unsigned DEFAULT NULL,
  `orden` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tbl_prog_prod_columnas_producto_id_foreign` (`producto_id`),
  KEY `tbl_prog_prod_columnas_producto_tipo_id_foreign` (`producto_tipo_id`),
  KEY `tbl_prog_prod_columnas_programa_id_orden_index` (`programa_id`,`orden`),
  CONSTRAINT `tbl_prog_prod_columnas_producto_id_foreign` FOREIGN KEY (`producto_id`) REFERENCES `tbl_prog_productos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tbl_prog_prod_columnas_producto_tipo_id_foreign` FOREIGN KEY (`producto_tipo_id`) REFERENCES `tbl_prog_producto_tipos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tbl_prog_prod_columnas_programa_id_foreign` FOREIGN KEY (`programa_id`) REFERENCES `tbl_prog_prod_programas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: tbl_prog_prod_filas
CREATE TABLE IF NOT EXISTS `tbl_prog_prod_filas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `programa_id` bigint(20) unsigned NOT NULL,
  `embarque_fila_id` bigint(20) unsigned DEFAULT NULL,
  `empresa` varchar(40) DEFAULT NULL,
  `cliente_codigo` varchar(40) DEFAULT NULL,
  `cliente_nombre` varchar(180) NOT NULL,
  `fecha_embarque` date DEFAULT NULL,
  `referencia` varchar(160) DEFAULT NULL,
  `paga_flete_custodia` varchar(100) DEFAULT NULL,
  `comentarios` text DEFAULT NULL,
  `pagador` varchar(120) DEFAULT NULL,
  `itinerario` varchar(80) DEFAULT NULL,
  `transportista` varchar(160) DEFAULT NULL,
  `instrucciones` text DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `orden` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tbl_prog_prod_filas_programa_id_fecha_embarque_index` (`programa_id`,`fecha_embarque`),
  CONSTRAINT `tbl_prog_prod_filas_programa_id_foreign` FOREIGN KEY (`programa_id`) REFERENCES `tbl_prog_prod_programas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: tbl_prog_prod_cantidades
CREATE TABLE IF NOT EXISTS `tbl_prog_prod_cantidades` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fila_id` bigint(20) unsigned NOT NULL,
  `columna_id` bigint(20) unsigned NOT NULL,
  `cantidad` decimal(14,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_prog_prod_cantidades_fila_id_columna_id_unique` (`fila_id`,`columna_id`),
  KEY `tbl_prog_prod_cantidades_columna_id_foreign` (`columna_id`),
  CONSTRAINT `tbl_prog_prod_cantidades_columna_id_foreign` FOREIGN KEY (`columna_id`) REFERENCES `tbl_prog_prod_columnas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tbl_prog_prod_cantidades_fila_id_foreign` FOREIGN KEY (`fila_id`) REFERENCES `tbl_prog_prod_filas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catálogo inicial: tbl_vagones_columnas
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('1', 'equipo', NULL, '1', '0', '0', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('2', 'tipo_embarque', NULL, '1', '1', '1', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('3', 'estacion', NULL, '1', '1', '2', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('4', 'via', NULL, '1', '1', '3', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('5', 'sec', NULL, '1', '1', '4', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('6', 'ultimo_movimiento', NULL, '1', '0', '5', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('7', 'estacion_ultimo_movimiento', NULL, '1', '0', '6', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('8', 'fecha_ultimo_movimiento', NULL, '1', '0', '7', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('9', 'eta', NULL, '1', '1', '8', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('10', 'eti', NULL, '1', '1', '9', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('11', 'estatus_viaje', NULL, '1', '1', '10', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('12', 'excepcion', NULL, '1', '1', '11', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('13', 'estacion_origen', NULL, '1', '0', '12', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('14', 'estacion_destino', NULL, '1', '0', '13', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('15', 'entregar_a', NULL, '0', '1', '14', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('16', 'producto', NULL, '1', '1', '15', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('17', 'l_e', NULL, '1', '1', '16', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('18', 'estatus_situado', NULL, '1', '1', '17', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('19', 'fecha_situado', NULL, '1', '1', '18', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('20', 'longitud_carro', NULL, '1', '0', '19', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('21', 'ton_neta', NULL, '1', '0', '20', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('22', 'peso_tara', NULL, '1', '0', '21', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('23', 'peso_bruto', NULL, '1', '0', '22', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('24', 'sobrepeso', NULL, '1', '0', '23', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('25', 'limite_carga', NULL, '1', '0', '24', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('26', 'peso_total_carro', NULL, '1', '0', '25', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('27', 'id_tren', NULL, '1', '1', '26', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('28', 'numero_guia', NULL, '1', '0', '27', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('29', 'numero_bol', NULL, '1', '0', '28', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('30', 'ruta', NULL, '1', '1', '29', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('31', 'remitente', NULL, '0', '0', '30', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('32', 'consignatario', NULL, '0', '0', '31', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('33', 'dia_remitido', NULL, '0', '0', '32', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('34', 'ferrocarril', NULL, '0', '0', '33', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('35', 'ferrocarril_actual', NULL, '0', '0', '34', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('36', 'grupo_producto', NULL, '0', '0', '35', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('37', 'tipo_generico_equipo', NULL, '0', '0', '36', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('38', 'tipo_especifico_equipo', NULL, '0', '0', '37', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('39', 'indicador_actividad', NULL, '0', '0', '38', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('40', 'disponible', NULL, '0', '1', '39', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('41', 'destino_en_linea', NULL, '0', '1', '40', '2026-12-10 11:43:19', '2026-12-10 11:48:30');
INSERT IGNORE INTO `tbl_vagones_columnas` (`id`, `clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`) VALUES ('42', 'fecha_descarga', NULL, '1', '1', '19', '2026-12-15 10:45:54', '2026-12-15 10:45:54');

-- Catálogo inicial: tbl_vagones_estatus
INSERT IGNORE INTO `tbl_vagones_estatus` (`id`, `nombre`, `clase`, `activo`, `orden`, `created_at`, `updated_at`) VALUES ('1', 'En Tránsito', 'vg-est-transito', '1', '1', '2026-12-15 10:58:00', '2026-12-15 10:58:00');
INSERT IGNORE INTO `tbl_vagones_estatus` (`id`, `nombre`, `clase`, `activo`, `orden`, `created_at`, `updated_at`) VALUES ('2', 'Llegada al destino final', 'vg-est-llegada', '1', '2', '2026-12-15 10:58:00', '2026-12-15 10:58:00');
INSERT IGNORE INTO `tbl_vagones_estatus` (`id`, `nombre`, `clase`, `activo`, `orden`, `created_at`, `updated_at`) VALUES ('3', 'LLEGADA DESTINO FINAL', 'vg-est-llegada', '1', '3', '2026-12-15 10:58:00', '2026-12-15 10:58:00');
INSERT IGNORE INTO `tbl_vagones_estatus` (`id`, `nombre`, `clase`, `activo`, `orden`, `created_at`, `updated_at`) VALUES ('4', 'Viaje Completo', 'vg-est-completo', '1', '4', '2026-12-15 10:58:00', '2026-12-15 10:58:00');
INSERT IGNORE INTO `tbl_vagones_estatus` (`id`, `nombre`, `clase`, `activo`, `orden`, `created_at`, `updated_at`) VALUES ('5', 'Demorado', 'vg-est-alerta', '1', '5', '2026-12-15 10:58:00', '2026-12-15 10:58:00');
INSERT IGNORE INTO `tbl_vagones_estatus` (`id`, `nombre`, `clase`, `activo`, `orden`, `created_at`, `updated_at`) VALUES ('6', 'Detenido', 'vg-est-alerta', '1', '6', '2026-12-15 10:58:00', '2026-12-15 10:58:00');
INSERT IGNORE INTO `tbl_vagones_estatus` (`id`, `nombre`, `clase`, `activo`, `orden`, `created_at`, `updated_at`) VALUES ('7', 'DESCARGADO', 'vg-est-llegada', '1', '8', '2026-12-15 10:58:50', '2026-12-15 10:58:50');

-- Catálogo inicial: tbl_prog_productos
INSERT IGNORE INTO `tbl_prog_productos` (`id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('1', 'SMD', 'SM01-01', 'SUPER MEXAMON D', '1', '1', '2026-12-10 10:02:16', '2026-12-10 16:04:51');
INSERT IGNORE INTO `tbl_prog_productos` (`id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('2', 'AUSTINITE 15', 'AUSCA-001', 'AUSTINITE-15', '2', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_productos` (`id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('3', 'AUSTINITE BD', NULL, NULL, '3', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_productos` (`id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('4', 'HYDROMITE', NULL, NULL, '4', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_productos` (`id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('5', 'EMULEX 1', NULL, NULL, '5', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_productos` (`id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('6', 'EMULEX C CONTINUO', NULL, NULL, '6', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_productos` (`id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('7', 'EMULEX C', NULL, NULL, '7', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_productos` (`id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('8', 'HYDROX S', 'HYXS01-01.2', 'Emulsión de Nitrato de Amonio', '8', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_productos` (`id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('9', 'HYDROX U', 'HYXU01-02', 'Emulsión de Nitrato de Amonio (Hydrox U)', '9', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_productos` (`id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('10', 'NITRATO DE AMONIO (KG)', 'PMP-02-002', 'NITRATO AMONIO COMPRADO', '10', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_productos` (`id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('11', 'MECHA (cajas)', NULL, NULL, '11', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_productos` (`id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('12', 'CORDON DETONANTE', NULL, NULL, '12', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_productos` (`id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('13', 'MECHA ENSAMBLADA', NULL, NULL, '13', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_productos` (`id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('14', 'CAJAS', NULL, NULL, '14', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');

-- Catálogo inicial: tbl_prog_producto_tipos
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('1', '4', '8\" X 24', 'HYMX03-06', 'HYDROMITE 3 8 X 24', '1', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('2', '4', '6x24', NULL, NULL, '2', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('3', '4', '5 X 24', 'HYMX03-07', 'HYDROMITE 3 5 X 24', '3', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('4', '4', '4 X 24', 'HYMX03-04', 'HYDROMITE 3 4 X 24', '4', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('5', '4', '4 X 16', 'HYMX03-03', 'HYDROMITE 3 4 X 16', '5', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('6', '4', '3X16', 'HYMX03-01', 'HYDROMITE 3 3 X 16', '6', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('7', '4', '2X16', NULL, NULL, '7', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('8', '4', '2 1/2x16', 'HYMX03-08', 'HYDROMITE 3 2 1/2 X 16', '8', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('9', '4', '2 1/2x24', NULL, NULL, '9', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('10', '5', '1 x 8', 'EMX01-01', 'EMULEX 1 1 X 8', '1', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('11', '5', '1 x 16', 'EMX01-02', 'EMULEX 1 1 X 16', '2', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('12', '5', '1 x 39', 'EMX01-03', 'EMULEX 1 1 X 39', '3', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('13', '5', 'Emuline 1x39', NULL, NULL, '4', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('14', '5', '1 1/4 X 8', NULL, NULL, '5', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('15', '5', '1 1/4 X 16', 'EMX01-05', 'EMULEX 1 1 1/4 X 16', '6', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('16', '5', '1 1/4 X 16 EMULINE', NULL, NULL, '7', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('17', '5', '1 1/4 X 39', 'EMX01-06', 'EMULEX 1 1 1/4 X 39', '8', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('18', '5', '1 1/2 X 16 EMULINE', NULL, NULL, '9', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('19', '5', '1 1/2 X 8', 'EMX01-07', 'EMULEX 1 1 1/2 X 8', '10', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('20', '5', '1 1/2 X 12', NULL, NULL, '11', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('21', '5', '1 1/2 X 16', 'EMX01-09', 'EMULEX 1 1 1/2 X 16', '12', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('22', '5', '1 1/2 X 39', 'EMX01-10', 'EMULEX 1 1 1/2 X 39', '13', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('23', '5', '1 1/2 X 39 CONT', NULL, NULL, '14', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('24', '5', '1 3/4 X 16', NULL, NULL, '15', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('25', '5', '1 3/8 x 37', 'EMX01-28', 'EMULEX 1 1 3/8 X 37', '16', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('26', '5', '2X16 EMULINE', NULL, NULL, '17', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('27', '5', '2 X 16', 'EMX01-12', 'EMULEX 1 2 X 16', '18', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('28', '5', '2 1/2x16', 'EMX01-25B', 'EMULEX 1 2 1/2 X 16 (917)', '19', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('29', '5', '2 X 8', 'EMX01-11', 'EMULEX 1 2 X 8', '20', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('30', '5', '2 x 39', NULL, NULL, '21', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('31', '5', '2 1/2x16 EMULINE', NULL, NULL, '22', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('32', '5', '3 X 8', 'EMX01-14', 'EMULEX 1 3 X 8', '23', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('33', '5', '3 X 16', 'EMX01-15', 'EMULEX 1 3 X 16', '24', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('34', '5', '3 1/2 X 35', NULL, NULL, '25', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('35', '5', '4X8', 'EMX01-17', 'EMULEX 1 4 X 8', '26', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('36', '5', '4 x 16', 'EMX01-18', 'EMULEX 1 4 X 16', '27', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('37', '5', '4 x 24', 'EMX01-19', 'EMULEX 1 4 X 24', '28', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('38', '5', '5 x 24', NULL, NULL, '29', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('39', '6', '1X16', NULL, NULL, '1', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('40', '6', '1X39', 'EMX00-01C', 'EMULEX C 1 X 39 (CONTINUO)', '2', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('41', '7', '1 x 39', 'EMX00-01', 'EMULEX C 1 X 39', '1', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('42', '11', '1000 MTS', 'REPE-1000', 'MECHA DE 1000 MTS.(PRESENTACION 500 METROS)', '1', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('43', '12', '3PE 800', 'REPE-3PE', 'CORDON DETONANTE 3PE 800 MTS.', '1', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('44', '12', '5PE700M', 'REPE-5PE', 'CORDON DETONANTE 5PE 700 MTS.', '2', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('45', '12', '10PE-500', 'REPE-CD10', 'CORDON DETONANTE 10PE 500MTS.', '3', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('46', '13', '1.5', NULL, NULL, '1', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('47', '13', '2.0', 'MEE-2.0', 'MECHA ENSAMBLADA DE 2.0 METROS', '2', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('48', '13', '2.5', 'MEE-2.5', 'MECHA ENSAMBLADA DE 2.5 METROS', '3', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('49', '13', '3.0', 'MEE-3.0', 'MECHA ENSAMBLADA DE 3.0 METROS', '4', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('50', '13', '3.5', 'MEE-3.5', 'MECHA ENSAMBLADA DE 3.5 METROS', '5', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('51', '13', '4.0', 'MEE-4.0', 'MECHA ENSAMBLADA DE 4.0 METROS', '6', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');
INSERT IGNORE INTO `tbl_prog_producto_tipos` (`id`, `producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`) VALUES ('52', '13', '4.5', 'MEE-4.5', 'MECHA ENSAMBLADA DE 4.5 METROS', '7', '1', '2026-12-10 10:02:16', '2026-12-10 10:02:16');

-- =============================================================================
-- Menú (tblvistas) y Permisos (tblacciones / tblperfil_acciones) - Depto 25
-- =============================================================================
INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`) SELECT 'Logística de vagones', 'vagones', 25, 5, 1, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `tblvistas` WHERE `descripcion` = 'vagones');
UPDATE `tblvistas` SET `nombre` = 'Logística de vagones', `iddepartamento` = 25, `orden` = 5, `estado` = 1, `updated_at` = NOW() WHERE `descripcion` = 'vagones';
INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`) SELECT 'Embarques Ventas/Compras', 'programacion-embarques', 25, 6, 1, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `tblvistas` WHERE `descripcion` = 'programacion-embarques');
UPDATE `tblvistas` SET `nombre` = 'Embarques Ventas/Compras', `iddepartamento` = 25, `orden` = 6, `estado` = 1, `updated_at` = NOW() WHERE `descripcion` = 'programacion-embarques';
INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`) SELECT 'Producción explosivos', 'programa-produccion', 25, 7, 1, NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `tblvistas` WHERE `descripcion` = 'programa-produccion');
UPDATE `tblvistas` SET `nombre` = 'Producción explosivos', `iddepartamento` = 25, `orden` = 7, `estado` = 1, `updated_at` = NOW() WHERE `descripcion` = 'programa-produccion';

INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`) SELECT 'ver_logistica_vagones', 'Ver logística de vagones', (SELECT `id` FROM `tblvistas` WHERE `descripcion` = 'vagones' LIMIT 1), NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `tblacciones` WHERE `nombre_accion` = 'ver_logistica_vagones');
INSERT INTO `tblperfil_acciones` (`idperfil`, `idaccion`, `created_at`, `updated_at`) SELECT 1, a.`id`, NOW(), NOW() FROM `tblacciones` a WHERE a.`nombre_accion` = 'ver_logistica_vagones' AND EXISTS (SELECT 1 FROM `tblperfiles` p WHERE p.`id` = 1) AND NOT EXISTS (SELECT 1 FROM `tblperfil_acciones` pa WHERE pa.`idperfil` = 1 AND pa.`idaccion` = a.`id`);
INSERT INTO `tblperfil_acciones` (`idperfil`, `idaccion`, `created_at`, `updated_at`) SELECT 28, a.`id`, NOW(), NOW() FROM `tblacciones` a WHERE a.`nombre_accion` = 'ver_logistica_vagones' AND EXISTS (SELECT 1 FROM `tblperfiles` p WHERE p.`id` = 28) AND NOT EXISTS (SELECT 1 FROM `tblperfil_acciones` pa WHERE pa.`idperfil` = 28 AND pa.`idaccion` = a.`id`);
INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`) SELECT 'ver_programacion_embarques', 'Embarques ventas/compras', (SELECT `id` FROM `tblvistas` WHERE `descripcion` = 'programacion-embarques' LIMIT 1), NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `tblacciones` WHERE `nombre_accion` = 'ver_programacion_embarques');
INSERT INTO `tblperfil_acciones` (`idperfil`, `idaccion`, `created_at`, `updated_at`) SELECT 1, a.`id`, NOW(), NOW() FROM `tblacciones` a WHERE a.`nombre_accion` = 'ver_programacion_embarques' AND EXISTS (SELECT 1 FROM `tblperfiles` p WHERE p.`id` = 1) AND NOT EXISTS (SELECT 1 FROM `tblperfil_acciones` pa WHERE pa.`idperfil` = 1 AND pa.`idaccion` = a.`id`);
INSERT INTO `tblperfil_acciones` (`idperfil`, `idaccion`, `created_at`, `updated_at`) SELECT 28, a.`id`, NOW(), NOW() FROM `tblacciones` a WHERE a.`nombre_accion` = 'ver_programacion_embarques' AND EXISTS (SELECT 1 FROM `tblperfiles` p WHERE p.`id` = 28) AND NOT EXISTS (SELECT 1 FROM `tblperfil_acciones` pa WHERE pa.`idperfil` = 28 AND pa.`idaccion` = a.`id`);
INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`) SELECT 'ver_programa_produccion', 'Produccion explosivos', (SELECT `id` FROM `tblvistas` WHERE `descripcion` = 'programa-produccion' LIMIT 1), NOW(), NOW() WHERE NOT EXISTS (SELECT 1 FROM `tblacciones` WHERE `nombre_accion` = 'ver_programa_produccion');
INSERT INTO `tblperfil_acciones` (`idperfil`, `idaccion`, `created_at`, `updated_at`) SELECT 1, a.`id`, NOW(), NOW() FROM `tblacciones` a WHERE a.`nombre_accion` = 'ver_programa_produccion' AND EXISTS (SELECT 1 FROM `tblperfiles` p WHERE p.`id` = 1) AND NOT EXISTS (SELECT 1 FROM `tblperfil_acciones` pa WHERE pa.`idperfil` = 1 AND pa.`idaccion` = a.`id`);
INSERT INTO `tblperfil_acciones` (`idperfil`, `idaccion`, `created_at`, `updated_at`) SELECT 28, a.`id`, NOW(), NOW() FROM `tblacciones` a WHERE a.`nombre_accion` = 'ver_programa_produccion' AND EXISTS (SELECT 1 FROM `tblperfiles` p WHERE p.`id` = 28) AND NOT EXISTS (SELECT 1 FROM `tblperfil_acciones` pa WHERE pa.`idperfil` = 28 AND pa.`idaccion` = a.`id`);

SET FOREIGN_KEY_CHECKS = 1;
