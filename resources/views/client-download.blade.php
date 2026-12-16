<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#e7f3ef">
    <title>Reputalis</title>
    @include('pulse-pwa-head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e7f3ef;
            color: #1c2b33;
            font-family: Inter, system-ui, sans-serif;
        }
        main {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            width: min(360px, 100%);
            padding: calc(32px + env(safe-area-inset-top, 0px)) 24px calc(32px + env(safe-area-inset-bottom, 0px));
        }
        img {
            width: min(240px, 72%);
            height: auto;
        }
        .rule {
            width: 36px;
            height: 3px;
            margin: 32px 0 0;
            border-radius: 99px;
            background: #2aa4e0;
        }
        button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 48px;
            margin-top: 32px;
            padding: 0 28px;
            border: 0;
            border-radius: 14px;
            background: #0e7f88;
            color: #fff;
            font: inherit;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }
        button:hover { background: #0c6c78; }
        #download-help {
            margin: 24px 0 0;
            color: #7d9198;
            font-size: 15px;
            line-height: 1.45;
        }
        #download-help[hidden] { display: none; }
    </style>
</head>
<body>
    <main>
        <img src="{{ asset('img/pulse-wordmark.png') }}" alt="Reputalis" width="240" height="44">
        <span class="rule"></span>
        <button type="button" id="download-app">Descargar Reputalis</button>
        <p id="download-help" hidden></p>
    </main>
    <script>
    (function () {
        var deferred = null;
        var button = document.getElementById('download-app');
        var help = document.getElementById('download-help');
        var iphoneHelp = 'Para poner el icono en el iPhone: pulsa Compartir y luego «Añadir a pantalla de inicio». Al abrirlo, inicia sesión en la aplicación.';
        var otherHelp = 'Para instalarla, abre el menú del navegador y elige «Instalar aplicación» o «Añadir a pantalla de inicio». Al abrirla, inicia sesión en la aplicación.';

        window.addEventListener('beforeinstallprompt', function (event) {
            event.preventDefault();
            deferred = event;
        });

        button.addEventListener('click', function () {
            if (deferred) {
                var prompt = deferred;
                deferred = null;
                prompt.prompt();
                return;
            }

            var ios = /iphone|ipad|ipod/i.test(navigator.userAgent);
            help.hidden = false;
            help.textContent = ios ? iphoneHelp : otherHelp;
        });
    })();
    </script>
</body>
</html>
