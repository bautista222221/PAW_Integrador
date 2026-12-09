<h2><?= isset($evaluacion) ? 'Edición de Evaluación Final' : 'Creación de Evaluación Final' ?></h2>

<form class="form-cargarEvaluacion" action="<?= isset($evaluacion) ? '/editar-evaluacion' : '/agregar-evaluacion' ?>" method="POST" enctype="multipart/form-data">
    <?php include __DIR__ . "/csrf.php" ?><input type="hidden" name="id_curso" value="<?= htmlspecialchars($_GET['curso']) ?>">
    <?php if (isset($evaluacion)): ?>
        <input type="hidden" name="id_evaluacion" value="<?= htmlspecialchars($evaluacion['id']) ?>">
    <?php endif; ?>

    <div class="input-box mb-4">
        <label for="titulo-eval">Título de la Evaluación:</label>
        <input type="text" class="form-control" name="titulo" id="titulo-eval" placeholder="Ej: Evaluación Integradora Final" value="<?= isset($evaluacion) ? htmlspecialchars($evaluacion['titulo']) : '' ?>" required>
    </div>

    <section id="preguntas-container" class="preguntas-list-container"
        data-preguntas="<?= isset($evaluacion) && !empty($evaluacion['preguntas']) ? htmlspecialchars(json_encode($evaluacion['preguntas']), ENT_QUOTES, 'UTF-8') : '[]' ?>">
    </section>

    <div class="form-actions-eval">
        <button type="button" class="btnCursoAdd btn-agregar-pregunta" onclick="agregarPregunta()">
            <i class="fa-solid fa-plus"></i> Agregar Pregunta
        </button>
        <button type="submit" class="boton-agregarEvaluacion btn-guardar-eval">
            <i class="fa-solid fa-floppy-disk"></i> Guardar Evaluación
        </button>
    </div>
</form>

<script src="/js/components/cargarEvaluacion.js" defer></script>