<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tabla `galeria_apartamentos`: fotos y videos de cada apartamento. */
class GaleriaApartamento extends Model
{
    protected $table = 'galeria_apartamentos';
    public $timestamps = false;

    protected $fillable = ['apartamento_id', 'tipo', 'ruta', 'orden'];

    protected function casts(): array
    {
        return ['orden' => 'integer', 'fecha_creacion' => 'datetime'];
    }

    public function apartamento(): BelongsTo
    {
        return $this->belongsTo(Apartamento::class, 'apartamento_id');
    }
}
