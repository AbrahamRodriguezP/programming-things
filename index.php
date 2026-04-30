<?php

/**
 * ╔══════════════════════════════════════════════╗
 * ║         PUNTO DE ENTRADA PRINCIPAL           ║
 * ║         Backend API - PHP Flight             ║
 * ╚══════════════════════════════════════════════╝
 *
 * Este archivo es el front controller de la aplicación.
 * Todas las peticiones HTTP pasan por aquí gracias al .htaccess.
 */

// ──────────────────────────────────────────────
// 1. Autoload de Composer (carga las dependencias + PSR-4)
// ──────────────────────────────────────────────
require_once __DIR__ . '/vendor/autoload.php';

use App\Config\Config;

// ──────────────────────────────────────────────
// 2. Configuración global de Flight
// ──────────────────────────────────────────────
Flight::set('flight.log_errors', Config::DEBUG);

// Headers CORS (para desarrollo)
Flight::before('start', function () {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Content-Type: application/json; charset=UTF-8');

    // Manejar preflight requests
    if (Flight::request()->method === 'OPTIONS') {
        Flight::halt(200);
    }
});

// ──────────────────────────────────────────────
// 3. Manejo global de errores
// ──────────────────────────────────────────────
Flight::map('error', function (\Throwable $ex) {
    Flight::json([
        'success' => false,
        'message' => 'Error interno del servidor',
        'error'   => Config::DEBUG ? $ex->getMessage() : null,
    ], 500);
});

Flight::map('notFound', function () {
    Flight::json([
        'success' => false,
        'message' => 'Ruta no encontrada',
    ], 404);
});

// ──────────────────────────────────────────────
// 4. Cargar rutas
// ──────────────────────────────────────────────
require_once __DIR__ . '/app/routes/api.php';

// ──────────────────────────────────────────────
// 5. ¡Despegar! 🚀
// ──────────────────────────────────────────────
Flight::start();
