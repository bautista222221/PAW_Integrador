<?php

namespace PAW\src\App\Modelos;

use PAW\src\Core\Modelo;
use PAW\src\App\Modelos\Curso;
use PAW\src\App\Modelos\Modulo;
use PAW\src\Core\Exceptions\InvalidValueFormatException;

class ColeccionCursos extends Modelo
{
    public $table = 'cursos';

    public function get($id)
    {
        $curso = new Curso;
        $curso->setQueryBuilder($this->queryBuilder);
        $curso->load($id);
        return $curso;
    }

    public function getAll()
    {
        $cursos = $this->queryBuilder->select($this->table);
        $coleccionCursos = [];
        foreach ($cursos as $curso) {
            $nuevoCurso = new Curso;
            $nuevoCurso->set($curso);
            $coleccionCursos[] = $nuevoCurso;
        }
        return $coleccionCursos;
    }

    public function crear($datos)
    {
        return $this->queryBuilder->insertConReturnId($this->table, $datos);
    }

    public function guardarTema($tema)
    {
        return $this->queryBuilder->insert("temas", $tema);
    }

    public function guardarModulos(array $datos)
    {
        return $this->queryBuilder->insert("modulos", $datos);
    }

    public function getModulosCurso($idCurso)
    {
        return $this->queryBuilder->select("modulos", ["curso_id" => $idCurso]);
    }

    public function getTemasCurso($idCurso)
    {
        return $this->queryBuilder->select("temas", ["curso_id" => $idCurso]);
    }

    public function getModulo($idModulo)
    {
        return current($this->queryBuilder->select("modulos", ["id" => $idModulo]));
    }

    public function getEvaluacion($idCurso)
    {
        return $this->queryBuilder->select("evaluaciones", ["curso_id" => $idCurso]);
    }

    public function marcarCompletado($moduloId, $cursoId, $usuarioId)
    {
        $datosProgreso = [
            "completado" => true,
            "fecha_completado" => date("Y-m-d H:i:s")
        ];
        return $this->queryBuilder->update("progresos", $datosProgreso, ["modulo_id" => $moduloId, "curso_id" => $cursoId, "usuario_id" => $usuarioId]);
    }

    public function existeProgreso($usuarioId, $cursoId, $moduloId)
    {
        $datos = $this->queryBuilder->select("progresos", ["curso_id" => $cursoId, "usuario_id" => $usuarioId, "modulo_id" => $moduloId]);
        return !empty($datos);
    }

    public function estaCompletado($usuarioId, $cursoId, $moduloId)
    {
        $datos = current($this->queryBuilder->select("progresos", ["curso_id" => $cursoId, "usuario_id" => $usuarioId, "modulo_id" => $moduloId]));
        return $datos["completado"];
    }

    public function crearProgreso($usuarioId, $cursoId, $moduloId)
    {
        $datosProgreso = [
            "usuario_id" => $usuarioId,
            "curso_id" => $cursoId,
            "modulo_id" => $moduloId,
            "completado" => false
        ];
        $this->queryBuilder->insert("progresos", $datosProgreso);
    }

    public function getProgresosUsuarioCurso($usuarioId, $cursoId)
    {
        return $this->queryBuilder->select("progresos", ["curso_id" => $cursoId, "usuario_id" => $usuarioId]);
    }

    public function guardarComentario($comentario)
    {
        return $this->queryBuilder->insert("comentarios", $comentario);
    }

    public function getComentariosCurso($idCurso)
    {
        $sql = "SELECT c.*, u.nombre as usuario_nombre 
                FROM comentarios c 
                JOIN usuarios u ON c.usuario_id = u.id 
                WHERE c.curso_id = :curso_id 
                ORDER BY c.fecha_creacion DESC";
        return $this->queryBuilder->selectRaw($sql, ["curso_id" => $idCurso]);
    }

    public function existeInscripcion($usuarioId, $cursoId): bool
    {
        $resultados = $this->queryBuilder->select('inscripciones', [
            'usuario_id' => $usuarioId,
            'curso_id' => $cursoId
        ]);

        return !empty($resultados);
    }



    //================================================================================================================

    // Traer datos de un curso especifico

    //==================================================================================================================
    public function getCursoCompleto(int $cursoId, int $usuarioId): array
    {

        $resultado = [];
        $sqlCurso = "SELECT c.*, 
                     EXISTS(SELECT 1 FROM inscripciones i WHERE i.usuario_id = :uid AND i.curso_id = :cid) as inscripto,
                     EXISTS(SELECT 1 FROM evaluaciones e WHERE e.curso_id = :cid2) as tiene_evaluacion
                     FROM cursos c WHERE c.id = :cid3";
        $cursoData = $this->queryBuilder->selectRaw($sqlCurso, [
            'uid' => $usuarioId,
            'cid' => $cursoId,
            'cid2' => $cursoId,
            'cid3' => $cursoId
        ]);
        $resultado['curso'] = !empty($cursoData) ? $cursoData[0] : null;

        $sqlModulos = "SELECT m.*, 
                       COALESCE(p.completado, false) as completado,
                       p.id as progreso_id
                       FROM modulos m
                       LEFT JOIN progresos p ON p.modulo_id = m.id AND p.curso_id = :cid AND p.usuario_id = :uid
                       WHERE m.curso_id = :cid2
                       ORDER BY m.id";
        $resultado['modulos'] = $this->queryBuilder->selectRaw($sqlModulos, [
            'cid' => $cursoId,
            'uid' => $usuarioId,
            'cid2' => $cursoId
        ]);

        $resultado['temas'] = $this->queryBuilder->select('temas', ['curso_id' => $cursoId]);

        $sqlComentarios = "SELECT c.*, u.nombre as usuario_nombre 
                          FROM comentarios c 
                          JOIN usuarios u ON c.usuario_id = u.id 
                          WHERE c.curso_id = :curso_id 
                          ORDER BY c.fecha_creacion DESC";
        $resultado['comentarios'] = $this->queryBuilder->selectRaw($sqlComentarios, ['curso_id' => $cursoId]);

        return $resultado;
    }

    public function getCursosActivosUsuario($usuarioId)
    {
        $sql = "SELECT c.* 
                FROM cursos c 
                JOIN inscripciones i ON c.id = i.curso_id 
                WHERE i.usuario_id = :usuario_id";
        $cursos = $this->queryBuilder->selectRaw($sql, ["usuario_id" => $usuarioId]);

        $coleccionCursos = [];
        foreach ($cursos as $curso) {
            $nuevoCurso = new Curso;
            $nuevoCurso->set($curso);
            $coleccionCursos[] = $nuevoCurso;
        }
        return $coleccionCursos;
    }

    public function actualizarCurso(int $idCurso, array $datos): bool
    {
        return $this->queryBuilder->update('cursos', $datos, ['id' => $idCurso]);
    }

    public function eliminarTemasCurso(int $idCurso): bool
    {
        return $this->queryBuilder->delete('temas', ['curso_id' => $idCurso]);
    }

    public function actualizarModulo(int $idModulo, array $datos): bool
    {
        return $this->queryBuilder->update('modulos', $datos, ['id' => $idModulo]);
    }

    public function eliminarModulosCursoExcepto(int $idCurso, array $idsPreservados): bool
    {
        if (empty($idsPreservados)) {
            $this->queryBuilder->delete('progresos', ['curso_id' => $idCurso]);
            return $this->queryBuilder->delete('modulos', ['curso_id' => $idCurso]);
        }

        $modulos = $this->getModulosCurso($idCurso);
        $idsAEliminar = [];
        foreach ($modulos as $mod) {
            if (!in_array($mod['id'], $idsPreservados)) {
                $idsAEliminar[] = (int)$mod['id'];
            }
        }

        if (empty($idsAEliminar)) {
            return true;
        }

        foreach ($idsAEliminar as $modId) {
            $this->queryBuilder->delete('progresos', ['modulo_id' => $modId]);
            $this->queryBuilder->delete('modulos', ['id' => $modId]);
        }

        return true;
    }

    // ---------- Alta y edición completas ----------

    // Valida el curso y sus módulos con las reglas de las entidades Curso y Modulo
    public function validar(array $datosCurso, array $modulos): void
    {
        (new Curso)->set($datosCurso);

        foreach ($modulos as $posicion => $modulo) {
            try {
                (new Modulo)->set([
                    'titulo' => $modulo['titulo'],
                    'descripcion' => $modulo['descripcion'],
                    'url' => $modulo['url'],
                ]);
            } catch (InvalidValueFormatException $e) {
                throw new InvalidValueFormatException('Módulo ' . ($posicion + 1) . ': ' . $e->getMessage());
            }
        }
    }

    // Guarda el curso, sus temas y sus módulos: se guarda todo o nada
    public function crearCompleto(array $datosCurso, array $temas, array $modulos): int
    {
        $this->validar($datosCurso, $modulos);

        return $this->queryBuilder->transaccion(function () use ($datosCurso, $temas, $modulos) {
            $cursoId = (int) $this->crear($datosCurso);
            $this->guardarTemas($cursoId, $temas);

            foreach ($modulos as $posicion => $modulo) {
                $this->guardarModulos($this->datosModulo($cursoId, $modulo, $posicion));
            }
            return $cursoId;
        });
    }

    public function actualizarCompleto(int $cursoId, array $datosCurso, array $temas, array $modulos): void
    {
        $this->validar($datosCurso, $modulos);

        $this->queryBuilder->transaccion(function () use ($cursoId, $datosCurso, $temas, $modulos) {
            $this->actualizarCurso($cursoId, $datosCurso);

            $this->eliminarTemasCurso($cursoId);
            $this->guardarTemas($cursoId, $temas);

            // Los módulos que ya no están en el formulario se borran
            $idsQueQuedan = array_filter(array_column($modulos, 'id'));
            $this->eliminarModulosCursoExcepto($cursoId, $idsQueQuedan);

            foreach ($modulos as $posicion => $modulo) {
                $datos = $this->datosModulo($cursoId, $modulo, $posicion);
                if ($modulo['id']) {
                    $this->actualizarModulo($modulo['id'], $datos);
                } else {
                    $this->guardarModulos($datos);
                }
            }
        });
    }

    private function guardarTemas(int $cursoId, array $temas): void
    {
        foreach ($temas as $tema) {
            if (trim($tema) !== '') {
                $this->guardarTema(['curso_id' => $cursoId, 'titulo' => trim($tema)]);
            }
        }
    }

    private function datosModulo(int $cursoId, array $modulo, int $posicion): array
    {
        return [
            'curso_id' => $cursoId,
            'titulo' => trim($modulo['titulo']),
            'descripcion' => trim($modulo['descripcion']),
            'tipo' => $this->detectarTipoRecurso($modulo['url']),
            'url' => $modulo['url'],
            'orden' => $posicion + 1,
        ];
    }

    // Decide cómo se va a mostrar el módulo según su link o archivo
    private function detectarTipoRecurso(string $url): string
    {
        if ($url === '') {
            return 'vacio';
        }

        if (str_contains($url, 'youtube.com/watch?v=') || str_contains($url, 'youtu.be/')) {
            return 'youtube';
        }

        $ruta = parse_url($url, PHP_URL_PATH) ?? '';
        $extension = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));

        if ($extension === 'pdf') {
            return 'pdf';
        }
        if (in_array($extension, ['mp3', 'wav', 'ogg'])) {
            return 'audio';
        }
        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            return 'imagen';
        }

        return str_starts_with($url, '/uploads/') ? 'archivo' : 'url';
    }
}
