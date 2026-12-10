<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgEmbarqueFila extends Model
{
    protected $table = 'tbl_prog_embarque_filas';

    protected $fillable = [
        'programa_id',
        'empresa',
        'cliente_codigo',
        'cliente_nombre',
        'referencia',
        'fecha_embarque',
        'paga_flete_custodia',
        'comentarios',
        'orden',
    ];

    protected $casts = [
        'fecha_embarque' => 'date',
    ];

    public function programa(): BelongsTo
    {
        return $this->belongsTo(ProgEmbarque::class, 'programa_id');
    }

    public function cantidades(): HasMany
    {
        return $this->hasMany(ProgEmbarqueCantidad::class, 'fila_id');
    }
}
