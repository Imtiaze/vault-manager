<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In — Vault Manager')</title>
    <script>
        if (localStorage.getItem('vault_theme') === 'light') {
            document.documentElement.classList.add('theme-light');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen vault-canvas antialiased flex items-center justify-center p-4">
    @yield('content')
</body>
</html>
