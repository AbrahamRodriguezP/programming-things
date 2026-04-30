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
}
