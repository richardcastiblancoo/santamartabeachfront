# Santamartabeachfront

Web de reservas de apartamentos frente al mar en Santa Marta: página pública, reserva en línea,
panel del huésped y panel de administración.

**Tecnología:** PHP 8.2+ (sin framework), MySQL/MariaDB, Apache con `.htaccess`, Tailwind CSS compilado,
JavaScript sin dependencias de compilación, PHPMailer (incluido en `vendor/`), Clerk (Google/Apple) y Cloudflare Turnstile.

## Instalación

1. Copia el proyecto en la carpeta pública de Apache (con `mod_rewrite` y `AllowOverride All`).
2. Crea el archivo de configuración y complétalo:
   ```
   cp .env.example .env
   ```
   En producción pon `APP_URL=https://tu-dominio.com` y `APP_DEBUG=false`; los enlaces de los correos se construyen con `APP_URL`.
3. Crea la base de datos vacía (por ejemplo `santamarta_db`) y sus tablas:
   ```
   php database/migrate.php
   ```
4. Crea el primer administrador (la contraseña se pide por consola):
   ```
   php database/migrate.php --admin usuario correo@dominio.com
   ```
5. Da permisos de escritura a `storage/` y a `assets/` (subidas de imágenes, videos y PDF).

## Estructura

```
app/                  Código interno (no accesible desde el navegador)
  bootstrap.php       Punto de arranque: lo carga cada página como primera línea
  helpers.php         e(), js(), csrf_field(), flash_alert(), db(), pdo()
  Core/               Env, Http, Session, Csrf, Auth, Database, Upload, RateLimiter
  Models/             Usuario, Reserva, Apartamento (consultas a la base de datos)
  Services/           Mailer, Turnstile, correos de reservas
  Config/             Configuración de Clerk
  Lang/               Traducciones (i18n.php) y textos legales por idioma
  Views/              Partes de página compartidas (partials, admin, auth, reserva)
auth/                 Login, registro, verificación y recuperación de contraseña
php/
  dashboard-admin/    Panel de administración (solo rol Admin)
  dashboard-huesped/  Panel del huésped (requiere sesión)
  reserva-apartamento/ Ficha del apartamento, reserva y confirmación
  politica-terminos/  Política de privacidad y términos
js/                   Scripts compartidos; js/pages/ = el JavaScript de cada página; js/core/ = acciones y datos
css/                  Estilos (css/*.min.css se genera desde build/)
assets/, public/      Imágenes, videos y PDF (en estas carpetas nunca se ejecuta PHP)
storage/              Datos privados: documentos de reservas, caché, límites de intentos
database/             schema.sql y migrate.php
build/                Configuración de Tailwind (solo para compilar el CSS)
vendor/               PHPMailer
```

Las direcciones públicas de las páginas no cambiaron, así que los enlaces de correos, Google y favoritos siguen funcionando.
Una página nueva empieza con `require_once __DIR__ . '/../../app/bootstrap.php';` (ajustando la ruta) y, si es privada,
`App\Core\Auth::requireLogin();` o `App\Core\Auth::requireAdmin();`.

## Variables de `.env`

| Variable | Para qué |
|---|---|
| `APP_URL`, `APP_DEBUG` | Dirección pública del sitio; mostrar errores solo en desarrollo |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | Conexión a la base de datos (usa un usuario propio, no `root`) |
| `SMTP_*`, `MAIL_*` | Envío de correos (verificación, recuperación, reservas) |
| `CLERK_PUBLISHABLE_KEY`, `CLERK_SECRET_KEY` | Inicio de sesión con Google y Apple |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | Anti-bots en el login (sin la clave secreta la verificación se omite) |
| `CONTACT_WHATSAPP` | Número de contacto que aparece en los correos |

`.env` nunca se sube al repositorio.

## CSS (Tailwind)

El CSS ya compilado está en `css/*-tailwind.min.css`. Si cambias clases de Tailwind en una página, recompílalo:

```
cd build
npm install
npm run build:css:all
```

Cada página tiene su configuración en `build/tailwind.<página>.config.js`.

## JavaScript

La política de seguridad (CSP) no permite JavaScript dentro del HTML: ni bloques `<script>` en línea ni
atributos `onclick="..."`. Así un HTML inyectado no puede ejecutar código. En su lugar:

- **Eventos:** `data-action="funcion"` y, si hace falta, `data-args='[1, "texto", "$el", "$event"]'` (JSON).
  `data-on="change"` elige el evento (por defecto `click`). Lo procesa `js/core/actions.js`, que se carga
  solo en todas las páginas. Las funciones son las globales de los scripts de la página.
  Tokens: `$el` (el elemento), `$event`, `$checked`, `$value`. Acciones genéricas: `removeParent`,
  `reload`, `print`, `historyBack`, `showFileName`.
- **Datos de PHP:** `<?= page_data('__MIS_DATOS__', $array) ?>` deja `window.__MIS_DATOS__` listo para los
  scripts que vienen después (viaja como JSON, que el navegador no ejecuta).
- **Código de la página:** en `js/pages/<pagina>.js`, enlazado con `<script src>` en el mismo sitio.

## Seguridad

- Todo pasa por `app/bootstrap.php`: sesión segura, protección CSRF automática (formularios y `fetch`),
  cabeceras de seguridad y Content-Security-Policy.
- Consultas a la base de datos siempre preparadas (PDO / mysqli con parámetros).
- Archivos subidos validados por su tipo real y guardados con nombre aleatorio; en las carpetas de subida no se ejecuta PHP.
- Los documentos de identidad de las reservas se guardan en `storage/documentos` (fuera del alcance web)
  y solo el administrador los ve a través de `php/dashboard-admin/ver_documento.php`.
- Límite de intentos en login, registro, recuperación de contraseña, reservas y formularios del huésped.
- `app/`, `storage/`, `database/`, `build/` y `vendor/` no son accesibles desde el navegador.
