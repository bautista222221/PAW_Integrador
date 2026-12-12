<?php

namespace PAW\src\App\Controlador;

use PAW\src\Core\Controlador;

class ControladorPagina extends Controlador
{
    public function index()
    {
        $titulo = "PAD - Inicio";
        $this->renderTwig('index.twig');
    }

    public function faq()
    {
        $titulo = "PAD - FAQ";
        $this->renderTwig('faq.twig');
    }

    public function soporte()
    {
        $titulo = "PAD - Soporte Técnico";
        $enviado = $this->request->get('enviado') === '1';
        $this->renderTwig('soporte.twig', compact('enviado'));
    }

    public function procesarSoporte()
    {

        $nombre = $this->request->get('nombre');
        $email = $this->request->get('email');
        $asunto = $this->request->get('asunto');
        $mensaje = $this->request->get('mensaje');

        // 1. Registrar en el archivo de log general de la app usando Monolog
        $this->logger->info("Ticket de soporte recibido", [
            'nombre' => $nombre,
            'email' => $email,
            'asunto' => $asunto,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'desconocida'
        ]);

        // 2. Guardar el ticket en un archivo dedicado y legible
        $ticketFile = __DIR__ . '/../../../log/soporte_tickets.log';
        $fecha = date('Y-m-d H:i:s');

        $ticketData = "==================================================\n";
        $ticketData .= "FECHA: {$fecha}\n";
        $ticketData .= "NOMBRE: {$nombre}\n";
        $ticketData .= "EMAIL: {$email}\n";
        $ticketData .= "ASUNTO: {$asunto}\n";
        $ticketData .= "MENSAJE:\n{$mensaje}\n";
        $ticketData .= "==================================================\n\n";

        file_put_contents($ticketFile, $ticketData, FILE_APPEND);

        header("Location: /soporte?enviado=1");
        exit;
    }
}
