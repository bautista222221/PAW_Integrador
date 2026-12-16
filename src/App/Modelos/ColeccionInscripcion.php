<?php

namespace PAW\src\App\Modelos;

use PAW\src\Core\Modelo;

class ColeccionInscripcion extends Modelo
{
    public $table = 'inscripciones';

    public function existeCurso(int $cursoId): bool
    {
        return !empty($this->queryBuilder->select('cursos', ['id' => $cursoId]));
    }

    // Solo se puede inscribir a cursos activos (no archivados)
    public function cursoActivo(int $cursoId): bool
    {
        return !empty($this->queryBuilder->selectRaw(
            'SELECT 1 FROM cursos WHERE id = :id AND activo',
            ['id' => $cursoId]
        ));
    }

    public function contarInscriptosPorCurso(int $cursoId): int
    {
        $resultados = $this->queryBuilder->select($this->table, ['curso_id' => $cursoId]);
        return count($resultados);
    }

    public function existeInscripcion($usuarioId, $cursoId): bool
    {
        $resultados = $this->queryBuilder->select('inscripciones', [
            'usuario_id' => $usuarioId,
            'curso_id' => $cursoId
        ]);

        return !empty($resultados);
    }

    public function crearInscripcion(array $datos): bool
    {
        return $this->queryBuilder->insert('inscripciones', $datos);
    }

    public function obtenerNombreInscriptosPorCurso($cursoId): array
    {
        $sql = "
            SELECT i.*, u.nombre 
            FROM inscripciones i
            JOIN usuarios u ON i.usuario_id = u.id
            WHERE i.curso_id = :curso_id
        ";

        $parametros = ['curso_id' => $cursoId];

        return $this->queryBuilder->selectRaw($sql, $parametros);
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
