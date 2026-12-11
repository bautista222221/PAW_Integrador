<?php

namespace PAW\src\App\Modelos;

use PAW\src\Core\Modelo;
use PAW\src\App\Modelos\Usuario;
use PAW\src\Core\Exceptions\InvalidValueFormatException;

class ColeccionUsuarios extends Modelo
{
    public $table = 'usuarios';

    // Valida los datos con la entidad Usuario, guarda la cuenta y la devuelve
    public function registrar(string $nombre, string $correo, string $password, string $confirmacion): array
    {
        if ($password !== $confirmacion) {
            throw new InvalidValueFormatException('Las contraseñas no coinciden.');
        }

        $usuario = new Usuario;
        $usuario->set(['nombre' => $nombre, 'correo' => $correo, 'password' => $password]);

        if ($this->existeEmail($usuario->campos['correo'])) {
            throw new InvalidValueFormatException('El correo electrónico ya está registrado.');
        }

        $this->queryBuilder->insert($this->table, [
            'nombre' => $usuario->campos['nombre'],
            'correo' => $usuario->campos['correo'],
            'password' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        return $this->queryBuilder->select($this->table, ['correo' => $usuario->campos['correo']])[0];
    }

    public function autenticar($email, $password)
    {
        $resultado = $this->queryBuilder->select($this->table, ["correo" => $email]);

        if (empty($resultado)) {
            return null;
        }

        $usuario = new Usuario;
        $usuario->setQueryBuilder($this->queryBuilder);
        $usuario->set($resultado[0]);

        // Intentar autenticar con hash seguro
        if (!password_verify($password, $usuario->campos['password'])) {
            return null;
        }

        return $usuario;
    }

    public function existeEmail($email)
    {
        $resultado = $this->queryBuilder->select($this->table, ["correo" => $email]);
        return !empty($resultado);
    }
}
