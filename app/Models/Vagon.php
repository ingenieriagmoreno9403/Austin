<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vagon extends Model
{
    protected $table = 'tbl_vagones';

    protected $fillable = [
        'equipo',
        'estacion',
        'via',
        'sec',
        'tipo_embarque',
        'entregar_a',
        'numero_guia',
        'numero_bol',
        'tipo_especifico_equipo',
        'tipo_generico_equipo',
        'tipo_especifico_equipo_2',
        'l_e',
        'producto',
        'grupo_producto',
        'ferrocarril_actual',
        'ultimo_movimiento',
        'estacion_ultimo_movimiento',
        'fecha_ultimo_movimiento',
        'eta',
        'eti',
        'estatus_viaje',
        'excepcion',
        'ferrocarril',
        'dia_remitido',
        'estacion_origen',
        'remitente',
        'estacion_destino',
        'consignatario',
        'ruta',
        'indicador_actividad',
        'disponible',
        'destino_en_linea',
        'estatus_situado',
        'fecha_situado',
        'fecha_descarga',
        'longitud_carro',
        'ton_neta',
        'peso_tara',
        'peso_bruto',
        'sobrepeso',
        'limite_carga',
        'peso_total_carro',
        'id_tren',
        'contenido_hash',
        'ultima_importacion_id',
        'ultima_actualizacion_at',
        'campos_manuales',
    ];

    protected $casts = [
        'fecha_ultimo_movimiento' => 'datetime',
        'eta' => 'datetime',
        'eti' => 'datetime',
        'dia_remitido' => 'datetime',
        'fecha_situado' => 'datetime',
        'fecha_descarga' => 'datetime',
        'ultima_actualizacion_at' => 'datetime',
        'ton_neta' => 'float',
        'peso_tara' => 'float',
        'peso_bruto' => 'float',
        'limite_carga' => 'float',
        'peso_total_carro' => 'float',
        'campos_manuales' => 'array',
    ];

    public function ultimaImportacion(): BelongsTo
    {
        return $this->belongsTo(VagonImportacion::class, 'ultima_importacion_id');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(VagonHistorial::class, 'vagon_id')->orderByDesc('id');
    }
}
