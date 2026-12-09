<?php

namespace PAW\src\Core\Security;

class CSRF
{
    // Devuelve el token de la sesión y, si no existe, lo crea
    public static function token(): string
    {
        $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
        return $_SESSION['csrf_token'];
    }

    // El token llega en el formulario o, si el pedido es con fetch, en un header
    public static function esValido(): bool
    {
        $recibido = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        return is_string($recibido) && hash_equals(self::token(), $recibido);
    }
}