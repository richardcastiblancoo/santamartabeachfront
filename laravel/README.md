# Santamartabeachfront en Laravel (rama `modo-de-prueba`)

Reescritura del sitio PHP sin framework (carpeta raíz del repositorio) a **Laravel 13**,
para alojarlo en Hostinger (plan Premium, compartido).

**Regla principal: el diseño no cambia.** Las vistas Blade copian el HTML, las clases de Tailwind,
el CSS compilado, el JavaScript, las imágenes y los textos tal cual están en el sitio actual.
Solo cambia el código del servidor.

## Fases

| # | Fase | Estado |
|---|------|--------|
| 1 | Base: Laravel instalado, conexión a la misma base de datos, modelos Eloquent | ✅ |
| 2 | Login, registro, recuperar contraseña, Clerk (Google/Apple), Turnstile | Pendiente |
| 3 | Páginas públicas, apartamento, reservar y correos de reserva | Pendiente |
| 4 | Panel del huésped (reservas, PQR, reseñas, sugerencias, perfil) | Pendiente |
| 5 | Panel de administración | Pendiente |
| 6 | Despliegue en Hostinger (mover archivos estáticos a `public/`, `.htaccess`, cron) | Pendiente |

## Probar en local

Requisitos: PHP 8.3 o superior (el de XAMPP sirve) y MySQL de XAMPP encendido.

```
cd laravel
php artisan serve
```

Abre http://127.0.0.1:8000

- El archivo `.env` se creó a partir del `.env` del sitio actual (misma base de datos, SMTP, Clerk y Turnstile).
  No se sube al repositorio; `.env.example` tiene la lista de variables.
- `public/css`, `public/js`, `public/assets` y `public/public` son **enlaces locales** (junctions de Windows)
  a las carpetas del sitio actual, para que las URLs (`/css/...`, `/public/img/...`) sean idénticas.
  Están en `.gitignore`. En la fase 6 se mueven de verdad a `public/`.
  Si clonas el repositorio en otra PC, créalos así (PowerShell, dentro de `laravel/public`):
  `foreach ($d in 'css','js','assets','public') { New-Item -ItemType Junction -Path $d -Target "..\..\$d" }`

## Base de datos

Laravel usa **las mismas tablas** que el sitio actual. La migración
`database/migrations/2026_01_01_000000_esquema_inicial.php` ejecuta `database/schema.sql`
con `CREATE TABLE IF NOT EXISTS`: en una base con datos reales no borra ni cambia nada.
La única tabla nueva es `migrations` (la usa Laravel para saber qué migraciones ya corrió).

Sesiones y caché se guardan en archivos (`storage/`), no en la base de datos, y los correos se envían
directamente (`QUEUE_CONNECTION=sync`), porque el plan compartido no permite procesos permanentes.

Las dependencias están fijadas para PHP 8.3 (`config.platform.php` en `composer.json`),
así funcionan con cualquier versión de PHP 8.3+ que elijas en hPanel.

## Modelos

| Modelo | Tabla |
|--------|-------|
| `Usuario` (también es el usuario de `Auth`) | `usuarios` |
| `Apartamento` | `apartamentos` |
| `GaleriaApartamento` | `galeria_apartamentos` |
| `Reserva` | `reservas` |
| `Resena` | `resenas` |
| `Pqr` / `RespuestaPqr` | `pqr` / `respuestas_pqr` |
| `Sugerencia` | `sugerencias` |

Las contraseñas existentes (hechas con `password_hash`) funcionan con `Hash::check` de Laravel sin cambios.
