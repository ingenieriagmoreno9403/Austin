-- =============================================================================
-- SCRIPT COMPLETO BD — MÓDULO DE COMPRAS (Oct 28 – Dic 03, 2026)
-- Cubre las 22 migraciones de:
--   1. Proveedores (homologación, contratos, categorías, giros, documentación, acciones y contactos)
--   2. Órdenes de compra (calidad_proveedor, referencia_requisicion_id, proyecto_id)
--   3. Requisiciones (rutas, niveles, suplentes, requisiciones, detalles, aprobaciones, historial, calendario)
--   4. Licitaciones (parámetros/plantillas/scores, condiciones + aceptación/rechazo, calendario)
--   5. Parámetros de compras, Dashboard ejecutivo y Proyectos de compra
--   6. Menú (tblvistas) y Permisos (tblacciones / tblperfil_acciones) — Depto 10 (Compras)
--
-- Nota: usa IF NOT EXISTS / INSERT IGNORE para poder correrse sin romper lo ya existente.
-- Compatible con MariaDB 10.4+ (XAMPP).
-- =============================================================================
SET FOREIGN_KEY_CHECKS = 0;

-- =============================================================================
-- 1. PROVEEDORES
-- =============================================================================

-- 1.1 Columnas nuevas en tblprovedores (homologación, preferido, contrato, OC máx, categoría)
ALTER TABLE `tblprovedores`
  ADD COLUMN IF NOT EXISTS `homologacion` VARCHAR(20) NOT NULL DEFAULT 'aprobado',
  ADD COLUMN IF NOT EXISTS `preferido` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `contrato_valor` DECIMAL(14,2) NULL,
  ADD COLUMN IF NOT EXISTS `contrato_oc_max` INT NULL AFTER `contrato_valor`,
  ADD COLUMN IF NOT EXISTS `contrato_inicio` DATE NULL,
  ADD COLUMN IF NOT EXISTS `contrato_fin` DATE NULL,
  ADD COLUMN IF NOT EXISTS `contrato_archivo` VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS `categoria_id` INT UNSIGNED NULL;

UPDATE `tblprovedores`
SET `homologacion` = 'aprobado'
WHERE `homologacion` IS NULL OR `homologacion` = '';

-- 1.2 Catálogo de categorías de proveedor
CREATE TABLE IF NOT EXISTS `tblcategoria_proveedor` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tblcategoria_proveedor_nombre_unique` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1.3 Catálogo de giros de proveedor (+ poblar desde giros existentes)
CREATE TABLE IF NOT EXISTS `tblgiro_proveedor` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(60) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tblgiro_proveedor_nombre_unique` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `tblgiro_proveedor` (`nombre`)
SELECT DISTINCT LEFT(TRIM(`giro`), 60)
FROM `tblprovedores`
WHERE `giro` IS NOT NULL AND TRIM(`giro`) <> '';

-- 1.4 Catálogo de tipos de documentación de proveedor
CREATE TABLE IF NOT EXISTS `tbl_prov_doc_tipos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `clave` varchar(60) DEFAULT NULL,
  `obligatorio` tinyint(1) NOT NULL DEFAULT 1,
  `es_contrato` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `orden` smallint(5) unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_prov_doc_tipos` (`nombre`, `clave`, `obligatorio`, `es_contrato`, `activo`, `orden`, `created_at`, `updated_at`)
SELECT 'Contrato', 'contrato', 1, 1, 1, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tbl_prov_doc_tipos` WHERE `clave` = 'contrato');

INSERT INTO `tbl_prov_doc_tipos` (`nombre`, `clave`, `obligatorio`, `es_contrato`, `activo`, `orden`, `created_at`, `updated_at`)
SELECT 'Constancia de situación fiscal', 'csf', 1, 0, 1, 2, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tbl_prov_doc_tipos` WHERE `clave` = 'csf');

INSERT INTO `tbl_prov_doc_tipos` (`nombre`, `clave`, `obligatorio`, `es_contrato`, `activo`, `orden`, `created_at`, `updated_at`)
SELECT 'Opinión de cumplimiento', 'opinion', 1, 0, 1, 3, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tbl_prov_doc_tipos` WHERE `clave` = 'opinion');

INSERT INTO `tbl_prov_doc_tipos` (`nombre`, `clave`, `obligatorio`, `es_contrato`, `activo`, `orden`, `created_at`, `updated_at`)
SELECT 'Identificación oficial', 'identificacion', 0, 0, 1, 4, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tbl_prov_doc_tipos` WHERE `clave` = 'identificacion');

INSERT INTO `tbl_prov_doc_tipos` (`nombre`, `clave`, `obligatorio`, `es_contrato`, `activo`, `orden`, `created_at`, `updated_at`)
SELECT 'Comprobante de domicilio', 'domicilio', 0, 0, 1, 5, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tbl_prov_doc_tipos` WHERE `clave` = 'domicilio');

-- 1.5 Documentos de proveedor
CREATE TABLE IF NOT EXISTS `tblproveedor_documentos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `proveedor_id` int(10) unsigned NOT NULL,
  `tipo_id` int(10) unsigned DEFAULT NULL,
  `nombre` varchar(150) NOT NULL,
  `vigencia` date DEFAULT NULL,
  `archivo` varchar(255) DEFAULT NULL,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tblproveedor_documentos_proveedor_id_index` (`proveedor_id`),
  KEY `tblproveedor_documentos_tipo_id_index` (`tipo_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `tblproveedor_documentos`
  ADD COLUMN IF NOT EXISTS `tipo_id` int(10) unsigned DEFAULT NULL AFTER `proveedor_id`,
  ADD COLUMN IF NOT EXISTS `uploaded_by` bigint(20) unsigned DEFAULT NULL AFTER `archivo`,
  ADD COLUMN IF NOT EXISTS `updated_at` timestamp NULL DEFAULT NULL AFTER `created_at`;

-- 1.6 Plan de acciones de proveedor
CREATE TABLE IF NOT EXISTS `tblproveedor_acciones` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `proveedor_id` int(10) unsigned NOT NULL,
  `descripcion` varchar(500) NOT NULL,
  `fecha` date DEFAULT NULL,
  `cerrada` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tblproveedor_acciones_proveedor_id_index` (`proveedor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1.7 Contacto y estado en tblproveedores_atencion
ALTER TABLE `tblproveedores_atencion`
  ADD COLUMN IF NOT EXISTS `telefono` varchar(20) DEFAULT NULL AFTER `puesto`,
  ADD COLUMN IF NOT EXISTS `correo` varchar(150) DEFAULT NULL AFTER `telefono`,
  ADD COLUMN IF NOT EXISTS `estado` char(1) NOT NULL DEFAULT 'A' COMMENT 'A=Activo, I=Inactivo' AFTER `correo`;

-- =============================================================================
-- 2. ÓRDENES DE COMPRA
-- =============================================================================
ALTER TABLE `tblordencompra_det`
  ADD COLUMN IF NOT EXISTS `calidad_proveedor` VARCHAR(20) NULL;

UPDATE `tblordencompra_det` d
INNER JOIN `tblordencompra_enc` e ON e.`id` = d.`orden_compra_id`
INNER JOIN `tblprovedores` p ON p.`id` = e.`proveedor_id`
SET d.`calidad_proveedor` = UPPER(TRIM(p.`calificacion_proveedor`))
WHERE (d.`calidad_proveedor` IS NULL OR d.`calidad_proveedor` = '')
  AND UPPER(TRIM(COALESCE(p.`calificacion_proveedor`, ''))) IN ('EXCELENTE', 'BUENO', 'REGULAR', 'MALO');

ALTER TABLE `tblordencompra_enc`
  ADD COLUMN IF NOT EXISTS `referencia_requisicion_id` BIGINT UNSIGNED NULL AFTER `referencia_licitacion_id`,
  ADD COLUMN IF NOT EXISTS `proyecto_id` BIGINT UNSIGNED NULL AFTER `referencia_requisicion_id`;

-- =============================================================================
-- 3. REQUISICIONES (MÓDULO COMPLETO + CALENDARIO)
-- =============================================================================
CREATE TABLE IF NOT EXISTS `tbl_req_rutas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) NOT NULL,
  `departamento` varchar(120) DEFAULT NULL,
  `tipo_requisicion` varchar(80) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `es_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tbl_req_rutas_departamento_index` (`departamento`),
  KEY `tbl_req_rutas_activo_index` (`activo`),
  KEY `tbl_req_rutas_es_default_index` (`es_default`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_req_niveles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ruta_id` bigint(20) unsigned NOT NULL,
  `orden` smallint(5) unsigned NOT NULL DEFAULT 1,
  `nombre_nivel` varchar(120) NOT NULL,
  `responsable_user_id` bigint(20) unsigned DEFAULT NULL,
  `obligatorio` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `req_nivel_ruta_orden_uq` (`ruta_id`, `orden`),
  KEY `tbl_req_niveles_ruta_id_index` (`ruta_id`),
  KEY `tbl_req_niveles_responsable_user_id_index` (`responsable_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_req_suplentes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nivel_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `vigencia_desde` date DEFAULT NULL,
  `vigencia_hasta` date DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tbl_req_suplentes_nivel_id_index` (`nivel_id`),
  KEY `tbl_req_suplentes_user_id_index` (`user_id`),
  KEY `tbl_req_suplentes_activo_index` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_requisiciones` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `folio` varchar(40) NOT NULL,
  `solicitante_id` bigint(20) unsigned NOT NULL,
  `departamento` varchar(120) DEFAULT NULL,
  `tipo_param_id` bigint(20) unsigned DEFAULT NULL,
  `centro_costo` varchar(120) DEFAULT NULL,
  `almacen_destino` varchar(120) DEFAULT NULL,
  `prioridad` varchar(20) NOT NULL DEFAULT 'normal',
  `fecha_solicitud` date DEFAULT NULL,
  `fecha_requerida` date DEFAULT NULL,
  `justificacion` text DEFAULT NULL,
  `estado` varchar(40) NOT NULL DEFAULT 'borrador',
  `destino_compra` varchar(30) DEFAULT NULL,
  `proyecto_id` bigint(20) unsigned DEFAULT NULL,
  `ruta_id` bigint(20) unsigned DEFAULT NULL,
  `nivel_actual_orden` smallint(5) unsigned DEFAULT NULL,
  `responsable_actual_id` bigint(20) unsigned DEFAULT NULL,
  `enviado_at` timestamp NULL DEFAULT NULL,
  `autorizado_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tbl_requisiciones_folio_unique` (`folio`),
  KEY `tbl_requisiciones_solicitante_id_index` (`solicitante_id`),
  KEY `tbl_requisiciones_departamento_index` (`departamento`),
  KEY `tbl_requisiciones_tipo_param_id_index` (`tipo_param_id`),
  KEY `tbl_requisiciones_prioridad_index` (`prioridad`),
  KEY `tbl_requisiciones_fecha_requerida_index` (`fecha_requerida`),
  KEY `tbl_requisiciones_estado_index` (`estado`),
  KEY `tbl_requisiciones_ruta_id_index` (`ruta_id`),
  KEY `tbl_requisiciones_nivel_actual_orden_index` (`nivel_actual_orden`),
  KEY `tbl_requisiciones_responsable_actual_id_index` (`responsable_actual_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `tbl_requisiciones`
  ADD COLUMN IF NOT EXISTS `tipo_param_id` bigint(20) unsigned DEFAULT NULL AFTER `departamento`,
  ADD COLUMN IF NOT EXISTS `destino_compra` varchar(30) DEFAULT NULL AFTER `estado`,
  ADD COLUMN IF NOT EXISTS `proyecto_id` bigint(20) unsigned DEFAULT NULL AFTER `destino_compra`;

CREATE TABLE IF NOT EXISTS `tbl_requisicion_detalles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `requisicion_id` bigint(20) unsigned NOT NULL,
  `producto_id` bigint(20) unsigned DEFAULT NULL,
  `codigo` varchar(80) DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL,
  `unidad_medida` varchar(40) DEFAULT NULL,
  `cantidad` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `cantidad_comprada` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `especificaciones` text DEFAULT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  `fecha_requerida` date DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `es_no_catalogado` tinyint(1) NOT NULL DEFAULT 0,
  `orden` smallint(5) unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tbl_requisicion_detalles_requisicion_id_index` (`requisicion_id`),
  KEY `tbl_requisicion_detalles_producto_id_index` (`producto_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_requisicion_aprobaciones` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `requisicion_id` bigint(20) unsigned NOT NULL,
  `nivel_id` bigint(20) unsigned DEFAULT NULL,
  `orden` smallint(5) unsigned NOT NULL DEFAULT 1,
  `nombre_nivel` varchar(120) DEFAULT NULL,
  `responsable_id` bigint(20) unsigned DEFAULT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'pendiente',
  `decision` varchar(30) DEFAULT NULL,
  `comentario` text DEFAULT NULL,
  `fecha_decision` timestamp NULL DEFAULT NULL,
  `obligatorio` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tbl_requisicion_aprobaciones_requisicion_id_index` (`requisicion_id`),
  KEY `tbl_requisicion_aprobaciones_nivel_id_index` (`nivel_id`),
  KEY `tbl_requisicion_aprobaciones_responsable_id_index` (`responsable_id`),
  KEY `tbl_requisicion_aprobaciones_estado_index` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_requisicion_historial` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `requisicion_id` bigint(20) unsigned NOT NULL,
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `accion` varchar(60) NOT NULL,
  `estado_anterior` varchar(40) DEFAULT NULL,
  `estado_nuevo` varchar(40) DEFAULT NULL,
  `comentario` text DEFAULT NULL,
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tbl_requisicion_historial_requisicion_id_index` (`requisicion_id`),
  KEY `tbl_requisicion_historial_usuario_id_index` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed ruta general de autorización por defecto
INSERT INTO `tbl_req_rutas` (`nombre`, `departamento`, `tipo_requisicion`, `activo`, `es_default`, `created_at`, `updated_at`)
SELECT 'Ruta general', NULL, NULL, 1, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tbl_req_rutas` WHERE `es_default` = 1);

INSERT IGNORE INTO `tbl_req_niveles` (`ruta_id`, `orden`, `nombre_nivel`, `responsable_user_id`, `obligatorio`, `created_at`, `updated_at`)
SELECT id, 1, 'Jefe de departamento', NULL, 1, NOW(), NOW() FROM `tbl_req_rutas` WHERE `es_default` = 1 LIMIT 1;

INSERT IGNORE INTO `tbl_req_niveles` (`ruta_id`, `orden`, `nombre_nivel`, `responsable_user_id`, `obligatorio`, `created_at`, `updated_at`)
SELECT id, 2, 'Gerencia', NULL, 1, NOW(), NOW() FROM `tbl_req_rutas` WHERE `es_default` = 1 LIMIT 1;

INSERT IGNORE INTO `tbl_req_niveles` (`ruta_id`, `orden`, `nombre_nivel`, `responsable_user_id`, `obligatorio`, `created_at`, `updated_at`)
SELECT id, 3, 'Dirección', NULL, 0, NOW(), NOW() FROM `tbl_req_rutas` WHERE `es_default` = 1 LIMIT 1;

-- Calendario de requisiciones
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

-- =============================================================================
-- 4. LICITACIONES (PARÁMETROS, CONDICIONES, RECHAZO Y CALENDARIO)
-- =============================================================================
CREATE TABLE IF NOT EXISTS `tbl_lic_param_tipos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) NOT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_lic_param_plantilla` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tipo_id` bigint(20) unsigned NOT NULL,
  `nombre` varchar(160) NOT NULL,
  `clave` varchar(80) DEFAULT NULL,
  `peso_pct` decimal(8,2) NOT NULL DEFAULT 0.00,
  `sentido` varchar(20) NOT NULL DEFAULT 'menor_mejor',
  `tipo_dato` varchar(20) NOT NULL DEFAULT 'numero',
  `obligatorio` tinyint(1) NOT NULL DEFAULT 1,
  `orden` int(10) unsigned NOT NULL DEFAULT 1,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tbl_lic_param_plantilla_tipo_id_orden_index` (`tipo_id`, `orden`),
  CONSTRAINT `tbl_lic_param_plantilla_tipo_id_foreign` FOREIGN KEY (`tipo_id`) REFERENCES `tbl_lic_param_tipos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_lic_parametros` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `licitacion_id` bigint(20) unsigned NOT NULL,
  `plantilla_id` bigint(20) unsigned DEFAULT NULL,
  `nombre` varchar(160) NOT NULL,
  `peso_pct` decimal(8,2) NOT NULL DEFAULT 0.00,
  `sentido` varchar(20) NOT NULL DEFAULT 'menor_mejor',
  `tipo_dato` varchar(20) NOT NULL DEFAULT 'numero',
  `obligatorio` tinyint(1) NOT NULL DEFAULT 1,
  `orden` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tbl_lic_parametros_licitacion_id_orden_index` (`licitacion_id`, `orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_lic_param_scores` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `licitacion_id` bigint(20) unsigned NOT NULL,
  `parametro_id` bigint(20) unsigned NOT NULL,
  `proveedor_id` bigint(20) unsigned NOT NULL,
  `valor` decimal(18,4) DEFAULT NULL,
  `score_normalizado` decimal(8,2) DEFAULT NULL,
  `comentario` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lic_param_score_unique` (`parametro_id`, `proveedor_id`),
  KEY `tbl_lic_param_scores_licitacion_id_proveedor_id_index` (`licitacion_id`, `proveedor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seeds de plantillas de evaluación (Tecnologías y Proyectos)
INSERT INTO `tbl_lic_param_tipos` (`nombre`, `descripcion`, `activo`, `created_at`, `updated_at`)
SELECT 'Tecnologías', 'Evaluación típica para compras de sistemas / tecnología', 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tbl_lic_param_tipos` WHERE `nombre` = 'Tecnologías');

INSERT INTO `tbl_lic_param_plantilla` (`tipo_id`, `nombre`, `clave`, `peso_pct`, `sentido`, `tipo_dato`, `obligatorio`, `orden`, `activo`, `created_at`, `updated_at`)
SELECT t.id, 'Precio', 'precio', 40, 'menor_mejor', 'moneda', 1, 1, 1, NOW(), NOW()
FROM `tbl_lic_param_tipos` t WHERE t.nombre = 'Tecnologías'
  AND NOT EXISTS (SELECT 1 FROM `tbl_lic_param_plantilla` p WHERE p.tipo_id = t.id AND p.clave = 'precio');

INSERT INTO `tbl_lic_param_plantilla` (`tipo_id`, `nombre`, `clave`, `peso_pct`, `sentido`, `tipo_dato`, `obligatorio`, `orden`, `activo`, `created_at`, `updated_at`)
SELECT t.id, 'Tiempo de entrega', 'entrega', 25, 'menor_mejor', 'dias', 1, 2, 1, NOW(), NOW()
FROM `tbl_lic_param_tipos` t WHERE t.nombre = 'Tecnologías'
  AND NOT EXISTS (SELECT 1 FROM `tbl_lic_param_plantilla` p WHERE p.tipo_id = t.id AND p.clave = 'entrega');

INSERT INTO `tbl_lic_param_plantilla` (`tipo_id`, `nombre`, `clave`, `peso_pct`, `sentido`, `tipo_dato`, `obligatorio`, `orden`, `activo`, `created_at`, `updated_at`)
SELECT t.id, 'Garantía', 'garantia', 20, 'mayor_mejor', 'dias', 1, 3, 1, NOW(), NOW()
FROM `tbl_lic_param_tipos` t WHERE t.nombre = 'Tecnologías'
  AND NOT EXISTS (SELECT 1 FROM `tbl_lic_param_plantilla` p WHERE p.tipo_id = t.id AND p.clave = 'garantia');

INSERT INTO `tbl_lic_param_plantilla` (`tipo_id`, `nombre`, `clave`, `peso_pct`, `sentido`, `tipo_dato`, `obligatorio`, `orden`, `activo`, `created_at`, `updated_at`)
SELECT t.id, 'Soporte', 'soporte', 15, 'mayor_mejor', 'numero', 1, 4, 1, NOW(), NOW()
FROM `tbl_lic_param_tipos` t WHERE t.nombre = 'Tecnologías'
  AND NOT EXISTS (SELECT 1 FROM `tbl_lic_param_plantilla` p WHERE p.tipo_id = t.id AND p.clave = 'soporte');

INSERT INTO `tbl_lic_param_tipos` (`nombre`, `descripcion`, `activo`, `created_at`, `updated_at`)
SELECT 'Proyectos', 'Evaluación para materiales / proyectos de obra', 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tbl_lic_param_tipos` WHERE `nombre` = 'Proyectos');

INSERT INTO `tbl_lic_param_plantilla` (`tipo_id`, `nombre`, `clave`, `peso_pct`, `sentido`, `tipo_dato`, `obligatorio`, `orden`, `activo`, `created_at`, `updated_at`)
SELECT t.id, 'Precio', 'precio', 50, 'menor_mejor', 'moneda', 1, 1, 1, NOW(), NOW()
FROM `tbl_lic_param_tipos` t WHERE t.nombre = 'Proyectos'
  AND NOT EXISTS (SELECT 1 FROM `tbl_lic_param_plantilla` p WHERE p.tipo_id = t.id AND p.clave = 'precio');

INSERT INTO `tbl_lic_param_plantilla` (`tipo_id`, `nombre`, `clave`, `peso_pct`, `sentido`, `tipo_dato`, `obligatorio`, `orden`, `activo`, `created_at`, `updated_at`)
SELECT t.id, 'Tiempo de entrega', 'entrega', 30, 'menor_mejor', 'dias', 1, 2, 1, NOW(), NOW()
FROM `tbl_lic_param_tipos` t WHERE t.nombre = 'Proyectos'
  AND NOT EXISTS (SELECT 1 FROM `tbl_lic_param_plantilla` p WHERE p.tipo_id = t.id AND p.clave = 'entrega');

INSERT INTO `tbl_lic_param_plantilla` (`tipo_id`, `nombre`, `clave`, `peso_pct`, `sentido`, `tipo_dato`, `obligatorio`, `orden`, `activo`, `created_at`, `updated_at`)
SELECT t.id, 'Calidad / especificación', 'calidad', 20, 'mayor_mejor', 'numero', 1, 3, 1, NOW(), NOW()
FROM `tbl_lic_param_tipos` t WHERE t.nombre = 'Proyectos'
  AND NOT EXISTS (SELECT 1 FROM `tbl_lic_param_plantilla` p WHERE p.tipo_id = t.id AND p.clave = 'calidad');

-- Columnas nuevas en tbllicitacion_enc y tbllicitacion_proveedor
ALTER TABLE `tbllicitacion_enc`
  ADD COLUMN IF NOT EXISTS `tipo_param_id` bigint(20) unsigned DEFAULT NULL AFTER `estado`,
  ADD COLUMN IF NOT EXISTS `requisicion_id` bigint(20) unsigned DEFAULT NULL AFTER `tipo_param_id`,
  ADD COLUMN IF NOT EXISTS `proyecto_id` bigint(20) unsigned DEFAULT NULL AFTER `requisicion_id`,
  ADD COLUMN IF NOT EXISTS `condiciones` mediumtext DEFAULT NULL AFTER `descripcion_detalle`;

ALTER TABLE `tbllicitacion_proveedor`
  ADD COLUMN IF NOT EXISTS `condiciones_aceptadas` tinyint(1) NOT NULL DEFAULT 0 AFTER `estado_provext`,
  ADD COLUMN IF NOT EXISTS `condiciones_aceptadas_at` timestamp NULL DEFAULT NULL AFTER `condiciones_aceptadas`,
  ADD COLUMN IF NOT EXISTS `condiciones_rechazadas` tinyint(1) NOT NULL DEFAULT 0 AFTER `condiciones_aceptadas_at`,
  ADD COLUMN IF NOT EXISTS `condiciones_rechazo_motivo` text DEFAULT NULL AFTER `condiciones_rechazadas`,
  ADD COLUMN IF NOT EXISTS `condiciones_rechazadas_at` timestamp NULL DEFAULT NULL AFTER `condiciones_rechazo_motivo`;

-- Categorías y plan de calendario de licitaciones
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

-- =============================================================================
-- 5. PARÁMETROS DE COMPRAS Y PROYECTOS DE COMPRA
-- =============================================================================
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

-- =============================================================================
-- 6. MENÚ (tblvistas) Y PERMISOS (tblacciones / tblperfil_acciones) — DEPTO 10
-- =============================================================================

-- Renombrar "Comparativa de Precios" -> "Licitaciones" y ajustar orden
UPDATE `tblvistas`
SET `nombre` = 'Licitaciones', `orden` = 3, `updated_at` = NOW()
WHERE `descripcion` = 'licitaciones';

-- 6.1 Dashboard de compras
INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`)
SELECT 'Dashboard', 'compras/dashboard', 10, 0, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblvistas` WHERE `descripcion` = 'compras/dashboard');
UPDATE `tblvistas` SET `nombre` = 'Dashboard', `iddepartamento` = 10, `orden` = 0, `estado` = 1, `updated_at` = NOW() WHERE `descripcion` = 'compras/dashboard';

INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`)
SELECT 'ver_compras_dashboard', 'Ver dashboard ejecutivo de compras', (SELECT `id` FROM `tblvistas` WHERE `descripcion` = 'compras/dashboard' LIMIT 1), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblacciones` WHERE `nombre_accion` = 'ver_compras_dashboard');

-- 6.2 Requisiciones
INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`)
SELECT 'Requisiciones', 'requisiciones', 10, 2, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblvistas` WHERE `descripcion` = 'requisiciones');
UPDATE `tblvistas` SET `nombre` = 'Requisiciones', `iddepartamento` = 10, `orden` = 2, `estado` = 1, `updated_at` = NOW() WHERE `descripcion` = 'requisiciones';

INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`)
SELECT 'ver_requisiciones', 'Ver módulo de Requisiciones', (SELECT `id` FROM `tblvistas` WHERE `descripcion` = 'requisiciones' LIMIT 1), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblacciones` WHERE `nombre_accion` = 'ver_requisiciones');

-- 6.3 Proyectos de compra
INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`)
SELECT 'Proyectos de compra', 'compras/proyectos', 10, 2, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblvistas` WHERE `descripcion` = 'compras/proyectos');
UPDATE `tblvistas` SET `nombre` = 'Proyectos de compra', `iddepartamento` = 10, `orden` = 2, `estado` = 1, `updated_at` = NOW() WHERE `descripcion` = 'compras/proyectos';

INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`)
SELECT 'ver_compras_proyectos', 'Ver proyectos de compra', (SELECT `id` FROM `tblvistas` WHERE `descripcion` = 'compras/proyectos' LIMIT 1), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblacciones` WHERE `nombre_accion` = 'ver_compras_proyectos');

-- 6.4 Historial de proveedores
INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`)
SELECT 'Historial de proveedores', 'compras/historial-proveedores', 10, 7, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblvistas` WHERE `descripcion` = 'compras/historial-proveedores');
UPDATE `tblvistas` SET `nombre` = 'Historial de proveedores', `iddepartamento` = 10, `orden` = 7, `estado` = 1, `updated_at` = NOW() WHERE `descripcion` = 'compras/historial-proveedores';

INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`)
SELECT 'ver_historial_compras_proveedor', 'Ver historial de compras por proveedor', (SELECT `id` FROM `tblvistas` WHERE `descripcion` = 'compras/historial-proveedores' LIMIT 1), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblacciones` WHERE `nombre_accion` = 'ver_historial_compras_proveedor');

-- 6.5 Reportes de compras
INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`)
SELECT 'Reportes de compras', 'compras/reportes', 10, 8, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblvistas` WHERE `descripcion` = 'compras/reportes');
UPDATE `tblvistas` SET `nombre` = 'Reportes de compras', `iddepartamento` = 10, `orden` = 8, `estado` = 1, `updated_at` = NOW() WHERE `descripcion` = 'compras/reportes';

INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`)
SELECT 'ver_compras_reportes', 'Ver reportes y KPIs de compras', (SELECT `id` FROM `tblvistas` WHERE `descripcion` = 'compras/reportes' LIMIT 1), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblacciones` WHERE `nombre_accion` = 'ver_compras_reportes');

-- 6.6 Parámetros de compras
INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`)
SELECT 'Parámetros de compras', 'compras/parametros', 10, 9, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblvistas` WHERE `descripcion` = 'compras/parametros');
UPDATE `tblvistas` SET `nombre` = 'Parámetros de compras', `iddepartamento` = 10, `orden` = 9, `estado` = 1, `updated_at` = NOW() WHERE `descripcion` = 'compras/parametros';

INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`)
SELECT 'ver_compras_parametros', 'Administrar metas y umbrales de compras', (SELECT `id` FROM `tblvistas` WHERE `descripcion` = 'compras/parametros' LIMIT 1), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `tblacciones` WHERE `nombre_accion` = 'ver_compras_parametros');

-- 6.7 Asignar permisos al perfil Master (id = 1) y a los perfiles que ya tienen OrdenCompras o Licitaciones
INSERT INTO `tblperfil_acciones` (`idperfil`, `idaccion`, `created_at`, `updated_at`)
SELECT DISTINCT p_ids.`idperfil`, a.`id`, NOW(), NOW()
FROM (
  SELECT 1 AS `idperfil`
  UNION
  SELECT pa.`idperfil`
  FROM `tblperfil_acciones` pa
  INNER JOIN `tblacciones` ac ON ac.`id` = pa.`idaccion`
  INNER JOIN `tblvistas` v ON v.`id` = ac.`idvista`
  WHERE v.`descripcion` IN ('OrdenCompras', 'licitaciones')
) AS p_ids
INNER JOIN `tblperfiles` pf ON pf.`id` = p_ids.`idperfil`
CROSS JOIN `tblacciones` a
WHERE a.`nombre_accion` IN (
  'ver_compras_dashboard',
  'ver_requisiciones',
  'ver_compras_proyectos',
  'ver_historial_compras_proveedor',
  'ver_compras_reportes',
  'ver_compras_parametros'
)
AND NOT EXISTS (
  SELECT 1 FROM `tblperfil_acciones` pa2
  WHERE pa2.`idperfil` = p_ids.`idperfil` AND pa2.`idaccion` = a.`id`
);

SET FOREIGN_KEY_CHECKS = 1;
