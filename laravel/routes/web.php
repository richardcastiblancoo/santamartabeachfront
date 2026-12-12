<?php

use App\Http\Controllers\Auth\ClerkController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RecuperarController;
use App\Http\Controllers\Auth\RegistroController;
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
