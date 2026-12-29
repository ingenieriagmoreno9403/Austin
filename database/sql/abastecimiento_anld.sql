-- Parámetros del reporte Abastecimiento de ANLD.
-- Se puede volver a correr: no duplica.

CREATE TABLE IF NOT EXISTS `tbl_anld_config` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fecha_inicio` date DEFAULT NULL,
  `inventario_planta` decimal(14,3) NOT NULL DEFAULT 0,
  `factor_anfo` decimal(8,3) NOT NULL DEFAULT 23.000,
  `bodega` decimal(14,3) NOT NULL DEFAULT 0,
  `fuera_especificacion` decimal(14,3) NOT NULL DEFAULT 0,
  `fcst_diario` decimal(14,3) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_anld_config`
  (`fecha_inicio`, `inventario_planta`, `factor_anfo`, `bodega`, `fuera_especificacion`, `fcst_diario`, `created_at`, `updated_at`)
SELECT NULL, 0, 23.000, 0, 0, NULL, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tbl_anld_config`);
