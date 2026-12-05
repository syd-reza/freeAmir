@props(['tabs' => [], 'label' => null])

@php
    $user = auth()->user();
    $tabs = array_values(array_filter(
        $tabs,
        static fn (array $tab): bool => ($tab['permission'] ?? null) === null
            || ($user !== null && $user->can($tab['permission'])),
    ));
@endphp

@if (count($tabs) > 1)
    <nav class="tabs tabs-boxed mx-1 mb-4 w-fit max-w-full overflow-x-auto" @if ($label) aria-label="{{ $label }}" @endif>
        @foreach ($tabs as $tab)
            <a href="{{ $tab['href'] }}" @class(['tab whitespace-nowrap', 'tab-active' => request()->routeIs($tab['pattern'])])
                @if (request()->routeIs($tab['pattern'])) aria-current="page" @endif>{{ $tab['label'] }}</a>
        @endforeach
    </nav>
@endif
