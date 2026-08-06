<?php

namespace PAW\src\App\Controlador;

use PAW\src\Core\Controlador;
use PAW\src\App\Modelos\ColeccionStats;

/**
 * ControladorDashboard — Panel de estadísticas para administradores.
 *
 * Expone:
 *   - GET /dashboard          → vista HTML del panel
 *   - GET /api/stats          → JSON con los 4 KPIs principales
 *   - GET /api/inscriptos-por-curso     → JSON para gráfico de barras
 *   - GET /api/distribucion-resultados  → JSON para gráfico de dona
 *   - GET /api/progreso-promedio        → JSON para gráfico de barras
 *   - GET /api/registros-por-mes        → JSON para gráfico de línea
 *
 * Todos los endpoints verifican que el usuario sea admin antes de responder.
 * Cada acceso queda registrado en Monolog.
 */
class ControladorDashboard extends Controlador
{
    public ?string $modelo = ColeccionStats::class;

    // -------------------------------------------------------------------------
    // Verificaciones de acceso
    // -------------------------------------------------------------------------

    /**
     * Verifica que el usuario esté logueado y sea administrador.
     */
    private function esAdmin(): bool
    {
        return isset($_SESSION['usuario'])
            && ($_SESSION['usuario']['tipo_usuario'] ?? '') === 'admin';
    }

    /**
     * Responde con un JSON de error 403 y detiene la ejecución.
     * Se usa en los endpoints de la API para no redirigir (sería incorrecto
     * en una respuesta esperada como JSON).
     */
    private function responderError403(): void
    {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Acceso no autorizado', 'code' => 403]);
        exit;
    }

    /**
     * Envía una respuesta JSON con el código HTTP correcto.
     */
    private function responderJSON(array $datos, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    // -------------------------------------------------------------------------
    // Vista del dashboard
    // -------------------------------------------------------------------------

    /**
     * GET /dashboard
     * Renderiza la vista del panel. El JS de la página hace fetch()
     * a los endpoints de la API para cargar los datos dinámicamente.
     */
    public function index(): void
    {
        if (!$this->esAdmin()) {
            $this->redireccionarConError('/', '⚠️ Acceso restringido a administradores');
            return;
        }

        $this->logger->info('Dashboard accedido', [
            'usuario_id' => $_SESSION['usuario']['id'] ?? 'desconocido',
            'ip'         => $_SERVER['REMOTE_ADDR'] ?? 'desconocida',
        ]);

        $titulo = 'PAD - Dashboard';
        require $this->viewsDir . 'dashboard.view.php';
    }

    // -------------------------------------------------------------------------
    // Endpoints de la API interna (retornan JSON)
    // -------------------------------------------------------------------------

    /**
     * GET /api/stats
     * Retorna los 4 KPIs principales del sistema.
     *
     * Respuesta:
     * {
     *   "usuarios": 42,
     *   "cursos": 5,
     *   "evaluaciones_aprobadas": 18,
     *   "tickets_soporte": 7
     * }
     */
    public function apiStats(): void
    {
        if (!$this->esAdmin()) {
            $this->responderError403();
        }

        $this->logger->info('API /api/stats consultada', [
            'usuario_id' => $_SESSION['usuario']['id'] ?? 'desconocido',
        ]);

        $datos = [
            'usuarios'                => $this->modeloInstancia->contarUsuarios(),
            'cursos'                  => $this->modeloInstancia->contarCursos(),
            'evaluaciones_aprobadas'  => $this->modeloInstancia->contarEvaluacionesAprobadas(),
            'tickets_soporte'         => $this->modeloInstancia->contarTicketsSoporte(),
        ];

        $this->responderJSON($datos);
    }

    /**
     * GET /api/inscriptos-por-curso
     * Retorna datos para el gráfico de barras de inscriptos.
     *
     * Respuesta:
     * { "labels": ["Curso PHP", ...], "data": [12, 8, ...] }
     */
    public function apiInscriptosPorCurso(): void
    {
        if (!$this->esAdmin()) {
            $this->responderError403();
        }

        $this->logger->info('API /api/inscriptos-por-curso consultada');
        $this->responderJSON($this->modeloInstancia->inscriptosPorCurso());
    }

    /**
     * GET /api/distribucion-resultados
     * Retorna datos para el gráfico de dona de aprobados/no aprobados.
     *
     * Respuesta:
     * { "labels": ["Aprobados", "No aprobados"], "data": [18, 24] }
     */
    public function apiDistribucionResultados(): void
    {
        if (!$this->esAdmin()) {
            $this->responderError403();
        }

        $this->logger->info('API /api/distribucion-resultados consultada');
        $this->responderJSON($this->modeloInstancia->distribucionResultados());
    }

    /**
     * GET /api/progreso-promedio
     * Retorna datos para el gráfico de barras de progreso por curso.
     *
     * Respuesta:
     * { "labels": ["Curso PHP", ...], "data": [75, 40, ...] }
     */
    public function apiProgresoPromedio(): void
    {
        if (!$this->esAdmin()) {
            $this->responderError403();
        }

        $this->logger->info('API /api/progreso-promedio consultada');
        $this->responderJSON($this->modeloInstancia->progresoPromedioPorCurso());
    }

    /**
     * GET /api/registros-por-mes
     * Retorna datos agrupados por día (últimos 30 días) para el gráfico de línea.
     * Usando por día en lugar de mes para que sea útil en proyectos de prueba.
     */
    public function apiRegistrosPorMes(): void
    {
        if (!$this->esAdmin()) {
            $this->responderError403();
        }

        $this->logger->info('API /api/registros-por-mes consultada');
        $this->responderJSON($this->modeloInstancia->registrosPorDia());
    }
}
