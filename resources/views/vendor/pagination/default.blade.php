@if ($paginator->hasPages())
<nav role="navigation" aria-label="Pagination" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;font-family:inherit;font-size:12.5px;">
    <div style="color:var(--muted);font-weight:600;">
        {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} of {{ $paginator->total() }}
    </div>
    <div style="display:flex;align-items:center;gap:5px;flex-wrap:wrap;">
        @if ($paginator->onFirstPage())
            <span style="padding:7px 12px;border:1px solid var(--border);border-radius:9px;color:var(--muted);background:var(--surface-2);opacity:.55;">&laquo;</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" style="padding:7px 12px;border:1px solid var(--border);border-radius:9px;color:var(--text-primary);background:var(--surface-1);font-weight:600;">&laquo;</a>
        @endif
        @foreach ($elements as $element)
            @if (is_string($element))<span style="padding:7px 10px;color:var(--muted);">{{ $element }}</span>@endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span style="padding:7px 12px;border:1px solid transparent;border-radius:9px;background:var(--brand);color:#fff;font-weight:700;">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" style="padding:7px 12px;border:1px solid var(--border);border-radius:9px;color:var(--text-primary);background:var(--surface-1);font-weight:600;">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" style="padding:7px 12px;border:1px solid var(--border);border-radius:9px;color:var(--text-primary);background:var(--surface-1);font-weight:600;">&raquo;</a>
        @else
            <span style="padding:7px 12px;border:1px solid var(--border);border-radius:9px;color:var(--muted);background:var(--surface-2);opacity:.55;">&raquo;</span>
        @endif
    </div>
</nav>
@endif
