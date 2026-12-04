<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Event;
use App\Models\EventPayout;
use App\Models\Participant;
use App\Models\Transaction;
use App\Services\EventReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class EventFinanceReportController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $eventsQuery = Event::query()
            ->with('user')
            ->select(['id', 'name', 'user_id', 'start_at', 'created_at'])
            ->orderByDesc('created_at');

        if ($q !== '') {
            $eventsQuery->where(function ($qq) use ($q) {
                $qq->where('name', 'like', "%{$q}%")
                    ->orWhereHas('user', function ($u) use ($q) {
                        $u->where('name', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%");
                    });
            });
        }

        $events = $eventsQuery->paginate(20)->withQueryString();

        return view('admin.reports.event-finance.index', [
            'events' => $events,
            'q' => $q,
        ]);
    }

    private function calculateFinanceReport(Event $event)
    {
        $event->load('user');

        $paidStatuses = ['paid', 'settlement', 'capture', 'cod'];

        $paidTransactions = Transaction::query()
            ->where('event_id', $event->id)
            ->whereIn('payment_status', $paidStatuses)
            ->with([
                'coupon:id,code',
                'participants:id,transaction_id,name,addons',
            ])
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();

        $pendingAgg = Transaction::query()
            ->where('event_id', $event->id)
            ->where('payment_status', 'pending')
            ->selectRaw('COUNT(*) as tx_count')
            ->selectRaw('COALESCE(SUM(final_amount), 0) as final_amount')
            ->first();

        $pendingParticipants = Participant::query()
            ->whereHas('transaction', function ($q) use ($event) {
                $q->where('event_id', $event->id)->where('payment_status', 'pending');
            })
            ->count();

        $channelDefinitions = [
            'midtrans_settled' => [
                'key' => 'midtrans_settled',
                'label' => 'Midtrans Otomatis (Settlement)',
                'sublabel' => 'Production settlement / capture',
                'group' => 'platform',
                'badge' => 'Dana Platform',
                'always_show' => true,
            ],
            'moota_verified' => [
                'key' => 'moota_verified',
                'label' => 'Moota Otomatis (Terverifikasi)',
                'sublabel' => 'Mutasi bank otomatis',
                'group' => 'platform',
                'badge' => 'Dana Platform',
                'always_show' => false,
            ],
            'midtrans_manual' => [
                'key' => 'midtrans_manual',
                'label' => 'Midtrans Manual / Non-Settlement',
                'sublabel' => 'Status pending, expire, kosong, atau sandbox',
                'group' => 'warning',
                'badge' => 'Non-Settlement',
                'always_show' => true,
            ],
            'moota_manual' => [
                'key' => 'moota_manual',
                'label' => 'Moota Manual (Non-Auto)',
                'sublabel' => 'Tanpa ID mutasi otomatis Moota',
                'group' => 'warning',
                'badge' => 'Non-Settlement',
                'always_show' => false,
            ],
            'manual_transfer' => [
                'key' => 'manual_transfer',
                'label' => 'Transfer Bank Manual',
                'sublabel' => 'Transfer langsung dengan bukti bayar',
                'group' => 'offline',
                'badge' => 'Offline / Manual',
                'always_show' => true,
            ],
            'manual' => [
                'key' => 'manual',
                'label' => 'Input Manual (Admin / EO)',
                'sublabel' => 'Pendaftaran manual dari panel peserta',
                'group' => 'offline',
                'badge' => 'Offline / Manual',
                'always_show' => true,
            ],
            'manual_csv' => [
                'key' => 'manual_csv',
                'label' => 'Import CSV (Manual CSV)',
                'sublabel' => 'Data impor peserta offline',
                'group' => 'offline',
                'badge' => 'Offline / Manual',
                'always_show' => true,
            ],
            'cod' => [
                'key' => 'cod',
                'label' => 'Bayar di Tempat (COD)',
                'sublabel' => 'Pembayaran tunai / langsung di lokasi',
                'group' => 'offline',
                'badge' => 'Offline / Manual',
                'always_show' => false,
            ],
            'free' => [
                'key' => 'free',
                'label' => 'Gratis / Kupon 100%',
                'sublabel' => 'Transaksi registrasi Rp 0',
                'group' => 'free',
                'badge' => 'Gratis',
                'always_show' => true,
            ],
            'other' => [
                'key' => 'other',
                'label' => 'Lainnya',
                'sublabel' => 'Kanal pembayaran lainnya',
                'group' => 'offline',
                'badge' => 'Offline / Manual',
                'always_show' => false,
            ],
        ];

        $paymentChannels = [];
        foreach ($channelDefinitions as $key => $def) {
            $paymentChannels[$key] = array_merge($def, [
                'tx_count' => 0,
                'participants_count' => 0,
                'total_original' => 0.0,
                'discount_amount' => 0.0,
                'admin_fee' => 0.0,
                'unique_code' => 0.0,
                'final_amount' => 0.0,
                'eo_amount' => 0.0,
            ]);
        }

        $paidSummary = [
            'tx_count' => 0,
            'participants_count' => 0,
            'total_original' => 0.0,
            'discount_amount' => 0.0,
            'admin_fee' => 0.0,
            'final_amount' => 0.0,
            'unique_code' => 0.0,
            'eo_amount' => 0.0,
            'verified_eo_amount' => 0.0,
            'verified_tx_count' => 0,
            'verified_participants_count' => 0,
            'verified_admin_fee' => 0.0,
            'offline_manual_eo_amount' => 0.0,
            'offline_manual_tx_count' => 0,
            'offline_manual_participants_count' => 0,
            'midtrans_manual_eo_amount' => 0.0,
            'midtrans_manual_tx_count' => 0,
            'midtrans_manual_participants_count' => 0,
            'non_platform_eo_amount' => 0.0,
        ];

        $couponBuckets = [];
        $addonsSummary = [
            'total_amount' => 0.0,
            'by_name' => [],
        ];
        $nonSettledMidtrans = [];

        foreach ($paidTransactions as $tx) {
            $orig = max(0.0, (float) ($tx->total_original ?? 0));
            $disc = max(0.0, (float) ($tx->discount_amount ?? 0));
            $final = max(0.0, (float) ($tx->final_amount ?? 0));
            $netCalc = EventReportService::calculateTransactionNet($tx);
            $effectiveFee = $netCalc['effective_fee'];
            $effectiveUnique = $netCalc['effective_unique_code'];
            $eoAmount = $netCalc['net_eo'];

            $txParticipants = $tx->participants;
            $pCount = $txParticipants->count();

            // Addons breakdown
            foreach ($txParticipants as $p) {
                $addons = is_array($p->addons) ? $p->addons : [];
                foreach ($addons as $a) {
                    if (is_array($a)) {
                        $price = (float) ($a['price'] ?? $a['value'] ?? 0);
                        $name = (string) ($a['name'] ?? 'Unknown');
                        $addonsSummary['total_amount'] += $price;
                        if (! isset($addonsSummary['by_name'][$name])) {
                            $addonsSummary['by_name'][$name] = [
                                'count' => 0,
                                'total_amount' => 0.0,
                            ];
                        }
                        $addonsSummary['by_name'][$name]['count']++;
                        $addonsSummary['by_name'][$name]['total_amount'] += $price;
                    }
                }
            }

            // Classify payment channel
            $gateway = strtolower(trim((string) ($tx->payment_gateway ?? '')));
            $mode = strtolower(trim((string) ($tx->midtrans_mode ?? 'production')));
            $orderId = trim((string) ($tx->midtrans_order_id ?? ''));
            $mtStatus = strtolower(trim((string) ($tx->midtrans_transaction_status ?? '')));
            $isSandbox = ($mode === 'sandbox')
                || str_starts_with($orderId, 'EVENT-SBX-')
                || str_starts_with($orderId, 'TEST-');

            $isPlatformVerified = false;
            if ($gateway === 'midtrans') {
                if ($final <= 0) {
                    $channelKey = 'free';
                } elseif (! $isSandbox && $orderId !== '' && in_array($mtStatus, ['settlement', 'capture'], true)) {
                    $channelKey = 'midtrans_settled';
                    $isPlatformVerified = true;
                } else {
                    $channelKey = 'midtrans_manual';
                }
            } elseif ($gateway === 'moota') {
                if ($final <= 0) {
                    $channelKey = 'free';
                } elseif (! empty($tx->moota_transaction_id) || ! empty($tx->payment_gateway_reference)) {
                    $channelKey = 'moota_verified';
                    $isPlatformVerified = true;
                } else {
                    $channelKey = 'moota_manual';
                }
            } elseif (array_key_exists($gateway, $paymentChannels)) {
                $channelKey = $gateway;
            } elseif ($final <= 0) {
                $channelKey = 'free';
            } else {
                $channelKey = 'other';
            }

            // Overall paid summary
            $paidSummary['tx_count']++;
            $paidSummary['participants_count'] += $pCount;
            $paidSummary['total_original'] += $orig;
            $paidSummary['discount_amount'] += $disc;
            $paidSummary['admin_fee'] += $effectiveFee;
            $paidSummary['final_amount'] += $final;
            $paidSummary['unique_code'] += $effectiveUnique;
            $paidSummary['eo_amount'] += $eoAmount;

            if ($isPlatformVerified) {
                $paidSummary['verified_eo_amount'] += $eoAmount;
                $paidSummary['verified_tx_count']++;
                $paidSummary['verified_participants_count'] += $pCount;
                $paidSummary['verified_admin_fee'] += $effectiveFee;
            } else {
                $paidSummary['non_platform_eo_amount'] += $eoAmount;
                if ($channelKey === 'midtrans_manual') {
                    $paidSummary['midtrans_manual_eo_amount'] += $eoAmount;
                    $paidSummary['midtrans_manual_tx_count']++;
                    $paidSummary['midtrans_manual_participants_count'] += $pCount;

                    $reason = $isSandbox
                        ? 'Sandbox / Testing'
                        : ($orderId === ''
                            ? 'Tanpa Order ID Midtrans (Paid Manual)'
                            : 'Status Midtrans: '.strtoupper($mtStatus ?: 'KOSONG'));
                    $picData = is_array($tx->pic_data) ? $tx->pic_data : [];
                    $nonSettledMidtrans[] = [
                        'id' => $tx->id,
                        'public_ref' => $tx->public_ref ?: ('REG-'.$tx->id),
                        'midtrans_order_id' => $orderId !== '' ? $orderId : '-',
                        'reason' => $reason,
                        'pic_name' => (string) ($picData['name'] ?? '-'),
                        'participants_names' => $txParticipants->pluck('name')->filter()->implode(', ') ?: '-',
                        'participants_count' => $pCount,
                        'final_amount' => $final,
                        'eo_amount' => $eoAmount,
                        'paid_at' => $tx->paid_at ? $tx->paid_at->format('d M Y H:i') : ($tx->created_at ? $tx->created_at->format('d M Y H:i') : '-'),
                    ];
                } elseif ($channelKey !== 'free') {
                    $paidSummary['offline_manual_eo_amount'] += $eoAmount;
                    $paidSummary['offline_manual_tx_count']++;
                    $paidSummary['offline_manual_participants_count'] += $pCount;
                }
            }

            // Channel bucket
            $paymentChannels[$channelKey]['tx_count']++;
            $paymentChannels[$channelKey]['participants_count'] += $pCount;
            $paymentChannels[$channelKey]['total_original'] += $orig;
            $paymentChannels[$channelKey]['discount_amount'] += $disc;
            $paymentChannels[$channelKey]['admin_fee'] += $effectiveFee;
            $paymentChannels[$channelKey]['unique_code'] += $effectiveUnique;
            $paymentChannels[$channelKey]['final_amount'] += $final;
            $paymentChannels[$channelKey]['eo_amount'] += $eoAmount;

            // Coupon bucket
            $cKey = $tx->coupon_id ? (string) $tx->coupon_id : '__none__';
            if (! isset($couponBuckets[$cKey])) {
                $couponBuckets[$cKey] = [
                    'coupon_code' => $tx->coupon ? $tx->coupon->code : '-',
                    'tx_count' => 0,
                    'participants_count' => 0,
                    'total_original' => 0.0,
                    'discount_amount' => 0.0,
                    'admin_fee' => 0.0,
                    'unique_code' => 0.0,
                    'final_amount' => 0.0,
                    'eo_amount' => 0.0,
                ];
            }
            $couponBuckets[$cKey]['tx_count']++;
            $couponBuckets[$cKey]['participants_count'] += $pCount;
            $couponBuckets[$cKey]['total_original'] += $orig;
            $couponBuckets[$cKey]['discount_amount'] += $disc;
            $couponBuckets[$cKey]['admin_fee'] += $effectiveFee;
            $couponBuckets[$cKey]['unique_code'] += $effectiveUnique;
            $couponBuckets[$cKey]['final_amount'] += $final;
            $couponBuckets[$cKey]['eo_amount'] += $eoAmount;
        }

        uasort($addonsSummary['by_name'], function ($a, $b) {
            return $b['total_amount'] <=> $a['total_amount'];
        });

        $couponRows = array_values($couponBuckets);
        usort($couponRows, function ($a, $b) {
            return $b['participants_count'] <=> $a['participants_count'];
        });

        $visibleChannels = array_values(array_filter($paymentChannels, function ($ch) {
            return $ch['tx_count'] > 0 || ! empty($ch['always_show']);
        }));

        // Legacy registration_breakdown kept accurate & aligned (Online Verified vs Midtrans Manual vs Manual/Offline vs CSV)
        $registrationBreakdown = [
            'online_verified' => [
                'name' => 'Midtrans / Moota Terverifikasi (Dana Platform)',
                'tx_count' => $paymentChannels['midtrans_settled']['tx_count'] + $paymentChannels['moota_verified']['tx_count'],
                'participants_count' => $paymentChannels['midtrans_settled']['participants_count'] + $paymentChannels['moota_verified']['participants_count'],
                'total_original' => $paymentChannels['midtrans_settled']['total_original'] + $paymentChannels['moota_verified']['total_original'],
                'discount_amount' => $paymentChannels['midtrans_settled']['discount_amount'] + $paymentChannels['moota_verified']['discount_amount'],
                'admin_fee' => $paymentChannels['midtrans_settled']['admin_fee'] + $paymentChannels['moota_verified']['admin_fee'],
                'unique_code' => $paymentChannels['midtrans_settled']['unique_code'] + $paymentChannels['moota_verified']['unique_code'],
                'final_amount' => $paymentChannels['midtrans_settled']['final_amount'] + $paymentChannels['moota_verified']['final_amount'],
                'eo_amount' => $paymentChannels['midtrans_settled']['eo_amount'] + $paymentChannels['moota_verified']['eo_amount'],
            ],
            'manual_transfer_offline' => [
                'name' => 'Transfer Manual / Input Manual / COD (Offline)',
                'tx_count' => $paymentChannels['manual_transfer']['tx_count'] + $paymentChannels['manual']['tx_count'] + $paymentChannels['cod']['tx_count'] + $paymentChannels['other']['tx_count'],
                'participants_count' => $paymentChannels['manual_transfer']['participants_count'] + $paymentChannels['manual']['participants_count'] + $paymentChannels['cod']['participants_count'] + $paymentChannels['other']['participants_count'],
                'total_original' => $paymentChannels['manual_transfer']['total_original'] + $paymentChannels['manual']['total_original'] + $paymentChannels['cod']['total_original'] + $paymentChannels['other']['total_original'],
                'discount_amount' => $paymentChannels['manual_transfer']['discount_amount'] + $paymentChannels['manual']['discount_amount'] + $paymentChannels['cod']['discount_amount'] + $paymentChannels['other']['discount_amount'],
                'admin_fee' => $paymentChannels['manual_transfer']['admin_fee'] + $paymentChannels['manual']['admin_fee'] + $paymentChannels['cod']['admin_fee'] + $paymentChannels['other']['admin_fee'],
                'unique_code' => $paymentChannels['manual_transfer']['unique_code'] + $paymentChannels['manual']['unique_code'] + $paymentChannels['cod']['unique_code'] + $paymentChannels['other']['unique_code'],
                'final_amount' => $paymentChannels['manual_transfer']['final_amount'] + $paymentChannels['manual']['final_amount'] + $paymentChannels['cod']['final_amount'] + $paymentChannels['other']['final_amount'],
                'eo_amount' => $paymentChannels['manual_transfer']['eo_amount'] + $paymentChannels['manual']['eo_amount'] + $paymentChannels['cod']['eo_amount'] + $paymentChannels['other']['eo_amount'],
            ],
            'manual_csv' => [
                'name' => 'Import CSV (Manual CSV)',
                'tx_count' => $paymentChannels['manual_csv']['tx_count'],
                'participants_count' => $paymentChannels['manual_csv']['participants_count'],
                'total_original' => $paymentChannels['manual_csv']['total_original'],
                'discount_amount' => $paymentChannels['manual_csv']['discount_amount'],
                'admin_fee' => $paymentChannels['manual_csv']['admin_fee'],
                'unique_code' => $paymentChannels['manual_csv']['unique_code'],
                'final_amount' => $paymentChannels['manual_csv']['final_amount'],
                'eo_amount' => $paymentChannels['manual_csv']['eo_amount'],
            ],
        ];

        $payouts = collect();
        $settled = 0.0;
        if (Schema::hasTable('event_payouts')) {
            $payouts = EventPayout::query()
                ->where('event_id', $event->id)
                ->orderByDesc(DB::raw('COALESCE(paid_at, created_at)'))
                ->get();
            $settled = (float) $payouts->where('status', 'completed')->sum('amount');
        }

        $remainingVerified = round($paidSummary['verified_eo_amount'] - $settled, 2);
        $remainingAll = round($paidSummary['eo_amount'] - $settled, 2);

        return [
            'paid' => $paidSummary,
            'pending' => [
                'tx_count' => (int) ($pendingAgg->tx_count ?? 0),
                'participants_count' => (int) $pendingParticipants,
                'final_amount' => (float) ($pendingAgg->final_amount ?? 0),
            ],
            'payouts' => $payouts,
            'settled_amount' => $settled,
            'remaining_amount' => $remainingVerified,
            'remaining_all_amount' => $remainingAll,
            'coupon_rows' => $couponRows,
            'addons' => $addonsSummary,
            'payment_channels' => $visibleChannels,
            'non_settled_midtrans' => $nonSettledMidtrans,
            'registration_breakdown' => $registrationBreakdown,
        ];
    }

    public function show(Event $event)
    {
        $data = $this->calculateFinanceReport($event);
        return view('admin.reports.event-finance.show', array_merge(['event' => $event], $data));
    }

    public function exportExcel(Event $event)
    {
        $data = $this->calculateFinanceReport($event);
        $filename = 'finance_report_' . $event->slug . '_' . date('Y-m-d') . '.xlsx';

        return response()->streamDownload(function () use ($event, $data) {
            $writer = new \OpenSpout\Writer\XLSX\Writer;
            $writer->openToFile('php://output');

            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'LAPORAN KEUANGAN EVENT: ' . strtoupper($event->name)
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Penyelenggara / EO: ' . ($event->user ? $event->user->name : '-')
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Tanggal Laporan: ' . date('d M Y H:i')
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([]));

            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['RINGKASAN UTAMA']));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Parameter', 'Nilai'
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Hak EO Terverifikasi (Midtrans/Moota Platform)', $data['paid']['verified_eo_amount']
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Pembayaran Offline / Manual / Non-Settlement', $data['paid']['non_platform_eo_amount']
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Total Hak EO Semua Jalur (Tanpa Kode Unik & Fee)', $data['paid']['eo_amount']
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Sudah Dibayar Admin (Payout)', $data['settled_amount']
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Sisa Harus Dibayar Admin (Dana Platform)', $data['remaining_amount']
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Total Transaksi Lunas', $data['paid']['tx_count']
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Total Peserta Lunas', $data['paid']['participants_count']
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([]));

            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['DETAIL TRANSAKSI LUNAS']));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Item', 'Nominal'
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Gross Revenue (Termasuk Addons)', $data['paid']['total_original']
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Total Addons', $data['addons']['total_amount']
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Net Tiket (Tanpa Addons)', $data['paid']['total_original'] - $data['addons']['total_amount']
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Diskon Kupon', $data['paid']['discount_amount']
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Platform Fee', $data['paid']['admin_fee']
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Unique Code', $data['paid']['unique_code']
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Total Dibayar Peserta', $data['paid']['final_amount']
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([]));

            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['TRANSAKSI PENDING']));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Jumlah Transaksi Pending', $data['pending']['tx_count']
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Jumlah Peserta Pending', $data['pending']['participants_count']
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Nominal Pending', $data['pending']['final_amount']
            ]));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([]));

            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['BREAKDOWN ADDONS (LUNAS)']));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Nama Addon', 'Terjual (Qty)', 'Total Nominal'
            ]));
            foreach ($data['addons']['by_name'] as $name => $info) {
                $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                    $name, $info['count'], $info['total_amount']
                ]));
            }
            if (empty($data['addons']['by_name'])) {
                $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['-', '-', 0]));
            }
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([]));

            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['LAPORAN SUMBER PEMBAYARAN (MIDTRANS / OFFLINE / MANUAL)']));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Sumber Pembayaran', 'Kategori Dana', 'Transaksi', 'Peserta', 'Gross', 'Diskon', 'Platform Fee', 'Kode Unik', 'Dibayar Peserta', 'Hak EO (Net)'
            ]));
            foreach ($data['payment_channels'] as $ch) {
                $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                    $ch['label'],
                    $ch['badge'],
                    $ch['tx_count'],
                    $ch['participants_count'],
                    $ch['total_original'],
                    $ch['discount_amount'],
                    $ch['admin_fee'],
                    $ch['unique_code'],
                    $ch['final_amount'],
                    $ch['eo_amount'],
                ]));
            }
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([]));

            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['BREAKDOWN KUPON (LUNAS)']));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Kode Kupon', 'Transaksi', 'Peserta', 'Diskon', 'Fee', 'Hak EO'
            ]));
            foreach ($data['coupon_rows'] as $r) {
                $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                    $r['coupon_code'],
                    $r['tx_count'],
                    $r['participants_count'],
                    $r['discount_amount'],
                    $r['admin_fee'],
                    $r['eo_amount']
                ]));
            }
            if (empty($data['coupon_rows'])) {
                $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['-', 0, 0, 0, 0, 0]));
            }
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([]));

            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['RIWAYAT PAYOUT']));
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                'Tanggal Payout', 'Metode', 'Peserta', 'Catatan', 'Nominal'
            ]));
            foreach ($data['payouts'] as $p) {
                $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues([
                    $p->paid_at ? $p->paid_at->format('Y-m-d H:i') : ($p->created_at ? $p->created_at->format('Y-m-d H:i') : '-'),
                    $p->method ?: '-',
                    $p->participants_count ?: '-',
                    $p->notes ?: '-',
                    $p->amount
                ]));
            }
            if ($data['payouts']->isEmpty()) {
                $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['-', '-', '-', '-', 0]));
            }

            $writer->close();
        }, $filename);
    }

    public function storePayout(Request $request, Event $event)
    {
        if (! Schema::hasTable('event_payouts')) {
            abort(503, 'event_payouts table not found. Please run migrations.');
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'participants_count' => 'nullable|integer|min:1|max:1000000',
            'paid_at' => 'nullable|date',
            'method' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:2000',
        ]);

        EventPayout::create([
            'event_id' => $event->id,
            'created_by' => $request->user()->id,
            'amount' => $validated['amount'],
            'participants_count' => $validated['participants_count'] ?? null,
            'paid_at' => $validated['paid_at'] ?? now(),
            'method' => $validated['method'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => 'completed',
        ]);

        return redirect()
            ->route('admin.reports.event-finance.show', $event)
            ->with('success', 'Payout berhasil dicatat.');
    }

    public function destroyPayout(EventPayout $payout)
    {
        if (! Schema::hasTable('event_payouts')) {
            abort(503, 'event_payouts table not found. Please run migrations.');
        }

        $payout->update(['status' => 'cancelled']);

        return redirect()
            ->route('admin.reports.event-finance.show', $payout->event_id)
            ->with('success', 'Payout dibatalkan.');
    }

    public function updatePayout(Request $request, EventPayout $payout)
    {
        if (! Schema::hasTable('event_payouts')) {
            abort(503, 'event_payouts table not found. Please run migrations.');
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'participants_count' => 'nullable|integer|min:1|max:1000000',
            'paid_at' => 'nullable|date',
            'method' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:2000',
        ]);

        $payout->update([
            'amount' => $validated['amount'],
            'participants_count' => $validated['participants_count'] ?? null,
            'paid_at' => $validated['paid_at'] ?? $payout->paid_at,
            'method' => $validated['method'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('admin.reports.event-finance.show', $payout->event_id)
            ->with('success', 'Payout berhasil diperbarui.');
    }
}
