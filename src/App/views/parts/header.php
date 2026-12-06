<header>
    <h1>
        <a class="logo" href="/">
            <img src="images/PAD.png" alt="PAD Logo">
        </a>
    </h1>
    <nav class="nav-bar">
        <ul>
            <li>
                <a href="/cursos" class="nav-link">Cursos</a>
            </li>
            <?php if (isset($_SESSION['usuario'])): ?>
                <li>
                    <a href="/user-profile" class="nav-link profile-link"><i class="fa-solid fa-circle-user"></i> Mi perfil</a>
                </li>
                <?php if (($_SESSION['usuario']['tipo_usuario'] ?? '') === 'admin'): ?>
                    <li>
                        <a href="/dashboard" class="nav-link"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
                    </li>
                <?php endif; ?>
                <li>
                    <a href="/logout" class="nav-btn nav-btn-outline">Cerrar sesión</a>
                </li>
            <?php else: ?>
                <li>
                    <a href="/login" class="nav-btn nav-btn-solid">Acceder</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
    <!-- Botón de cambio de tema (oscuro/claro) -->
    <button id="theme-toggle" class="theme-toggle-btn" aria-label="Cambiar a modo claro" title="Cambiar tema">
        <i class="fa-solid fa-moon" id="theme-icon"></i>
    </button>
    <button class="hamburger-icon"><i class="fa-solid fa-bars"></i></button>
</header>

<?php
// Renderizar banners de mensajes flash globales (success/error)
if (isset($this) && method_exists($this, 'getFlash')):
    $msgSuccess = $this->getFlash('success');
    $msgError = $this->getFlash('error');
    
    if ($msgSuccess): ?>
        <div class="alert-banner alert-success">
            <span><?= htmlspecialchars($msgSuccess) ?></span>
            <button onclick="this.parentElement.remove()">&times;</button>
        </div>
    <?php endif;
    
    if ($msgError): ?>
        <div class="alert-banner alert-danger">
            <span><?= htmlspecialchars($msgError) ?></span>
            <button onclick="this.parentElement.remove()">&times;</button>
        </div>
    <?php endif;
endif; ?>