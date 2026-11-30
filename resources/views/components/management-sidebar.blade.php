@props(['drawerId' => null, 'embedded' => false, 'workspaceNav' => false, 'id' => 'management-sidebar'])

@php
    $user = auth()->user();
    $hasWorkspace = $user->fiscalYears()->exists();
    $isDrawer = ! $embedded;
    $sections = [
        [
            'label' => __('Overview'),
            'items' => [
                [
                    'label' => __('Dashboard'),
                    'href' => route('management.dashboard'),
                    'active' => request()->routeIs('management.dashboard'),
                    'icon' => 'M4 13h6V4H4v9Zm0 7h6v-4H4v4Zm10 0h6v-9h-6v9Zm0-16v4h6V4h-6Z',
                ],
            ],
        ],
        [
            'label' => __('Organization'),
            'items' => [
                [
                    'label' => __('Companies'),
                    'href' => route('companies.index'),
                    'active' => request()->routeIs('companies.*'),
                    'icon' => 'M3 21h18M6 21V7l6-4 6 4v14M9 10h1m4 0h1M9 14h1m4 0h1',
                ],
                [
                    'label' => __('Fiscal years'),
                    'href' => route('fiscal-years.index'),
                    'active' => request()->routeIs('fiscal-years.*'),
                    'icon' => 'M3 5h18v16H3V5Zm4-3v6m10-6v6M3 11h18',
                ],
            ],
        ],
        [
            'label' => __('Access control'),
            'items' => [
                [
                    'label' => __('Users'),
                    'href' => route('users.index'),
                    'active' => request()->routeIs('users.*'),
                    'icon' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm13 10v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75',
                ],
                [
                    'label' => __('Roles'),
                    'href' => route('roles.index'),
                    'active' => request()->routeIs('roles.*'),
                    'icon' => 'M12 3 4 7v5c0 5 3.4 8 8 9 4.6-1 8-4 8-9V7l-8-4Zm-3 9 2 2 4-4',
                ],
                [
                    'label' => __('Permissions'),
                    'href' => route('permissions.index'),
                    'active' => request()->routeIs('permissions.*'),
                    'icon' => 'M15 7a4 4 0 1 0-7.9 1H3v4h3v3h3v-3h2.1A4 4 0 0 0 15 7Z',
                ],
            ],
        ],
        [
            'label' => __('System'),
            'items' => [
                [
                    'label' => __('Activity log'),
                    'href' => route('management.activity-logs.index'),
                    'active' => request()->routeIs('management.activity-logs.*'),
                    'icon' => 'M4 19V9m5 10V5m5 14v-7m5 7V3',
                ],
                [
                    'label' => __('Settings'),
                    'href' => route('management.settings'),
                    'active' => request()->routeIs('management.settings'),
                    'icon' => 'M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM19 12h2M3 12h2m7-9v2m0 14v2m6.36-2.64-1.42-1.42M7.05 7.05 5.64 5.64m12.72 0-1.42 1.42M7.05 16.95l-1.41 1.41',
                ],
            ],
        ],
    ];
    if ($workspaceNav) {
        $sections[3]['items'][] = [
            'label' => __('About'),
            'href' => route('about'),
            'active' => request()->routeIs('about'),
            'icon' => 'M12 16v-4m0-4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        ];
    }
    $openSections = array_keys($sections);
@endphp

<aside @if ($isDrawer) id="{{ $id }}" @endif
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
    <div class="scrollbar relative flex-1 overflow-y-auto px-4 py-3">
        <x-branched-menu
            :sections="$sections"
            :defaultOpen="$openSections"
            :width="230"
            ink="#e2e8f0"
            accent="#16a394"
            line="#3b4a5f"
        />
        @if ($workspaceNav)
            <div class="mt-4 border-t border-white/10 pt-4">
                <p class="px-1 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ __('Workspace') }}</p>
                <ul class="app-sidebar-menu app-merged-menu menu w-full gap-1 text-sm">
                    <x-menu :exclude="['core.management']" />
                </ul>
            </div>
        @endif
    </div>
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
