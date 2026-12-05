<!DOCTYPE html>
<html class="<?= htmlspecialchars($htmlClass ?? '') ?>" lang="es">
<?php include "parts/head.php" ?>

<body>
    <?php include "parts/header.php" ?>
    <main>
        <section class="presentacion">
            <h2>Plataforma de Aprendizaje Dinámico</h2>
            <p>Somos una plataforma de aprendizaje dinámico con retroalimentación inmediata</p>
            <p>Contamos con cursos orientados en diferentes lenguajes de programación</p>
        </section>
        <section class="seccion-cursos">
            <div class="tarjeta">
                <h2>Cursos Destacados</h2>
                <a href="/cursos"><img src="/images/portadaCurso.jpg" alt="Imagen de un curso destacado"></a>
            </div>
            <div class="tarjeta">
                <h2>Beneficios de la Plataforma</h2>
                <p>Aprende a tu ritmo</p>
                <p>Cursos Online con corrección automática</p>
                <a href="/cursos">Ver Cursos</a>
            </div>
        </section>
    </main>
    <?php include "parts/footer.php" ?>