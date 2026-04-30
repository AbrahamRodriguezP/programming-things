<?php

namespace App\Controllers;

use App\Models\Usuario;
use App\Models\Egresado;
use App\Config\Config;
use Firebase\JWT\JWT;

/**
 * Controlador de Autenticación.
 * Maneja el login y la generación de tokens JWT.
 */
class AuthController extends BaseController
{
    /** @var Usuario|null Modelo de usuario (lazy) */
    private ?Usuario $usuarioModel = null;

    /** @var Egresado|null Modelo de egresado (lazy) */
    private ?Egresado $egresadoModel = null;

    /**
     * Obtiene el modelo de usuario (inicialización perezosa).
     */
    private function getUsuarioModel(): Usuario
    {
        if ($this->usuarioModel === null) {
            $this->usuarioModel = new Usuario();
        }
        return $this->usuarioModel;
    }

    /**
     * Obtiene el modelo de egresado (inicialización perezosa).
     */
    private function getEgresadoModel(): Egresado
    {
        if ($this->egresadoModel === null) {
            $this->egresadoModel = new Egresado();
        }
        return $this->egresadoModel;
    }

    /**
     * POST /api/auth/login
     *
     * Login genérico para cualquier tipo de usuario.
     *
     * @return void
     */
    public function login(): void
    {
        // ── 1. Obtener datos del body ──
        $body = \Flight::request()->data;

        $email      = trim($body->email ?? '');
        $contrasenia = trim($body->contrasenia ?? '');

        // ── 2. Validar campos requeridos ──
        if (empty($email) || empty($contrasenia)) {
            $this->error('Los campos email y contrasenia son obligatorios', 400);
            return;
        }

        // ── 3. Buscar usuario por email ──
        $usuario = $this->getUsuarioModel()->findByEmail($email);

        if (!$usuario) {
            $this->error('Credenciales inválidas', 401);
            return;
        }

        // ── 4. Verificar que el usuario esté activo ──
        if (!$usuario['activo']) {
            $this->error('La cuenta se encuentra desactivada', 403);
            return;
        }

        // ── 5. Verificar contraseña (hash con password_verify) ──
        if (!password_verify($contrasenia, $usuario['contrasenia'])) {
            $this->error('Credenciales inválidas', 401);
            return;
        }

        // ── 6. Generar token JWT ──
        $now = time();
        $payload = [
            'iss'  => Config::APP_NAME,
            'iat'  => $now,
            'exp'  => $now + Config::JWT_EXPIRATION,
            'sub'  => $usuario['id_usuario'],
            'data' => [
                'id_usuario'     => $usuario['id_usuario'],
                'nombre_usuario' => $usuario['nombre_usuario'],
                'email'          => $usuario['email'],
                'id_role'        => $usuario['id_role'],
                'nombre_role'    => $usuario['nombre_role'],
            ],
        ];

        $token = JWT::encode($payload, Config::JWT_SECRET, Config::JWT_ALGORITHM);

        // ── 7. Responder con token y datos del usuario ──
        $this->success([
            'token'   => $token,
            'type'    => 'Bearer',
            'expires' => Config::JWT_EXPIRATION,
            'usuario' => [
                'id_usuario'     => $usuario['id_usuario'],
                'nombre_usuario' => $usuario['nombre_usuario'],
                'email'          => $usuario['email'],
                'id_role'        => $usuario['id_role'],
                'nombre_role'    => $usuario['nombre_role'],
            ],
        ], 'Login exitoso');
    }

    /**
     * POST /api/auth/login/egresado
     *
     * Login específico para egresados.
     * Valida que el usuario tenga rol "Egresado" y devuelve
     * los datos del perfil de egresado (matrícula, carrera, etc.).
     *
     * Body esperado:
     * {
     *     "email": "egresado@correo.com",
     *     "contrasenia": "mi_password"
     * }
     *
     * @return void
     */
    public function loginEgresado(): void
    {
        // ── 1. Obtener datos del body ──
        $body = \Flight::request()->data;

        $email       = trim($body->email ?? '');
        $contrasenia = trim($body->contrasenia ?? '');

        // ── 2. Validar campos requeridos ──
        if (empty($email) || empty($contrasenia)) {
            $this->error('Los campos email y contrasenia son obligatorios', 400);
            return;
        }

        // ── 3. Buscar usuario por email ──
        $usuario = $this->getUsuarioModel()->findByEmail($email);

        if (!$usuario) {
            $this->error('Credenciales inválidas', 401);
            return;
        }

        // ── 4. Verificar que el usuario esté activo ──
        if (!$usuario['activo']) {
            $this->error('La cuenta se encuentra desactivada', 403);
            return;
        }

        // ── 5. Verificar que sea un Egresado ──
        if ($usuario['nombre_role'] !== 'Egresado') {
            $this->error('Este acceso es exclusivo para egresados', 403);
            return;
        }

        // ── 6. Verificar contraseña ──
        if (!password_verify($contrasenia, $usuario['contrasenia'])) {
            $this->error('Credenciales inválidas', 401);
            return;
        }

        // ── 7. Obtener perfil de egresado ──
        $egresado = $this->getEgresadoModel()->findByUsuarioId($usuario['id_usuario']);

        if (!$egresado) {
            $this->error('No se encontró el perfil de egresado', 404);
            return;
        }

        // ── 8. Generar token JWT con datos de egresado ──
        $now = time();
        $payload = [
            'iss'  => Config::APP_NAME,
            'iat'  => $now,
            'exp'  => $now + Config::JWT_EXPIRATION,
            'sub'  => $usuario['id_usuario'],
            'data' => [
                'id_usuario'     => $usuario['id_usuario'],
                'nombre_usuario' => $usuario['nombre_usuario'],
                'email'          => $usuario['email'],
                'id_role'        => $usuario['id_role'],
                'nombre_role'    => $usuario['nombre_role'],
                'cve_alumno'     => $egresado['cve_alumno'],
                'matricula'      => $egresado['matricula'],
            ],
        ];

        $token = JWT::encode($payload, Config::JWT_SECRET, Config::JWT_ALGORITHM);

        // ── 9. Responder con token + datos de usuario + perfil egresado ──
        $this->success([
            'token'   => $token,
            'type'    => 'Bearer',
            'expires' => Config::JWT_EXPIRATION,
            'usuario' => [
                'id_usuario'     => $usuario['id_usuario'],
                'nombre_usuario' => $usuario['nombre_usuario'],
                'email'          => $usuario['email'],
                'id_role'        => $usuario['id_role'],
                'nombre_role'    => $usuario['nombre_role'],
            ],
            'egresado' => [
                'cve_alumno'      => $egresado['cve_alumno'],
                'matricula'       => $egresado['matricula'],
                'nombres'         => $egresado['nombres'],
                'primer_apellido' => $egresado['primer_apellido'],
                'segundo_apellido'=> $egresado['segundo_apellido'],
                'id_carrera'      => $egresado['id_carrera'],
                'nombre_carrera'  => $egresado['nombre_carrera'],
                'siglas_carrera'  => $egresado['siglas_carrera'],
                'periodo'         => $egresado['periodo'],
                'estatus_laboral' => $egresado['estatus_laboral'],
            ],
        ], 'Login de egresado exitoso');
    }
}
