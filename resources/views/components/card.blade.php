<div id="components-card-1" {{ $attributes->merge(['class' => 'card bg-base-100 shadow-xl ' . $attributes->get('class')]) }}>
    <div id="components-card-2" class="card-body {{ $attributes->get('class_body') }}">
        {{ $slot }}
    </div>
</div>
