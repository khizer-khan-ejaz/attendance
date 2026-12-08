@if ($paginator->hasPages())
<nav role="navigation" aria-label="Pagination" style="display:flex;align-items:center;justify-content:center;gap:9px;font-family:inherit;font-size:13px;font-weight:600;">
    @if ($paginator->onFirstPage())
        <span style="padding:9px 17px;border:1px solid var(--border);border-radius:10px;color:var(--muted);background:var(--surface-2);opacity:.55;">Previous</span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" style="padding:9px 17px;border:1px solid var(--border);border-radius:10px;color:var(--text-primary);background:var(--surface-1);">Previous</a>
    @endif
    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" rel="next" style="padding:9px 17px;border:1px solid var(--border);border-radius:10px;color:var(--text-primary);background:var(--surface-1);">Next</a>
    @else
        <span style="padding:9px 17px;border:1px solid var(--border);border-radius:10px;color:var(--muted);background:var(--surface-2);opacity:.55;">Next</span>
    @endif
</nav>
@endif
