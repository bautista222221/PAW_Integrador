<?php

namespace PAW\src\App\Controlador;

use PAW\src\Core\Controlador;
use PAW\src\App\Modelos\ColeccionInscripcion;

class ControladorInscripcion extends Controlador
{
    public ?string $modelo = ColeccionInscripcion::class;

    public function validarAdmin(): bool
    {
        if (!isset($_SESSION['usuario'])) {
            return false;
        }
        return $_SESSION['usuario']['tipo_usuario'] === 'admin';
    }

    public function inscribir()
    {
        if (!isset($_SESSION['usuario'])) {
            $this->redireccionarConError('/login', '⚠️ Debes iniciar sesión para inscribirte');
            return;
        }

        $usuarioId = $_SESSION['usuario']['id'];
        $cursoId = $_POST['curso_id'] ?? null;

        if (!$cursoId) {
            $this->redireccionarAtrasConError('⚠️ Curso no especificado');
            return;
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

        $idCurso = $_GET['curso'] ?? null;
        if (!$idCurso) {
            $this->redireccionarAtrasConError('ID de curso no especificado');
            return;
        }

        // Verificar si el curso existe
        $curso = current($this->modeloInstancia->queryBuilder->select('cursos', ['id' => $idCurso]));
        if (!$curso) {
            $this->redireccionarConError('/cursos', '⚠️ El curso solicitado no existe');
            return;
        }

        $total = $this->modeloInstancia->contarInscriptosPorCurso($idCurso);

        $titulo = "Inscriptos en el curso";
        require $this->viewsDir . 'inscriptos-total.view.php';
    }

    // Lista con los inscriptos al curso
    public function listarInscriptos()
    {
        if (!$this->validarAdmin()) {
            $this->redireccionarConError('/login', '⚠️ Acceso no autorizado');
            return;
        }

        $idCurso = $_GET['id'] ?? null;
        if (!$idCurso) {
            $this->redireccionarAtrasConError('ID de curso no especificado');
            return;
        }

        // Verificar si el curso existe
        $curso = current($this->modeloInstancia->queryBuilder->select('cursos', ['id' => $idCurso]));
        if (!$curso) {
            $this->redireccionarConError('/cursos', '⚠️ El curso solicitado no existe');
            return;
        }

        $inscriptos = $this->modeloInstancia->obtenerNombreInscriptosPorCurso($idCurso);
        $titulo = "Listado de inscriptos";
        require $this->viewsDir . 'inscriptos-lista.view.php';
    }
}

