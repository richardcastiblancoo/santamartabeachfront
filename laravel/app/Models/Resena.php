<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tabla `resenas`: calificación (1-5) y comentario de un huésped. */
class Resena extends Model
{
    protected $table = 'resenas';
    public $timestamps = false;

    protected $fillable = ['apartamento_id', 'usuario_id', 'calificacion', 'comentario'];

    protected function casts(): array
    {
        return ['calificacion' => 'integer', 'fecha_creacion' => 'datetime'];
    }

    public function apartamento(): BelongsTo
    {
        return $this->belongsTo(Apartamento::class, 'apartamento_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
