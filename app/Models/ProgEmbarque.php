<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgEmbarque extends Model
{
    protected $table = 'tbl_prog_embarques';

    protected $fillable = ['nombre', 'mes', 'anio', 'tipo_hoja', 'usuario_id'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function columnas(): HasMany
    {
        return $this->hasMany(ProgEmbarqueColumna::class, 'programa_id')->orderBy('orden')->orderBy('id');
    }

    public function filas(): HasMany
    {
        return $this->hasMany(ProgEmbarqueFila::class, 'programa_id')->orderBy('fecha_embarque')->orderBy('orden')->orderBy('id');
    }
}
