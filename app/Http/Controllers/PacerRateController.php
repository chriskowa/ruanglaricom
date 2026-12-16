<?php

namespace App\Http\Controllers;

use App\Models\Pacer;
use App\Models\PacerAddon;
use App\Models\PacerRate;
use App\Services\PacerBookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PacerRateController extends Controller
{
    protected function resolveOwnedPacer(): Pacer
    {
        $user = Auth::user();
        if (! $user || ! $user->is_pacer) {
            abort(403, 'Hanya akun pacer yang dapat mengakses halaman ini.');
        }

        $pacer = Pacer::where('user_id', $user->id)->first();
        if (! $pacer) {
            abort(404, 'Profil pacer tidak ditemukan.');
        }

        return $pacer;
    }

    public function index(PacerBookingService $bookingService)
    {
        $pacer = $this->resolveOwnedPacer();
        $rates = $pacer->rates()->with('addons')->get();
        $feePercent = $bookingService->getPacerFeePercent();
        $addonPresets = PacerAddon::SYSTEM_PRESETS;

        return view('pacer.rates.index', compact('pacer', 'rates', 'feePercent', 'addonPresets'));
    }

    public function store(Request $request)
    {
        $pacer = $this->resolveOwnedPacer();

        $rules = [
            'label' => ['required', 'string', 'max:80'],
            'pricing_type' => ['required', 'in:distance,hourly,race_package'],
            'distance_code' => ['nullable', 'in:5k,10k,hm,fm,custom'],
            'distance_km' => ['nullable', 'numeric', 'min:1', 'max:200'],
            'duration_minutes' => ['nullable', 'integer', 'min:30', 'max:600'],
            'price' => ['required', 'integer', 'min:'.PacerRate::MIN_PRICE, 'max:'.PacerRate::MAX_PRICE],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:99'],
            'agree_policies' => [$pacer->drink_support_agreed_at && $pacer->terms_agreed_at ? 'nullable' : 'accepted'],
        ];

        $data = $request->validate($rules, [
            'price.min' => 'Tarif minimal Rp '.number_format(PacerRate::MIN_PRICE, 0, ',', '.').'.',
            'price.max' => 'Tarif maksimal Rp '.number_format(PacerRate::MAX_PRICE, 0, ',', '.').'.',
            'agree_policies.accepted' => 'Kamu wajib menyetujui syarat wajib pacer (support drink, kesesuaian pace, dan transaksi dalam platform).',
        ]);

        if ($request->boolean('agree_policies')) {
            $now = now();
            $pacer->update([
                'drink_support_agreed_at' => $pacer->drink_support_agreed_at ?? $now,
                'terms_agreed_at' => $pacer->terms_agreed_at ?? $now,
            ]);
        }

        $pacer->rates()->create([
            'label' => trim($data['label']),
            'pricing_type' => $data['pricing_type'],
            'distance_code' => $data['pricing_type'] === 'distance' ? ($data['distance_code'] ?? '10k') : null,
            'distance_km' => ($data['pricing_type'] === 'distance' && ($data['distance_code'] ?? null) === 'custom') ? ($data['distance_km'] ?? null) : null,
            'duration_minutes' => $data['pricing_type'] === 'hourly' ? ($data['duration_minutes'] ?? 60) : null,
            'price' => (int) $data['price'],
            'is_active' => true,
            'sort_order' => (int) ($data['sort_order'] ?? $pacer->rates()->count()),
        ]);

        return back()->with('success', 'Tarif baru berhasil ditambahkan.');
    }

    public function update(Request $request, PacerRate $rate)
    {
        $pacer = $this->resolveOwnedPacer();
        if ($rate->pacer_id !== $pacer->id) {
            abort(403);
        }

        $data = $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'pricing_type' => ['required', 'in:distance,hourly,race_package'],
            'distance_code' => ['nullable', 'in:5k,10k,hm,fm,custom'],
            'distance_km' => ['nullable', 'numeric', 'min:1', 'max:200'],
            'duration_minutes' => ['nullable', 'integer', 'min:30', 'max:600'],
            'price' => ['required', 'integer', 'min:'.PacerRate::MIN_PRICE, 'max:'.PacerRate::MAX_PRICE],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $rate->update([
            'label' => trim($data['label']),
            'pricing_type' => $data['pricing_type'],
            'distance_code' => $data['pricing_type'] === 'distance' ? ($data['distance_code'] ?? '10k') : null,
            'distance_km' => ($data['pricing_type'] === 'distance' && ($data['distance_code'] ?? null) === 'custom') ? ($data['distance_km'] ?? null) : null,
            'duration_minutes' => $data['pricing_type'] === 'hourly' ? ($data['duration_minutes'] ?? 60) : null,
            'price' => (int) $data['price'],
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $rate->is_active,
        ]);

        return back()->with('success', 'Tarif berhasil diperbarui.');
    }

    public function destroy(PacerRate $rate)
    {
        $pacer = $this->resolveOwnedPacer();
        if ($rate->pacer_id !== $pacer->id) {
            abort(403);
        }

        $rate->delete();

        return back()->with('success', 'Tarif berhasil dihapus.');
    }

    public function storeAddon(Request $request, PacerRate $rate)
    {
        $pacer = $this->resolveOwnedPacer();
        if ($rate->pacer_id !== $pacer->id) {
            abort(403);
        }

        if ($rate->addons()->count() >= PacerAddon::MAX_PER_RATE) {
            return back()->with('error', 'Maksimal '.PacerAddon::MAX_PER_RATE.' addon per tarif.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'unit' => ['required', 'in:per_race,per_hour'],
            'price' => ['required', 'integer', 'min:10000', 'max:5000000'],
        ]);

        $rate->addons()->create([
            'name' => trim($data['name']),
            'unit' => $data['unit'],
            'price' => (int) $data['price'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Addon berhasil ditambahkan ke tarif '.$rate->label.'.');
    }

    public function destroyAddon(PacerAddon $addon)
    {
        $pacer = $this->resolveOwnedPacer();
        $addon->load('rate');
        if (! $addon->rate || $addon->rate->pacer_id !== $pacer->id) {
            abort(403);
        }

        $addon->delete();

        return back()->with('success', 'Addon berhasil dihapus.');
    }
}
