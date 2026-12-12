<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tabla `respuestas_pqr`: respuestas del administrador a una PQR. */
class RespuestaPqr extends Model
{
    protected $table = 'respuestas_pqr';
    public $timestamps = false;

    protected $fillable = ['pqr_id', 'admin_id', 'mensaje', 'archivo'];

    protected function casts(): array
    {
        return ['fecha_respuesta' => 'datetime'];
    }

    public function pqr(): BelongsTo
    {
        return $this->belongsTo(Pqr::class, 'pqr_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'admin_id');
    }
}
