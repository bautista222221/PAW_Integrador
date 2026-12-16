<?php

namespace PAW\src\App\Modelos;

use PAW\src\Core\Modelo;
use PAW\src\Core\Exceptions\InvalidValueFormatException;

class ColeccionEvaluacion extends Modelo
{
    public $tableEvaluacion = 'evaluaciones';
    public $tablePreguntas = 'preguntas';
    public $tableOpciones = 'opciones';

    public const NOTA_MAXIMA = 10;
    public const NOTA_APROBACION = 7;
    private const TIPOS = ['multiple-choice', 'completar', 'ordenar'];
    private const MAX_PREGUNTAS = 100;
    private const MAX_TITULO = 255;
    private const MAX_TEXTO = 500;     // enunciados y opciones
    private const MAX_PALABRA = 100;   // respuesta de "completar"

    public function crearEvaluacion(array $datos): ?int
    {
        return $this->queryBuilder->insertConReturnId($this->tableEvaluacion, $datos);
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

        // Obtener preguntas y opciones asociadas a la evaluación
        $preguntas = $this->queryBuilder->selectRaw(
            'SELECT * FROM preguntas WHERE id_evaluacion = :id ORDER BY id',
            ['id' => (int) $evaluacion['id']]
        );
        $opciones = $this->queryBuilder->selectRaw(
            'SELECT o.* FROM opciones o JOIN preguntas p ON p.id = o.id_pregunta
             WHERE p.id_evaluacion = :id ORDER BY o.id',
            ['id' => (int) $evaluacion['id']]
        );

        $opcionesPorPregunta = [];
        foreach ($opciones as $opcion) {
            $opcionesPorPregunta[$opcion['id_pregunta']][] = $opcion;
        }

        foreach ($preguntas as &$pregunta) {
            $pregunta['opciones'] = $opcionesPorPregunta[$pregunta['id']] ?? [];
            foreach ($pregunta['opciones'] as $opcion) {
                if (!empty($opcion['es_correcta'])) {
                    $pregunta['respuesta_correcta'] = $opcion['id'];
                    break;
                }
            }
        }
        unset($pregunta);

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

    // Registra la aprobación. Si el alumno vuelve a rendir, se conserva la mejor nota.
    public function guardarAprobacion(int $usuarioId, int $cursoId, int $nota): void
    {
        $this->queryBuilder->selectRaw(
            'UPDATE inscripciones SET nota = :nota, aprobado = true, fecha_aprobado = NOW()
             WHERE usuario_id = :usuario_id AND curso_id = :curso_id
               AND (aprobado IS NOT TRUE OR nota IS NULL OR nota < :nota)
             RETURNING id',
            ['nota' => $nota, 'usuario_id' => $usuarioId, 'curso_id' => $cursoId]
        );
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
        $titulo = trim($titulo);
        if ($titulo === '' || mb_strlen($titulo) > self::MAX_TITULO) {
            throw new InvalidValueFormatException('La evaluación necesita un título de hasta ' . self::MAX_TITULO . ' caracteres.');
        }
        if (empty($preguntas)) {
            throw new InvalidValueFormatException('La evaluación necesita al menos una pregunta.');
        }
        if (count($preguntas) > self::MAX_PREGUNTAS) {
            throw new InvalidValueFormatException('La evaluación puede tener hasta ' . self::MAX_PREGUNTAS . ' preguntas.');
        }
        $preguntasValidas = [];
        foreach (array_values($preguntas) as $posicion => $pregunta) {
            if (!is_array($pregunta)) {
                throw new InvalidValueFormatException('Pregunta ' . ($posicion + 1) . ': el formato no es válido.');
            }
            $preguntasValidas[] = $this->validarPregunta($pregunta, $posicion + 1);
        }

        $this->queryBuilder->transaccion(function () use ($cursoId, $titulo, $preguntasValidas, $idEvaluacion) {
            if ($idEvaluacion === null) {
                $idEvaluacion = $this->crearEvaluacion(['curso_id' => $cursoId, 'titulo' => $titulo]);
            } else {
                $this->actualizarEvaluacion($idEvaluacion, ['titulo' => $titulo]);
                $this->eliminarPreguntasDeEvaluacion($idEvaluacion); // las opciones se borran en cascada
            }

            // Reservar IDs para las preguntas y preparar los datos para insertarlas junto con sus opciones
            $idsPreguntas = $this->queryBuilder->reservarIds($this->tablePreguntas, count($preguntasValidas));

            $filasPreguntas = [];
            $filasOpciones = [];
            foreach ($preguntasValidas as $i => $pregunta) {
                $filasPreguntas[] = [
                    'id' => $idsPreguntas[$i],
                    'id_evaluacion' => $idEvaluacion,
                    'tipo' => $pregunta['tipo'],
                    'enunciado' => $pregunta['enunciado'],
                    'palabra_correcta' => $pregunta['palabra_correcta'],
                ];
                foreach ($pregunta['opciones'] as $opcion) {
                    // Todas las filas con las mismas columnas, para poder insertarlas juntas
                    $filasOpciones[] = [
                        'id_pregunta' => $idsPreguntas[$i],
                        'texto' => $opcion['texto'],
                        'es_correcta' => $opcion['es_correcta'],
                        'posicion_correcta' => $opcion['posicion_correcta'] ?? null,
                    ];
                }
            }

            if (
                !$this->queryBuilder->insertMany($this->tablePreguntas, $filasPreguntas)
                || !$this->queryBuilder->insertMany($this->tableOpciones, $filasOpciones)
            ) {
                throw new \RuntimeException('No se pudo guardar la evaluación.');
            }
        });
    }

    // Un campo de texto del formulario: si llega otra cosa (por ejemplo un array armado a mano) vale ''
    private function texto($valor): string
    {
        return is_string($valor) ? trim($valor) : '';
    }

    // Revisa una pregunta del formulario y la devuelve lista para guardar
    private function validarPregunta(array $pregunta, int $numero): array
    {
        $tipo = $this->texto($pregunta['tipo'] ?? '');
        if (!in_array($tipo, self::TIPOS, true)) {
            throw new InvalidValueFormatException("Pregunta {$numero}: el tipo no es válido.");
        }

        $opcionesForm = is_array($pregunta['opciones'] ?? null) ? array_values($pregunta['opciones']) : [];

        if ($tipo === 'completar') {
            $primera = is_array($opcionesForm[0] ?? null) ? $opcionesForm[0] : [];
            $frase = $this->texto($primera['enunciado'] ?? '');
            $palabra = $this->texto($primera['respuesta_correcta'] ?? '');
            if ($frase === '' || $palabra === '') {
                throw new InvalidValueFormatException("Pregunta {$numero}: completá la frase y la palabra correcta.");
            }
            if (!preg_match('/_+/', $frase)) {
                throw new InvalidValueFormatException("Pregunta {$numero}: la frase debe incluir al menos un guion bajo (_) para indicar dónde completar.");
            }
            if (mb_strlen($frase) > self::MAX_TEXTO || mb_strlen($palabra) > self::MAX_PALABRA) {
                throw new InvalidValueFormatException("Pregunta {$numero}: la frase o la palabra correcta son demasiado largas.");
            }
            return ['tipo' => $tipo, 'enunciado' => $frase, 'palabra_correcta' => $palabra, 'opciones' => []];
        }

        $enunciado = $this->texto($pregunta['enunciado'] ?? '');
        $textos = array_map(fn($opcion) => $this->texto(is_array($opcion) ? ($opcion['texto'] ?? '') : ''), $opcionesForm);
        if ($enunciado === '' || count($textos) < 2 || in_array('', $textos, true)) {
            throw new InvalidValueFormatException("Pregunta {$numero}: necesita un enunciado y al menos dos opciones completas.");
        }
        $largos = array_filter([$enunciado, ...$textos], fn($t) => mb_strlen($t) > self::MAX_TEXTO);
        if ($largos || count($textos) > 20) {
            throw new InvalidValueFormatException("Pregunta {$numero}: los textos pueden tener hasta " . self::MAX_TEXTO . " caracteres y hay un máximo de 20 opciones.");
        }

        $opciones = [];
        if ($tipo === 'multiple-choice') {
            $correcta = $pregunta['correcta'] ?? null;
            if (!is_string($correcta) || !ctype_digit($correcta) || !isset($textos[(int) $correcta])) {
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
