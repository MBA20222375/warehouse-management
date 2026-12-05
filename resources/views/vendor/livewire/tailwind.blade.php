@php
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();
    $start = max(1, min($current - 2, $last - 4));
    $end = min($last, $start + 4);
    $rtl = app()->getLocale() === 'ar';
    $prevIcon = $rtl ? '›' : '‹';
    $nextIcon = $rtl ? '‹' : '›';
@endphp
<nav class="flex flex-wrap items-center justify-between gap-3 px-4 py-4" role="navigation">
    <p class="text-xs text-slate-500">{{ __('Showing :from to :to of :total', ['from' => $paginator->firstItem() ?? 0, 'to' => $paginator->lastItem() ?? 0, 'total' => $paginator->total()]) }}</p>
    @if ($paginator->hasPages())
        <div class="flex items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="pg-btn opacity-40">{{ $prevIcon }}</span>
            @else
                <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" class="pg-btn">{{ $prevIcon }}</button>
            @endif
            @if ($start > 1)
                <button type="button" wire:click="gotoPage(1, '{{ $paginator->getPageName() }}')" class="pg-btn">1</button>
                @if ($start > 2)<span class="pg-btn border-0">…</span>@endif
            @endif
            @for ($page = $start; $page <= $end; $page++)
                @if ($page == $current)
                    <span class="pg-btn pg-active">{{ $page }}</span>
                @else
                    <button type="button" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" class="pg-btn">{{ $page }}</button>
                @endif
            @endfor
            @if ($end < $last)
                @if ($end < $last - 1)<span class="pg-btn border-0">…</span>@endif
                <button type="button" wire:click="gotoPage({{ $last }}, '{{ $paginator->getPageName() }}')" class="pg-btn">{{ $last }}</button>
            @endif
            @if ($paginator->hasMorePages())
                <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" class="pg-btn">{{ $nextIcon }}</button>
            @else
                <span class="pg-btn opacity-40">{{ $nextIcon }}</span>
            @endif
        </div>
    @endif
</nav>
