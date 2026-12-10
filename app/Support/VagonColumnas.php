<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogo de columnas de Logística de vagones.
 * Definiciones base (tipo, visibilidad y edición por defecto) + configuración guardada en BD.
 */
class VagonColumnas
{
    public const TABLA = 'tbl_vagones_columnas';

    /**
     * Columnas disponibles, en el orden por defecto.
     * tipo: texto | fecha | numero | badge_tipo | badge_estatus
     *
     * @return array<string, array<string, mixed>>
     */
    public static function definiciones(): array
    {
        return [
            'equipo' => ['etiqueta' => 'Equipo', 'tipo' => 'texto', 'visible' => true, 'editable' => false, 'negrita' => true],
            'tipo_embarque' => ['etiqueta' => 'Tipo', 'tipo' => 'badge_tipo', 'visible' => true, 'editable' => false],
            'estacion' => ['etiqueta' => 'Estación', 'tipo' => 'texto', 'visible' => true, 'editable' => true],
            'via' => ['etiqueta' => 'Vía', 'tipo' => 'texto', 'visible' => true, 'editable' => true],
            'sec' => ['etiqueta' => 'Sec', 'tipo' => 'texto', 'visible' => true, 'editable' => true],
            'ultimo_movimiento' => ['etiqueta' => 'Último mov.', 'tipo' => 'texto', 'visible' => true, 'editable' => false],
            'estacion_ultimo_movimiento' => ['etiqueta' => 'Estación últ. mov.', 'tipo' => 'texto', 'visible' => true, 'editable' => false],
            'fecha_ultimo_movimiento' => ['etiqueta' => 'Fecha últ. mov.', 'tipo' => 'fecha', 'visible' => true, 'editable' => false],
            'eta' => ['etiqueta' => 'ETA', 'tipo' => 'fecha', 'visible' => true, 'editable' => true],
            'eti' => ['etiqueta' => 'ETI', 'tipo' => 'fecha', 'visible' => true, 'editable' => true],
            'estatus_viaje' => ['etiqueta' => 'Estatus', 'tipo' => 'badge_estatus', 'visible' => true, 'editable' => true],
            'excepcion' => ['etiqueta' => 'Excepción', 'tipo' => 'texto', 'visible' => true, 'editable' => true, 'alerta' => true],
            'estacion_origen' => ['etiqueta' => 'Origen', 'tipo' => 'texto', 'visible' => true, 'editable' => false],
            'estacion_destino' => ['etiqueta' => 'Destino', 'tipo' => 'texto', 'visible' => true, 'editable' => false],
            'entregar_a' => ['etiqueta' => 'Entregar a', 'tipo' => 'texto', 'visible' => false, 'editable' => true],
            'producto' => ['etiqueta' => 'Producto', 'tipo' => 'texto', 'visible' => true, 'editable' => true],
            'l_e' => ['etiqueta' => 'L/E', 'tipo' => 'texto', 'visible' => true, 'editable' => true],
            'estatus_situado' => ['etiqueta' => 'Situado', 'tipo' => 'texto', 'visible' => true, 'editable' => true],
            'fecha_situado' => ['etiqueta' => 'Fecha situado', 'tipo' => 'fecha', 'visible' => true, 'editable' => true],
            'longitud_carro' => ['etiqueta' => 'Longitud', 'tipo' => 'texto', 'visible' => true, 'editable' => false],
            'ton_neta' => ['etiqueta' => 'Ton neta', 'tipo' => 'numero', 'visible' => true, 'editable' => false, 'total' => true],
            'peso_tara' => ['etiqueta' => 'Peso tara', 'tipo' => 'numero', 'visible' => true, 'editable' => false, 'total' => true],
            'peso_bruto' => ['etiqueta' => 'Peso bruto', 'tipo' => 'numero', 'visible' => true, 'editable' => false, 'total' => true],
            'sobrepeso' => ['etiqueta' => 'Sobrepeso', 'tipo' => 'texto', 'visible' => true, 'editable' => false, 'alerta' => true],
            'limite_carga' => ['etiqueta' => 'Límite carga', 'tipo' => 'numero', 'visible' => true, 'editable' => false, 'total' => true],
            'peso_total_carro' => ['etiqueta' => 'Peso total', 'tipo' => 'numero', 'visible' => true, 'editable' => false, 'total' => true],
            'id_tren' => ['etiqueta' => 'ID tren', 'tipo' => 'texto', 'visible' => true, 'editable' => true],
            'numero_guia' => ['etiqueta' => 'Guía', 'tipo' => 'texto', 'visible' => true, 'editable' => false],
            'numero_bol' => ['etiqueta' => 'BOL', 'tipo' => 'texto', 'visible' => true, 'editable' => false],
            'ruta' => ['etiqueta' => 'Ruta', 'tipo' => 'texto', 'visible' => true, 'editable' => true],
            'remitente' => ['etiqueta' => 'Remitente', 'tipo' => 'texto', 'visible' => false, 'editable' => false],
            'consignatario' => ['etiqueta' => 'Consignatario', 'tipo' => 'texto', 'visible' => false, 'editable' => false],
            'dia_remitido' => ['etiqueta' => 'Día remitido', 'tipo' => 'fecha', 'visible' => false, 'editable' => false],
            'ferrocarril' => ['etiqueta' => 'Ferrocarril', 'tipo' => 'texto', 'visible' => false, 'editable' => false],
            'ferrocarril_actual' => ['etiqueta' => 'FFCC actual', 'tipo' => 'texto', 'visible' => false, 'editable' => false],
            'grupo_producto' => ['etiqueta' => 'Grupo producto', 'tipo' => 'texto', 'visible' => false, 'editable' => false],
            'tipo_generico_equipo' => ['etiqueta' => 'Tipo genérico', 'tipo' => 'texto', 'visible' => false, 'editable' => false],
            'tipo_especifico_equipo' => ['etiqueta' => 'Tipo específico', 'tipo' => 'texto', 'visible' => false, 'editable' => false],
            'indicador_actividad' => ['etiqueta' => 'Indicador actividad', 'tipo' => 'texto', 'visible' => false, 'editable' => false],
            'disponible' => ['etiqueta' => 'Disponible', 'tipo' => 'texto', 'visible' => false, 'editable' => true],
            'destino_en_linea' => ['etiqueta' => 'Destino en línea', 'tipo' => 'texto', 'visible' => false, 'editable' => true],
        ];
    }

    public static function definicion(string $clave): ?array
    {
        return self::definiciones()[$clave] ?? null;
    }

    /**
     * Todas las columnas con su configuración actual (BD o defaults), ordenadas.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function todas(): array
    {
        $cfg = Schema::hasTable(self::TABLA)
            ? DB::table(self::TABLA)->get()->keyBy('clave')
            : collect();

        $out = [];
        $i = 0;
        foreach (self::definiciones() as $clave => $d) {
            $c = $cfg->get($clave);
            $out[] = [
                'clave' => $clave,
                'etiqueta' => ($c && $c->etiqueta) ? $c->etiqueta : $d['etiqueta'],
                'etiqueta_default' => $d['etiqueta'],
                'tipo' => $d['tipo'],
                'total' => (bool) ($d['total'] ?? false),
                'alerta' => (bool) ($d['alerta'] ?? false),
                'negrita' => (bool) ($d['negrita'] ?? false),
                'visible' => $c ? (bool) $c->visible : (bool) $d['visible'],
                'editable' => $c ? (bool) $c->editable : (bool) $d['editable'],
                'orden' => $c ? (int) $c->orden : $i,
            ];
            $i++;
        }

        usort($out, fn ($a, $b) => $a['orden'] <=> $b['orden'] ?: strcmp($a['clave'], $b['clave']));

        return $out;
    }

    /** @return array<int, array<string, mixed>> */
    public static function visibles(): array
    {
        return array_values(array_filter(self::todas(), fn ($c) => $c['visible']));
    }

    public static function esEditable(string $clave): bool
    {
        foreach (self::todas() as $c) {
            if ($c['clave'] === $clave) {
                return $c['editable'];
            }
        }

        return false;
    }

    /**
     * Convierte el valor escrito por el usuario al tipo de la columna. Lanza InvalidArgumentException si no es válido.
     */
    public static function castear(string $tipo, $valor)
    {
        if ($valor === null || trim((string) $valor) === '') {
            return null;
        }

        if ($tipo === 'fecha') {
            try {
                return Carbon::parse((string) $valor)->format('Y-m-d H:i:s');
            } catch (\Throwable $e) {
                throw new \InvalidArgumentException('Fecha no válida.');
            }
        }

        if ($tipo === 'numero') {
            $raw = str_replace(',', '', trim((string) $valor));
            if (! is_numeric($raw)) {
                throw new \InvalidArgumentException('Escribe un número válido.');
            }

            return (float) $raw;
        }

        return mb_substr(trim((string) $valor), 0, 160);
    }

    /** Texto para mostrar en la celda. */
    public static function formatear(string $tipo, $valor): string
    {
        if ($valor === null || $valor === '') {
            return '—';
        }
        if ($tipo === 'fecha') {
            try {
                return Carbon::parse($valor)->format('d/m/Y H:i');
            } catch (\Throwable $e) {
                return (string) $valor;
            }
        }
        if ($tipo === 'numero') {
            return number_format((float) $valor, 2);
        }

        return (string) $valor;
    }

    /** Valor crudo para precargar el input al editar. */
    public static function valorParaInput(string $tipo, $valor): string
    {
        if ($valor === null || $valor === '') {
            return '';
        }
        if ($tipo === 'fecha') {
            try {
                return Carbon::parse($valor)->format('Y-m-d\TH:i');
            } catch (\Throwable $e) {
                return '';
            }
        }

        return (string) $valor;
    }

    /** Clase de badge (colorimetría) según la columna y el valor. Vacío = sin badge. */
    public static function claseBadge(string $clave, $valor): string
    {
        $v = mb_strtolower(trim((string) $valor));
        if ($v === '') {
            return '';
        }

        if ($clave === 'tipo_embarque') {
            return match ($v) {
                'en transito' => 'vg-badge-transito',
                'en industria' => 'vg-badge-industria',
                'en otro ffcc' => 'vg-badge-otro',
                'remitidos' => 'vg-badge-remitidos',
                default => 'bg-secondary text-white',
            };
        }

        if ($clave === 'estatus_viaje') {
            return match (true) {
                str_contains($v, 'tránsito') || str_contains($v, 'transito') => 'vg-est-transito',
                str_contains($v, 'llegada') => 'vg-est-llegada',
                str_contains($v, 'completo') => 'vg-est-completo',
                str_contains($v, 'demor') || str_contains($v, 'retras') || str_contains($v, 'excep') || str_contains($v, 'deten') => 'vg-est-alerta',
                default => 'vg-est-neutro',
            };
        }

        return '';
    }
}
