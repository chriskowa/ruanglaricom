<?php

namespace App\Http\Controllers\Runner;

use App\Http\Controllers\Controller;
use App\Models\GarminConnection;
use App\Models\ProgramEnrollment;
use App\Services\GarminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Throwable;

class GarminController extends Controller
{
    public function connect(Request $request, GarminService $garmin): RedirectResponse
    {
        if (! GarminService::enabled()) {
            return redirect()->route('runner.integrations.index')
                ->with('error', 'Integrasi Garmin belum dikonfigurasi pada server (GARMIN_CLIENT_ID / GARMIN_CLIENT_SECRET).');
        }

        $state = Str::random(40);
        $verifier = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

        $request->session()->put('garmin_oauth_state', $state);
        $request->session()->put('garmin_oauth_verifier', $verifier);

        return redirect()->away($garmin->authorizationUrl($state, $verifier));
    }

    public function callback(Request $request, GarminService $garmin): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('garmin_oauth_state', '');
        $verifier = (string) $request->session()->pull('garmin_oauth_verifier', '');
        $receivedState = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');

        if ($request->filled('error')) {
            return redirect()->route('runner.integrations.index')
                ->with('error', 'Otorisasi Garmin dibatalkan atau ditolak oleh pengguna.');
        }

        if ($expectedState === '' || $verifier === '' || ! hash_equals($expectedState, $receivedState) || $code === '') {
            return redirect()->route('runner.integrations.index')
                ->with('error', 'Sesi OAuth Garmin tidak valid atau sudah kedaluwarsa. Silakan coba hubungkan kembali.');
        }

        try {
            $garmin->connect($request->user()->id, $code, $verifier);

            return redirect()->route('runner.integrations.index')
                ->with('success', 'Akun Garmin Connect berhasil terhubung dengan RuangLari.');
        } catch (Throwable $e) {
            return redirect()->route('runner.integrations.index')
                ->with('error', 'Gagal menghubungkan Garmin: '.$e->getMessage());
        }
    }

    public function disconnect(Request $request, GarminService $garmin): RedirectResponse
    {
        $link = GarminConnection::where('user_id', $request->user()->id)->first();
        if (! $link) {
            return redirect()->route('runner.integrations.index')
                ->with('info', 'Akun Garmin memang belum terhubung.');
        }

        try {
            $garmin->disconnect($link);

            return redirect()->route('runner.integrations.index')
                ->with('success', 'Koneksi Garmin Connect telah diputuskan.');
        } catch (Throwable $e) {
            return redirect()->route('runner.integrations.index')
                ->with('info', 'Koneksi lokal dihapus. Respons server Garmin: '.$e->getMessage());
        }
    }

    public function syncProgram(Request $request, GarminService $garmin): RedirectResponse
    {
        $user = $request->user();
        $link = GarminConnection::where('user_id', $user->id)->first();

        if (! $link) {
            return redirect()->route('runner.integrations.index')
                ->with('error', 'Hubungkan akun Garmin Connect terlebih dahulu sebelum mengirim program latihan.');
        }

        $enrollment = ProgramEnrollment::where('runner_id', $user->id)
            ->where('status', 'active')
            ->whereHas('program', fn ($q) => $q->where('is_active', true))
            ->with(['program', 'runner'])
            ->latest('start_date')
            ->first();

        if (! $enrollment) {
            return redirect()->route('runner.integrations.index')
                ->with('info', 'Belum ada program latihan aktif di kalender Anda untuk disinkronkan.');
        }

        $result = $garmin->syncEnrollment($link, $enrollment, 14);

        if ($result['requires_approval']) {
            return redirect()->route('runner.integrations.index')
                ->with('info', 'Akun Garmin sudah terhubung, tetapi izin Training API (WORKOUT_IMPORT / PARTNER_WRITE) belum diaktifkan di Garmin Connect Developer Portal. Sementara ini, gunakan tombol Export .ICS untuk memasukkan jadwal 14-90 hari ke kalender Anda.');
        }

        if ($result['synced'] > 0 && empty($result['errors'])) {
            return redirect()->route('runner.integrations.index')
                ->with('success', $result['synced'].' sesi latihan 14 hari ke depan berhasil dikirim ke Garmin Connect Calendar.');
        }

        if ($result['synced'] > 0) {
            return redirect()->route('runner.integrations.index')
                ->with('info', $result['synced'].' sesi terkirim, namun ada kendala pada sebagian sesi: '.implode(' | ', array_slice($result['errors'], 0, 2)));
        }

        return redirect()->route('runner.integrations.index')
            ->with('error', ! empty($result['errors'])
                ? implode(' | ', array_slice($result['errors'], 0, 2))
                : 'Tidak ada sesi lari terjadwal dalam 14 hari ke depan.');
    }

    public function syncSelfCoaching(Request $request, GarminService $garmin): RedirectResponse
    {
        $user = $request->user();
        $link = GarminConnection::where('user_id', $user->id)->first();

        if (! $link) {
            return redirect()->route('runner.integrations.index')
                ->with('error', 'Hubungkan akun Garmin Connect terlebih dahulu sebelum mengirim jadwal Self Coaching.');
        }

        $result = $garmin->syncSelfCoaching($link, $user, 14);

        if ($result['requires_approval']) {
            return redirect()->route('runner.integrations.index')
                ->with('info', 'Akun Garmin sudah terhubung, tetapi izin Training API (WORKOUT_IMPORT / PARTNER_WRITE) belum diaktifkan di Garmin Connect Developer Portal. Sementara ini, jadwal dan saran pagi Self Coaching tetap otomatis tampil di aplikasi jam RL Today.');
        }

        if ($result['synced'] > 0 && empty($result['errors'])) {
            return redirect()->route('runner.integrations.index')
                ->with('success', $result['synced'].' sesi Self Coaching 14 hari ke depan berhasil dikirim ke Garmin Connect Calendar.');
        }

        if ($result['synced'] > 0) {
            return redirect()->route('runner.integrations.index')
                ->with('info', $result['synced'].' sesi terkirim, namun ada kendala pada sebagian sesi: '.implode(' | ', array_slice($result['errors'], 0, 2)));
        }

        return redirect()->route('runner.integrations.index')
            ->with('error', ! empty($result['errors'])
                ? implode(' | ', array_slice($result['errors'], 0, 2))
                : 'Tidak ada sesi lari Self Coaching terjadwal dalam 14 hari ke depan.');
    }

    public function exportIcs(Request $request, GarminService $garmin): Response|RedirectResponse
    {
        $enrollment = ProgramEnrollment::where('runner_id', $request->user()->id)
            ->where('status', 'active')
            ->whereHas('program', fn ($q) => $q->where('is_active', true))
            ->with('program')
            ->latest('start_date')
            ->first();

        if (! $enrollment) {
            return redirect()->route('runner.integrations.index')
                ->with('info', 'Belum ada program latihan aktif untuk diekspor ke .ICS.');
        }

        $ics = $garmin->buildIcsExport($enrollment, null, 90);
        $slug = Str::slug((string) ($enrollment->program?->title ?? 'program-ruanglari')) ?: 'program-ruanglari';

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="ruanglari-'.$slug.'.ics"',
        ]);
    }

    public function issueWatchToken(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Keep strictly one active Connect IQ pairing token per user
        $user->tokens()->where('name', 'garmin-watch')->delete();

        $issued = $user->createToken('garmin-watch', ['garmin:watch']);
        $issued['accessToken']->forceFill(['expires_at' => now()->addDays(180)])->save();

        return redirect()->route('runner.integrations.index')
            ->with('garmin_watch_token', $issued['plainTextToken'])
            ->with('success', 'Token pairing jam Garmin (Connect IQ) berhasil dibuat. Salin dan tempel di pengaturan aplikasi RuangLari Today pada Garmin Connect Mobile.');
    }

    public function revokeWatchToken(Request $request): RedirectResponse
    {
        $deleted = $request->user()->tokens()->where('name', 'garmin-watch')->delete();

        return redirect()->route('runner.integrations.index')
            ->with('info', $deleted > 0
                ? 'Token pairing jam Garmin berhasil dicabut.'
                : 'Tidak ada token pairing jam Garmin yang aktif.');
    }
}
