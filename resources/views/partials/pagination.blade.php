@if ($paginator->hasPages())
<nav class="pager" aria-label="Halaman">
  <span class="muted">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</span>
  <div>
    @if ($paginator->onFirstPage())<span class="btn ghost small" aria-disabled="true">‹ Sebelumnya</span>@else<a class="btn ghost small" href="{{ $paginator->previousPageUrl() }}">‹ Sebelumnya</a>@endif
    @if ($paginator->hasMorePages())<a class="btn ghost small" href="{{ $paginator->nextPageUrl() }}">Berikutnya ›</a>@else<span class="btn ghost small" aria-disabled="true">Berikutnya ›</span>@endif
  </div>
</nav>
@endif
