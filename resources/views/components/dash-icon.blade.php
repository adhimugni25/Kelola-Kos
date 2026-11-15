@props(['name', 'size' => 20])

<svg
    xmlns="http://www.w3.org/2000/svg"
    width="{{ $size }}"
    height="{{ $size }}"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.8"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
    {{ $attributes }}
>
    @switch($name)
        @case('grid')
            <rect x="3.5" y="3.5" width="7" height="7" rx="2" />
            <rect x="13.5" y="3.5" width="7" height="7" rx="2" />
            <rect x="3.5" y="13.5" width="7" height="7" rx="2" />
            <rect x="13.5" y="13.5" width="7" height="7" rx="2" />
            @break

        @case('orders')
            <path d="M6 7h12l1 13H5L6 7Z" />
            <path d="M9 7a3 3 0 0 1 6 0" />
            @break

        @case('building')
            <path d="M4 21V5a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v16" />
            <path d="M15 9h3a2 2 0 0 1 2 2v10" />
            <path d="M8 7h3M8 11h3M8 15h3M8 21v-2h3v2" />
            @break

        @case('users')
            <path d="M16 20v-1.5a4.5 4.5 0 0 0-4.5-4.5h-3A4.5 4.5 0 0 0 4 18.5V20" />
            <circle cx="10" cy="8" r="3.5" />
            <path d="M17 4.5a3.5 3.5 0 0 1 0 7" />
            <path d="M20 20v-1.5a4.5 4.5 0 0 0-3-4.2" />
            @break

        @case('card')
            <rect x="2.5" y="5" width="19" height="14" rx="3" />
            <path d="M2.5 10h19" />
            @break

        @case('chart')
            <path d="M4 19V5" />
            <path d="M4 19h16" />
            <path d="m8 15 3-4 3 2 4-6" />
            @break

        @case('home')
            <path d="M3 11l9-8 9 8" />
            <path d="M5 10v10h14V10" />
            @break

        @case('room')
            <circle cx="8.5" cy="8.5" r="4.5" />
            <path d="M11.7 11.7 21 21" />
            <path d="m17 17 2-2 2 2-2 2" />
            @break

        @case('sparkles')
            <path d="m12 3 1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3Z" />
            <path d="M18.5 15.5l.8 1.7 1.7.8-1.7.8-.8 1.7-.8-1.7-1.7-.8 1.7-.8.8-1.7Z" />
            @break

        @case('clipboard')
            <rect x="5" y="4" width="14" height="17" rx="2" />
            <path d="M9 4.5h6" />
            <path d="M9 10h6M9 14h6" />
            @break

        @case('wallet')
            <path d="M4 7a2 2 0 0 1 2-2h12v4" />
            <rect x="4" y="7" width="16" height="13" rx="2" />
            <path d="M16 13h3" />
            @break

        @case('qr')
            <rect x="4" y="4" width="6" height="6" rx="1" />
            <rect x="14" y="4" width="6" height="6" rx="1" />
            <rect x="4" y="14" width="6" height="6" rx="1" />
            <path d="M14 14h3v3M20 14v6h-6" />
            @break

        @case('upload')
            <path d="M12 16V4" />
            <path d="m7 9 5-5 5 5" />
            <path d="M5 20h14" />
            @break

        @case('edit')
            <path d="M4 20h4l10-10a2.8 2.8 0 0 0-4-4L4 16v4Z" />
            <path d="m13.5 6.5 4 4" />
            @break

        @case('search')
            <circle cx="11" cy="11" r="6.5" />
            <path d="m16 16 4 4" />
            @break

        @case('key')
            <circle cx="8" cy="15" r="5" />
            <path d="m11.5 11.5 9-9M17 6l3 3M14 9l3 3" />
            @break

        @case('logout')
            <path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5" />
            <path d="M14 8l4 4-4 4M18 12H9" />
            @break

        @case('bell')
            <path d="M6 9a6 6 0 1 1 12 0c0 4 1.5 5 2 6H4c.5-1 2-2 2-6Z" />
            <path d="M10 19a2 2 0 0 0 4 0" />
            @break

        @case('arrow-right')
            <path d="M5 12h14" />
            <path d="m13 6 6 6-6 6" />
            @break

        @case('plus')
            <path d="M12 5v14M5 12h14" />
            @break

        @case('check')
            <path d="m5 12 4 4L19 6" />
            @break

        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M8 3v4M16 3v4M3 10h18" />
            @break

        @case('alert')
            <path d="M12 3 2.5 20h19L12 3Z" />
            <path d="M12 9v5M12 17.5v.5" />
            @break
    @endswitch
</svg>
