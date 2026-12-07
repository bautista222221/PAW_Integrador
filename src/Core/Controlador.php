<?php

namespace PAW\src\Core;

use PAW\src\Core\Modelo;
use PAW\src\Core\Database\QueryBuilder;
use Monolog\Logger;

class Controlador{
    public string $viewsDir;

    protected Config $config;
    protected Logger $logger;
    public array $menu;

    public ?string $modelo = null;
    protected ?Modelo $modeloInstancia = null;

    public function __construct(Config $config, Logger $logger)
    {
        global $connection;
        $this->config = $config;
        $this->logger = $logger;
        $this->viewsDir = __DIR__ . "/../App/views/";
        $this->menu = [
            [
                "href" => "/",
                "name" => "Inicio"
            ],
            [
                "href" => "/cursos",
                "name" => "Cursos"
            ],
            [
                "href" => "/login",
                "name" => "Iniciar Sesion"
            ],
            [
                "href" => "/register",
                "name" => "Registrarse"
            ],
            [
                "href" => "/user-profile",
                "name" => "Perfil de Usuario"
            ]
        ];
        if(!is_null($this->modelo)){
            $qb = new QueryBuilder($connection);
            $model = new $this->modelo;
            $model->setQueryBuilder($qb);
            $this->setModelo($model);
        }
    }
    public function setModelo(Modelo $modelo){
        $this->modeloInstancia = $modelo;
        
    }

    public function redireccionar(string $url)
    {
        if (!headers_sent()) {
            header("Location: " . $url);
            exit;
        } else {
            echo "<script>window.location.href = '" . $url . "';</script>";
            exit;
        }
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