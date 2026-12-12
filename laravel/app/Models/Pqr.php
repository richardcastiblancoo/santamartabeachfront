<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tabla `pqr`: peticiones, quejas y reclamos de los huéspedes. */
class Pqr extends Model
{
    protected $table = 'pqr';
    public $timestamps = false;

    protected $fillable = ['usuario_id', 'asunto', 'tipo', 'mensaje', 'estado'];

    protected function casts(): array
    {
        return ['fecha_creacion' => 'datetime'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function respuestas(): HasMany
    {
        return $this->hasMany(RespuestaPqr::class, 'pqr_id')->orderBy('fecha_respuesta');
    }
}
