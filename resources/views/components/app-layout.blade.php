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
    <div class="drawer xl:drawer-open">
        <input id="workspace-drawer" type="checkbox" class="drawer-toggle">
        <div class="drawer-content min-h-screen">
            <x-header />

            <main class="mx-auto mt-5 w-full max-w-[1430px] px-5 pb-28 pt-6 lg:px-8 lg:pb-6" data-spa-content>
                {{ $slot }}
            </main>

            <footer class="mt-8 text-center text-xs opacity-60 pb-4">
                {{ __('Integrated Accounting and Human Resources System') }} {{ __('Version :version', ['version' => config('app.version')]) }}
            </footer>
        </div>

        <div class="drawer-side z-50">
            <label for="workspace-drawer" aria-label="{{ __('Close') }}" class="drawer-overlay xl:hidden"></label>
            @if ($showManagementSidebar)
                <x-management-sidebar :drawerId="'workspace-drawer'" :id="'workspace-mobile-menu'" />
            @else
            <aside id="workspace-mobile-menu" class="flex min-h-full w-[min(18rem,calc(100vw-1rem))] flex-col overflow-y-auto border-e border-base-200 bg-base-100 p-4 text-base-content shadow-card xl:w-60 xl:shadow-card" aria-label="{{ __('Main navigation') }}">
                <div class="flex min-h-8 items-center justify-between border-b border-base-200 pb-3">
                    <span class="text-base font-black tracking-tight text-primary">{{ __(config('app.name')) }}</span>
                    <label for="workspace-drawer" class="btn btn-ghost btn-square btn-xs h-7 w-7 xl:hidden" aria-label="{{ __('Close') }}">
                        <span aria-hidden="true" class="text-lg">&times;</span>
                    </label>
                </div>
                @can('access-super-admin-panel')
                    <a href="{{ route('management.dashboard') }}" class="btn btn-ghost mt-3 w-full justify-start text-sm font-medium">
                        {{ __('Admin panel') }}
                    </a>
                @endcan
                <div class="mt-3 border-t border-base-200 pt-3">
                    <x-sidebar-menu label="Main navigation" />
                </div>
            </aside>
            @endif
        </div>
    </div>

    <x-mobile-bottom-nav variant="workspace" />

    <div data-spa-scripts>
        @stack('scripts')

        @stack('footer')
    </div>
</body>

</html>
