# Santamartabeachfront en Laravel (rama `modo-de-prueba`)

Reescritura del sitio PHP sin framework a **Laravel 13**. El sitio anterior se quitó del repositorio
(sigue en el historial de git, antes del commit "Quitar el sitio anterior"). La web es solo este proyecto,
para alojarlo en Hostinger (plan Premium, compartido).

**Regla principal: el diseño no cambia.** Las vistas Blade copian el HTML, las clases de Tailwind,
el CSS compilado, el JavaScript, las imágenes y los textos tal cual estaban en el sitio anterior.
Solo cambia el código del servidor.

## Fases

| # | Fase | Estado |
|---|------|--------|
| 1 | Base: Laravel instalado, conexión a la misma base de datos, modelos Eloquent | ✅ |
| 2 | Login, registro, recuperar contraseña, Clerk (Google/Apple), Turnstile | ✅ |
| 3 | Páginas públicas, apartamento, reservar y correos de reserva | ✅ |
| 4 | Panel del huésped (reservas, PQR, reseñas, sugerencias, perfil) | ✅ |
| 5 | Panel de administración | ✅ |
| — | Quitar el sitio anterior; archivos estáticos movidos a `public/` | ✅ |
| 6 | Despliegue en Hostinger (`.htaccess`, `.env` de producción, cron) | Pendiente |

## Probar en local

Requisitos: PHP 8.3 o superior (el de XAMPP sirve) y MySQL de XAMPP encendido.

```
cd laravel
php artisan serve
```

Abre http://127.0.0.1:8000

- El archivo `.env` se creó a partir del `.env` del sitio anterior (misma base de datos, SMTP, Clerk y Turnstile).
  No se sube al repositorio; `.env.example` tiene la lista de variables.
- Archivos estáticos en `public/`, con las mismas URLs de antes: `public/css`, `public/js`,
  `public/assets` (imágenes, fuentes, fotos de usuarios y adjuntos de PQR) y `public/public` (logo, videos).
  Las fotos de usuarios (`public/assets/img/usuarios/`) y los adjuntos (`public/assets/archivos/`) no se suben a git.
- Documentos de identidad: `storage/documentos/` (privados, fuera de `public/`, no se suben a git).

## Compilar el CSS de Tailwind

Solo hace falta si cambias clases en las vistas. Necesita Node.js en tu PC (no en Hostinger):

```
cd laravel/build
npm install
npm run build:css:all
```

Genera los archivos `public/css/*-tailwind.min.css` a partir de las vistas de `resources/views/`.

## Cómo se mantiene el diseño idéntico

- **Mismas URLs** que el sitio anterior, incluido el `.php` (`/auth/login.php`, `/auth/login_usuario_be.php`…),
  definidas en `routes/web.php`. Así el JavaScript, los formularios y los enlaces no cambian.
- **Vistas Blade copiadas del HTML original** (`resources/views/`). Solo cambian las partes de PHP
  (rutas de archivos, includes). Se comprobó comparando el HTML que entrega cada página en los dos sitios:
  sale idéntico byte a byte (salvo el token CSRF, que es aleatorio).
- **Mismas funciones de ayuda** en las vistas (`app/helpers.php`): `flash_alert()`, `page_data()`, `campo_csrf()`,
  y `v()` para la versión de los archivos (`?v=`).
- **Seguridad igual que antes:** `app/Http/Middleware/` pone las mismas cabeceras (CSP incluida), inyecta el token
  CSRF y `js/seguridad.js` en cada página, y acepta el campo `csrf_token` que ya usan los formularios.
  Los errores (CSRF, 405, 413, 429) muestran los mismos mensajes.

## Acceso (fase 2)

| Archivo | Qué hace |
|---------|----------|
| `app/Http/Controllers/Auth/LoginController.php` | Login (límite de 5 intentos por usuario e IP y 20 por IP cada 15 min, Turnstile), cerrar sesión |
| `app/Http/Controllers/Auth/RegistroController.php` | Registro de huéspedes y verificación del correo (enlace de un solo uso) |
| `app/Http/Controllers/Auth/RecuperarController.php` | Enlace de recuperación (vence en 1 hora) y cambio de contraseña |
| `app/Http/Controllers/Auth/ClerkController.php` | Google / Apple con Clerk: verifica el token, vincula o crea la cuenta |
| `app/Support/Sesion.php` | Inicia la sesión con `Auth::login()` y guarda los mismos datos de sesión que antes |
| `app/Services/` | `Clerk`, `Turnstile` y `Correo` (SMTP con el Mail de Laravel) |

Tras iniciar sesión se redirige a `/php/dashboard-huesped/huesped.php` (fase 4) o `/php/dashboard-admin/dashboard.php` (fase 5).

## Páginas públicas y reservas (fase 3)

| Archivo | Qué hace |
|---------|----------|
| `app/Http/Controllers/InicioController.php` | Página principal (5 idiomas) y cualquier dirección que no existe |
| `app/Http/Controllers/ApartamentoController.php` | Ficha del apartamento por `?id=`, `?slug=` o `/apartamento/{slug}` (404 real si no existe) |
| `app/Http/Controllers/ReservaController.php` | Formulario, procesar la reserva (precio calculado en el servidor, sin reservas cruzadas, documentos privados) y confirmación |
| `app/Http/Controllers/PaginasController.php` | Gastronomía, galería, gracias, política (5 idiomas), avatar SVG y traducciones `/lang/i18n.php` |
| `app/Support/vistas.php` | Funciones que usaban las páginas (`h`, `aptImage`, `apt_img`, `flag`, `icon`…) declaradas una sola vez |
| `app/Support/correos_reserva.php` | Los mismos correos de reserva (huésped, administrador con documentos adjuntos, cambio de estado) |
| `app/Support/Subida.php` | Subida segura: tipo real del archivo, lista blanca, nombre aleatorio |
| `app/Lang/` | Textos de los 5 idiomas |

Las vistas (`resources/views/`) son copias de las páginas anteriores: el HTML que llega al navegador es
idéntico (comprobado página por página). Los documentos de identidad se guardan en `storage/documentos/`,
fuera de `public/`.

## Panel del huésped (fase 4)

`app/Http/Controllers/HuespedController.php`, con las mismas URLs de `/php/dashboard-huesped/`:
panel con reservas y PQR, reserva exprés, avisos de respuestas, detalle de una PQR, exportar reservas a CSV,
guardar PQR, sugerencias y reseñas (solo después de una estadía terminada) y actualizar el perfil (con foto).
Todas exigen sesión iniciada (`app/Http/Middleware/RequiereSesion.php`). Las vistas están en `resources/views/huesped/`.

## Panel de administración (fase 5)

`app/Http/Controllers/AdminController.php`, con las mismas URLs de `/php/dashboard-admin/`: dashboard, apartamentos
(crear, editar, galería, orden, borrar), reservas (cambio de estado con correo al huésped), usuarios (crear, editar,
borrar, búsqueda en vivo), PQR (responder con adjunto), sugerencias, configuración del perfil y documentos de identidad
(`ver_documento.php`, servidos desde `storage/documentos` solo a administradores). Todo exige sesión de administrador
(`app/Http/Middleware/RequiereAdmin.php`). Las vistas y las piezas compartidas (cabecera, menú, fila de usuario)
están en `resources/views/admin/`.

Nota: Laravel quita los espacios al inicio de cada vista; por eso `@include(admin.head)` lleva 4 espacios más de sangría,
para que el HTML salga idéntico.

## Base de datos

Laravel usa **las mismas tablas** que el sitio anterior. La migración
`database/migrations/2026_01_01_000000_esquema_inicial.php` ejecuta `database/schema.sql`
con `CREATE TABLE IF NOT EXISTS`: en una base con datos reales no borra ni cambia nada.
La única tabla nueva es `migrations` (la usa Laravel para saber qué migraciones ya corrió).

En producción (HTTPS) pon `SESSION_SECURE_COOKIE=true` en el `.env`.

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
