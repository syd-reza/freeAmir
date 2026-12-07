                
@php
    $privateMetricThemes = [
        'primary' => [
            'card' => 'border-primary/20 bg-gradient-to-br from-primary/10 to-base-100 hover:border-primary/35',
            'icon' => 'bg-primary/10 text-primary',
            'loading' => 'text-primary',
            'button' => 'border-primary/25 text-primary hover:border-primary hover:bg-primary hover:text-primary-content',
        ],
        'secondary' => [
            'card' => 'border-secondary/20 bg-gradient-to-br from-secondary/10 to-base-100 hover:border-secondary/35',
            'icon' => 'bg-secondary/10 text-secondary',
            'loading' => 'text-secondary',
            'button' => 'border-secondary/25 text-secondary hover:border-secondary hover:bg-secondary hover:text-secondary-content',
        ],
        'accent' => [
            'card' => 'border-accent/20 bg-gradient-to-br from-accent/10 to-base-100 hover:border-accent/35',
            'icon' => 'bg-accent/10 text-accent',
            'loading' => 'text-accent',
            'button' => 'border-accent/25 text-accent hover:border-accent hover:bg-accent hover:text-accent-content',
        ],
        'info' => [
            'card' => 'border-info/20 bg-gradient-to-br from-info/10 to-base-100 hover:border-info/35',
            'icon' => 'bg-info/10 text-info',
            'loading' => 'text-info',
            'button' => 'border-info/25 text-info hover:border-info hover:bg-info hover:text-info-content',
        ],
        'success' => [
            'card' => 'border-success/20 bg-gradient-to-br from-success/10 to-base-100 hover:border-success/35',
            'icon' => 'bg-success/10 text-success',
            'loading' => 'text-success',
            'button' => 'border-success/25 text-success hover:border-success hover:bg-success hover:text-success-content',
        ],
        'warning' => [
            'card' => 'border-warning/20 bg-gradient-to-br from-warning/10 to-base-100 hover:border-warning/35',
            'icon' => 'bg-warning/10 text-warning',
            'loading' => 'text-warning',
            'button' => 'border-warning/25 text-warning hover:border-warning hover:bg-warning hover:text-warning-content',
        ],
    ];
    
    $metricTheme = $privateMetricThemes[$metric['theme']];
@endphp

<article
    data-private-metric="{{ $metric['metric'] }}"
    x-data="privateHomeMetric(@js(route('home.summary', ['metric' => $metric['metric']])))"
    x-init="init()"
    @home-private-reset.window="reset()"
    class="group rounded-2xl border p-4 transition duration-300 hover:-translate-y-0.5 hover:shadow-md {{ $metricTheme['card'] }}">
    <div id="home-private-metric-card-1" class="flex items-start justify-between gap-3">
        <div id="home-private-metric-card-2">
            <h3 class="text-xs font-semibold text-base-content sm:text-sm">{{ $metric['title'] }}</h3>
            <p class="mt-1 text-[11px] text-base-content/50 sm:text-xs">{{ $metric['description'] }}</p>
        </div>
        <span class="rounded-lg p-2 {{ $metricTheme['icon'] }}">
            <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $metric['iconPath'] ?? 'M4 19V5h16v14H4Zm4-4 3-3 2 2 3-4' }}" />
            </svg>
        </span>
    </div>

    <div id="home-private-metric-card-3" class="mt-5 flex items-center justify-between gap-2">
        <div id="home-private-metric-card-4" class="min-h-8 min-w-0" aria-live="polite">
            <span x-show="!revealed" style="display: none" class="font-mono text-lg tracking-[0.3em] text-base-content/35 sm:text-xl">••••••</span>
            <span x-show="revealed && loading" class="loading loading-dots loading-sm {{ $metricTheme['loading'] }}"></span>
            <p x-show="revealed && loaded" style="display: none" class="text-lg font-bold text-base-content sm:text-xl">
                <span x-text="formattedValue"></span>
                <span class="text-xs font-normal text-base-content/55" x-text="unit"></span>
            </p>
            <div id="home-private-metric-card-5" x-show="revealed && error" style="display: none" class="text-xs text-error">
                <span>{{ __('Could not load this value.') }}</span>
                <button type="button" class="link ms-1" @click="retry()">{{ __('Try again') }}</button>
            </div>
        </div>

        <button
            type="button"
            class="btn btn-outline btn-xs btn-circle shrink-0 {{ $metricTheme['button'] }}"
            @click="toggle()"
            :aria-expanded="revealed.toString()"
            :aria-label="revealed ? hideLabel : showLabel"
            :title="revealed ? hideLabel : showLabel">
            <svg x-show="revealed" xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
            </svg>
            <svg x-show="!revealed" style="display: none" xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            </svg>
        </button>
    </div>
</article>
