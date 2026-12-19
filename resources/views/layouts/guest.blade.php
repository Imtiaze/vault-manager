<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" id="vault-theme-color" content="#13161C">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Vault Manage">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>@yield('title', 'Sign In — Vault Manager')</title>
    <script>
        if (localStorage.getItem('vault_theme') === 'light') {
            document.documentElement.classList.add('theme-light');
            var meta = document.getElementById('vault-theme-color');
            if (meta) meta.setAttribute('content', '#F8FAFC');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen vault-canvas antialiased flex items-center justify-center p-4">
    @yield('content')
</body>
</html>
