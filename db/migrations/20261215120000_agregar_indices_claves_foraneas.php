<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AgregarIndicesClavesForaneas extends AbstractMigration
{
    public function change(): void
    {
        $this->table('preguntas')->addIndex(['id_evaluacion'])->update();
        $this->table('opciones')->addIndex(['id_pregunta'])->update();
        $this->table('evaluaciones')->addIndex(['curso_id'])->update();
        $this->table('temas')->addIndex(['curso_id'])->update();
        $this->table('modulos')->addIndex(['curso_id'])->update();
        $this->table('comentarios')->addIndex(['curso_id'])->update();
        $this->table('inscripciones')->addIndex(['usuario_id', 'curso_id'])->update();
        $this->table('progresos')->addIndex(['usuario_id', 'modulo_id'])->update();
    }
}
