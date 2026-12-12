<?php
declare(strict_types=1);

namespace App\Core;

/** Sesión PHP con cookies seguras, expiración por inactividad y regeneración de ID. */
final class Session
{
    private const IDLE_TIMEOUT = 7200;      // 2 h sin actividad cierran la sesión
    private const REGENERATE_EVERY = 900;   // nuevo ID cada 15 min

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');

        session_name('SMBF_SESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => Http::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax', // Lax: necesario para volver desde Google/Clerk
        ]);
        session_start();

        $now = time();
        if (isset($_SESSION['_last']) && $now - (int) $_SESSION['_last'] > self::IDLE_TIMEOUT) {
            self::destroy();
            session_start();
        }
        $_SESSION['_last'] = $now;

        if (!isset($_SESSION['_created'])) {
            $_SESSION['_created'] = $now;
        } elseif ($now - (int) $_SESSION['_created'] > self::REGENERATE_EVERY) {
            session_regenerate_id(true);
            $_SESSION['_created'] = $now;
        }
    }

    /** Llamar justo después de un inicio de sesión correcto (evita fijación de sesión). */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
        $_SESSION['_created'] = time();
        unset($_SESSION['_csrf']); // nuevo token tras autenticarse
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000, 'path' => $p['path'], 'domain' => $p['domain'],
                'secure' => $p['secure'], 'httponly' => $p['httponly'], 'samesite' => $p['samesite'] ?: 'Lax',
            ]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /** Mensaje de un solo uso para mostrar tras una redirección. */
    public static function flash(string $key, ?string $value = null): ?string
    {
        if ($value !== null) {
            $_SESSION['_flash'][$key] = $value;
            return null;
        }
        $v = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $v;
    }
}
