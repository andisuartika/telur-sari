<div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-t border-gray-100 text-sm text-slate-500">
    <span>Menampilkan {{ $page->firstItem() }}–{{ $page->lastItem() }} dari {{ number_format($page->total(), 0, ',', '.') }}</span>
    @if ($page->hasPages())
        <div>{{ $page->links() }}</div>
    @endif
</div>
