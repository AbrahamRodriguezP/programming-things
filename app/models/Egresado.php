<?php

namespace App\Models;

use App\Config\Database;
use PDO;

/**
 * Modelo de Egresado.
 * Maneja las consultas relacionadas con la tabla `egresados` y `carreras`.
 */
class Egresado
{
    /** @var PDO Conexión a la base de datos */
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Busca un egresado por su id_usuario.
     * Incluye datos de la carrera mediante JOIN.
     *
     * @param int $idUsuario
     * @return array|false Datos del egresado o false si no existe
     */
    public function findByUsuarioId(int $idUsuario): array|false
    {
        $sql = "
            SELECT 
                e.cve_alumno,
                e.id_usuario,
                e.matricula,
                e.nombres,
                e.primer_apellido,
                e.segundo_apellido,
                e.id_carrera,
                e.periodo,
                e.estatus_laboral,
                e.celular,
                e.cv_google_id,
                c.nombre_carrera,
                c.siglas AS siglas_carrera
            FROM egresados e
            INNER JOIN carreras c ON e.id_carrera = c.id_carrera
            WHERE e.id_usuario = :id_usuario
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Busca un egresado por su cve_alumno (PK).
     *
     * @param int $cveAlumno
     * @return array|false
     */
    public function findById(int $cveAlumno): array|false
    {
        $sql = "
            SELECT 
                e.cve_alumno,
                e.id_usuario,
                e.matricula,
                e.nombres,
                e.primer_apellido,
                e.segundo_apellido,
                e.id_carrera,
                e.periodo,
                e.estatus_laboral,
                e.celular,
                e.cv_google_id,
                c.nombre_carrera,
                c.siglas AS siglas_carrera
            FROM egresados e
            INNER JOIN carreras c ON e.id_carrera = c.id_carrera
            WHERE e.cve_alumno = :cve_alumno
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':cve_alumno', $cveAlumno, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Obtiene el perfil completo del egresado (usuario + egresado + carrera).
     *
     * @param int $cveAlumno
     * @return array|false
     */
    public function getPerfilCompleto(int $cveAlumno): array|false
    {
        $sql = "
            SELECT 
                u.id_usuario,
                u.nombre_usuario,
                u.email,
                u.activo,
                u.fecha_registro,
                r.id_role,
                r.nombre_role,
                e.cve_alumno,
                e.matricula,
                e.nombres,
                e.primer_apellido,
                e.segundo_apellido,
                e.id_carrera,
                e.periodo,
                e.estatus_laboral,
                e.celular,
                e.cv_google_id,
                c.nombre_carrera,
                c.siglas AS siglas_carrera
            FROM egresados e
            INNER JOIN usuarios u ON e.id_usuario = u.id_usuario
            INNER JOIN roles r ON u.id_role = r.id_role
            INNER JOIN carreras c ON e.id_carrera = c.id_carrera
            WHERE e.cve_alumno = :cve_alumno
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':cve_alumno', $cveAlumno, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Actualiza los datos del egresado en la tabla `egresados`.
     *
     * @param int   $cveAlumno
     * @param array $datos Campos a actualizar
     * @return bool
     */
    public function updateEgresado(int $cveAlumno, array $datos): bool
    {
        $campos = [];
        $params = [':cve_alumno' => $cveAlumno];

        $permitidos = ['matricula', 'nombres', 'primer_apellido', 'segundo_apellido', 'id_carrera', 'celular', 'cv_google_id'];

        foreach ($permitidos as $campo) {
            if (array_key_exists($campo, $datos)) {
                $campos[] = "{$campo} = :{$campo}";
                $params[":{$campo}"] = $datos[$campo];
            }
        }

        if (empty($campos)) {
            return false;
        }

        $sql = "UPDATE egresados SET " . implode(', ', $campos) . " WHERE cve_alumno = :cve_alumno";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute($params);
    }

    /**
     * Actualiza los datos del usuario vinculado al egresado.
     *
     * @param int   $idUsuario
     * @param array $datos Campos a actualizar (nombre_usuario, email, contrasenia)
     * @return bool
     */
    public function updateUsuario(int $idUsuario, array $datos): bool
    {
        $campos = [];
        $params = [':id_usuario' => $idUsuario];

        // Si viene contraseña, hashearla
        if (!empty($datos['contrasenia'])) {
            $datos['contrasenia'] = password_hash($datos['contrasenia'], PASSWORD_DEFAULT);
        }

        $permitidos = ['nombre_usuario', 'email', 'contrasenia'];

        foreach ($permitidos as $campo) {
            if (array_key_exists($campo, $datos) && !empty($datos[$campo])) {
                $campos[] = "{$campo} = :{$campo}";
                $params[":{$campo}"] = $datos[$campo];
            }
        }

        if (empty($campos)) {
            return false;
        }

        $sql = "UPDATE usuarios SET " . implode(', ', $campos) . " WHERE id_usuario = :id_usuario";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute($params);
    }
}
