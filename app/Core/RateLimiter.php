<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Límite de intentos (login, recuperación de contraseña, formularios públicos).
 * Guarda los contadores en archivos dentro de storage/ratelimit (no necesita tablas).
 */
final class RateLimiter
{
    private static function file(string $key): string
    {
        $dir = STORAGE_DIR . '/ratelimit';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir . '/' . hash('sha256', $key) . '.json';
    }

    /** @return array{0:int,1:int} [intentos, inicio de la ventana] */
    private static function read(string $key, int $window): array
    {
        $f = self::file($key);
        if (!is_file($f)) {
            return [0, time()];
        }
        $d = json_decode((string) @file_get_contents($f), true);
        if (!is_array($d) || time() - (int) ($d[1] ?? 0) > $window) {
            return [0, time()];
        }
        return [(int) $d[0], (int) $d[1]];
    }

    public static function tooManyAttempts(string $key, int $max, int $windowSeconds): bool
    {
        return self::read($key, $windowSeconds)[0] >= $max;
    }

    public static function hit(string $key, int $windowSeconds): void
    {
        [$n, $start] = self::read($key, $windowSeconds);
        @file_put_contents(self::file($key), json_encode([$n + 1, $start]), LOCK_EX);
    }

    public static function clear(string $key): void
    {
        @unlink(self::file($key));
    }

    /** Segundos que faltan para poder reintentar. */
    public static function availableIn(string $key, int $windowSeconds): int
    {
        [, $start] = self::read($key, $windowSeconds);
        return max(0, $windowSeconds - (time() - $start));
    }

    /** Atajo: si supera el límite responde 429; si no, cuenta el intento. */
    public static function throttle(string $key, int $max, int $windowSeconds): void
    {
        if (self::tooManyAttempts($key, $max, $windowSeconds)) {
            $min = (int) ceil(self::availableIn($key, $windowSeconds) / 60);
            header('Retry-After: ' . self::availableIn($key, $windowSeconds));
            Http::abort(429, "Demasiados intentos. Espera $min minuto(s) e inténtalo de nuevo.");
        }
        self::hit($key, $windowSeconds);
    }
}
