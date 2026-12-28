-- =============================================================================
-- SCRIPT PRODUCCION — Módulos de Logística (Depto 25)
--   1. Logística de vagones
--   2. Embarques Ventas/Compras
--   3. Producción explosivos
--
-- Incluye tablas, columnas posteriores, catálogos y menú/permisos.
-- No sube datos operativos (vagones importados ni programas capturados).
-- Seguro de reejecutar: CREATE TABLE IF NOT EXISTS, ADD COLUMN IF NOT EXISTS,
-- INSERT ... WHERE NOT EXISTS.
-- Compatible con MariaDB 10.4+ (phpMyAdmin).
-- =============================================================================
SET FOREIGN_KEY_CHECKS = 0;

-- =============================================================================
-- 1. LOGÍSTICA DE VAGONES
-- =============================================================================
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
  `campos_manuales` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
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

ALTER TABLE `tbl_vagones`
  ADD COLUMN IF NOT EXISTS `fecha_descarga` datetime DEFAULT NULL AFTER `fecha_situado`,
  ADD COLUMN IF NOT EXISTS `campos_manuales` longtext DEFAULT NULL AFTER `contenido_hash`;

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

CREATE TABLE IF NOT EXISTS `tbl_vagones_historial` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `vagon_id` bigint(20) unsigned NOT NULL,
  `equipo` varchar(40) NOT NULL,
  `origen` varchar(20) NOT NULL,
  `importacion_id` bigint(20) unsigned DEFAULT NULL,
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `snapshot_anterior` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `cambios` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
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

-- Catálogo de columnas (visible / editable / orden)
INSERT INTO `tbl_vagones_columnas` (`clave`, `etiqueta`, `visible`, `editable`, `orden`, `created_at`, `updated_at`)
SELECT * FROM (
  SELECT 'equipo' AS clave, NULL AS etiqueta, 1 AS visible, 0 AS editable, 0 AS orden, NOW() AS created_at, NOW() AS updated_at
  UNION ALL SELECT 'tipo_embarque', NULL, 1, 0, 1, NOW(), NOW()
  UNION ALL SELECT 'estacion', NULL, 1, 1, 2, NOW(), NOW()
  UNION ALL SELECT 'via', NULL, 1, 1, 3, NOW(), NOW()
  UNION ALL SELECT 'sec', NULL, 1, 1, 4, NOW(), NOW()
  UNION ALL SELECT 'ultimo_movimiento', NULL, 1, 0, 5, NOW(), NOW()
  UNION ALL SELECT 'estacion_ultimo_movimiento', NULL, 1, 0, 6, NOW(), NOW()
  UNION ALL SELECT 'fecha_ultimo_movimiento', NULL, 1, 0, 7, NOW(), NOW()
  UNION ALL SELECT 'eta', NULL, 1, 1, 8, NOW(), NOW()
  UNION ALL SELECT 'eti', NULL, 1, 1, 9, NOW(), NOW()
  UNION ALL SELECT 'estatus_viaje', NULL, 1, 1, 10, NOW(), NOW()
  UNION ALL SELECT 'excepcion', NULL, 1, 1, 11, NOW(), NOW()
  UNION ALL SELECT 'estacion_origen', NULL, 1, 0, 12, NOW(), NOW()
  UNION ALL SELECT 'estacion_destino', NULL, 1, 0, 13, NOW(), NOW()
  UNION ALL SELECT 'entregar_a', NULL, 0, 1, 14, NOW(), NOW()
  UNION ALL SELECT 'producto', NULL, 1, 1, 15, NOW(), NOW()
  UNION ALL SELECT 'l_e', NULL, 1, 1, 16, NOW(), NOW()
  UNION ALL SELECT 'estatus_situado', NULL, 1, 1, 17, NOW(), NOW()
  UNION ALL SELECT 'fecha_situado', NULL, 1, 1, 18, NOW(), NOW()
  UNION ALL SELECT 'fecha_descarga', NULL, 1, 1, 19, NOW(), NOW()
  UNION ALL SELECT 'longitud_carro', NULL, 1, 0, 20, NOW(), NOW()
  UNION ALL SELECT 'ton_neta', NULL, 1, 0, 21, NOW(), NOW()
  UNION ALL SELECT 'peso_tara', NULL, 1, 0, 22, NOW(), NOW()
  UNION ALL SELECT 'peso_bruto', NULL, 1, 0, 23, NOW(), NOW()
  UNION ALL SELECT 'sobrepeso', NULL, 1, 0, 24, NOW(), NOW()
  UNION ALL SELECT 'limite_carga', NULL, 1, 0, 25, NOW(), NOW()
  UNION ALL SELECT 'peso_total_carro', NULL, 1, 0, 26, NOW(), NOW()
  UNION ALL SELECT 'id_tren', NULL, 1, 1, 27, NOW(), NOW()
  UNION ALL SELECT 'numero_guia', NULL, 1, 0, 28, NOW(), NOW()
  UNION ALL SELECT 'numero_bol', NULL, 1, 0, 29, NOW(), NOW()
  UNION ALL SELECT 'ruta', NULL, 1, 1, 30, NOW(), NOW()
  UNION ALL SELECT 'remitente', NULL, 0, 0, 31, NOW(), NOW()
  UNION ALL SELECT 'consignatario', NULL, 0, 0, 32, NOW(), NOW()
  UNION ALL SELECT 'dia_remitido', NULL, 0, 0, 33, NOW(), NOW()
  UNION ALL SELECT 'ferrocarril', NULL, 0, 0, 34, NOW(), NOW()
  UNION ALL SELECT 'ferrocarril_actual', NULL, 0, 0, 35, NOW(), NOW()
  UNION ALL SELECT 'grupo_producto', NULL, 0, 0, 36, NOW(), NOW()
  UNION ALL SELECT 'tipo_generico_equipo', NULL, 0, 0, 37, NOW(), NOW()
  UNION ALL SELECT 'tipo_especifico_equipo', NULL, 0, 0, 38, NOW(), NOW()
  UNION ALL SELECT 'indicador_actividad', NULL, 0, 0, 39, NOW(), NOW()
  UNION ALL SELECT 'disponible', NULL, 0, 1, 40, NOW(), NOW()
  UNION ALL SELECT 'destino_en_linea', NULL, 0, 1, 41, NOW(), NOW()
) AS seed
WHERE NOT EXISTS (
  SELECT 1 FROM `tbl_vagones_columnas` c WHERE c.`clave` = seed.`clave`
);

-- Catálogo de estatus
INSERT INTO `tbl_vagones_estatus` (`nombre`, `clase`, `activo`, `orden`, `created_at`, `updated_at`)
SELECT * FROM (
  SELECT 'En Tránsito' AS nombre, 'vg-est-transito' AS clase, 1 AS activo, 1 AS orden, NOW() AS created_at, NOW() AS updated_at
  UNION ALL SELECT 'Llegada al destino final', 'vg-est-llegada', 1, 2, NOW(), NOW()
  UNION ALL SELECT 'LLEGADA DESTINO FINAL', 'vg-est-llegada', 1, 3, NOW(), NOW()
  UNION ALL SELECT 'Viaje Completo', 'vg-est-completo', 1, 4, NOW(), NOW()
  UNION ALL SELECT 'Demorado', 'vg-est-alerta', 1, 5, NOW(), NOW()
  UNION ALL SELECT 'Detenido', 'vg-est-alerta', 1, 6, NOW(), NOW()
  UNION ALL SELECT 'DESCARGADO', 'vg-est-llegada', 1, 7, NOW(), NOW()
) AS seed
WHERE NOT EXISTS (
  SELECT 1 FROM `tbl_vagones_estatus` e WHERE e.`nombre` = seed.`nombre`
);

-- =============================================================================
-- 2. EMBARQUES VENTAS/COMPRAS + CATÁLOGO DE PRODUCTOS
-- =============================================================================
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

ALTER TABLE `tbl_prog_productos`
  ADD COLUMN IF NOT EXISTS `sap_item_code` varchar(80) DEFAULT NULL AFTER `nombre`,
  ADD COLUMN IF NOT EXISTS `sap_item_name` varchar(220) DEFAULT NULL AFTER `sap_item_code`;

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

ALTER TABLE `tbl_prog_producto_tipos`
  ADD COLUMN IF NOT EXISTS `sap_item_code` varchar(80) DEFAULT NULL AFTER `nombre`,
  ADD COLUMN IF NOT EXISTS `sap_item_name` varchar(220) DEFAULT NULL AFTER `sap_item_code`;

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

-- Productos
INSERT INTO `tbl_prog_productos` (`nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`)
SELECT * FROM (
  SELECT 'SMD' AS nombre, 'SM01-01' AS sap_item_code, 'SUPER MEXAMON D' AS sap_item_name, 1 AS orden, 1 AS activo, NOW() AS created_at, NOW() AS updated_at
  UNION ALL SELECT 'AUSTINITE 15', 'AUSCA-001', 'AUSTINITE-15', 2, 1, NOW(), NOW()
  UNION ALL SELECT 'AUSTINITE BD', NULL, NULL, 3, 1, NOW(), NOW()
  UNION ALL SELECT 'HYDROMITE', NULL, NULL, 4, 1, NOW(), NOW()
  UNION ALL SELECT 'EMULEX 1', NULL, NULL, 5, 1, NOW(), NOW()
  UNION ALL SELECT 'EMULEX C CONTINUO', NULL, NULL, 6, 1, NOW(), NOW()
  UNION ALL SELECT 'EMULEX C', NULL, NULL, 7, 1, NOW(), NOW()
  UNION ALL SELECT 'HYDROX S', 'HYXS01-01.2', 'Emulsión de Nitrato de Amonio', 8, 1, NOW(), NOW()
  UNION ALL SELECT 'HYDROX U', 'HYXU01-02', 'Emulsión de Nitrato de Amonio (Hydrox U)', 9, 1, NOW(), NOW()
  UNION ALL SELECT 'NITRATO DE AMONIO (KG)', 'PMP-02-002', 'NITRATO AMONIO COMPRADO', 10, 1, NOW(), NOW()
  UNION ALL SELECT 'MECHA (cajas)', NULL, NULL, 11, 1, NOW(), NOW()
  UNION ALL SELECT 'CORDON DETONANTE', NULL, NULL, 12, 1, NOW(), NOW()
  UNION ALL SELECT 'MECHA ENSAMBLADA', NULL, NULL, 13, 1, NOW(), NOW()
  UNION ALL SELECT 'CAJAS', NULL, NULL, 14, 1, NOW(), NOW()
  UNION ALL SELECT 'PENTACORD', NULL, NULL, 15, 1, NOW(), NOW()
  UNION ALL SELECT 'BOOSTER', NULL, NULL, 16, 1, NOW(), NOW()
) AS seed
WHERE NOT EXISTS (
  SELECT 1 FROM `tbl_prog_productos` p WHERE p.`nombre` = seed.`nombre`
);

-- Tipos / medidas
INSERT INTO `tbl_prog_producto_tipos` (`producto_id`, `nombre`, `sap_item_code`, `sap_item_name`, `orden`, `activo`, `created_at`, `updated_at`)
SELECT p.`id`, seed.`tipo`, seed.`sap_item_code`, seed.`sap_item_name`, seed.`orden`, 1, NOW(), NOW()
FROM (
  SELECT 'HYDROMITE' AS producto, '8" X 24' AS tipo, 'HYMX03-06' AS sap_item_code, 'HYDROMITE 3 8 X 24' AS sap_item_name, 1 AS orden
  UNION ALL SELECT 'HYDROMITE', '6x24', NULL, NULL, 2
  UNION ALL SELECT 'HYDROMITE', '5 X 24', 'HYMX03-07', 'HYDROMITE 3 5 X 24', 3
  UNION ALL SELECT 'HYDROMITE', '4 X 24', 'HYMX03-04', 'HYDROMITE 3 4 X 24', 4
  UNION ALL SELECT 'HYDROMITE', '4 X 16', 'HYMX03-03', 'HYDROMITE 3 4 X 16', 5
  UNION ALL SELECT 'HYDROMITE', '3X16', 'HYMX03-01', 'HYDROMITE 3 3 X 16', 6
  UNION ALL SELECT 'HYDROMITE', '2X16', NULL, NULL, 7
  UNION ALL SELECT 'HYDROMITE', '2 1/2x16', 'HYMX03-08', 'HYDROMITE 3 2 1/2 X 16', 8
  UNION ALL SELECT 'HYDROMITE', '2 1/2x24', NULL, NULL, 9
  UNION ALL SELECT 'EMULEX 1', '1 x 8', 'EMX01-01', 'EMULEX 1 1 X 8', 1
  UNION ALL SELECT 'EMULEX 1', '1 x 16', 'EMX01-02', 'EMULEX 1 1 X 16', 2
  UNION ALL SELECT 'EMULEX 1', '1 x 39', 'EMX01-03', 'EMULEX 1 1 X 39', 3
  UNION ALL SELECT 'EMULEX 1', 'Emuline 1x39', NULL, NULL, 4
  UNION ALL SELECT 'EMULEX 1', '1 1/4 X 8', NULL, NULL, 5
  UNION ALL SELECT 'EMULEX 1', '1 1/4 X 16', 'EMX01-05', 'EMULEX 1 1 1/4 X 16', 6
  UNION ALL SELECT 'EMULEX 1', '1 1/4 X 16 EMULINE', NULL, NULL, 7
  UNION ALL SELECT 'EMULEX 1', '1 1/4 X 39', 'EMX01-06', 'EMULEX 1 1 1/4 X 39', 8
  UNION ALL SELECT 'EMULEX 1', '1 1/2 X 16 EMULINE', NULL, NULL, 9
  UNION ALL SELECT 'EMULEX 1', '1 1/2 X 8', 'EMX01-07', 'EMULEX 1 1 1/2 X 8', 10
  UNION ALL SELECT 'EMULEX 1', '1 1/2 X 12', NULL, NULL, 11
  UNION ALL SELECT 'EMULEX 1', '1 1/2 X 16', 'EMX01-09', 'EMULEX 1 1 1/2 X 16', 12
  UNION ALL SELECT 'EMULEX 1', '1 1/2 X 39', 'EMX01-10', 'EMULEX 1 1 1/2 X 39', 13
  UNION ALL SELECT 'EMULEX 1', '1 1/2 X 39 CONT', NULL, NULL, 14
  UNION ALL SELECT 'EMULEX 1', '1 3/4 X 16', NULL, NULL, 15
  UNION ALL SELECT 'EMULEX 1', '1 3/8 x 37', 'EMX01-28', 'EMULEX 1 1 3/8 X 37', 16
  UNION ALL SELECT 'EMULEX 1', '2X16 EMULINE', NULL, NULL, 17
  UNION ALL SELECT 'EMULEX 1', '2 X 16', 'EMX01-12', 'EMULEX 1 2 X 16', 18
  UNION ALL SELECT 'EMULEX 1', '2 1/2x16', 'EMX01-25B', 'EMULEX 1 2 1/2 X 16 (917)', 19
  UNION ALL SELECT 'EMULEX 1', '2 X 8', 'EMX01-11', 'EMULEX 1 2 X 8', 20
  UNION ALL SELECT 'EMULEX 1', '2 x 39', NULL, NULL, 21
  UNION ALL SELECT 'EMULEX 1', '2 1/2x16 EMULINE', NULL, NULL, 22
  UNION ALL SELECT 'EMULEX 1', '3 X 8', 'EMX01-14', 'EMULEX 1 3 X 8', 23
  UNION ALL SELECT 'EMULEX 1', '3 X 16', 'EMX01-15', 'EMULEX 1 3 X 16', 24
  UNION ALL SELECT 'EMULEX 1', '3 1/2 X 35', NULL, NULL, 25
  UNION ALL SELECT 'EMULEX 1', '4X8', 'EMX01-17', 'EMULEX 1 4 X 8', 26
  UNION ALL SELECT 'EMULEX 1', '4 x 16', 'EMX01-18', 'EMULEX 1 4 X 16', 27
  UNION ALL SELECT 'EMULEX 1', '4 x 24', 'EMX01-19', 'EMULEX 1 4 X 24', 28
  UNION ALL SELECT 'EMULEX 1', '5 x 24', NULL, NULL, 29
  UNION ALL SELECT 'EMULEX C CONTINUO', '1X16', NULL, NULL, 1
  UNION ALL SELECT 'EMULEX C CONTINUO', '1X39', 'EMX00-01C', 'EMULEX C 1 X 39 (CONTINUO)', 2
  UNION ALL SELECT 'EMULEX C', '1 x 39', 'EMX00-01', 'EMULEX C 1 X 39', 1
  UNION ALL SELECT 'MECHA (cajas)', '1000 MTS', 'REPE-1000', 'MECHA DE 1000 MTS.(PRESENTACION 500 METROS)', 1
  UNION ALL SELECT 'MECHA (cajas)', '500 MTS', NULL, NULL, 2
  UNION ALL SELECT 'CORDON DETONANTE', '3PE 800', 'REPE-3PE', 'CORDON DETONANTE 3PE 800 MTS.', 1
  UNION ALL SELECT 'CORDON DETONANTE', '5PE700M', 'REPE-5PE', 'CORDON DETONANTE 5PE 700 MTS.', 2
  UNION ALL SELECT 'CORDON DETONANTE', '10PE-500', 'REPE-CD10', 'CORDON DETONANTE 10PE 500MTS.', 3
  UNION ALL SELECT 'MECHA ENSAMBLADA', '1.5', NULL, NULL, 1
  UNION ALL SELECT 'MECHA ENSAMBLADA', '2.0', 'MEE-2.0', 'MECHA ENSAMBLADA DE 2.0 METROS', 2
  UNION ALL SELECT 'MECHA ENSAMBLADA', '2.5', 'MEE-2.5', 'MECHA ENSAMBLADA DE 2.5 METROS', 3
  UNION ALL SELECT 'MECHA ENSAMBLADA', '3.0', 'MEE-3.0', 'MECHA ENSAMBLADA DE 3.0 METROS', 4
  UNION ALL SELECT 'MECHA ENSAMBLADA', '3.5', 'MEE-3.5', 'MECHA ENSAMBLADA DE 3.5 METROS', 5
  UNION ALL SELECT 'MECHA ENSAMBLADA', '4.0', 'MEE-4.0', 'MECHA ENSAMBLADA DE 4.0 METROS', 6
  UNION ALL SELECT 'MECHA ENSAMBLADA', '4.5', 'MEE-4.5', 'MECHA ENSAMBLADA DE 4.5 METROS', 7
  UNION ALL SELECT 'BOOSTER', '90 gr', NULL, NULL, 1
  UNION ALL SELECT 'BOOSTER', '150 gr', NULL, NULL, 2
  UNION ALL SELECT 'BOOSTER', '225 gr', NULL, NULL, 3
  UNION ALL SELECT 'BOOSTER', '340 gr', NULL, NULL, 4
  UNION ALL SELECT 'BOOSTER', '450 gr', NULL, NULL, 5
) AS seed
INNER JOIN `tbl_prog_productos` p ON p.`nombre` = seed.`producto`
WHERE NOT EXISTS (
  SELECT 1 FROM `tbl_prog_producto_tipos` t
  WHERE t.`producto_id` = p.`id` AND t.`nombre` = seed.`tipo`
);

-- Completa códigos SAP si el producto ya existía sin código
UPDATE `tbl_prog_productos` SET `sap_item_code` = 'SM01-01', `sap_item_name` = 'SUPER MEXAMON D' WHERE `nombre` = 'SMD' AND (`sap_item_code` IS NULL OR `sap_item_code` = '');
UPDATE `tbl_prog_productos` SET `sap_item_code` = 'AUSCA-001', `sap_item_name` = 'AUSTINITE-15' WHERE `nombre` = 'AUSTINITE 15' AND (`sap_item_code` IS NULL OR `sap_item_code` = '');
UPDATE `tbl_prog_productos` SET `sap_item_code` = 'HYXS01-01.2', `sap_item_name` = 'Emulsión de Nitrato de Amonio' WHERE `nombre` = 'HYDROX S' AND (`sap_item_code` IS NULL OR `sap_item_code` = '');
UPDATE `tbl_prog_productos` SET `sap_item_code` = 'HYXU01-02', `sap_item_name` = 'Emulsión de Nitrato de Amonio (Hydrox U)' WHERE `nombre` = 'HYDROX U' AND (`sap_item_code` IS NULL OR `sap_item_code` = '');
UPDATE `tbl_prog_productos` SET `sap_item_code` = 'PMP-02-002', `sap_item_name` = 'NITRATO AMONIO COMPRADO' WHERE `nombre` = 'NITRATO DE AMONIO (KG)' AND (`sap_item_code` IS NULL OR `sap_item_code` = '');

-- =============================================================================
-- 3. PRODUCCIÓN EXPLOSIVOS
-- =============================================================================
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

ALTER TABLE `tbl_prog_prod_programas`
  ADD COLUMN IF NOT EXISTS `embarque_origen_id` bigint(20) unsigned DEFAULT NULL AFTER `usuario_id`;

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

ALTER TABLE `tbl_prog_prod_filas`
  ADD COLUMN IF NOT EXISTS `embarque_fila_id` bigint(20) unsigned DEFAULT NULL AFTER `programa_id`,
  ADD COLUMN IF NOT EXISTS `empresa` varchar(40) DEFAULT NULL AFTER `embarque_fila_id`,
  ADD COLUMN IF NOT EXISTS `cliente_codigo` varchar(40) DEFAULT NULL AFTER `empresa`,
  ADD COLUMN IF NOT EXISTS `referencia` varchar(160) DEFAULT NULL AFTER `fecha_embarque`,
  ADD COLUMN IF NOT EXISTS `paga_flete_custodia` varchar(100) DEFAULT NULL AFTER `referencia`,
  ADD COLUMN IF NOT EXISTS `comentarios` text DEFAULT NULL AFTER `paga_flete_custodia`;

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

-- =============================================================================
-- 4. MENÚ Y PERMISOS — DEPARTAMENTO VAGONES
-- =============================================================================
INSERT INTO `tbldepartamentos` (`orden`, `nombre`, `descripcion`, `id_empresa`, `icon`, `created_at`, `updated_at`)
SELECT 21, 'Vagones', 'vagones',
  COALESCE((SELECT `id_empresa` FROM `tbldepartamentos` WHERE `id` = 25 LIMIT 1), (SELECT `id_empresa` FROM `tbldepartamentos` ORDER BY `id` LIMIT 1)),
  'fa-solid fa-train', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tbldepartamentos` WHERE `nombre` = 'Vagones' OR `descripcion` = 'vagones');

INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`)
SELECT 'Logística de vagones', 'vagones', d.`id`, 1, 1, NOW(), NOW()
FROM `tbldepartamentos` d
WHERE (d.`nombre` = 'Vagones' OR d.`descripcion` = 'vagones')
  AND NOT EXISTS (SELECT 1 FROM `tblvistas` WHERE `descripcion` = 'vagones')
LIMIT 1;
UPDATE `tblvistas` v
INNER JOIN `tbldepartamentos` d ON d.`nombre` = 'Vagones' OR d.`descripcion` = 'vagones'
SET v.`nombre` = 'Logística de vagones', v.`iddepartamento` = d.`id`, v.`orden` = 1, v.`estado` = 1, v.`updated_at` = NOW()
WHERE v.`descripcion` = 'vagones';

INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`)
SELECT 'ver_logistica_vagones', 'Ver logística de vagones', (SELECT `id` FROM `tblvistas` WHERE `descripcion` = 'vagones' LIMIT 1), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblacciones` WHERE `nombre_accion` = 'ver_logistica_vagones');

INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`)
SELECT 'Embarques Ventas/Compras', 'programacion-embarques', d.`id`, 2, 1, NOW(), NOW()
FROM `tbldepartamentos` d
WHERE (d.`nombre` = 'Vagones' OR d.`descripcion` = 'vagones')
  AND NOT EXISTS (SELECT 1 FROM `tblvistas` WHERE `descripcion` = 'programacion-embarques')
LIMIT 1;
UPDATE `tblvistas` v
INNER JOIN `tbldepartamentos` d ON d.`nombre` = 'Vagones' OR d.`descripcion` = 'vagones'
SET v.`nombre` = 'Embarques Ventas/Compras', v.`iddepartamento` = d.`id`, v.`orden` = 2, v.`estado` = 1, v.`updated_at` = NOW()
WHERE v.`descripcion` = 'programacion-embarques';

INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`)
SELECT 'ver_programacion_embarques', 'Embarques ventas/compras', (SELECT `id` FROM `tblvistas` WHERE `descripcion` = 'programacion-embarques' LIMIT 1), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblacciones` WHERE `nombre_accion` = 'ver_programacion_embarques');

INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`)
SELECT 'Producción explosivos', 'programa-produccion', d.`id`, 3, 1, NOW(), NOW()
FROM `tbldepartamentos` d
WHERE (d.`nombre` = 'Vagones' OR d.`descripcion` = 'vagones')
  AND NOT EXISTS (SELECT 1 FROM `tblvistas` WHERE `descripcion` = 'programa-produccion')
LIMIT 1;
UPDATE `tblvistas` v
INNER JOIN `tbldepartamentos` d ON d.`nombre` = 'Vagones' OR d.`descripcion` = 'vagones'
SET v.`nombre` = 'Producción explosivos', v.`iddepartamento` = d.`id`, v.`orden` = 3, v.`estado` = 1, v.`updated_at` = NOW()
WHERE v.`descripcion` = 'programa-produccion';

INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`)
SELECT 'ver_programa_produccion', 'Produccion explosivos', (SELECT `id` FROM `tblvistas` WHERE `descripcion` = 'programa-produccion' LIMIT 1), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblacciones` WHERE `nombre_accion` = 'ver_programa_produccion');

-- Perfiles 1 y 28, más quien ya vea logística de pedidos / vagones
INSERT INTO `tblperfil_acciones` (`idperfil`, `idaccion`, `created_at`, `updated_at`)
SELECT DISTINCT p_ids.`idperfil`, a.`id`, NOW(), NOW()
FROM (
  SELECT 1 AS `idperfil`
  UNION SELECT 28
  UNION
  SELECT pa.`idperfil`
  FROM `tblperfil_acciones` pa
  INNER JOIN `tblacciones` ac ON ac.`id` = pa.`idaccion`
  WHERE ac.`nombre_accion` IN ('ver_logistica_vagones', 'ver_logistica_pedidos', 'ver_compras_dashboard')
) AS p_ids
INNER JOIN `tblperfiles` pf ON pf.`id` = p_ids.`idperfil`
CROSS JOIN `tblacciones` a
WHERE a.`nombre_accion` IN ('ver_logistica_vagones', 'ver_programacion_embarques', 'ver_programa_produccion')
  AND NOT EXISTS (
    SELECT 1 FROM `tblperfil_acciones` pa2
    WHERE pa2.`idperfil` = p_ids.`idperfil` AND pa2.`idaccion` = a.`id`
  );

SET FOREIGN_KEY_CHECKS = 1;
