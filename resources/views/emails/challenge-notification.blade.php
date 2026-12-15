<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin:0;padding:24px;background-color:#0f172a;font-family:'Plus Jakarta Sans',Arial,sans-serif;color:#e2e8f0;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:580px;margin:0 auto;background-color:#1e293b;border:1px solid #334155;border-radius:8px;overflow:hidden;">
        <tr>
            <td style="padding:24px 28px;border-bottom:1px solid #334155;background-color:#020617;">
                <div style="font-size:12px;font-weight:700;letter-spacing:0.08em;color:#ccff00;text-transform:uppercase;">Ruang Lari Challenge</div>
                <h1 style="margin:8px 0 0;font-size:20px;line-height:1.3;color:#ffffff;font-weight:800;">{{ $subjectLine }}</h1>
            </td>
        </tr>
        <tr>
            <td style="padding:24px 28px;font-size:14px;line-height:1.6;color:#e2e8f0;">
                <p style="margin:0 0 14px;">Halo {{ $participant->user?->name ?? 'Runner' }},</p>
                <p style="margin:0 0 18px;">{{ $bodyMessage }}</p>

                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#0f172a;border:1px solid #334155;border-radius:6px;margin-bottom:20px;">
                    <tr>
                        <td style="padding:14px 16px;font-size:13px;color:#cbd5e1;">
                            <div style="margin-bottom:6px;"><strong style="color:#ffffff;">Challenge:</strong> {{ $challenge->title }}</div>
                            <div style="margin-bottom:6px;"><strong style="color:#ffffff;">Kategori:</strong> {{ $challenge->type_label }}</div>
                            <div style="margin-bottom:6px;"><strong style="color:#ffffff;">Periode:</strong> {{ $challenge->start_date?->timezone('Asia/Jakarta')->format('d M Y H:i') }} – {{ $challenge->end_date?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</div>
                            <div><strong style="color:#ffffff;">Deposit:</strong> Rp{{ number_format((int) $participant->deposit_amount_paid, 0, ',', '.') }} ({{ strtoupper($participant->deposit_status) }})</div>
                        </td>
                    </tr>
                </table>

                @if($eventType === 'joined')
                <p style="margin:0 0 18px;font-size:13px;color:#cbd5e1;">
                    <strong>Cara Verifikasi:</strong>
                    @if($challenge->type === 'clue_hunt')
                        Unggah foto bukti di setiap titik clue beserta tautan aktivitas Strava langsung di halaman detail challenge untuk diverifikasi admin.
                    @else
                        Pastikan akun Strava kamu terhubung di Ruang Lari. Sistem akan menarik aktivitas lari kamu secara otomatis setiap hari selama periode challenge.
                    @endif
                </p>
                @endif

                <a href="{{ route('challenges.show', $challenge->slug) }}" style="display:inline-block;padding:12px 22px;background-color:#ccff00;color:#020617;text-decoration:none;font-weight:700;font-size:14px;border-radius:6px;">
                    Buka Halaman Challenge
                </a>
            </td>
        </tr>
        <tr>
            <td style="padding:16px 28px;border-top:1px solid #334155;font-size:12px;color:#94a3b8;background-color:#020617;">
                RuangLari.com &middot; Komunitas Lari Malang
            </td>
        </tr>
    </table>
</body>
</html>
