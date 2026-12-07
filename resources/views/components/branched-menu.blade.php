@props([
    'sections' => [],
    'defaultOpen' => [],
    'width' => 240,
    'rowHeight' => 40,
    'indent' => 40,
    'trunk' => 14,
    'radius' => 10,
    'lineWidth' => 1.5,
    'fontSize' => 15,
    'drawDuration' => 400,
    'foldDuration' => 300,
    'ink' => '#f5f5f5',
    'accent' => '#f5f5f5',
    'line' => '#3f3f46',
    'label' => 'Main navigation',
])

@php
    $isRtl = app()->isLocale('fa');
    $pad = 6;
    $mark = 16;
    $open = array_values(array_filter(
        (array) $defaultOpen,
        static fn ($index): bool => is_int($index) && isset($sections[$index]),
    ));
    $radius = min($radius, $rowHeight / 2 - 2);
    $endX = $isRtl ? 8 : $indent - 8;
    $trunkX = $isRtl ? $indent - $trunk : $trunk;
    $sweep = $isRtl ? 1 : 0;
    $activeSection = collect($sections)->search(
        static fn (array $section): bool => collect($section['items'] ?? [])->contains(static fn (array $item): bool => $item['active'] ?? false),
    );
    $activeSection = $activeSection === false ? -1 : $activeSection;

    $rowY = static fn (float $row): float => $pad + $row * $rowHeight + $rowHeight / 2;
    $branchPath = static function (float $row) use ($pad, $rowHeight, $trunkX, $radius, $sweep, $endX): string {
        $y = $pad + $row * $rowHeight + $rowHeight / 2;

        return sprintf(
            'M %s %s A %s %s 0 0 %d %s %s H %s',
            $trunkX,
            $y - $radius,
            $radius,
            $radius,
            $sweep,
            $trunkX + ($sweep ? -1 : 1) * $radius,
            $y,
            $endX,
        );
    };
    $reachPath = static function (float $row) use ($pad, $rowHeight, $trunkX, $radius, $sweep, $endX): string {
        $y = $pad + $row * $rowHeight + $rowHeight / 2;

        return sprintf(
            'M %s 0 V %s A %s %s 0 0 %d %s %s H %s',
            $trunkX,
            $y - $radius,
            $radius,
            $radius,
            $sweep,
            $trunkX + ($sweep ? -1 : 1) * $radius,
            $y,
            $endX,
        );
    };
    $pathLength = static function (float $row) use ($pad, $rowHeight, $radius, $endX, $trunkX): float {
        $y = $pad + $row * $rowHeight + $rowHeight / 2;

        return ($y - $radius) + (M_PI * $radius) / 2 + abs($endX - $trunkX) - $radius;
    };
@endphp

<nav
    class="branched-menu"
    data-spa-nav
    dir="{{ $isRtl ? 'rtl' : 'ltr' }}"
    aria-label="{{ __($label) }}"
    style="--bm-w: {{ $width }}px; --bm-ink: {{ $ink }}; --bm-accent: {{ $accent }}; --bm-line: {{ $line }}; --bm-font: {{ $fontSize }}px; --bm-row: {{ $rowHeight }}px; --bm-indent: {{ $indent }}px; --bm-line-w: {{ $lineWidth }}; --bm-draw: {{ $drawDuration }}ms; --bm-fold: {{ $foldDuration }}ms; --bm-mark: {{ $mark }}px;"
    @mouseleave="clearHover()"
    x-data="{
        open: @js($open),
        activeSection: {{ $activeSection }},
        hovered: null,
        isOpen(index) {
            return this.open.includes(index) || this.hovered === index;
        },
        hover(index) {
            if (index === this.activeSection || this.open.includes(index)) {
                this.hovered = null;
                return;
            }

            this.hovered = index;
        },
        clearHover() {
            this.hovered = null;
        },
        init() {
            this.$nextTick(() => this.place());
            this.$watch('open', () => this.$nextTick(() => this.place()));
        },
        toggle(index) {
            this.open = this.open.includes(index)
                ? this.open.filter((item) => item !== index)
                : [...this.open, index];
            this.$nextTick(() => setTimeout(() => this.place(), {{ $foldDuration }} + 30));
        },
        place() {
            const marker = this.$refs.marker;
            const head = this.$refs['head' + this.activeSection];
            if (!marker) {
                return;
            }

            if (!head || !this.open.includes(this.activeSection)) {
                marker.removeAttribute('data-on');
                return;
            }

            marker.style.top = `${head.offsetTop + (head.offsetHeight - {{ $mark }}) / 2}px`;
            marker.setAttribute('data-on', '');
        },
    }"
>
    <span class="branched-menu__marker" x-ref="marker" aria-hidden="true"></span>

    @foreach ($sections as $index => $section)
        @php
            $items = $section['items'] ?? [];
            $hasChildren = $items !== [];
            $isOpen = in_array($index, $open, true);
            $isLeafActive = ! $hasChildren && ($section['active'] ?? false);
            $bodyHeight = $pad * 2 + count($items) * $rowHeight;
        @endphp

        <div id="components-branched-menu-1" @class(['branched-menu__section']) @if ($hasChildren && $isOpen) data-open @endif
            @if ($hasChildren) @mouseenter="hover({{ $index }})" @endif
            x-bind:data-open="isOpen({{ $index }}) ? 'true' : null">

            @if ($hasChildren)
                <button
                    type="button"
                    class="branched-menu__head"
                    x-ref="head{{ $index }}"
                    aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                    x-bind:aria-expanded="isOpen({{ $index }}) ? 'true' : 'false'"
                    @click="toggle({{ $index }})"
                >
                    {{ $section['label'] }}
                </button>

                <div id="components-branched-menu-2" class="branched-menu__body">
                    <div id="components-branched-menu-3" class="branched-menu__fold">
                        <div id="components-branched-menu-4" class="branched-menu__tree" style="height: {{ $bodyHeight }}px">
                            <svg class="branched-menu__lines" width="{{ $indent }}" height="{{ $bodyHeight }}" aria-hidden="true">
                                <path class="branched-menu__base" d="M {{ $trunkX }} 0 V {{ $rowY(count($items) - 1) - $radius }}" />
                                @foreach ($items as $row => $item)
                                    @continue($item['group'] ?? false)
                                    <path class="branched-menu__base" d="{{ $branchPath($row) }}" />
                                @endforeach
                                @foreach ($items as $row => $item)
                                    @continue($item['group'] ?? false)
                                    <path
                                        class="branched-menu__reach"
                                        d="{{ $reachPath($row) }}"
                                        style="stroke-dasharray: {{ $pathLength($row) }}; stroke-dashoffset: {{ ($item['active'] ?? false) ? 0 : $pathLength($row) }}"
                                    />
                                @endforeach
                            </svg>

                            @foreach ($items as $item)
                                @if ($item['group'] ?? false)
                                    <div id="components-branched-menu-5" class="branched-menu__group">{{ $item['label'] }}</div>
                                @else
                                    <a
                                        href="{{ $item['href'] }}"
                                        class="branched-menu__item"
                                        title="{{ $item['label'] }}"
                                        @if ($item['active'] ?? false) data-active aria-current="page" @endif
                                        tabindex="{{ $isOpen ? 0 : -1 }}"
                                        x-bind:tabindex="isOpen({{ $index }}) ? 0 : -1"
                                    >
                                        @if ($item['icon'] ?? null)
                                            <span class="branched-menu__icon" aria-hidden="true">
                                                <svg class="branched-menu__icon-svg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                                </svg>
                                            </span>
                                        @endif
                                        <span class="branched-menu__label">{{ $item['label'] }}</span>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            @else
                <a
                    href="{{ $section['href'] ?? '#' }}"
                    class="branched-menu__head"
                    x-ref="head{{ $index }}"
                    title="{{ $section['label'] }}"
                    @if ($isLeafActive) data-active aria-current="page" @endif
                >
                    @if ($section['icon'] ?? null)
                        <span class="branched-menu__icon" aria-hidden="true">
                            <svg class="branched-menu__icon-svg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" d="{{ $section['icon'] }}" />
                            </svg>
                        </span>
                    @endif
                    <span class="branched-menu__label">{{ $section['label'] }}</span>
                </a>
            @endif
        </div>
    @endforeach
</nav>
