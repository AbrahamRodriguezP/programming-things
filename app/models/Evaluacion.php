<?php

namespace App\Models;

use App\Config\Database;
use PDO;

/**
 * Modelo de Evaluación.
 * Maneja consultas de categorías, preguntas y opciones.
 */
class Evaluacion
{
    /** @var PDO Conexión a la base de datos */
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    // ──────────────────────────────────────────────
    // CATEGORÍAS
    // ──────────────────────────────────────────────

    /**
     * Obtiene todas las categorías de evaluación.
     *
     * @return array
     */
    public function getCategorias(): array
    {
        $sql = "SELECT id_categoria, nombre_categoria, descripcion 
                FROM cat_categorias 
                ORDER BY id_categoria";

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Obtiene una categoría por su ID.
     *
     * @param int $id
     * @return array|false
     */
    public function getCategoriaById(int $id): array|false
    {
        $sql = "SELECT id_categoria, nombre_categoria, descripcion 
                FROM cat_categorias 
                WHERE id_categoria = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch();
    }

    // ──────────────────────────────────────────────
    // PREGUNTAS
    // ──────────────────────────────────────────────

    /**
     * Obtiene todas las preguntas de una categoría específica.
     *
     * @param int $idCategoria
     * @return array
     */
    public function getPreguntasByCategoria(int $idCategoria): array
    {
        $sql = "SELECT id_pregunta, id_categoria, enunciado 
                FROM tbl_preguntas 
                WHERE id_categoria = :id_categoria 
                ORDER BY id_pregunta";

        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id_categoria', $idCategoria, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Obtiene todas las preguntas (de todas las categorías).
     *
     * @return array
     */
    public function getAllPreguntas(): array
    {
        $sql = "SELECT p.id_pregunta, p.id_categoria, p.enunciado, 
                       c.nombre_categoria
                FROM tbl_preguntas p
                INNER JOIN cat_categorias c ON p.id_categoria = c.id_categoria
                ORDER BY p.id_categoria, p.id_pregunta";

        return $this->db->query($sql)->fetchAll();
    }

    // ──────────────────────────────────────────────
    // OPCIONES
    // ──────────────────────────────────────────────

    /**
     * Obtiene las opciones de una pregunta específica.
     *
     * @param int $idPregunta
     * @return array
     */
    public function getOpcionesByPregunta(int $idPregunta): array
    {
        $sql = "SELECT id_opcion, id_pregunta, texto_opcion, valor_puntos 
                FROM tbl_opciones 
                WHERE id_pregunta = :id_pregunta 
                ORDER BY id_opcion";

        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id_pregunta', $idPregunta, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Obtiene las preguntas de una categoría CON sus opciones incluidas.
     * Devuelve cada pregunta con un array de opciones anidado.
     *
     * @param int $idCategoria
     * @return array
     */
    public function getPreguntasConOpciones(int $idCategoria): array
    {
        // Obtener preguntas de la categoría
        $preguntas = $this->getPreguntasByCategoria($idCategoria);

        // Para cada pregunta, agregar sus opciones
        foreach ($preguntas as &$pregunta) {
            $pregunta['opciones'] = $this->getOpcionesByPregunta($pregunta['id_pregunta']);
        }

        return $preguntas;
    }

    /**
     * Obtiene TODAS las preguntas de TODAS las categorías con sus opciones,
     * agrupadas por categoría.
     *
     * @return array
     */
    public function getEvaluacionCompleta(): array
    {
        $categorias = $this->getCategorias();

        foreach ($categorias as &$categoria) {
            $categoria['preguntas'] = $this->getPreguntasConOpciones($categoria['id_categoria']);
        }

        return $categorias;
    }

    // ──────────────────────────────────────────────
    // RESPUESTAS DEL EGRESADO
    // ──────────────────────────────────────────────

    /**
     * Guarda las respuestas de un egresado.
     *
     * @param int   $idEgresado  cve_alumno del egresado
     * @param array $respuestas  Array de ['id_pregunta' => X, 'id_opcion' => Y]
     * @return int  Cantidad de respuestas guardadas
     */
    public function guardarRespuestas(int $idEgresado, array $respuestas): int
    {
        $sql = "INSERT INTO respuestas_egresado (id_egresado, id_pregunta, id_opcion_seleccionada) 
                VALUES (:id_egresado, :id_pregunta, :id_opcion)";

        $stmt = $this->db->prepare($sql);
        $count = 0;

        foreach ($respuestas as $resp) {
            $stmt->execute([
                ':id_egresado'  => $idEgresado,
                ':id_pregunta'  => $resp['id_pregunta'],
                ':id_opcion'    => $resp['id_opcion'],
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * Verifica si un egresado ya respondió una categoría.
     *
     * @param int $idEgresado
     * @param int $idCategoria
     * @return bool
     */
    public function yaRespondioCategoria(int $idEgresado, int $idCategoria): bool
    {
        $sql = "SELECT COUNT(*) as total 
                FROM respuestas_egresado re
                INNER JOIN tbl_preguntas p ON re.id_pregunta = p.id_pregunta
                WHERE re.id_egresado = :id_egresado 
                AND p.id_categoria = :id_categoria";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_egresado'  => $idEgresado,
            ':id_categoria' => $idCategoria,
        ]);

        return $stmt->fetch()['total'] > 0;
    }
}
