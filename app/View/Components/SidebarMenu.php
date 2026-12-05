<?php

namespace App\View\Components;

use App\Extensions\Contracts\HostContext;
use App\Extensions\MenuItem;
use App\Extensions\NavigationRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Renders the navigation tree through the branched (tree-line) sidebar design.
 *
 * Sections are top-level navigation groups; nested groups are flattened into
 * their closest section so every link keeps an inherited icon.
 */
class SidebarMenu extends Component
{
    /** @var array<int, array<string, mixed>> */
    public array $sections = [];

    /** @var array<int, int> */
    public array $open = [];

    public function __construct(
        NavigationRegistry $registry,
        HostContext $hostContext,
        public string $label = 'Main navigation',
        public int $width = 240,
        public string $ink = '#111826',
        public string $accent = '#006aee',
        public string $line = '#e4e8ed',
    ) {
        $menu = new Menu($registry, $hostContext);

        $this->sections = $this->sections($menu->items, $menu);
        $this->open = $this->openSections();
    }

    public function render(): View
    {
        return view('components.sidebar-menu');
    }

    /**
     * @param  array<int, array{item: MenuItem, children: array}>  $nodes
     * @return array<int, array<string, mixed>>
     */
    private function sections(array $nodes, Menu $menu, ?string $icon = null): array
    {
        $sections = [];

        foreach ($nodes as $node) {
            $item = $node['item'];
            $itemIcon = $item->icon ?? $icon;

            if ($node['children'] === []) {
                if ($item->route === null) {
                    continue;
                }

                $sections[] = [
                    'label' => __($item->label),
                    'href' => route($item->route, $item->routeParameters),
                    'active' => $menu->isActive($item),
                    'icon' => $itemIcon,
                ];

                continue;
            }

            $sections[] = [
                'label' => __($item->label),
                'items' => $this->links($node['children'], $menu, $itemIcon),
            ];
        }

        return $sections;
    }

    /**
     * @param  array<int, array{item: MenuItem, children: array}>  $nodes
     * @return array<int, array<string, mixed>>
     */
    private function links(array $nodes, Menu $menu, ?string $icon = null, bool $nested = false): array
    {
        $links = [];

        foreach ($nodes as $node) {
            $item = $node['item'];
            $itemIcon = $item->icon ?? $icon;

            if ($item->route !== null) {
                $links[] = [
                    'label' => __($item->label),
                    'href' => route($item->route, $item->routeParameters),
                    'active' => $menu->isActive($item),
                    'icon' => $itemIcon,
                ];
            }

            // Second-level groups keep their name as a heading row so a long
            // section reads as labelled groups instead of one flat list.
            if ($node['children'] !== [] && ! $nested && $item->label !== null) {
                $links[] = [
                    'label' => __($item->label),
                    'href' => null,
                    'active' => false,
                    'icon' => null,
                    'group' => true,
                ];
            }

            $links = [...$links, ...$this->links($node['children'], $menu, $itemIcon, true)];
        }

        return $links;
    }

    /** @return array<int, int> */
    private function openSections(): array
    {
        $open = [];

        foreach ($this->sections as $index => $section) {
            foreach ($section['items'] ?? [] as $item) {
                if ($item['active']) {
                    $open[] = $index;

                    break;
                }
            }
        }

        return $open;
    }
}
