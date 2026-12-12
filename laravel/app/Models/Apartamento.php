<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tabla `apartamentos`. */
class Apartamento extends Model
{
    protected $table = 'apartamentos';
    public $timestamps = false;

    protected $fillable = [
        'titulo', 'slug', 'descripcion', 'precio', 'ubicacion', 'habitaciones', 'banos',
        'capacidad', 'cama', 'imagen_principal', 'video', 'pdf', 'servicios',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'habitaciones' => 'integer',
            'banos' => 'integer',
            'cama' => 'integer',
            'fecha_creacion' => 'datetime',
        ];
    }

    public function galeria(): HasMany
    {
        return $this->hasMany(GaleriaApartamento::class, 'apartamento_id')->orderBy('orden')->orderBy('id');
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'apartamento_id');
    }

    public function resenas(): HasMany
    {
        return $this->hasMany(Resena::class, 'apartamento_id');
    }
}
