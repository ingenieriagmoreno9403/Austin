<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VagonImportacion extends Model
{
    protected $table = 'tbl_vagones_importaciones';

    protected $fillable = [
        'archivo_nombre',
        'archivo_hash',
        'filas_leidas',
        'insertados',
        'actualizados',
        'sin_cambio',
        'errores',
        'detalle_errores',
        'usuario_id',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function vagones(): HasMany
    {
        return $this->hasMany(Vagon::class, 'ultima_importacion_id');
    }
}
