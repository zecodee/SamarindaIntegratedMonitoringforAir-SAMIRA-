@props([
    'label',
    'value',
    'unit' => null,
    'icon' => 'activity',
    'tone' => 'leaf',
    'count' => null,
    'decimals' => 0,
    'live' => false,
    'metric' => null,
])
@php
    $toneMap = [
        'leaf' => 'bg-leaf-50 text-leaf-600',
        'tan' => 'bg-tan-100 text-tan-700',
        'forest' => 'bg-sage-100 text-forest',
        'sage' => 'bg-sage-100 text-sage-600',
    ];
    $toneClass = $toneMap[$tone] ?? $toneMap['leaf'];
@endphp
<div class="card card-hover p-5">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="label-mono">{{ $label }}</p>
            <p class="mt-2.5 flex items-baseline gap-1.5">
                @if ($count !== null)
                    <span class="kpi-value {{ $live ? '' : '' }}"
                          {{ $metric ? 'data-metric="' . $metric . '"' : '' }}
                          {{ $live ? 'data-count="' . $count . '" data-decimals="' . $decimals . '"' : '' }}>{{ $value }}</span>
                @else
                    <span class="kpi-value"
                          {{ $metric ? 'data-metric="' . $metric . '"' : '' }}>{{ $value }}</span>
                @endif
                @if ($unit)
                    <span class="kpi-unit">{{ $unit }}</span>
                @endif
            </p>
        </div>
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $toneClass }}">
            <x-admin.icon :name="$icon" class="w-5 h-5"/>
        </span>
    </div>
    @isset($footer)
        <div class="mt-3 pt-3 border-t border-sage-100 text-xs text-muted leading-relaxed">
            {{ $footer }}
        </div>
    @endisset
    @isset($footerHtml)
        <div class="mt-3 pt-3 border-t border-sage-100 text-xs text-muted leading-relaxed">
            {{ $footerHtml }}
        </div>
    @endisset
</div>
