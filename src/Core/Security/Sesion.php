<?php

namespace PAW\src\Core\Security;

class Sesion
{
    private const INACTIVIDAD_MAXIMA = 1800; // 30 minutos, en segundos

    public static function iniciar(bool $produccion): void
    {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.gc_maxlifetime', (string) self::INACTIVIDAD_MAXIMA);
        session_set_cookie_params([
            'lifetime' => 0,           // la cookie se borra al cerrar el navegador
            'path' => '/',
            'httponly' => true,        // JavaScript no puede leerla
            'secure' => $produccion,   // solo por HTTPS (en local usamos HTTP)
            'samesite' => 'Strict',    // no se envía en pedidos desde otros sitios
        ]);
        session_start();

        $ultimaActividad = $_SESSION['ultima_actividad'] ?? time();
        if (time() - $ultimaActividad > self::INACTIVIDAD_MAXIMA) {
            self::cerrar();
        }
        $_SESSION['ultima_actividad'] = time();
    }

    public static function guardarUsuario(array $usuario): void
    {
        self::cerrar(); // descarta la sesión anónima y cambia el ID
        unset($usuario['password']);
        $_SESSION['usuario'] = $usuario;
    }

    public static function cerrar(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}
