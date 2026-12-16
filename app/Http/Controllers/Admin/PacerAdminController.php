<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PacerStatus;
use App\Helpers\WhatsApp;
use App\Http\Controllers\Controller;
use App\Models\FeeConfig;
use App\Models\Notification;
use App\Models\Pacer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PacerAdminController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'pending_review');
        $search = trim((string) $request->query('search', ''));

        $query = Pacer::with(['user.city', 'reviewer'])
            ->withCount(['rates', 'bookings', 'reviews']);

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nickname', 'like', "%{$search}%")
                    ->orWhere('seo_slug', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $pacers = $query->latest('id')->paginate(20)->withQueryString();

        $counts = [
            'pending_review' => Pacer::where('status', PacerStatus::PENDING_REVIEW->value)->count(),
            'active' => Pacer::where('status', PacerStatus::ACTIVE->value)->count(),
            'suspended' => Pacer::where('status', PacerStatus::SUSPENDED->value)->count(),
            'all' => Pacer::count(),
        ];

        $feeConfig = FeeConfig::firstOrCreate(
            ['module' => 'pacer'],
            ['fee_percentage' => 10.00, 'is_active' => true]
        );

        return view('admin.pacers.index', compact('pacers', 'counts', 'status', 'search', 'feeConfig'));
    }

    public function approve(Pacer $pacer)
    {
        $pacer->load('user');

        $pacer->update([
            'status' => PacerStatus::ACTIVE->value,
            'verified' => true,
            'reviewed_at' => now(),
            'reviewed_by' => Auth::id(),
            'rejection_note' => null,
            'drink_support_agreed_at' => $pacer->drink_support_agreed_at ?? now(),
            'terms_agreed_at' => $pacer->terms_agreed_at ?? now(),
        ]);

        if ($pacer->user) {
            $pacer->user->update([
                'is_pacer' => true,
                'is_active' => true,
            ]);

            Notification::create([
                'user_id' => $pacer->user->id,
                'type' => 'pacer_verification',
                'title' => 'Akun Pacer Disetujui',
                'message' => 'Selamat! Profil pacer kamu sudah aktif & terverifikasi. Atur tarif dan addon di menu Tarif Saya.',
                'reference_type' => Pacer::class,
                'reference_id' => $pacer->id,
                'is_read' => false,
            ]);

            try {
                Mail::raw(
                    "Halo {$pacer->user->name},\n\nAkun Pacer RuangLari kamu telah diverifikasi dan AKTIF!\nKamu sudah bisa mengatur tarif, addon dokumentasi, dan menerima booking di: ".route('pacer.rates.index')."\n\nSalam lari,\nTim RuangLari",
                    fn ($m) => $m->to($pacer->user->email)->subject('Selamat! Akun Pacer RuangLari Kamu Aktif')
                );
            } catch (\Throwable $e) {
                Log::warning('Admin pacer approve mail failed: '.$e->getMessage());
            }

            $wa = $pacer->whatsapp ?: ($pacer->user->phone ?? null);
            if ($wa) {
                try {
                    WhatsApp::send(
                        $wa,
                        "*Akun Pacer Disetujui*\nSelamat {$pacer->user->name}! Profil Pacer RuangLari kamu sudah terverifikasi & aktif. Segera atur tarif dan addon kamu di: ".route('pacer.rates.index')
                    );
                } catch (\Throwable $e) {
                    Log::warning('Admin pacer approve WA failed: '.$e->getMessage());
                }
            }
        }

        return back()->with('success', 'Pacer '.($pacer->user?->name ?? $pacer->seo_slug).' disetujui & diaktifkan.');
    }

    public function reject(Request $request, Pacer $pacer)
    {
        $data = $request->validate([
            'rejection_note' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'rejection_note.required' => 'Catatan alasan penolakan atau penonaktifan wajib diisi.',
        ]);

        $pacer->load('user');

        $pacer->update([
            'status' => PacerStatus::SUSPENDED->value,
            'verified' => false,
            'reviewed_at' => now(),
            'reviewed_by' => Auth::id(),
            'rejection_note' => trim($data['rejection_note']),
        ]);

        if ($pacer->user) {
            Notification::create([
                'user_id' => $pacer->user->id,
                'type' => 'pacer_verification',
                'title' => 'Status Pacer Dinonaktifkan / Ditolak',
                'message' => 'Catatan admin: '.$data['rejection_note'],
                'reference_type' => Pacer::class,
                'reference_id' => $pacer->id,
                'is_read' => false,
            ]);

            $wa = $pacer->whatsapp ?: ($pacer->user->phone ?? null);
            if ($wa) {
                try {
                    WhatsApp::send(
                        $wa,
                        "*Update Verifikasi Pacer RuangLari*\nHalo {$pacer->user->name}, pengajuan/status pacer kamu saat ini belum dapat diaktifkan.\nCatatan admin: {$data['rejection_note']}"
                    );
                } catch (\Throwable $e) {
                    Log::warning('Admin pacer reject WA failed: '.$e->getMessage());
                }
            }
        }

        return back()->with('success', 'Status pacer diperbarui menjadi dinonaktifkan dengan catatan.');
    }

    public function updateFee(Request $request)
    {
        $data = $request->validate([
            'fee_percentage' => ['required', 'numeric', 'min:0', 'max:50'],
        ]);

        FeeConfig::updateOrCreate(
            ['module' => 'pacer'],
            [
                'fee_percentage' => round((float) $data['fee_percentage'], 2),
                'is_active' => true,
            ]
        );

        return back()->with('success', 'Fee platform modul Pacer diperbarui menjadi '.number_format((float) $data['fee_percentage'], 2).'%.');
    }
}
