<?php

namespace PAW\src\Core;

use PAW\src\Core\Modelo;
use PAW\src\Core\Database\QueryBuilder;
use Monolog\Logger;
use PDO;
use Twig\Environment;

class Controlador
{
    public string $viewsDir;

    protected Config $config;
    protected Logger $logger;
    protected PDO $conexion;
    protected Request $request;
    protected Environment $twig;

    public ?string $modelo = null;
    protected ?Modelo $modeloInstancia = null;

    // Las dependencias llegan desde el Router, en lugar de leerlas con "global"
    public function __construct(Config $config, Logger $logger, PDO $conexion, Request $request, Environment $twig)
    {
        $this->config = $config;
        $this->logger = $logger;
        $this->conexion = $conexion;
        $this->request = $request;
        $this->twig = $twig;
        $this->viewsDir = __DIR__ . "/../App/views/";

        if (!is_null($this->modelo)) {
            $this->modeloInstancia = $this->crearModelo($this->modelo);
        }
    }

    protected function renderTwig(string $template, array $context = []): void
    {
        $context['flashMessages'] = [
            'success' => $this->getFlash('success'),
            'danger' => $this->getFlash('error'),
        ];

        echo $this->twig->render($template, $context);
    }

    // Crea cualquier modelo conectado a la misma base de datos
    protected function crearModelo(string $clase): Modelo
    {
        $modelo = new $clase;
        $modelo->setQueryBuilder(new QueryBuilder($this->conexion));
        return $modelo;
    }

    // ---------- Control de acceso (antes estaba repetido en cada controlador) ----------

    protected function validarAdmin(): bool
    {
        return ($_SESSION['usuario']['tipo_usuario'] ?? null) === 'admin';
    }

    protected function validarSesion(): void
    {
        if (!isset($_SESSION['usuario'])) {
            $this->redireccionarConError('/login', '⚠️ Debés iniciar sesión para continuar.');
        }
    }

    public function redireccionar(string $url)
    {
        header("Location: " . $url);
        exit;
    }

    // Guardar un mensaje temporal en la sesión ( Flash Messages )
    public function setFlash(string $key, string $message)
    {
        $_SESSION['flash'][$key] = $message;
    }

    // Retornar un mensaje temporal de la sesión y consumirlo
    public function getFlash(string $key): ?string
    {
        if (isset($_SESSION['flash'][$key])) {
            $msg = $_SESSION['flash'][$key];
            unset($_SESSION['flash'][$key]);
            return $msg;
        }
        return null;
    }

    // Redireccionar con un mensaje de éxito
    protected function redireccionarConExito(string $destino, string $mensaje)
    {
        $this->setFlash('success', $mensaje);
        $this->redireccionar($destino);
    }

    // Redireccionar con un mensaje de error
    protected function redireccionarConError(string $destino, string $mensaje)
    {
        $this->setFlash('error', $mensaje);
        $this->redireccionar($destino);
    }

    // Vuelve a la página anterior mostrando un mensaje de error
    protected function redireccionarAtrasConError(string $mensaje)
    {
        $this->redireccionarConError($this->paginaAnterior(), $mensaje);
    }

    // Devuelve la ruta de la página anterior, solo si pertenece a nuestro sitio
    private function paginaAnterior(): string
    {
        $url = parse_url($_SERVER['HTTP_REFERER'] ?? '') ?: [];

        $origen = $url['host'] ?? '';
        if (isset($url['port'])) {
            $origen .= ':' . $url['port'];
        }

        if ($origen !== $_SERVER['HTTP_HOST']) {
            return '/';
        }

        $ruta = '/' . ltrim($url['path'] ?? '', '/');
        return isset($url['query']) ? $ruta . '?' . $url['query'] : $ruta;
    }
}
