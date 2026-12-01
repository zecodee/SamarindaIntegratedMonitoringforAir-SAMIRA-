@props(['value'])
@php
    /*
    | Lencana kategori kualitas udara — memakai ambang aktif
    | dari pengaturan, bukan nilai baku.
    */
    $category = app(\App\Services\AirQualityService::class)->categorize($value);
@endphp
<span class="badge {{ $category['tone'] }}" title="{{ $category['description'] }}">
    <span class="badge-dot"></span>
    {{ $category['label'] }}
    @isset($showValue)
        <span class="font-mono">· {{ $value }}</span>
    @endisset
</span>
