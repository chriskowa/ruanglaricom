@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Pengaturan & Filter AI RunLink | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8">
    <div class="max-w-5xl mx-auto pt-6 space-y-6">
        <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
            Pengaturan Global &amp; Moderasi Otomatis RunLink
        </h1>

        @include('admin.runlink._nav')

        @if(session('success'))
            <div class="rounded-md bg-slate-900 border border-lime-500/40 px-4 py-3 text-sm text-lime-300">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="rounded-md bg-slate-900 border border-rose-500/40 p-4 text-xs text-rose-300 space-y-1">
                @foreach($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.runlink.settings.update') }}" class="rounded-lg bg-slate-900 border border-slate-800 p-6 space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="flex items-start gap-3 p-4 rounded-md bg-slate-950 border border-slate-800 cursor-pointer">
                    <input type="checkbox" name="global_enabled" value="1" @checked($settings['global_enabled']) class="mt-0.5 rounded">
                    <span>
                        <strong class="block text-sm text-white">Aktifkan RunLink Secara Global</strong>
                        <span class="block text-xs text-slate-400 mt-0.5">Kill-switch darurat untuk menutup seluruh halaman publik /@username bila diperlukan.</span>
                    </span>
                </label>

                <label class="flex items-start gap-3 p-4 rounded-md bg-slate-950 border border-slate-800 cursor-pointer">
                    <input type="checkbox" name="ai_moderation_enabled" value="1" @checked($settings['ai_moderation_enabled']) class="mt-0.5 rounded">
                    <span>
                        <strong class="block text-sm text-white">Filter Relevansi Lari AI ({{ $settings['ai_model'] }})</strong>
                        <span class="block text-xs {{ $settings['ai_key_configured'] ? 'text-lime-300' : 'text-amber-300' }} mt-0.5">
                            {{ $settings['ai_key_configured'] ? 'OPENAI_API_KEY terhubung.' : 'OPENAI_API_KEY belum diisi — sementara hanya filter regex yang aktif.' }}
                        </span>
                    </span>
                </label>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs text-slate-300 mb-1.5">Fee Produk Digital (%)</label>
                    <input name="fee_percent" type="number" step="0.5" min="0" max="50" value="{{ $settings['fee_percent'] }}" required
                           class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1.5">Fee Layanan &amp; Jasa (%)</label>
                    <input name="service_fee_percent" type="number" step="0.5" min="0" max="50" value="{{ $settings['service_fee_percent'] ?? 5 }}" required
                           class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1.5">Mode Tayang Produk Digital</label>
                    <select name="moderation_mode" class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white">
                        <option value="auto_approve" @selected($settings['moderation_mode'] === 'auto_approve')>Langsung Tayang (jika lolos regex + AI)</option>
                        <option value="manual_review" @selected($settings['moderation_mode'] === 'manual_review')>Wajib Review Admin Semua</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1.5">Masa Tahan Escrow (Jam)</label>
                    <input name="escrow_hold_hours" type="number" min="0" max="336" value="{{ $settings['escrow_hold_hours'] }}" required
                           class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1.5">Maks Ukuran Upload (MB)</label>
                    <input name="max_upload_mb" type="number" min="1" max="200" value="{{ $settings['max_upload_mb'] }}" required
                           class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1.5">Limit Download Default</label>
                    <input name="max_downloads" type="number" min="1" max="100" value="{{ $settings['max_downloads'] }}" required
                           class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1.5">Maks Tautan / Produk per User</label>
                    <div class="grid grid-cols-2 gap-2">
                        <input name="max_links" type="number" min="5" max="100" value="{{ $settings['max_links'] }}" required title="Maks tautan"
                               class="w-full px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white">
                        <input name="max_products" type="number" min="1" max="200" value="{{ $settings['max_products'] }}" required title="Maks produk"
                               class="w-full px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white">
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-white mb-1.5">Regex / Kata Negatif Tambahan (1 baris = 1 kata atau pola /regex/i)</label>
                <textarea name="negative_regex" rows="5" placeholder="contoh_kata_terlarang&#10;/pola\s+tertentu/i"
                          class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs font-mono text-white">{{ $settings['negative_regex'] }}</textarea>
                <p class="text-xs text-slate-400 mt-1.5">
                    Pola bawaan aktif otomatis: judi/slot/togel, pinjol/gestun, konten dewasa, narkoba/steroid/doping ilegal, crack/phishing, joki skripsi/binary/ponzi, vape/senjata.
                </p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-white mb-1.5">Reserved Usernames Tambahan (pisahkan koma atau baris baru)</label>
                <textarea name="reserved_usernames" rows="3" placeholder="brand_partner, official_event"
                          class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs font-mono text-white">{{ $settings['reserved_usernames'] }}</textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs cursor-pointer">
                    Simpan Pengaturan RunLink
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
