<?php

namespace PAW\src\App\Controlador;

use PAW\src\Core\Controlador;
use PAW\src\App\Modelos\ColeccionCursos;
use PAW\src\Core\Services\GestorArchivos;
use PAW\src\Core\Exceptions\ArchivoInvalidoException;
use PAW\src\Core\Exceptions\InvalidValueFormatException;

class ControladorCursos extends Controlador
{
    public ?string $modelo = ColeccionCursos::class;

    public function cursos()
    {
        $titulo = "PAD - Cursos";
        $cursos = $this->modeloInstancia->getAll();
        $permiso = $this->validarAdmin();

        $cursosActivos = [];
        if (isset($_SESSION['usuario'])) {
            $usuarioId = $_SESSION['usuario']['id'];
            $cursosActivos = $this->modeloInstancia->getCursosActivosUsuario($usuarioId);
        }

        require $this->viewsDir . 'cursos.view.php';
    }




    public function curso()
    {
        $this->validarSesion();
        $cursoId = $this->request->get('id');
        $usuarioId = $_SESSION["usuario"]["id"];

        // Cargar todo en la menor cantidad de queries posible (4 en vez de 7+)
        $data = $this->modeloInstancia->getCursoCompleto((int)$cursoId, (int)$usuarioId);

        $cursoData = $data['curso'];
        if (!$cursoData) {
            $this->redireccionar("/cursos");
            exit;
        }

        // Construir objeto Curso a partir de los datos ya cargados
        $curso = new \PAW\src\App\Modelos\Curso();
        $curso->setQueryBuilder($this->modeloInstancia->queryBuilder);
        $curso->set($cursoData);

        $temas = $data['temas'];
        $modulos = $data['modulos'];
        $recomendaciones = $curso->campos['recomendaciones'] ?? [];
        $inscripto = (bool)$cursoData['inscripto'];
        $tieneEvaluacion = (bool)$cursoData['tiene_evaluacion'];
        $comentarios = $data['comentarios'];
        $permiso = $this->validarAdmin();

        // Crear progresos solo para módulos que no los tienen (progreso_id = null)
        foreach ($modulos as &$modulo) {
            if (empty($modulo['progreso_id'])) {
                $this->modeloInstancia->crearProgreso($usuarioId, $cursoId, $modulo['id']);
                $modulo["completado"] = false;
            } else {
                $modulo["completado"] = (bool) $modulo["completado"];
            }
        }
        unset($modulo);

        $evaluacionData = $tieneEvaluacion ? [true] : [];
        $titulo = htmlspecialchars($curso->campos['titulo'] ?? 'Curso no encontrado');
        require $this->viewsDir . 'curso.view.php';
    }

    public function verUnidad()
    {
        $this->validarSesion();
        $moduloId = $this->request->get("modulo");
        $modulo = $this->modeloInstancia->getModulo($moduloId);

        if (!$modulo) {
            $this->redireccionarConError("/cursos", "⚠️ La unidad solicitada no existe.");
            return;
        }

        $cursoId = $modulo["curso_id"];
        $usuarioId = $_SESSION["usuario"]["id"];

        // Validar inscripción del usuario en este curso
        $inscripto = $this->modeloInstancia->existeInscripcion($usuarioId, $cursoId);
        if (!$inscripto) {
            $this->redireccionar("/curso?id=" . urlencode($cursoId));
            exit;
        }

        $recursoTipo = $modulo["tipo"];
        $recursoUrl = $modulo["url"];
        $this->modeloInstancia->marcarCompletado($moduloId, $cursoId, $usuarioId);

        // Obtener y ordenar todos los módulos del curso por su campo orden
        $modulos = $this->modeloInstancia->getModulosCurso($cursoId);
        usort($modulos, function ($a, $b) {
            return (int)($a['orden'] ?? 0) <=> (int)($b['orden'] ?? 0);
        });

        // Determinar índices de navegación
        $indiceActual = -1;
        foreach ($modulos as $key => $m) {
            if ((int)$m['id'] === (int)$moduloId) {
                $indiceActual = $key;
                break;
            }
        }

        $moduloAnterior = ($indiceActual > 0) ? $modulos[$indiceActual - 1] : null;
        $moduloSiguiente = ($indiceActual < count($modulos) - 1) ? $modulos[$indiceActual + 1] : null;
        $ordenActual = $indiceActual + 1;
        $totalModulos = count($modulos);

        // Obtener el título del curso para las migas de pan
        $curso = $this->modeloInstancia->get($cursoId);
        $cursoTitulo = $curso->campos['titulo'] ?? 'Curso';

        $titulo = "PAD - " . ($modulo["titulo"] ?? "Unidad");
        require $this->viewsDir . 'ver-unidad.view.php';
    }

    public function agregarCurso()
    {
        if (!$this->validarAdmin()) {
            $this->redireccionar("/login");
            exit;
        }
        $titulo = "PAD - Agregar Curso";
        require $this->viewsDir . 'agregar-curso.view.php';
    }
    public function procesarAgregarCurso()
    {
        if (!$this->validarAdmin()) {
            $this->redireccionar("/login");
        }
        if ($this->superaLimiteDelServidor()) {
            $this->redireccionarAtrasConError('⚠️ Los archivos superan el tamaño máximo que acepta el servidor.');
        }

        $datosCurso = $this->leerDatosCurso();
        $datosCurso['creado_por'] = $_SESSION['usuario']['id'];
        $modulos = $this->leerModulos();

        try {
            $datosCurso['imagen'] = $this->guardarArchivos($datosCurso, $modulos);
            $this->modeloInstancia->crearCompleto($datosCurso, $this->temario(), $modulos);
        } catch (InvalidValueFormatException | ArchivoInvalidoException $e) {
            $this->redireccionarAtrasConError('⚠️ ' . $e->getMessage());
        }

        $this->redireccionarConExito('/cursos', '✅ Curso guardado exitosamente');
    }

    public function editarCurso()
    {
        if (!$this->validarAdmin()) {
            $this->redireccionar("/login");
            exit;
        }

        $idCurso = $this->request->get('id');
        if (!$idCurso) {
            $this->redireccionarAtrasConError('⚠️ ID del curso no especificado');
            return;
        }

        $curso = $this->modeloInstancia->get($idCurso);
        if (!$curso || is_null($curso->campos['id'])) {
            $this->redireccionarConError('/cursos', '⚠️ El curso solicitado no existe');
            return;
        }

        $temas = $this->modeloInstancia->getTemasCurso($idCurso);
        $modulos = $this->modeloInstancia->getModulosCurso($idCurso);

        $titulo = "PAD - Editar Curso";
        require $this->viewsDir . 'editar-curso.view.php';
    }

    public function procesarEditarCurso()
    {
        if (!$this->validarAdmin()) {
            $this->redireccionar("/login");
        }
        if ($this->superaLimiteDelServidor()) {
            $this->redireccionarAtrasConError('⚠️ Los archivos superan el tamaño máximo que acepta el servidor.');
        }

        $idCurso = (int) $this->request->get('id_curso');
        $curso = $this->modeloInstancia->get($idCurso);
        if (is_null($curso->campos['id'])) {
            $this->redireccionarConError('/cursos', '⚠️ El curso solicitado no existe');
        }

        $datosCurso = $this->leerDatosCurso();
        $datosCurso['imagen'] = $curso->campos['imagen']; // se conserva si no se sube otra
        $modulos = $this->leerModulos();

        try {
            $datosCurso['imagen'] = $this->guardarArchivos($datosCurso, $modulos);
            $this->modeloInstancia->actualizarCompleto($idCurso, $datosCurso, $this->temario(), $modulos);
        } catch (InvalidValueFormatException | ArchivoInvalidoException $e) {
            $this->redireccionarAtrasConError('⚠️ ' . $e->getMessage());
        }

        $this->redireccionarConExito("/curso?id={$idCurso}", '✅ Curso editado exitosamente');
    }

    // ---------- Lectura del formulario de cursos ----------

    // Si el POST supera post_max_size, PHP descarta todos los datos
    private function superaLimiteDelServidor(): bool
    {
        return empty($_POST) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
    }

    private function leerDatosCurso(): array
    {
        return [
            'titulo' => $this->request->get('titulo') ?? '',
            'descripcion' => $this->request->get('descripcion') ?? '',
            'recomendaciones' => $this->request->get('recomendaciones_json'),
            'nivel' => $this->request->get('nivel') ?? '',
            'duracion' => (int) $this->request->get('duracion'),
            'imagen' => null,
        ];
    }

    private function temario(): array
    {
        $temas = $this->request->get('temario');
        return is_array($temas) ? $temas : [];
    }

    // Cada módulo tiene un link, un archivo nuevo o el archivo que ya tenía (al editar)
    private function leerModulos(): array
    {
        $modulosForm = $this->request->get('modulos');
        $modulos = [];

        foreach (is_array($modulosForm) ? $modulosForm : [] as $indice => $modulo) {
            $link = trim($modulo['link'] ?? '');

            $modulos[] = [
                'id' => !empty($modulo['id']) ? (int) $modulo['id'] : null,
                'titulo' => $modulo['titulo'] ?? '',
                'descripcion' => $modulo['descripcion'] ?? '',
                'url' => $link !== '' ? $link : ($modulo['url_existente'] ?? ''),
                // El link tiene prioridad: si hay link, se ignora el archivo
                'archivo' => $link === '' ? GestorArchivos::archivoDeModulo($_FILES['modulos'] ?? [], $indice) : null,
            ];
        }
        return $modulos;
    }

    // Orden: 1) validar los datos, 2) validar TODOS los archivos, 3) recién ahí guardarlos.
    // Así un error en el último módulo no deja archivos sueltos de los anteriores.
    // Devuelve la URL de la imagen de portada (la nueva o la que ya tenía).
    private function guardarArchivos(array $datosCurso, array &$modulos): ?string
    {
        $this->modeloInstancia->validar($datosCurso, $modulos);

        $gestor = new GestorArchivos($this->config, $this->logger);
        $imagen = $_FILES['imagen'] ?? null;
        $hayImagen = $imagen && $imagen['error'] !== UPLOAD_ERR_NO_FILE;

        if ($hayImagen) {
            $gestor->validar($imagen, soloImagenes: true);
        }
        foreach ($modulos as $modulo) {
            if ($modulo['archivo']) {
                $gestor->validar($modulo['archivo']);
            }
        }

        foreach ($modulos as &$modulo) {
            if ($modulo['archivo']) {
                $modulo['url'] = $gestor->guardar($modulo['archivo']);
            }
        }
        unset($modulo);

        return $hayImagen ? $gestor->guardar($imagen) : $datosCurso['imagen'];
    }

    public function modeloIA()
    {
        header("Content-Type: application/json");

        if (!$this->validarAdmin()) {
            http_response_code(403);
            echo json_encode([
                'error' => 'No tienes acceso a este recurso',
                'code' => 403
            ]);
            return;
        }

        $input = json_decode(file_get_contents("php://input"), true);

        $titulo = trim($input["titulo"] ?? "");
        $descripcion = trim($input["descripcion"] ?? "");
        $temario = $input["temario"] ?? [];

        if (!$titulo || !$descripcion || empty($temario)) {
            echo json_encode(["error" => "Faltan datos para procesar."]);
            return;
        }

        // Instanciar el servicio desacoplado de IA
        $iaService = new \PAW\src\Core\Services\IAService($this->config);
        $iaService->setLogger($this->logger);

        // Obtener recomendaciones
        $resultado = $iaService->obtenerRecomendaciones($titulo, $descripcion, $temario);

        $recomendaciones = array_filter($resultado["recomendaciones"] ?? [], function ($rec) {
            return isset($rec["tipo"]) && isset($rec["titulo"]);
        });

        echo json_encode([
            "recomendaciones" => array_values($recomendaciones),
            "fallback" => $resultado["fallback"] ?? false
        ]);
    }

    public function agregarComentario()
    {
        $this->validarSesion();

        $cursoId = $this->request->get("curso_id");
        $contenido = trim($this->request->get("contenido"));
        $usuarioId = $_SESSION["usuario"]["id"];

        if (!empty($contenido)) {
            if (!$this->modeloInstancia->existeInscripcion($usuarioId, $cursoId)) {
                $this->redireccionarAtrasConError('⚠️ Debés inscribirte en el curso para comentar.');
                return;
            }
            $datosComentario = [
                "curso_id" => $cursoId,
                "usuario_id" => $usuarioId,
                "contenido" => $contenido
            ];
            $this->modeloInstancia->guardarComentario($datosComentario);
        }

        $this->redireccionar("/curso?id=" . urlencode($cursoId));
    }
}