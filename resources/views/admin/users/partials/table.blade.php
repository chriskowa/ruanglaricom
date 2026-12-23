@php
    $tab = $tab ?? 'all';
    $sort = $sort ?? ($tab === 'top_active' ? 'score' : 'latest');
    $period = $period ?? 'all';
    $topThree = $topThree ?? collect();
    $startRank = (($users->currentPage() - 1) * $users->perPage()) + 1;
@endphp

@if($tab === 'top_active')
    <div class="mb-4 bg-slate-900 border border-slate-800 rounded-lg px-4 py-3 flex flex-col lg:flex-row lg:items-center justify-between gap-2 text-xs text-slate-300 relative z-10">
        <div>
            <span class="font-semibold text-white">Formula Skor Keaktifan:</span>
            <span>Run Points dari Input GPX (x1)</span>
            <span class="text-slate-500 mx-1">&middot;</span>
            <span>GPX Publish (x25) &amp; Pending (x5)</span>
            <span class="text-slate-500 mx-1">&middot;</span>
            <span>Transaksi Dompet Selesai (x25 + 1/Rp 50rb)</span>
            <span class="text-slate-500 mx-1">&middot;</span>
            <span>Saldo (1/Rp 50rb)</span>
            <span class="text-slate-500 mx-1">&middot;</span>
            <span>Strava &amp; Aktivitas (x10)</span>
            <span class="text-slate-500 mx-1">&middot;</span>
            <span>Program (x20)</span>
            <span class="text-slate-500 mx-1">&middot;</span>
            <span>Challenge (x30)</span>
        </div>
        <span class="text-slate-400 shrink-0 font-mono">
            Periode:
            {{ $period === '7d' ? '7 Hari Terakhir' : ($period === '30d' ? '30 Hari Terakhir' : ($period === 'month' ? 'Bulan Ini' : 'Semua Waktu')) }}
        </span>
    </div>

    @if($topThree->isNotEmpty() && $users->currentPage() === 1)
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6 relative z-10">
            @foreach($topThree as $idx => $topUser)
                @php
                    $rank = $idx + 1;
                    $cardBorder = $rank === 1 ? 'border-amber-500/70' : ($rank === 2 ? 'border-slate-600' : 'border-slate-800');
                    $rankBadge = $rank === 1 ? 'bg-amber-400 text-slate-950' : ($rank === 2 ? 'bg-slate-200 text-slate-950' : 'bg-orange-400 text-slate-950');
                @endphp
                <div class="bg-slate-900 border {{ $cardBorder }} rounded-lg p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <img src="{{ $topUser->avatar_url }}"
                                alt="{{ $topUser->name }}"
                                class="w-12 h-12 rounded-full object-cover bg-slate-800 shrink-0"
                                onerror="this.onerror=null; this.src='{{ asset('images/default-male.svg') }}';">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold font-mono {{ $rankBadge }}">#{{ $rank }}</span>
                                    <span class="text-xs text-slate-400">{{ ucfirst($topUser->role) }}</span>
                                </div>
                                <h3 class="text-base font-semibold text-white truncate mt-1" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                                    {{ $topUser->name }}
                                </h3>
                                <p class="text-xs text-slate-400 truncate">{{ $topUser->email }}</p>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-[11px] uppercase tracking-wider text-slate-400 font-semibold">Skor</div>
                            <div class="text-lg font-bold font-mono text-neon tabular-nums">{{ number_format((int) $topUser->activity_score, 0, ',', '.') }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 bg-slate-950 border border-slate-800 rounded-md p-3 text-xs">
                        <div>
                            <div class="text-slate-400">Run Points</div>
                            <div class="font-mono font-semibold text-white tabular-nums mt-0.5">{{ number_format((int) $topUser->run_points, 0, ',', '.') }} pts</div>
                        </div>
                        <div>
                            <div class="text-slate-400">Input GPX</div>
                            <div class="font-mono font-semibold text-amber-300 tabular-nums mt-0.5">{{ (int) $topUser->gpx_published_count }}/{{ (int) $topUser->gpx_count }}</div>
                        </div>
                        <div>
                            <div class="text-slate-400">Saldo Dompet</div>
                            <div class="font-mono font-semibold text-lime-400 tabular-nums mt-0.5">Rp {{ number_format((float) $topUser->wallet_balance, 0, ',', '.') }}</div>
                        </div>
                        <div>
                            <div class="text-slate-400">Tx Dompet</div>
                            <div class="font-mono font-semibold text-white tabular-nums mt-0.5">{{ number_format((int) $topUser->wallet_tx_count, 0, ',', '.') }}x</div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-1">
                        <div class="text-xs text-slate-300 font-mono">
                            GPX: {{ number_format((float) ($topUser->gpx_total_km ?? 0), 1) }} km &middot; Strava: {{ (int) $topUser->strava_count }}
                        </div>
                        <button type="button"
                            @click="openRewardModal({
                                id: {{ $topUser->id }},
                                name: {{ json_encode($topUser->name) }},
                                email: {{ json_encode($topUser->email) }},
                                run_points: {{ (int) $topUser->run_points }},
                                wallet_balance: {{ (float) $topUser->wallet_balance }}
                            })"
                            class="px-3 py-1.5 rounded-md text-xs font-semibold bg-neon text-slate-950 hover:bg-white transition-colors">
                            Beri Hadiah
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endif

    <div class="bg-slate-900 border border-slate-800 rounded-lg overflow-hidden relative z-10">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-800 bg-slate-950 text-xs uppercase tracking-wider text-slate-300 font-semibold">
                        @if($tab === 'top_active')
                            <th class="px-4 py-3.5 w-14 text-center">Rank</th>
                        @endif
                        <th class="px-5 py-3.5">User</th>
                        @if($tab === 'top_active')
                            <th class="px-4 py-3.5">Skor &amp; Aktivitas</th>
                            <th class="px-4 py-3.5 text-right">Poin &amp; Input GPX</th>
                            <th class="px-4 py-3.5 text-right">Dompet &amp; Transaksi</th>
                        @else
                            <th class="px-4 py-3.5">Role</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5">Poin &amp; Dompet</th>
                            <th class="px-4 py-3.5">WA Notify</th>
                            <th class="px-4 py-3.5">Joined</th>
                        @endif
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @forelse($users as $index => $user)
                    @php
                        $rowRank = $startRank + $index;
                        $stravaKm = round(((int) ($user->strava_distance_m ?? 0)) / 1000, 1);
                    @endphp
                    <tr class="hover:bg-slate-800/60 transition-colors group">
                        @if($tab === 'top_active')
                            <td class="px-4 py-4 text-center">
                                <span class="inline-flex items-center justify-center min-w-[2rem] px-2 py-0.5 rounded text-xs font-bold font-mono {{ $rowRank <= 3 ? 'bg-amber-400 text-slate-950' : 'bg-slate-800 text-slate-200' }}">
                                    #{{ $rowRank }}
                                </span>
                            </td>
                        @endif

                        <td class="px-5 py-4 cursor-pointer" @click="openModal({{ $user->id }})">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-slate-800 flex items-center justify-center text-slate-300 font-bold overflow-hidden relative flex-shrink-0">
                                    <img src="{{ $user->avatar_url }}"
                                        alt="{{ $user->name }}"
                                        class="w-full h-full object-cover"
                                        onerror="this.onerror=null; this.src='{{ asset('images/default-male.svg') }}';">

                                    <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity">
                                        <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                    </div>
                                </div>
                                <div>
                                    <div class="font-semibold text-white group-hover:text-neon transition-colors flex items-center gap-2">
                                        <span>{{ $user->name }}</span>
                                        @if($tab === 'top_active')
                                            <span class="px-1.5 py-0.5 rounded text-[11px] font-medium bg-slate-800 text-slate-300">{{ ucfirst($user->role) }}</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-slate-400">{{ $user->email }}</div>
                                    @if($user->username)
                                        @php $rlDisabled = (bool) ($user->runlinkPage?->admin_disabled ?? false); @endphp
                                        <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px] font-mono">
                                            <a href="{{ route('runlink.show', $user->username) }}" target="_blank" rel="noopener noreferrer" class="text-sky-300 hover:underline" @click.stop>
                                                /{{ '@'.$user->username }}
                                            </a>
                                            <span class="px-1.5 py-0.5 rounded {{ $rlDisabled ? 'bg-rose-950 text-rose-300' : 'bg-lime-950 text-lime-300' }}">
                                                RunLink {{ $rlDisabled ? 'Off' : 'On' }}
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>

                        @if($tab === 'top_active')
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="text-sm font-bold font-mono text-neon tabular-nums">{{ number_format((int) $user->activity_score, 0, ',', '.') }}</span>
                                    <span class="text-xs text-slate-400">skor</span>
                                </div>
                                <div class="flex flex-wrap gap-1.5 text-xs text-slate-300">
                                    <span class="px-1.5 py-0.5 rounded bg-slate-950 border border-slate-800 font-mono">
                                        Strava: {{ (int) $user->strava_count }} ({{ $stravaKm }} km)
                                    </span>
                                    @if((int) $user->program_count > 0)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-950 border border-slate-800 font-mono">Program: {{ (int) $user->program_count }}</span>
                                    @endif
                                    @if((int) $user->gpx_count > 0)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-950 border border-slate-800 font-mono">GPX: {{ (int) $user->gpx_published_count }} pub / {{ (int) $user->gpx_count }} input</span>
                                    @endif
                                    @if((int) $user->challenge_count > 0)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-950 border border-slate-800 font-mono">Challenge: {{ (int) $user->challenge_count }}</span>
                                    @endif
                                    @if((int) $user->user_activity_count > 0)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-950 border border-slate-800 font-mono">Tracker: {{ (int) $user->user_activity_count }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-4 text-right">
                                <div class="text-sm font-bold font-mono text-white tabular-nums">{{ number_format((int) $user->run_points, 0, ',', '.') }} pts</div>
                                <div class="text-xs text-amber-300 font-mono tabular-nums mt-0.5">
                                    {{ (int) $user->gpx_published_count }}/{{ (int) $user->gpx_count }} GPX ({{ number_format((float) ($user->gpx_total_km ?? 0), 1) }} km)
                                </div>
                            </td>
                            <td class="px-4 py-4 text-right">
                                <div class="text-sm font-bold font-mono text-lime-400 tabular-nums">Rp {{ number_format((float) $user->wallet_balance, 0, ',', '.') }}</div>
                                <div class="text-xs text-slate-300 font-mono tabular-nums mt-0.5">
                                    {{ number_format((int) $user->wallet_tx_count, 0, ',', '.') }} tx &middot; Vol Rp {{ number_format((float) $user->wallet_tx_volume, 0, ',', '.') }}
                                </div>
                            </td>
                        @else
                            <td class="px-4 py-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium
                                    {{ $user->role === 'admin' ? 'bg-red-500/15 text-red-300' :
                                      ($user->role === 'coach' ? 'bg-purple-500/15 text-purple-300' :
                                      ($user->role === 'eo' ? 'bg-amber-500/15 text-amber-300' :
                                      'bg-sky-500/15 text-sky-300')) }}">
                                    {{ ucfirst($user->role) }}
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex flex-col items-start gap-1.5">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded text-xs font-medium
                                        {{ $user->is_active ? 'bg-lime-500/15 text-lime-300' : 'bg-slate-800 text-slate-300' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $user->is_active ? 'bg-lime-400' : 'bg-slate-400' }}"></span>
                                        {{ $user->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                    @if($user->latestOtpToken)
                                        @php
                                            $otp = $user->latestOtpToken;
                                            $otpValid = !$otp->used && $otp->expires_at && $otp->expires_at->isFuture();
                                        @endphp
                                        <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-medium border {{ $otpValid ? 'bg-amber-500/10 text-amber-300 border-amber-500/30' : 'bg-slate-800 text-slate-400 border-slate-700' }}"
                                             title="Kode OTP terakhir {{ $otp->created_at?->format('d M Y H:i') }}">
                                            <span>OTP: <strong class="text-white">{{ $otp->code }}</strong></span>
                                            <span class="text-[10px]">
                                                @if($otp->used)
                                                    (Terpakai)
                                                @elseif($otpValid)
                                                    (s/d {{ $otp->expires_at->format('H:i') }})
                                                @else
                                                    (Kedaluwarsa)
                                                @endif
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="text-xs font-mono text-white tabular-nums">{{ number_format((int) $user->run_points, 0, ',', '.') }} pts</div>
                                @if((int) $user->gpx_count > 0)
                                    <div class="text-[11px] text-amber-300 font-mono tabular-nums">{{ (int) $user->gpx_published_count }}/{{ (int) $user->gpx_count }} GPX</div>
                                @endif
                                <div class="text-xs font-mono text-lime-400 tabular-nums mt-0.5">Rp {{ number_format((float) $user->wallet_balance, 0, ',', '.') }}</div>
                                @if((int) $user->wallet_tx_count > 0)
                                    <div class="text-[11px] text-slate-400 font-mono tabular-nums">{{ (int) $user->wallet_tx_count }} tx</div>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex flex-col gap-1.5">
                                    <div class="flex items-center gap-2">
                                        <button type="button"
                                            class="wa-toggle relative inline-flex h-5 w-9 items-center rounded-full transition-colors focus:outline-none {{ $user->is_receive_wa ? 'bg-lime-500' : 'bg-slate-600' }}"
                                            data-url="{{ route('admin.users.toggle-wa', $user) }}"
                                            data-state="{{ $user->is_receive_wa ? '1' : '0' }}"
                                            title="{{ $user->is_receive_wa ? 'Notifikasi WA Aktif' : 'Notifikasi WA Mati' }}">
                                            <span class="wa-knob inline-block h-3.5 w-3.5 transform rounded-full bg-white transition-transform {{ $user->is_receive_wa ? 'translate-x-4' : 'translate-x-0.5' }}"></span>
                                        </button>
                                        <button type="button"
                                            class="wa-whitelist-toggle px-2 py-0.5 rounded text-[10px] font-bold transition-colors {{ $user->is_wa_whitelisted ? 'bg-amber-400 text-slate-950 hover:bg-amber-300' : 'bg-slate-800 text-slate-300 hover:text-white border border-slate-700' }}"
                                            data-url="{{ route('admin.users.toggle-wa-whitelist', $user) }}"
                                            title="Tandai akses gratis dari Admin (Whitelist)">
                                            {{ $user->is_wa_whitelisted ? 'VIP Whitelist' : '+ Whitelist' }}
                                        </button>
                                    </div>
                                    <div class="text-[11px] leading-tight">
                                        @if($user->is_wa_whitelisted)
                                            <span class="text-amber-400 font-medium">Bebas Akses (Admin)</span>
                                        @elseif($user->wa_subscription_expires_at && $user->wa_subscription_expires_at->isFuture())
                                            <span class="text-lime-400 font-medium">Aktif s/d {{ $user->wa_subscription_expires_at->format('d M Y') }}</span>
                                        @else
                                            <span class="text-slate-400">Non-Berlangganan</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-sm text-slate-300">
                                {{ $user->created_at?->format('M d, Y') }}
                            </td>
                        @endif

                        <td class="px-5 py-4 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <button type="button"
                                    @click="openRewardModal({
                                        id: {{ $user->id }},
                                        name: {{ json_encode($user->name) }},
                                        email: {{ json_encode($user->email) }},
                                        run_points: {{ (int) $user->run_points }},
                                        wallet_balance: {{ (float) $user->wallet_balance }}
                                    })"
                                    class="px-2.5 py-1.5 rounded-md text-xs font-semibold bg-amber-400/15 text-amber-300 hover:bg-amber-400 hover:text-slate-950 transition-colors"
                                    title="Beri Hadiah (Saldo Dompet / Run Points)">
                                    Hadiah
                                </button>

                                @if(auth()->id() !== $user->id)
                                    <!-- Copy Login Token Link -->
                                    <button type="button"
                                        class="p-2 rounded-md hover:bg-slate-800 text-amber-400 hover:text-amber-300 transition-colors"
                                        title="Salin Link Login Token (Akses {{ $user->name }})"
                                        @click="copyLoginToken({{ $user->id }}, '{{ addslashes($user->name) }}')">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>
                                    </button>

                                    @if($tab !== 'top_active')
                                        <!-- Impersonate -->
                                        <form action="{{ route('admin.users.impersonate', $user) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="p-2 rounded-md hover:bg-slate-800 text-slate-300 hover:text-white transition-colors" title="Login as {{ $user->name }}" onclick="return confirm('Are you sure you want to login as this user?')">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" /></svg>
                                            </button>
                                        </form>

                                        <!-- Toggle RunLink -->
                                        <form action="{{ route('admin.users.toggle-runlink', $user) }}" method="POST" class="inline" onsubmit="return confirm('{{ ($user->runlinkPage?->admin_disabled ?? false) ? 'Aktifkan kembali RunLink user ini?' : 'Nonaktifkan halaman RunLink user ini?' }}')">
                                            @csrf
                                            <button type="submit"
                                                class="px-2 py-1.5 rounded-md text-[11px] font-semibold transition-colors cursor-pointer {{ ($user->runlinkPage?->admin_disabled ?? false) ? 'bg-lime-950 text-lime-300 hover:bg-lime-900' : 'bg-slate-800 text-rose-300 hover:bg-rose-950' }}"
                                                title="{{ ($user->runlinkPage?->admin_disabled ?? false) ? 'Aktifkan RunLink' : 'Nonaktifkan RunLink' }}">
                                                {{ ($user->runlinkPage?->admin_disabled ?? false) ? 'On RL' : 'Off RL' }}
                                            </button>
                                        </form>

                                        <!-- Toggle Status -->
                                        <form action="{{ route('admin.users.toggle-status', $user) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="p-2 rounded-md hover:bg-slate-800 {{ $user->is_active ? 'text-lime-400 hover:text-red-400' : 'text-slate-400 hover:text-lime-400' }} transition-colors"
                                                title="{{ $user->is_active ? 'Deactivate User' : 'Activate User' }}"
                                                onclick="return confirm('Are you sure you want to {{ $user->is_active ? 'deactivate' : 'activate' }} this user?')">
                                                @if($user->is_active)
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>
                                                @else
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                @endif
                                            </button>
                                        </form>

                                        <!-- Delete User -->
                                        <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-2 rounded-md hover:bg-slate-800 text-slate-400 hover:text-red-400 transition-colors"
                                                title="Delete User"
                                                onclick="return confirm('Delete {{ $user->name }}? This will permanently remove the user and related data.');">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3m-4 0h14" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                @endif

                                <!-- Send WhatsApp -->
                                <button type="button"
                                    @click="openWhatsAppModal('{{ $user->id }}', '{{ addslashes($user->name) }}', '{{ $user->phone }}')"
                                    class="p-2 rounded-md hover:bg-slate-800 text-slate-300 hover:text-lime-400 transition-colors"
                                    title="Kirim WhatsApp">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                    </svg>
                                </button>

                                <button type="button" @click="openModal({{ $user->id }})" class="p-2 rounded-md hover:bg-slate-800 text-slate-300 hover:text-white transition-colors" title="Edit Profile &amp; Wallet">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ $tab === 'top_active' ? 6 : 7 }}" class="px-6 py-12 text-center text-slate-400">
                            <div class="flex flex-col items-center justify-center">
                                <svg class="w-12 h-12 mb-3 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                                <p class="text-base font-medium text-white">Tidak ada user ditemukan</p>
                                <p class="text-sm text-slate-400">Ubah kata kunci pencarian atau filter periode.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="px-6 py-4 border-t border-slate-800">
            {{ $users->links() }}
        </div>
    </div>
