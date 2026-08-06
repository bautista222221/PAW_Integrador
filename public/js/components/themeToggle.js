/**
 * ThemeToggle — Sistema de modo oscuro/claro con persistencia en localStorage
 * 
 * Conceptos aplicados:
 *  - Clases ES6 con constructor e instanciación
 *  - localStorage API para persistencia del lado del cliente
 *  - window.matchMedia para detectar preferencia del SO
 *  - Manipulación del DOM (atributos, clases, íconos)
 *  - Eventos: click, transitionend
 * 
 * Flujo:
 *  1. Al construir: lee localStorage → aplica el tema sin esperar al DOM
 *  2. init(): busca el botón toggle y asocia eventos
 *  3. toggle(): cambia el tema, guarda en localStorage, anima el ícono
 */

class ThemeToggle {
    // Clave de almacenamiento en localStorage
    static STORAGE_KEY = 'pad-theme';

    constructor() {
        // Detectar y aplicar tema al instanciar (el script en head.php ya lo hace,
        // pero esto asegura sincronización del ícono)
        this.tema = this.obtenerTemaActual();
    }

    /**
     * Obtiene el tema actualmente activo.
     * Prioridad: localStorage → preferencia del SO → oscuro
     * @returns {'dark'|'light'}
     */
    obtenerTemaActual() {
        const guardado = localStorage.getItem(ThemeToggle.STORAGE_KEY);
        if (guardado === 'dark' || guardado === 'light') return guardado;

        // Respetar preferencia del sistema operativo
        const prefiereClaro = window.matchMedia('(prefers-color-scheme: light)').matches;
        return prefiereClaro ? 'light' : 'dark';
    }

    /**
     * Inicializa el toggle: busca el botón, sincroniza el ícono y agrega el listener.
     * Debe llamarse después de que el DOM esté listo.
     */
    init() {
        this.boton = document.getElementById('theme-toggle');
        this.icono = document.getElementById('theme-icon');

        if (!this.boton || !this.icono) {
            console.warn('[ThemeToggle] Botón #theme-toggle no encontrado en el DOM.');
            return;
        }

        // Sincronizar ícono con el tema actual
        this.actualizarIcono();

        // Evento de click
        this.boton.addEventListener('click', () => this.toggle());

        // Escuchar cambios en la preferencia del SO (para usuarios sin preferencia guardada)
        window.matchMedia('(prefers-color-scheme: light)').addEventListener('change', (e) => {
            if (!localStorage.getItem(ThemeToggle.STORAGE_KEY)) {
                this.tema = e.matches ? 'light' : 'dark';
                this.aplicarTema();
                this.actualizarIcono();
            }
        });
    }

    /**
     * Alterna entre modo oscuro y claro.
     * Aplica transición suave a toda la página.
     */
    toggle() {
        this.tema = this.tema === 'dark' ? 'light' : 'dark';

        // Guardar elección del usuario en localStorage
        localStorage.setItem(ThemeToggle.STORAGE_KEY, this.tema);

        // Habilitar transición global por un instante
        document.documentElement.classList.add('theme-transitioning');
        setTimeout(() => {
            document.documentElement.classList.remove('theme-transitioning');
        }, 400);

        // Aplicar tema y animar ícono
        this.aplicarTema();
        this.animarIcono();
    }

    /**
     * Aplica el atributo data-theme al elemento <html>
     */
    aplicarTema() {
        document.documentElement.setAttribute('data-theme', this.tema);
    }

    /**
     * Actualiza el ícono del botón según el tema actual.
     * Oscuro → muestra luna | Claro → muestra sol
     */
    actualizarIcono() {
        if (!this.icono) return;

        if (this.tema === 'dark') {
            this.icono.className = 'fa-solid fa-moon';
            this.boton.setAttribute('title', 'Cambiar a modo claro');
            this.boton.setAttribute('aria-label', 'Cambiar a modo claro');
        } else {
            this.icono.className = 'fa-solid fa-sun';
            this.boton.setAttribute('title', 'Cambiar a modo oscuro');
            this.boton.setAttribute('aria-label', 'Cambiar a modo oscuro');
        }
    }

    /**
     * Anima el ícono con una rotación al cambiar de tema.
     */
    animarIcono() {
        if (!this.boton) return;

        this.boton.classList.add('switching');

        // Esperar a que termine la animación para cambiar el ícono
        setTimeout(() => {
            this.actualizarIcono();
            this.boton.classList.remove('switching');
        }, 200);
    }
}
