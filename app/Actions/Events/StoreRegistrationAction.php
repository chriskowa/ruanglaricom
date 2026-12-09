<?php

namespace App\Actions\Events;

use App\Models\Coupon;
use App\Models\Event;
use App\Models\Participant;
use App\Models\RaceCategory;
use App\Models\Transaction;
use App\Models\User;
use App\Services\EventCacheService;
use App\Services\MidtransService;
use App\Services\MootaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StoreRegistrationAction
{
    protected $cacheService;

    protected $midtransService;

    protected $mootaService;

    public function __construct(EventCacheService $cacheService, MidtransService $midtransService, MootaService $mootaService)
    {
        $this->cacheService = $cacheService;
        $this->midtransService = $midtransService;
        $this->mootaService = $mootaService;
    }

    public function execute(Request $request, Event $event): Transaction
    {
        // Sanitize inputs
        if ($request->has('pic_email')) {
            $request->merge(['pic_email' => trim((string) $request->pic_email)]);
        }
        if ($request->has('pic_phone')) {
            $request->merge(['pic_phone' => preg_replace('/[^0-9]/', '', (string) $request->pic_phone)]);
        }
        if ($request->has('coupon_code')) {
            $couponCode = trim((string) $request->coupon_code);
            if ($couponCode === '') {
                $couponCode = null;
            }
            $request->merge(['coupon_code' => $couponCode]);
        }
        if ($request->has('participants')) {
            $participants = $request->participants;
            foreach ($participants as &$p) {
                if (isset($p['email'])) {
                    $p['email'] = trim((string) $p['email']);
                }
                if (array_key_exists('id_card', $p)) {
                    $p['id_card'] = trim((string) $p['id_card']);
                    if ($p['id_card'] === '') {
                        $p['id_card'] = null;
                    }
                }
                if (isset($p['phone'])) {
                    $p['phone'] = preg_replace('/[^0-9]/', '', (string) $p['phone']);
                }
                if (isset($p['emergency_contact_number'])) {
                    $cleanedEmergency = preg_replace('/[^0-9]/', '', (string) $p['emergency_contact_number']);
                    $p['emergency_contact_number'] = $cleanedEmergency !== '' ? $cleanedEmergency : null;
                }
                if (isset($p['bib_name'])) {
                    $p['bib_name'] = trim((string) $p['bib_name']);
                    if ($p['bib_name'] === '') {
                        $p['bib_name'] = null;
                    }
                }
                if (isset($p['emergency_contact_relation'])) {
                    $p['emergency_contact_relation'] = trim((string) $p['emergency_contact_relation']);
                    if ($p['emergency_contact_relation'] === '') {
                        $p['emergency_contact_relation'] = null;
                    }
                }
                if (isset($p['medical_history'])) {
                    $p['medical_history'] = trim((string) $p['medical_history']);
                    if ($p['medical_history'] === '') {
                        $p['medical_history'] = null;
                    }
                }
                if (isset($p['date_of_birth'])) {
                    $p['date_of_birth'] = trim((string) $p['date_of_birth']);
                    if ($p['date_of_birth'] === '') {
                        $p['date_of_birth'] = null;
                    }
                }
                if (isset($p['jersey_size'])) {
                    $p['jersey_size'] = trim((string) $p['jersey_size']);
                    if ($p['jersey_size'] === '') {
                        $p['jersey_size'] = null;
                    }
                }
                if (isset($p['target_time'])) {
                    $p['target_time'] = trim((string) $p['target_time']);
                    if ($p['target_time'] === '') {
                        $p['target_time'] = null;
                    }
                }
                if (isset($p['blood_type'])) {
                    $p['blood_type'] = trim((string) $p['blood_type']);
                    if ($p['blood_type'] === '') {
                        $p['blood_type'] = null;
                    }
                }
                if (isset($p['strava_url'])) {
                    $p['strava_url'] = trim((string) $p['strava_url']);
                    if ($p['strava_url'] === '') {
                        $p['strava_url'] = null;
                    }
                }
                if (isset($p['strava_activity'])) {
                    $p['strava_activity'] = trim((string) $p['strava_activity']);
                    if ($p['strava_activity'] === '') {
                        $p['strava_activity'] = null;
                    }
                    if (empty($p['strava_url']) && !empty($p['strava_activity'])) {
                        $p['strava_url'] = $p['strava_activity'];
                    }
                }
            }
            unset($p);
            $request->merge(['participants' => $participants]);
        }

        $recaptchaSecret = config('services.recaptcha.secret_key') ?: (env('RECAPTCHA_SECRET_KEY_v3') ?? env('RECAPTCHA_SECRET_KEY'));
        $recaptchaIsV3 = (bool) config('services.recaptcha.is_v3', (bool) env('RECAPTCHA_SECRET_KEY_v3'));
        $recaptchaMinScore = max(0.1, min(0.9, (float) config('services.recaptcha.min_score', 0.4)));

        $regRules = $event->getRegistrationRules();
        $approvalChecklistItems = $event->getApprovalChecklistItems();
        $fieldCfg = $event->getFormFieldConfig();

        $idCardRequired = $fieldCfg['id_card']['required'];
        $addressRequired = $fieldCfg['address']['required'];
        $dobRequired = $fieldCfg['date_of_birth']['required'];
        $emergencyRequired = $fieldCfg['emergency_contact']['required'];
        $emergencyRelationRequired = $fieldCfg['emergency_contact_relation']['required'];
        $jerseyRequired = $fieldCfg['jersey_size']['required'];
        $bloodTypeRequired = $fieldCfg['blood_type']['required'];
        $medicalHistoryRequired = $fieldCfg['medical_history']['required'];
        $targetTimeRequired = $fieldCfg['target_time']['required'];
        $stravaRequired = $fieldCfg['strava_activity']['required'];
        $bibNameRequired = $fieldCfg['bib_name']['required'];

        // Validate input
        $rules = [
            'pic_name' => 'required|string|max:255',
            'pic_email' => 'required|email|max:255',
            'pic_phone' => 'required|string|min:10|max:15|regex:/^[0-9]+$/',
            'participants' => 'required|array|min:1|max:20',
            'participants.*.name' => 'required|string|max:255',
            'participants.*.bib_name' => $bibNameRequired ? 'required|string|max:30' : 'nullable|string|max:30',
            'participants.*.gender' => 'required|in:male,female',
            'participants.*.email' => 'required|email|max:255',
            'participants.*.phone' => 'required|string|min:10|max:15|regex:/^[0-9]+$/',
            'participants.*.id_card' => $idCardRequired ? 'required|string|max:50' : 'nullable|string|max:50',
            'participants.*.address' => $addressRequired ? 'required|string|max:500' : 'nullable|string|max:500',
            'participants.*.category_id' => [
                'required',
                'exists:race_categories,id',
                function ($attribute, $value, $fail) use ($event) {
                    // Custom validation to ensure category belongs to event
                    $category = \App\Models\RaceCategory::find($value);
                    if (! $category || (int) $category->event_id !== (int) $event->id) {
                        $fail('Kategori tidak valid untuk event ini.');
                    }
                },
            ],
            'participants.*.emergency_contact_name' => $emergencyRequired ? 'required|string|max:255' : 'nullable|string|max:255',
            'participants.*.emergency_contact_relation' => $emergencyRelationRequired ? 'required|string|max:50' : 'nullable|string|max:50',
            'participants.*.emergency_contact_number' => $emergencyRequired ? 'required|string|min:10|max:15|regex:/^[0-9]+$/' : 'nullable|string|max:20',
            'participants.*.date_of_birth' => $dobRequired ? 'required|date|before:today' : 'nullable|date|before:today',
            'participants.*.target_time' => [$targetTimeRequired ? 'required' : 'nullable', 'string', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d$/'],
            'participants.*.jersey_size' => $jerseyRequired ? 'required|string|max:10' : 'nullable|string|max:10',
            'participants.*.blood_type' => $bloodTypeRequired ? 'required|string|in:A,B,AB,O' : 'nullable|string|in:A,B,AB,O',
            'participants.*.medical_history' => $medicalHistoryRequired ? 'required|string|max:500' : 'nullable|string|max:500',
            'participants.*.strava_url' => $stravaRequired ? 'required|string|max:500' : 'nullable|string|max:500',
            'participants.*.strava_activity' => 'nullable|string|max:500',
            'coupon_code' => 'nullable|string|exists:coupons,code',
            'payment_method' => 'nullable|in:midtrans,cod,moota,manual_transfer',
            'participants.*.addons' => 'nullable|array',
            'participants.*.addons.*.name' => 'nullable|string',
            'participants.*.addons.*.selected' => 'nullable',
            'participants.*.photo' => 'nullable|string', // Base64
            'g-recaptcha-response' => [$recaptchaSecret ? 'required' : 'nullable', function ($attribute, $value, $fail) use ($request, $recaptchaSecret, $recaptchaIsV3, $recaptchaMinScore) {
                if (! $recaptchaSecret) {
                    return;
                }

                if (! $value) {
                    $fail('Silakan verifikasi reCAPTCHA terlebih dahulu.');

                    return;
                }

                try {
                    $response = Http::asForm()->timeout(5)->post('https://www.google.com/recaptcha/api/siteverify', [
                        'secret' => $recaptchaSecret,
                        'response' => $value,
                        'remoteip' => $request->ip(),
                    ]);
                } catch (\Throwable $e) {
                    Log::error('reCAPTCHA siteverify connection error in StoreRegistrationAction', ['error' => $e->getMessage()]);
                    $fail('Layanan verifikasi keamanan sedang sibuk. Silakan coba kirim ulang.');

                    return;
                }

                $body = $response->json();

                if (! is_array($body) || ! ($body['success'] ?? false)) {
                    $errorCodes = isset($body['error-codes']) && is_array($body['error-codes']) ? implode(', ', $body['error-codes']) : 'no-codes';
                    Log::warning('reCAPTCHA verification failed in StoreRegistrationAction', ['body' => $body, 'ip' => $request->ip()]);
                    $fail('Verifikasi reCAPTCHA gagal ('. $errorCodes .'). Silakan muat ulang halaman dan coba lagi.');

                    return;
                }

                if ($recaptchaIsV3 && isset($body['score'])) {
                    if ((float) $body['score'] < $recaptchaMinScore) {
                        Log::warning('reCAPTCHA v3 low score blocked', ['score' => $body['score'], 'min' => $recaptchaMinScore, 'ip' => $request->ip()]);
                        $fail('Verifikasi keamanan gagal (aktivitas mencurigakan terdeteksi). Silakan coba lagi.');
                    }
                }
            }],
        ];

        if ($event->hardcoded === 'latbarkamis') {
            $rules['participants.*.date_of_birth'] = 'nullable|date|before:today';
        }

        $validationMessages = [
            'participants.*.id_card.required' => 'Nomor identitas (KTP/KIA/SIM) peserta wajib diisi.',
            'participants.*.address.required' => 'Alamat lengkap peserta wajib diisi.',
            'participants.*.date_of_birth.required' => 'Tanggal lahir peserta wajib diisi.',
            'participants.*.emergency_contact_name.required' => 'Nama kontak darurat wajib diisi.',
            'participants.*.emergency_contact_number.required' => 'Nomor kontak darurat wajib diisi.',
            'participants.*.emergency_contact_relation.required' => 'Hubungan kontak darurat wajib dipilih.',
            'participants.*.jersey_size.required' => 'Ukuran jersey wajib dipilih.',
            'participants.*.blood_type.required' => 'Golongan darah wajib dipilih.',
            'participants.*.medical_history.required' => 'Riwayat penyakit / kondisi medis wajib diisi.',
            'participants.*.target_time.required' => 'Target waktu lari wajib diisi.',
            'participants.*.strava_url.required' => 'Tautan aktivitas Strava wajib diisi.',
            'participants.*.bib_name.required' => 'Nama di BIB wajib diisi.',
            'g-recaptcha-response.required' => 'Verifikasi keamanan (reCAPTCHA) belum selesai dimuat. Pastikan koneksi internet stabil, nonaktifkan AdBlock/Private DNS sementara, lalu muat ulang halaman dan coba lagi.',
        ];
        if (! empty($approvalChecklistItems)) {
            $rules['approval_checklist_agreed'] = 'required|array';
            $validationMessages['approval_checklist_agreed.required'] = 'Semua poin persetujuan pendaftaran wajib dicentang terlebih dahulu.';
            foreach (array_keys($approvalChecklistItems) as $cIdx) {
                $rules["approval_checklist_agreed.{$cIdx}"] = 'accepted';
                $validationMessages["approval_checklist_agreed.{$cIdx}.accepted"] = 'Semua poin persetujuan pendaftaran wajib dicentang terlebih dahulu.';
            }
        }

        $validated = $request->validate($rules, $validationMessages);

        if (isset($validated['participants']) && is_array($validated['participants'])) {
            foreach ($validated['participants'] as $k => $p) {
                if (isset($p['jersey_size'])) {
                    $sz = strtoupper(trim((string)$p['jersey_size']));
                    if ($sz === 'XXL') {
                        $sz = '2XL';
                    } elseif ($sz === 'XXXL') {
                        $sz = '3XL';
                    }
                    $validated['participants'][$k]['jersey_size'] = $sz;
                }
            }
        }

        $paymentMethod = strtolower($validated['payment_method'] ?? 'midtrans');

        // Pre-check if coupon provides 100% discount to avoid unnecessary COD requirements
        $isPrefetchedCoupon100 = false;
        if (! empty($validated['coupon_code'])) {
            $checkCoupon = Coupon::where('code', $validated['coupon_code'])
                ->where(function ($query) use ($event) {
                    $query->where('event_id', $event->id)
                        ->orWhereNull('event_id');
                })
                ->first();
            if ($checkCoupon && $checkCoupon->type === 'percent' && (float) $checkCoupon->value >= 100) {
                $isPrefetchedCoupon100 = true;
                $paymentMethod = 'free';
            }
        }

        // For COD payment method, photo upload is mandatory
        if ($paymentMethod === 'cod' && ! $isPrefetchedCoupon100) {
            foreach ($validated['participants'] as $pIdx => $pItem) {
                if (empty($pItem['photo'])) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "participants.{$pIdx}.photo" => ["Untuk pembayaran COD (Bayar di Tempat), peserta wajib mengunggah foto identitas/wajah."],
                    ]);
                }
            }
        }

        // Calculate Addons Price (Per Participant)
        $totalAddonsPrice = 0;
        $participantsWithAddons = []; // Map participant index -> addons data
        $allSelectedAddonsForPic = []; // Aggregate for PIC data

        foreach ($validated['participants'] as $pIndex => $pData) {
            $pAddons = [];
            if (! empty($pData['addons']) && is_array($pData['addons']) && ! empty($event->addons)) {
                foreach ($pData['addons'] as $addonInput) {
                    // Check if selected (checkbox)
                    if (isset($addonInput['selected']) && $addonInput['selected']) {
                        // Find matching event addon to get trusted price
                        foreach ($event->addons as $eventAddon) {
                            if ($eventAddon['name'] === $addonInput['name']) {
                                $price = isset($eventAddon['price']) ? (int) $eventAddon['price'] : 0;
                                $totalAddonsPrice += $price;

                                $addonData = [
                                    'name' => $eventAddon['name'],
                                    'price' => $price,
                                ];

                                $pAddons[] = $addonData;
                                $allSelectedAddonsForPic[] = $addonData;
                                break;
                            }
                        }
                    }
                }
            }
            $participantsWithAddons[$pIndex] = $pAddons;
        }

        // Validate Addon Quotas
        if (! empty($allSelectedAddonsForPic)) {
            $requestedAddonCounts = [];
            foreach ($allSelectedAddonsForPic as $selected) {
                $name = $selected['name'];
                $requestedAddonCounts[$name] = ($requestedAddonCounts[$name] ?? 0) + 1;
            }

            $addonsStatus = collect($event->addons_with_quota)->keyBy('name');
            foreach ($requestedAddonCounts as $addonName => $qty) {
                $status = $addonsStatus->get($addonName);
                if ($status && $status['quota'] !== null) {
                    $remaining = $status['remaining'];
                    if ($qty > $remaining) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'addons' => ["Kuota untuk add-on '{$addonName}' sudah habis atau tidak mencukupi (sisa: {$remaining}, diminta: {$qty})."],
                        ]);
                    }
                }
            }
        }

        // Special flow for latbarkamis: auto-create runner accounts
        $createdUsers = [];
        if ($event->hardcoded === 'latbarkamis') {
            // Create or get PIC user
            $picEmail = strtolower($validated['pic_email']);
            $picUser = User::where('email', $picEmail)->first();
            if (! $picUser) {
                try {
                    $picPassword = Str::random(10);
                    $picUser = User::create([
                        'name' => $validated['pic_name'],
                        'email' => $picEmail,
                        'phone' => $validated['pic_phone'],
                        'password' => $picPassword,
                        'role' => 'runner',
                        'is_active' => true,
                    ]);
                    Cache::put('new_user_password:'.$picEmail, $picPassword, now()->addHours(6));
                    $createdUsers[$picEmail] = true;
                } catch (\Illuminate\Database\QueryException $e) {
                    $driverCode = $e->errorInfo[1] ?? null;
                    if ((int) $driverCode === 1062) {
                        Log::warning('PIC user creation skipped due to duplicate email', ['email' => $picEmail]);
                        $picUser = User::where('email', $picEmail)->first();
                    } else {
                        throw $e;
                    }
                }
            }
            // Create or get participant users
            foreach ($validated['participants'] as $participant) {
                $email = strtolower($participant['email']);
                $user = User::where('email', $email)->first();
                if (! $user) {
                    try {
                        $password = Str::random(10);
                        User::create([
                            'name' => $participant['name'],
                            'email' => $email,
                            'phone' => $participant['phone'],
                            'password' => $password,
                            'role' => 'runner',
                            'is_active' => true,
                        ]);
                        Cache::put('new_user_password:'.$email, $password, now()->addHours(6));
                        $createdUsers[$email] = true;
                    } catch (\Illuminate\Database\QueryException $e) {
                        $driverCode = $e->errorInfo[1] ?? null;
                        if ((int) $driverCode === 1062) {
                            Log::warning('Participant user creation skipped due to duplicate email', ['email' => $email]);
                        } else {
                            throw $e;
                        }
                    }
                }
            }
        }

        $fingerprint = [
            'event_id' => $event->id,
            'pic_email' => strtolower($validated['pic_email']),
            'payment_method' => $validated['payment_method'] ?? null,
            'participants' => collect($validated['participants'])->map(function ($p) {
                return [
                    'name' => strtolower(trim((string) ($p['name'] ?? ''))),
                    'email' => strtolower($p['email']),
                    'id_card' => $p['id_card'] ?? null,
                    'date_of_birth' => $p['date_of_birth'] ?? null,
                    'category_id' => $p['category_id'],
                ];
            })->sortBy(fn ($p) => $p['name'].':'.$p['email'].':'.$p['category_id'])->values()->toArray(),
            'coupon' => $validated['coupon_code'] ?? null,
        ];
        $idKey = 'reg:idempoten:'.md5(json_encode($fingerprint));
        $idempotencyLock = Cache::lock($idKey.':lock', 20);
        try {
            $idempotencyLock->block(6);
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException $e) {
            throw new \Exception('Pendaftaran Anda sedang diproses. Mohon tunggu beberapa detik sebelum mencoba lagi.');
        }

        $releaseIdempotencyLock = function () use ($idempotencyLock) {
            static $released = false;
            if ($released) {
                return;
            }
            $released = true;
            try {
                $idempotencyLock->release();
            } catch (\Throwable $e) {
            }
        };

        try {
            $existingTxId = Cache::get($idKey);
            if ($existingTxId) {
                $existing = Transaction::find($existingTxId);
                if ($existing && ($existing->payment_status === 'pending' || $existing->payment_status === 'paid')) {
                    return $existing;
                }
            }

        // Validate coupon if provided
        $coupon = null;
        $discountAmount = 0;
        $couponLock = null;

        if (! empty($validated['coupon_code'])) {
            $coupon = Coupon::where('code', $validated['coupon_code'])
                ->where(function ($query) use ($event) {
                    $query->where('event_id', $event->id)
                        ->orWhereNull('event_id');
                })
                ->first();

            if (! $coupon || ! $coupon->canBeUsed($event->id, null, auth()->id())) {
                throw new \Exception('Kupon tidak valid atau sudah tidak dapat digunakan');
            }
        }

        // Group participants by category and calculate totals
        $categoryQuantities = [];
        $totalOriginal = 0;
        $now = now();
        $ageReferenceDate = $event->start_at ? $event->start_at->copy()->startOfDay() : $now->copy()->startOfDay();
        $seenIdCards = [];
        $seenPhones = [];
        $seenEmails = [];
        $seenExactParticipants = [];

        $canonicalIdCard = static fn (?string $v): string => self::canonicalizeIdCard($v);
        $canonicalPhone = static fn (?string $v): string => self::canonicalizePhone($v);
        $canonicalEmail = static fn (?string $v): string => self::canonicalizeEmail($v);

        // Collect only the submitted candidates so DB uniqueness lookup stays O(1) via indexes
        $batchIdCards = [];
        $batchPhones = [];
        $batchEmails = [];
        foreach ($validated['participants'] as $pItem) {
            $rawId = trim((string) ($pItem['id_card'] ?? ''));
            if ($rawId !== '' && $rawId !== '-') {
                $batchIdCards[] = $rawId;
            }
            $rawPhone = trim((string) ($pItem['phone'] ?? ''));
            if ($rawPhone !== '') {
                $batchPhones[] = $rawPhone;
            }
            $rawEmail = trim((string) ($pItem['email'] ?? ''));
            if ($rawEmail !== '') {
                $batchEmails[] = $rawEmail;
            }
        }

        $initialConflicts = ($regRules['unique_id_card'] || $regRules['unique_phone'] || $regRules['unique_email'])
            ? $this->findConflictingUniqueValues($event, $regRules, $batchIdCards, $batchPhones, $batchEmails)
            : ['id_cards' => [], 'phones' => [], 'emails' => []];
        $existingEventIdCards = $initialConflicts['id_cards'];
        $existingEventPhones = $initialConflicts['phones'];
        $existingEventEmails = $initialConflicts['emails'];

        foreach ($validated['participants'] as $index => $participant) {
            $category = RaceCategory::find($participant['category_id']);
            if ($category && ($category->min_age !== null || $category->max_age !== null)) {
                if (empty($participant['date_of_birth'])) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "participants.{$index}.date_of_birth" => ["Kategori {$category->name} memiliki batas usia, sehingga Tanggal Lahir wajib diisi."],
                    ]);
                }

                $dob = \Carbon\Carbon::parse($participant['date_of_birth'])->startOfDay();
                $age = $dob->lte($ageReferenceDate) ? (int) $dob->diffInYears($ageReferenceDate) : 0;

                if ($category->min_age !== null && $age < (int) $category->min_age) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "participants.{$index}.date_of_birth" => ["Usia peserta ({$age} tahun) tidak memenuhi batas minimal kategori {$category->name} ({$category->min_age} tahun)."],
                    ]);
                }

                if ($category->max_age !== null && $age > (int) $category->max_age) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "participants.{$index}.date_of_birth" => ["Usia peserta ({$age} tahun) melebihi batas maksimal kategori {$category->name} ({$category->max_age} tahun)."],
                    ]);
                }
            }

            $normalizedIdCard = trim((string) ($participant['id_card'] ?? ''));
            if ($normalizedIdCard !== '' && $normalizedIdCard !== '-') {
                $idCardKey = $canonicalIdCard($normalizedIdCard);
                if (isset($seenIdCards[$idCardKey])) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "participants.{$index}.id_card" => ["NIK / ID Card {$normalizedIdCard} duplikat dengan peserta lain dalam pendaftaran ini."],
                    ]);
                }
                $seenIdCards[$idCardKey] = true;

                if ($regRules['unique_id_card']) {
                    if (isset($existingEventIdCards[$idCardKey])) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            "participants.{$index}.id_card" => ["NIK / ID Card {$normalizedIdCard} sudah terdaftar pada event ini. Satu NIK hanya dapat digunakan untuk satu tiket."],
                        ]);
                    }
                } else {
                    if ($this->isCategoryIdCardTaken($event, (int) $participant['category_id'], $normalizedIdCard)) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            "participants.{$index}.id_card" => ["Peserta dengan ID Card {$normalizedIdCard} sudah terdaftar (status Pending atau Terkonfirmasi) di kategori ini."],
                        ]);
                    }
                }
            }

            if ($regRules['unique_phone']) {
                $phoneKey = $canonicalPhone($participant['phone'] ?? '');
                if ($phoneKey !== '') {
                    if (isset($seenPhones[$phoneKey])) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            "participants.{$index}.phone" => ["No. HP {$participant['phone']} duplikat dengan peserta lain dalam pendaftaran ini. Satu nomor HP hanya dapat digunakan untuk satu tiket."],
                        ]);
                    }
                    $seenPhones[$phoneKey] = true;

                    if (isset($existingEventPhones[$phoneKey])) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            "participants.{$index}.phone" => ["No. HP {$participant['phone']} sudah terdaftar pada event ini. Satu nomor HP hanya dapat digunakan untuk satu tiket."],
                        ]);
                    }
                }
            }

            if ($regRules['unique_email']) {
                $emailKey = $canonicalEmail($participant['email'] ?? '');
                if ($emailKey !== '') {
                    if (isset($seenEmails[$emailKey])) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            "participants.{$index}.email" => ["Email {$participant['email']} duplikat dengan peserta lain dalam pendaftaran ini. Satu email hanya dapat digunakan untuk satu tiket."],
                        ]);
                    }
                    $seenEmails[$emailKey] = true;

                    if (isset($existingEventEmails[$emailKey])) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            "participants.{$index}.email" => ["Email {$participant['email']} sudah terdaftar pada event ini. Satu email hanya dapat digunakan untuk satu tiket."],
                        ]);
                    }
                }
            }

            $exactParticipantKey = implode('|', [
                strtolower(trim((string) ($participant['name'] ?? ''))),
                strtolower(trim((string) ($participant['gender'] ?? ''))),
                trim((string) ($participant['date_of_birth'] ?? '')),
                $canonicalEmail($participant['email'] ?? ''),
                $canonicalPhone($participant['phone'] ?? ''),
                (string) ($participant['category_id'] ?? ''),
            ]);
            if (isset($seenExactParticipants[$exactParticipantKey])) {
                $prevParticipantNum = $seenExactParticipants[$exactParticipantKey] + 1;
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "participants.{$index}.name" => ["Data peserta {$participant['name']} sama persis dengan Peserta #{$prevParticipantNum} dalam pendaftaran ini. Mohon pastikan setiap peserta memiliki data yang berbeda."],
                ]);
            }
            $seenExactParticipants[$exactParticipantKey] = $index;

            $categoryId = $participant['category_id'];
            if (! isset($categoryQuantities[$categoryId])) {
                $categoryQuantities[$categoryId] = 0;
            }
            $categoryQuantities[$categoryId]++;
        }

        // Calculate total and validate quota with atomic locks (ordered + queued with block(4) for high-burst traffic)
        ksort($categoryQuantities);
        $categoryLocks = [];
        $uniqueLocks = [];
        $categories = [];
        $categoryPriceInfo = []; // Map category_id -> ['price' => X, 'type' => 'early|regular|late']
        $locksReleased = false;
        $couponIncremented = false;

        $releaseAllLocks = function () use (&$categoryLocks, &$uniqueLocks, &$couponLock, &$locksReleased) {
            if ($locksReleased) {
                return;
            }
            $locksReleased = true;
            foreach ($categoryLocks as $lock) {
                try {
                    $lock->release();
                } catch (\Throwable $e) {
                }
            }
            foreach ($uniqueLocks as $lock) {
                try {
                    $lock->release();
                } catch (\Throwable $e) {
                }
            }
            if (isset($couponLock) && $couponLock) {
                try {
                    $couponLock->release();
                } catch (\Throwable $e) {
                }
            }
        };

        try {
            // Acquire per-identifier atomic locks (zero contention between different runners; blocks same-millisecond duplicate submits)
            $uniqueLockKeys = [];
            if ($regRules['unique_id_card']) {
                foreach (array_keys($seenIdCards) as $k) {
                    $uniqueLockKeys[] = "reg_unique:{$event->id}:nik:" . sha1($k);
                }
            }
            if ($regRules['unique_phone']) {
                foreach (array_keys($seenPhones) as $k) {
                    $uniqueLockKeys[] = "reg_unique:{$event->id}:phone:" . sha1($k);
                }
            }
            if ($regRules['unique_email']) {
                foreach (array_keys($seenEmails) as $k) {
                    $uniqueLockKeys[] = "reg_unique:{$event->id}:email:" . sha1($k);
                }
            }
            sort($uniqueLockKeys);
            foreach ($uniqueLockKeys as $uKey) {
                $uLock = Cache::lock($uKey, 15);
                try {
                    $uLock->block(4);
                } catch (\Illuminate\Contracts\Cache\LockTimeoutException $e) {
                    throw new \Exception('Data pendaftaran sedang diproses. Mohon tunggu beberapa detik lalu coba lagi.');
                }
                $uniqueLocks[] = $uLock;
            }

            // Re-verify uniqueness under lock so two concurrent requests with identical NIK/HP/Email cannot both slip through
            if (! empty($uniqueLockKeys)) {
                $lockedConflicts = $this->findConflictingUniqueValues($event, $regRules, $batchIdCards, $batchPhones, $batchEmails);
                $lockedNiks = $lockedConflicts['id_cards'];
                $lockedPhones = $lockedConflicts['phones'];
                $lockedEmails = $lockedConflicts['emails'];

                foreach ($validated['participants'] as $idx => $pCheck) {
                    if ($regRules['unique_id_card']) {
                        $k = $canonicalIdCard($pCheck['id_card'] ?? '');
                        if ($k !== '' && isset($lockedNiks[$k])) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                "participants.{$idx}.id_card" => ["NIK / ID Card {$pCheck['id_card']} sudah terdaftar pada event ini. Satu NIK hanya dapat digunakan untuk satu tiket."],
                            ]);
                        }
                    }
                    if ($regRules['unique_phone']) {
                        $k = $canonicalPhone($pCheck['phone'] ?? '');
                        if ($k !== '' && isset($lockedPhones[$k])) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                "participants.{$idx}.phone" => ["No. HP {$pCheck['phone']} sudah terdaftar pada event ini. Satu nomor HP hanya dapat digunakan untuk satu tiket."],
                            ]);
                        }
                    }
                    if ($regRules['unique_email']) {
                        $k = $canonicalEmail($pCheck['email'] ?? '');
                        if ($k !== '' && isset($lockedEmails[$k])) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                "participants.{$idx}.email" => ["Email {$pCheck['email']} sudah terdaftar pada event ini. Satu email hanya dapat digunakan untuk satu tiket."],
                            ]);
                        }
                    }
                }
            }

            foreach ($categoryQuantities as $categoryId => $quantity) {
                $lockKey = "category_quota_lock:{$categoryId}";
                $lock = Cache::lock($lockKey, 15);

                try {
                    $lock->block(4);
                } catch (\Illuminate\Contracts\Cache\LockTimeoutException $e) {
                    throw new \Exception('Antrean pendaftaran sedang padat, silakan klik Daftar sekali lagi.');
                }

                $categoryLocks[] = $lock;

                $category = RaceCategory::find($categoryId);
                if (! $category) {
                    throw new \Exception('Kategori tidak ditemukan');
                }

                $categories[$categoryId] = $category;

                // Validate quota if set
                if ($category->quota !== null) {
                    if (! empty($event->premium_amenities['requires_approval'])) {
                        $occupiedCount = Participant::where('race_category_id', $categoryId)
                            ->where('isApproved', 1)
                            ->where('status', '!=', 'cancelled')
                            ->count();
                    } else {
                        $occupiedCount = Participant::where('race_category_id', $categoryId)
                            ->whereHas('transaction', function ($query) {
                                $query->whereIn('payment_status', ['paid', 'cod']);
                            })
                            ->count();
                    }

                    if (($occupiedCount + $quantity) > $category->quota) {
                        $available = max(0, $category->quota - $occupiedCount);
                        throw new \Exception("Kuota untuk kategori {$category->name} sudah penuh atau tidak mencukupi (sisa: {$available})");
                    }
                }

                // Determine price type and price based on dates
                $price = $category->price_regular;
                $priceType = 'regular';

                // Check Early Bird
                if ($category->early_bird_end_at && $now->lte($category->early_bird_end_at) && $category->price_early) {
                    $price = $category->price_early;
                    $priceType = 'early';
                }
                // Check Late Bird
                elseif ($category->late_bird_start_at && $now->gte($category->late_bird_start_at) && $category->price_late) {
                    $price = $category->price_late;
                    $priceType = 'late';
                }

                $categoryPriceInfo[$categoryId] = [
                    'price' => $price,
                    'type' => $priceType,
                ];

                $paidQuantity = $quantity;
                $promoBuyX = (int) ($event->promo_buy_x ?? 0);
                if ($promoBuyX > 0) {
                    $bundleSize = $promoBuyX + 1;
                    $freeCount = (int) floor($quantity / $bundleSize);
                    $paidQuantity = max(0, $quantity - $freeCount);
                }

                $totalOriginal += ($price * $paidQuantity);
            }

            // Include addons in total original
            $totalOriginal += $totalAddonsPrice;

            // Calculate discount if coupon is present
            if ($coupon) {
                $couponLockKey = "coupon_usage_lock:{$coupon->id}";
                $couponLock = Cache::lock($couponLockKey, 15);

                try {
                    $couponLock->block(4);
                } catch (\Illuminate\Contracts\Cache\LockTimeoutException $e) {
                    throw new \Exception('Sistem sedang sibuk memproses kupon, silakan coba lagi');
                }

                // Double check coupon validity under lock
                if (! $coupon->canBeUsed($event->id, $totalOriginal, auth()->id())) {
                    throw new \Exception('Kupon sudah tidak dapat digunakan');
                }

                $discountAmount = $coupon->applyDiscount($totalOriginal);

                // Increment coupon usage count immediately under lock
                $coupon->increment('used_count');
                $couponIncremented = true;
            }

            // Start Database Transaction
            DB::beginTransaction();

            $totalParticipants = count($validated['participants']);
            $platformFeePerParticipant = $event->platform_fee ?? 0;

            $isCoupon100 = $coupon && (
                ($coupon->type === 'percent' && (float) $coupon->value >= 100)
                || ($discountAmount >= $totalOriginal)
            );

            $waiveManualTransferFee = $paymentMethod === 'manual_transfer'
                && ! empty($event->payment_config['manual_transfer_waive_fee']);

            // If ticket is fully discounted (<= 0), 100% coupon applied, or manual transfer fee is waived for this event
            if ($isCoupon100 || (($totalOriginal - $discountAmount) <= 0) || $waiveManualTransferFee) {
                $totalAdminFee = 0;
            } else {
                $totalAdminFee = $platformFeePerParticipant * $totalParticipants;
            }

            $finalAmount = ($totalOriginal - $discountAmount) + $totalAdminFee;

            // Handle Zero Amount (100% Discount / Free Event / Challenge)
            $isZeroAmount = $isCoupon100 || ($finalAmount <= 0);
            if ($isZeroAmount) {
                $finalAmount = 0;
                $paymentMethod = 'free';
            }

            $uniqueCode = 0;
            if ($paymentMethod === 'moota' && ! $isZeroAmount) {
                $uniqueCode = $this->mootaService->generateUniqueCode($finalAmount);
                $finalAmount += $uniqueCode;
            } elseif ($paymentMethod === 'manual_transfer' && ! $isZeroAmount) {
                $usedCodes = Transaction::where('event_id', $event->id)
                    ->where('payment_status', 'pending')
                    ->where('unique_code', '>', 0)
                    ->pluck('unique_code')
                    ->toArray();
                do {
                    $uniqueCode = rand(101, 999);
                } while (in_array($uniqueCode, $usedCodes) && count($usedCodes) < 890);
                $finalAmount += $uniqueCode;
            }

            // Direct approval: 100% coupon holders bypass organizer approval requirements
            if ($isCoupon100) {
                $requiresApproval = false;
                $isZeroAmountPending = false;
            } else {
                $requiresApproval = ! empty($event->premium_amenities['requires_approval']) || ($paymentMethod === 'cod');
                $isZeroAmountPending = $isZeroAmount && ! empty($event->premium_amenities['requires_approval']);
            }

            // Create transaction
            $transaction = Transaction::create([
                'event_id' => $event->id,
                'user_id' => auth()->id() ?: (isset($picUser) ? $picUser->id : null),
                'pic_data' => [
                    'name' => $validated['pic_name'],
                    'email' => $validated['pic_email'],
                    'phone' => $validated['pic_phone'],
                    'created_users' => array_keys($createdUsers),
                    'addons' => $allSelectedAddonsForPic,
                ],
                'total_original' => $totalOriginal,
                'coupon_id' => $coupon?->id,
                'discount_amount' => $discountAmount,
                'admin_fee' => $totalAdminFee,
                'final_amount' => $finalAmount,
                'payment_status' => ($isZeroAmount && ! $isZeroAmountPending) ? 'paid' : 'pending',
                'paid_at' => ($isZeroAmount && ! $isZeroAmountPending) ? now() : null,
                'payment_gateway' => $isZeroAmount ? 'free' : ($paymentMethod === 'moota' ? 'moota' : ($paymentMethod === 'cod' ? 'cod' : ($paymentMethod === 'manual_transfer' ? 'manual_transfer' : 'midtrans'))),
                'unique_code' => $uniqueCode > 0 ? $uniqueCode : 0,
            ]);

            // Create participants
            foreach ($validated['participants'] as $pIndex => $participantData) {
                $categoryId = $participantData['category_id'];
                $priceType = $categoryPriceInfo[$categoryId]['type'] ?? 'regular';

                // Handle Photo Upload (Base64)
                $photoPath = null;
                if (! empty($participantData['photo'])) {
                    $image = $participantData['photo'];
                    if (preg_match('/^data:image\/(\w+);base64,/', $image, $type)) {
                        $image = substr($image, strpos($image, ',') + 1);
                        $type = strtolower($type[1]); // jpg, png, gif

                        if (in_array($type, ['jpg', 'jpeg', 'gif', 'png'])) {
                            $image = str_replace(' ', '+', $image);
                            $imageName = 'participant_'.time().'_'.Str::random(10).'.'.$type;
                            Storage::disk('public')->put('participants/'.$imageName, base64_decode($image));
                            $photoPath = 'participants/'.$imageName;
                        }
                    }
                }

                $requiresApproval = ! empty($event->premium_amenities['requires_approval']) || ($paymentMethod === 'cod');

                $emName = ! empty($participantData['emergency_contact_name'])
                    ? $participantData['emergency_contact_name']
                    : ($participantData['name'] ?? '-');
                $emPhone = ! empty($participantData['emergency_contact_number'])
                    ? $participantData['emergency_contact_number']
                    : ($participantData['phone'] ?? '-');
                $idCard = ! empty($participantData['id_card'])
                    ? trim((string) $participantData['id_card'])
                    : '-';
                $address = ! empty($participantData['address'])
                    ? $participantData['address']
                    : '-';
                $jerseySize = ! empty($participantData['jersey_size'])
                    ? $participantData['jersey_size']
                    : ($jerseyRequired ? (collect($event->jersey_sizes ?? [])->filter()->first() ?? 'L') : null);

                // Create participant
                Participant::create([
                    'transaction_id' => $transaction->id,
                    'race_category_id' => $categoryId,
                    'name' => $participantData['name'],
                    'bib_name' => ! empty($participantData['bib_name']) ? mb_substr(trim((string) $participantData['bib_name']), 0, 30) : null,
                    'gender' => $participantData['gender'],
                    'phone' => $participantData['phone'],
                    'email' => $participantData['email'],
                    'id_card' => $idCard,
                    'address' => $address,
                    'emergency_contact_name' => $emName,
                    'emergency_contact_relation' => ! empty($participantData['emergency_contact_relation']) ? mb_substr(trim((string) $participantData['emergency_contact_relation']), 0, 50) : null,
                    'emergency_contact_number' => $emPhone,
                    'date_of_birth' => ! empty($participantData['date_of_birth']) ? $participantData['date_of_birth'] : null,
                    'target_time' => ! empty($participantData['target_time']) ? $participantData['target_time'] : null,
                    'jersey_size' => $jerseySize,
                    'blood_type' => $participantData['blood_type'] ?? null,
                    'medical_history' => ! empty($participantData['medical_history']) ? mb_substr(trim((string) $participantData['medical_history']), 0, 500) : null,
                    'strava_url' => ! empty($participantData['strava_url']) ? $participantData['strava_url'] : (! empty($participantData['strava_activity']) ? $participantData['strava_activity'] : null),
                    'photo' => $photoPath,
                    'addons' => $participantsWithAddons[$pIndex] ?? [],
                    'status' => ($isZeroAmount && ! $requiresApproval) ? 'confirmed' : 'pending',
                    'isApproved' => $requiresApproval ? 0 : 1,
                    'price_type' => $priceType,
                ]);
            }

            // Commit transaction BEFORE releasing locks so the next queued worker always sees committed rows
            DB::commit();
            $releaseAllLocks();

            if (function_exists('session') && session()) {
                session([
                    'last_transaction_id' => $transaction->id,
                    'last_public_ref' => $transaction->public_ref,
                    'last_event_id' => $event->id,
                ]);
            }

            // Invalidate cache for updated categories
            foreach ($categories as $category) {
                $this->cacheService->invalidateCategoryCache($category);
            }

            // Load participants with category for Midtrans
            $transaction->load(['participants.category']);

            if ($isCoupon100) {
                $requiresApproval = false;
            } else {
                $requiresApproval = ! empty($event->premium_amenities['requires_approval']) || ($paymentMethod === 'cod');
            }

            if ($isZeroAmount) {
                Cache::put($idKey, $transaction->id, now()->addMinutes(10));

                if (! $requiresApproval) {
                    // Process Paid Event Transaction (Wallet, Stats, BIB generation, and Dispatch E-ticket Email)
                    \App\Jobs\ProcessPaidEventTransaction::dispatch($transaction);
                }

                return $transaction;
            }

            if ($paymentMethod === 'cod') {
                $transaction->update(['payment_status' => 'cod']);
                Cache::put($idKey, $transaction->id, now()->addMinutes(10));

                if (! $requiresApproval) {
                    app(\App\Services\EventRegistrationEmailDispatcher::class)->dispatch($transaction);
                }

                return $transaction;
            } elseif ($paymentMethod === 'moota' || $paymentMethod === 'manual_transfer') {
                Cache::put($idKey, $transaction->id, now()->addMinutes(10));

                return $transaction;
            } else {
                $snapResult = $this->midtransService->createEventTransaction($transaction);
                if ($snapResult['success']) {
                    $transaction->update([
                        'snap_token' => $snapResult['snap_token'],
                        'midtrans_order_id' => $snapResult['order_id'],
                        'midtrans_mode' => $snapResult['midtrans_mode'] ?? 'production',
                    ]);

                    $transaction->midtrans_redirect_url = $snapResult['redirect_url'] ?? null;
                    Cache::put($idKey, $transaction->id, now()->addMinutes(10));

                    return $transaction;
                } else {
                    throw new \Exception($snapResult['message'] ?? $snapResult['error'] ?? 'Gagal membuat transaksi pembayaran');
                }
            }
        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            if ($couponIncremented && $coupon && ! $locksReleased) {
                try {
                    $coupon->decrement('used_count');
                } catch (\Throwable $ignored) {
                }
            }

            $releaseAllLocks();

            throw $e;
        }
        } finally {
            $releaseIdempotencyLock();
        }
    }

    public static function canonicalizeIdCard(?string $value): string
    {
        return (string) preg_replace('/[\s\-]+/', '', strtolower(trim((string) $value)));
    }

    public static function canonicalizePhone(?string $value): string
    {
        $digits = (string) preg_replace('/[^0-9]/', '', (string) $value);
        if ($digits === '') {
            return '';
        }

        return str_starts_with($digits, '0') ? '62' . substr($digits, 1) : $digits;
    }

    public static function canonicalizeEmail(?string $value): string
    {
        return strtolower(trim((string) $value));
    }

    /**
     * Base indexed query for active participants within a single event.
     */
    private function activeEventParticipantsQuery(Event $event): \Illuminate\Database\Query\Builder
    {
        $query = DB::table('participants as p')
            ->join('transactions as t', 't.id', '=', 'p.transaction_id')
            ->where('t.event_id', $event->id)
            ->where(function ($q) {
                $q->whereNull('p.status')->orWhereNotIn('p.status', ['cancelled', 'rejected']);
            })
            ->where(function ($statusQ) {
                $statusQ->whereIn('t.payment_status', ['paid', 'cod'])
                    ->orWhere(function ($pendingQ) {
                        $pendingQ->where('t.payment_status', 'pending')
                            ->where(function ($validPending) {
                                $validPending->where('t.payment_gateway', 'free')
                                    ->orWhereNotNull('t.payment_proof')
                                    ->orWhere('t.created_at', '>=', now()->subHours(24));
                            });
                    });
            });

        if ($event->hardcoded === 'latbarkamis') {
            if ($event->registration_open_at) {
                $query->where('t.created_at', '>=', $event->registration_open_at);
            }
            if ($event->registration_close_at) {
                $query->where('t.created_at', '<=', $event->registration_close_at);
            }
        }

        return $query;
    }

    /**
     * Targeted indexed lookup for event-wide unique NIK / Phone / Email conflicts.
     *
     * @param  array<string, mixed>  $regRules
     * @param  array<int, string>  $idCards
     * @param  array<int, string>  $phones
     * @param  array<int, string>  $emails
     * @return array{id_cards: array<string, bool>, phones: array<string, bool>, emails: array<string, bool>}
     */
    public function findConflictingUniqueValues(
        Event $event,
        array $regRules,
        array $idCards = [],
        array $phones = [],
        array $emails = []
    ): array {
        $conflicts = [
            'id_cards' => [],
            'phones' => [],
            'emails' => [],
        ];

        if (! empty($regRules['unique_email']) && ! empty($emails)) {
            $emailCanonicals = [];
            foreach ($emails as $email) {
                $c = self::canonicalizeEmail($email);
                if ($c !== '') {
                    $emailCanonicals[$c] = true;
                }
            }
            $emailTargets = array_keys($emailCanonicals);
            if (! empty($emailTargets)) {
                $matched = $this->activeEventParticipantsQuery($event)
                    ->whereIn('p.email', $emailTargets)
                    ->pluck('p.email');

                foreach ($matched as $m) {
                    $c = self::canonicalizeEmail($m);
                    if ($c !== '') {
                        $conflicts['emails'][$c] = true;
                    }
                }
            }
        }

        if (! empty($regRules['unique_id_card']) && ! empty($idCards)) {
            $canonicalSet = [];
            $indexedVariants = [];
            foreach ($idCards as $raw) {
                $trimmed = trim((string) $raw);
                $c = self::canonicalizeIdCard($trimmed);
                if ($c === '' || $c === '-') {
                    continue;
                }
                $canonicalSet[$c] = true;
                $indexedVariants[$trimmed] = true;
                $indexedVariants[$c] = true;
                $indexedVariants[strtoupper($c)] = true;
            }

            if (! empty($canonicalSet)) {
                $matched = $this->activeEventParticipantsQuery($event)
                    ->whereIn('p.id_card', array_keys($indexedVariants))
                    ->pluck('p.id_card');

                foreach ($matched as $m) {
                    $c = self::canonicalizeIdCard($m);
                    if ($c !== '' && $c !== '-') {
                        $conflicts['id_cards'][$c] = true;
                    }
                }

                // Fallback strictly scoped to this event for legacy rows stored with spaces/dashes
                $remaining = array_values(array_diff(array_keys($canonicalSet), array_keys($conflicts['id_cards'])));
                if (! empty($remaining)) {
                    $placeholders = implode(',', array_fill(0, count($remaining), '?'));
                    $matchedNorm = $this->activeEventParticipantsQuery($event)
                        ->whereRaw("REPLACE(REPLACE(LOWER(TRIM(p.id_card)), ' ', ''), '-', '') IN ({$placeholders})", $remaining)
                        ->pluck('p.id_card');

                    foreach ($matchedNorm as $m) {
                        $c = self::canonicalizeIdCard($m);
                        if ($c !== '' && $c !== '-') {
                            $conflicts['id_cards'][$c] = true;
                        }
                    }
                }
            }
        }

        if (! empty($regRules['unique_phone']) && ! empty($phones)) {
            $canonicalSet = [];
            $indexedVariants = [];
            foreach ($phones as $raw) {
                $trimmed = trim((string) $raw);
                $c = self::canonicalizePhone($trimmed);
                if ($c === '') {
                    continue;
                }
                $canonicalSet[$c] = true;
                if ($trimmed !== '') {
                    $indexedVariants[$trimmed] = true;
                }
                $indexedVariants[$c] = true;
                $indexedVariants['+' . $c] = true;
                if (str_starts_with($c, '62')) {
                    $local = substr($c, 2);
                    if ($local !== '') {
                        $indexedVariants['0' . $local] = true;
                        $indexedVariants[$local] = true;
                    }
                }
            }

            if (! empty($canonicalSet)) {
                $matched = $this->activeEventParticipantsQuery($event)
                    ->whereIn('p.phone', array_keys($indexedVariants))
                    ->pluck('p.phone');

                foreach ($matched as $m) {
                    $c = self::canonicalizePhone($m);
                    if ($c !== '') {
                        $conflicts['phones'][$c] = true;
                    }
                }

                // Fallback strictly scoped to this event for legacy rows formatted with dashes/spaces/parens
                $remaining = array_values(array_diff(array_keys($canonicalSet), array_keys($conflicts['phones'])));
                if (! empty($remaining)) {
                    $strippedTargets = [];
                    foreach ($remaining as $c) {
                        $strippedTargets[$c] = true;
                        if (str_starts_with($c, '62')) {
                            $local = substr($c, 2);
                            if ($local !== '') {
                                $strippedTargets['0' . $local] = true;
                                $strippedTargets[$local] = true;
                            }
                        }
                    }
                    $targets = array_keys($strippedTargets);
                    if (! empty($targets)) {
                        $placeholders = implode(',', array_fill(0, count($targets), '?'));
                        $matchedNorm = $this->activeEventParticipantsQuery($event)
                            ->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(p.phone, ' ', ''), '-', ''), '+', ''), '(', ''), ')', '') IN ({$placeholders})", $targets)
                            ->pluck('p.phone');

                        foreach ($matchedNorm as $m) {
                            $c = self::canonicalizePhone($m);
                            if ($c !== '') {
                                $conflicts['phones'][$c] = true;
                            }
                        }
                    }
                }
            }
        }

        return $conflicts;
    }

    /**
     * Indexed lookup for category-level ID Card uniqueness (used when event-wide unique_id_card is OFF).
     */
    public function isCategoryIdCardTaken(Event $event, int $categoryId, string $normalizedIdCard): bool
    {
        if ($normalizedIdCard === '' || $normalizedIdCard === '-') {
            return false;
        }

        $query = DB::table('participants as p')
            ->join('transactions as t', 't.id', '=', 'p.transaction_id')
            ->where('p.race_category_id', $categoryId)
            ->where('p.id_card', $normalizedIdCard)
            ->where('t.event_id', $event->id)
            ->where(function ($q) {
                $q->whereNull('p.status')->orWhere('p.status', '!=', 'cancelled');
            })
            ->where(function ($statusQ) {
                $statusQ->whereIn('t.payment_status', ['paid', 'cod'])
                    ->orWhere(function ($sub) {
                        $sub->where('t.payment_gateway', 'free')
                            ->where('t.payment_status', 'pending');
                    });
            });

        if ($event->hardcoded === 'latbarkamis') {
            if ($event->registration_open_at) {
                $query->where('t.created_at', '>=', $event->registration_open_at);
            }
            if ($event->registration_close_at) {
                $query->where('t.created_at', '<=', $event->registration_close_at);
            }
        }

        return $query->exists();
    }

    /**
     * Fast pre-check for a single field without leaking any participant PII.
     *
     * @return array{available: bool, message: ?string, skipped?: bool}
     */
    public function checkSingleUniqueField(Event $event, string $field, string $value, ?int $categoryId = null): array
    {
        $regRules = $event->getRegistrationRules();
        $trimmed = trim($value);

        if ($field === 'email') {
            if (! $regRules['unique_email']) {
                return ['available' => true, 'message' => null, 'skipped' => true];
            }
            if (! filter_var($trimmed, FILTER_VALIDATE_EMAIL)) {
                return ['available' => true, 'message' => null, 'skipped' => true];
            }
            $conflicts = $this->findConflictingUniqueValues($event, $regRules, [], [], [$trimmed]);
            $taken = isset($conflicts['emails'][self::canonicalizeEmail($trimmed)]);

            return [
                'available' => ! $taken,
                'message' => $taken
                    ? 'Email ini sudah terdaftar pada event ini. Satu email hanya dapat digunakan untuk satu tiket.'
                    : null,
            ];
        }

        if ($field === 'phone') {
            if (! $regRules['unique_phone']) {
                return ['available' => true, 'message' => null, 'skipped' => true];
            }
            $digits = (string) preg_replace('/[^0-9]/', '', $trimmed);
            if (strlen($digits) < 10 || strlen($digits) > 15) {
                return ['available' => true, 'message' => null, 'skipped' => true];
            }
            $conflicts = $this->findConflictingUniqueValues($event, $regRules, [], [$trimmed], []);
            $taken = isset($conflicts['phones'][self::canonicalizePhone($trimmed)]);

            return [
                'available' => ! $taken,
                'message' => $taken
                    ? 'No. HP ini sudah terdaftar pada event ini. Satu nomor HP hanya dapat digunakan untuk satu tiket.'
                    : null,
            ];
        }

        if ($field === 'id_card') {
            $canonical = self::canonicalizeIdCard($trimmed);
            if (strlen($canonical) < 5 || $trimmed === '-') {
                return ['available' => true, 'message' => null, 'skipped' => true];
            }
            if ($regRules['unique_id_card']) {
                $conflicts = $this->findConflictingUniqueValues($event, $regRules, [$trimmed], [], []);
                $taken = isset($conflicts['id_cards'][$canonical]);

                return [
                    'available' => ! $taken,
                    'message' => $taken
                        ? 'NIK / ID Card ini sudah terdaftar pada event ini. Satu NIK hanya dapat digunakan untuk satu tiket.'
                        : null,
                ];
            }

            if ($categoryId) {
                $catExists = $event->categories()->where('id', $categoryId)->exists();
                if (! $catExists) {
                    return ['available' => true, 'message' => null, 'skipped' => true];
                }
                $taken = $this->isCategoryIdCardTaken($event, $categoryId, $trimmed);

                return [
                    'available' => ! $taken,
                    'message' => $taken
                        ? 'Nomor identitas ini sudah terdaftar pada kategori yang dipilih.'
                        : null,
                ];
            }

            return ['available' => true, 'message' => null, 'skipped' => true];
        }

        return ['available' => true, 'message' => null, 'skipped' => true];
    }
}
