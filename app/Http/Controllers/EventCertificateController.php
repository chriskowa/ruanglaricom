<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Participant;
use App\Services\EventCertificateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class EventCertificateController extends Controller
{
    public function podiumJson(string $slug, EventCertificateService $service): JsonResponse
    {
        $event = Event::where('slug', $slug)->firstOrFail();

        return response()->json([
            'enabled' => $service->isPodiumSectionEnabled($event),
            'event' => [
                'name' => $event->name,
                'slug' => $event->slug,
            ],
            'groups' => $service->getPodiumGroups($event),
        ]);
    }

    public function download(Request $request, string $slug, string $bib, EventCertificateService $service): Response
    {
        $event = Event::where('slug', $slug)->with('city')->firstOrFail();
        $normalized = trim($bib);
        if ($normalized === '') {
            abort(404, 'Nomor BIB tidak valid.');
        }

        $baseQuery = Participant::query()
            ->with(['category', 'transaction'])
            ->whereHas('transaction', function ($q) use ($event) {
                $q->where('event_id', $event->id)
                    ->whereIn('payment_status', EventCertificateService::VALID_PAYMENT_STATUSES);
            });

        $participant = (clone $baseQuery)
            ->whereRaw('LOWER(TRIM(bib_number)) = ?', [mb_strtolower($normalized)])
            ->first();

        if (! $participant) {
            $escaped = addcslashes($normalized, '%_\\');
            $suffix = (clone $baseQuery)
                ->where(function ($q) use ($escaped) {
                    $q->where('bib_number', 'like', '%-'.$escaped)
                        ->orWhere('bib_number', 'like', '%_'.$escaped);
                })
                ->limit(2)
                ->get();
            if ($suffix->count() === 1) {
                $participant = $suffix->first();
            }
        }

        if (! $participant) {
            abort(404, 'Nomor BIB tidak ditemukan atau pembayaran belum lunas pada event ini.');
        }

        if (! $service->isEligible($event, $participant)) {
            abort(403, 'E-certificate hanya tersedia untuk peserta yang sudah lunas dan telah mengambil racepack (picked up).');
        }

        $format = $request->query('format') === 'landscape' ? 'landscape' : 'story';
        $jpg = $service->renderJpg($event, $participant, $format);
        $safeBib = preg_replace('/[^A-Za-z0-9_-]/', '', $normalized) ?: 'bib';
        $slugPart = Str::slug($event->slug) ?: 'event';
        $suffix = $format === 'landscape' ? 'certificate' : 'ig-story';
        $filename = "{$slugPart}-{$safeBib}-{$suffix}.jpg";

        return response($jpg, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
