@php
    $faqs = $landingData['faqs'] ?? [];
    $contactLink = $landingData['contact_whatsapp'] ?: 'https://wa.me/6281234567890';
    $hasDescription = trim(strip_tags((string) $challenge->description)) !== '';
    $hasTerms = trim(strip_tags((string) $challenge->terms_and_conditions)) !== '';
    $depositText = $challenge->deposit_amount > 0 ? 'Rp'.number_format($challenge->deposit_amount, 0, ',', '.') : 'Gratis';
@endphp

<!-- Detailed Rules & Deposit Transparency -->
<section class="py-14 border-t border-rl-border bg-rl-bg" id="rules">
    <div class="ch-container space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 rl-card p-6 sm:p-8 space-y-5 ch-reveal">
                <div class="border-b border-rl-border pb-4">
                    <span class="ch-eyebrow">Detail &amp; Aturan Resmi</span>
                    <h2 class="rl-heading text-2xl sm:text-3xl text-rl-text mt-2">Tentang {{ $challenge->title }}</h2>
                </div>

                @if($hasDescription)
                    <div class="rl-prose">
                        {!! $challenge->description !!}
                    </div>
                @else
                    <p class="text-sm text-rl-secondary leading-relaxed">
                        {{ $challenge->tagline ?: $landingData['overview_summary'] }}
                    </p>
                @endif

                @if($hasTerms)
                    <details class="rounded-md border border-rl-border bg-rl-surface-2 p-4 group">
                        <summary class="flex items-center justify-between gap-3 cursor-pointer list-none font-bold text-sm text-rl-text">
                            <span>Syarat &amp; Ketentuan Lengkap</span>
                            <span class="text-rl-accent font-mono text-xs group-open:hidden">Buka +</span>
                            <span class="text-rl-muted font-mono text-xs hidden group-open:inline">Tutup &minus;</span>
                        </summary>
                        <div class="rl-prose mt-4 pt-4 border-t border-rl-border text-sm">
                            {!! $challenge->terms_and_conditions !!}
                        </div>
                    </details>
                @endif
            </div>

            <aside class="lg:col-span-4 space-y-4 ch-reveal ch-delay-1">
                <div class="rl-card p-6 space-y-4">
                    <span class="ch-eyebrow">Info Deposit</span>
                    <div class="space-y-2">
                        <div class="font-mono font-bold text-2xl text-rl-text tabular-nums">{{ $depositText }}</div>
                        @if($challenge->deposit_amount > 0)
                            <span class="inline-block px-2.5 py-0.5 rounded bg-rl-accent-soft text-rl-accent text-xs font-bold">
                                100% Refundable
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-rl-secondary leading-relaxed">
                        {{ $challenge->refund_policy_note ?: ($challenge->deposit_amount > 0
                            ? 'Deposit komitmen ditahan di dompet RuangLari selama periode challenge dan dikembalikan penuh 100% setelah challenge selesai dan aktivitas terverifikasi.'
                            : 'Challenge ini gratis tanpa potongan deposit komitmen.') }}
                    </p>
                    <div class="pt-3 border-t border-rl-border space-y-2 text-xs text-rl-secondary">
                        <div class="flex items-center justify-between">
                            <span class="text-rl-muted">Verifikasi</span>
                            <span class="font-semibold text-rl-text">{{ $challenge->type === \App\Models\Challenge::TYPE_CLUE_HUNT ? 'Foto + Link Strava' : 'Otomatis Strava API' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-rl-muted">Periode</span>
                            <span class="font-mono text-rl-text tabular-nums">{{ $challenge->duration_days }} Hari</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-rl-muted">Pengembalian</span>
                            <span class="font-semibold text-rl-text">{{ $challenge->auto_refund_on_complete ? 'Otomatis saat Tuntas' : 'Setelah Verifikasi Admin' }}</span>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</section>

@if(! empty($faqs))
<section class="ch-section" id="faq">
    <div class="ch-container ch-faq-layout">
        <div class="ch-faq-aside ch-reveal">
            <span class="ch-eyebrow">Perlu diketahui</span>
            <h2>Ada pertanyaan?<br><span class="ch-accent">Ini jawabannya.</span></h2>
            <p>Semua hal penting sebelum kilometer pertamamu dimulai. Masih ada yang ingin ditanyakan? Tim RuangLari siap membantu.</p>
            <a href="{{ $contactLink }}" target="_blank" rel="noopener noreferrer">Hubungi Tim RuangLari <span>&nearr;</span></a>
        </div>

        <div class="ch-faq-list ch-reveal ch-delay-1">
            @foreach($faqs as $fIdx => $faq)
                <div class="ch-faq-item {{ $fIdx === 0 ? 'open' : '' }}">
                    <button class="ch-faq-question" type="button" aria-expanded="{{ $fIdx === 0 ? 'true' : 'false' }}">
                        <span>{{ $faq['question'] }}</span>
                        <span class="ch-faq-plus" aria-hidden="true">+</span>
                    </button>
                    <div class="ch-faq-answer">
                        <div>
                            <p>{{ $faq['answer'] }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
