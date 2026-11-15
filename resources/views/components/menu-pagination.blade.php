@props(['paginator'])

@if ($paginator->hasPages())
    <nav class="menu-pagination" aria-label="Navigasi halaman">
        {{ $paginator->onEachSide(1)->links('components.menu-pagination-links') }}
    </nav>
@endif
