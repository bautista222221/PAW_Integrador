<?php

namespace PAW\src\Core;

class Request{
    public function uri(){
        return parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    }

    public function method(){
        $method = $_SERVER['REQUEST_METHOD'];
        return ($method === 'HEAD') ? 'GET' : $method;
    }

    public function route(){
        return [
            $this->uri(),
            $this->method()
        ];
    }

    public function get($key){
        return $_POST[$key] ?? $_GET[$key] ?? null;
    }

    public function texto(string $clave, bool $recortar = true): string
    {
        $valor = $this->get($clave);
        if (!is_string($valor)) {
            return '';
        }
        return $recortar ? trim($valor) : $valor;
    }

    public function id(string $clave): int
    {
        $valor = $this->get($clave);
        if (!is_string($valor) || !ctype_digit($valor) || strlen($valor) > 10) {
            return 0;
        }
        $numero = (int) $valor;
        return $numero <= 2147483647 ? $numero : 0;
    }
}