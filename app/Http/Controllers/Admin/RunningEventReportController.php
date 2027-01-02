<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RunningEventReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class RunningEventReportController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $allowed = array_merge(['all'], array_keys(RunningEventReport::STATUSES));
        if (! in_array($status, $allowed, true)) {
            $status = 'all';
        }

        $tableReady = Schema::hasTable('running_event_reports');
        $reports = collect();
        $counts = [
            'all' => 0,
            'pending' => 0,
            'resolved' => 0,
            'dismissed' => 0,
        ];

        if ($tableReady) {
            $raw = RunningEventReport::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->toArray();

            foreach (array_keys(RunningEventReport::STATUSES) as $key) {
                $counts[$key] = (int) ($raw[$key] ?? 0);
                $counts['all'] += $counts[$key];
            }

            $query = RunningEventReport::with(['event', 'reporter', 'reviewer'])->latest();
            if ($status !== 'all') {
                $query->where('status', $status);
            }
            $reports = $query->paginate(20)->withQueryString();
        }

        return view('admin.events.reports', compact('reports', 'counts', 'status', 'tableReady'));
    }

    public function updateStatus(Request $request, RunningEventReport $report): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(RunningEventReport::STATUSES)),
            'admin_note' => 'nullable|string|max:1000',
            'unpublish_event' => 'nullable|boolean',
        ]);

        $report->update([
            'status' => $data['status'],
            'admin_note' => $data['admin_note'] ?? $report->admin_note,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        if (! empty($data['unpublish_event']) && $report->event) {
            $report->event->update(['status' => 'draft']);
        }

        return back()->with('success', 'Status laporan event berhasil diperbarui.');
    }
}
