<?php
declare(strict_types=1);

namespace App\Core;

/** Autenticación y control de acceso por rol. */
final class Auth
{
    public const ROLE_ADMIN = 'Admin';

    public static function check(): bool
    {
        return isset($_SESSION['id'], $_SESSION['usuario']) && (int) $_SESSION['id'] > 0;
    }

    public static function id(): ?int
    {
        return self::check() ? (int) $_SESSION['id'] : null;
    }

    public static function isAdmin(): bool
    {
        return self::check() && strcasecmp((string) ($_SESSION['rol'] ?? ''), self::ROLE_ADMIN) === 0;
    }

    /** Exige sesión iniciada; si no, redirige al login (o 401 en peticiones fetch). */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            if (Http::wantsJson() || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
                Http::abort(401, 'Debes iniciar sesión');
            }
            Http::redirect('/auth/login.php');
        }
    }

    /** Exige sesión de administrador. */
    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            Http::abort(403, 'No tienes permiso para hacer esto');
        }
    }

    /**
     * Inicia la sesión PHP de un usuario ya verificado (contraseña, Google o Clerk).
     * Regenera el ID de sesión para evitar fijación de sesión.
     */
    public static function login(array $user): void
    {
        Session::regenerate();
        $_SESSION['id'] = (int) $user['id'];
        $_SESSION['usuario'] = (string) $user['usuario'];
        $_SESSION['nombre'] = (string) ($user['nombre'] ?? '');
        $_SESSION['apellido'] = (string) ($user['apellido'] ?? '');
        $_SESSION['email'] = (string) ($user['email'] ?? '');
        $_SESSION['imagen'] = $user['imagen'] ?? null;
        $_SESSION['rol'] = (string) ($user['rol'] ?? '');
        $_SESSION['tema'] = $user['tema'] ?? '#13a4ec';
    }

    public static function homeFor(?string $rol): string
    {
        return strcasecmp((string) $rol, self::ROLE_ADMIN) === 0
            ? '/php/dashboard-admin/dashboard.php'
            : '/php/dashboard-huesped/huesped.php';
    }

    public static function logout(): void
    {
        Session::destroy();
    }
}
