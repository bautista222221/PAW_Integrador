<?php include "parts/head.php" ?>

<body>
    <?php include "parts/header.php" ?>
    <main>
        <form class="form-evalucion" action="/resolver-evaluacion" method="POST">
            <?php include "parts/csrf.php" ?>
            <!-- Curso asociado a la evaluación -->
            <input type="hidden" name="id_curso" value="<?= htmlspecialchars($_GET['curso'] ?? '') ?>">

            <?php foreach ($evaluacion['preguntas'] as $index => $preg): ?>
                <fieldset class="mb-4">
                    <legend>
                        <strong>Pregunta <?= $index + 1 ?> (<?= ucfirst($preg['tipo']) ?>):</strong>
                        <?= htmlspecialchars($preg['enunciado']) ?>
                    </legend>

                    <?php
                    if ($preg['tipo'] === 'multiple-choice'):
                        $opciones = $preg['opciones'];
                        shuffle($opciones);
                        foreach ($opciones as $opcion): ?>
                            <label>
                                <input type="radio" name="respuestas[<?= $index ?>]"
                                    value="<?= htmlspecialchars($opcion['id']) ?>" required>
                                <?= htmlspecialchars($opcion['texto']) ?>
                            </label><br>
                        <?php endforeach; ?>

                    <?php elseif ($preg['tipo'] === 'completar'): ?>
                        <p>
                            <?php
                            // El enunciado de tipo completar está directamente en $preg['enunciado'], con _ como espacio para completar
                            $oracion = htmlspecialchars($preg['enunciado']);
                            $input = '<input type="text" name="respuestas[' . $index . ']" placeholder="Tu respuesta" class="form-control d-inline-block" style="display:inline-block; width:auto; max-width:200px; margin:0 0.5rem;" required>';
                            echo preg_replace('/_+/', $input, $oracion);
                            ?>
                        </p>


                    <?php elseif ($preg['tipo'] === 'ordenar'):
                        // Barajar opciones para que aparezcan en orden aleatorio
                        $opciones = $preg['opciones'];
                        shuffle($opciones);
                    ?>
                        <div class="ordenar-container">
                            <p class="ordenar-instruccion"><i class="fa-solid fa-arrows-up-down"></i> Arrastrá los elementos para ordenarlos de arriba hacia abajo (el de más arriba es la posición 1):</p>
                            <ul class="sortable-list">
                                <?php foreach ($opciones as $opIndex => $opcion): ?>
                                    <li class="sortable-item" draggable="true" data-id="<?= $opcion['id'] ?>">
                                        <div class="item-handle">
                                            <i class="fa-solid fa-grip-lines"></i>
                                        </div>
                                        <span class="item-text"><?= htmlspecialchars($opcion['texto']) ?></span>
                                        <input type="hidden" name="respuestas[<?= $index ?>][<?= $opcion['id'] ?>]" class="input-orden" value="<?= $opIndex + 1 ?>">
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </fieldset>
            <?php endforeach; ?>

            <section>
                <button class="btn-enviar-resp" type="submit">Enviar respuestas</button>
            </section>
        </form>
    </main>
    <?php include "parts/footer.php" ?>

    <script src="/js/components/resolverEvaluacion.js" defer></script>
</body>