<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ApartamentoController;
use App\Http\Controllers\Auth\ClerkController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RecuperarController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\HuespedController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\PaginasController;
use App\Http\Controllers\ReservaController;
use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\InyectarCsrf;
use App\Http\Middleware\RequiereAdmin;
use App\Http\Middleware\RequiereSesion;
use Illuminate\Support\Facades\Route;

/*
 * Las URLs son las mismas del sitio anterior (con .php) para que los enlaces,
 * los formularios, el JavaScript y Google sigan funcionando sin cambios.
 */

// ---------- Acceso: login, registro, recuperar contraseña, Google/Apple ----------
Route::prefix('auth')->group(function () {
    Route::get('login.php', [LoginController::class, 'form']);
    Route::post('login_usuario_be.php', [LoginController::class, 'login']);
    Route::get('cerrar_sesion.php', [LoginController::class, 'logout']);

    Route::get('registro.php', [RegistroController::class, 'form']);
    Route::post('registro_usuario_be.php', [RegistroController::class, 'registrar']);
    Route::get('verificar_email.php', [RegistroController::class, 'verificar']);

    Route::get('recuperar_password.php', [RecuperarController::class, 'form']);
    Route::post('enviar_link_recuperacion.php', [RecuperarController::class, 'enviarEnlace']);
    Route::get('restablecer_password.php', [RecuperarController::class, 'formRestablecer']);
    Route::post('update_password.php', [RecuperarController::class, 'actualizar']);

    Route::get('clerk_sso.php', [ClerkController::class, 'sso']);
    Route::post('clerk_login_be.php', [ClerkController::class, 'login']);
});

// ---------- Páginas públicas ----------
Route::get('/', [InicioController::class, 'index']);
Route::get('index.php', [InicioController::class, 'index']);

// Idiomas: ya no hay un index por idioma. Las URLs antiguas redirigen (301) al index único con ?lang=xx
foreach (['en' => 'en', 'fr' => 'fr', 'fran' => 'fr', 'it' => 'it', 'ita' => 'it', 'pt' => 'pt', 'port' => 'pt'] as $carpeta => $idioma) {
    Route::permanentRedirect("lang/$carpeta", "/?lang=$idioma");
    Route::permanentRedirect("lang/$carpeta/index.php", "/?lang=$idioma");
}
Route::get('lang/i18n.php', [PaginasController::class, 'traducciones']);

Route::prefix('php')->group(function () {
    Route::get('gastronomia.php', [PaginasController::class, 'gastronomia']);
    Route::get('bienvenidosantamarta.php', [PaginasController::class, 'galeria']);
    Route::get('gracias.php', [PaginasController::class, 'gracias']);
    Route::get('politica-terminos/politica-privacidad.php', [PaginasController::class, 'politica']);
    // Imagen SVG independiente: sin cabeceras de página (tiene su propia CSP)
    Route::get('avatar.php', [PaginasController::class, 'avatar'])
        ->withoutMiddleware([InyectarCsrf::class, CabecerasSeguridad::class]);
});

// ---------- Apartamento y reservas ----------
// URL amigable: /apartamento/apartamento-beachfront-santa-marta
Route::get('apartamento/{slug}', [ApartamentoController::class, 'show'])->where('slug', '[a-zA-Z0-9-]+');

Route::prefix('php/reserva-apartamento')->group(function () {
    Route::get('apartamento.php', [ApartamentoController::class, 'show']);
    Route::get('reservar.php', [ReservaController::class, 'form']);
    Route::post('procesar_reserva.php', [ReservaController::class, 'procesar']);
    Route::get('reserva_exitosa.php', [ReservaController::class, 'exitosa']);
});

// ---------- Panel del huésped (exige sesión iniciada) ----------
Route::prefix('php/dashboard-huesped')->middleware(RequiereSesion::class)->group(function () {
    Route::get('huesped.php', [HuespedController::class, 'panel']);
    Route::get('vista_reserva_express.php', [HuespedController::class, 'reservaExpress']);
    Route::get('check_notifications_huesped.php', [HuespedController::class, 'notificaciones']);
    Route::get('obtener_detalle_pqr.php', [HuespedController::class, 'detallePqr']);
    Route::get('exportar_mis_reservas.php', [HuespedController::class, 'exportar']);
    Route::post('guardar_pqr_be.php', [HuespedController::class, 'guardarPqr']);
    Route::post('guardar_sugerencia.php', [HuespedController::class, 'guardarSugerencia']);
    Route::post('guardar_resena_be.php', [HuespedController::class, 'guardarResena']);
    Route::post('actualizar_perfil_be.php', [HuespedController::class, 'actualizarPerfil']);
    // Como antes: abrir por GET los formularios de PQR y sugerencias vuelve al panel
    Route::get('guardar_pqr_be.php', fn () => redirect('/php/dashboard-huesped/huesped.php'));
    Route::get('guardar_sugerencia.php', fn () => redirect('/php/dashboard-huesped/huesped.php'));
});

// ---------- Panel de administración (exige sesión de administrador) ----------
Route::prefix('php/dashboard-admin')->middleware(RequiereAdmin::class)->controller(AdminController::class)->group(function () {
    // Páginas
    Route::get('dashboard.php', 'dashboard');
    Route::get('apartamentos.php', 'apartamentos');
    Route::get('reservas.php', 'reservas');
    Route::get('usuarios.php', 'usuarios');
    Route::get('pqr.php', 'pqr');
    Route::get('sugerencia.php', 'sugerencias');
    Route::get('configuracion.php', 'configuracion');
    // Consultas del JavaScript
    Route::get('check_notifications.php', 'notificaciones');
    Route::get('obtener_respuestas_pqr.php', 'respuestasPqr');
    Route::get('get_apartamento.php', 'obtenerApartamento');
    Route::get('obtener_galeria_be.php', 'obtenerGaleria');
    Route::post('buscar_usuarios_be.php', 'buscarUsuarios');
    // Documento de identidad: tiene su propia CSP, más estricta, y no es una página
    Route::get('ver_documento.php', 'verDocumento')->withoutMiddleware(InyectarCsrf::class);
    // Acciones (como antes, abrir por GET estas tres responde igual que el sitio anterior)
    Route::match(['GET', 'POST'], 'actualizar_estado_reserva.php', 'estadoReserva');
    Route::match(['GET', 'POST'], 'responder_pqr_be.php', 'responderPqr');
    Route::match(['GET', 'POST'], 'actualizar_perfil_be.php', 'actualizarPerfil');
    Route::match(['GET', 'POST'], 'actualizar_orden_galeria_be.php', 'ordenGaleria');
    Route::post('guardar_apartamento_be.php', 'guardarApartamento');
    Route::post('eliminar_apartamento_be.php', 'eliminarApartamento');
    Route::post('eliminar_multimedia_be.php', 'eliminarMultimedia');
    Route::post('guardar_usuario_be.php', 'guardarUsuario');
    Route::post('editar_usuario_be.php', 'editarUsuario');
    Route::post('eliminar_usuario_be.php', 'eliminarUsuario');
});

// Como en el sitio anterior, cualquier dirección que no existe muestra la página principal
Route::fallback([InicioController::class, 'index']);
