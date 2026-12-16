// Aplica el tema (claro u oscuro) antes de que se dibuje la página, para que no "parpadee".
(function () {
    let tema;
    try {
        tema = localStorage.getItem('pad-theme');
    } catch (e) {
        tema = null; // navegadores que bloquean localStorage
    }
    if (tema !== 'dark' && tema !== 'light') {
        tema = window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
    }
    document.documentElement.setAttribute('data-theme', tema);
})();
