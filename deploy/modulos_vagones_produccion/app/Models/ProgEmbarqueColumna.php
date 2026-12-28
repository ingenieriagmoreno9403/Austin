<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgEmbarqueColumna extends Model
{
    protected $table = 'tbl_prog_embarque_columnas';

    protected $fillable = ['programa_id', 'producto_id', 'producto_tipo_id', 'orden'];

    public function programa(): BelongsTo
    {
        return $this->belongsTo(ProgEmbarque::class, 'programa_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(ProgProducto::class, 'producto_id');
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(ProgProductoTipo::class, 'producto_tipo_id');
    }
}
