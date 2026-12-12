<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Tabla `usuarios` (huéspedes y administradores).
 * Las contraseñas ya están guardadas con password_hash(), que Laravel verifica igual.
 */
class Usuario extends Authenticatable
{
    public const ROL_ADMIN = 'Admin';
    public const ROL_HUESPED = 'Huésped';

    protected $table = 'usuarios';
    public $timestamps = false;

    protected $fillable = [
        'nombre', 'apellido', 'usuario', 'email', 'password', 'imagen', 'tema', 'rol',
        'google_id', 'clerk_id', 'is_verified',
    ];

    protected $hidden = ['password', 'token', 'reset_token_hash', 'remember_token'];

    /** La tabla no tiene columna remember_token. */
    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'reg_date' => 'datetime',
            'reset_token_expires_at' => 'datetime',
        ];
    }

    public function esAdmin(): bool
    {
        return strcasecmp((string) $this->rol, self::ROL_ADMIN) === 0;
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'usuario_id');
    }

    public function resenas(): HasMany
    {
        return $this->hasMany(Resena::class, 'usuario_id');
    }

    public function pqrs(): HasMany
    {
        return $this->hasMany(Pqr::class, 'usuario_id');
    }

    public function sugerencias(): HasMany
    {
        return $this->hasMany(Sugerencia::class, 'usuario_id');
    }
}
