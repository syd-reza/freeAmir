@php
    /** @var \App\Extensions\MenuItem $item */
    $item = $node['item'];
    $hasChildren = $node['children'] !== [];
    $active = $menu->containsActive($node);
@endphp

<li>
    @if ($hasChildren)
        <details @if ($active) open @endif>
            <summary @class(['menu-active' => $active])>{{ __($item->label) }}</summary>
            <ul>
                @foreach ($node['children'] as $child)
                    @include('components.menu-item', ['node' => $child, 'menu' => $menu])
                @endforeach
            </ul>
        </details>
    @elseif ($item->route !== null)
        <a href="{{ route($item->route, $item->routeParameters) }}" @class(['menu-active' => $menu->isActive($item)]) @if ($menu->isActive($item)) aria-current="page" @endif>
            {{ __($item->label) }}
        </a>
    @endif
</li>
