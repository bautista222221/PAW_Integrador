<?php

namespace PAW\src\App\Controlador;

use PAW\src\Core\Controlador;
use PAW\src\App\Modelos\ColeccionInscripcion;

class ControladorInscripcion extends Controlador
{
    public ?string $modelo = ColeccionInscripcion::class;


    public function inscribir()
    {
        $this->validarSesion();

        $usuarioId = $_SESSION['usuario']['id'];
        $cursoId = $this->request->id('curso_id');

        if (!$this->modeloInstancia->existeCurso($cursoId)) {
            $this->redireccionarConError('/cursos', '⚠️ El curso solicitado no existe');
        }

        if ($this->modeloInstancia->existeInscripcion($usuarioId, $cursoId)) {
            $this->redireccionarAtrasConError('⚠️ Ya estás inscripto en este curso');
            return;
        }

        if (!$this->modeloInstancia->cursoActivo($cursoId)) {
            $this->redireccionarConError('/cursos', '⚠️ Este curso está archivado y no admite inscripciones nuevas.');
        }

        $datos = [
            'usuario_id' => $usuarioId,
            'curso_id' => $cursoId,
            'fecha_inscripcion' => date('Y-m-d')
        ];

        $this->modeloInstancia->crearInscripcion($datos);

        $this->redireccionarConExito("/curso?id={$cursoId}", '✅ Inscripción exitosa');
    }


    // Muestra la cantidad total de inscriptos por curso
    public function cantidadInscriptos()
    {
        if (!$this->validarAdmin()) {
            $this->redireccionarConError('/login', '⚠️ Acceso no autorizado');
            return;
        }

        $idCurso = $this->request->id('curso');
        if (!$this->modeloInstancia->existeCurso($idCurso)) {
            $this->redireccionarConError('/cursos', '⚠️ El curso solicitado no existe');
            return;
        }

        $total = $this->modeloInstancia->contarInscriptosPorCurso($idCurso);

        $this->renderTwig('inscriptos-total.twig', compact('idCurso', 'total'));
    }

    // Lista con los inscriptos al curso
    public function listarInscriptos()
    {
        if (!$this->validarAdmin()) {
            $this->redireccionarConError('/login', '⚠️ Acceso no autorizado');
            return;
        }

        $idCurso = $this->request->id('id');
        if (!$this->modeloInstancia->existeCurso($idCurso)) {
            $this->redireccionarConError('/cursos', '⚠️ El curso solicitado no existe');
            return;
        }

        $inscriptos = $this->modeloInstancia->obtenerNombreInscriptosPorCurso($idCurso);
        $this->renderTwig('inscriptos-lista.twig', compact('idCurso', 'inscriptos'));
    }
}
