<?php
// Un error fatal muestra la vista 500 sin controlador, por eso se verifica $this
$mensajes = isset($this) ? [
    'success' => $this->getFlash('success'),
    'danger'  => $this->getFlash('error'),
] : [];
?>
<?php foreach (array_filter($mensajes) as $tipo => $mensaje): ?>
    <div class="alert-banner alert-<?= $tipo ?>">
        <span><?= htmlspecialchars($mensaje) ?></span>
        <button type="button" onclick="this.parentElement.remove()">&times;</button>
    </div>
<?php endforeach; ?>