<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lembar Periodisasi — {{ $program->title }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
            color: #0f172a;
            background: #e2e8f0;
            font-size: 10.5px;
            line-height: 1.3;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #0f172a;
            color: #f8fafc;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid #334155;
        }
        .toolbar a, .toolbar button {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #334155;
            background: #1e293b;
            color: #f8fafc;
        }
        .toolbar button.primary {
            background: #ccff00;
            color: #0f172a;
            border-color: #ccff00;
        }
        .sheet {
            width: 277mm;
            min-height: 185mm;
            margin: 14px auto;
            background: #ffffff;
            padding: 10mm 11mm;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.12);
            page-break-after: always;
            break-after: page;
        }
        .sheet:last-of-type {
            page-break-after: auto;
            break-after: auto;
        }
        .doc-title {
            text-align: center;
            font-size: 15px;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin: 0 0 10px;
            padding-bottom: 6px;
            border-bottom: 2px solid #0f172a;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px 16px;
            margin-bottom: 12px;
            font-size: 10px;
        }
        .meta-item {
            display: flex;
            justify-content: space-between;
            border-bottom: 1px solid #cbd5e1;
            padding: 3px 0;
            gap: 8px;
        }
        .meta-label {
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            font-size: 9px;
        }
        .meta-val {
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-weight: 700;
            color: #0f172a;
        }
        table.matrix {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 14px;
            font-size: 9.5px;
        }
        table.matrix th, table.matrix td {
            border: 1px solid #334155;
            padding: 5px 4px;
            text-align: center;
            font-variant-numeric: tabular-nums;
        }
        table.matrix th.row-head {
            width: 78px;
            text-align: left;
            padding-left: 7px;
            background: #f1f5f9;
            font-weight: 800;
            font-size: 9px;
            letter-spacing: 0.02em;
        }
        .ph-BASE { background: #dbeafe; color: #1e3a8a; font-weight: 800; }
        .ph-BUILD { background: #fef3c7; color: #78350f; font-weight: 800; }
        .ph-PEAK { background: #ffedd5; color: #7c2d12; font-weight: 800; }
        .ph-TAP { background: #fee2e2; color: #7f1d1d; font-weight: 800; }
        .mono { font-family: 'JetBrains Mono', ui-monospace, monospace; }
        .kpi-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-top: 10px;
        }
        .kpi-box {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 8px 10px;
            background: #f8fafc;
        }
        .kpi-box .k-label { font-size: 8.5px; color: #64748b; text-transform: uppercase; font-weight: 700; }
        .kpi-box .k-val { font-size: 14px; font-weight: 800; font-family: 'JetBrains Mono', ui-monospace, monospace; margin-top: 2px; }

        /* Weekly 7-Day Grid */
        .week-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 9.5px;
            font-weight: 700;
            background: #0f172a;
            color: #ffffff;
            padding: 4px 8px;
            margin-top: 6px;
        }
        .week-head:first-of-type { margin-top: 0; }
        table.week-grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 4px;
        }
        table.week-grid th {
            border: 1px solid #334155;
            background: #f1f5f9;
            padding: 3px 4px;
            font-size: 8.5px;
            font-weight: 800;
            text-align: center;
        }
        table.week-grid th .sess-code {
            display: block;
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-size: 9px;
            color: #0f172a;
            margin-top: 1px;
        }
        table.week-grid td {
            border: 1px solid #334155;
            vertical-align: top;
            padding: 0;
            font-size: 8.5px;
        }
        .cell-wu {
            background: #fef08a;
            color: #422006;
            padding: 3px 4px;
            font-size: 7.5px;
            font-weight: 700;
            border-bottom: 1px solid #cbd5e1;
            min-height: 18px;
        }
        .cell-main {
            padding: 5px 5px 6px;
            min-height: 82px;
        }
        .cell-main.is-rest { background: #dbeafe; }
        .cell-main.is-strength { background: #fde68a; }
        .cell-main.is-quality { background: #fee2e2; }
        .cell-main.is-long { background: #e0f2fe; }
        .cell-title {
            font-weight: 800;
            font-size: 8.8px;
            color: #0f172a;
            margin-bottom: 2px;
        }
        .cell-metric {
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-weight: 700;
            font-size: 8.2px;
            color: #1e293b;
            margin-bottom: 3px;
        }
        .cell-desc {
            font-size: 7.7px;
            color: #334155;
            white-space: pre-line;
            line-height: 1.25;
            word-break: break-word;
        }
        .cell-cd {
            background: #f1f5f9;
            color: #334155;
            padding: 3px 4px;
            font-size: 7.5px;
            font-weight: 600;
            border-top: 1px solid #cbd5e1;
            min-height: 16px;
        }
        .sess-divider {
            border-top: 1px dashed #64748b;
            margin-top: 4px;
            padding-top: 4px;
        }
        table.summary {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5px;
            margin-top: 6px;
        }
        table.summary th, table.summary td {
            border: 1px solid #334155;
            padding: 3px 6px;
            font-variant-numeric: tabular-nums;
        }
        table.summary th {
            background: #f1f5f9;
            text-align: left;
            font-weight: 800;
        }
        table.summary td.num {
            text-align: right;
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-weight: 700;
        }
        table.summary tr.total-row td {
            background: #ffedd5;
            font-weight: 800;
        }
        .sign-row {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
            font-size: 9px;
            color: #334155;
        }
        @media print {
            body { background: #ffffff; }
            .toolbar { display: none !important; }
            .sheet {
                margin: 0;
                width: 100%;
                min-height: auto;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    @php
        $formatVcrPace = static function (float $vcr): string {
            if ($vcr <= 0) return '-';
            $sec = (int) round(1000 / $vcr);
            return sprintf('%d:%02d /km', intdiv($sec, 60), $sec % 60);
        };
        $totalPlannedKm = collect($weeks)->sum(fn ($w) => (float) ($w['target_km'] ?? 0));
        $totalActualKm = collect($weeks)->sum(fn ($w) => (float) ($w['actual_km'] ?? 0));
        $codeLabel = static function (array $s): string {
            if (! empty($s['session_code'])) return strtoupper($s['session_code']);
            return match (strtolower((string) ($s['type'] ?? ''))) {
                'rest' => 'R',
                'recovery_run' => 'RR',
                'long_run', 'long_run_quality' => 'LR',
                'tempo', 'tempo_run', 'threshold', 'marathon_pace' => 'TH',
                'interval', 'repetition', 'hill', 'time_trial' => 'SP',
                'strength' => 'ST',
                default => 'EN',
            };
        };
        $mainCellClass = static function (array $sessions): string {
            if (empty($sessions)) return 'is-rest';
            $types = array_map(fn ($s) => strtolower((string) ($s['type'] ?? '')), $sessions);
            if (count(array_intersect($types, ['interval', 'repetition', 'hill', 'tempo', 'tempo_run', 'threshold', 'time_trial']))) return 'is-quality';
            if (count(array_intersect($types, ['long_run', 'long_run_quality']))) return 'is-long';
            if (count(array_intersect($types, ['strength']))) return 'is-strength';
            if (in_array('rest', $types, true) && count($types) === 1) return 'is-rest';
            return '';
        };
        $testLabels = [
            'cooper12' => "Cooper 12'",
            'balke15' => "Balke 15'",
            '5k' => '5K',
            '10k' => '10K',
            '21k' => 'Half Marathon',
            '42k' => 'Marathon',
        ];
    @endphp

    <div class="toolbar">
        <div style="display:flex;align-items:center;gap:12px;">
            <a href="{{ route('coach.programs.edit', $program->id) }}">&larr; Kembali ke Edit Program</a>
            <span style="font-size:12px;color:#cbd5e1;">Lembar Periodisasi &amp; Jadwal Coach · {{ $program->title }}</span>
        </div>
        <button type="button" class="primary" onclick="window.print()">Print / Simpan PDF (A4 Landscape)</button>
    </div>

    <!-- PAGE 1: PLANNING WEEKLY VOLUME (MACRO / MICRO CYCLE MATRIX) -->
    <div class="sheet">
        <h1 class="doc-title">Planning Weekly Volume — {{ $durationWeeks }} Week Periodization</h1>

        <div class="meta-grid">
            <div class="meta-item">
                <span class="meta-label">Program</span>
                <span class="meta-val" style="font-family:inherit;">{{ $program->title }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Coach</span>
                <span class="meta-val" style="font-family:inherit;">{{ $program->coach->name ?? auth()->user()->name }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Distance</span>
                <span class="meta-val">{{ strtoupper((string) $program->distance_target) }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Level</span>
                <span class="meta-val">{{ strtoupper((string) $program->difficulty) }}</span>
            </div>

            <div class="meta-item">
                <span class="meta-label">Test 1 ({{ $testLabels[$testType] ?? strtoupper($testType) }})</span>
                <span class="meta-val">{{ ($matrix['test_value'] ?? '') !== '' ? $matrix['test_value'] : '________' }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">VCR Test 1</span>
                <span class="meta-val">{{ $testVcr > 0 ? number_format($testVcr, 2) . ' m/s (' . $formatVcrPace($testVcr) . ')' : '-' }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Target</span>
                <span class="meta-val">{{ ($matrix['target_value'] ?? '') !== '' ? $matrix['target_value'] : '________' }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">VCR Target</span>
                <span class="meta-val">{{ $targetVcr > 0 ? number_format($targetVcr, 2) . ' m/s (' . $formatVcrPace($targetVcr) . ')' : '-' }}</span>
            </div>

            <div class="meta-item">
                <span class="meta-label">Max. Vol</span>
                <span class="meta-val">{{ $maxVolume > 0 ? number_format($maxVolume, 1) . ' km/wk' : '________' }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Achieve</span>
                <span class="meta-val">{{ ($matrix['achieve_value'] ?? '') !== '' ? $matrix['achieve_value'] : '________' }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">VCR Aktual</span>
                <span class="meta-val">{{ $achieveVcr > 0 ? number_format($achieveVcr, 2) . ' m/s' : '-' }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Dicetak</span>
                <span class="meta-val">{{ now()->format('d M Y') }}</span>
            </div>
        </div>

        @foreach(array_chunk($weeks, 12) as $chunk)
            <table class="matrix">
                <thead>
                    <tr>
                        <th class="row-head">FASE</th>
                        @foreach($chunk as $w)
                            <th class="ph-{{ $w['phase'] }}">{{ $w['phase'] }}</th>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="row-head">MACRO</th>
                        @foreach($chunk as $w)
                            <td><strong>{{ $w['macro'] }}</strong></td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="row-head">MICRO</th>
                        @foreach($chunk as $w)
                            <td><strong>W{{ $w['week'] }}</strong></td>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th class="row-head">% MAX VOL</th>
                        @foreach($chunk as $w)
                            <td class="mono">{{ $w['pct'] !== null ? number_format($w['pct'], 0) . '%' : '-' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="row-head">VOLUME (km)</th>
                        @foreach($chunk as $w)
                            <td class="mono"><strong>{{ $w['target_km'] !== null ? number_format($w['target_km'], 1) : '-' }}</strong></td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="row-head">VCR (m/s)</th>
                        @foreach($chunk as $w)
                            <td class="mono">{{ $w['vcr'] !== null ? number_format($w['vcr'], 2) : '-' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="row-head">TERISI (km)</th>
                        @foreach($chunk as $w)
                            <td class="mono">{{ number_format($w['actual_km'], 1) }}</td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        @endforeach

        <div class="kpi-row">
            <div class="kpi-box">
                <div class="k-label">Total Durasi</div>
                <div class="k-val">{{ $durationWeeks }} Pekan</div>
            </div>
            <div class="kpi-box">
                <div class="k-label">Total Rencana (Matrix)</div>
                <div class="k-val">{{ $totalPlannedKm > 0 ? number_format($totalPlannedKm, 1) . ' km' : '-' }}</div>
            </div>
            <div class="kpi-box">
                <div class="k-label">Total Sesi Terjadwal</div>
                <div class="k-val">{{ number_format($totalActualKm, 1) }} km</div>
            </div>
            <div class="kpi-box">
                <div class="k-label">Delta VCR Target</div>
                <div class="k-val">{{ ($testVcr > 0 && $targetVcr > 0) ? sprintf('%+.2f m/s', $targetVcr - $testVcr) : '-' }}</div>
            </div>
        </div>

        <div style="margin-top:16px;padding:10px 12px;border:1px solid #cbd5e1;border-radius:4px;font-size:9px;color:#334155;">
            <strong>Legenda Kode Sesi:</strong>
            <span class="mono" style="margin-left:8px;"><strong>R</strong></span> Recovery / Rest &nbsp;|&nbsp;
            <span class="mono"><strong>RR</strong></span> Recovery Run &nbsp;|&nbsp;
            <span class="mono"><strong>EN</strong></span> General Endurance (Easy) &nbsp;|&nbsp;
            <span class="mono"><strong>TH</strong></span> Lactate Threshold / Tempo &nbsp;|&nbsp;
            <span class="mono"><strong>SP</strong></span> Speed / Interval &nbsp;|&nbsp;
            <span class="mono"><strong>LR</strong></span> Long Run &nbsp;|&nbsp;
            <span class="mono"><strong>ST</strong></span> Strength
        </div>
    </div>

    <!-- PAGES 2+: 2 WEEKS PER LANDSCAPE A4 SHEET -->
    @foreach($weekPairs as $pair)
        <div class="sheet">
            <div style="display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:6px;border-bottom:2px solid #0f172a;padding-bottom:4px;">
                <div>
                    <div style="font-size:12px;font-weight:800;text-transform:uppercase;">{{ $program->title }}</div>
                    <div style="font-size:9px;color:#475569;">
                        Name: ___________________________ &nbsp;&nbsp;|&nbsp;&nbsp;
                        Periode: {{ collect($pair)->pluck('phase')->unique()->implode(' – ') }} &nbsp;&nbsp;|&nbsp;&nbsp;
                        Macro: {{ collect($pair)->pluck('macro')->unique()->implode(', ') }}
                    </div>
                </div>
                <div style="text-align:right;font-size:9px;color:#475569;">
                    Competition: __________________ &nbsp;|&nbsp; PB: __________ &nbsp;|&nbsp; Coach: <strong>{{ $program->coach->name ?? auth()->user()->name }}</strong>
                </div>
            </div>

            @foreach($pair as $wk)
                <div class="week-head">
                    <span>MICROCYCLE W{{ $wk['week'] }} — FASE {{ $wk['phase'] }} (MACRO {{ $wk['macro'] }})</span>
                    <span class="mono">
                        Target: {{ $wk['target_km'] !== null ? number_format($wk['target_km'], 1) . ' km' : '-' }}
                        &nbsp;|&nbsp; Terisi: {{ number_format($wk['actual_km'], 1) }} km
                        @if($wk['vcr'] !== null)
                            &nbsp;|&nbsp; VCR: {{ number_format($wk['vcr'], 2) }} m/s ({{ $formatVcrPace($wk['vcr']) }})
                        @endif
                    </span>
                </div>
                <table class="week-grid">
                    <thead>
                        <tr>
                            @foreach($wk['days'] as $day)
                                @php
                                    $codes = collect($day['sessions'])->map($codeLabel)->unique()->implode(' + ');
                                @endphp
                                <th>
                                    {{ $day['abs_day'] }}. {{ $day['day_name'] }}
                                    <span class="sess-code">{{ $codes !== '' ? $codes : 'R' }}</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            @foreach($wk['days'] as $day)
                                @php
                                    $wuText = collect($day['sessions'])->pluck('wu_text')->filter()->implode(' / ');
                                    $cdText = collect($day['sessions'])->pluck('cd_text')->filter()->implode(' / ');
                                @endphp
                                <td>
                                    <div class="cell-wu">{{ $wuText !== '' ? 'WU: ' . $wuText : ' ' }}</div>
                                    <div class="cell-main {{ $mainCellClass($day['sessions']) }}">
                                        @forelse($day['sessions'] as $sIdx => $s)
                                            <div class="{{ $sIdx > 0 ? 'sess-divider' : '' }}">
                                                <div class="cell-title">{{ $s['title'] ?? ucfirst(str_replace('_', ' ', $s['type'] ?? 'Run')) }}</div>
                                                @if(((float) ($s['distance'] ?? 0)) > 0 || ! empty($s['duration']) || ! empty($s['target_pace']))
                                                    <div class="cell-metric">
                                                        @if(((float) ($s['distance'] ?? 0)) > 0){{ number_format((float) $s['distance'], 1) }} km @endif
                                                        @if(! empty($s['duration'])) · {{ $s['duration'] }} @endif
                                                        @if(! empty($s['target_pace'])) · {{ $s['target_pace'] }} @endif
                                                    </div>
                                                @endif
                                                @if(! empty($s['description']))
                                                    <div class="cell-desc">{{ \Illuminate\Support\Str::limit($s['description'], 160) }}</div>
                                                @endif
                                            </div>
                                        @empty
                                            <div class="cell-title">Rest Day</div>
                                        @endforelse
                                    </div>
                                    <div class="cell-cd">{{ $cdText !== '' ? 'CD: ' . $cdText : ' ' }}</div>
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            @endforeach

            <!-- Distribution Summary Footer -->
            <table class="summary">
                <thead>
                    <tr>
                        <th style="width:36%;">DISTRIBUSI VOLUME</th>
                        @foreach($pair as $wk)
                            <th style="text-align:right;">W{{ $wk['week'] }} (km)</th>
                            <th style="text-align:right;">W{{ $wk['week'] }} (%)</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach(['RR' => 'Recovery Run (RR)', 'EN' => 'General Endurance (EN)', 'LR' => 'Long Run (LR)', 'TH' => 'Lactate Threshold (TH)', 'SP' => 'Speed (SP)', 'WUCD' => 'Warm Up + Cool Down'] as $bKey => $bLabel)
                        <tr>
                            <td>{{ $bLabel }}</td>
                            @foreach($pair as $wk)
                                @php
                                    $v = (float) ($wk['buckets'][$bKey] ?? 0);
                                    $pct = $wk['actual_km'] > 0 ? round($v / $wk['actual_km'] * 100) : 0;
                                @endphp
                                <td class="num">{{ number_format($v, 1) }}</td>
                                <td class="num">{{ $pct }}%</td>
                            @endforeach
                        </tr>
                    @endforeach
                    <tr>
                        <td>Strength Training (ST)</td>
                        @foreach($pair as $wk)
                            <td class="num" colspan="2">{{ $wk['strength_count'] }} sesi</td>
                        @endforeach
                    </tr>
                    <tr class="total-row">
                        <td>TOTAL VOLUME</td>
                        @foreach($pair as $wk)
                            <td class="num">{{ number_format($wk['actual_km'], 1) }} km</td>
                            <td class="num">{{ $wk['actual_km'] > 0 ? '100%' : '0%' }}</td>
                        @endforeach
                    </tr>
                </tbody>
            </table>

            <div class="sign-row">
                <span>Date: ______________________</span>
                <span>RuangLari Professional Coaching Sheet</span>
                <span>Coach: <strong>{{ $program->coach->name ?? auth()->user()->name }}</strong></span>
            </div>
        </div>
    @endforeach
</body>
</html>
