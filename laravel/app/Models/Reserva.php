<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tabla `reservas`. */
class Reserva extends Model
{
    public const ESTADOS = ['pendiente', 'confirmada', 'cancelada', 'finalizada'];

    protected $table = 'reservas';
    public $timestamps = false;

    protected $fillable = [
        'usuario_id', 'apartamento_id', 'fecha_inicio', 'fecha_fin', 'total',
        'nombre_cliente', 'apellido_cliente', 'email_cliente', 'telefono', 'huespedes_nombres',
        'documento_ruta', 'cuenta_devolucion', 'fecha_checkin', 'fecha_checkout',
        'adultos', 'ninos', 'bebes', 'perro_guia', 'precio_total', 'estado',
        'notificacion_vista', 'metodo_pago', 'identificacion', 'banco_detalle',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'fecha_checkin' => 'date',
            'fecha_checkout' => 'date',
            'total' => 'decimal:2',
            'precio_total' => 'decimal:2',
            'adultos' => 'integer',
            'ninos' => 'integer',
            'bebes' => 'integer',
            'perro_guia' => 'boolean',
            'notificacion_vista' => 'boolean',
            'creado_en' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function apartamento(): BelongsTo
    {
        return $this->belongsTo(Apartamento::class, 'apartamento_id');
    }
}
