<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class VagonEstatus extends Model
{
    protected $table = 'tbl_vagones_estatus';

    protected $fillable = [
        'nombre',
        'clase',
        'activo',
        'orden',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'orden' => 'integer',
    ];

    public const CLASES = [
        'vg-est-transito' => 'Tránsito (azul)',
        'vg-est-llegada' => 'Llegada (verde agua)',
        'vg-est-completo' => 'Completo (verde)',
        'vg-est-alerta' => 'Alerta (rojo)',
        'vg-est-neutro' => 'Neutro (gris)',
    ];

    public static function activos()
    {
        if (! Schema::hasTable('tbl_vagones_estatus')) {
            return collect();
        }

        return static::query()
            ->where('activo', true)
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'clase', 'orden']);
    }

    public static function claseDe(?string $nombre): string
    {
        $nombre = trim((string) $nombre);
        if ($nombre === '' || ! Schema::hasTable('tbl_vagones_estatus')) {
            return '';
        }

        $row = static::query()->where('nombre', $nombre)->first();
        if ($row && $row->clase) {
            return $row->clase;
        }

        $v = mb_strtolower($nombre);

        return match (true) {
            str_contains($v, 'tránsito') || str_contains($v, 'transito') => 'vg-est-transito',
            str_contains($v, 'llegada') => 'vg-est-llegada',
            str_contains($v, 'completo') => 'vg-est-completo',
            str_contains($v, 'demor') || str_contains($v, 'retras') || str_contains($v, 'excep') || str_contains($v, 'deten') => 'vg-est-alerta',
            default => 'vg-est-neutro',
        };
    }

    /** Si llega un estatus nuevo por Excel, lo agrega al catálogo. */
    public static function asegurar(string $nombre, ?string $clase = null): void
    {
        $nombre = trim($nombre);
        if ($nombre === '' || ! Schema::hasTable('tbl_vagones_estatus')) {
            return;
        }

        $exists = static::query()->where('nombre', $nombre)->exists();
        if ($exists) {
            return;
        }

        $orden = ((int) static::query()->max('orden')) + 1;
        static::query()->create([
            'nombre' => mb_substr($nombre, 0, 80),
            'clase' => $clase ?: self::claseDe($nombre) ?: 'vg-est-neutro',
            'activo' => true,
            'orden' => $orden,
        ]);
    }
}
