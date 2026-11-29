<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Transaction;
use App\Services\MidtransService;
use Illuminate\Http\Request;

class EventPaymentRecoveryController extends Controller
{
    public function show(string $slug)
    {
        $event = Event::query()->where('slug', $slug)->firstOrFail();

        $autoTransactions = [];
        $userPhone = null;

        if (auth()->check()) {
            $user = auth()->user();
            $userPhone = $user->phone;

            // Find pending transactions for this user for this event
            $txs = Transaction::query()
                ->where('event_id', $event->id)
                ->where('payment_status', 'pending')
                ->where(function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                          ->orWhereHas('participants', function ($q) use ($user) {
                              $q->where('email', $user->email);
                          });
                })
                ->orderByDesc('id')
                ->get();

            foreach ($txs as $tx) {
                $autoTransactions[] = $this->serializeTransaction($tx, true);
            }
        }

        return view('events.continue-payment', [
            'event' => $event,
            'autoTransactions' => $autoTransactions,
            'userPhone' => $userPhone,
        ]);
    }

    public function pending(Request $request, string $slug)
    {
        $event = Event::query()->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'phone' => 'required|string|min:6|max:32',
            'transaction_id' => 'nullable|max:32',
        ]);

        $normalizedPhone = $this->normalizePhone($validated['phone']);

        if ($normalizedPhone === '') {
            return response()->json([
                'success' => false,
                'message' => 'Nomor HP tidak valid.',
            ], 422);
        }

        if (! empty($validated['transaction_id'])) {
            $tx = Transaction::query()
                ->where('event_id', $event->id)
                ->where('payment_gateway', 'midtrans')
                ->where('payment_status', 'pending')
                ->where('id', $validated['transaction_id'])
                ->first();

            if (! $tx) {
                return response()->json([
                    'success' => true,
                    'transactions' => [],
                ]);
            }

            if (! $this->phoneMatchesTransaction($normalizedPhone, $tx)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak cocok.',
                ], 403);
            }

            return response()->json([
                'success' => true,
                'transactions' => [$this->serializeTransaction($tx)],
            ]);
        }

        $candidates = Transaction::query()
            ->where('event_id', $event->id)
            ->where('payment_gateway', 'midtrans')
            ->where('payment_status', 'pending')
            ->where('created_at', '>=', now()->subDays(30))
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $matches = [];
        foreach ($candidates as $tx) {
            if ($this->phoneMatchesTransaction($normalizedPhone, $tx)) {
                $matches[] = $this->serializeTransaction($tx);
            }
        }

        return response()->json([
            'success' => true,
            'transactions' => array_slice($matches, 0, 10),
        ]);
    }

    public function status(Request $request, string $slug, string $transaction, MidtransService $midtransService)
    {
        \Log::info("Payment Status Check: Slug={$slug}, TransactionID={$transaction}, Phone={$request->input('phone')}, Type={$request->input('type')}");

        // Handle Support Transaction
        if ($request->input('type') === 'support') {
            $support = \App\Models\ParticipantSupport::find($transaction);
            
            if (!$support) {
                return response()->json(['success' => false, 'message' => 'Data dukungan tidak ditemukan.'], 404);
            }

            $validated = $request->validate([
                'phone' => 'required|string|min:6|max:32',
            ]);

            $normalizedInput = $this->normalizePhone($validated['phone']);
            $normalizedSupport = $this->normalizePhone($support->supporter_phone);

            if ($normalizedInput !== $normalizedSupport) {
                return response()->json(['success' => false, 'message' => 'Data tidak cocok.'], 403);
            }

            return response()->json([
                'success' => true,
                'transaction' => [
                    'id' => $support->id,
                    'payment_status' => $support->status,
                    'payment_gateway' => $support->payment_method,
                    'final_amount' => $support->nominal,
                ]
            ]);
        }

        $event = Event::query()->where('slug', $slug)->first();
        if (! $event) {
            \Log::warning("Payment Status Check: Event not found for slug {$slug}");

            return response()->json(['success' => false, 'message' => 'Event tidak ditemukan.'], 404);
        }

        $tx = is_numeric($transaction)
            ? Transaction::find($transaction)
            : Transaction::where('public_ref', $transaction)->first();

        if (! $tx) {
            \Log::warning("Payment Status Check: Transaction {$transaction} not found");

            return response()->json(['success' => false, 'message' => 'Transaksi tidak ditemukan.'], 404);
        }

        // Use loose comparison to handle string/int mismatch
        if ($tx->event_id != $event->id) {
            \Log::warning("Payment Status Check: Transaction {$transaction} belongs to event {$tx->event_id} (".gettype($tx->event_id)."), not {$event->id} (".gettype($event->id).')');

            return response()->json([
                'success' => false,
                'message' => 'Transaksi tidak valid untuk event ini.',
                'debug' => [
                    'url_slug' => $slug,
                    'event_id_from_slug' => $event->id,
                    'transaction_id' => $transaction,
                    'transaction_event_id' => $tx->event_id,
                ],
            ], 404);
        }

        $validated = $request->validate([
            'phone' => 'required|string|min:6|max:32',
        ]);

        $normalizedPhone = $this->normalizePhone($validated['phone']);
        if (! $this->phoneMatchesTransaction($normalizedPhone, $tx)) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak cocok.',
            ], 403);
        }

        if (($tx->payment_gateway ?? null) === 'moota') {
            return response()->json([
                'success' => true,
                'transaction' => $this->serializeTransaction($tx),
            ]);
        }

        if (($tx->payment_gateway ?? null) !== 'midtrans') {
            return response()->json([
                'success' => false,
                'message' => 'Gateway tidak valid.',
            ], 409);
        }

        if (! $tx->midtrans_order_id) {
            return response()->json([
                'success' => true,
                'transaction' => $this->serializeTransaction($tx),
            ]);
        }

        $mode = $tx->midtrans_mode ? (string) $tx->midtrans_mode : null;
        $result = $midtransService->checkTransactionStatus($tx->midtrans_order_id, $mode);
        
        if (! ($result['success'] ?? false)) {
            $msg = $result['message'] ?? 'Unknown error';
            
            // Log detailed error for debugging
            \Log::error("Midtrans Status Check Failed", [
                'transaction_id' => $tx->id,
                'midtrans_order_id' => $tx->midtrans_order_id,
                'mode' => $mode,
                'server_key_prefix' => substr(config('midtrans.server_key'), 0, 6) . '...',
                'error' => $msg
            ]);

            // If transaction doesn't exist at Midtrans (404), reset it so user can retry
            if (str_contains($msg, '404') || str_contains($msg, "doesn't exist")) {
                \Log::info("Resetting transaction {$tx->id} due to 404 at Midtrans");
                $tx->update([
                    'snap_token' => null, 
                    'midtrans_order_id' => null,
                ]);

                return response()->json([
                    'success' => true,
                    'transaction' => $this->serializeTransaction($tx->fresh()),
                    'message' => 'Sesi pembayaran kadaluarsa atau tidak ditemukan di Midtrans. Sesi telah di-reset, silakan klik Lanjutkan Pembayaran lagi.',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $msg ?? 'Gagal mengecek status.',
            ], 400);
        }

        $midtransStatus = (string) ($result['status']->transaction_status ?? '');
        $internal = $this->mapMidtransStatusToInternal($midtransStatus);

        if (($tx->payment_status ?? null) === 'paid') {
            $tx->update([
                'midtrans_transaction_status' => $midtransStatus,
            ]);
        } elseif ($internal !== null) {
            $tx->update([
                'payment_status' => $internal,
                'midtrans_transaction_status' => $midtransStatus,
                'paid_at' => $internal === 'paid' ? now() : $tx->paid_at,
            ]);
        } else {
            $tx->update([
                'midtrans_transaction_status' => $midtransStatus,
            ]);
        }

        return response()->json([
            'success' => true,
            'transaction' => $this->serializeTransaction($tx->fresh()),
        ]);
    }

    public function resume(Request $request, string $slug, string $transaction, MidtransService $midtransService)
    {
        $event = Event::query()->where('slug', $slug)->firstOrFail();

        $tx = is_numeric($transaction)
            ? Transaction::find($transaction)
            : Transaction::where('public_ref', $transaction)->first();

        if (! $tx) {
            return response()->json(['success' => false, 'message' => 'Transaksi tidak ditemukan.'], 404);
        }

        if ($tx->event_id != $event->id) {
            return response()->json(['success' => false, 'message' => 'Transaksi tidak valid untuk event ini.'], 404);
        }

        $validated = $request->validate([
            'phone' => 'required|string|min:6|max:32',
        ]);

        $normalizedPhone = $this->normalizePhone($validated['phone']);
        if (! $this->phoneMatchesTransaction($normalizedPhone, $tx)) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak cocok.',
            ], 403);
        }

        if (($tx->payment_gateway ?? null) !== 'midtrans') {
            return response()->json([
                'success' => false,
                'message' => 'Gateway tidak valid.',
            ], 409);
        }

        if (($tx->payment_status ?? null) !== 'pending') {
            return response()->json([
                'success' => true,
                'transaction' => $this->serializeTransaction($tx),
                'snap_token' => null,
                'message' => 'Transaksi tidak dalam status pending.',
            ]);
        }

        if ($tx->final_amount <= 0) {
            $tx->update([
                'payment_status' => 'paid',
                'paid_at' => now(),
            ]);

            \App\Jobs\ProcessPaidEventTransaction::dispatch($tx);
            app(\App\Services\EventRegistrationEmailDispatcher::class)->dispatch($tx);

            return response()->json([
                'success' => true,
                'transaction' => $this->serializeTransaction($tx->fresh()),
                'snap_token' => null,
                'message' => 'Pembayaran berhasil dikonfirmasi secara gratis.',
            ]);
        }

        if (! $tx->snap_token) {
            try {
                $tx->load(['participants.category']);
                $snapResult = $midtransService->createEventTransaction($tx);

                if ($snapResult['success']) {
                    $tx->update([
                        'snap_token' => $snapResult['snap_token'],
                        'midtrans_order_id' => $snapResult['order_id'],
                        'midtrans_mode' => $snapResult['midtrans_mode'] ?? 'production',
                    ]);
                    $tx->refresh();
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'Gagal membuat token pembayaran: '.($snapResult['message'] ?? 'Unknown error'),
                    ], 500);
                }
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan saat membuat token: '.$e->getMessage(),
                ], 500);
            }
        }

        return response()->json([
            'success' => true,
            'transaction' => $this->serializeTransaction($tx),
            'snap_token' => $tx->snap_token,
        ]);
    }

    public function ticket(Request $request, string $slug, string $transaction)
    {
        $event = Event::query()->where('slug', $slug)->firstOrFail();

        $tx = is_numeric($transaction)
            ? Transaction::find($transaction)
            : Transaction::where('public_ref', $transaction)->first();

        if (! $tx) {
            return response()->json(['success' => false, 'message' => 'Transaksi tidak ditemukan.'], 404);
        }

        if ($tx->event_id != $event->id) {
            return response()->json(['success' => false, 'message' => 'Transaksi tidak valid untuk event ini.'], 404);
        }

        $validated = $request->validate([
            'phone' => 'required|string|min:6|max:32',
        ]);

        $normalizedPhone = $this->normalizePhone($validated['phone']);
        if (! $this->phoneMatchesTransaction($normalizedPhone, $tx)) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak cocok.',
            ], 403);
        }

        $paymentStatus = (string) ($tx->payment_status ?? 'pending');
        $paymentGateway = (string) ($tx->payment_gateway ?? '');
        if ($paymentStatus !== 'paid' && $paymentGateway !== 'cod') {
            return response()->json([
                'success' => false,
                'message' => 'E-ticket belum tersedia. Status pembayaran: '.$paymentStatus,
            ], 409);
        }

        $tx->load(['participants.category']);

        $requiresApproval = ! empty($event->premium_amenities['requires_approval']) || $paymentGateway === 'cod';
        if ($requiresApproval && $tx->participants->where('isApproved', 1)->isEmpty()) {
            return response()->json([
                'success' => false,
                'pending_approval' => true,
                'message' => 'E-ticket belum tersedia karena pendaftaran sedang menunggu persetujuan (approval) panitia EO.',
            ], 409);
        }

        $eligibleParticipants = $requiresApproval
            ? $tx->participants->filter(fn ($p) => (int) ($p->isApproved ?? 0) === 1)->values()
            : $tx->participants;

        $participants = $eligibleParticipants->map(function ($p) {
            return [
                'participant_name' => (string) ($p->name ?? ''),
                'jersey_size_label' => (string) ($p->jersey_size ?? ''),
                'category_label' => (string) ($p->category->name ?? ''),
                'phone' => (string) ($p->phone ?? ''),
                'id_card' => (string) ($p->id_card ?? ''),
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'registration_id' => $tx->public_ref,
            'participants' => $participants,
        ]);
    }

    private function mapMidtransStatusToInternal(string $status): ?string
    {
        $s = strtolower(trim($status));

        if (in_array($s, ['settlement', 'capture'], true)) {
            return 'paid';
        }

        if ($s === 'pending') {
            return 'pending';
        }

        if (in_array($s, ['deny', 'expire', 'cancel'], true)) {
            return 'failed';
        }

        return null;
    }

    private function serializeTransaction(Transaction $tx, bool $includeRawPhone = false): array
    {
        $pic = is_array($tx->pic_data) ? $tx->pic_data : [];
        $name = (string) ($pic['name'] ?? '');
        $phone = (string) ($pic['phone'] ?? '');

        $participants = [];
        if (\Schema::hasTable('participants')) {
            // Ensure participants relation is loaded if not already
            if (! $tx->relationLoaded('participants')) {
                $tx->load(['participants.category']);
            }

            foreach ($tx->participants as $p) {
                $participants[] = [
                    'name' => $p->name,
                    'category' => $p->category->name ?? null,
                ];
            }
        }

        $data = [
            'id' => $tx->id,
            'public_ref' => $tx->public_ref ?? null,
            'pic_name' => $name !== '' ? $name : null,
            'pic_phone_masked' => $this->maskPhone($phone),
            'final_amount' => (float) ($tx->final_amount ?? 0),
            'payment_status' => $tx->payment_status,
            'midtrans_transaction_status' => $tx->midtrans_transaction_status,
            'created_at' => optional($tx->created_at)->toISOString(),
            'participants' => $participants,
        ];

        if ($includeRawPhone) {
            $data['pic_phone_raw'] = $phone;
        }

        return $data;
    }

    private function maskPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if ($digits === '') {
            return '';
        }

        $len = strlen($digits);
        if ($len <= 6) {
            return str_repeat('*', max(0, $len - 2)).substr($digits, -2);
        }

        return substr($digits, 0, 2).str_repeat('*', $len - 6).substr($digits, -4);
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if (! is_string($digits) || $digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return $digits;
    }

    private function phoneMatchesTransaction(string $normalizedPhone, Transaction $tx): bool
    {
        $pic = is_array($tx->pic_data) ? $tx->pic_data : [];
        $stored = (string) ($pic['phone'] ?? '');
        $storedNormalized = $this->normalizePhone($stored);
        if ($storedNormalized === '') {
            return false;
        }

        return $storedNormalized === $normalizedPhone;
    }
}
