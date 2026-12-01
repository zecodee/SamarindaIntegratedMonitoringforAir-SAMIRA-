<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Str;

$links = $paginator->linkCollection();

?>
<nav class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" role="navigation" aria-label="Navigasi halaman">
    <p class="text-xs font-mono text-faint">
        Menampilkan {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }}
        dari {{ $paginator->total() }} data
    </p>

    <div class="flex items-center gap-1.5 flex-wrap">
        @if ($paginator->onFirstPage())
            <span class="pagination-link" aria-disabled="true">
                <x-admin.icon name="chevron-left" class="w-4 h-4"/>
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="pagination-link" rel="prev" aria-label="Halaman sebelumnya">
                <x-admin.icon name="chevron-left" class="w-4 h-4"/>
            </a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-1 text-faint select-none">…</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span class="pagination-link" data-active="true" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="pagination-link">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="pagination-link" rel="next" aria-label="Halaman berikutnya">
                <x-admin.icon name="chevron-right" class="w-4 h-4"/>
            </a>
        @else
            <span class="pagination-link" aria-disabled="true">
                <x-admin.icon name="chevron-right" class="w-4 h-4"/>
            </span>
        @endif
    </div>
</nav>
