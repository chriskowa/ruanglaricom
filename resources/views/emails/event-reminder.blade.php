<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $headline }}</title>
</head>
<body style="margin:0;padding:0;background:#F1F0E9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;color:#101713;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#FBFCF7;border:1px solid #D3D7CC;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="background:#101713;padding:24px 28px;">
                            <div style="font-size:11px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:#D5FF58;">
                                {{ $milestoneLabel }}
                            </div>
                            <h1 style="margin:8px 0 0;font-size:22px;line-height:1.25;color:#FBFCF7;">
                                {{ $event->name }}
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#101713;">
                                {{ $bodyMessage }}
                            </p>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:18px 0;background:#F1F0E9;border-radius:8px;padding:14px 16px;">
                                <tr>
                                    <td style="font-size:12px;color:#56645B;padding-bottom:6px;">Tanggal Event</td>
                                    <td align="right" style="font-size:13px;font-weight:700;color:#101713;padding-bottom:6px;">
                                        {{ $event->start_at ? $event->start_at->setTimezone('Asia/Jakarta')->translatedFormat('l, d F Y') : 'Menyusul' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="font-size:12px;color:#56645B;">Lokasi</td>
                                    <td align="right" style="font-size:13px;font-weight:700;color:#101713;">
                                        {{ $event->location_name ?: ($event->city?->name ?? 'Indonesia') }}
                                    </td>
                                </tr>
                            </table>
                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin-top:22px;">
                                <tr>
                                    <td style="background:#D5FF58;border-radius:8px;">
                                        <a href="{{ $detailUrl }}" style="display:inline-block;padding:12px 22px;font-size:14px;font-weight:700;color:#101713;text-decoration:none;">
                                            Lihat Detail Event
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:24px 0 0;font-size:12px;line-height:1.5;color:#56645B;">
                                Kamu menerima email ini karena mengaktifkan pengingat untuk event ini di RuangLari. Untuk mematikan pengingat, buka halaman detail event dan klik tombol Pengingat Aktif.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
