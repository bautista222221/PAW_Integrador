<?php
if ($recursoTipo === 'vacio'): ?>
    <p>No hay recurso para esta unidad.</p>
<?php else:
    $rutaOUrlSegura = htmlspecialchars($recursoUrl, ENT_QUOTES, 'UTF-8');
    switch ($recursoTipo):
        case 'youtube':
            if (strpos($recursoUrl, 'youtube.com/watch?v=') !== false) {
                parse_str(parse_url($recursoUrl, PHP_URL_QUERY), $params);
                $videoId = htmlspecialchars($params['v'] ?? '', ENT_QUOTES, 'UTF-8');
            } else {
                $videoId = htmlspecialchars(basename(parse_url($recursoUrl, PHP_URL_PATH)), ENT_QUOTES, 'UTF-8');
            } ?>
            <iframe width="560" height="315" src="https://www.youtube.com/embed/<?= $videoId ?>" frameborder="0" allowfullscreen></iframe>
            <?php break;

        case 'pdf': ?>
            <embed src="<?= $rutaOUrlSegura ?>" type="application/pdf" width="100%" height="600px" />
            <?php break;

        case 'audio': ?>
            <audio controls src="<?= $rutaOUrlSegura ?>">Tu navegador no soporta audio.</audio>
            <?php break;

        case 'imagen': ?>
            <img src="<?= $rutaOUrlSegura ?>" alt="Recurso imagen" style="max-width:100%;" />
            <?php break;

        case 'url': ?>
            <div class="descargar-recurso-card">
                <div class="recurso-info">
                    <div class="recurso-icon-wrapper url-type">
                        <i class="fa-solid fa-link"></i>
                      </div>
                    <div>
                        <span class="recurso-filename">Enlace externo</span>
                        <span class="recurso-subtitle">Recurso complementario en la web</span>
                    </div>
                </div>
                <a href="<?= $rutaOUrlSegura ?>" target="_blank" rel="noopener" class="btn-descargar-recurso"><i class="fa-solid fa-up-right-from-square"></i> Abrir enlace</a>
            </div>
            <?php break;

        case 'archivo':
        default:
            $nombreArchivo = basename($recursoUrl);
            $ext = strtolower(pathinfo($recursoUrl, PATHINFO_EXTENSION));
            
            $iconClass = 'fa-file-arrow-down';
            if (in_array($ext, ['zip', 'rar', '7z', 'tar', 'gz'])) {
                $iconClass = 'fa-file-zipper';
            } elseif (in_array($ext, ['doc', 'docx'])) {
                $iconClass = 'fa-file-word';
            } elseif (in_array($ext, ['xls', 'xlsx'])) {
                $iconClass = 'fa-file-excel';
            } elseif (in_array($ext, ['ppt', 'pptx'])) {
                $iconClass = 'fa-file-powerpoint';
            } elseif (in_array($ext, ['txt', 'md'])) {
                $iconClass = 'fa-file-lines';
            } ?>
            <div class="descargar-recurso-card">
                <div class="recurso-info">
                    <div class="recurso-icon-wrapper file-type">
                        <i class="fa-solid <?= $iconClass ?>"></i>
                    </div>
                    <div>
                        <span class="recurso-filename"><?= htmlspecialchars($nombreArchivo, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="recurso-subtitle">Archivo de recursos para descargar</span>
                    </div>
                </div>
                <a href="<?= $rutaOUrlSegura ?>" download class="btn-descargar-recurso"><i class="fa-solid fa-download"></i> Descargar archivo</a>
            </div>
            <?php break;
    endswitch;
endif; ?>
