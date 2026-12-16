<?php

namespace App\Http\Controllers;

use App\Enums\PacerStatus;
use App\Helpers\WhatsApp;
use App\Models\City;
use App\Models\Pacer;
use App\Models\PacerRate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PacerRegistrationController extends Controller
{
    public function create()
    {
        $cities = City::with('province')->orderBy('name')->get();

        return view('pacer.register', compact('cities'));
    }

    public function status(Request $request)
    {
        $email = trim((string) $request->query('email', ''));
        $pacer = null;
        $searched = $email !== '';

        if ($searched) {
            $pacer = Pacer::with('user')
                ->whereHas('user', fn ($q) => $q->where('email', $email))
                ->first();
        }

        return view('pacer.register-status', compact('email', 'pacer', 'searched'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'nickname' => ['nullable', 'string', 'max:100'],
            'category' => ['required', 'string', 'max:50'],
            'pace_min' => ['required_without:pace', 'nullable', 'string', 'max:12'],
            'pace_max' => ['required_without:pace', 'nullable', 'string', 'max:12'],
            'pace' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'tags' => ['nullable', 'string', 'max:255'],
            'race_portfolio' => ['nullable', 'string', 'max:1000'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'tiktok_url' => ['nullable', 'url', 'max:255'],
            'strava_url' => ['nullable', 'url', 'max:255'],
            'gender' => ['nullable', 'in:male,female,other'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'pb5k' => ['nullable', 'string', 'max:20'],
            'pb10k' => ['nullable', 'string', 'max:20'],
            'pbhm' => ['nullable', 'string', 'max:20'],
            'pbfm' => ['nullable', 'string', 'max:20'],
            'total_races' => ['nullable', 'integer', 'min:0', 'max:500'],
            // Step 3: Initial rate & mandatory policy agreements (§3.3)
            'initial_rate_label' => ['nullable', 'string', 'max:80'],
            'initial_pricing_type' => ['nullable', 'in:distance,hourly,race_package'],
            'initial_distance_code' => ['nullable', 'in:5k,10k,hm,fm,custom'],
            'initial_price' => ['nullable', 'integer', 'min:'.PacerRate::MIN_PRICE, 'max:'.PacerRate::MAX_PRICE],
            'agree_drink_support' => ['accepted'],
            'agree_pace_commitment' => ['accepted'],
            'agree_platform_only' => ['accepted'],
        ], [
            'agree_drink_support.accepted' => 'Kamu wajib menyetujui ketentuan support drink untuk runner.',
            'agree_pace_commitment.accepted' => 'Kamu wajib menyetujui komitmen mengatur pace sesuai permintaan runner.',
            'agree_platform_only.accepted' => 'Kamu wajib menyetujui ketentuan transaksi hanya melalui RuangLari.',
            'pace_min.required_without' => 'Pace tercepat yang sanggup wajib diisi.',
            'pace_max.required_without' => 'Pace paling santai yang sanggup wajib diisi.',
            'initial_price.min' => 'Tarif awal minimal Rp '.number_format(PacerRate::MIN_PRICE, 0, ',', '.').'.',
            'initial_price.max' => 'Tarif awal maksimal Rp '.number_format(PacerRate::MAX_PRICE, 0, ',', '.').'.',
        ]);

        if (! empty($data['pace_min']) || ! empty($data['pace_max'])) {
            $minSec = Pacer::parsePaceToSeconds($data['pace_min'] ?? null);
            $maxSec = Pacer::parsePaceToSeconds($data['pace_max'] ?? null);
            if ($minSec === null || $maxSec === null) {
                throw ValidationException::withMessages([
                    'pace_min' => 'Format range pace harus mm:ss antara 2:00 sampai 15:00 (contoh: 4:30 dan 6:00).',
                ]);
            }
            if ($minSec > $maxSec) {
                [$minSec, $maxSec] = [$maxSec, $minSec];
            }
            $paceRange = [
                'min' => Pacer::formatSecondsToPace($minSec),
                'max' => Pacer::formatSecondsToPace($maxSec),
                'min_sec' => $minSec,
                'max_sec' => $maxSec,
            ];
        } else {
            $paceRange = Pacer::parsePaceRange($data['pace'] ?? null);
            if ($paceRange['min_sec'] === null || $paceRange['max_sec'] === null) {
                throw ValidationException::withMessages([
                    'pace_min' => 'Format range pace harus mm:ss (contoh: 4:30 - 6:00).',
                ]);
            }
        }

        $formattedPace = $paceRange['min'] === $paceRange['max']
            ? $paceRange['min']
            : $paceRange['min'].' - '.$paceRange['max'];

        // Format Phone Number to start with 62
        $phone = preg_replace('/[^0-9]/', '', $data['phone']);
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        } elseif (! str_starts_with($phone, '62')) {
            $phone = '62'.$phone;
        }
        $data['phone'] = $phone;

        $whatsapp = $phone;
        if (! empty($data['whatsapp'])) {
            $waClean = preg_replace('/[^0-9]/', '', $data['whatsapp']);
            if (str_starts_with($waClean, '0')) {
                $waClean = '62'.substr($waClean, 1);
            } elseif ($waClean !== '' && ! str_starts_with($waClean, '62')) {
                $waClean = '62'.$waClean;
            }
            if ($waClean !== '') {
                $whatsapp = $waClean;
            }
        }

        // Handle image upload and convert to webp
        $imageUrl = null;
        if (isset($data['image'])) {
            $path = $request->file('image')->getRealPath();
            $imgInfo = @getimagesize($path);
            if ($imgInfo) {
                $dstPath = storage_path('app/public/pacers/'.uniqid('pacer_').'.webp');
                if (! is_dir(dirname($dstPath))) {
                    mkdir(dirname($dstPath), 0775, true);
                }
                $src = match ($imgInfo['mime']) {
                    'image/jpeg' => @imagecreatefromjpeg($path),
                    'image/png' => @imagecreatefrompng($path),
                    'image/webp' => @imagecreatefromwebp($path),
                    default => null,
                };
                if ($src) {
                    imagepalettetotruecolor($src);
                    imagealphablending($src, true);
                    imagesavealpha($src, true);
                    imagewebp($src, $dstPath, 75);
                    imagedestroy($src);
                    $imageUrl = '/pacers/'.basename($dstPath);
                }
            }
        }

        // Generate unique slug/username
        $slugBase = $data['name'].'-'.($data['nickname'] ?? 'pacer');
        $slug = Str::slug($slugBase);
        $i = 1;
        while (Pacer::where('seo_slug', $slug)->exists() || User::where('username', $slug)->exists()) {
            $slug = Str::slug($slugBase.'-'.$i);
            $i++;
        }

        $now = now();

        [$user, $pacer] = DB::transaction(function () use ($data, $whatsapp, $imageUrl, $slug, $now, $paceRange, $formattedPace) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'role' => 'runner',
                'gender' => $data['gender'] ?? null,
                'city_id' => $data['city_id'] ?? null,
                'instagram_url' => $data['instagram_url'] ?? null,
                'facebook_url' => $data['facebook_url'] ?? null,
                'tiktok_url' => $data['tiktok_url'] ?? null,
                'strava_url' => $data['strava_url'] ?? null,
                'avatar' => $imageUrl,
                'username' => $slug,
                'pb_5k' => $data['pb5k'] ?? null,
                'pb_10k' => $data['pb10k'] ?? null,
                'pb_hm' => $data['pbhm'] ?? null,
                'pb_fm' => $data['pbfm'] ?? null,
                'is_pacer' => true,
                'is_active' => false,
            ]);

            $pacer = Pacer::create([
                'user_id' => $user->id,
                'seo_slug' => $slug,
                'nickname' => $data['nickname'] ?? null,
                'category' => $data['category'],
                'pace' => $formattedPace,
                'pace_min' => $paceRange['min'],
                'pace_max' => $paceRange['max'],
                'pace_min_sec' => $paceRange['min_sec'],
                'pace_max_sec' => $paceRange['max_sec'],
                'image_url' => $imageUrl,
                'whatsapp' => $whatsapp,
                'verified' => false,
                'status' => PacerStatus::PENDING_REVIEW->value,
                'drink_support_agreed_at' => $now,
                'terms_agreed_at' => $now,
                'total_races' => $data['total_races'] ?? 0,
                'bio' => $data['bio'] ?? null,
                'stats' => [
                    'pb5k' => $data['pb5k'] ?? null,
                    'pb10k' => $data['pb10k'] ?? null,
                    'pbhm' => $data['pbhm'] ?? null,
                    'pbfm' => $data['pbfm'] ?? null,
                ],
                'tags' => isset($data['tags']) ? array_values(array_filter(array_map('trim', explode(',', $data['tags'])))) : [],
                'race_portfolio' => isset($data['race_portfolio']) ? array_values(array_filter(array_map('trim', explode(',', $data['race_portfolio'])))) : [],
            ]);

            if (! empty($data['initial_price'])) {
                $pricingType = $data['initial_pricing_type'] ?? 'distance';
                $distCode = $data['initial_distance_code'] ?? match ($data['category']) {
                    '5K' => '5k',
                    'HM (21K)' => 'hm',
                    'FM (42K)' => 'fm',
                    default => '10k',
                };

                $pacer->rates()->create([
                    'label' => trim((string) ($data['initial_rate_label'] ?: 'Pacing '.$data['category'])),
                    'pricing_type' => $pricingType,
                    'distance_code' => $pricingType === 'distance' ? $distCode : null,
                    'duration_minutes' => $pricingType === 'hourly' ? 60 : null,
                    'price' => (int) $data['initial_price'],
                    'is_active' => true,
                    'sort_order' => 0,
                ]);
            }

            return [$user, $pacer];
        });

        // Notify applicant via Email & WhatsApp that application is pending admin review (§7 Fase 2.11)
        try {
            Mail::raw(
                "Halo {$user->name},\n\nPendaftaran kamu sebagai Pacer RuangLari telah diterima dan sedang menunggu verifikasi admin.\nCek status pendaftaran kapan saja di: ".route('pacer.register.status', ['email' => $user->email])."\n\nTerima kasih,\nTim RuangLari",
                fn ($m) => $m->to($user->email)->subject('Pendaftaran Pacer RuangLari Diterima')
            );
        } catch (\Throwable $e) {
            Log::warning('Pacer register mail failed: '.$e->getMessage());
        }

        try {
            WhatsApp::send(
                $whatsapp,
                "*Pendaftaran Pacer Diterima*\nHalo {$user->name}, pengajuan Pacer RuangLari kamu sudah masuk antrean verifikasi admin. Cek statusnya di: ".route('pacer.register.status', ['email' => $user->email])
            );
        } catch (\Throwable $e) {
            Log::warning('Pacer register WA failed: '.$e->getMessage());
        }

        if (! env('LOGIN_OTP_ENABLED', true)) {
            $redirectUrl = route('pacer.register.status', ['email' => $user->email]);
            $doneMsg = 'Pendaftaran pacer berhasil dikirim dan sedang menunggu verifikasi admin.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $doneMsg,
                    'redirect_url' => $redirectUrl,
                ]);
            }

            return redirect()->to($redirectUrl)->with('success', $doneMsg);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        \App\Models\OtpToken::create([
            'user_id' => $user->id,
            'code' => $code,
            'expires_at' => now()->addMinutes(10),
            'used' => false,
        ]);

        $otpChannel = env('OTP_CHANNEL', 'whatsapp');
        $successMsg = 'Pendaftaran diterima. Kami mengirim kode OTP ke WhatsApp Anda.';

        if ($otpChannel === 'email') {
            try {
                Mail::raw('Kode OTP Pacer RuangLari Anda: '.$code.' (berlaku 10 menit)', function ($message) use ($user) {
                    $message->to($user->email)->subject('Kode OTP Pacer RuangLari');
                });
                $successMsg = 'Pendaftaran diterima. Kami mengirim kode OTP ke Email Anda.';
            } catch (\Throwable $e) {
                Log::error('Email OTP failed: '.$e->getMessage());
            }
        } else {
            try {
                WhatsApp::send($data['phone'], 'Kode OTP Pacer RuangLari Anda: '.$code.' (berlaku 10 menit)', 'otp');
            } catch (\Throwable $e) {
                Log::error('WA OTP failed: '.$e->getMessage());
            }
        }

        $otpRedirectUrl = route('pacer.otp', ['user' => $user->id]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'redirect_url' => $otpRedirectUrl,
            ]);
        }

        return redirect()->to($otpRedirectUrl)->with('success', $successMsg);
    }
}
