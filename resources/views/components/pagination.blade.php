@props(['paginator', 'labels' => null])

@php
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();

    if ($last <= 7) {
        $pages = range(1, $last);
    } else {
        $pages = [1];
        if ($current > 3) {
            $pages[] = '…';
        }
        foreach (range(max(2, $current - 1), min($last - 1, $current + 1)) as $page) {
            $pages[] = $page;
        }
        if ($current < $last - 2) {
            $pages[] = '…';
        }
        $pages[] = $last;
    }

    $isLong = $labels === 'long';
    $isShort = $labels === 'short';

    $edgeClass = $isLong
        ? 'inline-flex h-8 items-center justify-center rounded-md bg-[#EFF4FF] px-3 text-sm font-medium text-[#434655] transition hover:bg-[#DCE9FF]'
        : ($isShort
            ? 'inline-flex h-8 items-center justify-center rounded-md border border-white bg-white px-3 text-xs font-medium text-[#434655] transition hover:bg-[#EFF4FF]'
            : 'inline-flex h-8 w-8 items-center justify-center rounded text-[#434655] transition hover:bg-[#EFF4FF]');

    $edgeDisabledClass = 'inline-flex h-8 items-center justify-center rounded-md px-3 text-sm font-medium text-[#B6BDCA] cursor-not-allowed';
    $pageClass = 'inline-flex h-8 min-w-8 items-center justify-center rounded-md px-2 text-xs font-medium transition';
@endphp

@if ($paginator->hasPages())
    <nav class="flex items-center gap-2" aria-label="Navigasi halaman">
        @if ($paginator->onFirstPage())
            <span class="{{ $isLong || $isShort ? $edgeDisabledClass : 'inline-flex h-8 w-8 cursor-not-allowed items-center justify-center rounded text-[#B6BDCA]' }}">
                @if ($isLong)
                    Sebelumnya
                @elseif ($isShort)
                    Prev
                @else
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                @endif
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="{{ $edgeClass }}">
                @if ($isLong)
                    Sebelumnya
                @elseif ($isShort)
                    Prev
                @else
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                @endif
            </a>
        @endif

        @foreach ($pages as $page)
            @if ($page === '…')
                <span class="px-1 text-xs text-[#8A93A6]">…</span>
            @elseif ($page == $current)
                <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-md bg-[#004AC6] px-2 text-xs font-semibold text-white">{{ $page }}</span>
            @else
                <a href="{{ $paginator->url($page) }}" class="{{ $pageClass }} text-[#434655] hover:bg-[#EFF4FF]">{{ $page }}</a>
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="{{ $edgeClass }}">
                @if ($isLong)
                    Selanjutnya
                @elseif ($isShort)
                    Next
                @else
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                @endif
            </a>
        @else
            <span class="{{ $isLong || $isShort ? $edgeDisabledClass : 'inline-flex h-8 w-8 cursor-not-allowed items-center justify-center rounded text-[#B6BDCA]' }}">
                @if ($isLong)
                    Selanjutnya
                @elseif ($isShort)
                    Next
                @else
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                @endif
            </span>
        @endif
    </nav>
@endif
