<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ComprasProyecto extends Model
{
    protected $table = 'tbl_compras_proyectos';

    protected $fillable = [
        'folio',
        'nombre',
        'descripcion',
        'responsable_id',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
    ];

    public function scopeActivos($query)
    {
        return $query->where('estado', 'A');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function requisiciones(): HasMany
    {
        return $this->hasMany(Requisicion::class, 'proyecto_id');
    }

    public function licitaciones(): HasMany
    {
        return $this->hasMany(Licitacion::class, 'proyecto_id');
    }

    public function ordenesCompra(): HasMany
    {
        return $this->hasMany(OrdenCompra::class, 'proyecto_id');
    }

    public function getEstaActivoAttribute(): bool
    {
        return strtoupper((string) ($this->estado ?? 'A')) === 'A';
    }

    public function getEstadoLabelAttribute(): string
    {
        return $this->esta_activo ? 'Activo' : 'Inactivo';
    }
}
