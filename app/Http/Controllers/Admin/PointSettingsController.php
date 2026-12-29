<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSettings;
use App\Models\PointRedemption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PointSettingsController extends Controller
{
    public function index(): View
    {
        return view('admin.point-settings.index', [
            'config' => PointRedemption::config(),
            'defaults' => PointRedemption::DEFAULTS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'submit_event' => ['required', 'integer', 'min:0', 'max:100000'],
            'submit_event_daily_limit' => ['required', 'integer', 'min:0', 'max:100'],
            'submit_gpx' => ['required', 'integer', 'min:0', 'max:100000'],
            'submit_gpx_daily_limit' => ['required', 'integer', 'min:0', 'max:100'],
            'create_thread' => ['required', 'integer', 'min:0', 'max:100000'],
            'join_thread' => ['required', 'integer', 'min:0', 'max:100000'],
            'upload_recap' => ['required', 'integer', 'min:0', 'max:100000'],
            'rate_idr' => ['required', 'integer', 'min:1', 'max:10000'],
            'min_redeem' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);

        foreach ($validated as $key => $value) {
            AppSettings::set('points_'.$key, (string) ((int) $value), 'integer', 'points', 'Pengaturan poin: '.$key);
        }

        return redirect()
            ->route('admin.point.settings')
            ->with('success', 'Pengaturan poin kontribusi berhasil disimpan dan langsung aktif.');
    }

    public function reset(): RedirectResponse
    {
        foreach (PointRedemption::DEFAULTS as $key => $value) {
            AppSettings::set('points_'.$key, (string) $value, 'integer', 'points', 'Pengaturan poin: '.$key);
        }

        return redirect()
            ->route('admin.point.settings')
            ->with('success', 'Seluruh nilai poin kontribusi dikembalikan ke default.');
    }
}
