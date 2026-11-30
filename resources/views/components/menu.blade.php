@foreach ($items as $node)
    @include('components.menu-item', ['node' => $node, 'menu' => $menu, 'icon' => $node['item']->icon])
@endforeach
