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

    /** Busca por nombre de usuario o por correo (para el login). */
    public static function buscarParaLogin(string $login): ?self
    {
        return static::query()
            ->where("usuario", $login)->orWhere("email", $login)
            ->orderByRaw("usuario = ? DESC", [$login])
            ->first();
    }

    public static function existeUsuarioOEmail(string $usuario, string $email, int $exceptoId = 0): bool
    {
        return static::query()
            ->where(fn ($q) => $q->where("usuario", $usuario)->orWhere("email", $email))
            ->where("id", "<>", $exceptoId)
            ->exists();
    }

    /** Valida los datos básicos de un usuario. Devuelve el mensaje de error o null. */
    public static function validar(array $d, bool $passwordObligatoria): ?string
    {
        foreach (["nombre" => 50, "apellido" => 50, "usuario" => 50, "email" => 50] as $campo => $max) {
            $v = trim((string) ($d[$campo] ?? ""));
            if ($v === "") {
                return "Por favor, completa todos los campos obligatorios.";
            }
            if (mb_strlen($v) > $max) {
                return "El campo $campo es demasiado largo (máximo $max caracteres).";
            }
        }
        if (! preg_match("/^[\p{L}0-9._-]{3,50}$/u", (string) $d["usuario"])) {
            return "El usuario solo puede tener letras, números, punto, guion y guion bajo (mínimo 3).";
        }
        if (! filter_var($d["email"], FILTER_VALIDATE_EMAIL)) {
            return "El correo electrónico no es válido.";
        }
        $pass = (string) ($d["password"] ?? "");
        if ($passwordObligatoria || $pass !== "") {
            if ($err = self::errorPassword($pass)) {
                return $err;
            }
        }

        return null;
    }

    public static function errorPassword(string $pass): ?string
    {
        if (strlen($pass) < 8) {
            return "La contraseña debe tener al menos 8 caracteres.";
        }
        if (strlen($pass) > 128) {
            return "La contraseña es demasiado larga.";
        }
        if (! preg_match("/[A-Za-z]/", $pass) || ! preg_match("/\d/", $pass)) {
            return "La contraseña debe tener al menos una letra y un número.";
        }

        return null;
    }

    /** Cambia la contraseña y anula el enlace de recuperación (un solo uso). */
    public function cambiarPassword(string $plano): void
    {
        $this->forceFill([
            "password" => \Illuminate\Support\Facades\Hash::make($plano),
            "reset_token_hash" => null,
            "reset_token_expires_at" => null,
        ])->save();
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
