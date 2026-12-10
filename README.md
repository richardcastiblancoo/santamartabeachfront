# Santamartabeachfront

Web de reservas de apartamentos frente al mar en Santa Marta: página pública, reserva en línea,
panel del huésped y panel de administración.

**Tecnología:** PHP 8.2+ (sin framework), MySQL/MariaDB, Apache con `.htaccess`, Tailwind CSS compilado,
JavaScript sin dependencias de compilación, PHPMailer (incluido en `vendor/`), Clerk (Google/Apple) y Cloudflare Turnstile.

## Instalación

1. Copia el proyecto en la carpeta pública de Apache (con `mod_rewrite` y `AllowOverride All`).
2. Crea en la raíz del proyecto un archivo `.env` con las variables de la tabla [Variables de `.env`](#variables-de-env).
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

## Arquitectura

PHP sin framework con una arquitectura en capas sencilla: cada página pública es un archivo `.php` que
arranca con `app/bootstrap.php` y usa las clases de `app/` para seguridad, datos y servicios.

```mermaid
flowchart TD
    N[Navegador] -->|HTTPS| A[Apache + .htaccess]
    A -->|bloquea app/, storage/, database/, build/, vendor/| X[403]
    A -->|/apartamento/slug y rutas amigables| P[Páginas PHP<br/>index.php, auth/, php/]
    P --> B[app/bootstrap.php<br/>.env · autoload · cabeceras · CSP · sesión · CSRF]
    B --> C[app/Core<br/>Auth · Session · Csrf · Upload · RateLimiter · Http]
    P --> M[app/Models<br/>Usuario · Reserva · Apartamento]
    M --> D[(MySQL / MariaDB<br/>PDO con consultas preparadas)]
    P --> S[app/Services<br/>Mailer · Turnstile · correos de reservas]
    S --> E[SMTP · PHPMailer]
    S --> T[Cloudflare Turnstile]
    P --> V[app/Views + app/Lang<br/>partes compartidas e i18n]
    P --> J[js/ + css/<br/>JS sin inline · Tailwind compilado]
    J --> K[Clerk: Google / Apple]
    P --> F[storage/<br/>documentos privados · caché · rate limit]
```

### Flujo de una petición

1. Apache aplica `.htaccess`: bloquea carpetas internas, impide ejecutar scripts en `assets/`, `public/` y `uploads/`,
   reescribe `/apartamento/<slug>` y redirige las URLs antiguas de idioma (`/lang/en/` → `/?lang=en`).
2. La página carga `app/bootstrap.php`: lee `.env`, registra el autoloader `App\` → `app/`, envía cabeceras de
   seguridad y CSP, inicia la sesión segura y valida el token CSRF en todo `POST/PUT/PATCH/DELETE`.
3. Si la página es privada llama a `Auth::requireLogin()` (huésped) o `Auth::requireAdmin()` (rol `Admin`).
4. Los datos se leen y escriben con los modelos de `app/Models` (PDO, siempre con parámetros).
5. La vista se arma con partes de `app/Views` y textos de `app/Lang`; los datos para JavaScript viajan con `page_data()`.
6. Los endpoints terminados en `_be.php` reciben formularios / `fetch` y devuelven JSON o redirigen.

### Módulos

| Módulo | Archivos principales | Qué hace |
|---|---|---|
| Sitio público | `index.php`, `php/bienvenidosantamarta.php`, `php/gastronomia.php` | Portada, galería, gastronomía, testimonios, idiomas |
| Reservas | `php/reserva-apartamento/` | Ficha del apartamento, calendario por noche, reserva, subida de documento, confirmación |
| Autenticación | `auth/`, `app/Core/Auth.php`, `js/clerk-auth.js` | Registro, login, verificación de correo, recuperación, Google/Apple con Clerk, Turnstile |
| Panel del huésped | `php/dashboard-huesped/` | Mis reservas, perfil, PQR, reseñas, sugerencias, exportar reservas |
| Panel de administración | `php/dashboard-admin/` | Dashboard, reservas, apartamentos y galería, usuarios, PQR, sugerencias, configuración |
| Correo | `app/Services/Mailer.php`, `reserva_mailer.php` | Correos de verificación, recuperación y estado de reservas |

### Base de datos (`database/schema.sql`)

| Tabla | Contenido |
|---|---|
| `usuarios` | Cuentas (rol `Admin` o huésped), datos de perfil, verificación de correo |
| `apartamentos` | Apartamentos: título, slug, precio, ubicación, habitaciones, baños, capacidad, servicios, medios |
| `galeria_apartamentos` | Imágenes y videos de cada apartamento, con orden |
| `reservas` | Reservas: fechas, huéspedes, estado, documento de identidad |
| `resenas` | Reseñas de huéspedes |
| `pqr` / `respuestas_pqr` | Peticiones, quejas y reclamos con sus respuestas |
| `sugerencias` | Sugerencias de los huéspedes |

### Idiomas

Español (por defecto), inglés, francés, italiano y portugués: `app/Lang/i18n.php` (PHP), `js/i18n.js` y
`js/reserva-i18n.js` (JavaScript), y textos legales en `app/Lang/politica/<idioma>.php`. Se elige con `?lang=xx`.

## Diseño: colores y tipografía

La identidad del sitio es **negro y dorado**. Los colores están definidos en `build/tailwind.*.config.js`.

### Paleta principal (sitio público, reservas, huésped, auth)

| Muestra | Nombre Tailwind | Hex | Uso |
|---|---|---|---|
| ![](https://placehold.co/16x16/d4af37/d4af37.png) | `primary` / `gold-400` | `#d4af37` | Dorado de marca: botones, enlaces, acentos, scrollbar |
| ![](https://placehold.co/16x16/e6c766/e6c766.png) | `primary-hover` / `gold-300` | `#e6c766` | Hover del dorado |
| ![](https://placehold.co/16x16/0a0a0a/0a0a0a.png) | `background-dark` | `#0a0a0a` | Fondo oscuro principal |
| ![](https://placehold.co/16x16/f8f6f1/f8f6f1.png) | `background-light` | `#f8f6f1` | Fondo claro (marfil) |
| ![](https://placehold.co/16x16/131313/131313.png) | `surface` / `card` | `#131313` | Tarjetas y paneles |
| ![](https://placehold.co/16x16/1b1a17/1b1a17.png) | `surface-2` | `#1b1a17` | Superficies secundarias |
| ![](https://placehold.co/16x16/2d2920/2d2920.png) | `line` | `#2d2920` | Bordes y separadores |
| ![](https://placehold.co/16x16/a9a191/a9a191.png) | `muted` | `#a9a191` | Texto secundario cálido |

Escala dorada completa (`gold-50` … `gold-900`):

| 50 | 100 | 200 | 300 | 400 | 500 | 600 | 700 | 800 | 900 |
|---|---|---|---|---|---|---|---|---|---|
| `#fbf7ec` | `#f6edd3` | `#ecdba6` | `#e6c766` | `#d4af37` | `#b8952c` | `#8a6d24` | `#6b5419` | `#4f3e13` | `#33280c` |

### Variantes por sección

| Sección | Diferencias |
|---|---|
| Panel de administración | Tema oscuro: fondo `#0b0b0b`, tarjetas `#131313`, texto `#f5f5f5`, texto secundario `#a3a3a3` |
| Gastronomía | `primary` es negro `#000000` y el dorado pasa a `accent` (`#d4af37`) |
| Recuperar / restablecer contraseña | Paleta azul: `primary` `#13a4ec`, fondos `#f6f7f8` / `#101c22` |
| Correos electrónicos | Cabecera azul petróleo `#0a2f42`, acento `#13a4ec`, fondo `#f4f7f9` (estilos en línea) |

Modo oscuro con `darkMode: "class"`. Selección de texto en dorado translúcido (`rgba(212,175,55,.35)`).

### Tipografía

| Fuente | Uso | Origen |
|---|---|---|
| **Plus Jakarta Sans** | Texto general (`font-display`) | `assets/fonts/plus-jakarta-sans-latin.woff2` |
| **Playfair Display** | Títulos (`font-serif`, `h1.hero-title`, `h2` grandes) | `assets/fonts/playfair-display-latin.woff2` |
| Cormorant Garamond | Títulos decorativos en algunas páginas (auth, galería, apartamento) | Google Fonts |
| Material Symbols Outlined | Iconos | Google Fonts |

Bordes redondeados: `rounded` 0.25rem, `lg` 0.5rem, `xl` 0.75rem, `2xl` 1rem.
Plugins de Tailwind: `@tailwindcss/forms` y `@tailwindcss/container-queries` (Tailwind 3.4.17).

## Estructura

```
index.php             Portada pública (también recibe las rutas amigables)
.htaccess             Reescrituras, bloqueo de carpetas internas, caché y compresión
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
- Consultas a la base de datos siempre preparadas (PDO con parámetros).
- Archivos subidos validados por su tipo real y guardados con nombre aleatorio; en las carpetas de subida no se ejecuta PHP.
- Los documentos de identidad de las reservas se guardan en `storage/documentos` (fuera del alcance web)
  y solo el administrador los ve a través de `php/dashboard-admin/ver_documento.php`.
- Límite de intentos en login, registro, recuperación de contraseña, reservas y formularios del huésped.
- `app/`, `storage/`, `database/`, `build/` y `vendor/` no son accesibles desde el navegador.
