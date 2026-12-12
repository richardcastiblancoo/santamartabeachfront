<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tabla `sugerencias`. */
class Sugerencia extends Model
{
    protected $table = 'sugerencias';
    public $timestamps = false;

    protected $fillable = ['usuario_id', 'mensaje'];

    protected function casts(): array
    {
        return ['fecha_creacion' => 'datetime'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
