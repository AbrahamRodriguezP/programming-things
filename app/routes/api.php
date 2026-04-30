<?php

/**
 * Archivo de definición de rutas de la API.
 * Aquí se registran todos los endpoints agrupados por recurso.
 */

use App\Controllers\HolaMundoController;
use App\Controllers\AuthController;
use App\Middlewares\AuthMiddleware;

// ──────────────────────────────────────────────
// Instanciar controladores
// ──────────────────────────────────────────────
$holaMundoController = new HolaMundoController();
$authController      = new AuthController();

// ──────────────────────────────────────────────
// Rutas de la API
// ──────────────────────────────────────────────
Flight::group('/api', function () use ($holaMundoController, $authController) {

    // ── Rutas públicas (sin autenticación) ──────

    // Auth
    Flight::route('POST /auth/login', [$authController, 'login']);
    Flight::route('POST /auth/login/egresado', [$authController, 'loginEgresado']);

    // Hola Mundo (ejemplo)
    Flight::route('GET /hola', [$holaMundoController, 'index']);
    Flight::route('GET /hola/@nombre', [$holaMundoController, 'saludar']);

    // ── Rutas protegidas (requieren JWT) ────────
    // Ejemplo: descomentar cuando tengas endpoints protegidos
    // Flight::group('', function () {
    //     Flight::route('GET /perfil', [$perfilController, 'miPerfil']);
    // }, [AuthMiddleware::class, 'verificar']);

});
