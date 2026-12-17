<?php

namespace App\Http\Controllers;

use App\Enums\PacerStatus;
use App\Models\City;
use App\Models\Pacer;
use App\Models\PacerRate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PacerProfileController extends Controller
{
    public function edit()
    {
        $user = Auth::user();
        $pacer = Pacer::where('user_id', $user->id)->first();
        $cities = City::with('province')->orderBy('name')->get();

        $paceMin = old('pace_min', $pacer?->pace_min);
        $paceMax = old('pace_max', $pacer?->pace_max);
        if ((! $paceMin || ! $paceMax) && $pacer?->pace) {
            $parsed = Pacer::parsePaceRange($pacer->pace);
            $paceMin = $paceMin ?: $parsed['min'];
            $paceMax = $paceMax ?: $parsed['max'];
        }

        $ratesCount = $pacer ? $pacer->activeRates()->count() : 0;
        $addonsCount = $pacer ? $pacer->addons()->where('is_active', true)->count() : 0;

        return view('pacer.edit-profile', compact('user', 'pacer', 'cities', 'paceMin', 'paceMax', 'ratesCount', 'addonsCount'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        $existingPacer = Pacer::where('user_id', $user->id)->first();

        $rules = [
            'nickname' => ['nullable', 'string', 'max:100'],
            'category' => ['required', 'string', 'max:50'],
            'pace_min' => ['required', 'string', 'max:12'],
            'pace_max' => ['required', 'string', 'max:12'],
            'whatsapp' => ['required', 'string', 'max:20'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'total_races' => ['nullable', 'integer', 'min:0', 'max:500'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'tags' => ['nullable', 'string', 'max:255'],
            'race_portfolio' => ['nullable', 'string', 'max:1000'],
            'pb5k' => ['nullable', 'string', 'max:20'],
            'pb10k' => ['nullable', 'string', 'max:20'],
            'pbhm' => ['nullable', 'string', 'max:20'],
            'pbfm' => ['nullable', 'string', 'max:20'],
            'strava_url' => ['nullable', 'url', 'max:255'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'tiktok_url' => ['nullable', 'url', 'max:255'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if (! $existingPacer) {
            $rules['agree_drink_support'] = ['accepted'];
            $rules['agree_pace_commitment'] = ['accepted'];
            $rules['agree_platform_only'] = ['accepted'];
            $rules['initial_price'] = ['nullable', 'integer', 'min:'.PacerRate::MIN_PRICE, 'max:'.PacerRate::MAX_PRICE];
            $rules['initial_rate_label'] = ['nullable', 'string', 'max:80'];
        }

        $data = $request->validate($rules, [
            'pace_min.required' => 'Pace tercepat yang sanggup wajib diisi.',
            'pace_max.required' => 'Pace paling santai yang sanggup wajib diisi.',
            'whatsapp.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'agree_drink_support.accepted' => 'Kamu wajib menyetujui ketentuan support drink untuk runner.',
            'agree_pace_commitment.accepted' => 'Kamu wajib menyetujui komitmen mengatur pace sesuai permintaan runner.',
            'agree_platform_only.accepted' => 'Kamu wajib menyetujui ketentuan transaksi hanya melalui RuangLari.',
            'initial_price.min' => 'Tarif awal minimal Rp '.number_format(PacerRate::MIN_PRICE, 0, ',', '.').'.',
        ]);

        $minSec = Pacer::parsePaceToSeconds($data['pace_min']);
        $maxSec = Pacer::parsePaceToSeconds($data['pace_max']);
        if ($minSec === null || $maxSec === null) {
            throw ValidationException::withMessages([
                'pace_min' => 'Format range pace harus mm:ss antara 2:00 sampai 15:00 (contoh: 4:30 dan 6:00).',
            ]);
        }

        if ($minSec > $maxSec) {
            [$minSec, $maxSec] = [$maxSec, $minSec];
        }

        $paceMinFormatted = Pacer::formatSecondsToPace($minSec);
        $paceMaxFormatted = Pacer::formatSecondsToPace($maxSec);
        $formattedPace = $paceMinFormatted === $paceMaxFormatted
            ? $paceMinFormatted
            : $paceMinFormatted.' - '.$paceMaxFormatted;

        $whatsapp = preg_replace('/[^0-9]/', '', $data['whatsapp']);
        if (str_starts_with($whatsapp, '0')) {
            $whatsapp = '62'.substr($whatsapp, 1);
        } elseif ($whatsapp !== '' && ! str_starts_with($whatsapp, '62')) {
            $whatsapp = '62'.$whatsapp;
        }

        $imageUrl = $existingPacer?->image_url;
        if ($request->hasFile('image')) {
            $uploadedPath = $this->convertImageToWebp($request->file('image')->getRealPath());
            if ($uploadedPath) {
                $imageUrl = $uploadedPath;
            }
        }

        $tags = ! empty($data['tags'])
            ? array_values(array_filter(array_map('trim', preg_split('/[,;]+/', $data['tags']))))
            : [];

        $racePortfolio = ! empty($data['race_portfolio'])
            ? array_values(array_filter(array_map('trim', preg_split('/[,\r\n;]+/', $data['race_portfolio']))))
            : [];

        $isNew = ! $existingPacer;

        DB::transaction(function () use (
            $user,
            $existingPacer,
            $data,
            $whatsapp,
            $imageUrl,
            $paceMinFormatted,
            $paceMaxFormatted,
            $minSec,
            $maxSec,
            $formattedPace,
            $tags,
            $racePortfolio
        ) {
            $user->fill([
                'city_id' => $data['city_id'] ?? $user->city_id,
                'pb_5k' => $data['pb5k'] ?? $user->pb_5k,
                'pb_10k' => $data['pb10k'] ?? $user->pb_10k,
                'pb_hm' => $data['pbhm'] ?? $user->pb_hm,
                'pb_fm' => $data['pbfm'] ?? $user->pb_fm,
                'strava_url' => $data['strava_url'] ?? null,
                'instagram_url' => $data['instagram_url'] ?? null,
                'facebook_url' => $data['facebook_url'] ?? null,
                'tiktok_url' => $data['tiktok_url'] ?? null,
                'is_pacer' => true,
            ]);

            if ($imageUrl && empty($user->avatar)) {
                $user->avatar = $imageUrl;
            }
            $user->save();

            $stats = [
                'pb5k' => $user->pb_5k,
                'pb10k' => $user->pb_10k,
                'pbhm' => $user->pb_hm,
                'pbfm' => $user->pb_fm,
            ];

            if ($existingPacer) {
                $existingPacer->update([
                    'nickname' => $data['nickname'] ?? null,
                    'category' => $data['category'],
                    'pace' => $formattedPace,
                    'pace_min' => $paceMinFormatted,
                    'pace_max' => $paceMaxFormatted,
                    'pace_min_sec' => $minSec,
                    'pace_max_sec' => $maxSec,
                    'whatsapp' => $whatsapp,
                    'image_url' => $imageUrl,
                    'total_races' => (int) ($data['total_races'] ?? 0),
                    'bio' => $data['bio'] ?? null,
                    'stats' => $stats,
                    'tags' => $tags,
                    'race_portfolio' => $racePortfolio,
                ]);
            } else {
                $slugBase = $user->name.'-'.($data['nickname'] ?? 'pacer');
                $slug = Str::slug($slugBase);
                $i = 1;
                while (Pacer::where('seo_slug', $slug)->exists()) {
                    $slug = Str::slug($slugBase.'-'.$i);
                    $i++;
                }

                $now = now();
                $pacer = Pacer::create([
                    'user_id' => $user->id,
                    'seo_slug' => $slug,
                    'nickname' => $data['nickname'] ?? null,
                    'category' => $data['category'],
                    'pace' => $formattedPace,
                    'pace_min' => $paceMinFormatted,
                    'pace_max' => $paceMaxFormatted,
                    'pace_min_sec' => $minSec,
                    'pace_max_sec' => $maxSec,
                    'image_url' => $imageUrl ?: $user->avatar,
                    'whatsapp' => $whatsapp,
                    'verified' => false,
                    'status' => PacerStatus::PENDING_REVIEW->value,
                    'drink_support_agreed_at' => $now,
                    'terms_agreed_at' => $now,
                    'total_races' => (int) ($data['total_races'] ?? 0),
                    'bio' => $data['bio'] ?? null,
                    'stats' => $stats,
                    'tags' => $tags,
                    'race_portfolio' => $racePortfolio,
                ]);

                if (! empty($data['initial_price'])) {
                    $distCode = match ($data['category']) {
                        '5K' => '5k',
                        'HM (21K)' => 'hm',
                        'FM (42K)' => 'fm',
                        default => '10k',
                    };
                    $pacer->rates()->create([
                        'label' => trim((string) ($data['initial_rate_label'] ?: 'Pacing '.$data['category'])),
                        'pricing_type' => 'distance',
                        'distance_code' => $distCode,
                        'price' => (int) $data['initial_price'],
                        'is_active' => true,
                        'sort_order' => 0,
                    ]);
                }
            }
        });

        $msg = $isNew
            ? 'Profil Pacer berhasil diaktifkan dan masuk antrean verifikasi admin.'
            : 'Profil Pacer berhasil diperbarui.';

        return redirect()->route('pacer.profile.edit')->with('success', $msg);
    }

    private function convertImageToWebp(string $realPath): ?string
    {
        $imgInfo = @getimagesize($realPath);
        if (! $imgInfo) {
            return null;
        }

        $dstPath = storage_path('app/public/pacers/'.uniqid('pacer_').'.webp');
        if (! is_dir(dirname($dstPath))) {
            mkdir(dirname($dstPath), 0775, true);
        }

        $src = match ($imgInfo['mime']) {
            'image/jpeg' => @imagecreatefromjpeg($realPath),
            'image/png' => @imagecreatefrompng($realPath),
            'image/webp' => @imagecreatefromwebp($realPath),
            default => null,
        };

        if (! $src) {
            return null;
        }

        imagepalettetotruecolor($src);
        imagealphablending($src, true);
        imagesavealpha($src, true);
        imagewebp($src, $dstPath, 78);
        imagedestroy($src);

        return '/pacers/'.basename($dstPath);
    }
}
