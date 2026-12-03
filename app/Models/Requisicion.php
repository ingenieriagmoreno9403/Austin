<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Requisicion extends Model
{
    protected $table = 'tbl_requisiciones';

    public const ESTADOS = [
        'borrador' => 'Borrador',
        'pendiente_autorizacion' => 'Pendiente de autorización',
        'devuelta' => 'Devuelta para corrección',
        'reenviada' => 'Reenviada',
        'rechazada' => 'Rechazada',
        'autorizada' => 'Autorizada',
        'en_proceso_compra' => 'En proceso de compra',
        'atendida_parcial' => 'Atendida parcialmente',
        'atendida' => 'Atendida',
        'cancelada' => 'Cancelada',
    ];

    /** En curso (bandeja operativa). Autorizadas ya van a historial / licitaciones. */
    public const ESTADOS_ACTIVAS = [
        'borrador',
        'pendiente_autorizacion',
        'devuelta',
        'reenviada',
    ];

    /** Cerradas para el flujo de requisición (autorizada → compras/licitación). */
    public const ESTADOS_HISTORIAL = [
        'autorizada',
        'en_proceso_compra',
        'atendida_parcial',
        'atendida',
        'rechazada',
        'cancelada',
    ];

    public const PRIORIDADES = [
        'baja' => 'Baja',
        'normal' => 'Normal',
        'alta' => 'Alta',
        'urgente' => 'Urgente',
    ];

    protected $fillable = [
        'folio',
        'solicitante_id',
        'departamento',
        'tipo_param_id',
        'centro_costo',
        'almacen_destino',
        'prioridad',
        'fecha_solicitud',
        'fecha_requerida',
        'justificacion',
        'estado',
        'destino_compra',
        'proyecto_id',
        'ruta_id',
        'nivel_actual_orden',
        'responsable_actual_id',
        'enviado_at',
        'autorizado_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'fecha_solicitud' => 'date',
        'fecha_requerida' => 'date',
        'enviado_at' => 'datetime',
        'autorizado_at' => 'datetime',
        'nivel_actual_orden' => 'integer',
    ];

    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitante_id');
    }

    public function responsableActual(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_actual_id');
    }

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(ReqRuta::class, 'ruta_id');
    }

    public function tipoParam(): BelongsTo
    {
        return $this->belongsTo(LicParamTipo::class, 'tipo_param_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(RequisicionDetalle::class, 'requisicion_id')->orderBy('orden');
    }

    public function aprobaciones(): HasMany
    {
        return $this->hasMany(RequisicionAprobacion::class, 'requisicion_id')->orderBy('orden');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(RequisicionHistorial::class, 'requisicion_id')->orderByDesc('id');
    }

    public function licitacion(): HasOne
    {
        return $this->hasOne(Licitacion::class, 'requisicion_id');
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(ComprasProyecto::class, 'proyecto_id');
    }

    public function estadoLabel(): string
    {
        $base = self::ESTADOS[$this->estado] ?? $this->estado;

        if (in_array($this->estado, ['pendiente_autorizacion', 'reenviada'], true)) {
            $nivel = null;
            if ($this->relationLoaded('aprobaciones')) {
                $pend = $this->aprobaciones->firstWhere('estado', 'pendiente');
                $nivel = $pend?->nombre_nivel;
            }
            if (! $nivel && $this->nivel_actual_orden) {
                $nivel = $this->aprobaciones()
                    ->where('orden', $this->nivel_actual_orden)
                    ->value('nombre_nivel');
            }
            if ($nivel) {
                return 'Pendiente: '.$nivel;
            }
        }

        return $base;
    }

    public function prioridadLabel(): string
    {
        return self::PRIORIDADES[$this->prioridad] ?? $this->prioridad;
    }

    /**
     * Solo el solicitante puede editar, y únicamente en borrador o cuando la regresaron (devuelta).
     * Enviada a autorización / reenviada / autorizada / etc. quedan bloqueadas.
     */
    public function esEditablePor(int $userId): bool
    {
        if ((int) $this->solicitante_id !== $userId) {
            return false;
        }

        return in_array($this->estado, ['borrador', 'devuelta'], true);
    }

    public function estaBloqueadaPorAutorizacion(): bool
    {
        return in_array($this->estado, [
            'pendiente_autorizacion',
            'reenviada',
            'autorizada',
            'en_proceso_compra',
            'atendida_parcial',
            'atendida',
            'rechazada',
            'cancelada',
        ], true);
    }
}
