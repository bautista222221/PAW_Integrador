<form class="form-cargarCurso" action="<?= isset($curso) ? '/editar-curso' : '/agregar-curso' ?>" method="POST" enctype="multipart/form-data">
    <?php include __DIR__ . "/csrf.php" ?>

    <?php if (isset($curso)): ?>
        <input type="hidden" name="id_curso" value="<?= htmlspecialchars($curso->campos['id']) ?>">
    <?php endif; ?>

    <section class="sec-cursos" aria-labelledby="datos-curso">
        <h2 id="datos-curso">Datos del curso</h2>

        <fieldset class="mb-3">
            <legend>Título del curso</legend>
            <input type="text" class="form-control" id="titulo" name="titulo"
                placeholder="Ej: Introducción a la programación" value="<?= isset($curso) ? htmlspecialchars($curso->campos['titulo']) : '' ?>" required>
        </fieldset>

        <fieldset class="mb-3">
            <legend>Descripción corta</legend>
            <textarea class="form-control" id="descripcion" name="descripcion" rows="2" required><?= isset($curso) ? htmlspecialchars($curso->campos['descripcion']) : '' ?></textarea>
        </fieldset>

        <fieldset class="mb-3" id="temario-container">
            <legend>Temario</legend>
            <?php if (isset($temas) && !empty($temas)): ?>
                <?php foreach ($temas as $tIdx => $tema): ?>
                    <div class="tema-item">
                        <label for="tema-<?= $tIdx ?>" class="form-label">Tema <?= $tIdx + 1 ?></label>
                        <input type="text" class="form-control mb-2" id="tema-<?= $tIdx ?>" name="temario[]" value="<?= htmlspecialchars($tema['titulo']) ?>" required>
                        <?php if ($tIdx > 0): ?>
                            <button class="btnCursoAdd mb-2" type="button" onclick="eliminarTema(this)">Eliminar tema</button>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="tema-item">
                    <label for="tema-0" class="form-label">Tema 1</label>
                    <input type="text" class="form-control mb-2" id="tema-0" name="temario[]" required>
                </div>
            <?php endif; ?>
            <button class="btnCursoAdd" id="btnAgregarTema" type="button" onclick="agregarTema()">Agregar otro tema</button>
        </fieldset>

        <fieldset class="mb-3">
            <input type="hidden" id="recomendaciones_json" name="recomendaciones_json" value='<?= isset($curso) ? htmlspecialchars(json_encode($curso->campos['recomendaciones'] ?? [])) : '' ?>'>

            <legend>Recomendaciones IA</legend>
            <button type="button" class="btn btn-primary mb-2" onclick="consultarIA()">Obtener recomendaciones</button>

            <div id="cargandoIA" class="alert alert-warning d-flex align-items-center mt-2" style="display:none;">
                <svg class="spinner-border flex-shrink-0 me-2" role="status" style="width: 1.5rem; height: 1.5rem;" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle class="spinner-path" cx="8" cy="8" r="7" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                </svg>
                <strong>Consultando IA...</strong> Por favor, espere.
            </div>

            <section id="recomendaciones" class="alert alert-info mt-2 p-3" style="display:none; max-height: 250px; overflow-y: auto; border-radius: .375rem;"></section>
        </fieldset>

    </section>

    <section class="sec-cursos" aria-labelledby="modulos-curso">
        <h2 id="modulos-curso">Módulos</h2>
        <article id="modulos-container" class="modulo" aria-label="Módulos del curso"
            data-is-edit="<?= isset($curso) ? 'true' : 'false' ?>"
            data-modulos="<?= isset($modulos) && !empty($modulos) ? htmlspecialchars(json_encode($modulos), ENT_QUOTES, 'UTF-8') : '[]' ?>">
            <!-- Los módulos se cargarán dinámicamente mediante JS para mantener consistencia de índices -->
        </article>
        <button class="btnCursoAdd" type="button" onclick="agregarModulo()">Agregar otro módulo</button>
    </section>

    <section class="sec-cursos" aria-labelledby="extras">
        <h2 id="extras">Datos adicionales</h2>

        <fieldset class="mb-3">
            <legend>Imagen del curso</legend>
            <?php if (isset($curso) && !empty($curso->campos['imagen'])): ?>
                <div class="mb-2">
                    <img src="<?= htmlspecialchars($curso->campos['imagen']) ?>" alt="Imagen actual" style="max-width: 120px; border-radius: 4px; display: block; margin-bottom: 0.5rem;">
                    <span style="font-size: 0.9rem; opacity: 0.8;">Dejar en blanco para conservar la imagen actual.</span>
                </div>
            <?php endif; ?>
            <input type="file" class="form-control" id="imagen" name="imagen" accept="image/*">
        </fieldset>

        <fieldset class="mb-3">
            <legend>Nivel</legend>
            <?php $select_nivelVal = isset($curso) ? $curso->campos['nivel'] : 'básico'; ?>
            <select class="form-select" id="nivel" name="nivel">
                <option value="básico" <?= $select_nivelVal === 'básico' ? 'selected' : '' ?>>Básico</option>
                <option value="intermedio" <?= $select_nivelVal === 'intermedio' ? 'selected' : '' ?>>Intermedio</option>
                <option value="avanzado" <?= $select_nivelVal === 'avanzado' ? 'selected' : '' ?>>Avanzado</option>
            </select>
        </fieldset>

        <fieldset class="mb-3">
            <legend>Duración estimada (Horas)</legend>
            <input type="number" class="form-control" id="duracion" name="duracion" min="1" required placeholder="Ej: 4" value="<?= isset($curso) ? htmlspecialchars($curso->campos['duracion']) : '' ?>">
        </fieldset>
    </section>

    <button class="boton-agregarCurso" type="submit"><?= isset($curso) ? 'Guardar Cambios' : 'Guardar curso' ?></button>
</form>

<script src="/js/components/cargarCurso.js" defer></script>