@props(['drawerId' => null, 'embedded' => false, 'id' => 'management-sidebar'])

@php
    $user = auth()->user();
    $hasWorkspace = $user->fiscalYears()->exists();
    $isDrawer = ! $embedded;
@endphp

<aside @if ($isDrawer) id="{{ $id }}" @endif
    @class([
        'relative flex flex-col overflow-y-auto bg-base-100 text-base-content shadow-2xl',
        'min-h-full w-[min(18rem,calc(100vw-1rem))] rounded-none md:w-56 lg:w-72' => $isDrawer,
        'max-h-[calc(100vh-7rem)] rounded-2xl shadow-xl' => $embedded,
    ])
    aria-label="{{ __('Super-Admin navigation') }}">
    <div id="components-management-sidebar-1" class="grid-paper-ink pointer-events-none absolute inset-0 opacity-30"></div>
    <div id="components-management-sidebar-2" class="relative flex h-20 items-center gap-3 border-b border-base-content/10 mr-1">
        <a href="{{ route('management.dashboard') }}" class="flex min-w-0 flex-1 items-center gap-3 mt-2">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-primary text-primary-content">
                <img src="/images/logo.png" alt="" class="h-7 w-7 object-contain brightness-0 invert">
            </span>
            <span class="min-w-0">
                <strong class="block truncate text-xl font-extrabold text-base-content">{{ __(config('app.name')) }}</strong>
                <span class="mt-0.5 block text-[11px] text-base-content/60">{{ __('Super-Admin Panel') }}</span>
            </span>
        </a>
        @if ($isDrawer)
            <label for="{{ $drawerId }}" class="grid h-9 w-9 place-items-center rounded-lg text-base-content/60 hover:bg-base-200 md:hidden" aria-controls="management-sidebar" aria-label="{{ __('Close') }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" />
                </svg>
            </label>
        @endif
    </div>
    <div id="components-management-sidebar-3" class="scrollbar relative flex-1 overflow-y-auto px-4 py-3">
        <x-sidebar-menu label="Super-Admin navigation" />
    </div>
    <div id="components-management-sidebar-4" class="relative m-4 rounded-2xl border border-base-content/10 bg-base-content/5 p-4">
        <div id="components-management-sidebar-5" class="mb-3 flex items-center justify-between text-xs">
            <span class="text-base-content/60">{{ __('Service health') }}</span>
            <span class="flex items-center gap-1.5 text-success"><i class="h-2 w-2 rounded-full bg-success"></i>{{ __('Stable') }}</span>
        </div>
        <a href="{{ $hasWorkspace ? route('home') : route('management.dashboard') }}" class="flex items-center gap-3 border-t border-base-content/10 pt-3 transition" data-testid="go-to-workspace">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-primary/10 text-sm font-bold text-primary">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <span class="min-w-0 flex-1"><strong class="block truncate text-xs text-base-content">{{ $user->name }}</strong><span class="mt-1 block text-[10px] text-base-content/60">{{ __('Go to workspace') }}</span></span>
            <svg class="h-4 w-4 text-base-content/50 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="m9 18 6-6-6-6" />
            </svg>
        </a>
    </div>
</aside>
