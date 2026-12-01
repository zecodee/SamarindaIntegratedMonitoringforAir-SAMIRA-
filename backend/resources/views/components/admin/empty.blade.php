@props(['title' => 'Belum ada data', 'description' => null, 'icon' => 'inbox'])
<div class="empty-state">
    <div class="relative mb-4">
        <span class="absolute inset-0 m-auto h-14 w-14 rounded-full bg-sage-100 animate-breathe"></span>
        <span class="relative flex h-14 w-14 items-center justify-center rounded-full border border-sage-200 bg-white text-sage-500">
            <x-admin.icon :name="$icon" class="w-6 h-6"/>
        </span>
    </div>
    <h3 class="font-display text-base font-semibold">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1.5 max-w-sm text-sm text-muted text-balance-pretty">{{ $description }}</p>
    @endif
    @isset($actions)
        <div class="mt-5 flex flex-wrap justify-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
