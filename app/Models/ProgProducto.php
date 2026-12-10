<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgProducto extends Model
{
    protected $table = 'tbl_prog_productos';

    protected $fillable = ['nombre', 'sap_item_code', 'sap_item_name', 'orden', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function tipos(): HasMany
    {
        return $this->hasMany(ProgProductoTipo::class, 'producto_id')->orderBy('orden')->orderBy('nombre');
    }
}
