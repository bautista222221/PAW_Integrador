class FormularioCurso {
    constructor(formulario) {
        this.formulario = formulario;
        this.temario = formulario.querySelector('#temario-container');
        this.modulos = formulario.querySelector('#modulos-container');
        this.cajaRecomendaciones = formulario.querySelector('#recomendaciones');
        this.campoRecomendaciones = formulario.querySelector('#recomendaciones_json');
        this.cargandoIA = formulario.querySelector('#cargandoIA');
        this.siguienteModulo = 0; // índice único para los name="modulos[i][...]"

        formulario.addEventListener('click', (evento) => this.alHacerClic(evento));
        formulario.addEventListener('input', (evento) => this.alCambiar(evento));
        formulario.addEventListener('change', (evento) => this.alCambiar(evento));

        this.cargarRecomendacionesGuardadas();
        this.cargarModulosIniciales();
    }

    alHacerClic(evento) {
        const boton = evento.target.closest('[data-accion]');
        if (!boton) return;

        const acciones = {
            'agregar-tema': () => this.agregarTema(),
            'eliminar-tema': () => this.eliminarTema(boton),
            'agregar-modulo': () => this.agregarModulo(),
            'eliminar-modulo': () => this.eliminarModulo(boton),
            'quitar-archivo': () => this.quitarArchivo(boton),
            'consultar-ia': () => this.consultarIA(),
            'agregar-recomendacion': () => this.agregarRecomendacion(),
            'eliminar-recomendacion': () => this.eliminarRecomendacion(Number(boton.dataset.indice)),
        };
        acciones[boton.dataset.accion]?.();
    }

    alCambiar(evento) {
        const campo = evento.target;
        if (campo.closest('[data-rol="recomendacion"]')) {
            this.guardarRecomendacionesEnCampo();
        }
        if (campo.matches('[data-rol="link"], [data-rol="archivo"]')) {
            this.alternarLinkYArchivo(campo.closest('.modulo'));
        }
    }

    // ---------- Temario ----------

    agregarTema() {
        const tema = document.createElement('div');
        tema.className = 'tema-item';
        tema.innerHTML = `
            <label class="form-label"></label>
            <input type="text" class="form-control mb-2" name="temario[]" required>
            <button class="btnCursoAdd mb-2" type="button" data-accion="eliminar-tema">Eliminar tema</button>
        `;
        this.temario.insertBefore(tema, this.temario.querySelector('#btnAgregarTema'));
        this.renumerarTemas();
    }

    eliminarTema(boton) {
        boton.closest('.tema-item').remove();
        this.renumerarTemas();
    }

    renumerarTemas() {
        this.temario.querySelectorAll('.tema-item').forEach((tema, i) => {
            const etiqueta = tema.querySelector('label');
            etiqueta.textContent = `Tema ${i + 1}`;
            etiqueta.htmlFor = `tema-${i}`;
            tema.querySelector('input').id = `tema-${i}`;
        });
    }

    // ---------- Módulos ----------
    
    cargarModulosIniciales() {
        let iniciales = [];
        try {
            iniciales = JSON.parse(this.modulos.dataset.modulos || '[]');
        } catch (error) {
            console.error('No se pudieron leer los módulos del curso', error);
        }

        if (iniciales.length > 0) {
            iniciales.forEach((modulo) => this.agregarModulo(modulo));
        } else {
            this.agregarModulo(); // al crear un curso, se empieza con un módulo vacío
        }
    }

    agregarModulo(datos = {}) {
        const i = this.siguienteModulo++;
        const esEdicion = this.modulos.dataset.isEdit === 'true';
        const e = PAW.escapar;

        // Un módulo tiene un archivo subido (a /uploads o a Cloudinary) o un link externo
        const url = datos.url || '';
        const esArchivo = url.startsWith('/uploads/') || url.startsWith('https://res.cloudinary.com/');
        const link = esArchivo ? '' : url;
        const archivo = esArchivo ? url : '';

        const modulo = document.createElement('article');
        modulo.className = 'modulo';
        modulo.innerHTML = `
            <input type="hidden" name="modulos[${i}][id]" value="${e(datos.id)}">
            ${esEdicion ? `<input type="hidden" name="modulos[${i}][url_existente]" data-rol="url-existente" value="${e(archivo)}">` : ''}

            <div class="mb-3">
                <label for="modulo-titulo-${i}" class="form-label">Título del módulo</label>
                <input type="text" class="form-control" id="modulo-titulo-${i}" name="modulos[${i}][titulo]" value="${e(datos.titulo)}" placeholder="Ej: Introducción al tema" required>
            </div>

            <div class="mb-3">
                <label for="modulo-descripcion-${i}" class="form-label">Descripción</label>
                <textarea class="form-control" id="modulo-descripcion-${i}" name="modulos[${i}][descripcion]" rows="2" placeholder="Describí brevemente lo que se aprenderá en este módulo..." required>${e(datos.descripcion)}</textarea>
            </div>

            <div class="contenido-unico-container mb-3">
                <h4>Contenido del módulo</h4>

                <div class="mb-2">
                    <label for="contenido-link-${i}" class="form-label">Link al contenido (opcional)</label>
                    <input type="url" class="form-control" id="contenido-link-${i}" name="modulos[${i}][link]" data-rol="link" value="${e(link)}">
                </div>

                <div class="mb-2">
                    <label for="contenido-archivo-${i}" class="form-label">Subir archivo (opcional)</label>
                    ${esEdicion && archivo ? `
                    <div class="archivo-actual mb-1" data-rol="archivo-actual">
                        Archivo actual: <a href="${e(archivo)}" target="_blank" rel="noopener">${e(archivo.split('/').pop())}</a>
                        <button type="button" class="btn-quitar-archivo" data-accion="quitar-archivo"><i class="fa-solid fa-trash-can"></i> Quitar archivo</button>
                    </div>` : ''}
                    <input type="file" class="form-control" id="contenido-archivo-${i}" name="modulos[${i}][archivo]" data-rol="archivo">
                </div>
            </div>

            <button class="btnCursoAdd" type="button" data-accion="eliminar-modulo">Eliminar módulo</button>
        `;
        this.modulos.appendChild(modulo);

        // Si ya tiene link, no se puede subir archivo, y al revés
        modulo.querySelector('[data-rol="archivo"]').disabled = link !== '';
        modulo.querySelector('[data-rol="link"]').disabled = archivo !== '';
        this.renumerarModulos();
    }

    eliminarModulo(boton) {
        boton.closest('.modulo').remove();
        this.renumerarModulos();
    }

    renumerarModulos() {
        this.modulos.querySelectorAll(':scope > .modulo').forEach((modulo, i) => {
            modulo.setAttribute('aria-label', `Módulo ${i + 1}`);
        });
    }

    // Al editar: borra el archivo que tenía el módulo, para poder poner otro o un link
    quitarArchivo(boton) {
        if (!confirm('¿Seguro que querés quitar este archivo?')) return;

        const modulo = boton.closest('.modulo');
        modulo.querySelector('[data-rol="url-existente"]').value = ''; // el servidor lo toma como eliminado
        modulo.querySelector('[data-rol="archivo-actual"]').remove();
        modulo.querySelector('[data-rol="link"]').disabled = false;
        modulo.querySelector('[data-rol="archivo"]').disabled = false;
    }

    alternarLinkYArchivo(modulo) {
        const link = modulo.querySelector('[data-rol="link"]');
        const archivo = modulo.querySelector('[data-rol="archivo"]');
        const tieneArchivoActual = modulo.querySelector('[data-rol="archivo-actual"]') !== null;

        archivo.disabled = link.value.trim() !== '';
        link.disabled = archivo.files.length > 0 || tieneArchivoActual;
    }

    // ---------- Recomendaciones de la IA ----------

    async consultarIA() {
        const titulo = this.formulario.querySelector('#titulo').value.trim();
        const descripcion = this.formulario.querySelector('#descripcion').value.trim();
        const temario = [...this.formulario.querySelectorAll('input[name="temario[]"]')]
            .map((campo) => campo.value.trim())
            .filter((tema) => tema !== '');

        if (!titulo || !descripcion || temario.length === 0) {
            alert('Completá título, descripción y al menos un tema para obtener recomendaciones.');
            return;
        }

        this.cargandoIA.style.display = 'block';
        this.cajaRecomendaciones.style.display = 'none';

        try {
            const respuesta = await fetch('/modelo-ia', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ titulo, descripcion, temario }),
            });
            const datos = await respuesta.json();

            if (!respuesta.ok || datos.error) {
                throw new Error(datos.error || 'No se pudo consultar a la IA.');
            }
            this.mostrarRecomendaciones(Array.isArray(datos.recomendaciones) ? datos.recomendaciones : []);
        } catch (error) {
            this.mostrarError(error.message);
        } finally {
            this.cargandoIA.style.display = 'none';
        }
    }

    mostrarError(mensaje) {
        this.cajaRecomendaciones.style.display = 'block';
        this.cajaRecomendaciones.classList.replace('alert-info', 'alert-danger');
        this.cajaRecomendaciones.textContent = `Error: ${mensaje}`; // textContent nunca interpreta HTML
    }

    cargarRecomendacionesGuardadas() {
        try {
            const guardadas = JSON.parse(this.campoRecomendaciones.value || '[]');
            if (Array.isArray(guardadas) && guardadas.length > 0) {
                this.mostrarRecomendaciones(guardadas);
            }
        } catch (error) {
            console.error('No se pudieron leer las recomendaciones guardadas', error);
        }
    }

    mostrarRecomendaciones(recomendaciones) {
        this.cajaRecomendaciones.style.display = 'block';
        this.cajaRecomendaciones.classList.replace('alert-danger', 'alert-info');

        if (recomendaciones.length === 0) {
            this.cajaRecomendaciones.textContent = 'No se encontraron recomendaciones.';
            return;
        }

        this.cajaRecomendaciones.innerHTML = `
            <strong>Recomendaciones IA:</strong>
            <div class="mt-2 mb-3" data-rol="lista-recomendaciones"></div>
            <button type="button" class="btn btn-sm btn-secondary" data-accion="agregar-recomendacion">Agregar recomendación</button>
        `;
        this.dibujarRecomendaciones(recomendaciones.map((rec) => ({
            titulo: rec.titulo || '',
            descripcion: rec.descripcion || '',
            incluir: true,
        })));
    }

    dibujarRecomendaciones(recomendaciones) {
        const lista = this.cajaRecomendaciones.querySelector('[data-rol="lista-recomendaciones"]');
        const e = PAW.escapar;

        // Los textos vienen de la IA o del usuario: se escapan antes de ponerlos en el HTML
        lista.innerHTML = recomendaciones.map((rec, i) => `
            <fieldset class="mb-3 p-3 border rounded" data-rol="recomendacion">
                <legend class="h6">Recomendación ${i + 1}</legend>

                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="rec-incluir-${i}" data-campo="incluir" ${rec.incluir ? 'checked' : ''}>
                    <label class="form-check-label" for="rec-incluir-${i}">Incluir esta recomendación</label>
                </div>

                <div class="mb-3">
                    <label for="rec-titulo-${i}" class="form-label">Título</label>
                    <input type="text" class="form-control form-control-sm" id="rec-titulo-${i}" data-campo="titulo" placeholder="Título" value="${e(rec.titulo)}">
                </div>

                <div class="mb-3">
                    <label for="rec-descripcion-${i}" class="form-label">Descripción</label>
                    <textarea class="form-control form-control-sm" id="rec-descripcion-${i}" data-campo="descripcion" rows="2" placeholder="Descripción (opcional)">${e(rec.descripcion)}</textarea>
                </div>

                <button type="button" class="btn btn-sm btn-outline-danger" data-accion="eliminar-recomendacion" data-indice="${i}">Eliminar</button>
            </fieldset>
        `).join('');

        this.guardarRecomendacionesEnCampo();
    }

    // Lee lo que está escrito ahora en pantalla, para no perder cambios al agregar o borrar
    leerRecomendaciones() {
        return [...this.cajaRecomendaciones.querySelectorAll('[data-rol="recomendacion"]')].map((rec) => ({
            titulo: rec.querySelector('[data-campo="titulo"]').value.trim(),
            descripcion: rec.querySelector('[data-campo="descripcion"]').value.trim(),
            incluir: rec.querySelector('[data-campo="incluir"]').checked,
        }));
    }

    agregarRecomendacion() {
        this.dibujarRecomendaciones([...this.leerRecomendaciones(), { titulo: '', descripcion: '', incluir: true }]);
    }

    eliminarRecomendacion(indice) {
        const recomendaciones = this.leerRecomendaciones();
        recomendaciones.splice(indice, 1);
        this.dibujarRecomendaciones(recomendaciones);
    }

    // El servidor recibe las recomendaciones elegidas como JSON en un campo oculto
    guardarRecomendacionesEnCampo() {
        const elegidas = this.leerRecomendaciones()
            .filter((rec) => rec.incluir && rec.titulo !== '')
            .map(({ titulo, descripcion }) => ({ tipo: 'Recomendación', titulo, descripcion }));

        this.campoRecomendaciones.value = JSON.stringify(elegidas);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const formulario = document.querySelector('.form-cargarCurso');
    if (!formulario) return;

    const cursos = new FormularioCurso(formulario);

    // TEMPORAL: las vistas actuales todavía usan onclick="agregarModulo()", etc.
    // Cuando las vistas de Twig usen data-accion, borrar este bloque.
    Object.assign(window, {
        agregarTema: () => cursos.agregarTema(),
        eliminarTema: (boton) => cursos.eliminarTema(boton),
        agregarModulo: () => cursos.agregarModulo(),
        consultarIA: () => cursos.consultarIA(),
    });
});