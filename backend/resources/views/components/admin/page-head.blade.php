@props(['title', 'subtitle' => null])
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0 animate-in">
        <h2 class="font-display text-xl font-bold tracking-tight sm:text-2xl">{{ $title }}</h2>
        @if ($subtitle)
            <p class="mt-1 text-sm text-muted max-w-2xl text-balance-pretty">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2 shrink-0 animate-in">
            {{ $actions }}
        </div>
    @endisset
</div>
