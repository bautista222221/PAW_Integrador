<?php

namespace PAW\src\App\Controlador;

use PAW\src\Core\Controlador;

class ControladorPagina extends Controlador
{
    public function index()
    {
        $this->renderTwig('index.twig');
    }

    public function faq()
    {
        $this->renderTwig('faq.twig');
    }

    public function soporte()
    {
        $enviado = $this->request->get('enviado') === '1';
        $this->renderTwig('soporte.twig', compact('enviado'));
    }

    public function procesarSoporte()
    {
        // Validaciones básicas de los campos del formulario
        $nombre = $this->unaLinea($this->request->texto('nombre'));
        $email = $this->unaLinea($this->request->texto('email'));
        $asunto = $this->unaLinea($this->request->texto('asunto'));
        $mensaje = $this->request->texto('mensaje');

        if ($nombre === '' || $asunto === '' || $mensaje === '') {
            $this->redireccionarConError('/soporte', '⚠️ Completá todos los campos.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redireccionarConError('/soporte', '⚠️ El correo electrónico no es válido.');
        }
        if (mb_strlen($nombre) > 100 || mb_strlen($asunto) > 150 || mb_strlen($mensaje) > 2000) {
            $this->redireccionarConError('/soporte', '⚠️ El mensaje es demasiado largo.');
        }

        $this->logger->info("Ticket de soporte recibido", [
            'nombre' => $nombre,
            'email' => $email,
            'asunto' => $asunto,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'desconocida'
        ]);

        $ticketFile = __DIR__ . '/../../../log/soporte_tickets.log';
        $fecha = date('Y-m-d H:i:s');

        $ticketData = "==================================================\n";
        $ticketData .= "FECHA: {$fecha}\n";
        $ticketData .= "NOMBRE: {$nombre}\n";
        $ticketData .= "EMAIL: {$email}\n";
        $ticketData .= "ASUNTO: {$asunto}\n";
        $ticketData .= "MENSAJE:\n" . str_replace('=====', '', $mensaje) . "\n";
        $ticketData .= "==================================================\n\n";

        file_put_contents($ticketFile, $ticketData, FILE_APPEND | LOCK_EX);

        $this->redireccionar('/soporte?enviado=1');
    }

    private function unaLinea($valor): string
    {
        return trim(str_replace(["\r", "\n"], ' ', (string) $valor));
    }
}
