<?php

namespace App\Controllers;

use App\Models\Evaluacion;

/**
 * Controlador de Evaluaciones.
 * Maneja los endpoints de categorías, preguntas, opciones y respuestas.
 */
class EvaluacionController extends BaseController
{
    /** @var Evaluacion|null Modelo de evaluación (lazy) */
    private ?Evaluacion $evaluacionModel = null;

    /**
     * Obtiene el modelo de evaluación (inicialización perezosa).
     */
    private function getModel(): Evaluacion
    {
        if ($this->evaluacionModel === null) {
            $this->evaluacionModel = new Evaluacion();
        }
        return $this->evaluacionModel;
    }

    // ──────────────────────────────────────────────
    // CATEGORÍAS
    // ──────────────────────────────────────────────

    /**
     * GET /api/evaluaciones/categorias
     * Lista todas las categorías de evaluación.
     */
    public function listarCategorias(): void
    {
        $categorias = $this->getModel()->getCategorias();
        $this->success($categorias, 'Categorías obtenidas');
    }

    // ──────────────────────────────────────────────
    // PREGUNTAS CON OPCIONES POR CATEGORÍA
    // ──────────────────────────────────────────────

    /**
     * GET /api/evaluaciones/categorias/@id
     * Obtiene una categoría con todas sus preguntas y opciones.
     *
     * @param int $id ID de la categoría
     */
    public function obtenerCategoria(int $id): void
    {
        $categoria = $this->getModel()->getCategoriaById($id);

        if (!$categoria) {
            $this->error('Categoría no encontrada', 404);
            return;
        }

        $categoria['preguntas'] = $this->getModel()->getPreguntasConOpciones($id);

        $this->success($categoria, 'Categoría con preguntas obtenida');
    }

    // ──────────────────────────────────────────────
    // EVALUACIÓN COMPLETA
    // ──────────────────────────────────────────────

    /**
     * GET /api/evaluaciones/completa
     * Obtiene TODAS las categorías con sus preguntas y opciones.
     * Ideal para cargar la evaluación completa en el frontend.
     */
    public function evaluacionCompleta(): void
    {
        $evaluacion = $this->getModel()->getEvaluacionCompleta();
        $this->success($evaluacion, 'Evaluación completa obtenida');
    }

    // ──────────────────────────────────────────────
    // PREGUNTAS CON OPCIONES (LISTA PLANA)
    // ──────────────────────────────────────────────

    /**
     * GET /api/evaluaciones/preguntas
     * Devuelve todas las preguntas con sus opciones en lista plana.
     * Ideal para renderizar un formulario de evaluación.
     *
     * Respuesta:
     * [
     *     {
     *         "id_pregunta": 31,
     *         "enunciado": "Me comunico claramente",
     *         "nombre_categoria": "Psicométrico",
     *         "opciones": [
     *             { "id_opcion": 140, "texto_opcion": "Nunca", "valor_puntos": 1 },
     *             ...
     *         ]
     *     }
     * ]
     */
    public function listarPreguntas(): void
    {
        $preguntas = $this->getModel()->getAllPreguntas();

        // Agregar opciones a cada pregunta
        foreach ($preguntas as &$pregunta) {
            $pregunta['opciones'] = $this->getModel()->getOpcionesByPregunta($pregunta['id_pregunta']);
        }

        $this->success([
            'total_preguntas' => count($preguntas),
            'preguntas'       => $preguntas,
        ], 'Preguntas con opciones obtenidas');
    }

    // ──────────────────────────────────────────────
    // GUARDAR RESPUESTAS
    // ──────────────────────────────────────────────

    /**
     * POST /api/evaluaciones/respuestas
     * Guarda las respuestas del egresado.
     *
     * Body esperado:
     * {
     *     "cve_alumno": 1,
     *     "respuestas": [
     *         { "id_pregunta": 1, "id_opcion": 3 },
     *         { "id_pregunta": 2, "id_opcion": 7 },
     *         ...
     *     ]
     * }
     */
    public function guardarRespuestas(): void
    {
        $body = json_decode(\Flight::request()->getBody(), true);

        if (!$body) {
            $this->error('El body debe ser un JSON válido', 400);
            return;
        }

        $cveAlumno  = $body['cve_alumno'] ?? null;
        $respuestas = $body['respuestas'] ?? null;

        // ── Validaciones ──
        if (empty($cveAlumno)) {
            $this->error('El campo cve_alumno es obligatorio', 400);
            return;
        }

        if (empty($respuestas) || !is_array($respuestas)) {
            $this->error('El campo respuestas debe ser un array con al menos una respuesta', 400);
            return;
        }

        // Validar estructura de cada respuesta
        foreach ($respuestas as $index => $resp) {
            if (empty($resp['id_pregunta']) || empty($resp['id_opcion'])) {
                $this->error("Respuesta en posición {$index}: id_pregunta e id_opcion son obligatorios", 400);
                return;
            }
        }

        // ── Guardar ──
        try {
            $total = $this->getModel()->guardarRespuestas($cveAlumno, $respuestas);

            $this->success([
                'respuestas_guardadas' => $total,
            ], 'Respuestas guardadas exitosamente', 201);
        } catch (\Exception $e) {
            $this->error('Error al guardar las respuestas: ' . $e->getMessage(), 500);
        }
    }

    // ──────────────────────────────────────────────
    // ESTADO DE EVALUACIONES POR EGRESADO
    // ──────────────────────────────────────────────

    /**
     * GET /api/evaluaciones/estado/@cve_alumno
     * Consulta qué pruebas ya contestó el egresado y su puntaje.
     *
     * @param int $cve_alumno
     */
    public function estadoEvaluaciones(int $cve_alumno): void
    {
        $estado = $this->getModel()->getEstadoEvaluaciones($cve_alumno);

        // Calcular resumen general
        $totalCategorias   = count($estado);
        $completadas       = count(array_filter($estado, fn($e) => $e['completada']));
        $puntajeTotal      = array_sum(array_column($estado, 'puntaje_obtenido'));
        $puntajeMaximoTotal = array_sum(array_column($estado, 'puntaje_maximo'));

        $this->success([
            'cve_alumno' => $cve_alumno,
            'resumen' => [
                'total_categorias'    => $totalCategorias,
                'categorias_completas' => $completadas,
                'evaluacion_completa' => $completadas >= $totalCategorias,
                'puntaje_total'       => $puntajeTotal,
                'puntaje_maximo'      => $puntajeMaximoTotal,
                'porcentaje_general'  => $puntajeMaximoTotal > 0
                    ? round(($puntajeTotal / $puntajeMaximoTotal) * 100, 2)
                    : 0,
            ],
            'categorias' => $estado,
        ], 'Estado de evaluaciones obtenido');
    }
}
