<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PersonalAccessToken;
use App\Services\GarminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GarminApiController extends Controller
{
    /**
     * Compact JSON summary for Connect IQ fr165 Today Glance & Background Service.
     * Protected by AuthenticateApiToken + scoped ability check (garmin:watch or *).
     */
    public function watchSummary(Request $request, GarminService $garmin): JsonResponse
    {
        $rawToken = $this->extractBearer($request);
        $record = $rawToken ? PersonalAccessToken::findToken($rawToken) : null;
        $abilities = is_array($record?->abilities) ? $record->abilities : [];

        if (! in_array('*', $abilities, true) && ! in_array('garmin:watch', $abilities, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak memiliki izin garmin:watch.',
            ], 403);
        }

        return response()->json($garmin->buildWatchSummary($request->user()));
    }

    /**
     * Garmin Wellness/Activity API push webhook receiver (fail-closed unless secret matches).
     */
    public function activityWebhook(Request $request, GarminService $garmin): JsonResponse
    {
        $secret = (string) config('services.garmin.webhook_secret', '');
        if ($secret === '') {
            return response()->json(['message' => 'Webhook secret belum dikonfigurasi.'], 503);
        }

        $provided = (string) ($request->header('X-Garmin-Webhook-Secret') ?: $request->query('secret', ''));
        if (! hash_equals($secret, $provided)) {
            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $activities = $request->input('activities', []);
        if (! is_array($activities)) {
            return response()->json(['saved' => 0]);
        }

        $saved = $garmin->ingestActivityWebhook($activities);

        return response()->json(['saved' => $saved]);
    }

    private function extractBearer(Request $request): ?string
    {
        $header = $request->header('Authorization');
        if ($header && str_starts_with($header, 'Bearer ')) {
            return trim(substr($header, 7));
        }

        return $request->query('api_token') ?: $request->query('token');
    }
}
