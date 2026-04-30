<?php

namespace App\Middlewares;

use App\Config\Config;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;

/**
 * Middleware de autenticación JWT.
 * Verifica que las peticiones incluyan un token válido en el header Authorization.
 */
class AuthMiddleware
{
    /**
     * Verifica el token JWT de la petición.
     * Si es válido, almacena los datos del usuario en Flight::set('user').
     * Si no es válido, devuelve error 401.
     *
     * @return bool true si el token es válido
     */
    public static function verificar(): bool
    {
        $authHeader = \Flight::request()->getHeader('Authorization')
            ?? $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? null;

        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            \Flight::json([
                'success' => false,
                'message' => 'Token de autorización requerido',
            ], 401);
            return false;
        }

        $token = str_replace('Bearer ', '', $authHeader);

        try {
            $decoded = JWT::decode($token, new Key(Config::JWT_SECRET, Config::JWT_ALGORITHM));

            // Guardar datos del usuario autenticado para uso posterior
            \Flight::set('user', (array) $decoded->data);

            return true;
        } catch (ExpiredException $e) {
            \Flight::json([
                'success' => false,
                'message' => 'Token expirado, inicie sesión nuevamente',
            ], 401);
            return false;
        } catch (\Exception $e) {
            \Flight::json([
                'success' => false,
                'message' => 'Token inválido',
            ], 401);
            return false;
        }
    }
}
