<?php

namespace App\Controllers;

use App\Models\Egresado;
require_once __DIR__ . '/../../GoogleDriveHelper.php';

/**
 * Controlador de Perfil del Egresado.
 * Maneja la visualización y edición del perfil (usuario + egresado).
 */
class PerfilController extends BaseController
{
    /** @var Egresado|null Modelo de egresado (lazy) */
    private ?Egresado $egresadoModel = null;

    private function getModel(): Egresado
    {
        if ($this->egresadoModel === null) {
            $this->egresadoModel = new Egresado();
        }
        return $this->egresadoModel;
    }

    // ──────────────────────────────────────────────
    // VER PERFIL
    // ──────────────────────────────────────────────

    /**
     * GET /api/perfil/egresado/@cve_alumno
     * Muestra el perfil completo del egresado (datos de usuario + egresado + carrera).
     *
     * @param int $cve_alumno
     */
    public function verPerfil(int $cve_alumno): void
    {
        $perfil = $this->getModel()->getPerfilCompleto($cve_alumno);

        if (!$perfil) {
            $this->error('Egresado no encontrado', 404);
            return;
        }

        $this->success([
            'usuario' => [
                'id_usuario'     => $perfil['id_usuario'],
                'nombre_usuario' => $perfil['nombre_usuario'],
                'email'          => $perfil['email'],
                'id_role'        => $perfil['id_role'],
                'nombre_role'    => $perfil['nombre_role'],
                'activo'         => $perfil['activo'],
                'fecha_registro' => $perfil['fecha_registro'],
            ],
            'egresado' => [
                'cve_alumno'       => $perfil['cve_alumno'],
                'matricula'        => $perfil['matricula'],
                'nombres'          => $perfil['nombres'],
                'primer_apellido'  => $perfil['primer_apellido'],
                'segundo_apellido' => $perfil['segundo_apellido'],
                'id_carrera'       => $perfil['id_carrera'],
                'nombre_carrera'   => $perfil['nombre_carrera'],
                'siglas_carrera'   => $perfil['siglas_carrera'],
                'periodo'          => $perfil['periodo'],
                'estatus_laboral'  => $perfil['estatus_laboral'],
                'celular'          => $perfil['celular'],
            ],
        ], 'Perfil obtenido');
    }

    // ──────────────────────────────────────────────
    // EDITAR PERFIL
    // ──────────────────────────────────────────────

    /**
     * PUT /api/perfil/egresado/@cve_alumno
     * Edita el perfil del egresado (datos de usuario y/o egresado).
     *
     * Body esperado (todos los campos son opcionales):
     * {
     *     "nombre_usuario": "Nuevo Nombre",
     *     "email": "nuevo@correo.com",
     *     "contrasenia": "nueva_password",
     *     "matricula": "20210002",
     *     "nombres": "Cristiam",
     *     "primer_apellido": "García",
     *     "segundo_apellido": "López",
     *     "id_carrera": 1,
     *     "celular": "3121234567"
     * }
     *
     * @param int $cve_alumno
     */
    public function editarPerfil(int $cve_alumno): void
    {
        // ── 1. Verificar que el egresado existe ──
        $perfil = $this->getModel()->getPerfilCompleto($cve_alumno);

        if (!$perfil) {
            $this->error('Egresado no encontrado', 404);
            return;
        }

        // ── 2. Leer body ──
        $body = json_decode(\Flight::request()->getBody(), true);

        if (!$body || !is_array($body)) {
            $this->error('El body debe ser un JSON válido con los campos a actualizar', 400);
            return;
        }

        $actualizados = [];

        // ── 3. Actualizar datos de usuario (nombre_usuario, email, contrasenia) ──
        $datosUsuario = array_intersect_key($body, array_flip(['nombre_usuario', 'email', 'contrasenia']));

        if (!empty($datosUsuario)) {
            $this->getModel()->updateUsuario($perfil['id_usuario'], $datosUsuario);
            $actualizados[] = 'usuario';
        }

        // ── 4. Actualizar datos de egresado (matricula, nombres, apellidos, carrera) ──
        $datosEgresado = array_intersect_key($body, array_flip(['matricula', 'nombres', 'primer_apellido', 'segundo_apellido', 'id_carrera', 'celular']));

        if (!empty($datosEgresado)) {
            $this->getModel()->updateEgresado($cve_alumno, $datosEgresado);
            $actualizados[] = 'egresado';
        }

        if (empty($actualizados)) {
            $this->error('No se enviaron campos válidos para actualizar', 400);
            return;
        }

        // ── 5. Devolver perfil actualizado ──
        $perfilActualizado = $this->getModel()->getPerfilCompleto($cve_alumno);

        $this->success([
            'tablas_actualizadas' => $actualizados,
            'usuario' => [
                'id_usuario'     => $perfilActualizado['id_usuario'],
                'nombre_usuario' => $perfilActualizado['nombre_usuario'],
                'email'          => $perfilActualizado['email'],
            ],
            'egresado' => [
                'cve_alumno'       => $perfilActualizado['cve_alumno'],
                'matricula'        => $perfilActualizado['matricula'],
                'nombres'          => $perfilActualizado['nombres'],
                'primer_apellido'  => $perfilActualizado['primer_apellido'],
                'segundo_apellido' => $perfilActualizado['segundo_apellido'],
                'id_carrera'       => $perfilActualizado['id_carrera'],
                'nombre_carrera'   => $perfilActualizado['nombre_carrera'],
                'celular'          => $perfilActualizado['celular'],
            ],
        ], 'Perfil actualizado exitosamente');
    }

    /**
     * POST /api/perfil/egresado/@cve_alumno/cv
     * Sube el CV del egresado a Google Drive y guarda el ID en la base de datos.
     * 
     * @param int $cve_alumno
     */
    public function subirCV(int $cve_alumno): void
    {
        // 1. Verificar egresado
        $perfil = $this->getModel()->getPerfilCompleto($cve_alumno);
        if (!$perfil) {
            $this->error('Egresado no encontrado', 404);
            return;
        }

        // 2. Verificar si se envió un archivo
        $files = \Flight::request()->files;
        if (empty($files['cv']) || $files['cv']['error'] !== UPLOAD_ERR_OK) {
            $this->error('No se recibió el archivo CV o hubo un error en la carga', 400);
            return;
        }

        $file = $files['cv'];
        
        // 3. Validar que sea PDF
        if ($file['type'] !== 'application/pdf') {
            $this->error('El archivo debe ser un PDF', 400);
            return;
        }

        try {
            // 4. Subir a Google Drive
            $drive = new \GoogleDriveHelper();
            
            // Nombre del archivo: CV_Matricula_Nombre.pdf
            $nombreArchivo = "CV_" . $perfil['matricula'] . "_" . $perfil['nombres'] . ".pdf";
            
            $driveFileId = $drive->subirArchivo(
                $nombreArchivo,
                $file['tmp_name'],
                $file['type']
            );

            // 5. Guardar ID en la base de datos
            $this->getModel()->updateEgresado($cve_alumno, [
                'cv_google_id' => $driveFileId
            ]);

            $this->success([
                'cve_alumno'   => $cve_alumno,
                'cv_google_id' => $driveFileId,
                'nombre'       => $nombreArchivo
            ], 'CV subido y guardado exitosamente');

        } catch (\Exception $e) {
            $this->error('Error al procesar el CV: ' . $e->getMessage(), 500);
        }
    }
}
