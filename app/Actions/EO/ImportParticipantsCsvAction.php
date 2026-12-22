<?php

namespace App\Actions\EO;

use App\Jobs\ProcessPaidEventTransaction;
use App\Models\Coupon;
use App\Models\Event;
use App\Models\Participant;
use App\Models\RaceCategory;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImportParticipantsCsvAction
{
    public function execute(Event $event, UploadedFile $file, array $options, User $operator): array
    {
        $dryRun = (bool) ($options['dry_run'] ?? true);
        $sendEmailIfPaid = (bool) ($options['send_email_if_paid'] ?? true);
        $useQueue = (bool) ($options['use_queue'] ?? true);

        $path = $file->getRealPath();
        if (! $path) {
            throw ValidationException::withMessages(['file' => ['File tidak valid.']]);
        }

        $csv = new \SplFileObject($path);
        $csv->setFlags(\SplFileObject::READ_CSV | \SplFileObject::SKIP_EMPTY | \SplFileObject::DROP_NEW_LINE);

        $header = null;
        $rows = [];
        $rowNumber = 0;

        foreach ($csv as $row) {
            $rowNumber++;
            if (! is_array($row)) {
                continue;
            }

            if ($rowNumber === 1) {
                $header = $this->normalizeHeader($row);
                continue;
            }

            if (! $header) {
                break;
            }

            $assoc = $this->rowToAssoc($header, $row);
            if ($this->isEmptyRow($assoc)) {
                continue;
            }

            $assoc['__row_number'] = $rowNumber;
            $rows[] = $assoc;
        }

        if (! $header) {
            throw ValidationException::withMessages(['file' => ['CSV header tidak ditemukan.']]);
        }

        $required = [
            'name',
        ];
        foreach ($required as $col) {
            if (! in_array($col, $header, true)) {
                throw ValidationException::withMessages(['file' => ["Kolom wajib tidak ditemukan: {$col}"]]);
            }
        }

        $defaultCategoryId = (int) ($event->categories()->orderBy('id')->value('id') ?? 0);

        $errors = [];
        $byGroup = [];
        $seenInFile = [];
        $seenBibInFile = [];
        $csvJerseyQuantities = [];

        foreach ($rows as $r) {
            $rn = (int) $r['__row_number'];
            $r = $this->normalizeRow($r);

            $groupKey = (string) ($r['group_key'] ?? '');
            if ($groupKey === '') {
                $groupKey = 'ROW-'.$rn;
            }
            $r['group_key'] = $groupKey;

            $categoryId = (int) ($r['category_id'] ?? 0);
            if ($categoryId <= 0) {
                if ($defaultCategoryId > 0) {
                    $categoryId = $defaultCategoryId;
                } else {
                    $errors[] = $this->err($rn, 'category_id tidak valid dan event belum memiliki kategori.');
                    continue;
                }
            }
            $r['category_id'] = $categoryId;

            $name = (string) ($r['name'] ?? '');
            if ($name === '' || mb_strlen($name) > 255) {
                $errors[] = $this->err($rn, 'name wajib diisi dan maksimal 255 karakter.');
                continue;
            }

            $email = (string) ($r['email'] ?? '');
            if ($email !== '' && (mb_strlen($email) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL))) {
                $errors[] = $this->err($rn, 'email peserta tidak valid atau terlalu panjang.');
                continue;
            }

            $phone = (string) ($r['phone'] ?? '');
            if ($phone !== '' && (! preg_match('/^[0-9]+$/', $phone) || mb_strlen($phone) < 10 || mb_strlen($phone) > 15)) {
                $errors[] = $this->err($rn, 'phone peserta harus angka, min 10 dan max 15 digit.');
                continue;
            }

            $gender = (string) ($r['gender'] ?? '');
            if ($gender !== '' && ! in_array($gender, ['male', 'female'], true)) {
                $errors[] = $this->err($rn, 'gender harus male atau female (atau kosong).');
                continue;
            }
            if ($gender === '') {
                $r['gender'] = null;
            }

            $idCard = (string) ($r['id_card'] ?? '');
            if ($idCard !== '' && mb_strlen($idCard) > 50) {
                $errors[] = $this->err($rn, 'id_card maksimal 50 karakter.');
                continue;
            }

            $address = (string) ($r['address'] ?? '');
            if ($address !== '' && mb_strlen($address) > 500) {
                $errors[] = $this->err($rn, 'address maksimal 500 karakter.');
                continue;
            }

            if ($r['city'] !== '' && mb_strlen((string) $r['city']) > 100) {
                $errors[] = $this->err($rn, 'city maksimal 100 karakter.');
                continue;
            }
            if ($r['province'] !== '' && mb_strlen((string) $r['province']) > 100) {
                $errors[] = $this->err($rn, 'province maksimal 100 karakter.');
                continue;
            }
            if ($r['postal_code'] !== '' && mb_strlen((string) $r['postal_code']) > 20) {
                $errors[] = $this->err($rn, 'postal_code maksimal 20 karakter.');
                continue;
            }
            if ($r['emergency_contact_name'] !== '' && mb_strlen((string) $r['emergency_contact_name']) > 255) {
                $errors[] = $this->err($rn, 'emergency_contact_name maksimal 255 karakter.');
                continue;
            }
            if ($r['emergency_contact_number'] !== '') {
                $ecn = (string) $r['emergency_contact_number'];
                $ecn = preg_replace('/\D+/', '', $ecn);
                if ($ecn === '' || mb_strlen($ecn) < 10 || mb_strlen($ecn) > 15) {
                    $errors[] = $this->err($rn, 'emergency_contact_number harus angka, min 10 dan max 15 digit.');
                    continue;
                }
                $r['emergency_contact_number'] = $ecn;
            }

            if ($r['date_of_birth'] !== '') {
                try {
                    $dob = Carbon::parse((string) $r['date_of_birth']);
                    if (! $dob->isBefore(Carbon::today())) {
                        $errors[] = $this->err($rn, 'date_of_birth harus sebelum hari ini.');
                        continue;
                    }
                } catch (\Throwable $e) {
                    $errors[] = $this->err($rn, 'date_of_birth tidak valid.');
                    continue;
                }
            }

            if ($r['target_time'] !== '') {
                $tt = (string) $r['target_time'];
                if (! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d$/', $tt) || $tt === '00:00:00') {
                    $errors[] = $this->err($rn, 'target_time harus format HH:MM:SS dan bukan 00:00:00.');
                    continue;
                }
            }

            $jsz = strtoupper(trim((string) ($r['jersey_size'] ?? '')));
            if ($jsz === 'XXL') {
                $jsz = '2XL';
            } elseif ($jsz === 'XXXL') {
                $jsz = '3XL';
            }
            if ($event->premium_amenities['jersey']['enabled'] ?? false) {
                if ($jsz === '') {
                    $errors[] = $this->err($rn, 'jersey_size wajib diisi karena official jersey aktif.');
                    continue;
                }
                if (! in_array($jsz, $event->jersey_sizes ?? [])) {
                    $errors[] = $this->err($rn, "jersey_size '{$jsz}' tidak tersedia untuk event ini.");
                    continue;
                }
                $r['jersey_size'] = $jsz;
            } else {
                $r['jersey_size'] = $jsz !== '' ? $jsz : null;
            }

            $bt = strtoupper(trim((string) ($r['blood_type'] ?? '')));
            if ($bt !== '' && ! in_array($bt, ['A', 'B', 'AB', 'O'], true)) {
                $errors[] = $this->err($rn, 'blood_type harus salah satu dari: A, B, AB, O.');
                continue;
            }
            $r['blood_type'] = $bt !== '' ? $bt : null;

            if ($r['bib_number'] !== '') {
                $bib = (string) $r['bib_number'];
                if (mb_strlen($bib) > 20) {
                    $errors[] = $this->err($rn, 'bib_number maksimal 20 karakter.');
                    continue;
                }
                $bibKey = strtolower($bib);
                if (isset($seenBibInFile[$bibKey])) {
                    $errors[] = $this->err($rn, 'Duplikat bib_number di CSV.');
                    continue;
                }
                $seenBibInFile[$bibKey] = true;
                if (Participant::where('bib_number', $bib)->exists()) {
                    $errors[] = $this->err($rn, 'bib_number sudah digunakan.');
                    continue;
                }
            }

            if ($idCard !== '' && $idCard !== '-') {
                $keyInFile = strtolower($idCard).'|'.$categoryId;
                if (isset($seenInFile[$keyInFile])) {
                    $errors[] = $this->err($rn, 'Duplikat id_card + category_id di CSV.');
                    continue;
                }
                $seenInFile[$keyInFile] = true;
            }

            $status = (string) ($r['payment_status'] ?? 'pending');
            $status = strtolower(trim($status));
            if ($status === '') {
                $status = 'pending';
            }
            if (in_array($status, ['settlement', 'capture'], true)) {
                $status = 'paid';
            }
            if (! in_array($status, ['paid', 'pending', 'cod'], true)) {
                $errors[] = $this->err($rn, 'payment_status harus salah satu: paid, pending, cod.');
                continue;
            }
            $r['payment_status'] = $status;

            if (($status === 'paid' || $status === 'cod') && ! empty($r['jersey_size'])) {
                $sz = $r['jersey_size'];
                $csvJerseyQuantities[$sz] = ($csvJerseyQuantities[$sz] ?? 0) + 1;
            }

            $byGroup[$groupKey][] = $r;
        }

        // Count rows without BIB and build allocator only when needed
        $autoAssignedBibCount = 0;
        foreach ($byGroup as $groupItems) {
            foreach ($groupItems as $item) {
                if (($item['bib_number'] ?? '') === '') {
                    $autoAssignedBibCount++;
                }
            }
        }
        $bibAllocator = $autoAssignedBibCount > 0 ? $this->buildBibAllocator($event, $seenBibInFile) : null;

        // Dry-run check for jersey stock quotas
        if ($event->premium_amenities['jersey']['enabled'] ?? false) {
            $jerseyStock = $event->jerseyStock;
            if ($jerseyStock) {
                foreach ($csvJerseyQuantities as $sz => $qty) {
                    $col = strtolower($sz);
                    if (isset($jerseyStock->$col) && $jerseyStock->$col !== null) {
                        $quota = (int) $jerseyStock->$col;
                        $registeredSizeCount = Participant::whereNotNull('jersey_size')
                            ->whereRaw('UPPER(jersey_size) = ?', [$sz])
                            ->whereHas('transaction', function ($q) use ($event) {
                                $q->where('event_id', $event->id)
                                  ->whereIn('payment_status', ['paid', 'cod']);
                            })
                            ->count();

                        $remaining = $quota - $registeredSizeCount;
                        if ($remaining < $qty) {
                            $errors[] = $this->err(1, "Stok jersey ukuran '{$sz}' tidak mencukupi untuk jumlah pendaftaran baru di CSV. Sisa stok: {$remaining}, diminta di CSV: {$qty}.");
                        }
                    }
                }
            }
        }

        $groups = [];
        foreach ($byGroup as $groupKey => $items) {
            $picEmail = null;
            $picName = null;
            $picPhone = null;
            $paymentStatus = null;
            $couponCode = null;

            foreach ($items as $r) {
                $rn = (int) $r['__row_number'];

                $rPicEmail = strtolower(trim((string) ($r['pic_email'] ?? '')));
                $rPicName = trim((string) ($r['pic_name'] ?? ''));
                $rPicPhone = preg_replace('/\D+/', '', (string) ($r['pic_phone'] ?? ''));

                if ($rPicEmail !== '' && (mb_strlen($rPicEmail) > 255 || ! filter_var($rPicEmail, FILTER_VALIDATE_EMAIL))) {
                    $errors[] = $this->err($rn, 'pic_email tidak valid atau terlalu panjang.');
                    continue 2;
                }
                if ($rPicName !== '' && mb_strlen($rPicName) > 255) {
                    $errors[] = $this->err($rn, 'pic_name maksimal 255 karakter.');
                    continue 2;
                }
                if ($rPicPhone !== '' && (! preg_match('/^[0-9]+$/', $rPicPhone) || mb_strlen($rPicPhone) < 10 || mb_strlen($rPicPhone) > 15)) {
                    $errors[] = $this->err($rn, 'pic_phone harus angka, min 10 dan max 15 digit.');
                    continue 2;
                }

                $rStatus = (string) ($r['payment_status'] ?? 'pending');
                $rCoupon = trim((string) ($r['coupon_code'] ?? ''));

                if ($picEmail === null) {
                    $picEmail = $rPicEmail;
                    $picName = $rPicName;
                    $picPhone = $rPicPhone;
                    $paymentStatus = $rStatus;
                    $couponCode = $rCoupon;
                } else {
                    if ($picEmail !== $rPicEmail || $picName !== $rPicName || $picPhone !== $rPicPhone) {
                        $errors[] = $this->err($rn, 'Dalam 1 group_key, PIC harus konsisten (pic_name/email/phone).');
                        continue 2;
                    }
                    if ($paymentStatus !== $rStatus) {
                        $errors[] = $this->err($rn, 'Dalam 1 group_key, payment_status harus sama.');
                        continue 2;
                    }
                    if ($couponCode !== $rCoupon) {
                        $errors[] = $this->err($rn, 'Dalam 1 group_key, coupon_code harus sama.');
                        continue 2;
                    }
                }
            }

            $groups[] = [
                'group_key' => $groupKey,
                'pic_name' => $picName !== '' ? $picName : (string) ($operator->name ?: 'Import CSV'),
                'pic_email' => $picEmail,
                'pic_phone' => $picPhone,
                'payment_status' => $paymentStatus,
                'coupon_code' => $couponCode,
                'items' => $items,
            ];
        }

        if ($dryRun) {
            return [
                'success' => count($errors) === 0,
                'dry_run' => true,
                'summary' => [
                    'rows' => count($rows),
                    'groups' => count($groups),
                    'errors' => count($errors),
                    'auto_assigned_bib' => $autoAssignedBibCount,
                    'created_transactions' => 0,
                    'created_participants' => 0,
                    'emailed_paid' => 0,
                ],
                'errors' => $errors,
            ];
        }

        $createdTransactions = 0;
        $createdParticipants = 0;
        $emailedPaid = 0;
        $skippedExisting = 0;
        $assignedAutoBib = 0;

        foreach ($groups as $g) {
            $coupon = null;
            if (! empty($g['coupon_code'])) {
                $coupon = Coupon::query()
                    ->where('event_id', $event->id)
                    ->where('code', $g['coupon_code'])
                    ->first();
                if (! $coupon) {
                    foreach ($g['items'] as $it) {
                        $errors[] = $this->err((int) $it['__row_number'], 'coupon_code tidak ditemukan untuk event ini.');
                    }
                    continue;
                }
            }

            $items = $g['items'];
            $categoryIds = collect($items)->map(fn ($r) => (int) $r['category_id'])->unique()->values()->all();
            sort($categoryIds);

            try {
                $transaction = DB::transaction(function () use ($event, $operator, $g, $items, $categoryIds, $coupon, $seenBibInFile, &$createdParticipants, &$skippedExisting, &$bibAllocator, &$assignedAutoBib) {
                    $categories = RaceCategory::query()
                        ->whereIn('id', $categoryIds)
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                    foreach ($categoryIds as $cid) {
                        $cat = $categories->get($cid);
                        if (! $cat || (int) $cat->event_id !== (int) $event->id) {
                            throw ValidationException::withMessages(['file' => ["Kategori tidak valid untuk event ini: {$cid}"]]);
                        }
                    }

                    $effectivePaidStatus = in_array($g['payment_status'], ['paid', 'cod'], true) ? $g['payment_status'] : 'pending';
                    $countsForQuota = $effectivePaidStatus === 'paid' || $effectivePaidStatus === 'cod';

                    if ($countsForQuota) {
                        $quantities = [];
                        foreach ($items as $r) {
                            $cid = (int) $r['category_id'];
                            $quantities[$cid] = ($quantities[$cid] ?? 0) + 1;
                        }

                        foreach ($quantities as $cid => $qty) {
                            $cat = $categories->get($cid);
                            $registered = Participant::where('race_category_id', $cid)
                                ->whereHas('transaction', function ($q) {
                                    $q->whereIn('payment_status', ['paid', 'cod']);
                                })
                                ->count();

                            if ($cat->quota && ($registered + $qty) > $cat->quota) {
                                throw ValidationException::withMessages(['file' => ["Kuota kategori '{$cat->name}' tidak mencukupi."]]);
                            }
                        }
                    }

                    // Check jersey stock quota in transaction
                    if ($countsForQuota && ($event->premium_amenities['jersey']['enabled'] ?? false)) {
                        $jerseyQuantities = [];
                        foreach ($items as $r) {
                            if (! empty($r['jersey_size'])) {
                                $sz = strtoupper(trim($r['jersey_size']));
                                $jerseyQuantities[$sz] = ($jerseyQuantities[$sz] ?? 0) + 1;
                            }
                        }

                        if (! empty($jerseyQuantities)) {
                            $jerseyStock = $event->jerseyStock()->lockForUpdate()->first();
                            if ($jerseyStock) {
                                foreach ($jerseyQuantities as $sz => $qty) {
                                    $col = strtolower($sz);
                                    if (isset($jerseyStock->$col) && $jerseyStock->$col !== null) {
                                        $quota = (int) $jerseyStock->$col;

                                        $registeredSizeCount = Participant::whereNotNull('jersey_size')
                                            ->whereRaw('UPPER(jersey_size) = ?', [$sz])
                                            ->whereHas('transaction', function ($q) use ($event) {
                                                $q->where('event_id', $event->id)
                                                  ->whereIn('payment_status', ['paid', 'cod']);
                                            })
                                            ->count();

                                        if (($registeredSizeCount + $qty) > $quota) {
                                            throw ValidationException::withMessages(['file' => ["Stok jersey ukuran '{$sz}' tidak mencukupi untuk pendaftaran baru."]]);
                                        }
                                    }
                                }
                            }
                        }
                    }

                    $totalOriginal = 0;
                    $participantPayloads = [];
                    foreach ($items as $r) {
                        $cid = (int) $r['category_id'];
                        $cat = $categories->get($cid);

                        $idCard = (string) $r['id_card'];
                        if ($idCard !== '' && $idCard !== '-') {
                            $already = Participant::where('race_category_id', $cid)
                                ->where('id_card', $idCard)
                                ->whereHas('transaction', function ($q) use ($event) {
                                    $q->where('event_id', $event->id);
                                })
                                ->exists();
                            if ($already) {
                                $skippedExisting++;
                                continue;
                            }
                        }

                        $priceInfo = $this->getCategoryPrice($cat);
                        $price = (int) ($priceInfo['price'] ?? 0);
                        $priceType = (string) ($priceInfo['type'] ?? 'regular');

                        $totalOriginal += $price;

                        $bibNumber = $r['bib_number'] !== '' ? (string) $r['bib_number'] : null;
                        if ($bibNumber === null) {
                            if ($bibAllocator === null) {
                                $bibAllocator = $this->buildBibAllocator($event, $seenBibInFile);
                            }
                            $bibNumber = $this->allocateNextAvailableBib($bibAllocator);
                            $assignedAutoBib++;
                        }

                        $participantPayloads[] = [
                            'race_category_id' => $cid,
                            'name' => (string) $r['name'],
                            'gender' => $r['gender'] !== '' ? $r['gender'] : null,
                            'phone' => $r['phone'] !== '' ? (string) $r['phone'] : '-',
                            'email' => $r['email'] !== '' ? (string) $r['email'] : '-',
                            'id_card' => $idCard !== '' ? $idCard : '-',
                            'address' => $r['address'] !== '' ? (string) $r['address'] : null,
                            'city' => $r['city'] !== '' ? (string) $r['city'] : null,
                            'province' => $r['province'] !== '' ? (string) $r['province'] : null,
                            'postal_code' => $r['postal_code'] !== '' ? (string) $r['postal_code'] : null,
                            'emergency_contact_name' => $r['emergency_contact_name'] !== '' ? (string) $r['emergency_contact_name'] : null,
                            'emergency_contact_number' => $r['emergency_contact_number'] !== '' ? (string) $r['emergency_contact_number'] : null,
                            'date_of_birth' => $r['date_of_birth'] !== '' ? (string) $r['date_of_birth'] : null,
                            'target_time' => $r['target_time'] !== '' ? (string) $r['target_time'] : null,
                            'jersey_size' => $r['jersey_size'] !== '' ? (string) $r['jersey_size'] : null,
                            'blood_type' => $r['blood_type'],
                            'bib_number' => $bibNumber,
                            'photo' => null,
                            'addons' => [],
                            'status' => 'pending',
                            'is_picked_up' => false,
                            'price_type' => $priceType,
                            'event_package_id' => null,
                        ];
                    }

                    if (count($participantPayloads) === 0) {
                        return null;
                    }

                    $discountAmount = 0;
                    if ($coupon) {
                        $discountAmount = $coupon->applyDiscount($totalOriginal);
                    }

                    $finalAmount = max(0, (int) $totalOriginal - (int) $discountAmount);

                    $paymentStatus = $g['payment_status'];
                    $paidAt = null;
                    if ($paymentStatus === 'paid') {
                        $paidAt = now();
                    }

                    $transaction = Transaction::create([
                        'event_id' => $event->id,
                        'user_id' => $operator->id,
                        'pic_data' => [
                            'name' => $g['pic_name'],
                            'email' => $g['pic_email'],
                            'phone' => $g['pic_phone'],
                            'manual_entry' => true,
                            'import_csv' => true,
                            'group_key' => $g['group_key'],
                            'send_whatsapp' => false,
                        ],
                        'total_original' => $totalOriginal,
                        'coupon_id' => $coupon?->id,
                        'discount_amount' => (int) $discountAmount,
                        'admin_fee' => ($event->platform_fee ?? 0) * count($participantPayloads),
                        'final_amount' => $finalAmount,
                        'payment_status' => $paymentStatus,
                        'paid_at' => $paidAt,
                        'payment_gateway' => 'manual_csv',
                        'payment_channel' => 'manual_csv',
                        'unique_code' => 0,
                    ]);

                    foreach ($participantPayloads as $payload) {
                        $payload['transaction_id'] = $transaction->id;
                        Participant::create($payload);
                        $createdParticipants++;
                    }

                    return $transaction;
                }, 3);

                if (! $transaction) {
                    continue;
                }

                $createdTransactions++;

                if ($sendEmailIfPaid && $transaction->payment_status === 'paid') {
                    $hasValidEmail = filter_var($g['pic_email'], FILTER_VALIDATE_EMAIL)
                        || collect($g['items'])->contains(fn ($it) => filter_var($it['email'] ?? '', FILTER_VALIDATE_EMAIL));
                    if ($hasValidEmail) {
                        if ($useQueue) {
                            ProcessPaidEventTransaction::dispatch($transaction);
                        } else {
                            ProcessPaidEventTransaction::dispatchSync($transaction);
                        }
                        $emailedPaid++;
                    }
                }
            } catch (ValidationException $e) {
                foreach ($g['items'] as $it) {
                    $errors[] = $this->err((int) $it['__row_number'], implode(' ', $e->errors()['file'] ?? ['Gagal import group.']));
                }
            } catch (\Throwable $e) {
                foreach ($g['items'] as $it) {
                    $errors[] = $this->err((int) $it['__row_number'], 'Gagal import group: '.$e->getMessage());
                }
            }
        }

        return [
            'success' => count($errors) === 0,
            'dry_run' => false,
            'summary' => [
                'rows' => count($rows),
                'groups' => count($groups),
                'errors' => count($errors),
                'auto_assigned_bib' => $assignedAutoBib,
                'created_transactions' => $createdTransactions,
                'created_participants' => $createdParticipants,
                'emailed_paid' => $emailedPaid,
                'skipped_existing' => $skippedExisting,
            ],
            'errors' => $errors,
        ];
    }

    /**
     * Build a gap-filling BIB allocator matching the event's dominant prefix/padding format.
     * Pre-loads used BIBs globally for that prefix and reserves all explicitly filled CSV BIBs.
     */
    private function buildBibAllocator(Event $event, array $seenBibInFile): array
    {
        $eventBibs = Participant::query()
            ->whereHas('transaction', fn ($q) => $q->where('event_id', $event->id))
            ->whereNotNull('bib_number')
            ->where('bib_number', '!=', '')
            ->pluck('bib_number');

        $patterns = [];
        foreach ($eventBibs as $bib) {
            if (! preg_match('/^(.*?)(\d+)\s*$/', (string) $bib, $m)) {
                continue;
            }
            $prefix = $m[1];
            $width = strlen($m[2]);
            $key = $prefix . '|' . $width;
            $patterns[$key] = [
                'prefix' => $prefix,
                'width' => $width,
                'count' => ($patterns[$key]['count'] ?? 0) + 1,
            ];
        }

        if (! empty($patterns)) {
            usort($patterns, fn ($a, $b) => $b['count'] <=> $a['count']);
            $chosen = $patterns[0];
            $prefix = (string) $chosen['prefix'];
            $width = (int) $chosen['width'];
        } else {
            $eventCode = strtoupper(Str::limit(Str::slug($event->name, ''), 10, ''));
            $year = $event->start_at ? $event->start_at->format('Y') : date('Y');
            $prefix = $eventCode . '-' . $year . '-';
            $width = 4;
        }

        $usedBibsLower = $seenBibInFile;
        $existingQuery = Participant::query()
            ->whereNotNull('bib_number')
            ->where('bib_number', '!=', '');

        if ($prefix !== '') {
            $escapedPrefix = addcslashes($prefix, '%_\\');
            $existingQuery->where('bib_number', 'like', $escapedPrefix . '%');
        }

        foreach ($existingQuery->pluck('bib_number') as $existingBib) {
            $usedBibsLower[strtolower(trim((string) $existingBib))] = true;
        }

        return [
            'prefix' => $prefix,
            'width' => max(1, $width),
            'cursor' => 1,
            'used' => $usedBibsLower,
        ];
    }

    /**
     * Find and reserve the smallest unused BIB number (filling gaps first).
     */
    private function allocateNextAvailableBib(array &$allocator): string
    {
        $prefix = $allocator['prefix'];
        $width = $allocator['width'];
        $num = $allocator['cursor'];

        while (true) {
            $candidate = $prefix . str_pad((string) $num, $width, '0', STR_PAD_LEFT);
            $key = strtolower($candidate);
            $num++;

            if (isset($allocator['used'][$key])) {
                continue;
            }

            if (Participant::where('bib_number', $candidate)->exists()) {
                $allocator['used'][$key] = true;
                continue;
            }

            $allocator['used'][$key] = true;
            $allocator['cursor'] = $num;

            return $candidate;
        }
    }

    private function normalizeHeader(array $row): array
    {
        return collect($row)->map(function ($v) {
            $v = (string) $v;
            $v = preg_replace('/^\xEF\xBB\xBF/', '', $v);
            $v = strtolower(trim($v));
            $v = str_replace([' ', '-', '__'], ['_', '_', '_'], $v);
            $v = preg_replace('/[^a-z0-9_]/', '', $v);
            return $v;
        })->filter()->values()->all();
    }

    private function rowToAssoc(array $header, array $row): array
    {
        $out = [];
        foreach ($header as $i => $k) {
            $out[$k] = isset($row[$i]) ? (string) $row[$i] : '';
        }
        return $out;
    }

    private function isEmptyRow(array $assoc): bool
    {
        foreach ($assoc as $k => $v) {
            if (trim((string) $v) !== '') {
                return false;
            }
        }
        return true;
    }

    private function normalizeRow(array $r): array
    {
        $r = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $r);
        $r['email'] = strtolower(trim((string) ($r['email'] ?? '')));
        $r['phone'] = preg_replace('/\D+/', '', (string) ($r['phone'] ?? ''));
        $r['gender'] = strtolower(trim((string) ($r['gender'] ?? '')));
        $r['name'] = trim((string) ($r['name'] ?? ''));
        $r['address'] = trim((string) ($r['address'] ?? ''));
        $r['coupon_code'] = trim((string) ($r['coupon_code'] ?? ''));

        foreach (['group_key', 'pic_name', 'pic_email', 'pic_phone', 'category_id', 'id_card', 'payment_status', 'city', 'province', 'postal_code', 'emergency_contact_name', 'emergency_contact_number', 'date_of_birth', 'target_time', 'jersey_size', 'blood_type', 'bib_number'] as $k) {
            if (! array_key_exists($k, $r)) {
                $r[$k] = '';
            } else {
                $r[$k] = trim((string) $r[$k]);
            }
        }

        if ($r['date_of_birth'] !== '') {
            try {
                $r['date_of_birth'] = Carbon::parse($r['date_of_birth'])->format('Y-m-d');
            } catch (\Throwable $e) {
                $r['date_of_birth'] = '';
            }
        }

        return $r;
    }

    private function err(int $rowNumber, string $message): array
    {
        return ['row' => $rowNumber, 'message' => $message];
    }

    private function getCategoryPrice(RaceCategory $category): array
    {
        $now = now();
        $early = (int) ($category->price_early ?? 0);
        $regular = (int) ($category->price_regular ?? 0);
        $late = (int) ($category->price_late ?? 0);

        if ($early > 0) {
            $isEarlyValid = true;

            if ($category->early_bird_end_at && $now->greaterThan($category->early_bird_end_at)) {
                $isEarlyValid = false;
            }

            if ($isEarlyValid && $category->early_bird_quota) {
                $earlySold = Participant::where('race_category_id', $category->id)
                    ->where('price_type', 'early')
                    ->whereHas('transaction', function ($q) {
                        $q->whereIn('payment_status', ['pending', 'paid', 'cod']);
                    })
                    ->count();

                if ($earlySold >= $category->early_bird_quota) {
                    $isEarlyValid = false;
                }
            }

            if ($isEarlyValid) {
                return ['price' => $early, 'type' => 'early'];
            }
        }

        if ($late > 0 && $regular === 0) {
            return ['price' => $late, 'type' => 'late'];
        }

        return ['price' => $regular, 'type' => 'regular'];
    }
}
