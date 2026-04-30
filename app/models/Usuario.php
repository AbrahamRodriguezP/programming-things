<?php

namespace App\Models;

use App\Config\Database;
use PDO;

/**
 * Modelo de Usuario.
 * Maneja las consultas relacionadas con la tabla `usuarios` y `roles`.
 */
class Usuario
{
    /** @var PDO Conexión a la base de datos */
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Busca un usuario por email.
     * Incluye el nombre del rol mediante JOIN.
     *
     * @param string $email
     * @return array|false Datos del usuario o false si no existe
     */
    public function findByEmail(string $email): array|false
    {
        $sql = "
            SELECT 
                u.id_usuario,
                u.nombre_usuario,
                u.email,
                u.contrasenia,
                u.id_role,
                u.activo,
                u.fecha_registro,
                r.nombre_role
            FROM usuarios u
            INNER JOIN roles r ON u.id_role = r.id_role
            WHERE u.email = :email
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Busca un usuario por su ID.
     *
     * @param int $id
     * @return array|false
     */
    public function findById(int $id): array|false
    {
        $sql = "
            SELECT 
                u.id_usuario,
                u.nombre_usuario,
                u.email,
                u.id_role,
                u.activo,
                u.fecha_registro,
                r.nombre_role
            FROM usuarios u
            INNER JOIN roles r ON u.id_role = r.id_role
            WHERE u.id_usuario = :id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch();
    }
}
