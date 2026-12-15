<?php

namespace PAW\src\App\Modelos;

use PAW\src\Core\Modelo;
use PAW\src\App\Modelos\Evaluacion;
use PAW\src\Core\Exceptions\InvalidValueFormatException;

class ColeccionEvaluacion extends Modelo
{
    public $tableEvaluacion = 'evaluaciones';
    public $tablePreguntas = 'preguntas';
    public $tableOpciones = 'opciones';

    public const NOTA_MAXIMA = 10;
    public const NOTA_APROBACION = 7;
    private const TIPOS = ['multiple-choice', 'completar', 'ordenar'];


    public function get($id)
    {
        $evaluacion = new Evaluacion;
        $evaluacion->setQueryBuilder($this->queryBuilder);
        $evaluacion->load($id);
        return $evaluacion;
    }

    public function crear(array $datos): Evaluacion
    {
        $evaluacion = new Evaluacion();
        $evaluacion->setQueryBuilder($this->queryBuilder);
        $evaluacion->set($datos);
        $evaluacion->guardar();
        return $evaluacion;
    }

    public function crearEvaluacion(array $datos): ?int
    {
        return $this->queryBuilder->insertConReturnId($this->tableEvaluacion, $datos);
    }

    public function crearPregunta(array $datos): ?int
    {
        return $this->queryBuilder->insertConReturnId($this->tablePreguntas, $datos);
    }

    public function crearOpcion(array $datos): bool
    {
        return $this->queryBuilder->insert($this->tableOpciones, $datos);
    }

    public function buscarPorId(string $id): ?array
    {
        if (empty($id)) {
            return null;
        }

        $resultados = $this->queryBuilder->select('cursos', ['id' => $id]);
        return $resultados[0] ?? null;
    }

    public function obtenerEvaluacionPorCurso(string $idCurso): ?array
    {
        $curso = $this->buscarPorId($idCurso);

        if (!$curso || !isset($curso['id'])) {
            return null;
        }

        $evaluaciones = $this->queryBuilder->select('evaluaciones', ['curso_id' => $curso['id']]);
        return $evaluaciones[0] ?? null;
    }

    public function obtenerEvaluacionConPreguntasPorCurso(string $idCurso): ?array
    {
        if (empty($idCurso)) {
            return null;
        }

        // Buscar evaluación directamente por el curso_id recibido
        $evaluaciones = $this->queryBuilder->select('evaluaciones', ['curso_id' => $idCurso]);
        if (!empty($evaluaciones)) {
            usort($evaluaciones, function ($a, $b) {
                return $b['id'] <=> $a['id'];
            });
        }
        $evaluacion = $evaluaciones[0] ?? null;

        if (!$evaluacion) {
            return null;
        }

        $preguntas = $this->queryBuilder->select('preguntas', ['id_evaluacion' => $evaluacion['id']]);

        foreach ($preguntas as &$pregunta) {
            $opciones = $this->queryBuilder->select('opciones', ['id_pregunta' => $pregunta['id']]);

            foreach ($opciones as $opcion) {
                if (!empty($opcion['es_correcta'])) {
                    $pregunta['respuesta_correcta'] = $opcion['id'];
                    break;
                }
            }

            $pregunta['opciones'] = $opciones;
        }

        $evaluacion['preguntas'] = $preguntas;
        return $evaluacion;
    }

    public function existeInscripcion($usuarioId, $cursoId): bool
    {
        $resultados = $this->queryBuilder->select('inscripciones', [
            'usuario_id' => $usuarioId,
            'curso_id' => $cursoId
        ]);

        return !empty($resultados);
    }

    public function actualizarEvaluacion(int $idEvaluacion, array $datos): bool
    {
        return $this->queryBuilder->update('evaluaciones', $datos, ['id' => $idEvaluacion]);
    }

    public function eliminarPreguntasDeEvaluacion(int $idEvaluacion): bool
    {
        return $this->queryBuilder->delete('preguntas', ['id_evaluacion' => $idEvaluacion]);
    }

    public function guardarAprobacion(int $usuarioId, int $cursoId, int $nota): bool
    {
        return $this->queryBuilder->update('inscripciones', [
            'nota' => $nota,
            'aprobado' => true,
            'fecha_aprobado' => date('Y-m-d H:i:s')
        ], [
            'usuario_id' => $usuarioId,
            'curso_id' => $cursoId
        ]);
    }

    public function obtenerCursosAprobados(int $usuarioId): array
    {
        $sql = "SELECT i.*, c.titulo as curso_titulo
                FROM inscripciones i
                JOIN cursos c ON i.curso_id = c.id
                WHERE i.usuario_id = :usuario_id AND i.aprobado = true
                ORDER BY i.fecha_aprobado DESC";
        return $this->queryBuilder->selectRaw($sql, ['usuario_id' => $usuarioId]);
    }

    public function obtenerInscripcionAprobada(int $usuarioId, int $cursoId): ?array
    {
        $sql = "SELECT i.*, c.titulo as curso_titulo
                FROM inscripciones i
                JOIN cursos c ON i.curso_id = c.id
                WHERE i.usuario_id = :usuario_id AND i.curso_id = :curso_id AND i.aprobado = true";
        $resultados = $this->queryBuilder->selectRaw($sql, [
            'usuario_id' => $usuarioId,
            'curso_id' => $cursoId
        ]);
        return !empty($resultados) ? $resultados[0] : null;
    }

    // ---------- Alta y edición ----------

    // Crea la evaluación (o la reemplaza si se pasa $idEvaluacion): todo o nada
    public function guardarCompleta(int $cursoId, string $titulo, array $preguntas, ?int $idEvaluacion = null): void
    {
        if (trim($titulo) === '') {
            throw new InvalidValueFormatException('La evaluación necesita un título.');
        }
        if (empty($preguntas)) {
            throw new InvalidValueFormatException('La evaluación necesita al menos una pregunta.');
        }
        $preguntasValidas = [];
        foreach (array_values($preguntas) as $posicion => $pregunta) {
            $preguntasValidas[] = $this->validarPregunta($pregunta, $posicion + 1);
        }

        $this->queryBuilder->transaccion(function () use ($cursoId, $titulo, $preguntasValidas, $idEvaluacion) {
            if ($idEvaluacion === null) {
                $idEvaluacion = $this->crearEvaluacion(['curso_id' => $cursoId, 'titulo' => trim($titulo)]);
            } else {
                $this->actualizarEvaluacion($idEvaluacion, ['titulo' => trim($titulo)]);
                $this->eliminarPreguntasDeEvaluacion($idEvaluacion); // las opciones se borran en cascada
            }

            $opcionesParaGuardar = [];
            foreach ($preguntasValidas as $pregunta) {
                $idPregunta = $this->crearPregunta([
                    'id_evaluacion' => $idEvaluacion,
                    'tipo' => $pregunta['tipo'],
                    'enunciado' => $pregunta['enunciado'],
                    'palabra_correcta' => $pregunta['palabra_correcta'],
                ]);
                foreach ($pregunta['opciones'] as $opcion) {
                    $opcionesParaGuardar[] = [
                        'id_pregunta' => $idPregunta,
                        'texto' => $opcion['texto'],
                        'es_correcta' => $opcion['es_correcta'],
                        'posicion_correcta' => $opcion['posicion_correcta'] ?? null,
                    ];
                }
            }

            if (!$this->queryBuilder->insertMany($this->tableOpciones, $opcionesParaGuardar)) {
                throw new \RuntimeException('No se pudieron guardar las opciones de la evaluación.');
            }
        });
    }

    // Revisa una pregunta del formulario y la devuelve lista para guardar
    private function validarPregunta(array $pregunta, int $numero): array
    {
        $tipo = $pregunta['tipo'] ?? '';
        if (!in_array($tipo, self::TIPOS, true)) {
            throw new InvalidValueFormatException("Pregunta {$numero}: el tipo no es válido.");
        }

        $opcionesForm = is_array($pregunta['opciones'] ?? null) ? array_values($pregunta['opciones']) : [];

        if ($tipo === 'completar') {
            $frase = trim($opcionesForm[0]['enunciado'] ?? '');
            $palabra = trim($opcionesForm[0]['respuesta_correcta'] ?? '');
            if ($frase === '' || $palabra === '') {
                throw new InvalidValueFormatException("Pregunta {$numero}: completá la frase y la palabra correcta.");
            }
            if (!preg_match('/_+/', $frase)) {
                throw new InvalidValueFormatException("Pregunta {$numero}: la frase debe incluir al menos un guion bajo (_) para indicar dónde completar.");
            }
            return ['tipo' => $tipo, 'enunciado' => $frase, 'palabra_correcta' => $palabra, 'opciones' => []];
        }

        $enunciado = trim($pregunta['enunciado'] ?? '');
        $textos = array_map(fn($opcion) => trim($opcion['texto'] ?? ''), $opcionesForm);
        if ($enunciado === '' || count($textos) < 2 || in_array('', $textos, true)) {
            throw new InvalidValueFormatException("Pregunta {$numero}: necesita un enunciado y al menos dos opciones completas.");
        }

        $opciones = [];
        if ($tipo === 'multiple-choice') {
            $correcta = $pregunta['correcta'] ?? null;
            if (!is_numeric($correcta) || !isset($textos[(int) $correcta])) {
                throw new InvalidValueFormatException("Pregunta {$numero}: marcá cuál es la opción correcta.");
            }
            foreach ($textos as $indice => $texto) {
                $opciones[] = ['texto' => $texto, 'es_correcta' => $indice === (int) $correcta ? 1 : 0];
            }
        } else { // ordenar: el orden en que el admin cargó las opciones es el correcto
            foreach ($textos as $indice => $texto) {
                $opciones[] = ['texto' => $texto, 'es_correcta' => 0, 'posicion_correcta' => $indice + 1];
            }
        }

        return ['tipo' => $tipo, 'enunciado' => $enunciado, 'palabra_correcta' => null, 'opciones' => $opciones];
    }

    // ---------- Corrección ----------

    // Compara las respuestas del alumno con la evaluación y calcula la nota
    public function corregir(array $evaluacion, array $respuestas): array
    {
        $correctas = 0;
        foreach ($evaluacion['preguntas'] as $indice => $pregunta) {
            if ($this->esCorrecta($pregunta, $respuestas[$indice] ?? null)) {
                $correctas++;
            }
        }

        $total = count($evaluacion['preguntas']);
        $nota = (int) round($correctas / $total * self::NOTA_MAXIMA);

        return [
            'correctas' => $correctas,
            'total' => $total,
            'puntuacion' => $nota,
            'aprobado' => $nota >= self::NOTA_APROBACION,
        ];
    }

    private function esCorrecta(array $pregunta, $respuesta): bool
    {
        if ($respuesta === null) {
            return false;
        }

        switch ($pregunta['tipo']) {
            case 'multiple-choice':
                return isset($pregunta['respuesta_correcta'])
                    && (string) $respuesta === (string) $pregunta['respuesta_correcta'];

            case 'completar':
                // No distingue mayúsculas ni espacios de más
                return is_string($respuesta)
                    && strcasecmp(trim($respuesta), trim($pregunta['palabra_correcta'] ?? '')) === 0;

            case 'ordenar':
                // $respuesta = [id de opción => posición elegida por el alumno]
                if (!is_array($respuesta)) {
                    return false;
                }
                foreach ($pregunta['opciones'] as $opcion) {
                    if ((int) ($respuesta[$opcion['id']] ?? 0) !== (int) $opcion['posicion_correcta']) {
                        return false;
                    }
                }
                return true;
        }
        return false;
    }
}
