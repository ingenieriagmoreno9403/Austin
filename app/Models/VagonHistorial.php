<?php

namespace App\Models;

use App\Support\VagonColumnas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VagonHistorial extends Model
{
    protected $table = 'tbl_vagones_historial';

    protected $fillable = [
        'vagon_id',
        'equipo',
        'origen',
        'importacion_id',
        'usuario_id',
        'snapshot_anterior',
        'cambios',
        'cambio_estatus',
        'estatus_viaje_anterior',
        'estatus_viaje_nuevo',
        'tipo_embarque_anterior',
        'tipo_embarque_nuevo',
    ];

    protected $casts = [
        'snapshot_anterior' => 'array',
        'cambios' => 'array',
        'cambio_estatus' => 'boolean',
    ];

    /** Campos de negocio que se historializan (no técnicos). */
    public static function camposDatos(): array
    {
        return array_keys(VagonColumnas::definiciones());
    }

    public static function snapshotDesde(Vagon $vagon): array
    {
        $out = [];
        foreach (self::camposDatos() as $campo) {
            $val = $vagon->getAttribute($campo);
            if ($val instanceof \DateTimeInterface) {
                $val = $val->format('Y-m-d H:i:s');
            }
            $out[$campo] = $val;
        }

        return $out;
    }

    /**
     * Compara snapshot anterior vs valores nuevos y arma el diff.
     *
     * @param  array<string, mixed>  $antes
     * @param  array<string, mixed>  $despues
     * @return array{cambios: array<int, array<string, mixed>>, cambio_estatus: bool}
     */
    public static function diff(array $antes, array $despues): array
    {
        $cambios = [];
        foreach (self::camposDatos() as $campo) {
            if (! array_key_exists($campo, $despues)) {
                continue;
            }
            $a = self::normalizarValor($antes[$campo] ?? null);
            $b = self::normalizarValor($despues[$campo] ?? null);
            if ($a === $b) {
                continue;
            }
            $def = VagonColumnas::definicion($campo);
            $tipo = $def['tipo'] ?? 'texto';
            $cambios[] = [
                'campo' => $campo,
                'etiqueta' => $def['etiqueta'] ?? $campo,
                'anterior' => $a,
                'nuevo' => $b,
                'anterior_txt' => VagonColumnas::formatear($tipo, $a),
                'nuevo_txt' => VagonColumnas::formatear($tipo, $b),
            ];
        }

        $estatusCambio = false;
        foreach ($cambios as $c) {
            if (in_array($c['campo'], ['estatus_viaje', 'tipo_embarque'], true)) {
                $estatusCambio = true;
                break;
            }
        }

        return ['cambios' => $cambios, 'cambio_estatus' => $estatusCambio];
    }

    /**
     * Guarda el estado anterior del vagón y registra el diff vs los valores nuevos.
     *
     * @param  array<string, mixed>  $valoresNuevos  Solo los campos que van a cambiar (o todos)
     */
    public static function registrar(
        Vagon $vagon,
        array $valoresNuevos,
        string $origen,
        ?int $importacionId = null,
        ?int $usuarioId = null
    ): ?self {
        $antes = self::snapshotDesde($vagon);
        $despues = $antes;
        foreach ($valoresNuevos as $k => $v) {
            if (in_array($k, self::camposDatos(), true)) {
                if ($v instanceof \DateTimeInterface) {
                    $v = $v->format('Y-m-d H:i:s');
                }
                $despues[$k] = $v;
            }
        }

        $diff = self::diff($antes, $despues);
        if ($diff['cambios'] === []) {
            return null;
        }

        return self::query()->create([
            'vagon_id' => $vagon->id,
            'equipo' => $vagon->equipo,
            'origen' => $origen,
            'importacion_id' => $importacionId,
            'usuario_id' => $usuarioId,
            'snapshot_anterior' => $antes,
            'cambios' => $diff['cambios'],
            'cambio_estatus' => $diff['cambio_estatus'],
            'estatus_viaje_anterior' => $antes['estatus_viaje'] ?? null,
            'estatus_viaje_nuevo' => $despues['estatus_viaje'] ?? null,
            'tipo_embarque_anterior' => $antes['tipo_embarque'] ?? null,
            'tipo_embarque_nuevo' => $despues['tipo_embarque'] ?? null,
        ]);
    }

    private static function normalizarValor($valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if ($valor instanceof \DateTimeInterface) {
            // Comparar al minuto: el input datetime-local no trae segundos
            return $valor->format('Y-m-d H:i');
        }
        if (is_float($valor) || is_int($valor)) {
            return rtrim(rtrim(number_format((float) $valor, 4, '.', ''), '0'), '.') ?: '0';
        }

        $txt = trim((string) $valor);
        // Fechas que llegan como string Y-m-d H:i:s
        if (preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}/', $txt)) {
            try {
                return \Carbon\Carbon::parse($txt)->format('Y-m-d H:i');
            } catch (\Throwable $e) {
                return $txt;
            }
        }

        return $txt;
    }

    public function vagon(): BelongsTo
    {
        return $this->belongsTo(Vagon::class, 'vagon_id');
    }

    public function importacion(): BelongsTo
    {
        return $this->belongsTo(VagonImportacion::class, 'importacion_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
