-- =============================================================================
-- Script BD: Módulo Compras (Parámetros, Dashboard, Calendario, Proyectos y Proveedores)
-- Incluye:
--   1. tbl_compras_parametros + seeds + vistas Dashboard y Parámetros (Depto 10)
--   2. tbl_req_calendario
--   3. tbl_lic_calendario_categorias + tbl_lic_calendario_plan + seeds
--   4. Columnas telefono, correo, estado en tblproveedores_atencion
--   5. tbl_compras_proyectos + proyecto_id en tbl_requisiciones, tbllicitacion_enc, tblordencompra_enc
--   6. Menú (tblvistas) y permisos (tblacciones / tblperfil_acciones) Depto 10
-- =============================================================================
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- 1. Parámetros de compras
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tbl_compras_parametros` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clave` varchar(80) NOT NULL,
  `valor` text DEFAULT NULL,
  `tipo` varchar(20) NOT NULL DEFAULT 'number',
  `etiqueta` varchar(160) NOT NULL,
  `grupo` varchar(60) NOT NULL DEFAULT 'General',
  `ayuda` varchar(255) DEFAULT NULL,
  `orden` int(10) unsigned NOT NULL DEFAULT 0,
  `updated_by` varchar(80) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_compras_parametros_clave_unique` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `tbl_compras_parametros` (`clave`, `valor`, `tipo`, `etiqueta`, `grupo`, `ayuda`, `orden`, `updated_by`, `created_at`, `updated_at`) VALUES
('meta_ahorro_anual', '3000000', 'money', 'Meta de ahorro duro anual (MXN)', 'Metas', 'Meta anual contra la que se compara el ahorro duro del periodo.', 10, 'migration', NOW(), NOW()),
('umbral_sum_ok', '70', 'percent', 'Gasto bajo gestión — OK (≥ %)', 'Semaforos', NULL, 20, 'migration', NOW(), NOW()),
('umbral_sum_warn', '50', 'percent', 'Gasto bajo gestión — Atención (≥ %)', 'Semaforos', 'Debajo de Atención = Crítico.', 21, 'migration', NOW(), NOW()),
('umbral_cobertura_ok', '60', 'percent', 'Cobertura contractual — OK (≥ %)', 'Semaforos', NULL, 30, 'migration', NOW(), NOW()),
('umbral_cobertura_warn', '40', 'percent', 'Cobertura contractual — Atención (≥ %)', 'Semaforos', NULL, 31, 'migration', NOW(), NOW()),
('umbral_lic_tiempo_ok', '80', 'percent', 'Licitaciones a tiempo — OK (≥ %)', 'Semaforos', NULL, 40, 'migration', NOW(), NOW()),
('umbral_lic_tiempo_warn', '60', 'percent', 'Licitaciones a tiempo — Atención (≥ %)', 'Semaforos', NULL, 41, 'migration', NOW(), NOW()),
('umbral_ahorro_meta_ok', '80', 'percent', 'Ahorro vs meta — OK (≥ %)', 'Semaforos', NULL, 50, 'migration', NOW(), NOW()),
('umbral_ahorro_meta_warn', '50', 'percent', 'Ahorro vs meta — Atención (≥ %)', 'Semaforos', NULL, 51, 'migration', NOW(), NOW()),
('umbral_ciclo_ok', '45', 'integer', 'Ciclo sourcing — OK (≤ días)', 'Semaforos', NULL, 60, 'migration', NOW(), NOW()),
('umbral_ciclo_warn', '75', 'integer', 'Ciclo sourcing — Atención (≤ días)', 'Semaforos', NULL, 61, 'migration', NOW(), NOW()),
('umbral_otif_ok', '90', 'percent', 'Entrega puntual — OK (≥ %)', 'Semaforos', NULL, 70, 'migration', NOW(), NOW()),
('umbral_otif_warn', '80', 'percent', 'Entrega puntual — Atención (≥ %)', 'Semaforos', NULL, 71, 'migration', NOW(), NOW()),
('dias_contrato_alerta', '30', 'integer', 'Días para alerta de contrato por vencer', 'Alertas', 'Ventana previa al vencimiento para marcar “por vencer”.', 80, 'migration', NOW(), NOW()),
('umbral_concentracion_warn', '40', 'percent', 'Concentración — Atención (≥ % top proveedor)', 'Semaforos', NULL, 90, 'migration', NOW(), NOW()),
('umbral_concentracion_bad', '55', 'percent', 'Concentración — Crítico (≥ % top proveedor)', 'Semaforos', NULL, 91, 'migration', NOW(), NOW()),
('polling_segundos', '20', 'integer', 'Actualización automática del dashboard (segundos)', 'Alertas', 'Intervalo de refresco JSON del dashboard.', 100, 'migration', NOW(), NOW());

-- -----------------------------------------------------------------------------
-- 2. Calendario de requisiciones
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tbl_req_calendario` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `folio` varchar(40) DEFAULT NULL,
  `titulo` varchar(180) NOT NULL,
  `categoria` varchar(120) DEFAULT NULL,
  `lead_buyer_id` bigint(20) unsigned DEFAULT NULL,
  `fecha_inicio_planeada` date NOT NULL,
  `fecha_requerida` date DEFAULT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'programada',
  `requisicion_id` bigint(20) unsigned DEFAULT NULL,
  `proveedor_preferido_id` bigint(20) unsigned DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_req_calendario_folio_unique` (`folio`),
  KEY `tbl_req_calendario_fecha_inicio_planeada_index` (`fecha_inicio_planeada`),
  KEY `tbl_req_calendario_estado_index` (`estado`),
  KEY `tbl_req_calendario_requisicion_id_index` (`requisicion_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. Categorías y plan de calendario de licitaciones
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tbl_lic_calendario_categorias` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(20) NOT NULL,
  `nombre` varchar(160) NOT NULL,
  `padre_id` bigint(20) unsigned DEFAULT NULL,
  `tipo_param_id` bigint(20) unsigned DEFAULT NULL,
  `orden` int(10) unsigned NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_lic_calendario_categorias_codigo_unique` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_lic_calendario_plan` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `categoria_id` bigint(20) unsigned NOT NULL,
  `anio` smallint(5) unsigned NOT NULL,
  `mes` tinyint(3) unsigned NOT NULL,
  `etiqueta` varchar(120) DEFAULT NULL,
  `licitacion_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lic_cal_plan_unique` (`categoria_id`, `anio`, `mes`, `licitacion_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `tbl_lic_calendario_categorias` (`codigo`, `nombre`, `padre_id`, `tipo_param_id`, `orden`, `activo`, `created_at`, `updated_at`)
VALUES ('01', 'Materiales directos', NULL, NULL, 1, 1, NOW(), NOW());

INSERT IGNORE INTO `tbl_lic_calendario_categorias` (`codigo`, `nombre`, `padre_id`, `tipo_param_id`, `orden`, `activo`, `created_at`, `updated_at`)
SELECT '01.1', 'Estratégicos', id, 1, 1, 1, NOW(), NOW() FROM `tbl_lic_calendario_categorias` WHERE `codigo` = '01' LIMIT 1;

INSERT IGNORE INTO `tbl_lic_calendario_categorias` (`codigo`, `nombre`, `padre_id`, `tipo_param_id`, `orden`, `activo`, `created_at`, `updated_at`)
SELECT '01.2', 'Restringidos', id, 2, 2, 1, NOW(), NOW() FROM `tbl_lic_calendario_categorias` WHERE `codigo` = '01' LIMIT 1;

INSERT IGNORE INTO `tbl_lic_calendario_categorias` (`codigo`, `nombre`, `padre_id`, `tipo_param_id`, `orden`, `activo`, `created_at`, `updated_at`)
SELECT '01.3', 'Empaque y envases', id, NULL, 3, 1, NOW(), NOW() FROM `tbl_lic_calendario_categorias` WHERE `codigo` = '01' LIMIT 1;

-- -----------------------------------------------------------------------------
-- 4. Contacto y estado en tblproveedores_atencion
-- -----------------------------------------------------------------------------
ALTER TABLE `tblproveedores_atencion`
  ADD COLUMN IF NOT EXISTS `telefono` varchar(20) DEFAULT NULL AFTER `puesto`,
  ADD COLUMN IF NOT EXISTS `correo` varchar(150) DEFAULT NULL AFTER `telefono`,
  ADD COLUMN IF NOT EXISTS `estado` char(1) NOT NULL DEFAULT 'A' COMMENT 'A=Activo, I=Inactivo' AFTER `correo`;

-- -----------------------------------------------------------------------------
-- 5. Proyectos de compra + vínculo proyecto_id
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tbl_compras_proyectos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `folio` varchar(40) NOT NULL,
  `nombre` varchar(160) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `responsable_id` bigint(20) unsigned DEFAULT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL,
  `estado` char(1) NOT NULL DEFAULT 'A',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_compras_proyectos_folio_unique` (`folio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `tbl_requisiciones`
  ADD COLUMN IF NOT EXISTS `proyecto_id` bigint(20) unsigned DEFAULT NULL AFTER `destino_compra`;

ALTER TABLE `tbllicitacion_enc`
  ADD COLUMN IF NOT EXISTS `proyecto_id` bigint(20) unsigned DEFAULT NULL AFTER `requisicion_id`;

ALTER TABLE `tblordencompra_enc`
  ADD COLUMN IF NOT EXISTS `proyecto_id` bigint(20) unsigned DEFAULT NULL AFTER `referencia_requisicion_id`;

-- -----------------------------------------------------------------------------
-- 6. Menú (tblvistas) y Permisos (tblacciones / tblperfil_acciones) - Depto 10
-- -----------------------------------------------------------------------------
-- Dashboard de compras
INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`)
SELECT 'Dashboard', 'compras/dashboard', 10, 0, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblvistas` WHERE `descripcion` = 'compras/dashboard');

UPDATE `tblvistas` SET `nombre` = 'Dashboard', `iddepartamento` = 10, `orden` = 0, `estado` = 1, `updated_at` = NOW()
WHERE `descripcion` = 'compras/dashboard';

INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`)
SELECT 'ver_compras_dashboard', 'Ver dashboard ejecutivo de compras', (SELECT `id` FROM `tblvistas` WHERE `descripcion` = 'compras/dashboard' LIMIT 1), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblacciones` WHERE `nombre_accion` = 'ver_compras_dashboard');

-- Parámetros de compras
INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`)
SELECT 'Parámetros de compras', 'compras/parametros', 10, 9, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblvistas` WHERE `descripcion` = 'compras/parametros');

UPDATE `tblvistas` SET `nombre` = 'Parámetros de compras', `iddepartamento` = 10, `orden` = 9, `estado` = 1, `updated_at` = NOW()
WHERE `descripcion` = 'compras/parametros';

INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`)
SELECT 'ver_compras_parametros', 'Administrar metas y umbrales de compras', (SELECT `id` FROM `tblvistas` WHERE `descripcion` = 'compras/parametros' LIMIT 1), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblacciones` WHERE `nombre_accion` = 'ver_compras_parametros');

-- Proyectos de compra
INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`)
SELECT 'Proyectos de compra', 'compras/proyectos', 10, 2, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblvistas` WHERE `descripcion` = 'compras/proyectos');

UPDATE `tblvistas` SET `nombre` = 'Proyectos de compra', `iddepartamento` = 10, `orden` = 2, `estado` = 1, `updated_at` = NOW()
WHERE `descripcion` = 'compras/proyectos';

INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`)
SELECT 'ver_compras_proyectos', 'Ver proyectos de compra', (SELECT `id` FROM `tblvistas` WHERE `descripcion` = 'compras/proyectos' LIMIT 1), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblacciones` WHERE `nombre_accion` = 'ver_compras_proyectos');

-- Asignar permisos a perfil Master (1) y perfiles que ya tienen acceso a Compras
INSERT INTO `tblperfil_acciones` (`idperfil`, `idaccion`, `created_at`, `updated_at`)
SELECT p.`id`, a.`id`, NOW(), NOW()
FROM `tblperfiles` p
CROSS JOIN `tblacciones` a
WHERE p.`id` = 1
  AND a.`nombre_accion` IN ('ver_compras_dashboard', 'ver_compras_parametros', 'ver_compras_proyectos')
  AND NOT EXISTS (
    SELECT 1 FROM `tblperfil_acciones` pa WHERE pa.`idperfil` = p.`id` AND pa.`idaccion` = a.`id`
  );

SET FOREIGN_KEY_CHECKS = 1;
