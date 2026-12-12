<?php

namespace PAW\src\App\Controlador;

use PAW\src\Core\Controlador;

class ControladorError extends Controlador
{
    public function notFound()
    {
        http_response_code(404);
        $this->renderTwig('404.twig');
    }

    public function errorInterno()
    {
        http_response_code(500);
        $this->renderTwig('500.twig');
    }

    public function accesoDenegado()
    {
        http_response_code(403);
        $titulo = 'PAD - Pedido rechazado';
        $this->renderTwig('403.twig');
    }
}
