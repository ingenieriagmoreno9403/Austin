<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgProdFila extends Model
{
    protected $table = 'tbl_prog_prod_filas';

    protected $fillable = [
        'programa_id',
        'embarque_fila_id',
        'empresa',
        'cliente_codigo',
        'cliente_nombre',
        'fecha_embarque',
        'referencia',
        'paga_flete_custodia',
        'comentarios',
        'pagador',
        'itinerario',
        'transportista',
        'instrucciones',
        'notas',
        'orden',
    ];

    protected $casts = [
        'fecha_embarque' => 'date',
    ];

    public function programa(): BelongsTo
    {
        return $this->belongsTo(ProgProdPrograma::class, 'programa_id');
    }

    public function cantidades(): HasMany
    {
        return $this->hasMany(ProgProdCantidad::class, 'fila_id');
    }
}
