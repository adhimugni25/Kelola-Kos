@props([
    'action' => url()->current(),
    'search' => request('search', ''),
    'placeholder' => 'Cari data',
    'resetUrl' => url()->current(),
])

<form class="menu-toolbar" method="GET" action="{{ $action }}" role="search">
    <label class="menu-toolbar-search menu-search">
        <span class="sr-only">{{ $placeholder }}</span>
        <x-dash-icon name="search" />
        <input type="search" name="search" value="{{ $search }}" placeholder="{{ $placeholder }}" autocomplete="off">
    </label>
    @if (isset($filters))
        <div class="menu-toolbar-filters menu-filters">{{ $filters }}</div>
    @endif
    <div class="menu-toolbar-actions">
        <button type="submit" class="btn btn-primary">Cari</button>
        @if (request()->query())
            <a class="btn btn-secondary" href="{{ $resetUrl }}">Reset</a>
        @endif
    </div>
</form>
