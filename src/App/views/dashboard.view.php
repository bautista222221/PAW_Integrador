<?php include "parts/head.php" ?>

<body>
    <?php include "parts/header.php" ?>

    <main class="dashboard-main">

        <!-- Hero del Dashboard -->
        <section class="dashboard-hero">
            <div class="dashboard-hero-content">
                <h2><i class="fa-solid fa-chart-line"></i> Dashboard</h2>
                <p>Panel de estadísticas en tiempo real de la plataforma.</p>
            </div>
            <button id="btn-refresh-dashboard" class="btn-refresh" title="Actualizar datos">
                <i class="fa-solid fa-rotate-right"></i>
                <span>Actualizar</span>
            </button>
        </section>

        <!-- Alerta de error (oculta por defecto) -->
        <div id="dashboard-alerta" class="dashboard-alerta" style="display:none;">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span></span>
        </div>

        <!-- ================================================================
             SECCIÓN 1: KPI Cards
             Los números se cargan dinámicamente vía fetch() a /api/stats
             ================================================================ -->
        <section class="dashboard-kpis">

            <div class="kpi-card kpi-usuarios" id="kpi-usuarios">
                <div class="kpi-icon">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div class="kpi-info">
                    <span class="kpi-numero">—</span>
                    <label>Usuarios registrados</label>
                </div>
                <div class="kpi-deco"></div>
            </div>

            <div class="kpi-card kpi-cursos" id="kpi-cursos">
                <div class="kpi-icon">
                    <i class="fa-solid fa-book-open"></i>
                </div>
                <div class="kpi-info">
                    <span class="kpi-numero">—</span>
                    <label>Cursos disponibles</label>
                </div>
                <div class="kpi-deco"></div>
            </div>

            <div class="kpi-card kpi-aprobados" id="kpi-aprobados">
                <div class="kpi-icon">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div class="kpi-info">
                    <span class="kpi-numero">—</span>
                    <label>Evaluaciones aprobadas</label>
                </div>
                <div class="kpi-deco"></div>
            </div>

            <div class="kpi-card kpi-tickets" id="kpi-tickets">
                <div class="kpi-icon">
                    <i class="fa-solid fa-headset"></i>
                </div>
                <div class="kpi-info">
                    <span class="kpi-numero">—</span>
                    <label>Tickets de soporte</label>
                </div>
                <div class="kpi-deco"></div>
            </div>

        </section>

        <!-- ================================================================
             SECCIÓN 2: Gráficos
             Cada <canvas> es inicializado por dashboard.js usando Chart.js
             ================================================================ -->
        <section class="dashboard-charts">

            <div class="chart-card">
                <div class="chart-card-header">
                    <h3><i class="fa-solid fa-person-chalkboard"></i> Inscriptos por curso</h3>
                    <span class="chart-badge">Barras</span>
                </div>
                <div class="chart-canvas-wrapper">
                    <canvas id="chartInscriptos"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-card-header">
                    <h3><i class="fa-solid fa-circle-half-stroke"></i> Resultados de evaluaciones</h3>
                    <span class="chart-badge">Dona</span>
                </div>
                <div class="chart-canvas-wrapper">
                    <canvas id="chartResultados"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-card-header">
                    <h3><i class="fa-solid fa-bars-progress"></i> Progreso promedio por curso</h3>
                    <span class="chart-badge">Barras</span>
                </div>
                <div class="chart-canvas-wrapper">
                    <canvas id="chartProgreso"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-card-header">
                    <h3><i class="fa-solid fa-arrow-trend-up"></i> Registros de usuarios por día</h3>
                    <span class="chart-badge">Línea</span>
                </div>
                <div class="chart-canvas-wrapper">
                    <canvas id="chartRegistros"></canvas>
                </div>
            </div>

        </section>

    </main>

    <?php include "parts/footer.php" ?>

    <!-- Carga Chart.js desde CDN y luego inicializa el Dashboard -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            PAW.cargarScript('ChartJS', 'https://cdn.jsdelivr.net/npm/chart.js', function () {
                PAW.cargarScript('DashboardJS', 'js/components/dashboard.js', function () {
                    new Dashboard().init();
                });
            });
        });
    </script>

</body>
