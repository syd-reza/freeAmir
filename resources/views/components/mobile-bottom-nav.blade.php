@props(['variant' => 'workspace'])

@php
    $homeIcon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" />';
    $boxIcon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5zM3 7.5 12 12l9-4.5M12 12v9" />';
    $invoiceIcon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 3h9l4 4v14H6zM15 3v5h4M9 12h6M9 16h6" />';
    $chartIcon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 20V10m5 10V4m5 16v-7m5 7V8" />';
    $usersIcon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 19v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 17.5V19m13-13a3 3 0 1 1 0 6 3 3 0 0 1 0-6ZM10 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z" />';
    $buildingIcon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 21V6a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v15M15 10h3a2 2 0 0 1 2 2v9M2 21h20M8 8h3M8 12h3M8 16h3" />';
    $menuIcon = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 7h16M4 12h16M4 17h16" />';

    $items = $variant === 'management'
        ? [
            ['label' => __('Dashboard'), 'url' => route('management.dashboard'), 'pattern' => 'management.dashboard', 'icon' => $homeIcon],
            ['label' => __('Users'), 'url' => route('users.index'), 'pattern' => 'users.*', 'icon' => $usersIcon],
            ['label' => __('Companies'), 'url' => route('companies.index'), 'pattern' => 'companies.*', 'icon' => $buildingIcon],
            ['label' => __('Reports'), 'url' => route('reports.index'), 'pattern' => 'reports.*', 'icon' => $chartIcon],
        ]
        : [
            ['label' => __('Home'), 'url' => route('home'), 'pattern' => 'home', 'icon' => $homeIcon],
            ['label' => __('Products'), 'url' => route('products.index'), 'pattern' => 'products.*', 'icon' => $boxIcon],
            ['label' => __('Invoices'), 'url' => route('invoices.index'), 'pattern' => 'invoices.*', 'icon' => $invoiceIcon],
            ['label' => __('Reports'), 'url' => route('reports.index'), 'pattern' => 'reports.*', 'icon' => $chartIcon],
        ];

    $drawerId = $variant === 'management' ? 'management-drawer' : 'workspace-drawer';
@endphp

<nav id="bottom-nav" aria-label="{{ __('Mobile navigation') }}"
    class="fixed inset-x-0 bottom-0 z-40 border-t border-base-200 bg-base-100/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-md lg:hidden">
    <div id="components-mobile-bottom-nav-1" class="grid grid-cols-5">
        @foreach ($items as $item)
            <a href="{{ $item['url'] }}" @class([
                'flex flex-col items-center gap-1 py-2.5 text-[11px] transition-colors',
                'font-bold text-primary' => request()->routeIs($item['pattern']),
                'text-base-content/60' => ! request()->routeIs($item['pattern']),
            ])>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    {!! $item['icon'] !!}
                </svg>
                <span class="max-w-full truncate px-1">{{ $item['label'] }}</span>
            </a>
        @endforeach

        <label for="{{ $drawerId }}" class="flex cursor-pointer flex-col items-center gap-1 py-2.5 text-[11px] text-base-content/60 transition-colors hover:text-primary"
            aria-controls="{{ $variant === 'management' ? 'management-sidebar' : 'workspace-mobile-menu' }}"
            aria-label="{{ __('Menu') }}">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                {!! $menuIcon !!}
            </svg>
            <span>{{ __('Menu') }}</span>
        </label>
    </div>
</nav>
