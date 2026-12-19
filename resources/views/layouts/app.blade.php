<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Vault Manager')</title>
    <script>
        if (localStorage.getItem('vault_theme') === 'light') {
            document.documentElement.classList.add('theme-light');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="min-h-screen vault-canvas antialiased selection:bg-indigo-500/25"
    x-data="{ sidebarOpen: false }"
    @if (session('status'))
        x-init="$nextTick(() => $store.toast.show(@js(session('status')), 'success'))"
    @elseif ($errors->any())
        x-init="$nextTick(() => $store.toast.show(@js($errors->first()), 'error'))"
    @endif
>
    <div class="flex min-h-screen">
        @include('partials.sidebar')

        <div class="flex flex-1 flex-col min-w-0 lg:pl-64">
            @include('partials.topbar')

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 max-w-7xl w-full mx-auto">
                @yield('content')
            </main>
        </div>
    </div>

    @include('partials.toast')
</body>
</html>
