<?php

namespace PAW\src\App\Controlador;

use finfo;
use PAW\src\Core\Controlador;
use PAW\src\App\Modelos\ColeccionCursos;
use PAW\src\Core\Services\CloudinaryService;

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

    public function validarSesion()
    {
        if (!isset($_SESSION['usuario'])) {
            $this->redireccionar("/login");
            exit;
        }
    }

    public function validarAdmin(): bool
    {
        if (!isset($_SESSION['usuario'])) {
            return false;
        }

        $tipo_usuario = $_SESSION['usuario']['tipo_usuario'] ?? null;

        return $tipo_usuario === 'admin';
    }


    public function curso()
    {
        $this->validarSesion();
        global $request;
        $cursoId = $request->get('id');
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
        global $request;
        $moduloId = $request->get("modulo");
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
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && $_SERVER['CONTENT_LENGTH'] > 0) {
            $this->redireccionarAtrasConError('⚠️ El tamaño de los archivos subidos excede el límite máximo permitido por el servidor.');
            return;
        }

        if (!$this->validarAdmin()) {
            $this->redireccionar("/login");
            exit;
        }
        global $request;
        $tituloCurso = $request->get("titulo");
        $descripcionCurso = $request->get("descripcion");
        $recomendaciones = $request->get("recomendaciones_json") ?? null;
        $creado_por = $_SESSION["usuario"]["id"];
        $nivel = $request->get("nivel");
        $duracion = (int) $request->get("duracion");
        if ($duracion <= 0) {
            $this->redireccionarAtrasConError('⚠️ La duración debe ser mayor a 0 horas.');
            return;
        }

        // Imagen del curso
        $rutaImagenCurso = null;
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $rutaImagenCurso = $this->procesarArchivoSubido($_FILES['imagen']);
                if ($rutaImagenCurso === null) {
                    $this->redireccionarAtrasConError('⚠️ El archivo no está permitido. Formatos aceptados: PDF, JPG, PNG, GIF, WEBP, MP3, WAV y OGG, de hasta 20 MB.');
                    return;
                }
            } else {
                $this->logger->error("Error PHP al subir imagen de portada: " . $_FILES['imagen']['error']);
                $this->redireccionarAtrasConError('⚠️ Error al subir la imagen del curso (Código: ' . $_FILES['imagen']['error'] . '). Comprueba el tamaño del archivo.');
                return;
            }
        }

        $datosCurso = [
            'titulo' => $tituloCurso,
            'descripcion' => $descripcionCurso,
            'recomendaciones' => $recomendaciones,
            'creado_por' => $creado_por,
            'nivel' => $nivel,
            'duracion' => $duracion,
            'imagen' => $rutaImagenCurso
        ];

        $cursoId = $this->modeloInstancia->crear($datosCurso);

        if (!$cursoId) {
            $this->redireccionarAtrasConError('⚠️ Error al crear el curso');
            return;
        }
        $temas = $request->get("temario");
        if (isset($temas)) {
            foreach ($temas as $orden => $temaTitulo) {
                if (trim($temaTitulo) != "") {
                    $temaDatos = [
                        'curso_id' => $cursoId,
                        'titulo' => $temaTitulo,
                    ];

                    if (!$this->modeloInstancia->guardarTema($temaDatos)) {
                        $this->redireccionarAtrasConError('⚠️ Error al guardar un tema');
                        return;
                    }
                }
            }
        }

        $modulos = $request->get("modulos");
        $archivosModulo = $_FILES['modulos'] ?? [];

        $i = 0;
        foreach ($modulos as $indice => $modulo) {
            $contenidoTipo = null;
            $contenidoUrl = null;

            // Verificar si es un link
            if (!empty($modulo['link'])) {
                $contenidoTipo = 'link';
                $contenidoUrl = $modulo['link'];
            }
            // Si no es link, verificar si se subió un archivo
            elseif (!empty($archivosModulo['name'][$indice]['archivo'])) {
                $errCode = $archivosModulo['error'][$indice]['archivo'];
                if ($errCode === UPLOAD_ERR_OK) {
                    $rutaSubida = $this->procesarArchivoSubido($archivosModulo, $indice);
                    if ($rutaSubida === null) {
                        $this->redireccionarAtrasConError('⚠️ El archivo no está permitido. Formatos aceptados: PDF, JPG, PNG, GIF, WEBP, MP3, WAV y OGG, de hasta 20 MB.');
                        return;
                    }
                    if ($rutaSubida) {
                        $contenidoTipo = 'archivo';
                        $contenidoUrl = $rutaSubida;
                    }
                } else {
                    $this->logger->error("Error PHP al subir archivo del módulo: " . $errCode);
                    $this->redireccionarAtrasConError('⚠️ Error al subir el archivo del módulo #' . ($indice + 1) . '. Comprueba que no supere el tamaño permitido.');
                    return;
                }
            }
            if (is_null($contenidoUrl)) {
                $contenidoUrl = "";
            }

            $datosModulo = [
                "curso_id" => $cursoId,
                "titulo" => $modulo["titulo"],
                "descripcion" => $modulo["descripcion"],
                "tipo" => $this->detectarTipoRecurso($contenidoUrl),
                "url" => $contenidoUrl,
                "orden" => $i + 1
            ];

            if (!$this->modeloInstancia->guardarModulos($datosModulo)) {
                $this->redireccionarAtrasConError('⚠️ Error al guardar un módulo');
                return;
            }

            $i++;
        }
        $this->redireccionarConExito('/cursos', '✅ Curso guardado exitosamente');
    }

    public function editarCurso()
    {
        if (!$this->validarAdmin()) {
            $this->redireccionar("/login");
            exit;
        }

        global $request;
        $idCurso = $request->get('id');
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
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && $_SERVER['CONTENT_LENGTH'] > 0) {
            $this->redireccionarAtrasConError('⚠️ El tamaño de los archivos subidos excede el límite máximo permitido por el servidor.');
            return;
        }

        if (!$this->validarAdmin()) {
            $this->redireccionar("/login");
            exit;
        }

        global $request;
        $idCurso = $request->get('id_curso');
        if (!$idCurso) {
            $this->redireccionarAtrasConError('⚠️ ID del curso no especificado');
            return;
        }

        $curso = $this->modeloInstancia->get($idCurso);
        if (!$curso || is_null($curso->campos['id'])) {
            $this->redireccionarConError('/cursos', '⚠️ El curso solicitado no existe');
            return;
        }

        $tituloCurso = $request->get("titulo");
        $descripcionCurso = $request->get("descripcion");
        $recomendaciones = $request->get("recomendaciones_json") ?? null;
        $nivel = $request->get("nivel");
        $duracion = (int) $request->get("duracion");
        if ($duracion <= 0) {
            $this->redireccionarAtrasConError('⚠️ La duración debe ser mayor a 0 horas.');
            return;
        }

        // Imagen del curso (preservar anterior si no se sube una nueva)
        $rutaImagenCurso = $curso->campos['imagen'];
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $rutaSubidaImagen = $this->procesarArchivoSubido($_FILES['imagen']);
                if ($rutaSubidaImagen === null) {
                    $this->redireccionarAtrasConError('⚠️ El archivo no está permitido. Formatos aceptados: PDF, JPG, PNG, GIF, WEBP, MP3, WAV y OGG, de hasta 20 MB.');
                    return;
                }
                $rutaImagenCurso = $rutaSubidaImagen;
            } else {
                $this->logger->error("Error PHP al editar imagen de portada: " . $_FILES['imagen']['error']);
                $this->redireccionarAtrasConError('⚠️ Error al subir la imagen del curso (Código: ' . $_FILES['imagen']['error'] . '). Comprueba el tamaño del archivo.');
                return;
            }
        }

        $datosCurso = [
            'titulo' => $tituloCurso,
            'descripcion' => $descripcionCurso,
            'recomendaciones' => $recomendaciones,
            'nivel' => $nivel,
            'duracion' => $duracion,
            'imagen' => $rutaImagenCurso
        ];

        $this->modeloInstancia->actualizarCurso($idCurso, $datosCurso);

        // 1. Re-guardar Temario (borrar antiguos e insertar nuevos)
        $this->modeloInstancia->eliminarTemasCurso($idCurso);
        $temas = $request->get("temario") ?? [];
        foreach ($temas as $orden => $temaTitulo) {
            $temaDatos = [
                'curso_id' => $idCurso,
                'titulo' => $temaTitulo,
            ];
            $this->modeloInstancia->guardarTema($temaDatos);
        }

        // 2. Guardar/Actualizar Módulos
        $modulosForm = $request->get("modulos") ?? [];
        $archivosModulo = $_FILES['modulos'] ?? [];

        // Obtener los IDs de los módulos que se mantendrán para eliminar el resto
        $idsPreservados = [];
        foreach ($modulosForm as $mod) {
            if (!empty($mod['id'])) {
                $idsPreservados[] = (int)$mod['id'];
            }
        }

        // Eliminar módulos removidos en la vista (y su progreso)
        $this->modeloInstancia->eliminarModulosCursoExcepto($idCurso, $idsPreservados);

        $i = 0;
        foreach ($modulosForm as $indice => $modulo) {
            $contenidoUrl = null;

            // Link al contenido
            if (!empty($modulo['link'])) {
                $contenidoUrl = $modulo['link'];
            }
            // Archivo subido
            elseif (!empty($archivosModulo['name'][$indice]['archivo'])) {
                $errCode = $archivosModulo['error'][$indice]['archivo'];
                if ($errCode === UPLOAD_ERR_OK) {
                    $rutaSubida = $this->procesarArchivoSubido($archivosModulo, $indice);
                    if ($rutaSubida === null) {
                        $this->redireccionarAtrasConError('⚠️ El archivo no está permitido. Formatos aceptados: PDF, JPG, PNG, GIF, WEBP, MP3, WAV y OGG, de hasta 20 MB.');
                        return;
                    }
                    if ($rutaSubida) {
                        $contenidoUrl = $rutaSubida;
                    }
                } else {
                    $this->logger->error("Error PHP al subir archivo del módulo: " . $errCode);
                    $this->redireccionarAtrasConError('⚠️ Error al subir el archivo del módulo #' . ($indice + 1) . '. Comprueba que no supere el tamaño permitido.');
                    return;
                }
            }

            // Si no se especificó un nuevo archivo/link, usar la url existente
            if (is_null($contenidoUrl)) {
                $contenidoUrl = $modulo['url_existente'] ?? "";
            }

            $datosModulo = [
                "curso_id" => $idCurso,
                "titulo" => $modulo["titulo"],
                "descripcion" => $modulo["descripcion"],
                "tipo" => $this->detectarTipoRecurso($contenidoUrl),
                "url" => $contenidoUrl,
                "orden" => $i + 1
            ];

            if (!empty($modulo['id'])) {
                // Actualizar módulo existente
                $this->modeloInstancia->actualizarModulo((int)$modulo['id'], $datosModulo);
            } else {
                // Crear nuevo módulo
                $this->modeloInstancia->guardarModulos($datosModulo);
            }

            $i++;
        }

        $this->redireccionarConExito("/curso?id={$idCurso}", '✅ Curso editado exitosamente');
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

        global $config, $log;

        // Instanciar el servicio desacoplado de IA
        $iaService = new \PAW\src\Core\Services\IAService($config);
        if (isset($log)) {
            $iaService->setLogger($log);
        }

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

    public function detectarTipoRecurso(string $rutaOUrl): string
    {
        if (empty($rutaOUrl)) {
            return 'vacio';
        }

        // 1) YouTube
        if (strpos($rutaOUrl, 'youtube.com/watch?v=') !== false || strpos($rutaOUrl, 'youtu.be/') !== false) {
            return 'youtube';
        }

        // 2) URL externa
        if (filter_var($rutaOUrl, FILTER_VALIDATE_URL)) {
            $ext = strtolower(pathinfo(parse_url($rutaOUrl, PHP_URL_PATH), PATHINFO_EXTENSION));

            if ($ext === 'pdf')
                return 'pdf';
            if (in_array($ext, ['mp3', 'wav', 'ogg']))
                return 'audio';
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']))
                return 'imagen';

            return 'url'; // URL externa genérica
        }

        // 3) Ruta interna (archivo subido al servidor)
        $ext = strtolower(pathinfo($rutaOUrl, PATHINFO_EXTENSION));

        if ($ext === 'pdf')
            return 'pdf';
        if (in_array($ext, ['mp3', 'wav', 'ogg']))
            return 'audio';
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']))
            return 'imagen';

        return 'archivo'; // Otro tipo de archivo (ej: zip, docx...)
    }

    public function agregarComentario()
    {
        $this->validarSesion();
        global $request;

        $cursoId = $request->get("curso_id");
        $contenido = trim($request->get("contenido"));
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

    private function procesarArchivoSubido(array $files, $key = null): ?string
    {
        $name = $key !== null
            ? ($files['name'][$key]['archivo'] ?? null)
            : ($files['name'] ?? null);

        $tmpName = $key !== null
            ? ($files['tmp_name'][$key]['archivo'] ?? null)
            : ($files['tmp_name'] ?? null);

        $error = $key !== null
            ? ($files['error'][$key]['archivo'] ?? null)
            : ($files['error'] ?? null);

        if (!$name || !$tmpName || $error !== UPLOAD_ERR_OK) {{
            return null;
        }


        // Validar el archivo
        $archivoValidado = $this->validarArchivoSubido($tmpName, $name);

        if ($archivoValidado === null) {
            $this->logger->warning("Archivo subido no válido: " . $name);
            return null;
        }

        $ext = $archivoValidado["extension"];

        // Guardar con nombre aleatorio.
        $nombreUnico = bin2hex(random_bytes(16)) . '.' . $ext;

        $cloudinary = new CloudinaryService($this->config, $this->logger);

        $urlNube = $cloudinary->subirArchivo($tmpName, $nombreUnico);

        if ($urlNube) {
            return $urlNube; // Retorna la URL de internet segura
        }

        // Si falló Cloudinary o no estaba configurado, guardar localmente en el volumen del disco del contenedor
        $carpetaImagenes = __DIR__ . '/../../../public/uploads/';

        if (!is_dir($carpetaImagenes) || !is_writable($carpetaImagenes)) {
            return null;
        }

        $destino = $carpetaImagenes . $nombreUnico;

        if (move_uploaded_file($tmpName, $destino)) {
            return '/uploads/' . $nombreUnico;
        }

        return null;
    }

    private function validarArchivoSubido(String $tmpName, String $nombreOriginal): ?array
    {
        if (!is_uploaded_file($tmpName)) {
            return null;
        }

        $tamanioMaximo = 20 * 1024 * 1024; // 20 MB

        if (filesize($tmpName) > $tamanioMaximo) {
            return null;
        }

        // WhiteList de extensiones y MIME Type esperado.
        $tiposPermitidos = [
            'pdf' => ['application/pdf'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'mp3' => ['audio/mpeg'],
            'wav' => ['audio/wav', 'audio/x-wav', 'audio/vnd.wave'],
            'ogg' => ['audio/ogg']
        ];

        $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));

        if (!isset($tiposPermitidos[$extension])) {
            return null;
        }

        // Validar MIME Type del archivo subido
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);

        if (!in_array($mime, $tiposPermitidos[$extension], true)) {
            return null;
        }

        return [
            'extension' => $extension,
            'mime' => $mime
        ];
    }
}
