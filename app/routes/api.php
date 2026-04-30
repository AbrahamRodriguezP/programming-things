<?php

/**
 * Archivo de definición de rutas de la API.
 * Aquí se registran todos los endpoints agrupados por recurso.
 */

use App\Controllers\HolaMundoController;
use App\Controllers\AuthController;
use App\Controllers\EvaluacionController;
use App\Controllers\PerfilController;
use App\Middlewares\AuthMiddleware;

// ──────────────────────────────────────────────
// Instanciar controladores
// ──────────────────────────────────────────────
$holaMundoController   = new HolaMundoController();
$authController        = new AuthController();
$evaluacionController  = new EvaluacionController();
$perfilController      = new PerfilController();

// ──────────────────────────────────────────────
// Rutas de la API
// ──────────────────────────────────────────────
Flight::group('/api', function () use ($holaMundoController, $authController, $evaluacionController, $perfilController) {

    // ── Rutas públicas (sin autenticación) ──────

    // Auth
    Flight::route('POST /auth/login', [$authController, 'login']);
    Flight::route('POST /auth/login/egresado', [$authController, 'loginEgresado']);
    Flight::route('POST /auth/logout', [$authController, 'logout']);

    // Hola Mundo (ejemplo)
    Flight::route('GET /hola', [$holaMundoController, 'index']);
    Flight::route('GET /hola/@nombre', [$holaMundoController, 'saludar']);

    // ── Perfil Egresado ─────────────────────────

    // Ver perfil
    Flight::route('GET /perfil/egresado/@cve_alumno', [$perfilController, 'verPerfil']);

    // Editar perfil
    Flight::route('PUT /perfil/egresado/@cve_alumno', [$perfilController, 'editarPerfil']);

    // Subir CV a Google Drive
    Flight::route('POST /perfil/egresado/@cve_alumno/cv', [$perfilController, 'subirCV']);

    // ── Evaluaciones ────────────────────────────
    
    // Categorías
    Flight::route('GET /evaluaciones/categorias', [$evaluacionController, 'listarCategorias']);
    Flight::route('GET /evaluaciones/categorias/@id', [$evaluacionController, 'obtenerCategoria']);

    // Evaluación completa (todas las categorías + preguntas + opciones)
    Flight::route('GET /evaluaciones/completa', [$evaluacionController, 'evaluacionCompleta']);

    // Preguntas con opciones (lista plana para formulario)
    Flight::route('GET /evaluaciones/preguntas', [$evaluacionController, 'listarPreguntas']);

    // Guardar respuestas del egresado
    Flight::route('POST /evaluaciones/respuestas', [$evaluacionController, 'guardarRespuestas']);

    // Estado de evaluaciones por egresado (qué pruebas contestó y puntajes)
    Flight::route('GET /evaluaciones/estado/@cve_alumno', [$evaluacionController, 'estadoEvaluaciones']);

});
