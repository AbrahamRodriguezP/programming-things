<?php

namespace App\Controllers;

use flight\net\Response;

/**
 * Controlador base del que heredan todos los controladores.
 * Proporciona métodos utilitarios para respuestas JSON.
 */
class BaseController
{
    /**
     * Respuesta JSON exitosa.
     *
     * @param mixed  $data    Datos a devolver
     * @param string $message Mensaje descriptivo
     * @param int    $code    Código HTTP (default 200)
     * @return void
     */
    protected function success(mixed $data = null, string $message = 'OK', int $code = 200): void
    {
        \Flight::json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ], $code);
    }

    /**
     * Respuesta JSON de error.
     *
     * @param string $message Mensaje de error
     * @param int    $code    Código HTTP (default 400)
     * @param mixed  $errors  Detalles adicionales del error
     * @return void
     */
    protected function error(string $message = 'Error', int $code = 400, mixed $errors = null): void
    {
        \Flight::json([
            'success' => false,
            'message' => $message,
            'errors'  => $errors,
        ], $code);
    }
}
