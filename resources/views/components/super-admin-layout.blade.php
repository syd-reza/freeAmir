@props(['title' => __('Super-Admin Panel')])

@php
    $user = auth()->user();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light" data-spa-shell="management">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf_token" content="{{ csrf_token() }}">
    <script>
        try {
            document.documentElement.setAttribute('data-theme', localStorage.getItem('theme') === 'dark' ? 'dark' : 'light')
        } catch (e) {}
    </script>
    <title>{{ $title }} | {{ __(config('app.name')) }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    class="admin-shell min-h-screen overflow-x-hidden bg-base-200 text-base-content antialiased dark:bg-slate-950 dark:text-slate-100"
    dir="{{ app()->getLocale() === 'fa' ? 'rtl' : 'ltr' }}">
    <div class="drawer md:drawer-open">
        <input id="management-drawer" type="checkbox" class="drawer-toggle">
        <div class="drawer-content min-h-screen">
            <header
                class="sticky top-0 z-30 border-b border-base-200 bg-base-100/90 backdrop-blur-xl dark:border-slate-800 dark:bg-slate-900/90">
                <div class="flex h-14 items-center gap-1.5 px-2 sm:h-16 sm:gap-2 sm:px-4 lg:h-20 lg:px-6 xl:px-8">
                    <label for="management-drawer"
                        class="drawer-button grid h-8 w-8 shrink-0 place-items-center rounded-lg border border-slate-200 text-slate-600 sm:h-9 sm:w-9 sm:rounded-xl md:hidden dark:border-slate-700"
                        aria-controls="management-sidebar" aria-label="{{ __('Menu') }}"><svg class="h-4 w-4 sm:h-5 sm:w-5"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                        </svg>
                    </label>
                    <div class="min-w-0 flex-1 md:w-48 md:flex-none">
                        <p class="text-[8px] text-slate-400 sm:text-[9px] lg:text-[10px]">{{ __('Management') }} /
                            {{ $title }}</p>
                        <h1 class="mt-0.5 truncate text-xs font-bold text-slate-800 sm:text-sm lg:text-base dark:text-white">
                            {{ $title }}</h1>
                    </div>
                    <form method="GET" action="{{ route('users.index') }}" role="search"
                        class="mx-auto hidden w-full max-w-md lg:block">
                        <label class="relative block">
                            <span
                                class="pointer-events-none absolute inset-y-0 start-3 grid place-items-center text-slate-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <circle cx="11" cy="11" r="7" stroke-width="1.8" />
                                    <path stroke-linecap="round" stroke-width="1.8" d="m20 20-4-4" />
                                </svg></span>
                            <input type="search" name="search"
                                value="{{ request()->routeIs('users.index') ? request('search') : '' }}"
                                placeholder="{{ __('Search users, companies, and records...') }}"
                                class="h-11 w-full rounded-full border border-base-300 bg-base-100 ps-10 pe-4 text-xs outline-none transition placeholder:text-base-content/50 focus:border-primary focus:ring-4 focus:ring-primary/10 dark:border-slate-700 dark:bg-slate-800">
                        </label>
                    </form>
                    <div class="ms-auto flex shrink-0 items-center gap-1 sm:gap-1.5 lg:gap-2">
                        <label
                            class="swap swap-rotate grid h-8 w-8 cursor-pointer place-items-center rounded-lg border border-slate-200 text-slate-500 sm:h-9 sm:w-9 sm:rounded-xl lg:h-10 lg:w-10 dark:border-slate-700"
                            aria-label="{{ __('Dark mode') }}">
                            <input type="checkbox" value="dark" class="theme-controller">
                            <svg class="swap-off h-4 w-4 lg:h-5 lg:w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path d="M12 18a6 6 0 1 0 0-12 6 6 0 0 0 0 12Zm0-16v2m0 16v2M2 12h2m16 0h2" />
                            </svg>
                            <svg class="swap-on h-4 w-4 fill-current lg:h-5 lg:w-5" viewBox="0 0 24 24">
                                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z" />
                            </svg>
                        </label>
                        <details class="dropdown dropdown-end">
                            <summary
                                class="flex h-8 cursor-pointer list-none items-center rounded-lg border border-slate-200 px-2 text-[10px] sm:h-9 sm:rounded-xl sm:text-[11px] lg:h-10 lg:px-3 lg:text-xs dark:border-slate-700">
                                {{ app()->isLocale('fa') ? 'FA' : 'EN' }}
                            </summary>
                            <div
                                class="dropdown-content z-50 mt-2 w-32 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl sm:w-36 lg:w-40 lg:p-2 dark:border-slate-700 dark:bg-slate-900">
                                @foreach (['fa' => __('Farsi'), 'en' => __('English')] as $locale => $label)
                                    <form id="management-locale-{{ $locale }}-form" method="POST"
                                        action="{{ route('locale') }}">
                                        @csrf
                                        <input type="hidden" name="locale" value="{{ $locale }}">
                                        <button
                                            class="w-full rounded-lg px-2 py-1.5 text-start text-[10px] sm:text-[11px] lg:px-3 lg:py-2 lg:text-xs hover:bg-slate-100 dark:hover:bg-slate-800">
                                            {{ $label }}
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        </details>
                        <details class="dropdown dropdown-end">
                            <summary
                                class="flex cursor-pointer list-none items-center gap-1 rounded-lg p-1 hover:bg-slate-50 sm:gap-1.5 sm:rounded-xl lg:gap-2 lg:p-1.5 dark:hover:bg-slate-800">
                                <span
                                    class="grid h-7 w-7 place-items-center rounded-lg bg-primary text-xs font-bold text-primary-content sm:h-8 sm:w-8 sm:rounded-xl lg:h-9 lg:w-9 lg:text-sm">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span><span
                                    class="hidden max-w-24 truncate text-[10px] font-bold sm:block md:text-[11px] lg:max-w-28 lg:text-xs">{{ $user->name }}</span>
                            </summary>
                            <ul
                                class="dropdown-content menu z-50 mt-2 rounded-xl border border-slate-200 bg-white p-1.5 text-[10px] shadow-xl sm:text-[11px] lg:p-2 lg:text-xs dark:border-slate-700 dark:bg-slate-900">
                                <li class="menu-title"><span
                                        class="truncate font-normal text-slate-400">{{ $user->email }}</span>
                                </li>
                                <li><a href="{{ route('management.settings') }}">{{ __('Settings') }}</a></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="w-full text-start text-error">{{ __('Logout') }}</button>
                                    </form>
                                </li>
                            </ul>
                        </details>
                    </div>
                </div>
                <x-impersonation-banner within-sticky-header />
            </header>
            <main class="relative w-full min-w-0 px-5 pb-28 pt-6 sm:px-6 lg:px-8 lg:pb-10 xl:px-10" data-spa-content>
                {{ $slot }}</main>
            <footer
                class="flex w-full flex-wrap justify-between gap-2 border-t border-slate-200 px-4 py-5 text-[10px] text-slate-400 sm:px-6 xl:px-8 dark:border-slate-800">
                <span>{{ __(config('app.name')) }} · {{ __('Version') }}
                    {{ localizeNumber(config('app.version')) }}</span><span>{{ __('Super-Admin Panel') }}</span>
            </footer>
        </div>
        <div class="drawer-side z-50">
            <label for="management-drawer" aria-label="{{ __('Close') }}" class="drawer-overlay"></label>
            <x-management-sidebar drawerId="management-drawer" />
        </div>
    </div>
    <x-mobile-bottom-nav variant="management" />

    <div data-spa-scripts>
        @stack('scripts')
        @stack('footer')
    </div>
</body>

</html>
