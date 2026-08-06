<?php

namespace PAW\src\App\Modelos;

use PAW\src\Core\Modelo;

/**
 * ColeccionStats — Modelo de estadísticas para el Dashboard de Administración.
 *
 * Agrupa todas las queries de agregación necesarias para el panel.
 * Cada método ejecuta una consulta SQL sobre la BD PostgreSQL en nube
 * y retorna datos listos para serializar como JSON.
 */
class ColeccionStats extends Modelo
{
    // -------------------------------------------------------------------------
    // KPIs: métricas simples (conteos globales)
    // -------------------------------------------------------------------------

    /**
     * Total de usuarios registrados en la plataforma.
     */
    public function contarUsuarios(): int
    {
        $resultado = $this->queryBuilder->selectRaw(
            'SELECT COUNT(*) as total FROM usuarios',
            []
        );
        return (int)($resultado[0]['total'] ?? 0);
    }

    /**
     * Total de cursos creados en la plataforma.
     */
    public function contarCursos(): int
    {
        $resultado = $this->queryBuilder->selectRaw(
            'SELECT COUNT(*) as total FROM cursos',
            []
        );
        return (int)($resultado[0]['total'] ?? 0);
    }

    /**
     * Total de evaluaciones aprobadas (inscripciones con aprobado = true).
     */
    public function contarEvaluacionesAprobadas(): int
    {
        $resultado = $this->queryBuilder->selectRaw(
            'SELECT COUNT(*) as total FROM inscripciones WHERE aprobado = true',
            []
        );
        return (int)($resultado[0]['total'] ?? 0);
    }

    /**
     * Total de tickets de soporte enviados.
     * Los cuenta parseando el archivo log dedicado de soporte,
     * integrando el sistema de logs del proyecto con el dashboard.
     */
    public function contarTicketsSoporte(): int
    {
        $logPath = __DIR__ . '/../../../log/soporte_tickets.log';
        if (!file_exists($logPath)) {
            return 0;
        }
        $contenido = file_get_contents($logPath);
        // Cada ticket tiene una línea separadora "==="
        $matches = preg_match_all('/^={10,}/m', $contenido);
        // Cada ticket genera 2 separadores (inicio y fin), dividimos por 2
        return (int)floor($matches / 2);
    }

    // -------------------------------------------------------------------------
    // Datos para gráficos
    // -------------------------------------------------------------------------

    /**
     * Inscriptos por curso — para gráfico de barras.
     * Retorna labels (títulos de cursos) y data (cantidad de inscriptos).
     */
    public function inscriptosPorCurso(): array
    {
        $sql = "SELECT c.titulo, COUNT(i.id) as total
                FROM cursos c
                LEFT JOIN inscripciones i ON i.curso_id = c.id
                GROUP BY c.id, c.titulo
                ORDER BY total DESC";

        $filas = $this->queryBuilder->selectRaw($sql, []);

        $labels = [];
        $data   = [];
        foreach ($filas as $fila) {
            $labels[] = $fila['titulo'];
            $data[]   = (int)$fila['total'];
        }

        return compact('labels', 'data');
    }

    /**
     * Distribución de resultados de evaluaciones — para gráfico de dona.
     * Retorna aprobados vs. no aprobados.
     */
    public function distribucionResultados(): array
    {
        $sql = "SELECT
                    COUNT(CASE WHEN aprobado = true THEN 1 END) as aprobados,
                    COUNT(CASE WHEN aprobado IS NULL OR aprobado = false THEN 1 END) as no_aprobados
                FROM inscripciones";

        $fila = $this->queryBuilder->selectRaw($sql, []);
        $aprobados    = (int)($fila[0]['aprobados']    ?? 0);
        $noAprobados  = (int)($fila[0]['no_aprobados'] ?? 0);

        return [
            'labels' => ['Aprobados', 'No aprobados'],
            'data'   => [$aprobados, $noAprobados],
        ];
    }

    /**
     * Progreso promedio completado por curso — para gráfico de barras.
     * Calcula el porcentaje de módulos completados en cada curso
     * sobre todos los usuarios.
     */
    public function progresoPromedioPorCurso(): array
    {
        $sql = "SELECT c.titulo,
                    ROUND(
                        COALESCE(
                            AVG(CASE WHEN p.completado = true THEN 100 ELSE 0 END),
                            0
                        )
                    ) as promedio
                FROM cursos c
                JOIN modulos m ON m.curso_id = c.id
                LEFT JOIN progresos p ON p.modulo_id = m.id
                GROUP BY c.id, c.titulo
                ORDER BY promedio DESC";

        $filas = $this->queryBuilder->selectRaw($sql, []);

        $labels = [];
        $data   = [];
        foreach ($filas as $fila) {
            $labels[] = $fila['titulo'];
            $data[]   = (int)$fila['promedio'];
        }

        return compact('labels', 'data');
    }

    /**
     * Nuevos usuarios registrados por día (últimos 30 días) — para gráfico de línea.
     * Se agrupa por día en lugar de mes para que sea útil incluso en proyectos
     * de prueba donde todos los usuarios se registraron en fechas cercanas.
     */
    public function registrosPorDia(): array
    {
        $sql = "SELECT TO_CHAR(fecha_creacion, 'DD/MM') as dia, COUNT(*) as total
                FROM usuarios
                WHERE fecha_creacion >= NOW() - INTERVAL '30 days'
                GROUP BY TO_CHAR(fecha_creacion, 'DD/MM'), DATE(fecha_creacion)
                ORDER BY DATE(fecha_creacion) ASC";

        $filas = $this->queryBuilder->selectRaw($sql, []);

        // Si no hay datos en los últimos 30 días, mostrar todos los días con datos
        if (empty($filas)) {
            $sql = "SELECT TO_CHAR(fecha_creacion, 'DD/MM') as dia, COUNT(*) as total
                    FROM usuarios
                    GROUP BY TO_CHAR(fecha_creacion, 'DD/MM'), DATE(fecha_creacion)
                    ORDER BY DATE(fecha_creacion) ASC
                    LIMIT 30";
            $filas = $this->queryBuilder->selectRaw($sql, []);
        }

        $labels = [];
        $data   = [];
        foreach ($filas as $fila) {
            $labels[] = $fila['dia'];
            $data[]   = (int)$fila['total'];
        }

        return compact('labels', 'data');
    }
}
