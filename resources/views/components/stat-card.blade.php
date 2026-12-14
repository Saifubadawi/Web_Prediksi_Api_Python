@props(['label', 'value', 'caption', 'icon' => 'bi-info-circle', 'tone' => 'navy'])

<div {{ $attributes->merge(['class' => 'card stat-card stat-card-'.$tone]) }}>
    <div class="stat-card-body">
        <div class="stat-card-copy">
            <p class="stat-card-label">{{ $label }}</p>
            <p class="stat-card-value">{{ $value }}</p>
            <p class="stat-card-caption">{{ $caption }}</p>
        </div>
        <span class="stat-card-icon"><i class="bi {{ $icon }}"></i></span>
    </div>
</div>
