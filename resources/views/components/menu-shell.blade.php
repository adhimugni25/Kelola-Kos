@props(['title', 'subtitle' => null])

<section class="menu-shell" data-menu-shell aria-labelledby="menu-title">
    <header class="menu-heading">
        <div class="menu-heading-content">
            <h1 class="page-title" id="menu-title">{{ $title }}</h1>
            @if ($subtitle)
                <p class="page-subtitle">{{ $subtitle }}</p>
            @endif
        </div>
        @if (isset($actions))
            <div class="menu-actions">{{ $actions }}</div>
        @endif
    </header>
    {{ $slot }}
</section>
