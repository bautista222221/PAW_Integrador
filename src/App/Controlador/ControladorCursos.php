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

    // ---------- Listado de cursos ----------
    public function cursos()
    {
        $cursos = $this->modeloInstancia->getAll();
        $permiso = $this->validarAdmin();
        // Los archivados solo los ve el administrador, para poder reactivarlos
        $cursosArchivados = $permiso ? $this->modeloInstancia->getAll(false) : [];

        $cursosActivos = [];
        if (isset($_SESSION['usuario'])) {
            $usuarioId = $_SESSION['usuario']['id'];
            $cursosActivos = $this->modeloInstancia->getCursosActivosUsuario($usuarioId);
        }

        $this->renderTwig('cursos.twig', compact('cursos', 'permiso', 'cursosActivos', 'cursosArchivados'));
    }

    // ---------- Ver curso ----------
    public function curso()
    {
        $this->validarSesion();
        $cursoId = $this->request->id('id');
        $usuarioId = (int) $_SESSION["usuario"]["id"];

        $data = $this->modeloInstancia->getCursoCompleto($cursoId, $usuarioId);
        if (!$data) {
            $this->redireccionarConError("/cursos", "⚠️ El curso solicitado no existe");
        }

        $curso = $data['curso'];
        $temas = $data['temas'];
        $modulos = $data['modulos'];
        $comentarios = $data['comentarios'];
        $inscripto = $data['inscripto'];
        $tieneEvaluacion = $data['tieneEvaluacion'];
        $notaAprobada = $data['notaAprobada'];
        $recomendaciones = $curso->campos['recomendaciones'] ?? [];
        $permiso = $this->validarAdmin();
        $archivado = !$curso->campos['activo'];

        // Un curso archivado solo lo siguen viendo el administrador y los alumnos ya inscriptos
        if ($archivado && !$permiso && !$inscripto) {
            $this->redireccionarConError("/cursos", "⚠️ El curso solicitado no está disponible.");
        }

        $this->renderTwig('curso.twig', compact(
            'curso',
            'temas',
            'modulos',
            'comentarios',
            'inscripto',
            'tieneEvaluacion',
            'notaAprobada',
            'recomendaciones',
            'permiso',
            'archivado'
        ));
    }

    // ---------- Archivar / reactivar (solo administrador) ----------
    public function archivarCurso()
    {
        $this->cambiarEstadoCurso(true);
    }

    public function reactivarCurso()
    {
        $this->cambiarEstadoCurso(false);
    }

    private function cambiarEstadoCurso(bool $archivar): void
    {
        if (!$this->validarAdmin()) {
            $this->redireccionarConError('/login', '⚠️ Acceso no autorizado');
        }

        $cursoId = $this->request->id('curso_id');
        $hecho = $archivar
            ? $this->modeloInstancia->archivar($cursoId)
            : $this->modeloInstancia->reactivar($cursoId);

        if (!$hecho) {
            $this->redireccionarConError('/cursos', '⚠️ El curso solicitado no existe.');
        }

        $this->logger->info($archivar ? 'Curso archivado' : 'Curso reactivado', [
            'curso_id' => $cursoId,
            'admin_id' => $_SESSION['usuario']['id'],
        ]);
        $this->redireccionarConExito(
            "/curso?id={$cursoId}",
            $archivar
                ? '✅ Curso archivado: ya no aparece en el catálogo ni admite inscripciones nuevas.'
                : '✅ Curso reactivado: vuelve a aparecer en el catálogo.'
        );
    }

    // ---------- Ver unidad ----------
    public function verUnidad()
    {
        $this->validarSesion();
        $moduloId = $this->request->id('modulo');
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

        $this->renderTwig('ver-unidad.twig', compact(
            'cursoId',
            'cursoTitulo',
            'ordenActual',
            'totalModulos',
            'modulos',
            'modulo',
            'recursoTipo',
            'recursoUrl',
            'moduloAnterior',
            'moduloSiguiente'
        ));
    }

    public function agregarCurso()
    {
        if (!$this->validarAdmin()) {
            $this->redireccionar("/login");
            exit;
        }
        $temas = [];
        $modulos = [];
        $this->renderTwig('agregar-curso.twig', compact('temas', 'modulos'));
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

        $idCurso = $this->request->id('id');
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

        $this->renderTwig('editar-curso.twig', compact('curso', 'temas', 'modulos'));
    }

    public function procesarEditarCurso()
    {
        if (!$this->validarAdmin()) {
            $this->redireccionar("/login");
        }
        if ($this->superaLimiteDelServidor()) {
            $this->redireccionarAtrasConError('⚠️ Los archivos superan el tamaño máximo que acepta el servidor.');
        }

        $idCurso = $this->request->id('id_curso');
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
            'titulo' => $this->request->texto('titulo'),
            'descripcion' => $this->request->texto('descripcion'),
            'recomendaciones' => $this->request->texto('recomendaciones_json') ?: null,
            'nivel' => mb_strtolower($this->request->texto('nivel')),
            'duracion' => $this->request->id('duracion'),
            'imagen' => null,
        ];
    }

    private function temario(): array
    {
        $temas = $this->request->get('temario');
        return is_array($temas) ? array_values(array_filter($temas, 'is_string')) : [];
    }

    // Cada módulo tiene un link, un archivo nuevo o el archivo que ya tenía (al editar)
    private function leerModulos(): array
    {
        $modulosForm = $this->request->get('modulos');
        $modulos = [];

        foreach (is_array($modulosForm) ? $modulosForm : [] as $indice => $modulo) {
            if (!is_array($modulo)) {
                continue; // un módulo mal armado (a mano) se ignora
            }
            $texto = fn($clave) => is_string($modulo[$clave] ?? null) ? trim($modulo[$clave]) : '';
            $link = $texto('link');

            $modulos[] = [
                'id' => ctype_digit($texto('id')) ? (int) $texto('id') : null,
                'titulo' => $texto('titulo'),
                'descripcion' => $texto('descripcion'),
                'url' => $link !== '' ? $link : $texto('url_existente'),
                // El link tiene prioridad: si hay link, se ignora el archivo
                'archivo' => $link === '' ? GestorArchivos::archivoDeModulo($_FILES['modulos'] ?? [], $indice) : null,
            ];
        }
        return $modulos;
    }

    // Si hay un archivo nuevo, se guarda y se devuelve su URL; si no, se devuelve la URL existente (al editar)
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

    // ---------- Comentarios ----------
    public function agregarComentario()
    {
        $this->validarSesion();

        $cursoId = $this->request->id('curso_id');
        $contenido = $this->request->texto("contenido");
        $usuarioId = $_SESSION["usuario"]["id"];

        if (mb_strlen($contenido) > 1000) {
            $this->redireccionarAtrasConError('⚠️ El comentario puede tener hasta 1000 caracteres.');
        }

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
