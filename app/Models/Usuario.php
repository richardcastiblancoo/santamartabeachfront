<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Acceso a la tabla usuarios. Todo con consultas preparadas (PDO).
 * Las columnas públicas NUNCA incluyen password, token ni reset_token_hash.
 */
final class Usuario
{
    public const ROLES = ['Admin', 'Huésped'];

    /** Columnas seguras para mostrar o enviar al navegador. */
    public const PUBLIC_COLUMNS = 'id, nombre, apellido, usuario, email, imagen, rol, is_verified, reg_date';

    public static function find(int $id): ?array
    {
        $st = pdo()->prepare('SELECT * FROM usuarios WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Busca por nombre de usuario o por correo (para el login). */
    public static function findByLogin(string $login): ?array
    {
        $st = pdo()->prepare('SELECT * FROM usuarios WHERE usuario = ? OR email = ? ORDER BY usuario = ? DESC LIMIT 1');
        $st->execute([$login, $login, $login]);
        return $st->fetch() ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $st = pdo()->prepare('SELECT * FROM usuarios WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        return $st->fetch() ?: null;
    }

    public static function existsUsuarioOrEmail(string $usuario, string $email, int $exceptId = 0): bool
    {
        $st = pdo()->prepare('SELECT 1 FROM usuarios WHERE (usuario = ? OR email = ?) AND id <> ? LIMIT 1');
        $st->execute([$usuario, $email, $exceptId]);
        return (bool) $st->fetchColumn();
    }

    /** @return array{0:string,1:array} condición WHERE y parámetros para el listado del panel. */
    private static function listWhere(string $search, string $role): array
    {
        $where = ['1=1'];
        $params = [];
        if ($role === 'guest') {
            $where[] = "rol IN ('Huésped', 'Huesped', 'guest')";
        } elseif ($role === 'admin') {
            $where[] = "rol IN ('Admin', 'admin')";
        }
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . addcslashes(mb_substr($search, 0, 100), '%_\\') . '%';
            $where[] = '(nombre LIKE ? OR apellido LIKE ? OR usuario LIKE ? OR email LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        return [implode(' AND ', $where), $params];
    }

    public static function search(string $search, string $role, int $limit, int $offset = 0): array
    {
        [$where, $params] = self::listWhere($search, $role);
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $st = pdo()->prepare('SELECT ' . self::PUBLIC_COLUMNS . " FROM usuarios WHERE $where ORDER BY reg_date DESC LIMIT $limit OFFSET $offset");
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function countSearch(string $search, string $role): int
    {
        [$where, $params] = self::listWhere($search, $role);
        $st = pdo()->prepare("SELECT COUNT(*) FROM usuarios WHERE $where");
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    /** Ruta del archivo de foto de un usuario dentro de assets/img/usuarios, o null. */
    public static function photoFile(?string $imagen): ?string
    {
        if (!$imagen) {
            return null;
        }
        return basename($imagen);
    }

    /** Borra un usuario y todo lo que depende de él, en una transacción. */
    public static function deleteCascade(int $id): void
    {
        $pdo = pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM respuestas_pqr WHERE admin_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM respuestas_pqr WHERE pqr_id IN (SELECT id FROM pqr WHERE usuario_id = ?)')->execute([$id]);
            $pdo->prepare('DELETE FROM pqr WHERE usuario_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM reservas WHERE usuario_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM resenas WHERE usuario_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$id]);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function updatePassword(int $id, string $plain): void
    {
        $st = pdo()->prepare('UPDATE usuarios SET password = ?, reset_token_hash = NULL, reset_token_expires_at = NULL WHERE id = ?');
        $st->execute([password_hash($plain, PASSWORD_DEFAULT), $id]);
    }

    /** Normaliza el rol a uno de los valores válidos. */
    public static function normalizeRole(?string $rol): string
    {
        return strcasecmp((string) $rol, 'Admin') === 0 ? 'Admin' : 'Huésped';
    }

    /** Valida los datos básicos de un usuario. Devuelve el mensaje de error o null. */
    public static function validate(array $d, bool $passwordRequired): ?string
    {
        foreach (['nombre' => 50, 'apellido' => 50, 'usuario' => 50, 'email' => 50] as $campo => $max) {
            $v = trim((string) ($d[$campo] ?? ''));
            if ($v === '') {
                return 'Por favor, completa todos los campos obligatorios.';
            }
            if (mb_strlen($v) > $max) {
                return "El campo $campo es demasiado largo (máximo $max caracteres).";
            }
        }
        if (!preg_match('/^[\p{L}0-9._-]{3,50}$/u', (string) $d['usuario'])) {
            return 'El usuario solo puede tener letras, números, punto, guion y guion bajo (mínimo 3).';
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            return 'El correo electrónico no es válido.';
        }
        $pass = (string) ($d['password'] ?? '');
        if ($passwordRequired || $pass !== '') {
            if ($err = self::passwordError($pass)) {
                return $err;
            }
        }
        return null;
    }

    public static function passwordError(string $pass): ?string
    {
        if (strlen($pass) < 8) {
            return 'La contraseña debe tener al menos 8 caracteres.';
        }
        if (strlen($pass) > 128) {
            return 'La contraseña es demasiado larga.';
        }
        if (!preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) {
            return 'La contraseña debe tener al menos una letra y un número.';
        }
        return null;
    }
}
