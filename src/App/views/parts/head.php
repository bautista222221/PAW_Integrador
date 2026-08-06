<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!--
        Script anti-flash: aplica el tema ANTES de renderizar la página.
        Se ejecuta de forma síncrona para evitar el parpadeo visual (FOIT).
        Lee localStorage → preferencia del SO → oscuro como fallback.
    -->
    <script>
        (function () {
            var guardado = localStorage.getItem('pad-theme');
            var tema;
            if (guardado === 'dark' || guardado === 'light') {
                tema = guardado;
            } else {
                tema = window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
            }
            document.documentElement.setAttribute('data-theme', tema);
        })();
    </script>

    <link rel="stylesheet" href="./styles/styles.css">
    <link rel="icon" type="./images/favicon.ico" href="/images/favicon.ico">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <script src="js/components/paw.js"></script>
    <script src="js/app.js" defer></script>
    <script src="js/components/themeToggle.js" defer></script>
    <title><?= htmlspecialchars($titulo ?? 'Sin título') ?></title>
</head>