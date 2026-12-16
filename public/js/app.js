class appPAW {
	constructor() {
		document.addEventListener("DOMContentLoaded", () => {
			this.iniciarMenu();
			this.iniciarAccionesGenerales();

			// Sistema de modo oscuro/claro con persistencia en localStorage
			if (document.getElementById("theme-toggle")) {
				PAW.cargarScript("ThemeToggle", "/js/components/themeToggle.js", () => {
					new ThemeToggle().init();
				});
			}
		});
	}

	// Toggle de menú hamburguesa móvil
	iniciarMenu() {
		const hamburger = document.querySelector(".hamburger-icon");
		const navBar = document.querySelector(".nav-bar");
		if (!hamburger || !navBar) return;

		hamburger.addEventListener("click", () => {
			navBar.classList.toggle("nav-bar-active");
			const icon = hamburger.querySelector("i");
			if (icon) {
				icon.classList.toggle("fa-bars");
				icon.classList.toggle("fa-xmark");
			}
		});
	}

	// Acciones que se repiten en varias páginas. En el HTML se usan atributos data-*
	// en lugar de onclick, así el código JS queda fuera de las vistas.
	iniciarAccionesGenerales() {
		document.addEventListener("click", (evento) => {
			const boton = evento.target.closest("[data-accion]");
			if (!boton) return;

			if (boton.dataset.accion === "cerrar-alerta") {
				boton.closest(".alert-banner")?.remove();
			}
			if (boton.dataset.accion === "imprimir") {
				window.print();
			}
		});

		// <form data-confirmar="mensaje">: pide confirmación antes de enviar (por ejemplo, archivar un curso)
		document.addEventListener("submit", (evento) => {
			const formulario = evento.target.closest("form[data-confirmar]");
			if (formulario && !window.confirm(formulario.dataset.confirmar)) {
				evento.preventDefault();
			}
		});

		// <select data-navegar>: al elegir una opción, va a la URL de su value
		document.addEventListener("change", (evento) => {
			if (evento.target.matches("select[data-navegar]")) {
				window.location = evento.target.value;
			}
		});
	}
}

let app = new appPAW();