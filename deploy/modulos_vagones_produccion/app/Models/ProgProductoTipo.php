<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgProductoTipo extends Model
{
    protected $table = 'tbl_prog_producto_tipos';

    protected $fillable = ['producto_id', 'nombre', 'sap_item_code', 'sap_item_name', 'orden', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(ProgProducto::class, 'producto_id');
    }
}
