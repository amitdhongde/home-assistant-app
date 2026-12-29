@props([
    'name',
    'location',
    'icon' => '💧',
    'level' => null,
    'volume' => null,
    'capacity' => null,
    'status' => 'Awaiting data',
    'tone' => 'muted',
])

@php($hasSample = $level !== null && $volume !== null && $capacity !== null)

<article class="tank-card">
    <div class="tank-card__heading">
        <span class="tank-card__icon" aria-hidden="true">{{ $icon }}</span>
        <div class="tank-card__name">
            <h3>{{ $name }}</h3>
            <p>{{ $location }}</p>
        </div>
        <span class="preview-indicator" title="Illustrative preview value">Preview</span>
    </div>

    <div class="tank-card__visual">
        <div
            class="tank-gauge"
            role="img"
            aria-label="{{ $name }}: {{ $hasSample ? number_format($level, 0).' percent, illustrative preview value' : 'water level awaiting data' }}"
            style="--tank-level: {{ $hasSample ? $level : 0 }}%;"
        >
            <div class="tank-gauge__water" aria-hidden="true"></div>
            <div class="tank-gauge__value">
                <strong>{{ $hasSample ? number_format($level, 0).'%' : '—' }}</strong>
                <span>{{ $hasSample ? 'sample level' : 'awaiting data' }}</span>
            </div>
        </div>
    </div>

    <div class="tank-card__reading">
        <strong>{{ $hasSample ? number_format($volume, 1).' L' : '— L' }}</strong>
        <span>/ {{ $capacity !== null ? number_format($capacity, 1).' L' : 'capacity unknown' }}</span>
    </div>

    <div class="tank-card__footer">
        <span class="state-pill state-pill--{{ $tone }}">
            <span class="state-pill__dot" aria-hidden="true"></span>
            {{ $status }}
        </span>
    </div>
</article>
