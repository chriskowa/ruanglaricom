@php
    $isRegistered = (bool) $myParticipation;
    $pStatus = $myParticipation?->status ?? 'registered';
    $pPercent = $myParticipation?->progress_percent ?? 0;
    $pFormatted = $myParticipation?->formatted_progress ?? ('0 dari '.$challenge->target_label);
    $pDepositStatus = $myParticipation?->deposit_status ?? 'held';
    $depositStatusLabel = match ($pDepositStatus) {
        'refunded' => 'Dikembalikan ke Dompet',
        'forfeited' => 'Hangus (Diskualifikasi)',
        default => $challenge->deposit_amount > 0 ? 'Ditahan (100% Refundable)' : 'Gratis',
    };
    $maxClues = max(1, (int) round((float) $challenge->target_value));
@endphp

<section id="runner-progress-section" class="py-10 border-b border-rl-border bg-rl-bg {{ $isRegistered ? '' : 'hidden' }}" aria-label="Status dan progress challenge kamu">
    <div class="ch-container space-y-5">
        <div class="rl-card p-6 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-rl-border pb-4">
                <div>
                    <span class="ch-eyebrow">Status Peserta Terdaftar</span>
                    <h2 class="rl-heading text-xl sm:text-2xl text-rl-text mt-2">
                        @if($effectiveStatus === 'finished' && $myParticipation?->final_rank)
                            Kamu peringkat #{{ $myParticipation->final_rank }} dari {{ number_format($challenge->participants_count) }} pelari
                        @else
                            Kamu sudah terdaftar di challenge ini
                        @endif
                    </h2>
                </div>
                <span id="runner-status-chip" class="px-3 py-1 rounded text-xs font-bold {{ $pStatus === 'completed' ? 'bg-rl-accent text-rl-accent-fg' : ($pStatus === 'disqualified' ? 'bg-rose-900 text-rose-100' : 'bg-rl-surface-2 text-rl-text border border-rl-border') }}">
                    {{ $pStatus === 'completed' ? 'Selesai Terverifikasi' : ($pStatus === 'disqualified' ? 'Diskualifikasi' : 'Terdaftar') }}
                </span>
            </div>

            <!-- Progress Meter -->
            <div class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                    <span id="runner-progress-label" class="font-semibold text-rl-text">{{ $pFormatted }}</span>
                    <span id="runner-progress-pct" class="font-mono font-bold text-rl-accent tabular-nums">{{ $pPercent }}%</span>
                </div>
                <div class="h-2.5 w-full bg-rl-surface-2 border border-rl-border rounded-sm overflow-hidden">
                    <div id="runner-progress-bar" class="h-full bg-rl-accent transition-all duration-300" style="width: {{ min(100, max(0, $pPercent)) }}%"></div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-rl-muted pt-1">
                    <span>Status Deposit: <strong class="text-rl-text">{{ $depositStatusLabel }}</strong></span>
                    @if($myParticipation?->formatted_pace)
                        <span class="font-mono tabular-nums">Pace Terbaik: <strong class="text-rl-text">{{ $myParticipation->formatted_pace }}</strong></span>
                    @endif
                </div>
            </div>

            <!-- Strava Sync & Activity History (Distance & Streak) -->
            @if($challenge->type !== \App\Models\Challenge::TYPE_CLUE_HUNT)
                <div class="pt-4 border-t border-rl-border space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="rl-heading text-base text-rl-text">Aktivitas Strava Periode Challenge</h3>
                            <p class="text-xs text-rl-muted mt-0.5">Sistem menyinkronkan otomatis setiap hari atau klik sinkronkan sekarang.</p>
                        </div>
                        @if($stravaConnected)
                            <button type="button" id="btn-sync-strava" class="rl-btn rl-btn-primary !min-h-[40px] !px-4 !text-xs">
                                Sinkronkan Strava
                            </button>
                        @else
                            <a href="{{ route('runner.strava.connect') }}" class="rl-btn rl-btn-primary !min-h-[40px] !px-4 !text-xs">
                                Hubungkan Strava
                            </a>
                        @endif
                    </div>

                    <div id="sync-strava-feedback" class="hidden text-xs px-3.5 py-2.5 rounded-md border"></div>

                    <div id="runner-activities-list" class="rounded-md border border-rl-border bg-rl-surface-2 divide-y divide-rl-border">
                        @forelse($myStravaActivities as $act)
                            <div class="px-4 py-3 flex items-center justify-between gap-3 text-xs">
                                <div class="min-w-0">
                                    <div class="font-semibold text-rl-text truncate">{{ $act->name ?: 'Aktivitas Lari' }}</div>
                                    <div class="text-rl-muted font-mono tabular-nums mt-0.5">{{ $act->start_date?->timezone('Asia/Jakarta')->format('d M Y, H:i') }}</div>
                                </div>
                                <div class="text-right font-mono tabular-nums shrink-0">
                                    <div class="font-bold text-rl-text">{{ number_format(((float) $act->distance_m) / 1000, 2) }} km</div>
                                    <div class="text-rl-muted">{{ gmdate(((int) $act->moving_time_s) >= 3600 ? 'H:i:s' : 'i:s', max(0, (int) $act->moving_time_s)) }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="px-4 py-5 text-center text-xs text-rl-muted">
                                Belum ada aktivitas lari Strava yang tercatat pada periode challenge ini.
                            </div>
                        @endforelse
                    </div>
                </div>
            @else
                <!-- Clue Hunt Submission Dropzone -->
                <div class="pt-4 border-t border-rl-border space-y-4">
                    <div>
                        <h3 class="rl-heading text-base text-rl-text">Kirim Bukti Clue Hunt</h3>
                        <p class="text-xs text-rl-muted mt-0.5">Unggah foto di titik lokasi clue beserta tautan aktivitas Strava untuk diverifikasi admin.</p>
                    </div>

                    <form id="clue-submit-form" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-12 gap-3.5">
                        @csrf
                        <div class="md:col-span-3">
                            <label for="clue-index-select" class="block text-xs font-semibold text-rl-secondary mb-1">Titik Clue</label>
                            <select id="clue-index-select" name="clue_index" class="rl-input !min-h-[42px]">
                                @for($c = 1; $c <= $maxClues; $c++)
                                    <option value="{{ $c }}">Clue #{{ $c }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="md:col-span-5">
                            <label for="clue-strava-url" class="block text-xs font-semibold text-rl-secondary mb-1">Link Aktivitas Strava (opsional)</label>
                            <input id="clue-strava-url" type="url" name="strava_activity_url" placeholder="https://www.strava.com/activities/..." class="rl-input !min-h-[42px]">
                        </div>
                        <div class="md:col-span-4">
                            <label for="clue-notes" class="block text-xs font-semibold text-rl-secondary mb-1">Catatan (opsional)</label>
                            <input id="clue-notes" type="text" name="notes" placeholder="Lokasi / keterangan singkat" class="rl-input !min-h-[42px]">
                        </div>
                        <div class="md:col-span-9">
                            <div id="clue-dropzone" class="clue-dropzone border-2 border-dashed border-rl-border-strong rounded-md bg-rl-surface-2 p-3.5 text-center cursor-pointer hover:border-rl-accent">
                                <input id="clue-photo-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="hidden">
                                <div id="clue-preview-wrap" class="hidden flex items-center gap-3 text-left">
                                    <img id="clue-preview-img" src="" alt="Preview bukti clue" class="w-12 h-12 rounded object-cover border border-rl-border shrink-0">
                                    <span id="clue-file-name" class="text-xs text-rl-text truncate"></span>
                                </div>
                                <div id="clue-empty-wrap" class="text-xs text-rl-secondary">
                                    Tarik &amp; lepas foto bukti clue di sini, atau klik untuk memilih (JPG/PNG/WEBP, maks 5 MB)
                                </div>
                            </div>
                        </div>
                        <div class="md:col-span-3 flex items-end">
                            <button type="submit" id="clue-submit-btn" class="rl-btn rl-btn-primary w-full !min-h-[46px]">
                                Kirim Bukti
                            </button>
                        </div>
                    </form>

                    <div id="clue-form-feedback" class="hidden text-xs px-3 py-2 rounded-md border"></div>

                    <div id="clue-submissions-list" class="space-y-2">
                        @foreach($myClueSubmissions as $sub)
                            <div class="rl-panel px-4 py-3 flex items-center justify-between gap-3 text-xs">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if($sub->resolved_photo_url)
                                        <img src="{{ $sub->resolved_photo_url }}" alt="Bukti Clue #{{ $sub->clue_index }}" width="40" height="40" class="w-10 h-10 object-cover rounded border border-rl-border shrink-0">
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-semibold text-rl-text">Clue #{{ $sub->clue_index }}</div>
                                        <div class="text-rl-muted font-mono tabular-nums">{{ $sub->submitted_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }}</div>
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded font-semibold shrink-0 {{ $sub->status === 'approved' ? 'bg-rl-accent text-rl-accent-fg' : ($sub->status === 'rejected' ? 'bg-rose-900 text-rose-100' : 'bg-rl-surface border border-rl-border text-rl-secondary') }}">
                                    {{ $sub->status === 'approved' ? 'Disetujui' : ($sub->status === 'rejected' ? 'Ditolak' : 'Menunggu') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
