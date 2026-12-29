-- =============================================================================
-- Submódulo Reportes de abastecimiento, dentro de Vagones.
-- Se puede volver a correr: no duplica.
-- =============================================================================

INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`)
SELECT 'Reportes de abastecimiento', 'reportes-abastecimiento', d.`id`, 4, 1, NOW(), NOW()
FROM `tbldepartamentos` d
WHERE (d.`nombre` = 'Vagones' OR d.`descripcion` = 'vagones')
  AND NOT EXISTS (SELECT 1 FROM `tblvistas` v WHERE v.`descripcion` = 'reportes-abastecimiento')
LIMIT 1;

UPDATE `tblvistas` v
INNER JOIN `tbldepartamentos` d ON d.`nombre` = 'Vagones' OR d.`descripcion` = 'vagones'
SET v.`nombre` = 'Reportes de abastecimiento',
    v.`iddepartamento` = d.`id`,
    v.`orden` = 4,
    v.`estado` = 1,
    v.`updated_at` = NOW()
WHERE v.`descripcion` = 'reportes-abastecimiento';

INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`)
SELECT 'ver_reportes_abastecimiento', 'Ver reportes de abastecimiento', v.`id`, NOW(), NOW()
FROM `tblvistas` v
WHERE v.`descripcion` = 'reportes-abastecimiento'
  AND NOT EXISTS (SELECT 1 FROM `tblacciones` a WHERE a.`nombre_accion` = 'ver_reportes_abastecimiento')
LIMIT 1;

UPDATE `tblacciones` a
INNER JOIN `tblvistas` v ON v.`descripcion` = 'reportes-abastecimiento'
SET a.`idvista` = v.`id`,
    a.`descripcion_accion` = 'Ver reportes de abastecimiento',
    a.`updated_at` = NOW()
WHERE a.`nombre_accion` = 'ver_reportes_abastecimiento';

INSERT INTO `tblempresa_vistas` (`id_empresa`, `id_vista`, `created_by`, `created_at`, `updated_at`)
SELECT e.`id_empresa`, v.`id`, 'sql-reportes-abast', NOW(), NOW()
FROM (
  SELECT DISTINCT `id_empresa` FROM `tblempresa_vistas`
  UNION
  SELECT `id_empresa` FROM `tbldepartamentos` WHERE `nombre` = 'Vagones' OR `descripcion` = 'vagones'
) e
INNER JOIN `tblvistas` v ON v.`descripcion` = 'reportes-abastecimiento'
WHERE e.`id_empresa` IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM `tblempresa_vistas` x
    WHERE x.`id_empresa` = e.`id_empresa` AND x.`id_vista` = v.`id`
  );

INSERT INTO `tblperfil_acciones` (`idperfil`, `idaccion`, `created_at`, `updated_at`)
SELECT p.`id`, a.`id`, NOW(), NOW()
FROM `tblperfiles` p
INNER JOIN `tblacciones` a ON a.`nombre_accion` = 'ver_reportes_abastecimiento'
WHERE (
    p.`id` IN (1, 28)
    OR p.`id` IN (
      SELECT pa.`idperfil`
      FROM `tblperfil_acciones` pa
      INNER JOIN `tblacciones` ax ON ax.`id` = pa.`idaccion`
      WHERE ax.`nombre_accion` = 'ver_programacion_embarques'
    )
  )
  AND NOT EXISTS (
    SELECT 1 FROM `tblperfil_acciones` x
    WHERE x.`idperfil` = p.`id` AND x.`idaccion` = a.`id`
  );

SELECT d.`id`, d.`nombre` AS departamento, v.`nombre` AS pantalla, v.`descripcion` AS ruta, a.`nombre_accion`
FROM `tbldepartamentos` d
INNER JOIN `tblvistas` v ON v.`iddepartamento` = d.`id`
INNER JOIN `tblacciones` a ON a.`idvista` = v.`id`
WHERE v.`descripcion` = 'reportes-abastecimiento';
