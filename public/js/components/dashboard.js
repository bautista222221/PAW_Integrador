/**
 * Dashboard — Sistema de estadísticas en tiempo real para administradores.
 *
 * Conceptos de PAW aplicados:
 *  - fetch() asíncrono con async/await
 *  - Promise.all() para peticiones paralelas
 *  - Manipulación del DOM (querySelector, textContent, classList)
 *  - requestAnimationFrame para animación de contadores
 *  - Chart.js para visualización de datos
 *  - Consumo de endpoints PHP que retornan JSON (mini API REST interna)
 *  - Manejo de errores con try/catch en cada fetch
 *  - Detección de tema (oscuro/claro) para adaptar colores de los gráficos
 */

class Dashboard {
    // Base de la API interna
    static API_BASE = '/api';

    // Máximo de caracteres antes de truncar etiquetas de cursos
    static MAX_LABEL = 22;

    constructor() {
        // Almacena instancias de Chart.js para poder destruirlas al refrescar
        this.charts = {};
        this.cargando = false;
    }

    /**
     * Retorna los colores de texto/grilla adaptados al tema actual (oscuro o claro).
     * Lee el atributo data-theme del <html> que gestiona ThemeToggle.
     *
     * @returns {{ muted: string, secondary: string, grid: string, legend: string }}
     */
    obtenerColoresUI() {
        const tema = document.documentElement.getAttribute('data-theme');
        const esClaro = tema === 'light' ||
            (!tema && window.matchMedia('(prefers-color-scheme: light)').matches);

        return {
            muted: esClaro ? '#4b5563' : '#9ca3af',   // Texto de ejes
            secondary: esClaro ? '#1f2937' : '#d1d5db',   // Texto principal de ejes
            grid: esClaro ? 'rgba(0,0,0,0.07)' : 'rgba(255,255,255,0.05)',
            legend: esClaro ? '#374151' : '#d1d5db',
        };
    }

    /**
     * Trunca una etiqueta larga agregando "…" al final.
     * @param {string} label
     * @param {number} max - máximo de caracteres
     * @returns {string}
     */
    truncarLabel(label, max = Dashboard.MAX_LABEL) {
        return label.length > max ? label.slice(0, max - 1) + '…' : label;
    }

    /**
     * Punto de entrada: carga KPIs y los 4 gráficos en paralelo.
     */
    async init() {
        this.mostrarSkeletons(true);

        try {
            // Cargar KPIs y gráficos en paralelo usando Promise.all()
            await Promise.all([
                this.cargarKPIs(),
                this.renderInscriptosPorCurso(),
                this.renderDistribucionResultados(),
                this.renderProgresoPromedio(),
                this.renderRegistrosPorDia(),
            ]);
        } catch (error) {
            console.error('[Dashboard] Error al cargar datos:', error);
            this.mostrarAlertaError('No se pudieron cargar las estadísticas. Revisá la consola para más detalles.');
        } finally {
            this.mostrarSkeletons(false);
        }

        // Botón de refresh manual
        const btnRefresh = document.getElementById('btn-refresh-dashboard');
        if (btnRefresh) {
            btnRefresh.addEventListener('click', () => this.refresh());
        }
    }

    // -------------------------------------------------------------------------
    // KPIs
    // -------------------------------------------------------------------------

    /**
     * Consulta /api/stats y anima los contadores de los 4 KPI cards.
     */
    async cargarKPIs() {
        const datos = await this.fetchJSON(Dashboard.API_BASE + '/stats');
        if (!datos) return;

        this.animarContador('kpi-usuarios', datos.usuarios);
        this.animarContador('kpi-cursos', datos.cursos);
        this.animarContador('kpi-aprobados', datos.evaluaciones_aprobadas);
        this.animarContador('kpi-tickets', datos.tickets_soporte);
    }

    /**
     * Anima un número desde 0 hasta 'destino' usando requestAnimationFrame.
     * @param {string} cardId - ID del card contenedor
     * @param {number} destino - Número final a mostrar
     */
    animarContador(cardId, destino) {
        const el = document.querySelector(`#${cardId} .kpi-numero`);
        if (!el) return;

        const duracion = 900; // ms
        const inicio = performance.now();

        const paso = (ahora) => {
            const progreso = Math.min((ahora - inicio) / duracion, 1);
            // Easing: ease-out cúbico para que se desacelere al llegar
            const eased = 1 - Math.pow(1 - progreso, 3);
            el.textContent = Math.floor(eased * destino);
            if (progreso < 1) {
                requestAnimationFrame(paso);
            } else {
                el.textContent = destino;
            }
        };

        requestAnimationFrame(paso);
    }

    // -------------------------------------------------------------------------
    // Gráficos
    // -------------------------------------------------------------------------

    /**
     * Gráfico de barras horizontales: inscriptos por curso.
     * Los nombres largos se truncan con truncarLabel().
     * Endpoint: GET /api/inscriptos-por-curso
     */
    async renderInscriptosPorCurso() {
        const datos = await this.fetchJSON(Dashboard.API_BASE + '/inscriptos-por-curso');
        if (!datos) return;

        const ui = this.obtenerColoresUI();
        // Truncar etiquetas largas
        const labelsCortos = datos.labels.map(l => this.truncarLabel(l));

        this.crearChart('chartInscriptos', 'bar', labelsCortos, datos.data, {
            label: 'Inscriptos',
            colores: this.generarColores(datos.labels.length, 0.8),
            opciones: {
                indexAxis: 'y', // Barras horizontales
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        // Tooltip muestra el nombre completo aunque la etiqueta esté truncada
                        callbacks: {
                            title: (items) => datos.labels[items[0].dataIndex],
                        },
                    },
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { color: ui.muted, stepSize: 1 },
                        grid: { color: ui.grid },
                    },
                    y: {
                        ticks: { color: ui.secondary },
                        grid: { display: false },
                    },
                },
            },
        });
    }

    /**
     * Gráfico de dona: distribución de resultados de evaluaciones.
     * Endpoint: GET /api/distribucion-resultados
     */
    async renderDistribucionResultados() {
        const datos = await this.fetchJSON(Dashboard.API_BASE + '/distribucion-resultados');
        if (!datos) return;

        const ui = this.obtenerColoresUI();

        this.crearChart('chartResultados', 'doughnut', datos.labels, datos.data, {
            label: 'Evaluaciones',
            colores: ['rgba(16, 185, 129, 0.85)', 'rgba(239, 68, 68, 0.85)'],
            opciones: {
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: ui.legend, padding: 16 },
                    },
                },
                cutout: '65%',
            },
        });
    }

    /**
     * Gráfico de barras verticales: progreso promedio por curso.
     * Los nombres largos se truncan con truncarLabel().
     * Endpoint: GET /api/progreso-promedio
     */
    async renderProgresoPromedio() {
        const datos = await this.fetchJSON(Dashboard.API_BASE + '/progreso-promedio');
        if (!datos) return;

        const ui = this.obtenerColoresUI();
        const labelsCortos = datos.labels.map(l => this.truncarLabel(l));

        this.crearChart('chartProgreso', 'bar', labelsCortos, datos.data, {
            label: 'Progreso promedio (%)',
            colores: this.generarColores(datos.labels.length, 0.75, 180),
            opciones: {
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: { color: ui.muted, callback: (v) => v + '%' },
                        grid: { color: ui.grid },
                    },
                    x: {
                        ticks: {
                            color: ui.secondary,
                            maxRotation: 30,
                            minRotation: 0,
                        },
                        grid: { display: false },
                    },
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            title: (items) => datos.labels[items[0].dataIndex],
                            label: (item) => ` ${item.raw}% completado`,
                        },
                    },
                },
            },
        });
    }

    /**
     * Gráfico de línea: registros de usuarios por día (últimos 30 días).
     * Reemplaza el gráfico por mes que era inútil en proyectos de prueba.
     * Endpoint: GET /api/registros-por-mes
     */
    async renderRegistrosPorDia() {
        const datos = await this.fetchJSON(Dashboard.API_BASE + '/registros-por-mes');
        if (!datos) return;

        const ui = this.obtenerColoresUI();

        this.crearChart('chartRegistros', 'line', datos.labels, datos.data, {
            label: 'Usuarios registrados',
            colores: ['rgba(20, 184, 166, 0.15)'],
            borderColor: 'rgba(20, 184, 166, 1)',
            opciones: {
                elements: {
                    line: { tension: 0.4 },
                    point: { radius: 5, backgroundColor: '#14b8a6', borderColor: '#14b8a6' },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { color: ui.muted, stepSize: 1 },
                        grid: { color: ui.grid },
                    },
                    x: {
                        ticks: { color: ui.secondary },
                        grid: { display: false },
                    },
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (item) => ` ${item.raw} registro${item.raw !== 1 ? 's' : ''}`,
                        },
                    },
                },
            },
        });
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Crea o actualiza un gráfico Chart.js en el canvas indicado.
     */
    crearChart(canvasId, tipo, labels, data, opciones = {}) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;

        // Destruir gráfico previo para evitar memory leaks
        if (this.charts[canvasId]) {
            this.charts[canvasId].destroy();
        }

        const colores = opciones.colores || ['rgba(20, 184, 166, 0.8)'];

        this.charts[canvasId] = new Chart(canvas, {
            type: tipo,
            data: {
                labels,
                datasets: [{
                    label: opciones.label || '',
                    data,
                    backgroundColor: colores,
                    borderColor: opciones.borderColor || colores,
                    borderWidth: tipo === 'line' ? 2 : 0,
                    borderRadius: tipo === 'bar' ? 6 : 0,
                    fill: tipo === 'line',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                animation: { duration: 800, easing: 'easeOutQuart' },
                ...(opciones.opciones || {}),
            },
        });
    }

    /**
     * Genera un array de colores HSL con opacidad dada y matiz inicial.
     */
    generarColores(cantidad, opacidad = 0.8, matizInicial = 170) {
        return Array.from({ length: cantidad }, (_, i) => {
            const h = (matizInicial + i * 37) % 360;
            return `hsla(${h}, 70%, 55%, ${opacidad})`;
        });
    }

    /**
     * Hace un fetch() JSON con manejo de errores.
     * Retorna el objeto parseado o null si falla.
     */
    async fetchJSON(url) {
        try {
            const respuesta = await fetch(url, {
                headers: { 'Accept': 'application/json' },
            });
            if (!respuesta.ok) {
                throw new Error(`HTTP ${respuesta.status} en ${url}`);
            }
            return await respuesta.json();
        } catch (err) {
            console.error('[Dashboard] fetchJSON error:', err.message);
            return null;
        }
    }

    /**
     * Destruye todos los gráficos y vuelve a cargar todo.
     */
    async refresh() {
        const btn = document.getElementById('btn-refresh-dashboard');
        const icon = btn?.querySelector('i');

        if (btn) btn.disabled = true;
        if (icon) icon.classList.add('fa-spin');

        Object.values(this.charts).forEach(c => c.destroy());
        this.charts = {};

        await this.init();

        if (btn) btn.disabled = false;
        if (icon) icon.classList.remove('fa-spin');
    }

    /**
     * Muestra u oculta el estado de carga (skeleton) en las cards de KPI.
     */
    mostrarSkeletons(mostrar) {
        document.querySelectorAll('.kpi-numero').forEach(el => {
            el.classList.toggle('skeleton-loading', mostrar);
        });
    }

    /**
     * Muestra un banner de error en el dashboard.
     */
    mostrarAlertaError(mensaje) {
        const contenedor = document.getElementById('dashboard-alerta');
        if (!contenedor) return;
        contenedor.querySelector('span').textContent = mensaje;
        contenedor.style.display = 'flex';
    }
}

// Los scripts con defer se ejecutan en orden: cuando llega este, Chart.js ya está cargado
document.addEventListener('DOMContentLoaded', () => new Dashboard().init());
