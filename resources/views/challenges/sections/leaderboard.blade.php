@php
    $standout = $challengeMetrics['standout'] ?? null;
    $targetNum = max(1, (float) $challenge->target_value);
    $unitShort = match ($challenge->type) {
        \App\Models\Challenge::TYPE_DISTANCE => 'km',
        \App\Models\Challenge::TYPE_STREAK => 'hari',
        \App\Models\Challenge::TYPE_CLUE_HUNT => 'clue',
        default => '',
    };
    $milestones = [25, 50, 75, 100];
    $myPct = $myParticipation?->progress_percent ?? 0;
@endphp

<section class="ch-section" id="leaderboard">
    <div class="ch-container">
        <div class="ch-section-head ch-reveal">
            <div>
                <span class="ch-eyebrow">Komunitas bergerak bersama</span>
                <h2>Setiap langkah<br>menggerakkan <span class="ch-accent">papan skor.</span></h2>
            </div>
            <p>Kompetisi sehat berbasis data Strava terverifikasi. Peringkat diperbarui otomatis sesuai progres masing-masing pelari.</p>
        </div>

        <div class="ch-leader-wrap">
            <div class="ch-leader-panel ch-reveal">
                <div class="ch-panel-top">
                    <h3>Top 10 Leaderboard</h3>
                    <div class="flex items-center gap-3">
                        <span class="ch-live-label">{{ $effectiveStatus === 'active' ? 'Live Ranking' : 'Hasil Resmi' }}</span>
                        <button type="button" id="open-all-participants-btn" class="text-xs font-bold text-rl-accent hover:underline cursor-pointer">
                            Lihat Semua ({{ number_format($challenge->participants_count) }})
                        </button>
                    </div>
                </div>

                @if(! empty($leaderboard))
                    <div class="overflow-x-auto">
                        <table class="ch-leader-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Runner</th>
                                    <th>Capaian</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="chLeaderRows">
                                @foreach($leaderboard as $row)
                                    <tr>
                                        <td class="ch-rank">{{ str_pad((string) $row['rank'], 2, '0', STR_PAD_LEFT) }}</td>
                                        <td>
                                            <div class="ch-runner-cell">
                                                @if(! empty($row['avatar']))
                                                    <img src="{{ $row['avatar'] }}" alt="Avatar {{ $row['name'] }}" loading="lazy">
                                                @else
                                                    <span class="ch-avatar-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($row['name'] ?? 'R', 0, 1)) }}</span>
                                                @endif
                                                <span>{{ $row['name'] }}</span>
                                            </div>
                                        </td>
                                        <td class="ch-distance">{{ $row['result_text'] }}</td>
                                        <td>
                                            @if($row['is_completed'])
                                                <span class="px-2 py-0.5 rounded bg-rl-accent text-rl-accent-fg text-[11px] font-bold">Finisher</span>
                                            @else
                                                <span class="font-mono text-xs text-rl-muted tabular-nums">{{ $row['progress_percent'] }}%</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-10 text-center space-y-2">
                        <p class="text-sm font-semibold text-rl-text">Belum ada catatan progres di papan peringkat.</p>
                        <p class="text-xs text-rl-muted">Jadilah pelari pertama yang mencatat aktivitas terverifikasi pada challenge ini.</p>
                    </div>
                @endif
            </div>

            <aside class="ch-leader-side ch-reveal ch-delay-1">
                <div class="ch-podium-card">
                    <small>Peringkat #1 Saat Ini</small>
                    @if($standout)
                        <h4>{{ $standout['name'] }}</h4>
                        <p>{{ $standout['is_completed'] ? 'Sudah menuntaskan target challenge.' : 'Memimpin sementara papan skor.' }}</p>
                        <div class="ch-podium-metric">
                            <strong>{{ $standout['value'] }}</strong>
                            <span>{{ $standout['unit'] }}</span>
                        </div>
                    @else
                        <h4>Posisi #1 Terbuka</h4>
                        <p>Daftar sekarang dan kunci puncak leaderboard sejak hari pertama.</p>
                        <div class="ch-podium-metric">
                            <strong>{{ $challenge->formatTargetNumber($challenge->target_value) }}</strong>
                            <span>TARGET {{ strtoupper($unitShort) }}</span>
                        </div>
                    @endif
                    <div class="ch-podium-ring" aria-hidden="true"></div>
                </div>

                <div class="ch-podium-card">
                    <small>{{ $myParticipation ? 'Milestone Progres Kamu' : 'Milestone Target Challenge' }}</small>
                    <h4>Klub {{ $challenge->target_label }}</h4>
                    <p>
                        @if($myParticipation)
                            Capaianmu saat ini {{ $myParticipation->formatted_progress }} ({{ $myPct }}%).
                        @else
                            Pecah target besar menjadi empat tonggak capaian yang ringan dijaga.
                        @endif
                    </p>
                    <div class="ch-week-chips">
                        @foreach($milestones as $pct)
                            @php
                                $val = ($targetNum * $pct) / 100;
                                $valStr = $challenge->formatTargetNumber($val);
                                $isHit = $myParticipation ? ($myPct >= $pct) : ($pct === 25);
                            @endphp
                            <span class="{{ $isHit ? 'active' : '' }}">{{ $valStr }} {{ $unitShort }}</span>
                        @endforeach
                    </div>
                </div>
            </aside>
        </div>
    </div>
</section>
