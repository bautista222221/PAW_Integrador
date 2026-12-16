<?php

require __DIR__ . '/../vendor/autoload.php';

use PAW\src\Core\Database\ConnectionBuilder;
use PAW\src\Core\Router;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use PAW\src\Core\Config;
use PAW\src\Core\Request;
use PAW\src\Core\Security\Sesion;
use PAW\src\Core\Security\Headers;
use PAW\src\Core\Security\CSRF;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

$config = new Config;
$produccion = $config->get('APP_ENV') !== 'development';

$loader = new FilesystemLoader([__DIR__ . "/App/views"]);
$twig = new Environment($loader, [
    'cache' => false,
    'debug' => !$produccion,
    'autoescape' => 'html',
]);

$log = new Logger('Paw-Integrador');
$handler = new StreamHandler($config->get('LOG_PATH'));
$handler->setLevel($config->get('LOG_LEVEL'));
$log->pushHandler($handler);

$connectionBuilder = new ConnectionBuilder;
$connectionBuilder->setLogger($log);
$connection = $connectionBuilder->make($config);

$whoops = new \Whoops\Run;

if (!$produccion) {
    // En desarrollo: detalle completo del error
    $whoops->pushHandler(new \Whoops\Handler\PrettyPageHandler);
} else {
    // En producción: se registra en el log y el usuario ve una página genérica
    $whoops->pushHandler(function ($error) use ($log, $twig) {
        $log->error($error->getMessage(), [
            'archivo' => $error->getFile(),
            'linea' => $error->getLine(),
        ]);
        http_response_code(500);
        echo $twig->render('500.twig');
        return \Whoops\Handler\Handler::QUIT;
    });
}

$whoops->register();

Headers::enviar($produccion);
Sesion::iniciar($produccion);

$twig->addGlobal('usuarioActual', $_SESSION['usuario'] ?? null);
$twig->addGlobal('csrfToken', CSRF::token());

$request = new Request;


$router = new Router([$config, $log, $connection, $request, $twig]);
$router->setLogger($log);
$router->get("/", "ControladorPagina@index");
$router->get('/faq', 'ControladorPagina@faq');
$router->get("/cursos", "ControladorCursos@cursos");
$router->get("/curso", "ControladorCursos@curso");
$router->get("/ver-modulo", "ControladorCursos@verUnidad");
$router->get("/resolver-evaluacion", "ControladorEvaluacion@resolverEvaluacion");
$router->post("/resolver-evaluacion", "ControladorEvaluacion@procesarResolverEvaluacion");
$router->get("/agregar-curso", "ControladorCursos@agregarCurso");
$router->post("/agregar-curso", "ControladorCursos@procesarAgregarCurso");
$router->get("/editar-curso", "ControladorCursos@editarCurso");
$router->post("/editar-curso", "ControladorCursos@procesarEditarCurso");
$router->post("/archivar-curso", "ControladorCursos@archivarCurso");
$router->post("/reactivar-curso", "ControladorCursos@reactivarCurso");
$router->get("/agregar-evaluacion", "ControladorEvaluacion@agregarEvaluacion");
$router->post("/agregar-evaluacion", "ControladorEvaluacion@procesarAgregarEvaluacion");
$router->get("/editar-evaluacion", "ControladorEvaluacion@editarEvaluacion");
$router->post("/editar-evaluacion", "ControladorEvaluacion@procesarEditarEvaluacion");
$router->get("/resultado-evaluacion", "ControladorEvaluacion@resultadoEvaluacion");
$router->get("/descargar-certificado", "ControladorEvaluacion@descargarCertificado");
$router->get("/login", "ControladorUsuarios@login");
$router->post("/login", "ControladorUsuarios@procesarLogin");
$router->get("/register", "ControladorUsuarios@register");
$router->post("/register", "ControladorUsuarios@procesarRegistro");
$router->get("/recuperar-contrasenia", "ControladorUsuarios@recuperarContrasenia");
$router->post("/recuperar-contrasenia", "ControladorUsuarios@procesarRecuperarContrasenia");
$router->get("/user-profile", "ControladorUsuarios@userProfile");
$router->post("/logout", "ControladorUsuarios@logout");
$router->post("/modelo-ia", "ControladorCursos@modeloIA");
$router->get('/cantidad-inscriptos', 'ControladorInscripcion@cantidadInscriptos');
$router->get('/listar-inscriptos', 'ControladorInscripcion@listarInscriptos');
$router->post('/inscribirse', 'ControladorInscripcion@inscribir');
$router->post('/comentario/agregar', 'ControladorCursos@agregarComentario');
$router->get('/soporte', 'ControladorPagina@soporte');
$router->post('/soporte', 'ControladorPagina@procesarSoporte');

// --- Dashboard solo admin ---
$router->get('/dashboard', 'ControladorDashboard@index');
// Endpoints API interna — retornan JSON
$router->get('/api/stats', 'ControladorDashboard@apiStats');
$router->get('/api/inscriptos-por-curso', 'ControladorDashboard@apiInscriptosPorCurso');
$router->get('/api/distribucion-resultados', 'ControladorDashboard@apiDistribucionResultados');
$router->get('/api/progreso-promedio', 'ControladorDashboard@apiProgresoPromedio');
$router->get('/api/registros-por-mes', 'ControladorDashboard@apiRegistrosPorMes');
