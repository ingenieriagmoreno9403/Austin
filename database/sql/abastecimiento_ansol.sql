-- Parámetros del reporte Abastecimiento de ANSOL.
-- Se puede volver a correr: no duplica.

CREATE TABLE IF NOT EXISTS `tbl_ansol_config` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fecha_inicio` date DEFAULT NULL,
  `inventario_planta` decimal(14,3) NOT NULL DEFAULT 0,
  `factor_smd` decimal(8,3) NOT NULL DEFAULT 22.100,
  `factor_empacado` decimal(8,3) NOT NULL DEFAULT 17.800,
  `factor_bulk` decimal(8,3) NOT NULL DEFAULT 0.870,
  `bodega` decimal(14,3) NOT NULL DEFAULT 0,
  `tanques` decimal(14,3) NOT NULL DEFAULT 0,
  `fcst_diario` decimal(14,3) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_ansol_config`
  (`fecha_inicio`, `inventario_planta`, `factor_smd`, `factor_empacado`, `factor_bulk`, `bodega`, `tanques`, `fcst_diario`, `created_at`, `updated_at`)
SELECT NULL, 0, 22.100, 17.800, 0.870, 0, 0, NULL, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tbl_ansol_config`);
