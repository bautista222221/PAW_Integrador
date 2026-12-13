class PAW {
    // nuevoElemento("script", "", {src: URL, name: "nombreDelScript"})
    static nuevoElemento(tag, contenido, atributos = {}) {
        let elemento = document.createElement(tag);

        for (const atributo in atributos) {
            elemento.setAttribute(atributo, atributos[atributo])
        }
        if (contenido.tagName)
            elemento.appendChild(contenido);
        else
            elemento.appendChild(document.createTextNode(contenido));

        return elemento;
    }

    static escapar(texto) {
        return String(texto ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    static cargarScript(nombre, url, fnCallback = null) {
        let elemento = document.querySelector("script#" + nombre);
        if (!elemento) {
            // Creo el tag <script>
            elemento = this.nuevoElemento("script", "", { src: url, id: nombre });
            // Funcion de Callback
            if (fnCallback)
                elemento.addEventListener("load", fnCallback);
            document.head.appendChild(elemento);
        }

        return elemento;
    }
}