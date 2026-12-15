class FormularioEvaluacion {
    static TIPOS = {
        'multiple-choice': 'Múltiple Opción',
        'ordenar': 'Ordenar Elementos',
        'completar': 'Completar Texto',
    };

    constructor(formulario) {
        this.formulario = formulario;
        this.preguntas = formulario.querySelector('#preguntas-container');
        this.siguientePregunta = 0; // índice único para los name="preguntas[i][...]"

        formulario.addEventListener('click', (evento) => this.alHacerClic(evento));
        formulario.addEventListener('change', (evento) => this.alCambiar(evento));
        formulario.addEventListener('submit', (evento) => this.alEnviar(evento));

        this.cargarPreguntasIniciales();
    }

    alHacerClic(evento) {
        const boton = evento.target.closest('[data-accion]');
        if (!boton) return;
        const tarjeta = boton.closest('.pregunta-card');

        const acciones = {
            'agregar-pregunta': () => this.agregarPregunta(),
            'eliminar-pregunta': () => this.eliminarPregunta(tarjeta),
            'agregar-opcion': () => this.agregarOpcion(tarjeta),
            'eliminar-opcion': () => this.eliminarOpcion(boton, tarjeta),
        };
        acciones[boton.dataset.accion]?.();
    }

    alCambiar(evento) {
        if (evento.target.matches('[data-rol="tipo"]')) {
            this.mostrarOpciones(evento.target.closest('.pregunta-card'));
        }
    }

    alEnviar(evento) {
        if (this.preguntas.querySelectorAll('.pregunta-card').length === 0) {
            evento.preventDefault();
            alert('⚠️ Debés agregar al menos una pregunta para poder guardar la evaluación.');
            return;
        }

        const fraseSinEspacio = [...this.preguntas.querySelectorAll('.pregunta-card')].find((tarjeta) => {
            if (tarjeta.querySelector('[data-rol="tipo"]').value !== 'completar') return false;
            const frase = tarjeta.querySelector('[name$="[opciones][0][enunciado]"]');
            return !frase?.value.includes('_');
        });

        if (fraseSinEspacio) {
            evento.preventDefault();
            const frase = fraseSinEspacio.querySelector('[name$="[opciones][0][enunciado]"]');
            alert('⚠️ Las preguntas de completar deben incluir al menos un guion bajo (_) para indicar dónde va la respuesta.');
            frase?.focus();
        }
    }

    cargarPreguntasIniciales() {
        let iniciales = [];
        try {
            iniciales = JSON.parse(this.preguntas.dataset.preguntas || '[]');
        } catch (error) {
            console.error('No se pudieron leer las preguntas de la evaluación', error);
        }

        if (iniciales.length > 0) {
            iniciales.forEach((pregunta) => this.agregarPregunta(pregunta));
        } else {
            this.agregarPregunta(); // al crear, se empieza con una pregunta vacía
        }
    }

    // ---------- Preguntas ----------

    agregarPregunta(datos = {}) {
        const i = this.siguientePregunta++;
        const tipo = datos.tipo || 'multiple-choice';
        const e = PAW.escapar;

        const opcionesTipo = Object.entries(FormularioEvaluacion.TIPOS)
            .map(([valor, texto]) => `<option value="${valor}" ${valor === tipo ? 'selected' : ''}>${texto}</option>`)
            .join('');

        const tarjeta = document.createElement('section');
        tarjeta.className = 'pregunta-card';
        tarjeta.dataset.indice = i;
        tarjeta.innerHTML = `
            <div class="pregunta-card-header">
                <h4></h4>
                <button type="button" class="btn-remove-pregunta" data-accion="eliminar-pregunta" title="Eliminar pregunta">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            </div>

            <div class="pregunta-card-body">
                <div class="input-box mb-3">
                    <label for="enunciado-${i}">Enunciado de la Pregunta:</label>
                    <input type="text" class="form-control" id="enunciado-${i}" name="preguntas[${i}][enunciado]" placeholder="Ej: ¿Cuál es la sintaxis correcta para declarar una variable?" value="${e(datos.enunciado)}" required>
                </div>

                <div class="input-box mb-3">
                    <label for="tipo-${i}">Tipo de Ejercicio:</label>
                    <select class="form-select" id="tipo-${i}" name="preguntas[${i}][tipo]" data-rol="tipo">${opcionesTipo}</select>
                </div>

                <div class="opciones-container-box" data-rol="opciones"></div>
            </div>
        `;

        this.preguntas.appendChild(tarjeta);
        this.mostrarOpciones(tarjeta, datos);
        this.renumerarPreguntas();
    }

    eliminarPregunta(tarjeta) {
        tarjeta.remove();
        this.renumerarPreguntas();
    }

    renumerarPreguntas() {
        this.preguntas.querySelectorAll('.pregunta-card').forEach((tarjeta, i) => {
            tarjeta.querySelector('.pregunta-card-header h4').textContent = `Pregunta #${i + 1}`;
        });
    }

    // ---------- Opciones según el tipo de pregunta ----------

    mostrarOpciones(tarjeta, datos = {}) {
        const i = tarjeta.dataset.indice;
        const tipo = tarjeta.querySelector('[data-rol="tipo"]').value;
        const caja = tarjeta.querySelector('[data-rol="opciones"]');
        const e = PAW.escapar;

        if (tipo === 'completar') {
            caja.innerHTML = `
                <div class="opciones-title"><i class="fa-solid fa-pen-to-square"></i> Completar espacios en blanco</div>
                <div class="opciones-completar-box">
                    <div class="input-box mb-3">
                        <label for="frase-${i}">Texto con espacio a completar (usá "_" para indicar el espacio en blanco):</label>
                        <input type="text" class="form-control" id="frase-${i}" name="preguntas[${i}][opciones][0][enunciado]" placeholder="Ej: La etiqueta _ sirve para enlazar un archivo CSS" value="${e(datos.enunciado)}" required>
                    </div>
                    <div class="input-box">
                        <label for="palabra-${i}">Palabra o Respuesta Correcta Esperada:</label>
                        <input type="text" class="form-control" id="palabra-${i}" name="preguntas[${i}][opciones][0][respuesta_correcta]" placeholder="Ej: link" value="${e(datos.palabra_correcta)}" required>
                    </div>
                </div>
            `;
            return;
        }

        const esMultiple = tipo === 'multiple-choice';
        caja.innerHTML = esMultiple ? `
            <div class="opciones-title"><i class="fa-solid fa-list-ul"></i> Opciones de Respuesta (Seleccioná la correcta)</div>
            <div class="opciones-lista" data-rol="lista-opciones"></div>
            <button type="button" class="btnCursoAdd btn-agregar-opcion" data-accion="agregar-opcion">
                <i class="fa-solid fa-plus"></i> Agregar Opción
            </button>
        ` : `
            <div class="opciones-title"><i class="fa-solid fa-arrow-down-1-9"></i> Elementos a Ordenar (Definí el orden correcto)</div>
            <div class="opciones-lista" data-rol="lista-opciones"></div>
            <button type="button" class="btnCursoAdd btn-agregar-opcion" data-accion="agregar-opcion">
                <i class="fa-solid fa-plus"></i> Agregar Elemento
            </button>
        `;

        let opciones = datos.opciones || [];
        if (!esMultiple) {
            // En "ordenar" se muestran en el orden correcto, que es el que define el admin
            opciones = [...opciones].sort((a, b) => (a.posicion_correcta || 0) - (b.posicion_correcta || 0));
        }
        if (opciones.length === 0) {
            opciones = [{}, {}, {}];
        }
        opciones.forEach((opcion) => this.agregarOpcion(tarjeta, opcion.texto, opcion.es_correcta));
    }

    agregarOpcion(tarjeta, texto = '', esCorrecta = false) {
        const esMultiple = tarjeta.querySelector('[data-rol="tipo"]').value === 'multiple-choice';
        const fila = document.createElement('div');
        fila.className = 'opcion-field-row';
        fila.innerHTML = `
            <div class="opcion-input-group">
                <span class="opcion-prefix"></span>
                <input type="text" class="form-control" value="${PAW.escapar(texto)}" required>
            </div>
            ${esMultiple ? `
            <label class="radio-correcta-label">
                <input type="radio" ${esCorrecta ? 'checked' : ''} required>
                <span class="radio-indicator"></span>
                <span class="radio-text">Correcta</span>
            </label>` : ''}
            <button type="button" class="btn-remove-opcion" data-accion="eliminar-opcion" title="Eliminar opción">
                <i class="fa-solid fa-xmark"></i>
            </button>
        `;
        tarjeta.querySelector('[data-rol="lista-opciones"]').appendChild(fila);
        this.renumerarOpciones(tarjeta);
    }

    eliminarOpcion(boton, tarjeta) {
        boton.closest('.opcion-field-row').remove();
        this.renumerarOpciones(tarjeta);
    }

    // Recalcula letras/números, los name de los campos y qué opción es la correcta
    renumerarOpciones(tarjeta) {
        const i = tarjeta.dataset.indice;
        const esMultiple = tarjeta.querySelector('[data-rol="tipo"]').value === 'multiple-choice';
        const filas = [...tarjeta.querySelectorAll('.opcion-field-row')];
        const hayCorrecta = filas.some((fila) => fila.querySelector('input[type="radio"]')?.checked);

        filas.forEach((fila, j) => {
            const marca = esMultiple ? String.fromCharCode(65 + j) : String(j + 1); // A, B, C... o 1, 2, 3...
            fila.querySelector('.opcion-prefix').textContent = marca;

            const texto = fila.querySelector('input[type="text"]');
            texto.name = `preguntas[${i}][opciones][${j}][texto]`;
            texto.placeholder = esMultiple ? `Escribí la opción ${marca}` : `Elemento en posición ${marca}`;
            texto.setAttribute('aria-label', texto.placeholder);

            const radio = fila.querySelector('input[type="radio"]');
            if (radio) {
                radio.name = `preguntas[${i}][correcta]`;
                radio.value = j;
                if (j === 0 && !hayCorrecta) radio.checked = true;
            }

            // Siempre tiene que haber al menos dos opciones
            fila.querySelector('.btn-remove-opcion').style.visibility = filas.length <= 2 ? 'hidden' : 'visible';
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const formulario = document.querySelector('.form-cargarEvaluacion');
    if (!formulario) return;

    const evaluacion = new FormularioEvaluacion(formulario);

    // TEMPORAL: la vista actual todavía usa onclick="agregarPregunta()".
    // Cuando la vista de Twig use data-accion="agregar-pregunta", borrar esta línea.
    window.agregarPregunta = () => evaluacion.agregarPregunta();
});