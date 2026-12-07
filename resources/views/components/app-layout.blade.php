@props([
    'title' => config('app.name'),
])

@php
    $showManagementSidebar = auth()->check() && auth()->user()->can('access-super-admin-panel');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->isLocale('fa') ? 'rtl' : 'ltr' }}" data-theme="light" data-spa-shell="workspace">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf_token" content="{{ csrf_token() }}" />
    <script>
        try {
            document.documentElement.setAttribute('data-theme', localStorage.getItem('theme') === 'dark' ? 'dark' : 'light');
        } catch (error) {
            document.documentElement.setAttribute('data-theme', 'light');
        }
    </script>
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>

<body class="relative min-h-screen overflow-x-hidden bg-base-200 text-base-content">
    <x-toasts />
    <x-confirm-dialog />

    <div id="components-app-layout-1" class="drawer xl:drawer-open">
        <input id="workspace-drawer" type="checkbox" class="drawer-toggle">
        <div id="components-app-layout-2" class="drawer-content min-h-screen">
            <x-header />

            <main class="mx-auto mt-5 w-full max-w-[1430px]" data-spa-content>
                {{ $slot }}
            </main>

            <footer class="mt-8 text-center text-xs opacity-60 pb-4">
                {{ __('Integrated Accounting and Human Resources System') }} {{ __('Version :version', ['version' => config('app.version')]) }}
            </footer>
        </div>

        <div id="components-app-layout-3" class="drawer-side z-50">
            <label for="workspace-drawer" aria-label="{{ __('Close') }}" class="drawer-overlay xl:hidden"></label>
            @if ($showManagementSidebar)
                <x-management-sidebar :drawerId="'workspace-drawer'" :id="'workspace-mobile-menu'" />
            @else
            <aside id="workspace-mobile-menu" class="flex min-h-full w-[min(18rem,calc(100vw-1rem))] flex-col overflow-y-auto border-e border-base-content/10 bg-base-100 p-3 text-base-content shadow-2xl xl:w-64 xl:shadow-none" aria-label="{{ __('Main navigation') }}">
                <div id="components-app-layout-4" class="flex min-h-8 items-center justify-between border-b border-base-content/10 pb-2">
                    <span class="font-semibold text-sm md:text-base">{{ __(config('app.name')) }}</span>
                    <label for="workspace-drawer" class="btn btn-ghost btn-square btn-xs h-7 w-7 xl:hidden" aria-label="{{ __('Close') }}">
                        <span aria-hidden="true" class="text-lg">&times;</span>
                    </label>
                </div>
                @can('access-super-admin-panel')
                    <a href="{{ route('management.dashboard') }}" class="btn btn-ghost mt-3 w-full justify-start text-sm font-medium">
                        {{ __('Admin panel') }}
                    </a>
                @endcan
                <div id="components-app-layout-5" class="mt-3 border-t border-base-content/10 pt-3">
                    <x-sidebar-menu label="Main navigation" />
                </div>
            </aside>
            @endif
        </div>
    </div>

    <div id="components-app-layout-6" data-spa-scripts>
        @stack('scripts')

        @stack('footer')
    </div>
</body>

</html>
