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
    <title>@yield('title', 'Vault Manager')</title>
    <script>
        if (localStorage.getItem('vault_theme') === 'light') {
            document.documentElement.classList.add('theme-light');
            var meta = document.getElementById('vault-theme-color');
            if (meta) meta.setAttribute('content', '#F8FAFC');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="min-h-screen vault-canvas antialiased selection:bg-indigo-500/25"
    x-data="{
        sidebarOpen: false,
        sidebarHidden: localStorage.getItem('vault_sidebar_hidden') === '1',
        toggleSidebarDesktop() {
            this.sidebarHidden = !this.sidebarHidden;
            localStorage.setItem('vault_sidebar_hidden', this.sidebarHidden ? '1' : '0');
            setTimeout(() => window.dispatchEvent(new Event('resize')), 210);
        }
    }"
    @if (session('status'))
        x-init="$nextTick(() => $store.toast.show(@js(session('status')), 'success'))"
    @elseif ($errors->any())
        x-init="$nextTick(() => $store.toast.show(@js($errors->first()), 'error'))"
    @endif
>
    <div class="flex min-h-screen">
        @include('partials.sidebar')

        <div
            class="flex flex-1 flex-col min-w-0 transition-[padding] duration-200 ease-out"
            :class="sidebarHidden ? 'lg:pl-0' : 'lg:pl-64'"
        >
            @include('partials.topbar')

            <main class="flex-1 px-4 pt-5 pb-24 md:py-6 sm:px-6 lg:px-8 max-w-7xl w-full mx-auto">
                @yield('content')
            </main>
        </div>
    </div>

    @include('partials.mobile-nav')
    @include('partials.search-modal')
    @include('partials.vault-pin-modal')
    @include('partials.toast')
</body>
</html>
