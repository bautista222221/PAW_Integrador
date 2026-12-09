<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CrearTablaIntentosLogin extends AbstractMigration
{
    public function change(): void
    {
        $this->table('intentos_login')
            ->addColumn('correo', 'string', ['limit' => 255])
            ->addColumn('fecha', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['correo', 'fecha'])
            ->create();
    }
}