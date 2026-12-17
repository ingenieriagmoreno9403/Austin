<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgProdPrograma extends Model
{
    protected $table = 'tbl_prog_prod_programas';

    protected $fillable = ['nombre', 'mes', 'anio', 'usuario_id', 'embarque_origen_id'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function columnas(): HasMany
    {
        return $this->hasMany(ProgProdColumna::class, 'programa_id')->orderBy('orden')->orderBy('id');
    }

    public function filas(): HasMany
    {
        return $this->hasMany(ProgProdFila::class, 'programa_id')->orderBy('fecha_embarque')->orderBy('orden')->orderBy('id');
    }
}
