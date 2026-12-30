-- Submódulo Resumen de programa de embarque, dentro de Vagones.
-- Se puede volver a correr: no duplica.

UPDATE `tblvistas`
SET `orden` = 4, `updated_at` = NOW()
WHERE `descripcion` = 'programa-produccion' AND `orden` < 4;

UPDATE `tblvistas`
SET `orden` = 5, `updated_at` = NOW()
WHERE `descripcion` = 'reportes-abastecimiento' AND `orden` < 5;

INSERT INTO `tblvistas` (`nombre`, `descripcion`, `iddepartamento`, `orden`, `estado`, `created_at`, `updated_at`)
SELECT 'Resumen de programa de embarque', 'resumen-programa-embarque', d.`id`, 3, 1, NOW(), NOW()
FROM `tbldepartamentos` d
WHERE (d.`nombre` = 'Vagones' OR d.`descripcion` = 'vagones')
  AND NOT EXISTS (SELECT 1 FROM `tblvistas` v WHERE v.`descripcion` = 'resumen-programa-embarque')
LIMIT 1;

UPDATE `tblvistas` v
INNER JOIN `tbldepartamentos` d ON d.`nombre` = 'Vagones' OR d.`descripcion` = 'vagones'
SET v.`nombre` = 'Resumen de programa de embarque',
    v.`iddepartamento` = d.`id`,
    v.`orden` = 3,
    v.`estado` = 1,
    v.`updated_at` = NOW()
WHERE v.`descripcion` = 'resumen-programa-embarque';

INSERT INTO `tblacciones` (`nombre_accion`, `descripcion_accion`, `idvista`, `created_at`, `updated_at`)
SELECT 'ver_resumen_programa_embarque', 'Ver resumen de programa de embarque', v.`id`, NOW(), NOW()
FROM `tblvistas` v
WHERE v.`descripcion` = 'resumen-programa-embarque'
  AND NOT EXISTS (SELECT 1 FROM `tblacciones` a WHERE a.`nombre_accion` = 'ver_resumen_programa_embarque')
LIMIT 1;

UPDATE `tblacciones` a
INNER JOIN `tblvistas` v ON v.`descripcion` = 'resumen-programa-embarque'
SET a.`idvista` = v.`id`,
    a.`descripcion_accion` = 'Ver resumen de programa de embarque',
    a.`updated_at` = NOW()
WHERE a.`nombre_accion` = 'ver_resumen_programa_embarque';

INSERT INTO `tblempresa_vistas` (`id_empresa`, `id_vista`, `created_by`, `created_at`, `updated_at`)
SELECT e.`id_empresa`, v.`id`, 'sql-resumen-embarque', NOW(), NOW()
FROM (
  SELECT DISTINCT `id_empresa` FROM `tblempresa_vistas`
  UNION
  SELECT `id_empresa` FROM `tbldepartamentos` WHERE `nombre` = 'Vagones' OR `descripcion` = 'vagones'
) e
INNER JOIN `tblvistas` v ON v.`descripcion` = 'resumen-programa-embarque'
WHERE e.`id_empresa` IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM `tblempresa_vistas` x
    WHERE x.`id_empresa` = e.`id_empresa` AND x.`id_vista` = v.`id`
  );

INSERT INTO `tblperfil_acciones` (`idperfil`, `idaccion`, `created_at`, `updated_at`)
SELECT p.`id`, a.`id`, NOW(), NOW()
FROM `tblperfiles` p
INNER JOIN `tblacciones` a ON a.`nombre_accion` = 'ver_resumen_programa_embarque'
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

SELECT d.`id`, d.`nombre` AS departamento, v.`nombre` AS pantalla, v.`descripcion` AS ruta, v.`orden`, a.`nombre_accion`
FROM `tbldepartamentos` d
INNER JOIN `tblvistas` v ON v.`iddepartamento` = d.`id`
INNER JOIN `tblacciones` a ON a.`idvista` = v.`id`
WHERE v.`descripcion` = 'resumen-programa-embarque';
