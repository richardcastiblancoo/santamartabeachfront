<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tabla `reservas`. */
class Reserva extends Model
{
    /** Tarifa de limpieza (COP), igual en todas las páginas. */
    public const TARIFA_LIMPIEZA = 100000;

    public const MAX_NOCHES = 90;

    public const MAX_DOCUMENTOS = 10;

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

    /** Carpeta PRIVADA de documentos de identidad (fuera del alcance web). */
    public static function documentosDir(): string
    {
        return storage_path('documentos');
    }

    /**
     * Valida check-in/check-out (AAAA-MM-DD, hoy ≤ check-in < check-out, máximo 90 noches).
     *
     * @return array{0:\DateTimeImmutable,1:\DateTimeImmutable,2:int}|null [inicio, fin, noches]
     */
    public static function parseFechas(string $checkin, string $checkout): ?array
    {
        $in = \DateTimeImmutable::createFromFormat('!Y-m-d', $checkin);
        $out = \DateTimeImmutable::createFromFormat('!Y-m-d', $checkout);
        if (! $in || ! $out || $in->format('Y-m-d') !== $checkin || $out->format('Y-m-d') !== $checkout) {
            return null;
        }
        $hoy = new \DateTimeImmutable('today');
        if ($in < $hoy || $out <= $in) {
            return null;
        }
        $noches = (int) $in->diff($out)->days;

        return $noches > self::MAX_NOCHES ? null : [$in, $out, $noches];
    }

    public static function calcularTotal(float $precioNoche, int $noches): float
    {
        return round($precioNoche * $noches + self::TARIFA_LIMPIEZA, 2);
    }

    /** ¿Hay otra reserva no cancelada que se cruce con estas fechas? ($bloquear: dentro de una transacción) */
    public static function haySolapamiento(int $apartamentoId, string $checkin, string $checkout, bool $bloquear = false): bool
    {
        $q = static::query()
            ->where('apartamento_id', $apartamentoId)
            ->whereRaw("LOWER(estado) NOT IN ('cancelada', 'rechazada')")
            ->where('fecha_checkin', '<', $checkout)
            ->where('fecha_checkout', '>', $checkin);
        if ($bloquear) {
            $q->lockForUpdate();
        }

        return $q->count() > 0;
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
