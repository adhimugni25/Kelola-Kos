@php
    $steps = ['Identitas', 'Kamar', 'Layanan', 'Durasi', 'Tinjau', 'Bayar'];
    $current = $current ?? 0;
@endphp

<ol class="steps" aria-label="Langkah pemesanan">
    @foreach ($steps as $index => $label)
        <li class="step {{ $index === $current ? 'step-current' : '' }} {{ $index < $current ? 'step-done' : '' }}"
            @if ($index === $current) aria-current="step" @endif>
            <span class="step-number">
                @if ($index < $current)
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 6 9 17l-5-5"></path>
                    </svg>
                @else
                    {{ $index + 1 }}
                @endif
            </span>
            <span class="step-label">{{ $label }}</span>
        </li>
    @endforeach
</ol>
