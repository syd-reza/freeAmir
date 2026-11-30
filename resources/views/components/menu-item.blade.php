@php
    /** @var \App\Extensions\MenuItem $item */
    $item = $node['item'];
    $hasChildren = $node['children'] !== [];
    $active = $menu->containsActive($node);
    $itemIcon = $item->icon ?? ($icon ?? null);
@endphp

<li>
    @if ($hasChildren)
        <details @if ($active) open @endif>
            <summary @class(['menu-active' => $active])>
                @if ($itemIcon)
                    <span class="app-sidebar-icon" aria-hidden="true">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" d="{{ $itemIcon }}" />
                        </svg>
                    </span>
                @endif
                <span class="app-sidebar-label">{{ __($item->label) }}</span>
            </summary>
            <ul>
                @foreach ($node['children'] as $child)
                    @include('components.menu-item', ['node' => $child, 'menu' => $menu, 'icon' => $itemIcon])
                @endforeach
            </ul>
        </details>
    @elseif ($item->route !== null)
        <a href="{{ route($item->route, $item->routeParameters) }}" @class(['menu-active' => $menu->isActive($item)]) @if ($menu->isActive($item)) aria-current="page" @endif>
            @if ($itemIcon)
                <span class="app-sidebar-icon" aria-hidden="true">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" d="{{ $itemIcon }}" />
                    </svg>
                </span>
            @endif
            <span class="app-sidebar-label">{{ __($item->label) }}</span>
        </a>
    @endif
</li>
