@extends('layouts.pacerhub', ['supportsLightTheme' => true])

@section('title', $title)
@section('meta_title', $title)
@section('meta_description', $metaDesc)

@push('styles')
<style>
    .accordion-header {
        cursor: pointer;
        transition: background-color 0.15s ease;
    }
    .accordion-content {
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.25s ease-out, padding 0.25s ease-out;
    }
    .accordion-item.active .accordion-content {
        max-height: 450px;
        padding-top: 0.9rem;
        padding-bottom: 1rem;
    }
    .accordion-item.active .accordion-icon {
        transform: rotate(180deg);
    }
</style>
@endpush

@section('content')
<div class="rl27-page min-h-screen pt-0 pb-20">

    {{-- EDITORIAL MASTHEAD --}}
    <section class="rl27-tool-masthead">
        <div class="rl27-container">
            <nav class="rl27-tool-crumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Beranda</a>
                <span>/</span>
                <a href="{{ route('programs.index') }}">Program Lari</a>
                <span>/</span>
                <strong>{{ $h1 }}</strong>
            </nav>

            <div class="rl27-tool-masthead-grid">
                <div class="max-w-3xl">
                    <h1>{{ $h1 }}</h1>
                    <p>{{ $metaDesc }}</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="#related-programs" class="rl27-btn rl27-btn-hero">
                        <span>Lihat Program Terkait</span>
                        <span class="rl27-arrow" aria-hidden="true">-&gt;</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <div class="rl27-container pt-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

            {{-- Main Content Column (8 cols) --}}
            <div class="lg:col-span-8 space-y-8">
                <article class="rl27-tool-card">
                    <div class="pb-3 mb-5 border-b border-[var(--rl27-line)]">
                        <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">01 / Panduan Latihan</span>
                        <h2 class="text-xl font-bold mt-0.5" style="font-family: var(--rl27-display); color: var(--rl27-text);">
                            Panduan Edukasi Lari Terstruktur
                        </h2>
                    </div>
                    <div class="rl27-article-body" style="font-size: 15px; line-height: 1.8;">
                        {!! $content !!}
                    </div>
                </article>

                {{-- Related Programs --}}
                <section id="related-programs" class="space-y-4">
                    <div class="flex items-end justify-between pb-3 border-b border-[var(--rl27-line)]">
                        <div>
                            <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">02 / Katalog Coach</span>
                            <h2 class="text-xl font-bold mt-0.5" style="font-family: var(--rl27-display); color: var(--rl27-text);">
                                Program Latihan Terkait
                            </h2>
                        </div>
                        <a href="{{ route('programs.index') }}" class="rl27-mono text-xs font-bold hover:underline" style="color: var(--rl27-accent-text);">
                            Semua Program -&gt;
                        </a>
                    </div>

                    @if($programs->count() > 0)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach($programs as $program)
                                <article class="rl27-surface-card rl27-surface-card--hover overflow-hidden flex flex-col">
                                    <div class="relative h-44 overflow-hidden border-b border-[var(--rl27-line)]" style="background: var(--rl27-ink);">
                                        <img src="{{ $program->image_url ?? asset('images/product/program lari ruang lari.webp') }}" alt="{{ $program->title }}" class="w-full h-full object-cover" loading="lazy">
                                        <div class="absolute top-2.5 right-2.5 flex items-center gap-1.5">
                                            <span class="rl27-tag-status rl27-tag-status--ink">{{ strtoupper($program->distance_target) }}</span>
                                            <span class="rl27-tag-status rl27-tag-status--accent">{{ ucfirst($program->difficulty) }}</span>
                                        </div>
                                    </div>

                                    <div class="p-5 flex-1 flex flex-col">
                                        <div class="flex items-center gap-2 mb-2.5">
                                            <img src="{{ ($program->coach && $program->coach->avatar) ? asset('storage/' . $program->coach->avatar) : asset('images/profile/17.jpg') }}" class="w-5 h-5 rounded-full object-cover border border-[var(--rl27-line-strong)]" alt="Coach Avatar">
                                            <span class="text-xs" style="color: var(--rl27-muted);">Coach {{ $program->coach->name ?? 'RuangLari' }}</span>
                                        </div>

                                        <h3 class="text-base font-bold mb-2 line-clamp-2 leading-snug" style="font-family: var(--rl27-display); color: var(--rl27-text);">
                                            <a href="{{ url('/programs/' . $program->slug) }}" class="hover:underline">{{ $program->title }}</a>
                                        </h3>

                                        <div class="grid grid-cols-2 gap-2 my-3 py-2.5 border-y border-[var(--rl27-line)] text-center">
                                            <div class="border-r border-[var(--rl27-line)]">
                                                <p class="rl27-mono text-[9px]" style="color: var(--rl27-muted);">Durasi</p>
                                                <p class="text-xs font-bold font-mono mt-0.5" style="color: var(--rl27-text);">{{ $program->duration_weeks }} Minggu</p>
                                            </div>
                                            <div>
                                                <p class="rl27-mono text-[9px]" style="color: var(--rl27-muted);">Sesi</p>
                                                <p class="text-xs font-bold font-mono mt-0.5" style="color: var(--rl27-text);">{{ $program->sessions_per_week }}/minggu</p>
                                            </div>
                                        </div>

                                        <div class="mt-auto pt-1 flex items-center justify-between gap-3">
                                            <div>
                                                <p class="rl27-mono text-[9px]" style="color: var(--rl27-muted);">Harga</p>
                                                <p class="text-sm font-bold font-mono" style="color: var(--rl27-text);">
                                                    {{ $program->price > 0 ? 'Rp ' . number_format($program->price, 0, ',', '.') : 'GRATIS' }}
                                                </p>
                                            </div>
                                            <a href="{{ url('/programs/' . $program->slug) }}" class="rl27-btn rl27-btn-primary" style="min-height: 36px; padding: 0 14px; font-size: 12px;">
                                                Detail Program
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="rl27-tool-card text-center py-10">
                            <p class="text-sm mb-4" style="color: var(--rl27-secondary);">Belum ada program latihan yang terdaftar untuk kategori ini.</p>
                            <a href="{{ route('programs.index') }}" class="rl27-btn rl27-btn-outline">
                                Telusuri Semua Program
                            </a>
                        </div>
                    @endif
                </section>

                {{-- FAQ Section --}}
                <section class="rl27-tool-card">
                    <div class="pb-3 mb-5 border-b border-[var(--rl27-line)]">
                        <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">03 / FAQ</span>
                        <h2 class="text-xl font-bold mt-0.5" style="font-family: var(--rl27-display); color: var(--rl27-text);">
                            Pertanyaan Umum
                        </h2>
                    </div>
                    <div class="space-y-2.5">
                        @foreach($faqs as $faq)
                            <div class="accordion-item rl27-surface-sub overflow-hidden">
                                <button type="button" class="accordion-header w-full text-left p-4 flex justify-between items-center bg-transparent border-0" onclick="toggleAccordion(this)">
                                    <span class="font-bold text-xs sm:text-sm pr-3" style="color: var(--rl27-text);">
                                        {{ $faq['question'] }}
                                    </span>
                                    <svg class="accordion-icon w-4 h-4 shrink-0 transform transition-transform duration-200" style="color: var(--rl27-muted);" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>
                                <div class="accordion-content px-4 text-xs sm:text-sm leading-relaxed border-t border-[var(--rl27-line)]" style="color: var(--rl27-secondary);">
                                    <p>{{ $faq['answer'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- Floating Sticky Sidebar (4 cols) --}}
            <aside class="lg:col-span-4 rl27-sticky-aside space-y-5">
                <div class="rl27-tool-card">
                    <h3 class="rl27-mono text-[10px] font-bold mb-3 pb-2.5 border-b border-[var(--rl27-line)]" style="color: var(--rl27-muted);">
                        Program Kategori Lari
                    </h3>
                    @php
                        $catLinks = [
                            ['path' => 'program-lari-5k', 'label' => 'Program Lari 5K'],
                            ['path' => 'program-lari-5k-pemula', 'label' => 'Program Lari 5K Pemula'],
                            ['path' => 'program-lari-10k', 'label' => 'Program Lari 10K'],
                            ['path' => 'program-half-marathon', 'label' => 'Program Half Marathon 21K'],
                            ['path' => 'program-lari-sub-20', 'label' => 'Program 5K Sub-20 Menit'],
                            ['path' => 'coach-lari-online', 'label' => 'Coach Lari Online'],
                        ];
                    @endphp
                    <ul class="space-y-1.5">
                        @foreach($catLinks as $cl)
                            <li>
                                <a href="{{ url('/' . $cl['path']) }}"
                                   class="flex items-center justify-between px-3 py-2 rounded-md text-xs sm:text-sm font-semibold transition-colors"
                                   style="{{ Request::is($cl['path']) ? 'background: var(--rl27-accent); color: var(--rl27-accent-fg);' : 'color: var(--rl27-secondary);' }}">
                                    <span>{{ $cl['label'] }}</span>
                                    <span class="font-mono text-xs">-&gt;</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="rl27-tool-card">
                    <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">VDOT Engine</span>
                    <h3 class="text-base font-bold mt-1 mb-2" style="font-family: var(--rl27-display); color: var(--rl27-text);">Program Personal VDOT</h3>
                    <p class="text-xs leading-relaxed mb-4" style="color: var(--rl27-secondary);">
                        Belum menemukan jadwal yang pas? Susun jadwal latihan gratis berbasis formula Jack Daniels VDOT sesuai PB Anda.
                    </p>
                    <a href="{{ route('programs.realistic') }}" class="rl27-btn rl27-btn-primary w-full">
                        Buat Program VDOT
                    </a>
                </div>

                <div class="rl27-tool-card">
                    <h3 class="rl27-mono text-[10px] font-bold mb-1.5" style="color: var(--rl27-muted);">Katalog Lengkap</h3>
                    <p class="text-xs mb-4 leading-relaxed" style="color: var(--rl27-secondary);">Temukan pilihan training plan dari coach bersertifikasi di Indonesia.</p>
                    <a href="{{ route('programs.index') }}" class="rl27-btn rl27-btn-outline w-full">
                        Lihat Semua Program Lari
                    </a>
                </div>
            </aside>
        </div>
    </div>
</div>

<script>
    function toggleAccordion(element) {
        var item = element.closest('.accordion-item');
        if (item) {
            item.classList.toggle('active');
        }
    }
</script>

<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@graph": [
    {
      "@type": "WebPage",
      "@id": "{{ Request::url() }}#webpage",
      "url": "{{ Request::url() }}",
      "name": {!! json_encode($title) !!},
      "description": {!! json_encode($metaDesc) !!},
      "breadcrumb": {
        "@id": "{{ Request::url() }}#breadcrumb"
      }
    },
    {
      "@type": "BreadcrumbList",
      "@id": "{{ Request::url() }}#breadcrumb",
      "itemListElement": [
        {
          "@type": "ListItem",
          "position": 1,
          "name": "Home",
          "item": "{{ url('/') }}"
        },
        {
          "@type": "ListItem",
          "position": 2,
          "name": "Programs",
          "item": "{{ url('/programs') }}"
        },
        {
          "@type": "ListItem",
          "position": 3,
          "name": {!! json_encode($h1) !!},
          "item": "{{ Request::url() }}"
        }
      ]
    },
    {
      "@type": "FAQPage",
      "mainEntity": [
        @foreach($faqs as $index => $faq)
        {
          "@type": "Question",
          "name": {!! json_encode($faq['question']) !!},
          "acceptedAnswer": {
            "@type": "Answer",
            "text": {!! json_encode($faq['answer']) !!}
          }
        }{{ !$loop->last ? ',' : '' }}
        @endforeach
      ]
    }
  ]
}
</script>
@endsection
