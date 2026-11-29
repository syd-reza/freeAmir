@props(['drawerId' => null, 'embedded' => false])

@php
    $user = auth()->user();
    $hasWorkspace = $user->fiscalYears()->exists();
    $isDrawer = ! $embedded;
    $navigation = [
        [
            __('Dashboard'),
            route('management.dashboard'),
            request()->routeIs('management.dashboard'),
            'M4 13h6V4H4v9Zm0 7h6v-4H4v4Zm10 0h6v-9h-6v9Zm0-16v4h6V4h-6Z',
        ],
        [
            __('Companies'),
            route('companies.index'),
            request()->routeIs('companies.*'),
            'M3 21h18M6 21V7l6-4 6 4v14M9 10h1m4 0h1M9 14h1m4 0h1',
        ],
        [
            __('Fiscal years'),
            route('fiscal-years.index'),
            request()->routeIs('fiscal-years.*'),
            'M3 5h18v16H3V5Zm4-3v6m10-6v6M3 11h18',
        ],
        [
            __('Users'),
            route('users.index'),
            request()->routeIs('users.*'),
            'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm13 10v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75',
        ],
        [
            __('Roles'),
            route('roles.index'),
            request()->routeIs('roles.*'),
            'M12 3 4 7v5c0 5 3.4 8 8 9 4.6-1 8-4 8-9V7l-8-4Zm-3 9 2 2 4-4',
        ],
        [
            __('Permissions'),
            route('permissions.index'),
            request()->routeIs('permissions.*'),
            'M15 7a4 4 0 1 0-7.9 1H3v4h3v3h3v-3h2.1A4 4 0 0 0 15 7Z',
        ],
        [
            __('Activity log'),
            route('management.activity-logs.index'),
            request()->routeIs('management.activity-logs.*'),
            'M4 19V9m5 10V5m5 14v-7m5 7V3',
        ],
        [
            __('Settings'),
            route('management.settings'),
            request()->routeIs('management.settings'),
            'M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM19 12h2M3 12h2m7-9v2m0 14v2m6.36-2.64-1.42-1.42M7.05 7.05 5.64 5.64m12.72 0-1.42 1.42M7.05 16.95l-1.41 1.41',
        ],
    ];
@endphp

<aside @if ($isDrawer) id="management-sidebar" @endif
    @class([
        'relative flex flex-col overflow-y-auto bg-[#15263b] text-slate-300 shadow-2xl',
        'min-h-full w-[min(18rem,calc(100vw-1rem))] rounded-none md:w-56 lg:w-72' => $isDrawer,
        'max-h-[calc(100vh-7rem)] rounded-2xl shadow-xl' => $embedded,
    ])
    aria-label="{{ __('Super-Admin navigation') }}">
    <div class="grid-paper pointer-events-none absolute inset-0 opacity-70"></div>
    <div class="relative flex h-20 items-center gap-3 border-b border-white/10 mr-1">
        <a href="{{ route('management.dashboard') }}" class="flex min-w-0 flex-1 items-center gap-3 mt-2">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-[#16a394] shadow-lg shadow-emerald-950/30">
                <img src="/images/logo.png" alt="" class="h-7 w-7 object-contain brightness-0 invert">
            </span>
            <span class="min-w-0">
                <strong class="block truncate text-xl font-extrabold text-white">{{ __(config('app.name')) }}</strong>
                <span class="mt-0.5 block text-[11px] text-slate-400">{{ __('Super-Admin Panel') }}</span>
            </span>
        </a>
        @if ($isDrawer)
            <label for="{{ $drawerId }}" class="grid h-9 w-9 place-items-center rounded-lg text-slate-400 hover:bg-white/10 md:hidden" aria-controls="management-sidebar" aria-label="{{ __('Close') }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" />
                </svg>
            </label>
        @endif
    </div>
    <nav class="scrollbar relative flex-1 px-4" aria-label="{{ __('Super-Admin navigation') }}">
        <ul class="space-y-1.5 mt-2">
            @foreach ($navigation as [$label, $url, $active, $icon])
                <li><a href="{{ $url }}" @class([
                    'relative mb-1 flex min-h-12 items-center gap-3 rounded-xl px-3 text-sm font-medium transition before:absolute before:-start-4 before:h-7 before:w-1 before:rounded-e-full',
                    'bg-white/10 text-white before:bg-[#16a394]' => $active,
                    'text-slate-400 before:bg-transparent hover:bg-white/5 hover:text-white' => !$active,
                ]) @if ($active) aria-current="page" @endif>
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
                        </svg><span>{{ $label }}</span>
                    </a></li>
            @endforeach
        </ul>
    </nav>
    <div class="relative m-4 rounded-2xl border border-white/10 bg-white/5 p-4">
        <div class="mb-3 flex items-center justify-between text-xs">
            <span class="text-slate-400">{{ __('Service health') }}</span>
            <span class="flex items-center gap-1.5 text-emerald-300"><i class="h-2 w-2 rounded-full bg-emerald-400"></i>{{ __('Stable') }}</span>
        </div>
        <a href="{{ $hasWorkspace ? route('home') : route('management.dashboard') }}" class="flex items-center gap-3 border-t border-white/10 pt-3 transition" data-testid="go-to-workspace">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white/10 text-sm font-bold text-white">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <span class="min-w-0 flex-1"><strong class="block truncate text-xs text-white">{{ $user->name }}</strong><span class="mt-1 block text-[10px] text-slate-500">{{ __('Go to workspace') }}</span></span>
            <svg class="h-4 w-4 text-slate-500 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="m9 18 6-6-6-6" />
            </svg>
        </a>
    </div>
</aside>
