<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex">
    <meta name="googlebot" content="noindex, nofollow, noarchive, nosnippet">

    <script>
        (function () {
            try {
                var saved = localStorage.getItem('karatsetu-theme');
                if (saved === 'dark') {
                    document.documentElement.classList.add('dark', 'app-dark');
                    document.documentElement.style.colorScheme = 'dark';
                } else {
                    document.documentElement.classList.remove('dark', 'app-dark');
                    document.documentElement.style.colorScheme = 'light';
                }
            } catch (e) {}
        })();
    </script>
    <style>
        html {
            background-color: #f8faf9;
        }
        html.dark,
        html.app-dark {
            background-color: #091413;
        }
    </style>

    <title inertia>{{ config('app.name', 'Laravel') }}</title>

    <link rel="icon" type="image/svg+xml" href="/favicon_v2.svg">
    <link rel="icon" type="image/png" sizes="96x96" href="/favicon_v2-96x96.png">
    <link rel="icon" type="image/png" sizes="48x48" href="/favicon_v2-48x48.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/favicon_v2-192x192.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon_v2-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon_v2-16x16.png">
    <link rel="shortcut icon" href="/favicon_v2.ico">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon_v2.png">

    @routes
    @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
    @inertiaHead
</head>

<body class="font-sans antialiased">
    @inertia
</body>

</html>
