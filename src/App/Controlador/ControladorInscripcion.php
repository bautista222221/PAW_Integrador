<?php

namespace PAW\src\App\Controlador;

use PAW\src\Core\Controlador;
use PAW\src\App\Modelos\ColeccionInscripcion;

class ControladorInscripcion extends Controlador
{
    public ?string $modelo = ColeccionInscripcion::class;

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

    // Cursos aprobados por el usuario, para mostrar sus certificados
    public function obtenerAprobadasPorUsuario(int $usuarioId): array
    {
        $sql = "SELECT i.nota, i.fecha_aprobado, c.titulo AS curso_titulo, c.id AS curso_id
                FROM inscripciones i
                JOIN cursos c ON i.curso_id = c.id
                WHERE i.usuario_id = :usuario_id AND i.aprobado = true
                ORDER BY i.fecha_aprobado DESC";

        return $this->queryBuilder->selectRaw($sql, ['usuario_id' => $usuarioId]);
    }
}
