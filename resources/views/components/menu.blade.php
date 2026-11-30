@foreach ($items as $node)
    @include('components.menu-item', ['node' => $node, 'menu' => $menu])
@endforeach
