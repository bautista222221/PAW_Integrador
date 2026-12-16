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

        return $this->buscarPorCorreo($usuario->campos['correo']);
    }

    // Busca sin distinguir mayúsculas: Ana@x.com y ana@x.com son la misma cuenta
    private function buscarPorCorreo(string $correo): ?array
    {
        $resultado = $this->queryBuilder->selectRaw(
            'SELECT * FROM usuarios WHERE LOWER(correo) = LOWER(:correo) LIMIT 1',
            ['correo' => $correo]
        );
        return $resultado[0] ?? null;
    }

    public function autenticar($email, $password)
    {
        $fila = $this->buscarPorCorreo($email);

        if ($fila === null) {
            return null;
        }

        $usuario = new Usuario;
        $usuario->setQueryBuilder($this->queryBuilder);
        $usuario->set($fila);

        // Intentar autenticar con hash seguro
        if (!password_verify($password, $usuario->campos['password'])) {
            return null;
        }

        return $usuario;
    }

    public function existeEmail($email)
    {
        return $this->buscarPorCorreo((string) $email) !== null;
    }
}
