-- =============================================================================
-- Departamento Vagones y sus 3 submódulos
-- Crea el departamento, las pantallas y las acciones para asignarlas a perfiles.
-- Se puede volver a correr: no duplica.
-- =============================================================================

-- 1. Departamento
INSERT INTO `tbldepartamentos` (`orden`, `nombre`, `descripcion`, `id_empresa`, `icon`, `created_at`, `updated_at`)
SELECT
  21,
  'Vagones',
  'vagones',
  COALESCE(
    (SELECT `id_empresa` FROM `tbldepartamentos` WHERE `id` = 25 LIMIT 1),
    (SELECT `id_empresa` FROM `tbldepartamentos` ORDER BY `id` LIMIT 1)
  ),
  'fa-solid fa-train',
  NOW(),
  NOW()
WHERE NOT EXISTS (
  SELECT 1 FROM `tbldepartamentos` WHERE `nombre` = 'Vagones' OR `descripcion` = 'vagones'
);

UPDATE `tbldepartamentos`
SET `nombre` = 'Vagones',
    `descripcion` = 'vagones',
    `icon` = 'fa-solid fa-train',
    `orden` = 21,
    `updated_at` = NOW()
WHERE `nombre` = 'Vagones' OR `descripcion` = 'vagones';

-- 2. Submódulos
INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`)
SELECT 'Logística de vagones', 'vagones', d.`id`, 1, 1, NOW(), NOW()
FROM `tbldepartamentos` d
WHERE (d.`nombre` = 'Vagones' OR d.`descripcion` = 'vagones')
  AND NOT EXISTS (SELECT 1 FROM `tblvistas` v WHERE v.`descripcion` = 'vagones')
LIMIT 1;

INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`)
SELECT 'Embarques Ventas/Compras', 'programacion-embarques', d.`id`, 2, 1, NOW(), NOW()
FROM `tbldepartamentos` d
WHERE (d.`nombre` = 'Vagones' OR d.`descripcion` = 'vagones')
  AND NOT EXISTS (SELECT 1 FROM `tblvistas` v WHERE v.`descripcion` = 'programacion-embarques')
LIMIT 1;

INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`)
SELECT 'Producción explosivos', 'programa-produccion', d.`id`, 3, 1, NOW(), NOW()
FROM `tbldepartamentos` d
WHERE (d.`nombre` = 'Vagones' OR d.`descripcion` = 'vagones')
  AND NOT EXISTS (SELECT 1 FROM `tblvistas` v WHERE v.`descripcion` = 'programa-produccion')
LIMIT 1;

UPDATE `tblvistas` v
INNER JOIN `tbldepartamentos` d ON d.`nombre` = 'Vagones' OR d.`descripcion` = 'vagones'
SET v.`nombre` = 'Logística de vagones',
    v.`iddepartamento` = d.`id`,
    v.`orden` = 1,
    v.`estado` = 1,
    v.`updated_at` = NOW()
WHERE v.`descripcion` = 'vagones';

UPDATE `tblvistas` v
INNER JOIN `tbldepartamentos` d ON d.`nombre` = 'Vagones' OR d.`descripcion` = 'vagones'
SET v.`nombre` = 'Embarques Ventas/Compras',
    v.`iddepartamento` = d.`id`,
    v.`orden` = 2,
    v.`estado` = 1,
    v.`updated_at` = NOW()
WHERE v.`descripcion` = 'programacion-embarques';

UPDATE `tblvistas` v
INNER JOIN `tbldepartamentos` d ON d.`nombre` = 'Vagones' OR d.`descripcion` = 'vagones'
SET v.`nombre` = 'Producción explosivos',
    v.`iddepartamento` = d.`id`,
    v.`orden` = 3,
    v.`estado` = 1,
    v.`updated_at` = NOW()
WHERE v.`descripcion` = 'programa-produccion';

-- 3. Acciones que salen en Acciones por departamento
INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`)
SELECT 'ver_logistica_vagones', 'Ver logística de vagones', v.`id`, NOW(), NOW()
FROM `tblvistas` v
WHERE v.`descripcion` = 'vagones'
  AND NOT EXISTS (SELECT 1 FROM `tblacciones` a WHERE a.`nombre_accion` = 'ver_logistica_vagones')
LIMIT 1;

INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`)
SELECT 'ver_programacion_embarques', 'Embarques ventas/compras', v.`id`, NOW(), NOW()
FROM `tblvistas` v
WHERE v.`descripcion` = 'programacion-embarques'
  AND NOT EXISTS (SELECT 1 FROM `tblacciones` a WHERE a.`nombre_accion` = 'ver_programacion_embarques')
LIMIT 1;

INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`)
SELECT 'ver_programa_produccion', 'Produccion explosivos', v.`id`, NOW(), NOW()
FROM `tblvistas` v
WHERE v.`descripcion` = 'programa-produccion'
  AND NOT EXISTS (SELECT 1 FROM `tblacciones` a WHERE a.`nombre_accion` = 'ver_programa_produccion')
LIMIT 1;

UPDATE `tblacciones` a
INNER JOIN `tblvistas` v ON v.`descripcion` = 'vagones'
SET a.`idvista` = v.`id`,
    a.`descripcion_accion` = 'Ver logística de vagones',
    a.`updated_at` = NOW()
WHERE a.`nombre_accion` = 'ver_logistica_vagones';

UPDATE `tblacciones` a
INNER JOIN `tblvistas` v ON v.`descripcion` = 'programacion-embarques'
SET a.`idvista` = v.`id`,
    a.`descripcion_accion` = 'Embarques ventas/compras',
    a.`updated_at` = NOW()
WHERE a.`nombre_accion` = 'ver_programacion_embarques';

UPDATE `tblacciones` a
INNER JOIN `tblvistas` v ON v.`descripcion` = 'programa-produccion'
SET a.`idvista` = v.`id`,
    a.`descripcion_accion` = 'Produccion explosivos',
    a.`updated_at` = NOW()
WHERE a.`nombre_accion` = 'ver_programa_produccion';

-- 4. Si la empresa filtra módulos, habilitar estas pantallas
INSERT INTO `tblempresa_vistas` (`id_empresa`, `id_vista`, `created_by`, `created_at`, `updated_at`)
SELECT e.`id_empresa`, v.`id`, 'sql-vagones', NOW(), NOW()
FROM (
  SELECT DISTINCT `id_empresa` FROM `tblempresa_vistas`
  UNION
  SELECT `id_empresa` FROM `tbldepartamentos` WHERE `nombre` = 'Vagones' OR `descripcion` = 'vagones'
) e
INNER JOIN `tblvistas` v ON v.`descripcion` IN ('vagones', 'programacion-embarques', 'programa-produccion')
WHERE NOT EXISTS (
  SELECT 1 FROM `tblempresa_vistas` x
  WHERE x.`id_empresa` = e.`id_empresa` AND x.`id_vista` = v.`id`
);

-- 5. Dejarlas asignadas a Master para que ya se vean en el menú
INSERT INTO `tblperfil_acciones` (`idperfil`, `idaccion`, `created_at`, `updated_at`)
SELECT p.`id`, a.`id`, NOW(), NOW()
FROM `tblperfiles` p
INNER JOIN `tblacciones` a
  ON a.`nombre_accion` IN ('ver_logistica_vagones', 'ver_programacion_embarques', 'ver_programa_produccion')
WHERE p.`id` IN (1, 28)
  AND NOT EXISTS (
    SELECT 1 FROM `tblperfil_acciones` pa
    WHERE pa.`idperfil` = p.`id` AND pa.`idaccion` = a.`id`
  );

-- 6. Comprobación
SELECT d.`id`, d.`nombre` AS departamento, v.`nombre` AS submodulo, v.`descripcion` AS ruta, a.`nombre_accion`, a.`descripcion_accion`
FROM `tbldepartamentos` d
INNER JOIN `tblvistas` v ON v.`iddepartamento` = d.`id`
INNER JOIN `tblacciones` a ON a.`idvista` = v.`id`
WHERE d.`nombre` = 'Vagones' OR d.`descripcion` = 'vagones'
ORDER BY v.`orden`;
