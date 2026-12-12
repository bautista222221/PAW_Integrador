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
        $cursoId = (int) $this->request->get('curso_id');

        if (!$this->modeloInstancia->existeCurso($cursoId)) {
            $this->redireccionarConError('/cursos', '⚠️ El curso solicitado no existe');
        }

        if ($this->modeloInstancia->existeInscripcion($usuarioId, $cursoId)) {
            $this->redireccionarAtrasConError('⚠️ Ya estás inscripto en este curso');
            return;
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

        $idCurso = (int) $this->request->get('curso');
        if (!$this->modeloInstancia->existeCurso($idCurso)) {
            $this->redireccionarConError('/cursos', '⚠️ El curso solicitado no existe');
            return;
        }

        $total = $this->modeloInstancia->contarInscriptosPorCurso($idCurso);

        $titulo = "Inscriptos en el curso";
        $this->renderTwig('inscriptos-total.twig', compact('idCurso', 'total'));
    }

    // Lista con los inscriptos al curso
    public function listarInscriptos()
    {
        if (!$this->validarAdmin()) {
            $this->redireccionarConError('/login', '⚠️ Acceso no autorizado');
            return;
        }

        $idCurso = (int) $this->request->get('id');
        if (!$this->modeloInstancia->existeCurso($idCurso)) {
            $this->redireccionarConError('/cursos', '⚠️ El curso solicitado no existe');
            return;
        }

        $inscriptos = $this->modeloInstancia->obtenerNombreInscriptosPorCurso($idCurso);
        $titulo = "Listado de inscriptos";
        $this->renderTwig('inscriptos-lista.twig', compact('idCurso', 'inscriptos'));
    }
}
