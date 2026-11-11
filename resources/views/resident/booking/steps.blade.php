@php
    $steps = ['identitas', 'kamar', 'layanan', 'durasi', 'tinjau'];
    $current = $current ?? 0;
@endphp

<ol class="steps" aria-label="Langkah pemesanan">
    @foreach ($steps as $index => $label)
        <li class="step {{ $index === $current ? 'step-current' : '' }} {{ $index < $current ? 'step-done' : '' }}">
            <span class="step-number">{{ $index + 1 }}</span>
            <span>{{ $label }}</span>
        </li>
    @endforeach
</ol>
