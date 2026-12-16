<?php

namespace PAW\src\App\Controlador;

use PAW\src\Core\Controlador;
use PAW\src\App\Modelos\ColeccionEvaluacion;
use PAW\src\Core\Exceptions\InvalidValueFormatException;

class ControladorEvaluacion extends Controlador
{
    public ?string $modelo = ColeccionEvaluacion::class;


    public function agregarEvaluacion()
    {
        if (!$this->validarAdmin()) {
            $this->redireccionarAtrasConError('⚠️ Acceso no autorizado');
            return;
        }

        $idCurso = $this->request->id('curso');

        $this->renderTwig('agregar-evaluacion.twig', compact('idCurso'));
    }


    public function procesarAgregarEvaluacion()
    {
        if (!$this->validarAdmin()) {
            $this->redireccionarAtrasConError('⚠️ Acceso no autorizado');
        }

        $idCurso = $this->request->id('id_curso');
        if (!$this->modeloInstancia->buscarPorId($idCurso)) {
            $this->redireccionarConError('/cursos', '⚠️ El curso solicitado no existe');
        }
        if ($this->modeloInstancia->obtenerEvaluacionPorCurso((string) $idCurso)) {
            $this->redireccionarConError("/curso?id={$idCurso}", '⚠️ El curso ya tiene una evaluación. Editala en lugar de crear otra.');
        }
        try {
            $this->modeloInstancia->guardarCompleta(
                $idCurso,
                $this->request->texto('titulo'),
                $this->preguntasDelFormulario()
            );
        } catch (InvalidValueFormatException $e) {
            $this->redireccionarAtrasConError('⚠️ ' . $e->getMessage());
        }

        $this->redireccionarConExito("/curso?id={$idCurso}", '✅ Evaluación creada exitosamente');
    }

    private function preguntasDelFormulario(): array
    {
        $preguntas = $this->request->get('preguntas');
        return is_array($preguntas) ? $preguntas : [];
    }

    public function resolverEvaluacion()
    {
        $this->validarSesion();

        $idCurso = $this->request->id('curso');

        if (!$idCurso) {
            $this->redireccionarAtrasConError('⚠️ ID de curso no proporcionado');
            return;
        }

        // Verificar si el curso existe
        $curso = $this->modeloInstancia->buscarPorId($idCurso);
        if (!$curso) {
            $this->redireccionarConError('/cursos', '⚠️ El curso solicitado no existe');
            return;
        }

        $usuarioId = $_SESSION["usuario"]["id"];
        if (!$this->modeloInstancia->existeInscripcion($usuarioId, $idCurso)) {
            $this->redireccionar("/curso?id=" . urlencode($idCurso));
            exit;
        }
        $this->impedirSiYaAprobo($usuarioId, $idCurso);

        $evaluacion = $this->modeloInstancia->obtenerEvaluacionConPreguntasPorCurso($idCurso);


        if (!$evaluacion || empty($evaluacion['preguntas'])) {
            $this->redireccionarAtrasConError('⚠️ No se encontró una evaluación para este curso');
            return;
        }

        foreach ($evaluacion['preguntas'] as &$pregunta) {
            if (in_array($pregunta['tipo'], ['multiple-choice', 'ordenar'], true)) {
                shuffle($pregunta['opciones']);
            }

            if ($pregunta['tipo'] === 'completar') {
                $pregunta['enunciadoPartes'] = preg_split('/_+/', $pregunta['enunciado'])
                    ?: [$pregunta['enunciado']];
            }
        }
        unset($pregunta);

        $this->renderTwig('resolver-evaluacion.twig', compact('idCurso', 'evaluacion'));
    }

    public function procesarResolverEvaluacion()
    {
        $this->validarSesion();

        $idCurso = $this->request->id('id_curso');

        if (!$idCurso) {
            $this->redireccionarAtrasConError('⚠️ Curso no especificado');
            return;
        }

        $usuarioId = $_SESSION["usuario"]["id"];
        if (!$this->modeloInstancia->existeInscripcion($usuarioId, $idCurso)) {
            $this->redireccionar("/curso?id=" . urlencode($idCurso));
            exit;
        }
        $this->impedirSiYaAprobo($usuarioId, $idCurso);

        $evaluacion = $this->modeloInstancia->obtenerEvaluacionConPreguntasPorCurso($idCurso);
        if (!$evaluacion || empty($evaluacion['preguntas'])) {
            $this->redireccionarAtrasConError('⚠️ No se pudo obtener la evaluación');
        }

        $respuestas = $this->request->get('respuestas');
        $resultado = $this->modeloInstancia->corregir($evaluacion, is_array($respuestas) ? $respuestas : []);

        // Solo se registra la nota si aprobó
        if ($resultado['aprobado']) {
            $this->modeloInstancia->guardarAprobacion($usuarioId, $idCurso, $resultado['puntuacion']);
        }

        $_SESSION['resultado_evaluacion'] = $resultado + [
            'curso_id' => $idCurso,
            'evaluacion_titulo' => $evaluacion['titulo'],
        ];

        $this->redireccionar("/resultado-evaluacion");
        exit;
    }

    // Una evaluación aprobada no se vuelve a rendir: se controla en el servidor (al mostrarla
    // y al recibir las respuestas), no solo ocultando el botón, porque el POST se puede mandar a mano.
    private function impedirSiYaAprobo(int $usuarioId, int $idCurso): void
    {
        $aprobada = $this->modeloInstancia->obtenerInscripcionAprobada($usuarioId, $idCurso);
        if ($aprobada) {
            $this->redireccionarConExito(
                "/curso?id={$idCurso}",
                "✅ Ya aprobaste esta evaluación con {$aprobada['nota']}/10. Podés descargar tu certificado."
            );
        }
    }

    public function resultadoEvaluacion()
    {
        $this->validarSesion();
        $resultado = $_SESSION['resultado_evaluacion'] ?? null;
        unset($_SESSION['resultado_evaluacion']);
        $this->renderTwig('resultados.twig', compact('resultado'));
    }

    public function descargarCertificado()
    {
        $this->validarSesion();

        $idCurso = $this->request->id('curso');
        if (!$idCurso) {
            $this->redireccionarAtrasConError('⚠️ Curso no especificado');
            return;
        }

        $usuarioId = $_SESSION['usuario']['id'];
        $nombreUsuario = $_SESSION['usuario']['nombre'];

        $inscripcion = $this->modeloInstancia->obtenerInscripcionAprobada($usuarioId, $idCurso);

        if (!$inscripcion) {
            $this->redireccionarAtrasConError('⚠️ No se encontró un certificado aprobado para este curso.');
            return;
        }

        $certificado = [
            'nombre_estudiante' => $nombreUsuario,
            'curso_titulo' => $inscripcion['curso_titulo'],
            'nota' => $inscripcion['nota'],
            'fecha_aprobado' => date('d/m/Y', strtotime($inscripcion['fecha_aprobado'])),
            'curso_id' => $idCurso
        ];

        $this->renderTwig('certificado.twig', compact('certificado'));
    }

    public function editarEvaluacion()
    {
        if (!$this->validarAdmin()) {
            $this->redireccionarAtrasConError('⚠️ Acceso no autorizado');
        }

        $idCurso = $this->request->id('curso');
        if (!$idCurso) {
            $this->redireccionarAtrasConError('⚠️ ID del curso no especificado');
            return;
        }

        // Verificar si el curso existe
        $curso = $this->modeloInstancia->buscarPorId($idCurso);
        if (!$curso) {
            $this->redireccionarConError('/cursos', '⚠️ El curso solicitado no existe');
            return;
        }

        $evaluacion = $this->modeloInstancia->obtenerEvaluacionConPreguntasPorCurso($idCurso);
        if (!$evaluacion) {
            $this->redireccionarAtrasConError('⚠️ No se encontró una evaluación para este curso para editar.');
            return;
        }

        $this->renderTwig('editar-evaluacion.twig', compact('idCurso', 'evaluacion'));
    }

    public function procesarEditarEvaluacion()
    {
        if (!$this->validarAdmin()) {
            $this->redireccionarAtrasConError('⚠️ Acceso no autorizado');
        }

        $idCurso = $this->request->id('id_curso');
        $evaluacion = $this->modeloInstancia->obtenerEvaluacionPorCurso((string) $idCurso);
        if (!$evaluacion) {
            $this->redireccionarConError('/cursos', '⚠️ No se encontró la evaluación a editar');
        }

        try {
            $this->modeloInstancia->guardarCompleta(
                $idCurso,
                $this->request->texto('titulo'),
                $this->preguntasDelFormulario(),
                (int) $evaluacion['id']
            );
        } catch (InvalidValueFormatException $e) {
            $this->redireccionarAtrasConError('⚠️ ' . $e->getMessage());
        }

        $this->redireccionarConExito("/curso?id={$idCurso}", '✅ Evaluación editada y guardada exitosamente');
    }
}
