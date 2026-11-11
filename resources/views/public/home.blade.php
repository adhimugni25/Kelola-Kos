@php
    $owner = config('kelola.owner');
    $plans = config('kelola.plans');
    $services = config('kelola.landing.services');
    $faq = config('kelola.landing.faq');
@endphp

<x-layout title="Kelola Kos — Cari kos">
    <div class="page">
        <section class="landing-hero glass">
            <p class="note" style="margin:0 0 6px;">Mitra Kelola Kos</p>
            <h1 class="page-title">Kelola kos tanpa buku catatan</h1>
            <p class="page-subtitle">Catat kamar, penghuni, tagihan, dan pembayaran dalam satu tempat. Mulai dari data kos Anda, lalu biarkan tagihan berjalan sendiri.</p>

            <div class="landing-actions">
                <a class="btn btn-primary" href="#paket">Lihat paket</a>
                <a class="btn btn-secondary" href="mailto:{{ $owner['email'] }}">Tanya lewat email</a>
            </div>
        </section>

        <section class="landing-section">
            <h2 class="landing-heading">Kos yang membuka pintu</h2>
            <p class="note" style="margin:-8px 0 16px;">Lihat jenis kos, rentang harga, dan kamar yang masih kosong. Hanya kos yang membuka diri yang muncul di sini.</p>

            <div class="grid-cards">
                @forelse ($kosts as $kost)
                    @php
                        $min = $kost->rooms_min_price_monthly;
                        $max = $kost->rooms_max_price_monthly;
                    @endphp

                    <a class="glass stat" style="text-decoration:none;display:block;" href="{{ route('public.kosts.show', $kost) }}">
                        <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;">
                            <span class="chip">{{ $kost->gender_policy->label() }}</span>
                            <span class="note">{{ $kost->available_rooms_count }} kamar kosong</span>
                        </div>

                        <div style="font-size:19px;font-weight:600;margin-top:10px;">{{ $kost->name }}</div>
                        <div class="note" style="margin-top:4px;">{{ $kost->address }}</div>

                        <div class="stat-value" style="font-size:20px;margin-top:14px;">
                            @if ($min === null)
                                <span class="note">Belum ada kamar</span>
                            @elseif ((int) $min === (int) $max)
                                Rp{{ number_format($min, 0, ',', '.') }}
                            @else
                                Rp{{ number_format($min, 0, ',', '.') }} – Rp{{ number_format($max, 0, ',', '.') }}
                            @endif
                        </div>
                        <div class="note" style="margin-top:2px;">per bulan</div>
                    </a>
                @empty
                    <div class="glass" style="padding: 24px;">
                        <p class="note" style="margin:0;">Belum ada kos yang membuka halaman publik.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="landing-section">
            <h2 class="landing-heading">Jasa untuk pemilik kos</h2>
            <p class="note" style="margin:-8px 0 16px;">Semua pekerjaan harian pengelolaan kos, dirapikan dalam satu aplikasi.</p>

            <div class="landing-services">
                @foreach ($services as $service)
                    <article class="glass landing-card">
                        <h3 class="landing-card-title">{{ $service['title'] }}</h3>
                        <p class="note" style="margin:6px 0 0;">{{ $service['description'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="landing-section" id="paket">
            <h2 class="landing-heading">Paket langganan</h2>
            <p class="note" style="margin:-8px 0 16px;">Pilih masa aktif yang paling sesuai. Harga sudah termasuk seluruh fitur.</p>

            <div class="landing-plans">
                @foreach ($plans as $plan)
                    <article class="glass plan-card">
                        <div class="chip">{{ $plan['label'] }}</div>
                        <div class="stat-value" style="font-size:26px;margin-top:12px;">Rp{{ number_format($plan['price'], 0, ',', '.') }}</div>
                        <p class="note" style="margin:6px 0 16px;">{{ $plan['note'] }}</p>
                        <a class="btn btn-primary btn-block" href="{{ url('/pesan/'.$plan['months']) }}">Pesan {{ $plan['label'] }}</a>
                    </article>
                @endforeach
            </div>

            <ol class="steps landing-steps">
                <li class="step"><span class="step-number">1</span>Pilih paket</li>
                <li class="step"><span class="step-number">2</span>Bayar</li>
                <li class="step"><span class="step-number">3</span>Konfirmasi</li>
                <li class="step"><span class="step-number">4</span>Akun aktif</li>
            </ol>
        </section>

        <section class="landing-section">
            <h2 class="landing-heading">Pertanyaan yang sering diajukan</h2>

            <div class="landing-faq">
                @foreach ($faq as $item)
                    <details class="faq-item glass">
                        <summary>{{ $item['question'] }}</summary>
                        <p class="note">{{ $item['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>

        <section class="landing-section">
            <h2 class="landing-heading">Hubungi pemilik sistem</h2>
            <p class="note" style="margin:-8px 0 16px;">Ada pertanyaan sebelum memesan? Hubungi langsung lewat kanal berikut.</p>

            <div class="glass landing-contact">
                <p style="margin:0 0 10px;">
                    <span class="note">Email utama:</span><br>
                    <a class="landing-contact-link" href="mailto:{{ $owner['email'] }}">{{ $owner['email'] }}</a>
                </p>

                <div class="landing-contact-links">
                    <a class="btn btn-secondary" href="https://wa.me/{{ $owner['whatsapp'] }}" rel="noopener">WhatsApp</a>
                    <a class="btn btn-secondary" href="https://instagram.com/{{ $owner['instagram'] }}" rel="noopener">Instagram</a>
                    <a class="btn btn-secondary" href="https://facebook.com/{{ $owner['facebook'] }}" rel="noopener">Facebook</a>
                </div>
            </div>
        </section>

        <footer class="site-footer">
            <div class="site-footer-brand">
                <strong>{{ $owner['name'] }}</strong>
                <p class="note" style="margin:4px 0 0;">{{ $owner['address'] }}</p>
            </div>

            <div class="site-footer-contact">
                <a href="mailto:{{ $owner['email'] }}">{{ $owner['email'] }}</a>
                <a href="https://wa.me/{{ $owner['whatsapp'] }}" rel="noopener">WhatsApp</a>
                <a href="https://instagram.com/{{ $owner['instagram'] }}" rel="noopener">Instagram</a>
                <a href="https://facebook.com/{{ $owner['facebook'] }}" rel="noopener">Facebook</a>
            </div>

            <p class="note site-footer-copy">© {{ date('Y') }} {{ $owner['name'] }}. Semua hak dilindungi.</p>
        </footer>
    </div>
</x-layout>
