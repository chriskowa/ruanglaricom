<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventSubmission;
use App\Models\EventSubmissionOtp;
use App\Models\Notification;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\RaceDistance;
use App\Helpers\WhatsApp;
use App\Mail\AdminEventSubmissionAlertMail;
use App\Services\SubmissionAutoModerationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Services\ImageUploadService;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class PublicRunningEventSubmissionController extends Controller
{
    public function requestOtp(Request $request)
    {
        $this->ensureNotBot($request);

        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'g-recaptcha-response' => [
                (env('RECAPTCHA_SECRET_KEY_v3') ?: env('RECAPTCHA_SECRET_KEY')) ? 'required' : 'nullable',
                function ($attribute, $value, $fail) use ($request) {
                    $secret = env('RECAPTCHA_SECRET_KEY_v3') ?: env('RECAPTCHA_SECRET_KEY');
                    if (! $secret) {
                        return;
                    }

                    if (! $value) {
                        $fail('Silakan verifikasi reCAPTCHA terlebih dahulu.');

                        return;
                    }

                    $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                        'secret' => $secret,
                        'response' => $value,
                        'remoteip' => $request->ip(),
                    ]);

                    $resJson = $response->json();
                    if (! ($resJson['success'] ?? false)) {
                        $fail('Verifikasi reCAPTCHA gagal. Silakan coba lagi.');

                        return;
                    }

                    if (isset($resJson['score']) && $resJson['score'] < 0.5) {
                        $fail('Keamanan mendeteksi aktivitas mencurigakan. Silakan coba lagi.');
                    }
                },
            ],
        ]);

        $email = Str::lower(trim((string) $validated['email']));

        $emailKey = 'event_submit:otp_email:'.hash('sha256', $email);
        if (RateLimiter::tooManyAttempts($emailKey, 3)) {
            return response()->json([
                'success' => false,
                'message' => 'Terlalu banyak permintaan OTP. Silakan coba lagi beberapa menit.',
            ], 429);
        }
        RateLimiter::hit($emailKey, 10 * 60);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otp = EventSubmissionOtp::create([
            'id' => (string) Str::uuid(),
            'email' => $email,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(10),
            'attempts' => 0,
            'max_attempts' => 5,
            'used_at' => null,
            'ip_hash' => $this->hashIp($request->ip()),
            'ua_hash' => $this->hashUa((string) $request->userAgent()),
        ]);

        try {
            Mail::raw('Kode OTP submit event lari kamu: '.$code.' (berlaku 10 menit). Jangan bagikan kode ini ke siapa pun.', function ($message) use ($email) {
                $message->to($email)->subject('OTP Submit Event Lari');
            });
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim OTP. Silakan coba lagi.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'otp_id' => $otp->id,
            'expires_in_seconds' => 10 * 60,
            'message' => 'OTP sudah dikirim ke email kamu.',
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureNotBot($request);

        $rawRegLink = $request->input('registration_link');
        $rawSocLink = $request->input('social_media_link') ?? $request->input('instagram_link');

        $request->merge([
            'registration_link' => $this->normalizeRegistrationUrl($rawRegLink),
            'social_media_link' => $this->normalizeInstagramUrl($rawSocLink),
        ]);

        $validated = $request->validate([
            'event_name' => 'required|string|max:255',
            'banner' => 'nullable|image|max:2048|mimes:jpeg,png,jpg,webp',
            'event_date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i',

            'location_name' => 'required|string|max:255',
            'location_address' => 'nullable|string|max:500',

            'city_id' => 'nullable|exists:cities,id',
            'city_text' => 'nullable|string|max:255',

            'race_type_id' => 'nullable|exists:race_types,id',
            'race_distance_ids' => 'nullable|array|max:10',
            'race_distance_ids.*' => 'integer|exists:race_distances,id',
            'custom_distances' => 'nullable|string|max:500',

            'registration_link' => 'nullable|url|max:255',
            'social_media_link' => 'nullable|url|max:255',

            'organizer_name' => 'nullable|string|max:255',
            'organizer_contact' => 'nullable|string|max:255',

            'contributor_name' => 'nullable|string|max:255',
            'contributor_email' => 'required|email|max:255',
            'contributor_phone' => 'nullable|string|max:30',

            'notes' => 'nullable|string|max:2000',

            'started_at' => 'required|integer|min:0',

            'g-recaptcha-response' => [
                (env('RECAPTCHA_SECRET_KEY_v3') ?: env('RECAPTCHA_SECRET_KEY')) ? 'required' : 'nullable',
                function ($attribute, $value, $fail) use ($request) {
                    $secret = env('RECAPTCHA_SECRET_KEY_v3') ?: env('RECAPTCHA_SECRET_KEY');
                    if (! $secret) {
                        return;
                    }

                    if (! $value) {
                        $fail('Silakan verifikasi reCAPTCHA terlebih dahulu.');

                        return;
                    }

                    $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                        'secret' => $secret,
                        'response' => $value,
                        'remoteip' => $request->ip(),
                    ]);

                    $resJson = $response->json();
                    if (! ($resJson['success'] ?? false)) {
                        $fail('Verifikasi reCAPTCHA gagal. Silakan coba lagi.');

                        return;
                    }

                    if (isset($resJson['score']) && $resJson['score'] < 0.5) {
                        $fail('Keamanan mendeteksi aktivitas mencurigakan. Silakan coba lagi.');
                    }
                },
            ],
        ]);

        $minSeconds = 3;
        $nowMs = (int) floor(microtime(true) * 1000);
        $elapsedSeconds = (int) floor(($nowMs - (int) $validated['started_at']) / 1000);
        if ($elapsedSeconds < $minSeconds) {
            return response()->json([
                'success' => false,
                'message' => 'Verifikasi keamanan gagal. Silakan coba lagi.',
            ], 422);
        }

        $email = Str::lower(trim((string) $validated['contributor_email']));
        $ipHash = $this->hashIp($request->ip());
        $uaHash = $this->hashUa((string) $request->userAgent());

        $fingerprint = hash('sha256', implode('|', [
            Str::lower(trim((string) $validated['event_name'])),
            (string) $validated['event_date'],
            (string) ($validated['city_id'] ?? ''),
            Str::lower(trim((string) $validated['location_name'])),
            Str::lower(trim((string) ($validated['registration_link'] ?? ''))),
            $email,
        ]));

        $recentDuplicate = EventSubmission::where('fingerprint', $fingerprint)
            ->where('created_at', '>=', now()->subDays(7))
            ->exists();

        if ($recentDuplicate) {
            return response()->json([
                'success' => true,
                'message' => 'Submit kamu sudah kami terima. Terima kasih!',
            ]);
        }

        $bannerPath = null;
        if ($request->hasFile('banner')) {
            try {
                /** @var ImageUploadService $imageService */
                $imageService = app(ImageUploadService::class);
                $bannerPath = $imageService->uploadSingle($request->file('banner'), 'event-submissions', 1000, 80);
            } catch (\Exception $e) {
                $bannerPath = null;
            }
        }

        $distanceIds = $validated['race_distance_ids'] ?? [];
        if (!empty($validated['custom_distances'])) {
            $customItems = explode(',', $validated['custom_distances']);
            foreach ($customItems as $item) {
                $itemClean = trim($item);
                if ($itemClean !== '') {
                    $distanceIds[] = $this->parseOrCreateDistance($itemClean);
                }
            }
        }
        $distanceIds = array_values(array_unique($distanceIds));

        $authUser = auth()->user();
        $rewardPoints = 0;

        /** @var SubmissionAutoModerationService $autoMod */
        $autoMod = app(SubmissionAutoModerationService::class);
        $modResult = $autoMod->evaluateEventSubmission([
            'event_name' => $validated['event_name'],
            'event_date' => $validated['event_date'],
            'location_name' => $validated['location_name'],
            'city_id' => $validated['city_id'] ?? null,
            'city_text' => $validated['city_text'] ?? null,
            'registration_link' => $validated['registration_link'] ?? null,
            'social_media_link' => $validated['social_media_link'] ?? null,
            'organizer_name' => $validated['organizer_name'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($modResult['auto_approve']) {
            $submission = DB::transaction(function () use ($validated, $bannerPath, $distanceIds, $authUser, $email, $fingerprint, $ipHash, $uaHash, $modResult, &$rewardPoints) {
                $submission = EventSubmission::create([
                    'status' => 'approved',
                    'user_id' => $authUser?->id,
                    'points_awarded' => 0,
                    'event_name' => $validated['event_name'],
                    'banner' => $bannerPath,
                    'event_date' => $validated['event_date'],
                    'start_time' => $validated['start_time'] ?? null,
                    'location_name' => $validated['location_name'],
                    'location_address' => $validated['location_address'] ?? null,
                    'city_id' => $validated['city_id'] ?? null,
                    'city_text' => $validated['city_text'] ?? null,
                    'race_type_id' => $validated['race_type_id'] ?? null,
                    'race_distance_ids' => count($distanceIds) > 0 ? $distanceIds : null,
                    'registration_link' => $validated['registration_link'] ?? null,
                    'social_media_link' => $validated['social_media_link'] ?? null,
                    'organizer_name' => $validated['organizer_name'] ?? null,
                    'organizer_contact' => $validated['organizer_contact'] ?? null,
                    'contributor_name' => $validated['contributor_name'] ?? $authUser?->name,
                    'contributor_email' => $email,
                    'contributor_phone' => $validated['contributor_phone'] ?? $authUser?->phone,
                    'notes' => $validated['notes'] ?? null,
                    'fingerprint' => $fingerprint,
                    'ip_hash' => $ipHash,
                    'ua_hash' => $uaHash,
                    'reviewed_at' => now(),
                    'review_note' => '[Auto-Approved] '.$modResult['reason'],
                ]);

                $startAt = Carbon::parse($submission->event_date);
                if (! empty($submission->start_time)) {
                    $startAt->setTimeFromTimeString((string) $submission->start_time);
                }

                $baseSlug = Str::slug($submission->event_name) ?: 'event-lari';
                $slug = $baseSlug;
                $i = 2;
                while (Event::where('slug', $slug)->exists()) {
                    $slug = $baseSlug.'-'.$i++;
                }

                $event = Event::create([
                    'user_id' => $authUser?->id ?? User::where('role', 'admin')->value('id') ?? 1,
                    'name' => $submission->event_name,
                    'slug' => $slug,
                    'short_description' => $submission->notes,
                    'full_description' => $submission->notes,
                    'start_at' => $startAt,
                    'city_id' => $submission->city_id,
                    'location_name' => $submission->location_name,
                    'location_address' => $submission->location_address,
                    'race_type_id' => $submission->race_type_id,
                    'hero_image_url' => $submission->banner,
                    'external_registration_link' => $submission->registration_link,
                    'social_media_link' => $submission->social_media_link,
                    'organizer_name' => $submission->organizer_name,
                    'organizer_contact' => $submission->organizer_contact,
                    'contributor_contact' => $submission->contributor_email,
                    'event_kind' => 'directory',
                    'status' => 'published',
                    'is_active' => true,
                ]);

                if ($distanceIds) {
                    $event->raceDistances()->sync($distanceIds);
                }

                $submitter = $authUser ?: User::where('email', $email)->first();
                if ($submitter) {
                    $todayRewardCount = UserAchievement::where('user_id', $submitter->id)
                        ->where('activity_type', 'submit_event')
                        ->whereDate('created_at', now()->toDateString())
                        ->count();

                    $pointCfg = \App\Models\PointRedemption::config();
                    if ($pointCfg['submit_event'] > 0 && \App\Models\PointRedemption::withinDailyLimit($pointCfg['submit_event_daily_limit'], $todayRewardCount)) {
                        $rewardPoints = $pointCfg['submit_event'];
                        $submitter->addPoints($rewardPoints);
                        UserAchievement::create([
                            'user_id' => $submitter->id,
                            'activity_type' => 'submit_event',
                            'points' => $rewardPoints,
                            'reference_id' => (string) $submission->id,
                        ]);
                        $submission->update(['user_id' => $submitter->id, 'points_awarded' => $rewardPoints]);
                    }

                    Notification::create([
                        'user_id' => $submitter->id,
                        'type' => 'event_submission',
                        'title' => 'Event Disetujui Otomatis!',
                        'message' => $rewardPoints > 0
                            ? 'Event "'.$submission->event_name.'" lolos verifikasi otomatis dan langsung tayang di Jadwal Lari. Kamu memperoleh +'.$rewardPoints.' poin runner.'
                            : 'Event "'.$submission->event_name.'" lolos verifikasi otomatis dan langsung tayang di Jadwal Lari.',
                        'reference_type' => EventSubmission::class,
                        'reference_id' => $submission->id,
                        'is_read' => false,
                    ]);
                }

                return $submission;
            });

            $successMsg = $rewardPoints > 0
                ? 'Submit berhasil & langsung tayang di Jadwal Lari! Kamu mendapatkan +'.$rewardPoints.' poin runner.'
                : 'Submit berhasil! Event lolos verifikasi otomatis dan langsung tayang di Jadwal Lari.';

            return response()->json([
                'success' => true,
                'auto_approved' => true,
                'message' => $successMsg,
                'points_earned' => $rewardPoints,
                'pending_points' => 0,
                'total_points' => $authUser ? (int) $authUser->fresh()->run_points : null,
            ]);
        }

        $submission = EventSubmission::create([
            'status' => 'pending',
            'user_id' => $authUser?->id,
            'points_awarded' => 0,
            'event_name' => $validated['event_name'],
            'banner' => $bannerPath,
            'event_date' => $validated['event_date'],
            'start_time' => $validated['start_time'] ?? null,
            'location_name' => $validated['location_name'],
            'location_address' => $validated['location_address'] ?? null,
            'city_id' => $validated['city_id'] ?? null,
            'city_text' => $validated['city_text'] ?? null,
            'race_type_id' => $validated['race_type_id'] ?? null,
            'race_distance_ids' => count($distanceIds) > 0 ? $distanceIds : null,
            'registration_link' => $validated['registration_link'] ?? null,
            'social_media_link' => $validated['social_media_link'] ?? null,
            'organizer_name' => $validated['organizer_name'] ?? null,
            'organizer_contact' => $validated['organizer_contact'] ?? null,
            'contributor_name' => $validated['contributor_name'] ?? $authUser?->name,
            'contributor_email' => $email,
            'contributor_phone' => $validated['contributor_phone'] ?? $authUser?->phone,
            'notes' => $validated['notes'] ?? null,
            'fingerprint' => $fingerprint,
            'ip_hash' => $ipHash,
            'ua_hash' => $uaHash,
            'review_note' => '[Auto-Check] '.$modResult['reason'],
        ]);

        $admins = User::query()->where('role', 'admin')->get();
        $adminIds = $admins->pluck('id')->all();
        if ($adminIds) {
            $title = 'Submit Event Lari Baru (Perlu Cek)';
            $message = $submission->event_name.' • '.optional($submission->event_date)->format('d M Y').' • '.$modResult['reason'];
            $now = now();
            $rows = [];
            foreach ($adminIds as $adminId) {
                $rows[] = [
                    'user_id' => $adminId,
                    'type' => 'system',
                    'title' => $title,
                    'message' => $message,
                    'reference_type' => 'EventSubmission',
                    'reference_id' => $submission->id,
                    'is_read' => false,
                    'read_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            Notification::insert($rows);

            // Send WhatsApp & Mail Alert to each admin
            foreach ($admins as $admin) {
                if ($admin->email) {
                    try {
                        Mail::to($admin->email)->send(new AdminEventSubmissionAlertMail($submission));
                    } catch (\Exception $e) {
                        \Log::error('Failed to send event submission email to admin: ' . $e->getMessage());
                    }
                }

                if ($admin->phone) {
                    try {
                        $waMsg = "*[RuangLari] Pengajuan Event Baru*\n\n"
                            . "Halo Admin, ada pengajuan event lari baru yang membutuhkan review Anda:\n\n"
                            . "• Nama Event: *" . $submission->event_name . "*\n"
                            . "• Tanggal: " . ($submission->event_date ? $submission->event_date->format('d M Y') : '-') . "\n"
                            . "• Lokasi: " . $submission->location_name . "\n"
                            . "• Kota: " . ($submission->city_text ?: (optional($submission->city)->name ?: '-')) . "\n"
                            . "• Kontributor: " . $submission->contributor_name . " (" . $submission->contributor_email . ")\n\n"
                            . "Mohon lakukan review detail di dashboard admin:\n"
                            . route('admin.event-submissions.show', $submission);

                        WhatsApp::send($admin->phone, $waMsg);
                    } catch (\Exception $e) {
                        \Log::error('Failed to send event submission WhatsApp to admin: ' . $e->getMessage());
                    }
                }
            }
        }

        $successMsg = $authUser
            ? 'Submit berhasil! Event sedang ditinjau admin. Kamu akan memperoleh +100 poin runner (senilai Rp 1.000) setelah event disetujui.'
            : 'Submit kamu berhasil. Tim kami akan review sebelum tampil di jadwal lari.';

        return response()->json([
            'success' => true,
            'message' => $successMsg,
            'points_earned' => $rewardPoints,
            'pending_points' => $authUser ? 100 : 0,
            'total_points' => $authUser ? (int) $authUser->fresh()->run_points : null,
        ]);
    }

    private function ensureNotBot(Request $request): void
    {
        if ($request->filled('website')) {
            abort(422);
        }
    }

    private function hashIp(?string $ip): ?string
    {
        if (! $ip) {
            return null;
        }

        return hash('sha256', $ip.'|'.(string) config('app.key'));
    }

    private function hashUa(string $ua): ?string
    {
        $ua = trim($ua);
        if ($ua === '') {
            return null;
        }

        return hash('sha256', $ua.'|'.(string) config('app.key'));
    }

    private function parseOrCreateDistance(string $rawName): int
    {
        $name = trim($rawName);
        $slug = Str::slug($name);

        $existing = RaceDistance::where('slug', $slug)
            ->orWhere('name', 'like', $name)
            ->first();

        if ($existing) {
            return $existing->id;
        }

        $meters = 0;
        $cleanName = strtolower($name);
        if (preg_match('/^(\d+(?:\.\d+)?)\s*(?:k|km|kilometer|kilometers)$/', $cleanName, $matches)) {
            $meters = (int) (floatval($matches[1]) * 1000);
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*(?:m|meter|meters)$/', $cleanName, $matches)) {
            $meters = (int) floatval($matches[1]);
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*(?:mil|mile|miles)$/', $cleanName, $matches)) {
            $meters = (int) (floatval($matches[1]) * 1609.34);
        } elseif ($cleanName === 'half marathon' || $cleanName === 'half-marathon' || $cleanName === '21k' || $cleanName === '21.1k') {
            $meters = 21097;
        } elseif ($cleanName === 'marathon' || $cleanName === 'full marathon' || $cleanName === 'full-marathon' || $cleanName === '42k' || $cleanName === '42.2k') {
            $meters = 42195;
        }

        $newDistance = RaceDistance::create([
            'name' => $name,
            'slug' => $slug,
            'distance_meter' => $meters,
        ]);

        return $newDistance->id;
    }

    private function normalizeRegistrationUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (preg_match('~^https?:?/{0,2}(.+)~i', $url, $matches)) {
            $url = $matches[1];
        }
        return 'https://' . ltrim($url, '/');
    }

    private function normalizeInstagramUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (str_starts_with($url, '@')) {
            return 'https://instagram.com/' . ltrim($url, '@');
        }
        if (preg_match('~^(?:https?:?/{0,2})?(?:www\.)?instagram\.com/(.+)$~i', $url, $matches)) {
            return 'https://instagram.com/' . ltrim($matches[1], '/');
        }
        if (!preg_match('~^https?://~i', $url)) {
            if (str_contains($url, '.') || str_contains($url, '/')) {
                return 'https://' . $url;
            }
            return 'https://instagram.com/' . $url;
        }
        return $url;
    }
}
