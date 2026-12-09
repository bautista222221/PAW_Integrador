<?php

namespace PAW\src\App\Modelos;

use PAW\src\Core\Modelo;

class ColeccionIntentosLogin extends Modelo
{
    private const MAXIMO = 5;

    public $table = 'intentos_login';

    public function registrarFallo(string $correo): void
    {
        $this->queryBuilder->insert($this->table, ['correo' => $correo]);
    }

    public function estaBloqueado(string $correo): bool
    {
        $sql = "SELECT COUNT(*) AS total
                FROM intentos_login
                WHERE correo = :correo
                  AND fecha > CURRENT_TIMESTAMP - INTERVAL '15 minutes'";
        $resultado = $this->queryBuilder->selectRaw($sql, ['correo' => $correo]);

        return $resultado[0]['total'] >= self::MAXIMO;
    }

    public function limpiar(string $correo): void
    {
        $this->queryBuilder->delete($this->table, ['correo' => $correo]);
    }
}
