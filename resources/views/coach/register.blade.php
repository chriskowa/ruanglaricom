@extends('layouts.pacerhub', ['supportsLightTheme' => true])

@section('title', 'Pendaftaran Coach Lari — RuangLari')
@section('meta_description', 'Bergabunglah dengan ekosistem pelatih lari RuangLari. Publikasikan program latihan terstruktur, kelola atlet, dan kembangkan karir kepelatihan Anda.')

@section('content')
<div id="register-coach-app" class="rl27-page min-h-screen pt-0 pb-20">
    <section class="rl27-tool-masthead">
        <div class="rl27-container">
            <nav class="rl27-tool-crumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Beranda</a>
                <span>/</span>
                <a href="{{ route('coaches.index') }}">Coach Lari</a>
                <span>/</span>
                <strong>Pendaftaran Pelatih</strong>
            </nav>
            <div class="rl27-tool-masthead-grid">
                <div class="max-w-2xl">
                    <h1>Pendaftaran <span class="accent">Pelatih Lari.</span></h1>
                    <p>Bergabunglah dengan ekosistem pelatih RuangLari. Publikasikan kurikulum latihan terstruktur, kelola jadwal atlet, dan jangkau komunitas pelari di seluruh Indonesia.</p>
                </div>
                <div class="rl27-mono text-[11px] text-slate-300">
                    Kemitraan Resmi Coach RuangLari
                </div>
            </div>
        </div>
    </section>

    <div class="rl27-container pt-10" style="max-width: 820px;">
        @if ($errors->any())
            <div class="mb-6 bg-rose-500/10 border border-rose-500/35 text-rose-500 p-4 rounded-md text-xs font-semibold">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('coach.register.store') }}" enctype="multipart/form-data" class="rl27-tool-card space-y-8">
            @csrf

            {{-- Section 1: Personal Info --}}
            <div class="space-y-4">
                <div class="pb-3 border-b border-[var(--rl27-line)]">
                    <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">01 / Identitas</span>
                    <h2 class="text-lg font-bold mt-0.5" style="font-family: var(--rl27-display); color: var(--rl27-text);">
                        Identitas Pelatih
                    </h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color: var(--rl27-secondary);">Nama Lengkap &amp; Gelar <span class="text-rose-500">*</span></label>
                        <input name="name" value="{{ old('name') }}" class="rl27-tool-field" placeholder="Nama Lengkap" required />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color: var(--rl27-secondary);">Email Profesional <span class="text-rose-500">*</span></label>
                        <input name="email" type="email" value="{{ old('email') }}" class="rl27-tool-field" placeholder="coach@example.com" required />
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color: var(--rl27-secondary);">Nomor Telepon / WhatsApp <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-3 text-xs font-mono" style="color: var(--rl27-muted);">+62</span>
                            <input name="phone" value="{{ old('phone') }}" class="rl27-tool-field font-mono" style="padding-left: 44px;" placeholder="81234567890" required />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color: var(--rl27-secondary);">Domisili / Kota <span class="text-rose-500">*</span></label>
                        <input name="city" value="{{ old('city') }}" class="rl27-tool-field" placeholder="Malang / Jakarta Selatan" required />
                    </div>
                </div>
            </div>

            {{-- Section 2: Professional Profile --}}
            <div class="space-y-4">
                <div class="pb-3 border-b border-[var(--rl27-line)]">
                    <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">02 / Kualifikasi</span>
                    <h2 class="text-lg font-bold mt-0.5" style="font-family: var(--rl27-display); color: var(--rl27-text);">
                        Profil Profesional
                    </h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color: var(--rl27-secondary);">Spesialisasi Utama <span class="text-rose-500">*</span></label>
                        <select name="specialization" class="rl27-tool-field cursor-pointer">
                            <option value="Road Running" {{ old('specialization') == 'Road Running' ? 'selected' : '' }}>Road Running (5K - Marathon)</option>
                            <option value="Trail Running" {{ old('specialization') == 'Trail Running' ? 'selected' : '' }}>Trail &amp; Ultra Running</option>
                            <option value="Track & Field" {{ old('specialization') == 'Track & Field' ? 'selected' : '' }}>Track &amp; Field (Sprint/Middle)</option>
                            <option value="Strength & Conditioning" {{ old('specialization') == 'Strength & Conditioning' ? 'selected' : '' }}>Strength &amp; Conditioning</option>
                            <option value="Triathlon" {{ old('specialization') == 'Triathlon' ? 'selected' : '' }}>Triathlon</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color: var(--rl27-secondary);">Pengalaman Melatih (Tahun) <span class="text-rose-500">*</span></label>
                        <input name="experience_years" type="number" value="{{ old('experience_years') }}" class="rl27-tool-field font-mono" placeholder="Contoh: 5" required />
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color: var(--rl27-secondary);">Sertifikasi &amp; Lisensi</label>
                        <input name="certifications" value="{{ old('certifications') }}" class="rl27-tool-field" placeholder="Contoh: World Athletics Level 1, PASI, APKI Coach" />
                        <p class="text-xs mt-1.5" style="color: var(--rl27-muted);">Pisahkan dengan koma jika memiliki lebih dari satu sertifikasi.</p>
                    </div>
                </div>
            </div>

            {{-- Section 3: Bio & Photo --}}
            <div class="space-y-4">
                <div class="pb-3 border-b border-[var(--rl27-line)]">
                    <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">03 / Profil Publik</span>
                    <h2 class="text-lg font-bold mt-0.5" style="font-family: var(--rl27-display); color: var(--rl27-text);">
                        Filosofi &amp; Foto Profil
                    </h2>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color: var(--rl27-secondary);">Filosofi Kepelatihan</label>
                    <textarea name="bio" rows="4" class="rl27-tool-field py-3" style="min-height: 110px;" placeholder="Ceritakan pendekatan Anda dalam menyusun program dan mendampingi pelari...">{{ old('bio') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color: var(--rl27-secondary);">Foto Profil Profesional</label>
                    <div
                        @dragover.prevent="isDragging = true"
                        @dragleave.prevent="isDragging = false"
                        @drop.prevent="handleDrop"
                        :style="isDragging ? 'border-color: var(--rl27-accent-text);' : ''"
                        class="relative w-full border-2 border-dashed border-[var(--rl27-line-strong)] rounded-lg p-6 transition flex flex-col items-center justify-center text-center cursor-pointer"
                        style="background: var(--rl27-card-2);"
                    >
                        <input type="file" name="image" ref="fileInput" @change="handleFileSelect" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" />

                        <div v-if="!previewUrl" class="pointer-events-none space-y-1">
                            <p class="text-xs sm:text-sm font-bold" style="color: var(--rl27-text);">Pilih atau tarik foto profil ke area ini</p>
                            <p class="text-xs" style="color: var(--rl27-muted);">Format JPG/PNG, maksimal 1MB.</p>
                        </div>

                        <div v-else class="relative z-20">
                            <div class="w-24 h-24 rounded-full border-2 border-[var(--rl27-line-strong)] overflow-hidden mx-auto mb-3">
                                <img :src="previewUrl" alt="Preview foto profil coach" class="w-full h-full object-cover" />
                            </div>
                            <p class="text-xs font-mono truncate max-w-[220px]" style="color: var(--rl27-text);">@{{ fileName }}</p>
                            <button type="button" @click.prevent="removeFile" class="text-xs text-rose-500 hover:underline mt-1 relative z-30 bg-transparent border-0 cursor-pointer font-bold">
                                Hapus foto
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-6 border-t border-[var(--rl27-line)] flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-xs text-center sm:text-left" style="color: var(--rl27-muted);">
                    Dengan mendaftar, Anda menyetujui Ketentuan Layanan &amp; Kode Etik Pelatih RuangLari.
                </p>
                <div class="flex gap-2.5 w-full sm:w-auto justify-end">
                    <a href="{{ route('coaches.index') }}" class="rl27-btn rl27-btn-outline" style="min-height: 44px;">Batal</a>
                    <button type="submit" class="rl27-btn rl27-btn-primary" style="min-height: 44px;">
                        Daftar Sekarang
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const { createApp } = Vue;

    createApp({
        data() {
            return {
                isDragging: false,
                previewUrl: null,
                fileName: null
            }
        },
        methods: {
            handleFileSelect(event) {
                const file = event.target.files[0];
                this.processFile(file);
            },
            handleDrop(event) {
                this.isDragging = false;
                const file = event.dataTransfer.files[0];
                if (file) {
                    this.$refs.fileInput.files = event.dataTransfer.files;
                    this.processFile(file);
                }
            },
            processFile(file) {
                if (!file) return;
                if (file.size > 1024 * 1024) {
                    alert('Ukuran file terlalu besar. Maksimal 1MB.');
                    this.removeFile();
                    return;
                }
                if (!file.type.startsWith('image/')) {
                    alert('Harap unggah file gambar.');
                    this.removeFile();
                    return;
                }
                this.fileName = file.name;
                const reader = new FileReader();
                reader.onload = (e) => {
                    this.previewUrl = e.target.result;
                };
                reader.readAsDataURL(file);
            },
            removeFile() {
                this.previewUrl = null;
                this.fileName = null;
                this.$refs.fileInput.value = '';
            }
        }
    }).mount('#register-coach-app');
</script>
@endpush
