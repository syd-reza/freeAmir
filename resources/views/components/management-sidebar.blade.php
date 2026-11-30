@props(['drawerId' => null, 'embedded' => false, 'id' => 'management-sidebar'])

@php
    $user = auth()->user();
    $hasWorkspace = $user->fiscalYears()->exists();
    $isDrawer = ! $embedded;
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
        <x-sidebar-menu
            label="Super-Admin navigation"
            ink="#e2e8f0"
            accent="#16a394"
            line="#3b4a5f"
        />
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
