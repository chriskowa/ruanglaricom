<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subjectLine }}</title>
</head>
@php
    $theme = in_array(($contentData['email_theme'] ?? 'dark'), ['dark', 'light', 'branded'], true)
        ? ($contentData['email_theme'] ?? 'dark')
        : 'dark';

    $accentColor = (string) ($contentData['accent_color'] ?? ($theme === 'light' ? '#0f172a' : '#ccff00'));
    if (! preg_match('/^#[0-9A-Fa-f]{6}$/', $accentColor)) {
        $accentColor = $theme === 'light' ? '#0f172a' : '#ccff00';
    }

    // Compute relative luminance so button/header text on accentColor always has crisp contrast
    $hexClean = ltrim($accentColor, '#');
    $r = hexdec(substr($hexClean, 0, 2));
    $g = hexdec(substr($hexClean, 2, 2));
    $b = hexdec(substr($hexClean, 4, 2));
    $yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;
    $accentTextColor = $yiq >= 155 ? '#0f172a' : '#ffffff';
    $accentSubTextColor = $yiq >= 155 ? '#334155' : '#e2e8f0';

    $resolveUrl = static function (?string $raw): string {
        $u = trim((string) $raw);
        if ($u === '') return '';
        if (str_starts_with($u, 'http://') || str_starts_with($u, 'https://')) return $u;
        return url($u);
    };

    $headerImageUrl = $resolveUrl($contentData['header_image_url'] ?? '');
    $footerImageUrl = $resolveUrl($contentData['footer_image_url'] ?? '');
    $logoUrl = $event->logo_image ? asset('storage/' . $event->logo_image) : null;

    $categoryName = $participant->category ? $participant->category->name : '-';
    $bibNumber = $participant->bib_number ?: 'Menunggu Penomoran';
    $jerseySize = $participant->jersey_size ?: '-';
    $publicRef = $participant->transaction?->public_ref ?: '-';
    $tokens = ['{{name}}', '@{{name}}', '{{bib}}', '@{{bib}}', '{{category}}', '@{{category}}', '{{jersey_size}}', '@{{jersey_size}}'];
    $values = [
        $participant->name ?? 'Peserta',
        $participant->name ?? 'Peserta',
        $bibNumber,
        $bibNumber,
        $categoryName,
        $categoryName,
        $jerseySize,
        $jerseySize,
    ];
    $introText = !empty($contentData['intro_text'])
        ? str_replace($tokens, $values, $contentData['intro_text'])
        : 'Terima kasih telah mendaftar. Berikut informasi jadwal dan lokasi pengambilan Race Pack Anda.';
    $racepackDate = $contentData['racepack_date'] ?? '-';
    $timeStart = $contentData['racepack_time_start'] ?? '';
    $timeEnd = $contentData['racepack_time_end'] ?? '';
    $timezone = $contentData['racepack_timezone'] ?? 'WIB';
    $timeRange = ($timeStart && $timeEnd) ? "{$timeStart} - {$timeEnd} {$timezone}" : ($timeStart ? "{$timeStart} {$timezone}" : '-');
    $racepackLocation = $contentData['racepack_location'] ?? ($event->location_name ?? '-');
    $mapsUrl = trim((string) ($contentData['maps_url'] ?? ''));

    $racepackSchedules = [];
    if (is_array($contentData['racepack_schedules'] ?? null)) {
        foreach ($contentData['racepack_schedules'] as $idx => $row) {
            if (! is_array($row)) {
                continue;
            }
            $rowDateText = trim((string) ($row['date_text'] ?? ''));
            $rowDateIso = trim((string) ($row['date'] ?? ''));
            if ($rowDateText === '' && $rowDateIso !== '') {
                try {
                    $rowDateText = \Carbon\Carbon::createFromFormat('Y-m-d', $rowDateIso)->locale('id')->translatedFormat('l, d F Y');
                } catch (\Throwable $e) {
                    $rowDateText = $rowDateIso;
                }
            }
            if ($rowDateText === '') {
                continue;
            }
            $rowStart = trim((string) ($row['time_start'] ?? ''));
            $rowEnd = trim((string) ($row['time_end'] ?? ''));
            $rowTime = ($rowStart && $rowEnd) ? "{$rowStart} - {$rowEnd} {$timezone}" : ($rowStart ? "{$rowStart} {$timezone}" : $timeRange);
            $racepackSchedules[] = [
                'label' => trim((string) ($row['label'] ?? '')) ?: ('Hari ' . ($idx + 1)),
                'date_text' => $rowDateText,
                'time_range' => $rowTime,
                'location' => trim((string) ($row['location'] ?? '')),
                'maps_url' => trim((string) ($row['maps_url'] ?? '')),
            ];
        }
    }
    $isMultiDay = count($racepackSchedules) > 1;
    $hasAnyCustomLocation = false;
    foreach ($racepackSchedules as $s) {
        if ($s['location'] !== '') {
            $hasAnyCustomLocation = true;
            break;
        }
    }
    if (count($racepackSchedules) === 1) {
        $single = $racepackSchedules[0];
        $racepackDate = $single['date_text'];
        $timeRange = $single['time_range'];
        if ($single['location'] !== '') {
            $racepackLocation = $single['location'];
        }
        if ($single['maps_url'] !== '') {
            $mapsUrl = $single['maps_url'];
        }
    }
    $scheduleDividerColor = $theme === 'dark' ? '#1e293b' : '#e2e8f0';
    $requirementsText = !empty($contentData['requirements_text'])
        ? str_replace($tokens, $values, $contentData['requirements_text'])
        : '';

    // Theme tokens
    if ($theme === 'light') {
        $outerBg = '#f8fafc';
        $cardBorder = '#cbd5e1';
        $headerBg = '#ffffff';
        $headerTitleColor = '#0f172a';
        $headerSubColor = '#475569';
        $headerKickerColor = $yiq >= 200 ? '#0f172a' : $accentColor;
        $headerBottomBorder = '1px solid #e2e8f0';
        $headerTopBar = "4px solid {$accentColor}";
        $scheduleBg = '#f8fafc';
        $scheduleBorder = '1px solid #cbd5e1';
        $scheduleKickerColor = $yiq >= 200 ? '#0f172a' : $accentColor;
        $scheduleLabelColor = '#475569';
        $scheduleValueColor = '#0f172a';
        $btnBg = $accentColor;
        $btnColor = $accentTextColor;
    } elseif ($theme === 'branded') {
        $outerBg = '#f1f5f9';
        $cardBorder = '#e2e8f0';
        $headerBg = $accentColor;
        $headerTitleColor = $accentTextColor;
        $headerSubColor = $accentSubTextColor;
        $headerKickerColor = $accentTextColor;
        $headerBottomBorder = 'none';
        $headerTopBar = 'none';
        $scheduleBg = '#ffffff';
        $scheduleBorder = "2px solid {$accentColor}";
        $scheduleKickerColor = $yiq >= 200 ? '#0f172a' : $accentColor;
        $scheduleLabelColor = '#475569';
        $scheduleValueColor = '#0f172a';
        $btnBg = '#0f172a';
        $btnColor = '#ffffff';
    } else {
        // dark (default)
        $outerBg = '#e2e8f0';
        $cardBorder = '#cbd5e1';
        $headerBg = '#0f172a';
        $headerTitleColor = '#ffffff';
        $headerSubColor = '#cbd5e1';
        $headerKickerColor = $yiq < 90 ? '#ffffff' : $accentColor;
        $headerBottomBorder = 'none';
        $headerTopBar = 'none';
        $scheduleBg = '#0f172a';
        $scheduleBorder = '1px solid #1e293b';
        $scheduleKickerColor = $yiq < 90 ? '#ffffff' : $accentColor;
        $scheduleLabelColor = '#94a3b8';
        $scheduleValueColor = '#ffffff';
        $btnBg = $accentColor;
        $btnColor = $accentTextColor;
    }
@endphp
<body style="margin:0;padding:0;background-color:{{ $outerBg }};font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;-webkit-font-smoothing:antialiased;">

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:{{ $outerBg }};padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:8px;overflow:hidden;border:1px solid {{ $cardBorder }};">

                <!-- Custom Header Banner Image (Optional) -->
                @if($headerImageUrl !== '')
                    <tr>
                        <td style="padding:0;margin:0;background-color:{{ $headerBg }};line-height:0;font-size:0;">
                            <img src="{{ $headerImageUrl }}" alt="{{ $event->name }}" width="600" style="display:block;width:100%;max-width:600px;height:auto;border:0;">
                        </td>
                    </tr>
                @endif

                <!-- Header Text Block -->
                <tr>
                    <td style="background-color:{{ $headerBg }};border-top:{{ $headerImageUrl === '' ? $headerTopBar : 'none' }};border-bottom:{{ $headerBottomBorder }};padding:{{ $headerImageUrl !== '' ? '18px 24px' : '28px 24px' }};text-align:center;">
                        @if($logoUrl && $headerImageUrl === '')
                            <img src="{{ $logoUrl }}" alt="{{ $event->name }}" style="max-height:48px;max-width:180px;margin-bottom:12px;display:inline-block;">
                        @endif
                        <div style="font-size:11px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:{{ $headerKickerColor }};margin-bottom:5px;">
                            Informasi Pengambilan Race Pack
                        </div>
                        <h1 style="margin:0;font-size:{{ $headerImageUrl !== '' ? '19px' : '22px' }};line-height:1.3;font-weight:800;color:{{ $headerTitleColor }};">
                            {{ $event->name }}
                        </h1>
                        @if($event->start_at)
                            <div style="margin-top:5px;font-size:13px;color:{{ $headerSubColor }};">
                                Hari Lomba: {{ $event->start_at->translatedFormat('l, d F Y') }}
                            </div>
                        @endif
                    </td>
                </tr>

                <!-- Greeting & Intro -->
                <tr>
                    <td style="padding:26px 24px 16px 24px;">
                        <h2 style="margin:0 0 10px 0;font-size:18px;font-weight:700;color:#0f172a;">
                            Halo {{ $participant->name }},
                        </h2>
                        <div style="font-size:14px;line-height:1.65;color:#334155;white-space:pre-line;">{{ $introText }}</div>
                    </td>
                </tr>

                <!-- Racepack Schedule & Location Box -->
                <tr>
                    <td style="padding:6px 24px 16px 24px;">
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:{{ $scheduleBg }};border:{{ $scheduleBorder }};border-radius:8px;overflow:hidden;">
                            <tr>
                                <td style="padding:18px 20px;">
                                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:{{ $scheduleKickerColor }};margin-bottom:12px;">
                                        Jadwal &amp; Lokasi Pengambilan{{ $isMultiDay ? ' (' . count($racepackSchedules) . ' Hari)' : '' }}
                                    </div>
                                    @if($isMultiDay)
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="font-size:13px;line-height:1.5;border-collapse:collapse;">
                                            @foreach($racepackSchedules as $sIdx => $sched)
                                                @php
                                                    $isLastSched = $sIdx === count($racepackSchedules) - 1;
                                                    $rowDisplayLocation = $hasAnyCustomLocation
                                                        ? ($sched['location'] !== '' ? $sched['location'] : $racepackLocation)
                                                        : '';
                                                @endphp
                                                <tr>
                                                    <td style="padding:{{ $sIdx === 0 ? '0 0 10px 0' : ($isLastSched && $hasAnyCustomLocation ? '10px 0 0 0' : '10px 0') }};{{ ($isLastSched && $hasAnyCustomLocation) ? '' : 'border-bottom:1px solid ' . $scheduleDividerColor . ';' }}vertical-align:top;">
                                                        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:{{ $scheduleKickerColor }};">
                                                            {{ $sched['label'] }}
                                                        </div>
                                                        <div style="font-size:14px;font-weight:700;color:{{ $scheduleValueColor }};margin-top:2px;">
                                                            {{ $sched['date_text'] }}
                                                        </div>
                                                        <div style="font-size:13px;color:{{ $scheduleLabelColor }};margin-top:2px;">
                                                            Waktu: <strong style="color:{{ $scheduleValueColor }};">{{ $sched['time_range'] }}</strong>
                                                        </div>
                                                        @if($rowDisplayLocation !== '')
                                                            <div style="font-size:13px;color:{{ $scheduleLabelColor }};margin-top:2px;">
                                                                Lokasi: <strong style="color:{{ $scheduleValueColor }};">{{ $rowDisplayLocation }}</strong>
                                                            </div>
                                                        @endif
                                                        @if($sched['maps_url'] !== '')
                                                            <div style="margin-top:6px;">
                                                                <a href="{{ $sched['maps_url'] }}" target="_blank" rel="noopener" style="font-size:12px;font-weight:700;color:{{ $scheduleKickerColor }};text-decoration:underline;">
                                                                    Buka Lokasi {{ $sched['label'] }} di Google Maps
                                                                </a>
                                                            </div>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                            @if(!$hasAnyCustomLocation)
                                                <tr>
                                                    <td style="padding:12px 0 0 0;vertical-align:top;">
                                                        <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:{{ $scheduleLabelColor }};">
                                                            Lokasi Utama
                                                        </div>
                                                        <div style="font-size:14px;font-weight:700;color:{{ $scheduleValueColor }};margin-top:2px;">
                                                            {{ $racepackLocation }}
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endif
                                        </table>
                                    @else
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="font-size:14px;line-height:1.55;">
                                            <tr>
                                                <td style="padding:5px 0;color:{{ $scheduleLabelColor }};width:105px;vertical-align:top;font-weight:600;">Tanggal</td>
                                                <td style="padding:5px 0;color:{{ $scheduleValueColor }};font-weight:700;">{{ $racepackDate }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:5px 0;color:{{ $scheduleLabelColor }};width:105px;vertical-align:top;font-weight:600;">Waktu</td>
                                                <td style="padding:5px 0;color:{{ $scheduleValueColor }};font-weight:700;">{{ $timeRange }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:5px 0;color:{{ $scheduleLabelColor }};width:105px;vertical-align:top;font-weight:600;">Lokasi</td>
                                                <td style="padding:5px 0;color:{{ $scheduleValueColor }};font-weight:700;">{{ $racepackLocation }}</td>
                                            </tr>
                                        </table>
                                    @endif

                                    @if($mapsUrl !== '')
                                        <div style="margin-top:16px;">
                                            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" style="display:inline-block;background-color:{{ $btnBg }};color:{{ $btnColor }};font-size:13px;font-weight:800;text-decoration:none;padding:10px 18px;border-radius:6px;">
                                                Buka Lokasi di Google Maps
                                            </a>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- Participant Details Card -->
                <tr>
                    <td style="padding:4px 24px 16px 24px;">
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
                            <tr>
                                <td style="padding:16px 20px;">
                                    <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:#475569;margin-bottom:10px;">
                                        Data Peserta Anda
                                    </div>
                                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="font-size:13px;line-height:1.55;">
                                        <tr>
                                            <td style="padding:4px 0;color:#64748b;width:130px;">Nama Peserta</td>
                                            <td style="padding:4px 0;color:#0f172a;font-weight:700;">{{ $participant->name }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding:4px 0;color:#64748b;">Nomor BIB</td>
                                            <td style="padding:4px 0;color:#0f172a;font-weight:700;font-family:monospace;font-size:14px;">{{ $bibNumber }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding:4px 0;color:#64748b;">Kategori</td>
                                            <td style="padding:4px 0;color:#0f172a;font-weight:600;">{{ $categoryName }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding:4px 0;color:#64748b;">Ukuran Jersey</td>
                                            <td style="padding:4px 0;color:#0f172a;font-weight:600;">{{ $jerseySize }}</td>
                                        </tr>
                                        @if($publicRef !== '-')
                                            <tr>
                                                <td style="padding:4px 0;color:#64748b;">Kode Registrasi</td>
                                                <td style="padding:4px 0;color:#0f172a;font-weight:600;font-family:monospace;">{{ $publicRef }}</td>
                                            </tr>
                                        @endif
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- Requirements / Notes -->
                @if($requirementsText !== '')
                    <tr>
                        <td style="padding:4px 24px 20px 24px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#fffbeb;border:1px solid #fde68a;border-radius:8px;">
                                <tr>
                                    <td style="padding:16px 20px;">
                                        <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:#92400e;margin-bottom:8px;">
                                            Syarat &amp; Ketentuan Pengambilan
                                        </div>
                                        <div style="font-size:13px;line-height:1.65;color:#78350f;white-space:pre-line;">{{ $requirementsText }}</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                @endif

                <!-- Custom Footer / Sponsor Banner Image (Optional) -->
                @if($footerImageUrl !== '')
                    <tr>
                        <td style="padding:0 24px 20px 24px;text-align:center;">
                            <img src="{{ $footerImageUrl }}" alt="Partner &amp; Sponsor {{ $event->name }}" width="552" style="display:block;width:100%;max-width:552px;height:auto;border-radius:6px;border:1px solid #e2e8f0;">
                        </td>
                    </tr>
                @endif

                <!-- Footer -->
                <tr>
                    <td style="background-color:#f8fafc;border-top:1px solid #e2e8f0;padding:18px 24px;text-align:center;font-size:12px;line-height:1.5;color:#64748b;">
                        <div>Email ini dikirim oleh panitia <strong>{{ $event->name }}</strong> melalui platform RuangLari.</div>
                        <div style="margin-top:4px;">Mohon hadir sesuai jadwal pengambilan race pack yang tertera di atas.</div>
                        <div style="margin-top:8px;color:#94a3b8;">&copy; {{ date('Y') }} RuangLari</div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
