<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgProdCantidad extends Model
{
    protected $table = 'tbl_prog_prod_cantidades';

    protected $fillable = ['fila_id', 'columna_id', 'cantidad'];

    protected $casts = ['cantidad' => 'float'];

    public function fila(): BelongsTo
    {
        return $this->belongsTo(ProgProdFila::class, 'fila_id');
    }

    public function columna(): BelongsTo
    {
        return $this->belongsTo(ProgProdColumna::class, 'columna_id');
    }
}
