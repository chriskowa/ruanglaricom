<?php

namespace App\Services;

use App\Models\MembershipTransaction;
use App\Models\Notification;
use App\Models\Transaction as EventTransaction;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTopup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config as MidtransConfig;
use Midtrans\CoreApi;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransService
{
    public function __construct()
    {
        // Set Midtrans configuration
        MidtransConfig::$serverKey = config('midtrans.server_key');
        MidtransConfig::$isProduction = config('midtrans.is_production');
        MidtransConfig::$isSanitized = true;
        MidtransConfig::$is3ds = true;
    }

    private function configureForMode(string $mode): void
    {
        if ($mode === 'sandbox') {
            $serverKey = (string) config('midtrans.server_key_sandbox');
            if ($serverKey === '') {
                throw new \RuntimeException('MIDTRANS_SERVER_KEY_SANDBOX belum diatur.');
            }
            MidtransConfig::$serverKey = $serverKey;
            MidtransConfig::$isProduction = false;

            return;
        }

        $serverKey = (string) config('midtrans.server_key');
        if ($serverKey === '') {
            throw new \RuntimeException('MIDTRANS_SERVER_KEY belum diatur.');
        }
        MidtransConfig::$serverKey = $serverKey;
        MidtransConfig::$isProduction = true;
    }

    private function resolveEventMode(EventTransaction $transaction): string
    {
        $event = $transaction->event;
        $value = is_object($event) ? ($event->payment_config['midtrans_demo_mode'] ?? null) : null;

        $demo = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;

        if ($demo || ! config('midtrans.is_production')) {
            return 'sandbox';
        }

        $serverKey = (string) config('midtrans.server_key');
        if (str_starts_with($serverKey, 'SB-Mid-')) {
            return 'sandbox';
        }

        return 'production';
    }

    /**
     * Create top-up transaction
     */
    public function createTopupTransaction(User $user, float $amount): array
    {
        // Create wallet topup record
        $topup = WalletTopup::create([
            'user_id' => $user->id,
            'amount' => $amount,
            'payment_method' => config('midtrans.testing_mode') ? 'testing' : 'midtrans',
            'status' => 'pending',
        ]);

        // Testing mode: Auto approve payment
        if (config('midtrans.testing_mode')) {
            $orderId = 'TEST-'.$topup->id.'-'.time();

            // Update topup as paid immediately
            $topup->update([
                'midtrans_order_id' => $orderId,
                'midtrans_transaction_status' => 'settlement',
                'status' => 'success',
            ]);

            // Add balance to user wallet
            if ($user->wallet) {
                $balanceBefore = $user->wallet->balance;
                $user->wallet->increment('balance', $amount);
                $balanceAfter = $user->wallet->balance;

                // Create wallet transaction record
                $user->wallet->transactions()->create([
                    'type' => 'deposit',
                    'amount' => $amount,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'status' => 'completed',
                    'description' => 'Top up via Testing Mode',
                    'reference_id' => $topup->id,
                    'reference_type' => WalletTopup::class,
                    'metadata' => [
                        'testing_mode' => true,
                        'order_id' => $orderId,
                    ],
                    'processed_at' => now(),
                ]);

                Notification::create([
                    'user_id' => $user->id,
                    'type' => 'wallet_deposit',
                    'title' => 'Topup Berhasil',
                    'message' => 'Topup Rp '.number_format($amount, 0, ',', '.').' berhasil masuk ke wallet.',
                    'reference_type' => WalletTopup::class,
                    'reference_id' => $topup->id,
                    'is_read' => false,
                ]);

                $adminIds = User::query()->where('role', 'admin')->pluck('id');
                foreach ($adminIds as $adminId) {
                    Notification::create([
                        'user_id' => $adminId,
                        'type' => 'wallet_deposit',
                        'title' => 'Deposit Masuk (Topup)',
                        'message' => ($user->name ?? 'User').' topup Rp '.number_format($amount, 0, ',', '.').' (Testing Mode).',
                        'reference_type' => WalletTopup::class,
                        'reference_id' => $topup->id,
                        'is_read' => false,
                    ]);
                }
            }

            return [
                'success' => true,
                'snap_token' => null, // No snap token in testing mode
                'topup_id' => $topup->id,
                'order_id' => $orderId,
                'testing_mode' => true,
            ];
        }

        // Production/Sandbox mode: Use Midtrans
        // Prepare transaction parameters
        $params = [
            'transaction_details' => [
                'order_id' => 'TOPUP-'.$topup->id.'-'.time(),
                'gross_amount' => $amount,
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email' => $user->email,
            ],
            'item_details' => [
                [
                    'id' => 'TOPUP',
                    'price' => $amount,
                    'quantity' => 1,
                    'name' => 'Top Up Wallet',
                ],
            ],
        ];

        try {
            // Get Snap Token from Midtrans
            $snapToken = Snap::getSnapToken($params);

            // Update topup with order ID
            $topup->update([
                'midtrans_order_id' => $params['transaction_details']['order_id'],
            ]);

            return [
                'success' => true,
                'snap_token' => $snapToken,
                'topup_id' => $topup->id,
                'order_id' => $params['transaction_details']['order_id'],
            ];
        } catch (\Exception $e) {
            $topup->markAsFailed();

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Atomically and idempotently credit a WalletTopup into the user's wallet.
     * Safe to invoke concurrently from both Midtrans webhook and AJAX status polling.
     */
    public function creditTopupIdempotently(WalletTopup $topup, string $orderId, string $transactionStatus, string $description = 'Top up via Midtrans'): bool
    {
        return DB::transaction(function () use ($topup, $orderId, $transactionStatus, $description) {
            /** @var WalletTopup|null $lockedTopup */
            $lockedTopup = WalletTopup::query()
                ->whereKey($topup->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedTopup || $lockedTopup->status === 'success') {
                return false;
            }

            $lockedTopup->markAsPaid($orderId, $transactionStatus);

            $user = $lockedTopup->user;
            if (! $user) {
                return true;
            }

            $wallet = Wallet::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $wallet) {
                $wallet = Wallet::create([
                    'user_id' => $user->id,
                    'balance' => 0,
                    'locked_balance' => 0,
                ]);
                $user->update(['wallet_id' => $wallet->id]);
                $wallet = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->first();
            }

            $balanceBefore = (float) $wallet->balance;
            $wallet->increment('balance', (float) $lockedTopup->amount);
            $wallet->refresh();
            $balanceAfter = (float) $wallet->balance;

            $wallet->transactions()->create([
                'type' => 'deposit',
                'amount' => (float) $lockedTopup->amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'status' => 'completed',
                'description' => $description,
                'reference_id' => $lockedTopup->id,
                'reference_type' => WalletTopup::class,
                'metadata' => [
                    'midtrans_order_id' => $orderId,
                    'transaction_status' => $transactionStatus,
                ],
                'processed_at' => now(),
            ]);

            Notification::create([
                'user_id' => $user->id,
                'type' => 'wallet_deposit',
                'title' => 'Topup Berhasil',
                'message' => 'Topup Rp '.number_format((float) $lockedTopup->amount, 0, ',', '.').' berhasil masuk ke wallet.',
                'reference_type' => WalletTopup::class,
                'reference_id' => $lockedTopup->id,
                'is_read' => false,
            ]);

            $adminIds = User::query()->where('role', 'admin')->pluck('id');
            foreach ($adminIds as $adminId) {
                Notification::create([
                    'user_id' => $adminId,
                    'type' => 'wallet_deposit',
                    'title' => 'Deposit Masuk (Topup)',
                    'message' => ($user->name ?? 'User').' topup Rp '.number_format((float) $lockedTopup->amount, 0, ',', '.').'.',
                    'reference_type' => WalletTopup::class,
                    'reference_id' => $lockedTopup->id,
                    'is_read' => false,
                ]);
            }

            return true;
        });
    }

    /**
     * Create direct Midtrans Core API QRIS top-up transaction (with graceful Snap QRIS fallback).
     * Used by Challenge Join modal when runner wallet balance is insufficient.
     */
    public function createQrisTopupTransaction(User $user, int $amount, string $itemName = 'Deposit Challenge RuangLari'): array
    {
        $amount = max(1000, $amount);

        if (! $user->wallet) {
            $wallet = Wallet::create([
                'user_id' => $user->id,
                'balance' => 0,
                'locked_balance' => 0,
            ]);
            $user->update(['wallet_id' => $wallet->id]);
        }

        $topup = WalletTopup::create([
            'user_id' => $user->id,
            'amount' => $amount,
            'payment_method' => config('midtrans.testing_mode') ? 'testing' : 'midtrans_qris',
            'status' => 'pending',
        ]);

        if (config('midtrans.testing_mode')) {
            $orderId = 'TOPUP-TEST-'.$topup->id.'-'.time();
            $this->creditTopupIdempotently($topup, $orderId, 'settlement', 'Top up QRIS Challenge (Testing Mode)');

            return [
                'success' => true,
                'paid' => true,
                'channel' => 'testing',
                'topup_id' => $topup->id,
                'order_id' => $orderId,
                'amount' => $amount,
            ];
        }

        $orderId = 'TOPUP-'.$topup->id.'-'.time();
        $cleanItemName = mb_substr(preg_replace('/[^A-Za-z0-9 \-\.\(\)\/]/u', '', $itemName) ?: 'Deposit Challenge', 0, 50);

        $customerDetails = [
            'first_name' => mb_substr((string) ($user->name ?: 'Runner'), 0, 50),
            'email' => (string) $user->email,
            'phone' => (string) ($user->phone ?? ''),
        ];
        $itemDetails = [[
            'id' => 'CHALLENGE-DEPOSIT',
            'price' => $amount,
            'quantity' => 1,
            'name' => $cleanItemName,
        ]];

        // 1. Primary: Direct Midtrans Core API QRIS (renders QR code right inside modal)
        try {
            $chargeResponse = CoreApi::charge([
                'payment_type' => 'qris',
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $amount,
                ],
                'customer_details' => $customerDetails,
                'item_details' => $itemDetails,
                'custom_expiry' => [
                    'expiry_duration' => 30,
                    'unit' => 'minute',
                ],
            ]);

            $qrUrl = null;
            $actions = is_object($chargeResponse) ? ($chargeResponse->actions ?? []) : ($chargeResponse['actions'] ?? []);
            if (is_array($actions)) {
                foreach ($actions as $action) {
                    $actionName = is_object($action) ? ($action->name ?? '') : ($action['name'] ?? '');
                    $actionUrl = is_object($action) ? ($action->url ?? null) : ($action['url'] ?? null);
                    if (in_array($actionName, ['generate-qr-code-v2', 'generate-qr-code'], true) && $actionUrl) {
                        $qrUrl = $actionUrl;
                        if ($actionName === 'generate-qr-code-v2') {
                            break;
                        }
                    }
                }
            }

            $qrString = is_object($chargeResponse) ? ($chargeResponse->qr_string ?? null) : ($chargeResponse['qr_string'] ?? null);
            $expiryTime = is_object($chargeResponse) ? ($chargeResponse->expiry_time ?? null) : ($chargeResponse['expiry_time'] ?? null);

            if ($qrUrl || $qrString) {
                $topup->update([
                    'midtrans_order_id' => $orderId,
                    'midtrans_transaction_status' => 'pending',
                ]);

                return [
                    'success' => true,
                    'paid' => false,
                    'channel' => 'qris',
                    'topup_id' => $topup->id,
                    'order_id' => $orderId,
                    'amount' => $amount,
                    'qr_url' => $qrUrl,
                    'qr_string' => $qrString,
                    'expiry_time' => $expiryTime,
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('Midtrans Core API QRIS topup failed, falling back to Snap QRIS', [
                'topup_id' => $topup->id,
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
        }

        // 2. Fallback: Midtrans Snap locked to QRIS & E-Wallet
        try {
            $snapOrderId = 'TOPUP-'.$topup->id.'-'.time().'S';
            $snapResponse = Snap::createTransaction([
                'transaction_details' => [
                    'order_id' => $snapOrderId,
                    'gross_amount' => $amount,
                ],
                'customer_details' => $customerDetails,
                'item_details' => $itemDetails,
                'enabled_payments' => ['other_qris', 'gopay', 'shopeepay'],
                'expiry' => [
                    'unit' => 'minute',
                    'duration' => 30,
                ],
            ]);

            $snapToken = is_object($snapResponse) ? ($snapResponse->token ?? null) : ($snapResponse['token'] ?? null);
            $redirectUrl = is_object($snapResponse) ? ($snapResponse->redirect_url ?? null) : ($snapResponse['redirect_url'] ?? null);

            $topup->update([
                'midtrans_order_id' => $snapOrderId,
                'midtrans_transaction_status' => 'pending',
            ]);

            return [
                'success' => true,
                'paid' => false,
                'channel' => 'snap',
                'topup_id' => $topup->id,
                'order_id' => $snapOrderId,
                'amount' => $amount,
                'snap_token' => $snapToken,
                'redirect_url' => $redirectUrl,
                'expiry_time' => now()->addMinutes(30)->format('Y-m-d H:i:s'),
            ];
        } catch (\Throwable $e) {
            $topup->markAsFailed();

            return [
                'success' => false,
                'message' => 'Gagal membuat pembayaran QRIS: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Create a Midtrans Snap transaction restricted to QRIS & GoPay only (topup to wallet).
     */
    public function createSnapQrisGopayTopup(User $user, int $amount, string $itemName = 'Sesi RunConnect RuangLari'): array
    {
        $amount = max(1000, $amount);

        if (! $user->wallet) {
            $wallet = Wallet::create([
                'user_id' => $user->id,
                'balance' => 0,
                'locked_balance' => 0,
            ]);
            $user->update(['wallet_id' => $wallet->id]);
        }

        $topup = WalletTopup::create([
            'user_id' => $user->id,
            'amount' => $amount,
            'payment_method' => config('midtrans.testing_mode') ? 'testing' : 'midtrans_snap',
            'status' => 'pending',
        ]);

        if (config('midtrans.testing_mode')) {
            $orderId = 'TOPUP-TEST-'.$topup->id.'-'.time();
            $this->creditTopupIdempotently($topup, $orderId, 'settlement', 'Top up RunConnect (Testing Mode)');

            return [
                'success' => true,
                'paid' => true,
                'channel' => 'testing',
                'topup_id' => $topup->id,
                'order_id' => $orderId,
                'amount' => $amount,
            ];
        }

        $snapOrderId = 'TOPUP-'.$topup->id.'-'.time().'R';
        $cleanItemName = mb_substr(preg_replace('/[^A-Za-z0-9 \-\.\(\)\/]/u', '', $itemName) ?: 'Sesi RunConnect', 0, 50);

        try {
            $snapResponse = Snap::createTransaction([
                'transaction_details' => [
                    'order_id' => $snapOrderId,
                    'gross_amount' => $amount,
                ],
                'customer_details' => [
                    'first_name' => mb_substr((string) ($user->name ?: 'Runner'), 0, 50),
                    'email' => (string) $user->email,
                    'phone' => (string) ($user->phone ?? ''),
                ],
                'item_details' => [[
                    'id' => 'RUNCONNECT-ENTRY',
                    'price' => $amount,
                    'quantity' => 1,
                    'name' => $cleanItemName,
                ]],
                'enabled_payments' => ['other_qris', 'gopay'],
                'expiry' => [
                    'unit' => 'minute',
                    'duration' => 30,
                ],
            ]);

            $snapToken = is_object($snapResponse) ? ($snapResponse->token ?? null) : ($snapResponse['token'] ?? null);
            $redirectUrl = is_object($snapResponse) ? ($snapResponse->redirect_url ?? null) : ($snapResponse['redirect_url'] ?? null);

            $topup->update([
                'midtrans_order_id' => $snapOrderId,
                'midtrans_transaction_status' => 'pending',
            ]);

            return [
                'success' => true,
                'paid' => false,
                'channel' => 'snap',
                'topup_id' => $topup->id,
                'order_id' => $snapOrderId,
                'amount' => $amount,
                'snap_token' => $snapToken,
                'redirect_url' => $redirectUrl,
            ];
        } catch (\Throwable $e) {
            $topup->markAsFailed();

            return [
                'success' => false,
                'message' => 'Gagal membuat pembayaran Snap QRIS/GoPay: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Check WalletTopup status directly against Midtrans Status API and credit idempotently if settled.
     */
    public function syncTopupStatus(WalletTopup $topup): array
    {
        $topup->refresh();
        if ($topup->status === 'success') {
            return ['paid' => true, 'status' => 'success'];
        }
        if (in_array($topup->status, ['failed', 'expired'], true)) {
            return ['paid' => false, 'status' => $topup->status];
        }
        if (empty($topup->midtrans_order_id)) {
            return ['paid' => false, 'status' => 'pending'];
        }

        $statusResult = $this->checkTransactionStatus((string) $topup->midtrans_order_id);
        if (! ($statusResult['success'] ?? false)) {
            return ['paid' => false, 'status' => 'pending'];
        }

        $statusObj = $statusResult['status'];
        $statusArr = is_object($statusObj) ? (array) $statusObj : (is_array($statusObj) ? $statusObj : []);
        $txStatus = strtolower(trim((string) ($statusArr['transaction_status'] ?? '')));
        $fraudStatus = strtolower(trim((string) ($statusArr['fraud_status'] ?? '')));

        if ($txStatus === 'settlement' || ($txStatus === 'capture' && ($fraudStatus === '' || $fraudStatus === 'accept'))) {
            $this->creditTopupIdempotently($topup, (string) $topup->midtrans_order_id, $txStatus, 'Top up QRIS via Midtrans');

            return ['paid' => true, 'status' => 'success'];
        }

        if (in_array($txStatus, ['deny', 'expire', 'cancel'], true)) {
            $topup->markAsFailed((string) $topup->midtrans_order_id, $txStatus);

            return ['paid' => false, 'status' => $txStatus];
        }

        return ['paid' => false, 'status' => $txStatus ?: 'pending'];
    }

    /**
     * Handle webhook/callback from Midtrans
     */
    public function handleWebhook(Request $request): array
    {
        $orderId = $request->input('order_id');
        $transactionStatus = $request->input('transaction_status');
        $fraudStatus = $request->input('fraud_status');

        // Find topup by order ID
        $topup = WalletTopup::where('midtrans_order_id', $orderId)->first();

        if (! $topup) {
            return [
                'success' => false,
                'message' => 'Topup not found',
            ];
        }

        // Check transaction status
        if ($transactionStatus == 'settlement' || $transactionStatus == 'capture') {
            if ($fraudStatus == 'accept' || empty($fraudStatus)) {
                $this->creditTopupIdempotently($topup, (string) $orderId, (string) $transactionStatus, 'Top up via Midtrans');

                return [
                    'success' => true,
                    'message' => 'Topup successful',
                ];
            }
        } elseif ($transactionStatus == 'pending') {
            // Transaction is pending
            $topup->update([
                'status' => 'pending',
                'midtrans_transaction_status' => $transactionStatus,
            ]);

            return [
                'success' => true,
                'message' => 'Transaction pending',
            ];
        } elseif ($transactionStatus == 'deny' ||
                  $transactionStatus == 'expire' ||
                  $transactionStatus == 'cancel') {
            // Transaction failed
            $topup->markAsFailed($orderId, $transactionStatus);

            return [
                'success' => false,
                'message' => 'Transaction '.$transactionStatus,
            ];
        }

        return [
            'success' => false,
            'message' => 'Unknown transaction status',
        ];
    }

    /**
     * Create event transaction (Snap Token)
     */
    public function createEventTransaction(EventTransaction $transaction): array
    {
        if ((float) $transaction->final_amount < 0.01) {
            return [
                'success' => false,
                'message' => 'Gross amount must be equal to or greater than 0.01',
            ];
        }

        $event = $transaction->event;
        $picData = $transaction->pic_data;

        // Prepare item details from participants
        $itemDetails = [];
        $now = now();

        foreach ($transaction->participants as $participant) {
            // Load category if not loaded
            if (! $participant->relationLoaded('category')) {
                $participant->load('category');
            }

            if (! $participant->category) {
                continue; // Skip if no category
            }

            $category = $participant->category;

            // Calculate price based on registration period
            $price = $this->getCategoryPrice($category, $now);

            $itemDetails[] = [
                'id' => 'CATEGORY-'.$category->id,
                'price' => (float) $price,
                'quantity' => 1,
                'name' => $category->name.' - '.$participant->name,
            ];

            // Add addons as item details
            if (! empty($participant->addons) && is_array($participant->addons)) {
                foreach ($participant->addons as $addonIndex => $addon) {
                    $addonName = is_array($addon) ? ($addon['name'] ?? null) : ($addon->name ?? null);
                    $addonPrice = is_array($addon) ? ($addon['price'] ?? 0) : ($addon->price ?? 0);
                    if ($addonName) {
                        $itemDetails[] = [
                            'id' => 'ADDON-'.$participant->id.'-'.$addonIndex,
                            'price' => (float) $addonPrice,
                            'quantity' => 1,
                            'name' => substr($addonName.' - '.$participant->name, 0, 50),
                        ];
                    }
                }
            }
        }

        // Add discount as item if exists
        if ($transaction->discount_amount > 0) {
            $itemDetails[] = [
                'id' => 'DISCOUNT',
                'price' => -(float) $transaction->discount_amount,
                'quantity' => 1,
                'name' => 'Diskon',
            ];
        }

        // Add admin fee if exists
        if ($transaction->admin_fee > 0) {
            $itemDetails[] = [
                'id' => 'ADMIN-FEE',
                'price' => (float) $transaction->admin_fee,
                'quantity' => 1,
                'name' => 'Biaya Admin',
            ];
        }

        if (empty($itemDetails) || (! empty($picData['community_registration_id']) && $transaction->participants->isEmpty())) {
            $itemDetails = [[
                'id' => 'COMMUNITY-'.($picData['community_registration_id'] ?? $transaction->id),
                'price' => (float) $transaction->final_amount,
                'quantity' => 1,
                'name' => substr('Registrasi Komunitas: '.($picData['community_name'] ?? 'Komunitas'), 0, 50),
            ]];
        }

        $mode = $this->resolveEventMode($transaction);
        $orderPrefix = $mode === 'sandbox' ? 'EVENT-SBX-' : 'EVENT-PRD-';

        // Prepare transaction parameters
        $params = [
            'transaction_details' => [
                'order_id' => $orderPrefix.$transaction->id.'-'.time(),
                'gross_amount' => (float) $transaction->final_amount,
            ],
            'customer_details' => [
                'first_name' => $picData['name'] ?? 'Customer',
                'email' => $picData['email'] ?? '',
                'phone' => $picData['phone'] ?? '',
            ],
            'item_details' => $itemDetails,
        ];
        $prevServerKey = MidtransConfig::$serverKey;
        $prevIsProduction = MidtransConfig::$isProduction;
        $prevOverrideNotifUrl = MidtransConfig::$overrideNotifUrl;
        $prevCurlOptions = MidtransConfig::$curlOptions;

        try {
            $this->configureForMode($mode);
            $notifUrl = $this->resolveEventNotificationUrl();
            if ($notifUrl !== null) {
                MidtransConfig::$overrideNotifUrl = $notifUrl;
            }

            // Get Snap Token and Redirect URL from Midtrans
            $snapResponse = Snap::createTransaction($params);
            $snapToken = is_object($snapResponse) ? ($snapResponse->token ?? null) : (is_array($snapResponse) ? ($snapResponse['token'] ?? null) : null);
            $redirectUrl = is_object($snapResponse) ? ($snapResponse->redirect_url ?? null) : (is_array($snapResponse) ? ($snapResponse['redirect_url'] ?? null) : null);

            if (! $redirectUrl && $snapToken) {
                $baseUrl = $mode === 'sandbox' ? 'https://app.sandbox.midtrans.com' : 'https://app.midtrans.com';
                $redirectUrl = $baseUrl.'/snap/v2/vtweb/'.$snapToken;
            }

            return [
                'success' => true,
                'snap_token' => $snapToken,
                'redirect_url' => $redirectUrl,
                'order_id' => $params['transaction_details']['order_id'],
                'midtrans_mode' => $mode,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        } finally {
            MidtransConfig::$serverKey = $prevServerKey;
            MidtransConfig::$isProduction = $prevIsProduction;
            MidtransConfig::$overrideNotifUrl = $prevOverrideNotifUrl;
            MidtransConfig::$curlOptions = $prevCurlOptions;
        }
    }

    /**
     * Create hybrid offline payment for EO manual participant registration.
     * Preferred modes:
     * - 'hybrid': Try Midtrans Core API QRIS directly, fallback to Midtrans Snap if QRIS channel is unavailable.
     * - 'qris': Force Core API QRIS only.
     * - 'snap': Force Midtrans Snap (QRIS, VA, e-wallet payment link + popup).
     */
    public function createEventOfflinePayment(EventTransaction $transaction, string $preferredMode = 'hybrid'): array
    {
        $grossAmount = (int) round((float) $transaction->final_amount);
        if ($grossAmount < 1) {
            return [
                'success' => false,
                'message' => 'Total tagihan harus minimal Rp 1 untuk pembayaran Midtrans.',
            ];
        }

        $transaction->loadMissing(['event', 'participants.category']);
        $picData = is_array($transaction->pic_data) ? $transaction->pic_data : [];
        $firstParticipant = $transaction->participants->first();
        $categoryName = $firstParticipant?->category?->name ?? 'Registrasi Event';
        $participantName = $firstParticipant?->name ?? ($picData['name'] ?? 'Peserta');

        $baseAmount = (int) round((float) $transaction->total_original);
        $discountAmount = (int) round((float) $transaction->discount_amount);
        $adminFee = (int) round((float) $transaction->admin_fee);

        $itemDetails = [];
        if ($baseAmount > 0) {
            $itemDetails[] = [
                'id' => 'TICKET-'.$transaction->id,
                'price' => $baseAmount,
                'quantity' => 1,
                'name' => mb_substr($categoryName.' - '.$participantName, 0, 50),
            ];
        }
        if ($discountAmount > 0) {
            $itemDetails[] = [
                'id' => 'DISCOUNT',
                'price' => -$discountAmount,
                'quantity' => 1,
                'name' => 'Diskon Kupon',
            ];
        }
        if ($adminFee > 0) {
            $itemDetails[] = [
                'id' => 'ADMIN-FEE',
                'price' => $adminFee,
                'quantity' => 1,
                'name' => 'Biaya Platform',
            ];
        }

        $itemsSum = array_reduce($itemDetails, fn ($carry, $item) => $carry + ((int) $item['price'] * (int) $item['quantity']), 0);
        if (empty($itemDetails) || $itemsSum !== $grossAmount) {
            $itemDetails = [[
                'id' => 'EVENT-REG-'.$transaction->id,
                'price' => $grossAmount,
                'quantity' => 1,
                'name' => mb_substr($categoryName.' - '.$participantName, 0, 50),
            ]];
        }

        $mode = $this->resolveEventMode($transaction);
        $orderPrefix = $mode === 'sandbox' ? 'EVENT-SBX-' : 'EVENT-PRD-';
        $customerDetails = [
            'first_name' => mb_substr((string) ($picData['name'] ?? $participantName), 0, 50),
            'email' => (string) ($picData['email'] ?? ($firstParticipant?->email ?? '')),
            'phone' => (string) ($picData['phone'] ?? ($firstParticipant?->phone ?? '')),
        ];

        $prevServerKey = MidtransConfig::$serverKey;
        $prevIsProduction = MidtransConfig::$isProduction;
        $prevOverrideNotifUrl = MidtransConfig::$overrideNotifUrl;
        $prevCurlOptions = MidtransConfig::$curlOptions;
        $qrisFallbackReason = null;

        try {
            $this->configureForMode($mode);
            $notifUrl = $this->resolveEventNotificationUrl();
            if ($notifUrl !== null) {
                MidtransConfig::$overrideNotifUrl = $notifUrl;
            }

            // 1. Try direct Core API QRIS first when hybrid or qris
            if ($preferredMode === 'hybrid' || $preferredMode === 'qris') {
                $qrisOrderId = $orderPrefix.$transaction->id.'-'.time();
                $chargeParams = [
                    'payment_type' => 'qris',
                    'transaction_details' => [
                        'order_id' => $qrisOrderId,
                        'gross_amount' => $grossAmount,
                    ],
                    'customer_details' => $customerDetails,
                    'item_details' => $itemDetails,
                    'custom_expiry' => [
                        'expiry_duration' => 60,
                        'unit' => 'minute',
                    ],
                ];

                try {
                    $chargeResponse = CoreApi::charge($chargeParams);
                    $qrUrl = null;
                    $actions = is_object($chargeResponse) ? ($chargeResponse->actions ?? []) : ($chargeResponse['actions'] ?? []);

                    if (is_array($actions)) {
                        foreach ($actions as $action) {
                            $actionName = is_object($action) ? ($action->name ?? '') : ($action['name'] ?? '');
                            $actionUrl = is_object($action) ? ($action->url ?? null) : ($action['url'] ?? null);
                            if (in_array($actionName, ['generate-qr-code-v2', 'generate-qr-code'], true) && $actionUrl) {
                                $qrUrl = $actionUrl;
                                if ($actionName === 'generate-qr-code-v2') {
                                    break;
                                }
                            }
                        }
                    }

                    $qrString = is_object($chargeResponse) ? ($chargeResponse->qr_string ?? null) : ($chargeResponse['qr_string'] ?? null);
                    $expiryTime = is_object($chargeResponse) ? ($chargeResponse->expiry_time ?? null) : ($chargeResponse['expiry_time'] ?? null);

                    if ($qrUrl || $qrString) {
                        return [
                            'success' => true,
                            'channel' => 'qris',
                            'order_id' => $qrisOrderId,
                            'qr_url' => $qrUrl,
                            'qr_string' => $qrString,
                            'snap_token' => null,
                            'redirect_url' => null,
                            'expiry_time' => $expiryTime,
                            'midtrans_mode' => $mode,
                            'fallback_reason' => null,
                        ];
                    }

                    $qrisFallbackReason = 'Response Core API QRIS tidak menyertakan kode QR.';
                } catch (\Throwable $qrisEx) {
                    $qrisFallbackReason = $qrisEx->getMessage();
                    Log::warning('Midtrans Core API QRIS failed, checking fallback', [
                        'transaction_id' => $transaction->id,
                        'preferred_mode' => $preferredMode,
                        'mode' => $mode,
                        'error' => $qrisFallbackReason,
                    ]);

                    if ($preferredMode === 'qris') {
                        return [
                            'success' => false,
                            'message' => 'Gagal membuat QRIS langsung: '.$qrisFallbackReason,
                        ];
                    }
                }
            }

            // 2. Snap fallback (or explicit Snap mode for VA/E-Wallet + QRIS link)
            $snapOrderId = $orderPrefix.$transaction->id.'-'.time().'S';
            $snapParams = [
                'transaction_details' => [
                    'order_id' => $snapOrderId,
                    'gross_amount' => $grossAmount,
                ],
                'customer_details' => $customerDetails,
                'item_details' => $itemDetails,
                'expiry' => [
                    'unit' => 'hour',
                    'duration' => 24,
                ],
            ];

            $snapResponse = Snap::createTransaction($snapParams);
            $snapToken = is_object($snapResponse) ? ($snapResponse->token ?? null) : (is_array($snapResponse) ? ($snapResponse['token'] ?? null) : null);
            $redirectUrl = is_object($snapResponse) ? ($snapResponse->redirect_url ?? null) : (is_array($snapResponse) ? ($snapResponse['redirect_url'] ?? null) : null);

            if (! $redirectUrl && $snapToken) {
                $baseUrl = $mode === 'sandbox' ? 'https://app.sandbox.midtrans.com' : 'https://app.midtrans.com';
                $redirectUrl = $baseUrl.'/snap/v2/vtweb/'.$snapToken;
            }

            return [
                'success' => true,
                'channel' => 'snap',
                'order_id' => $snapOrderId,
                'qr_url' => null,
                'qr_string' => null,
                'snap_token' => $snapToken,
                'redirect_url' => $redirectUrl,
                'expiry_time' => now()->addHours(24)->format('Y-m-d H:i:s'),
                'midtrans_mode' => $mode,
                'fallback_reason' => $qrisFallbackReason,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        } finally {
            MidtransConfig::$serverKey = $prevServerKey;
            MidtransConfig::$isProduction = $prevIsProduction;
            MidtransConfig::$overrideNotifUrl = $prevOverrideNotifUrl;
            MidtransConfig::$curlOptions = $prevCurlOptions;
        }
    }

    /**
     * Resolve canonical HTTPS webhook URL for Midtrans X-Override-Notification header.
     * Returns null in local/non-HTTPS environments.
     */
    public function resolveEventNotificationUrl(): ?string
    {
        $configured = trim((string) config('midtrans.notification_url', ''));
        $candidate = $configured !== ''
            ? $configured
            : rtrim((string) config('app.url', ''), '/').'/events/transactions/webhook';

        if (! str_starts_with($candidate, 'https://')) {
            return null;
        }

        $host = strtolower((string) parse_url($candidate, PHP_URL_HOST));
        if ($host === '' || in_array($host, ['localhost', '127.0.0.1'], true) || str_ends_with($host, '.test') || str_ends_with($host, '.local')) {
            return null;
        }

        return $candidate;
    }

    /**
     * Resolve human-readable payment channel from Midtrans payload or status object.
     */
    public function resolvePaymentChannel(array $payload): ?string
    {
        $paymentType = strtolower(trim((string) ($payload['payment_type'] ?? '')));
        if ($paymentType === '') {
            return null;
        }

        if ($paymentType === 'bank_transfer') {
            $vaNumbers = $payload['va_numbers'] ?? null;
            if (is_array($vaNumbers) && ! empty($vaNumbers[0])) {
                $first = is_object($vaNumbers[0]) ? (array) $vaNumbers[0] : $vaNumbers[0];
                if (! empty($first['bank'])) {
                    return 'va_'.strtolower(trim((string) $first['bank']));
                }
            }
            if (! empty($payload['permata_va_number'])) {
                return 'va_permata';
            }

            return 'bank_transfer';
        }

        if ($paymentType === 'echannel') {
            return 'va_mandiri';
        }

        if ($paymentType === 'cstore' && ! empty($payload['store'])) {
            return strtolower(trim((string) $payload['store']));
        }

        return $paymentType;
    }

    /**
     * Query Midtrans Status API for an Event Transaction and reconcile local DB atomically.
     * Safe to invoke from cron, EO manual check, runner return URL, and payment recovery.
     *
     * When $reverifyPaid is true, transactions already marked 'paid' locally (e.g. manually by admin)
     * without Midtrans 'settlement'/'capture' status are re-checked against Midtrans API:
     * - If settled at Midtrans: records settlement + dispatches ProcessPaidEventTransaction (idempotent).
     * - If not settled (pending/expire/cancel/deny/404): preserves local 'paid' status but stores true
     *   Midtrans status so EO/Admin can audit or switch payment_gateway to offline/manual.
     */
    public function syncEventTransactionStatus(EventTransaction $transaction, bool $reverifyPaid = false): array
    {
        $transaction->refresh();

        if (($transaction->payment_gateway ?? null) !== 'midtrans') {
            return [
                'success' => false,
                'changed' => false,
                'payment_status' => (string) $transaction->payment_status,
                'midtrans_transaction_status' => $transaction->midtrans_transaction_status,
                'message' => 'Transaksi bukan menggunakan gateway Midtrans.',
                'http_404' => false,
            ];
        }

        $isAlreadyPaid = $transaction->payment_status === 'paid';
        $currentMtStatus = strtolower(trim((string) ($transaction->midtrans_transaction_status ?? '')));
        $isAlreadySettled = in_array($currentMtStatus, ['settlement', 'capture'], true);

        if ($isAlreadyPaid && (! $reverifyPaid || $isAlreadySettled)) {
            return [
                'success' => true,
                'changed' => false,
                'payment_status' => 'paid',
                'midtrans_transaction_status' => $transaction->midtrans_transaction_status,
                'message' => null,
                'http_404' => false,
            ];
        }

        if (empty($transaction->midtrans_order_id)) {
            return [
                'success' => false,
                'changed' => false,
                'payment_status' => (string) $transaction->payment_status,
                'midtrans_transaction_status' => $transaction->midtrans_transaction_status,
                'message' => 'Transaksi belum memiliki Midtrans order ID.',
                'http_404' => false,
            ];
        }

        $mode = $transaction->midtrans_mode ? (string) $transaction->midtrans_mode : $this->resolveEventMode($transaction);
        $statusResult = $this->checkTransactionStatus((string) $transaction->midtrans_order_id, $mode);

        if (! ($statusResult['success'] ?? false)) {
            $msg = (string) ($statusResult['message'] ?? 'Unknown Midtrans error');
            $is404 = str_contains($msg, '404') || str_contains(strtolower($msg), "doesn't exist");

            if ($isAlreadyPaid && $reverifyPaid && $is404 && $currentMtStatus !== 'not_found') {
                $transaction->update(['midtrans_transaction_status' => 'not_found']);
                $transaction->refresh();
            }

            return [
                'success' => false,
                'changed' => false,
                'payment_status' => (string) $transaction->payment_status,
                'midtrans_transaction_status' => $transaction->midtrans_transaction_status,
                'message' => $msg,
                'http_404' => $is404,
            ];
        }

        $statusObj = $statusResult['status'];
        $statusArr = is_object($statusObj) ? (array) $statusObj : (is_array($statusObj) ? $statusObj : []);
        $txStatus = strtolower(trim((string) ($statusArr['transaction_status'] ?? '')));
        $fraudStatus = strtolower(trim((string) ($statusArr['fraud_status'] ?? '')));
        $resolvedChannel = $this->resolvePaymentChannel($statusArr);
        $changed = false;

        if ($isAlreadyPaid && $reverifyPaid) {
            if ($txStatus === 'settlement' || ($txStatus === 'capture' && ($fraudStatus === '' || $fraudStatus === 'accept'))) {
                $updateData = ['midtrans_transaction_status' => $txStatus];
                if ($resolvedChannel !== null && empty($transaction->payment_channel)) {
                    $updateData['payment_channel'] = $resolvedChannel;
                }
                $transaction->update($updateData);
                $changed = true;

                // Idempotent dispatch: credits EO wallet if not yet deposited, skips duplicate BIB/emails
                \App\Jobs\ProcessPaidEventTransaction::dispatch($transaction->fresh());
                Log::info('Paid Midtrans transaction re-verified as settled via status sync', [
                    'transaction_id' => $transaction->id,
                    'order_id' => $transaction->midtrans_order_id,
                    'midtrans_status' => $txStatus,
                    'payment_channel' => $resolvedChannel,
                ]);
            } elseif ($txStatus !== '' && $txStatus !== $currentMtStatus) {
                $updateData = ['midtrans_transaction_status' => $txStatus];
                if ($resolvedChannel !== null && empty($transaction->payment_channel)) {
                    $updateData['payment_channel'] = $resolvedChannel;
                }
                $transaction->update($updateData);
                $changed = true;
            }

            $transaction->refresh();

            return [
                'success' => true,
                'changed' => $changed,
                'payment_status' => (string) $transaction->payment_status,
                'midtrans_transaction_status' => $transaction->midtrans_transaction_status,
                'message' => null,
                'http_404' => false,
            ];
        }

        if ($txStatus === 'settlement' || ($txStatus === 'capture' && ($fraudStatus === '' || $fraudStatus === 'accept'))) {
            $shouldDispatch = false;

            \Illuminate\Support\Facades\DB::transaction(function () use ($transaction, $txStatus, $resolvedChannel, &$shouldDispatch) {
                $lockedTx = EventTransaction::where('id', $transaction->id)->lockForUpdate()->first();
                if (! $lockedTx || $lockedTx->payment_status === 'paid') {
                    return;
                }
                if ($resolvedChannel !== null) {
                    $lockedTx->payment_channel = $resolvedChannel;
                }
                $lockedTx->markAsPaid($lockedTx->midtrans_order_id, $txStatus);
                $shouldDispatch = true;
            });

            if ($shouldDispatch) {
                $changed = true;
                \App\Jobs\ProcessPaidEventTransaction::dispatch($transaction->fresh());
                Log::info('Midtrans transaction reconciled as paid via status sync', [
                    'transaction_id' => $transaction->id,
                    'order_id' => $transaction->midtrans_order_id,
                    'midtrans_status' => $txStatus,
                    'payment_channel' => $resolvedChannel,
                ]);
            }
        } elseif (in_array($txStatus, ['expire', 'cancel', 'deny'], true)) {
            $targetStatus = $txStatus === 'expire' ? 'expired' : 'failed';
            $transaction->markAsFailed($transaction->midtrans_order_id, $txStatus, $targetStatus);
            $changed = true;
        } elseif ($txStatus !== '') {
            $updateData = ['midtrans_transaction_status' => $txStatus];
            if ($resolvedChannel !== null && empty($transaction->payment_channel)) {
                $updateData['payment_channel'] = $resolvedChannel;
            }
            $transaction->update($updateData);
        }

        $transaction->refresh();

        return [
            'success' => true,
            'changed' => $changed,
            'payment_status' => (string) $transaction->payment_status,
            'midtrans_transaction_status' => $transaction->midtrans_transaction_status,
            'message' => null,
            'http_404' => false,
        ];
    }

    /**
     * Check transaction status
     */
    public function checkTransactionStatus(string $orderId, ?string $mode = null): array
    {
        $prevServerKey = MidtransConfig::$serverKey;
        $prevIsProduction = MidtransConfig::$isProduction;

        try {
            if ($mode !== null) {
                $this->configureForMode($mode);
            }

            $status = Transaction::status($orderId);

            return [
                'success' => true,
                'status' => $status,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        } finally {
            MidtransConfig::$serverKey = $prevServerKey;
            MidtransConfig::$isProduction = $prevIsProduction;
        }
    }

    /**
     * Get category price based on registration period
     *
     * @param  \App\Models\RaceCategory  $category
     * @param  \Carbon\Carbon  $now
     */
    protected function getCategoryPrice($category, $now): int
    {
        $early = (int) ($category->price_early ?? 0);
        $late = (int) ($category->price_late ?? 0);
        $regular = (int) ($category->price_regular ?? 0);

        if ($early > 0) {
            return $early;
        }

        if ($late > 0) {
            return $late;
        }

        return $regular;
    }

    /**
     * Create Snap Token for Membership Transaction
     */
    public function createMembershipTransaction(MembershipTransaction $transaction): array
    {
        if ((float) $transaction->total_amount < 0.01) {
            return [
                'success' => false,
                'message' => 'Gross amount must be equal to or greater than 0.01',
            ];
        }

        // Production/Sandbox mode: Use Midtrans
        // Prepare transaction parameters
        $params = [
            'transaction_details' => [
                'order_id' => 'MEMBERSHIP-'.$transaction->id,
                'gross_amount' => (int) $transaction->total_amount,
            ],
            'customer_details' => [
                'first_name' => $transaction->user->name,
                'email' => $transaction->user->email,
                'phone' => $transaction->user->phone,
            ],
            'item_details' => [
                [
                    'id' => 'PKG-'.$transaction->package->id,
                    'price' => (int) $transaction->amount,
                    'quantity' => 1,
                    'name' => $transaction->package->name,
                ],
            ],
        ];

        // Add admin fee if exists
        if ($transaction->admin_fee > 0) {
            $params['item_details'][] = [
                'id' => 'ADMIN-FEE',
                'price' => (int) $transaction->admin_fee,
                'quantity' => 1,
                'name' => 'Biaya Admin',
            ];
        }

        try {
            // Get Snap Token from Midtrans
            $snapToken = Snap::getSnapToken($params);

            // Save token
            $transaction->update(['snap_token' => $snapToken]);

            return [
                'success' => true,
                'snap_token' => $snapToken,
                'order_id' => $params['transaction_details']['order_id'],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}
