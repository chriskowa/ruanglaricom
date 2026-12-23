<?php

namespace App\Services;

use App\Models\AppSettings;
use App\Models\FeeConfig;
use App\Models\Notification;
use App\Models\RunLinkDigitalOrder;
use App\Models\RunLinkDigitalProduct;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RunLinkOrderService
{
    public const DEFAULT_FEE_PERCENT = 5.0;

    public const DEFAULT_ESCROW_HOLD_HOURS = 48;

    public function __construct(
        protected PlatformWalletService $platformWalletService
    ) {}

    public function getFeePercent(): float
    {
        $config = FeeConfig::where('module', 'runlink_digital')
            ->where('is_active', true)
            ->first();

        if ($config !== null) {
            return max(0.0, min(50.0, (float) $config->fee_percentage));
        }

        return self::DEFAULT_FEE_PERCENT;
    }

    public function getEscrowHoldHours(): int
    {
        $hours = (int) AppSettings::get('runlink_escrow_hold_hours', self::DEFAULT_ESCROW_HOLD_HOURS);

        return max(0, min(336, $hours));
    }

    public function getDefaultMaxDownloads(): int
    {
        $max = (int) AppSettings::get('runlink_max_downloads', 10);

        return max(1, min(100, $max));
    }

    public function createOrder(User $buyer, RunLinkDigitalProduct $product): RunLinkDigitalOrder
    {
        if (! $product->isPubliclyVisible()) {
            throw new DomainException('Produk digital ini sedang tidak tersedia.');
        }

        if ((int) $product->user_id === (int) $buyer->id) {
            throw new DomainException('Kamu tidak dapat membeli produk milik sendiri.');
        }

        // Reuse existing active paid/completed order so buyer never pays twice for the same digital file
        $existingPaid = RunLinkDigitalOrder::where('buyer_id', $buyer->id)
            ->where('product_id', $product->id)
            ->whereIn('status', ['paid', 'completed'])
            ->latest('id')
            ->first();

        if ($existingPaid) {
            return $existingPaid;
        }

        $price = (int) round((float) $product->price);
        $isFree = $price <= 0;
        $feePercent = $isFree ? 0.0 : $this->getFeePercent();
        $platformFee = $isFree ? 0 : (int) round($price * ($feePercent / 100));
        $sellerAmount = $price - $platformFee;

        $order = RunLinkDigitalOrder::create([
            'invoice_number' => 'INV-RL-'.strtoupper(Str::random(10)),
            'buyer_id' => $buyer->id,
            'seller_id' => $product->user_id,
            'product_id' => $product->id,
            'amount' => $price,
            'fee_percent' => $feePercent,
            'platform_fee_amount' => $platformFee,
            'seller_amount' => $sellerAmount,
            'status' => $isFree ? 'completed' : 'pending',
            'paid_at' => $isFree ? now() : null,
            'completed_at' => $isFree ? now() : null,
            'max_downloads' => $this->getDefaultMaxDownloads(),
            'metadata' => [
                'product_title' => $product->title,
                'product_slug' => $product->slug,
                'is_free' => $isFree,
            ],
        ]);

        if ($isFree) {
            $product->increment('sales_count');
        }

        return $order;
    }

    /**
     * Lock paid digital order funds in platform escrow (idempotent).
     */
    public function markPaidAndLockEscrow(RunLinkDigitalOrder $order, array $gatewayMeta = []): RunLinkDigitalOrder
    {
        $justLocked = false;

        $order = DB::transaction(function () use ($order, $gatewayMeta, &$justLocked) {
            /** @var RunLinkDigitalOrder $locked */
            $locked = RunLinkDigitalOrder::with('product', 'buyer', 'seller')->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->escrow_locked_at !== null || in_array($locked->status, ['completed', 'refunded', 'cancelled'], true)) {
                return $locked;
            }

            $amount = (float) $locked->amount;
            $now = now();
            $holdHours = $this->getEscrowHoldHours();

            if ($amount > 0) {
                $platformWallet = $this->lockPlatformWallet();
                $lockedBefore = (float) $platformWallet->locked_balance;
                $platformWallet->locked_balance = $lockedBefore + $amount;
                $platformWallet->save();

                WalletTransaction::create([
                    'wallet_id' => $platformWallet->id,
                    'type' => 'runlink_digital_escrow_lock',
                    'amount' => $amount,
                    'balance_before' => (float) $platformWallet->balance,
                    'balance_after' => (float) $platformWallet->balance,
                    'status' => 'completed',
                    'reference_type' => RunLinkDigitalOrder::class,
                    'reference_id' => $locked->id,
                    'description' => 'Dana escrow produk digital RunLink '.$locked->invoice_number,
                    'metadata' => array_merge([
                        'invoice_number' => $locked->invoice_number,
                        'locked_before' => $lockedBefore,
                        'locked_after' => (float) $platformWallet->locked_balance,
                    ], $gatewayMeta),
                    'processed_at' => $now,
                ]);
            }

            $meta = is_array($locked->metadata) ? $locked->metadata : [];
            if ($gatewayMeta !== []) {
                $meta['gateway'] = $gatewayMeta;
            }

            $locked->update([
                'status' => 'paid',
                'paid_at' => $locked->paid_at ?? $now,
                'escrow_locked_at' => $now,
                'escrow_release_at' => $now->copy()->addHours($holdHours),
                'metadata' => $meta,
            ]);

            if ($locked->product) {
                $locked->product->increment('sales_count');
            }

            $justLocked = true;

            return $locked;
        });

        if ($justLocked) {
            $this->notifyInApp(
                $order->buyer_id,
                'Pembelian Produk Digital Berhasil',
                'File "'.($order->product?->title ?? '-').'" ('.$order->invoice_number.') siap diunduh di menu Pembelian Digital RunLink.',
                $order->id
            );
            $this->notifyInApp(
                $order->seller_id,
                'Penjualan Produk Digital RunLink',
                ($order->buyer?->name ?? 'Pembeli').' membeli "'.($order->product?->title ?? '-').'" senilai Rp '.number_format((float) $order->amount, 0, ',', '.').'. Dana masuk saldo setelah masa proteksi.',
                $order->id
            );

            if ($this->getEscrowHoldHours() === 0) {
                return $this->releaseToSeller($order, 'auto_instant');
            }
        }

        return $order;
    }

    public function releaseToSeller(RunLinkDigitalOrder $order, string $reason = 'auto_release'): RunLinkDigitalOrder
    {
        return DB::transaction(function () use ($order, $reason) {
            /** @var RunLinkDigitalOrder $locked */
            $locked = RunLinkDigitalOrder::with('seller')->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['paid', 'disputed'], true)) {
                throw new DomainException('Order ini tidak berada dalam status yang dapat dicairkan.');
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
                    'reference_type' => RunLinkDigitalOrder::class,
                    'reference_id' => $locked->id,
                    'description' => 'Fee platform RunLink '.$locked->fee_percent.'% ('.$locked->invoice_number.')',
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
                    'type' => 'runlink_digital_payout',
                    'amount' => $sellerAmt,
                    'balance_before' => $sellerBefore,
                    'balance_after' => (float) $sellerWallet->balance,
                    'status' => 'completed',
                    'reference_type' => RunLinkDigitalOrder::class,
                    'reference_id' => $locked->id,
                    'description' => 'Pencairan penjualan produk digital '.$locked->invoice_number.' ('.$reason.')',
                    'processed_at' => now(),
                ]);
            }

            $locked->update([
                'status' => 'completed',
                'completed_at' => now(),
                'dispute_resolution' => $locked->status === 'disputed' ? 'release_seller' : $locked->dispute_resolution,
            ]);

            return $locked;
        });
    }

    public function refundBuyer(RunLinkDigitalOrder $order, string $reason = 'admin_refund'): RunLinkDigitalOrder
    {
        return DB::transaction(function () use ($order, $reason) {
            /** @var RunLinkDigitalOrder $locked */
            $locked = RunLinkDigitalOrder::with('buyer')->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['paid', 'disputed'], true)) {
                throw new DomainException('Order ini tidak dapat direfund.');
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
                    'type' => 'runlink_digital_refund',
                    'amount' => $amount,
                    'balance_before' => $before,
                    'balance_after' => (float) $buyerWallet->balance,
                    'status' => 'completed',
                    'reference_type' => RunLinkDigitalOrder::class,
                    'reference_id' => $locked->id,
                    'description' => 'Refund produk digital '.$locked->invoice_number.' ('.$reason.')',
                    'processed_at' => now(),
                ]);
            }

            $locked->update([
                'status' => 'refunded',
                'dispute_resolution' => 'refund_buyer',
            ]);

            return $locked;
        });
    }

    public function releaseDueEscrows(): int
    {
        $ids = RunLinkDigitalOrder::where('status', 'paid')
            ->whereNotNull('escrow_release_at')
            ->where('escrow_release_at', '<=', now())
            ->pluck('id');

        $count = 0;
        foreach ($ids as $id) {
            try {
                $order = RunLinkDigitalOrder::find($id);
                if ($order) {
                    $this->releaseToSeller($order, 'auto_release');
                    $count++;
                }
            } catch (\Throwable $e) {
                Log::error('RunLink escrow auto-release failed for #'.$id.': '.$e->getMessage());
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
                'type' => 'runlink_digital',
                'title' => $title,
                'message' => $message,
                'reference_type' => RunLinkDigitalOrder::class,
                'reference_id' => $orderId,
                'is_read' => false,
            ]);
        } catch (\Throwable $e) {
            Log::warning('RunLinkOrderService notification failed: '.$e->getMessage());
        }
    }
}
