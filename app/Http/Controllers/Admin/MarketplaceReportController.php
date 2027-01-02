<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Marketplace\MarketplaceReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class MarketplaceReportController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $allowed = array_merge(['all'], array_keys(MarketplaceReport::STATUSES));
        if (! in_array($status, $allowed, true)) {
            $status = 'all';
        }

        $tableReady = Schema::hasTable('marketplace_reports');
        $reports = collect();
        $counts = [
            'all' => 0,
            'pending' => 0,
            'reviewed' => 0,
            'confirmed_fraud' => 0,
            'dismissed' => 0,
        ];

        if ($tableReady) {
            $rawCounts = MarketplaceReport::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->toArray();

            foreach (array_keys(MarketplaceReport::STATUSES) as $key) {
                $counts[$key] = (int) ($rawCounts[$key] ?? 0);
                $counts['all'] += $counts[$key];
            }

            $query = MarketplaceReport::with(['product', 'seller', 'reporter', 'reviewer'])
                ->latest();

            if ($status !== 'all') {
                $query->where('status', $status);
            }

            $reports = $query->paginate(20)->withQueryString();
        }

        $withSidebar = true;

        return view('admin.marketplace.reports.index', compact('reports', 'counts', 'status', 'tableReady', 'withSidebar'));
    }

    public function updateStatus(Request $request, MarketplaceReport $report): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(MarketplaceReport::STATUSES)),
            'admin_note' => 'nullable|string|max:1000',
            'deactivate_product' => 'nullable|boolean',
        ]);

        $report->update([
            'status' => $data['status'],
            'admin_note' => $data['admin_note'] ?? $report->admin_note,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        if (! empty($data['deactivate_product']) || $data['status'] === 'confirmed_fraud') {
            if ($report->product) {
                $report->product->update(['is_active' => false]);
            }
        }

        $message = $data['status'] === 'confirmed_fraud'
            ? 'Laporan ditandai penipuan terkonfirmasi. Produk dinonaktifkan dan nomor WA penjual ditandai.'
            : 'Status laporan berhasil diperbarui.';

        return back()->with('success', $message);
    }
}
