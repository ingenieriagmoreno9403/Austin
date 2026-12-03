<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProveedoresAtencion extends Model
{
    use HasFactory;
    protected $table = 'tblproveedores_atencion';
    
    protected $fillable = [
        'id',
        'id_proveedor',
        'primer_nombre',
        'segundo_nombre',
        'apellido_paterno',
        'apellido_materno',
        'puesto',
        'telefono',
        'correo',
        'estado',
    ];
    
    public $timestamps = false;
    
    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor');
    }
    
    public function getNombreCompletoAttribute()
    {
        $nombre = $this->primer_nombre;
        if ($this->segundo_nombre) {
            $nombre .= ' ' . $this->segundo_nombre;
        }
        if ($this->apellido_paterno) {
            $nombre .= ' ' . $this->apellido_paterno;
        }
        if ($this->apellido_materno) {
            $nombre .= ' ' . $this->apellido_materno;
        }
        return $nombre;
    }

    public function getEstaActivoAttribute(): bool
    {
        return strtoupper((string) ($this->estado ?? 'A')) === 'A';
    }
    
    public function scopeActivos($query)
    {
        return $query->where(function ($q) {
            $q->where('estado', 'A')->orWhereNull('estado');
        });
    }
}
