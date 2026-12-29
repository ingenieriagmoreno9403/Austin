-- Tablas del reporte Ventas-FCST-Producción.
-- Se puede volver a correr: no duplica.

CREATE TABLE IF NOT EXISTS `tbl_fcst_config` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fecha_inicio` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_fcst_lineas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clave` varchar(20) NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `capacidad` decimal(12,3) NOT NULL DEFAULT 0,
  `turnos_activo` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `inventario_inicial` decimal(14,3) NOT NULL DEFAULT 0,
  `fcst_venta` decimal(12,3) NOT NULL DEFAULT 0,
  `unidad` varchar(20) NOT NULL,
  `orden` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_fcst_lineas_clave_unique` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_fcst_dias` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fecha` date NOT NULL,
  `linea` varchar(20) NOT NULL,
  `activado` tinyint(1) NOT NULL DEFAULT 0,
  `turnos` tinyint(3) unsigned DEFAULT NULL,
  `notas` varchar(180) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_fcst_dias_fecha_linea_unique` (`fecha`,`linea`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_fcst_config` (`fecha_inicio`, `created_at`, `updated_at`)
SELECT NULL, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tbl_fcst_config`);

INSERT INTO `tbl_fcst_lineas` (`clave`, `nombre`, `capacidad`, `turnos_activo`, `inventario_inicial`, `fcst_venta`, `unidad`, `orden`, `created_at`, `updated_at`)
SELECT * FROM (
  SELECT 'smd' AS clave, 'SMD SM01-01' AS nombre, 900 AS capacidad, 3 AS turnos_activo, 0 AS inventario_inicial, 0 AS fcst_venta, 'Sacos' AS unidad, 1 AS orden, NOW() AS created_at, NOW() AS updated_at
  UNION ALL SELECT 'anfo', 'ANFO AUSCA-001', 1080, 2, 0, 0, 'Sacos', 2, NOW(), NOW()
  UNION ALL SELECT 'phe', 'PHE', 500, 1, 0, 0, 'Cajas', 3, NOW(), NOW()
  UNION ALL SELECT 'bulk', 'BULK', 25, 1, 0, 0, 'Tons', 4, NOW(), NOW()
  UNION ALL SELECT 'anld', 'ANLD', 0, 0, 0, 30, 'Tons', 5, NOW(), NOW()
) AS seed
WHERE NOT EXISTS (
  SELECT 1 FROM `tbl_fcst_lineas` l WHERE l.`clave` = seed.`clave`
);
