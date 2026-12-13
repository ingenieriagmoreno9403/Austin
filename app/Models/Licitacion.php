<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Licitacion extends Model
{
    use HasFactory;

    protected $table = 'tbllicitacion_enc';
    protected $fillable = [
        'id',
        'nombre',
        'folio',
        'fecha_creacion',
        'fecha_limite',
        'descripcion_detalle',
        'condiciones',
        'proveedor_adjudicado_id',
        'estado',
        'id_servicio',
        'tipo_param_id',
        'requisicion_id',
        'proyecto_id',
    ];

    public $timestamps = false;

    /** En curso / borrador (listado operativo). En base el valor abierto es publicada. */
    public const ESTADOS_ACTIVAS = [
        'borrador',
        'publicada',
        'activa',
        'en_proceso',
        'cotizando',
        'abierta',
    ];

    /** Cerradas: adjudicadas o cerradas → historial. */
    public const ESTADOS_HISTORIAL = [
        'adjudicada',
        'cerrada',
    ];

    public function detalles()
    {
        return $this->hasMany(Licitacion_det::class);
    }

    public function proveedores()
    {
        return $this->belongsToMany(Proveedor::class, 'tbllicitacion_proveedor');
    }

    /**
     * Borrador mientras no hay invitados. Con al menos un proveedor pasa a publicada.
     * No toca adjudicada ni cerrada. Si se quitan todos y seguía publicada, vuelve a borrador.
     */
    public function sincronizarEstadoPorProveedores(): void
    {
        $estado = strtolower(trim((string) $this->estado));
        if (in_array($estado, self::ESTADOS_HISTORIAL, true)) {
            return;
        }

        $tiene = $this->proveedores()->exists();
        if ($tiene && ($estado === '' || $estado === 'borrador')) {
            $this->estado = 'publicada';
            $this->save();
        } elseif (! $tiene && $estado === 'publicada') {
            $this->estado = 'borrador';
            $this->save();
        }
    }

    public function proveedor_adjudicado()
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_adjudicado_id');
    }

    public function adjudicaciones()
    {
        return $this->hasMany(LicitacionAdjudicacion::class);
    }

    public function tipoParam()
    {
        return $this->belongsTo(LicParamTipo::class, 'tipo_param_id');
    }

    public function parametrosEval()
    {
        return $this->hasMany(LicParametro::class, 'licitacion_id')->orderBy('orden');
    }

    public function paramScores()
    {
        return $this->hasMany(LicParamScore::class, 'licitacion_id');
    }

    public function requisicion()
    {
        return $this->belongsTo(Requisicion::class, 'requisicion_id');
    }

    public function proyecto()
    {
        return $this->belongsTo(ComprasProyecto::class, 'proyecto_id');
    }
}
