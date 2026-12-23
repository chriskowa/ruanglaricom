<?php

namespace App\Services;

use App\Models\FeeConfig;
use App\Models\Notification;
use App\Models\RunLinkService;
use App\Models\RunLinkServiceOrder;
use App\Models\RunLinkServicePackage;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RunLinkServiceOrderService
{
    public const DEFAULT_FEE_PERCENT = 5.0;

    public const AUTO_COMPLETE_DAYS = 3;

    public function __construct(
        protected PlatformWalletService $platformWalletService
    ) {}

    public function getFeePercent(): float
    {
        $config = FeeConfig::where('module', 'runlink_service')
            ->where('is_active', true)
            ->first();

        if ($config !== null) {
            return max(0.0, min(50.0, (float) $config->fee_percentage));
        }

        return self::DEFAULT_FEE_PERCENT;
    }

    /**
     * Create a service order (direct escrow checkout or request-to-book quote).
     *
     * @param  array<string, mixed>  $payload
     */
    public function createOrder(
        User $buyer,
        RunLinkService $service,
        RunLinkServicePackage $package,
        array $payload
    ): RunLinkServiceOrder {
        if (! $service->isPubliclyVisible()) {
            throw new DomainException('Layanan ini sedang tidak tersedia.');
        }

        if ((int) $package->service_id !== (int) $service->id || ! $package->is_active) {
            throw new DomainException('Paket layanan tidak valid atau sudah tidak aktif.');
        }

        if ((int) $service->user_id === (int) $buyer->id) {
            throw new DomainException('Kamu tidak dapat memesan jasa milik sendiri.');
        }

        $qty = max(1, min(20, (int) ($payload['qty'] ?? 1)));
        $unitPrice = (int) round((float) $package->price);
        if ($unitPrice < 1000) {
            throw new DomainException('Harga paket tidak valid untuk transaksi.');
        }

        $amount = $unitPrice * $qty;
        $feePercent = $this->getFeePercent();
        $platformFee = (int) round($amount * ($feePercent / 100));
        $sellerAmount = $amount - $platformFee;
        $isRequestMode = $service->booking_mode === 'request';

        $order = RunLinkServiceOrder::create([
            'invoice_number' => 'INV-RLS-'.strtoupper(Str::random(10)),
            'buyer_id' => $buyer->id,
            'seller_id' => $service->user_id,
            'service_id' => $service->id,
            'package_id' => $package->id,
            'service_title_snapshot' => $service->title,
            'package_name_snapshot' => $package->name,
            'qty' => $qty,
            'unit_price' => $unitPrice,
            'amount' => $amount,
            'fee_percent' => $feePercent,
            'platform_fee_amount' => $platformFee,
            'seller_amount' => $sellerAmount,
            'status' => $isRequestMode ? 'requested' : 'pending',
            'fulfillment_mode' => $payload['fulfillment_mode'] ?? $service->service_mode,
            'preferred_date' => $payload['preferred_date'] ?? null,
            'pickup_address' => isset($payload['pickup_address']) ? trim((string) $payload['pickup_address']) : null,
            'customer_note' => isset($payload['customer_note']) ? trim((string) $payload['customer_note']) : null,
            'metadata' => [
                'booking_mode' => $service->booking_mode,
                'duration_label' => $package->duration_label,
            ],
        ]);

        if ($isRequestMode) {
            $this->notifyInApp(
                $service->user_id,
                'Pengajuan Jasa Baru ('.$order->invoice_number.')',
                $buyer->name.' mengajukan '.$service->title.' — '.$package->name.' ('.$qty.'x). Konfirmasi jadwal & harga di Editor RunLink.',
                $order->id
            );
        }

        return $order;
    }

    /**
     * Provider approves a request-mode service order and optionally adjusts unit price before buyer pays.
     */
    public function approveRequest(RunLinkServiceOrder $order, User $seller, ?int $revisedUnitPrice = null, ?string $sellerNote = null): RunLinkServiceOrder
    {
        if ((int) $order->seller_id !== (int) $seller->id) {
            throw new DomainException('Akses ditolak.');
        }

        if ($order->status !== 'requested') {
            throw new DomainException('Pesanan ini tidak berada pada tahap menunggu konfirmasi.');
        }

        $unitPrice = $revisedUnitPrice !== null ? max(1000, $revisedUnitPrice) : (int) round((float) $order->unit_price);
        $amount = $unitPrice * max(1, (int) $order->qty);
        $fee = (int) round($amount * (((float) $order->fee_percent) / 100));
        $sellerAmt = $amount - $fee;

        $meta = is_array($order->metadata) ? $order->metadata : [];
        if ($unitPrice !== (int) round((float) $order->unit_price)) {
            $meta['original_unit_price'] = (int) round((float) $order->unit_price);
            $meta['price_revised'] = true;
        }

        $order->update([
            'unit_price' => $unitPrice,
            'amount' => $amount,
            'platform_fee_amount' => $fee,
            'seller_amount' => $sellerAmt,
            'seller_note' => $sellerNote ? trim($sellerNote) : $order->seller_note,
            'status' => 'pending',
            'metadata' => $meta,
        ]);

        $this->notifyInApp(
            $order->buyer_id,
            'Pengajuan Jasa Disetujui ('.$order->invoice_number.')',
            'Penyedia menyetujui '.$order->service_title_snapshot.' total Rp '.number_format($amount, 0, ',', '.').'. Silakan lanjutkan pembayaran via escrow.',
            $order->id
        );

        return $order;
    }

    /**
     * Lock verified Midtrans payment into platform escrow (idempotent).
     */
    public function markPaidAndLockEscrow(RunLinkServiceOrder $order, array $gatewayMeta = []): RunLinkServiceOrder
    {
        $justLocked = false;

        $order = DB::transaction(function () use ($order, $gatewayMeta, &$justLocked) {
            /** @var RunLinkServiceOrder $locked */
            $locked = RunLinkServiceOrder::with(['service', 'buyer', 'seller'])->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->escrow_locked_at !== null || in_array($locked->status, ['completed', 'refunded', 'cancelled', 'declined'], true)) {
                return $locked;
            }

            $amount = (float) $locked->amount;
            $platformWallet = $this->lockPlatformWallet();
            $lockedBefore = (float) $platformWallet->locked_balance;
            $platformWallet->locked_balance = $lockedBefore + $amount;
            $platformWallet->save();

            WalletTransaction::create([
                'wallet_id' => $platformWallet->id,
                'type' => 'runlink_service_escrow_lock',
                'amount' => $amount,
                'balance_before' => (float) $platformWallet->balance,
                'balance_after' => (float) $platformWallet->balance,
                'status' => 'completed',
                'reference_type' => RunLinkServiceOrder::class,
                'reference_id' => $locked->id,
                'description' => 'Dana escrow jasa RunLink '.$locked->invoice_number,
                'metadata' => array_merge([
                    'invoice_number' => $locked->invoice_number,
                    'locked_before' => $lockedBefore,
                    'locked_after' => (float) $platformWallet->locked_balance,
                ], $gatewayMeta),
                'processed_at' => now(),
            ]);

            $meta = is_array($locked->metadata) ? $locked->metadata : [];
            if ($gatewayMeta !== []) {
                $meta['gateway'] = $gatewayMeta;
            }

            $now = now();
            $locked->update([
                'status' => 'paid',
                'paid_at' => $locked->paid_at ?? $now,
                'escrow_locked_at' => $now,
                'metadata' => $meta,
            ]);

            if ($locked->service) {
                $locked->service->increment('orders_count');
            }

            $justLocked = true;

            return $locked;
        });

        if ($justLocked) {
            $this->notifyInApp(
                $order->seller_id,
                'Pesanan Jasa Baru Dibayar ('.$order->invoice_number.')',
                ($order->buyer?->name ?? 'Pembeli').' membayar '.$order->package_name_snapshot.' ('.$order->qty.'x) senilai Rp '.number_format((float) $order->amount, 0, ',', '.').'. Mulai pengerjaan dan perbarui status.',
                $order->id
            );
            $this->notifyInApp(
                $order->buyer_id,
                'Pembayaran Jasa Berhasil ('.$order->invoice_number.')',
                'Dana diamankan di escrow RuangLari sampai layanan selesai kamu terima.',
                $order->id
            );
        }

        return $order;
    }

    public function updateProgress(RunLinkServiceOrder $order, User $seller, string $status, ?string $note = null): RunLinkServiceOrder
    {
        if ((int) $order->seller_id !== (int) $seller->id) {
            throw new DomainException('Akses ditolak.');
        }

        if ($status === 'in_progress') {
            if (! in_array($order->status, ['paid', 'in_progress'], true)) {
                throw new DomainException('Status pesanan tidak dapat diubah ke Sedang Dikerjakan.');
            }
            $order->update([
                'status' => 'in_progress',
                'seller_note' => $note ? trim($note) : $order->seller_note,
            ]);
            $this->notifyInApp($order->buyer_id, 'Pesanan Jasa Diproses', $order->invoice_number.' sedang dikerjakan oleh penyedia.', $order->id);
        } elseif ($status === 'ready') {
            if (! in_array($order->status, ['paid', 'in_progress'], true)) {
                throw new DomainException('Status pesanan tidak dapat ditandai Siap Diambil.');
            }
            $now = now();
            $order->update([
                'status' => 'ready',
                'ready_at' => $now,
                'auto_complete_at' => $now->copy()->addDays(self::AUTO_COMPLETE_DAYS),
                'seller_note' => $note ? trim($note) : $order->seller_note,
            ]);
            $this->notifyInApp(
                $order->buyer_id,
                'Pesanan Jasa Siap Diambil / Selesai',
                $order->invoice_number.' sudah ditandai siap oleh penyedia. Konfirmasi selesai setelah diterima (otomatis selesai dalam 3 hari bila tidak ada komplain).',
                $order->id
            );
        } else {
            throw new DomainException('Status tidak dikenal.');
        }

        return $order;
    }

    public function releaseToSeller(RunLinkServiceOrder $order, string $reason = 'buyer_confirmed'): RunLinkServiceOrder
    {
        return DB::transaction(function () use ($order, $reason) {
            /** @var RunLinkServiceOrder $locked */
            $locked = RunLinkServiceOrder::with('seller')->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $locked->holdsEscrow()) {
                throw new DomainException('Dana pesanan ini tidak sedang ditahan di escrow.');
            }

            $amount = (float) $locked->amount;
            $fee = (float) $locked->platform_fee_amount;
            $sellerAmt = (float) $locked->seller_amount;

            $platformWallet = $this->lockPlatformWallet();
            $lockedBefore = (float) $platformWallet->locked_balance;
            if ($lockedBefore + 0.01 < $amount) {
                throw new DomainException('Saldo escrow platform tidak mencukupi.');
            }

            $platformWallet->locked_balance = max(0, $lockedBefore - $amount);
            $balBefore = (float) $platformWallet->balance;
            $platformWallet->balance = $balBefore + $fee;
            $platformWallet->save();

            if ($fee > 0) {
                WalletTransaction::create([
                    'wallet_id' => $platformWallet->id,
                    'type' => 'platform_fee_income',
                    'amount' => $fee,
                    'balance_before' => $balBefore,
                    'balance_after' => (float) $platformWallet->balance,
                    'status' => 'completed',
                    'reference_type' => RunLinkServiceOrder::class,
                    'reference_id' => $locked->id,
                    'description' => 'Fee platform jasa RunLink '.$locked->fee_percent.'% ('.$locked->invoice_number.')',
                    'processed_at' => now(),
                ]);
            }

            if ($sellerAmt > 0 && $locked->seller) {
                $sellerWallet = $this->lockUserWallet($locked->seller);
                $sellerBefore = (float) $sellerWallet->balance;
                $sellerWallet->balance = $sellerBefore + $sellerAmt;
                $sellerWallet->save();

                WalletTransaction::create([
                    'wallet_id' => $sellerWallet->id,
                    'type' => 'runlink_service_payout',
                    'amount' => $sellerAmt,
                    'balance_before' => $sellerBefore,
                    'balance_after' => (float) $sellerWallet->balance,
                    'status' => 'completed',
                    'reference_type' => RunLinkServiceOrder::class,
                    'reference_id' => $locked->id,
                    'description' => 'Pencairan jasa RunLink '.$locked->invoice_number.' ('.$reason.')',
                    'processed_at' => now(),
                ]);
            }

            $locked->update([
                'status' => 'completed',
                'completed_at' => now(),
                'dispute_resolution' => $locked->status === 'disputed' ? 'release_seller' : $locked->dispute_resolution,
            ]);

            $this->notifyInApp(
                $locked->seller_id,
                'Dana Jasa Cair ke Wallet',
                'Pesanan '.$locked->invoice_number.' selesai. Dana bersih Rp '.number_format($sellerAmt, 0, ',', '.').' masuk ke saldo wallet kamu.',
                $locked->id
            );

            return $locked;
        });
    }

    public function refundBuyer(RunLinkServiceOrder $order, string $reason = 'refund'): RunLinkServiceOrder
    {
        return DB::transaction(function () use ($order, $reason) {
            /** @var RunLinkServiceOrder $locked */
            $locked = RunLinkServiceOrder::with('buyer')->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $locked->holdsEscrow()) {
                throw new DomainException('Dana pesanan ini tidak sedang ditahan di escrow.');
            }

            $amount = (float) $locked->amount;
            $platformWallet = $this->lockPlatformWallet();
            $lockedBefore = (float) $platformWallet->locked_balance;
            if ($lockedBefore + 0.01 < $amount) {
                throw new DomainException('Saldo escrow platform tidak mencukupi.');
            }

            $platformWallet->locked_balance = max(0, $lockedBefore - $amount);
            $platformWallet->save();

            if ($amount > 0 && $locked->buyer) {
                $buyerWallet = $this->lockUserWallet($locked->buyer);
                $before = (float) $buyerWallet->balance;
                $buyerWallet->balance = $before + $amount;
                $buyerWallet->save();

                WalletTransaction::create([
                    'wallet_id' => $buyerWallet->id,
                    'type' => 'runlink_service_refund',
                    'amount' => $amount,
                    'balance_before' => $before,
                    'balance_after' => (float) $buyerWallet->balance,
                    'status' => 'completed',
                    'reference_type' => RunLinkServiceOrder::class,
                    'reference_id' => $locked->id,
                    'description' => 'Refund jasa RunLink '.$locked->invoice_number.' ('.$reason.')',
                    'processed_at' => now(),
                ]);
            }

            $locked->update([
                'status' => 'refunded',
                'dispute_resolution' => 'refund_buyer',
            ]);

            $this->notifyInApp(
                $locked->buyer_id,
                'Dana Jasa Dikembalikan',
                'Dana sebesar Rp '.number_format($amount, 0, ',', '.').' untuk '.$locked->invoice_number.' telah dikembalikan ke dompet RuangLari.',
                $locked->id
            );

            return $locked;
        });
    }

    public function releaseDueEscrows(): int
    {
        $ids = RunLinkServiceOrder::where('status', 'ready')
            ->whereNotNull('auto_complete_at')
            ->where('auto_complete_at', '<=', now())
            ->pluck('id');

        $count = 0;
        foreach ($ids as $id) {
            try {
                $order = RunLinkServiceOrder::find($id);
                if ($order) {
                    $this->releaseToSeller($order, 'auto_complete');
                    $count++;
                }
            } catch (\Throwable $e) {
                Log::error('RunLink service escrow auto-release failed for #'.$id.': '.$e->getMessage());
            }
        }

        return $count;
    }

    protected function lockPlatformWallet(): Wallet
    {
        $wallet = $this->platformWalletService->getPlatformWallet();

        return Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();
    }

    protected function lockUserWallet(User $user): Wallet
    {
        $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();
        if (! $wallet) {
            $wallet = Wallet::create([
                'user_id' => $user->id,
                'balance' => 0,
                'locked_balance' => 0,
            ]);
            $wallet = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();
        }

        return $wallet;
    }

    protected function notifyInApp(int $userId, string $title, string $message, int $orderId): void
    {
        try {
            Notification::create([
                'user_id' => $userId,
                'type' => 'runlink_service',
                'title' => $title,
                'message' => $message,
                'reference_type' => RunLinkServiceOrder::class,
                'reference_id' => $orderId,
                'is_read' => false,
            ]);
        } catch (\Throwable $e) {
            Log::warning('RunLinkServiceOrderService notification failed: '.$e->getMessage());
        }
    }
}
