class ListaOrdenable {
    constructor(lista) {
        this.lista = lista;
        this.arrastrado = null;

        // Mouse
        lista.addEventListener('dragstart', (evento) => this.empezar(evento.target));
        lista.addEventListener('dragover', (evento) => {
            evento.preventDefault();
            this.mover(evento.clientY);
        });
        lista.addEventListener('dragend', () => this.terminar());

        // Pantalla táctil
        lista.addEventListener('touchstart', (evento) => {
            if (evento.target.closest('.item-handle')) {
                this.empezar(evento.target);
            }
        }, { passive: true });
        lista.addEventListener('touchmove', (evento) => {
            if (!this.arrastrado) return;
            evento.preventDefault(); // evita que la página se desplace mientras se arrastra
            this.mover(evento.touches[0].clientY);
        }, { passive: false });
        lista.addEventListener('touchend', () => this.terminar());
    }

    empezar(elemento) {
        this.arrastrado = elemento.closest('.sortable-item');
        this.arrastrado?.classList.add('dragging');
    }

    // Ubica el elemento arrastrado antes del primer elemento cuyo centro está debajo del puntero
    mover(y) {
        if (!this.arrastrado) return;

        const siguiente = [...this.lista.querySelectorAll('.sortable-item:not(.dragging)')]
            .find((item) => {
                const caja = item.getBoundingClientRect();
                return y < caja.top + caja.height / 2;
            });
        this.lista.insertBefore(this.arrastrado, siguiente ?? null);
    }

    // Guarda la posición de cada elemento en su campo oculto (1 = el de más arriba)
    terminar() {
        if (!this.arrastrado) return;
        this.arrastrado.classList.remove('dragging');
        this.arrastrado = null;

        this.lista.querySelectorAll('.sortable-item').forEach((item, i) => {
            item.querySelector('.input-orden').value = i + 1;
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.sortable-list').forEach((lista) => new ListaOrdenable(lista));
});f