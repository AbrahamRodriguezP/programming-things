<?php

namespace App\Controllers;

/**
 * Controlador de ejemplo: Hola Mundo.
 * Demuestra cómo crear un endpoint básico.
 */
class HolaMundoController extends BaseController
{
    /**
     * GET /api/hola
     * Devuelve un saludo simple.
     *
     * @return void
     */
    public function index(): void
    {
        $this->success([
            'saludo' => '¡Hola Mundo!',
            'fecha'  => date('Y-m-d H:i:s'),
        ], 'Endpoint de ejemplo funcionando correctamente');
    }

    /**
     * GET /api/hola/@nombre
     * Devuelve un saludo personalizado.
     *
     * @param string $nombre Nombre del usuario
     * @return void
     */
    public function saludar(string $nombre): void
    {
        $this->success([
            'saludo' => "¡Hola, {$nombre}!",
            'fecha'  => date('Y-m-d H:i:s'),
        ], 'Saludo personalizado');
    }
}
