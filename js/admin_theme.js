// =================================================================
//  LÓGICA DEL TEMA CLARO/OSCURO DEL PANEL DE ADMINISTRACIÓN
// =================================================================
// Este archivo centraliza la lógica que antes se repetía en cada
// página de administración. Se incluye al final del <body> de cada
// página admin (admin_pagos.php, admin_comisiones.php, admin_usuarios.php).
(function () {
    const themeToggle = document.getElementById('theme-toggle');
    if (!themeToggle) return;

    const themeIcon = themeToggle.querySelector('i');
    const body = document.body;

    const enableDarkMode = () => {
        body.classList.add('dark-mode');
        themeIcon.classList.replace('fa-moon', 'fa-sun');
        localStorage.setItem('theme', 'dark');
    };

    const disableDarkMode = () => {
        body.classList.remove('dark-mode');
        themeIcon.classList.replace('fa-sun', 'fa-moon');
        localStorage.setItem('theme', 'light');
    };

    // Al cargar la página, aplicamos el tema que el admin usó la última vez.
    if (localStorage.getItem('theme') === 'dark') {
        enableDarkMode();
    }

    // Cuando el admin hace clic en el botón, cambiamos el tema.
    themeToggle.addEventListener('click', () => {
        if (body.classList.contains('dark-mode')) {
            disableDarkMode();
        } else {
            enableDarkMode();
        }
    });
})();
