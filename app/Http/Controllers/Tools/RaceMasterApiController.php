<?php

namespace App\Http\Controllers\Tools;

use App\Http\Controllers\Controller;
use App\Models\Race;
use App\Models\RaceCertificate;
use App\Models\RaceSession;
use App\Models\RaceSessionLap;
use App\Models\RaceSessionParticipant;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class RaceMasterApiController extends Controller
{
    public function docs()
    {
        return response()->json([
            'success' => true,
            'endpoints' => [
                ['method' => 'POST', 'path' => '/api/tools/race-master/races', 'desc' => 'Create race config (name, optional logo)'],
                ['method' => 'PUT', 'path' => '/api/tools/race-master/races/{race}', 'desc' => 'Update race config'],
                ['method' => 'POST', 'path' => '/api/tools/race-master/races/{race}/participants/bulk', 'desc' => 'Upsert participants by BIB'],
                ['method' => 'POST', 'path' => '/api/tools/race-master/races/{race}/sessions', 'desc' => 'Start a race session'],
                ['method' => 'POST', 'path' => '/api/tools/race-master/sessions/{session}/laps', 'desc' => 'Record lap by bib_number'],
                ['method' => 'POST', 'path' => '/api/tools/race-master/sessions/{session}/finish', 'desc' => 'Finish session and compute final standings'],
                ['method' => 'POST', 'path' => '/api/tools/race-master/sessions/{session}/certificates', 'desc' => 'Generate certificates (requires PDF library)'],
                ['method' => 'POST', 'path' => '/api/tools/race-master/sessions/{session}/poster', 'desc' => 'Generate IG story poster (1080x1920)'],
                ['method' => 'GET', 'path' => '/tools/race-master/certificates/{certificate}', 'desc' => 'Download certificate PDF (auth)'],
            ],
        ]);
    }

    public function getEoEvents()
    {
        $user = Auth::user();
        $query = \App\Models\Event::query();
        if ($user && $user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }

        $events = $query->with('categories')
            ->orderBy('created_at', 'desc')
            ->get(['id', 'name', 'slug', 'hero_image', 'hero_image_url', 'start_at'])
            ->map(function ($ev) {
                return [
                    'id' => $ev->id,
                    'name' => $ev->name,
                    'slug' => $ev->slug,
                    'start_at' => $ev->start_at ? $ev->start_at->format('d M Y') : null,
                    'logo_url' => $ev->getHeroImageUrl(),
                    'categories' => $ev->categories->map(fn($c) => [
                        'id' => $c->id,
                        'name' => $c->name,
                        'distance_km' => $c->distance_km
                    ]),
                ];
            });

        return response()->json([
            'success' => true,
            'events' => $events,
        ]);
    }

    public function getEoEventParticipants(Request $request, \App\Models\Event $event)
    {
        $user = Auth::user();
        if ($user && $user->role !== 'admin' && $event->user_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $categoryId = $request->query('category_id');

        $query = \App\Models\Participant::whereHas('transaction', function ($q) use ($event) {
            $q->where('event_id', $event->id)
                ->whereIn('payment_status', ['paid', 'settlement', 'capture', 'cod']);
        });

        if ($event->requires_approval) {
            $query->where('isApproved', 1);
        }

        if ($categoryId && $categoryId !== 'all') {
            $query->where('race_category_id', $categoryId);
        }

        $participants = $query->with('category')
            ->orderByRaw('COALESCE(bib_number, "") ASC, name ASC')
            ->get();

        $mapped = $participants->map(function ($p, $idx) {
            $predictedMs = null;
            if ($p->target_time) {
                if (preg_match('/^(\d+):(\d+):(\d+)$/', $p->target_time, $m)) {
                    $predictedMs = ($m[1] * 3600 + $m[2] * 60 + $m[3]) * 1000;
                } elseif (preg_match('/^(\d+):(\d+)$/', $p->target_time, $m)) {
                    $predictedMs = ($m[1] * 60 + $m[2]) * 1000;
                }
            }

            return [
                'id' => (string) $p->id,
                'bib' => (string) ($p->bib_number ?: ($idx + 101)),
                'name' => $p->name,
                'gender' => $p->gender,
                'photo_url' => $p->photo ? Storage::disk('public')->url($p->photo) : null,
                'category_name' => $p->category?->name,
                'predictedTimeMs' => $predictedMs,
                'laps' => [],
                'status' => 'ready',
                'totalTime' => 0,
                'recentlyScanned' => false,
            ];
        });

        return response()->json([
            'success' => true,
            'event' => [
                'id' => $event->id,
                'name' => $event->name,
                'logo_url' => $event->getHeroImageUrl(),
            ],
            'participants' => $mapped,
        ]);
    }

    public function index()
    {
        $query = Race::query();

        if (Auth::user()?->role !== 'admin') {
            $query->where('created_by', Auth::id());
        }

        $races = $query->with(['sessions' => function ($q) {
                $q->latest();
            }])
            ->latest()
            ->get()
            ->map(function ($race) {
                $latestSession = $race->sessions->first();

                return [
                    'id' => $race->id,
                    'name' => $race->name,
                    'logo_url' => $race->logo_path ? Storage::disk('public')->url($race->logo_path) : null,
                    'created_at' => $race->created_at->format('Y-m-d H:i'),
                    'latest_category' => $latestSession ? $latestSession->category : null,
                    'latest_distance' => $latestSession ? $latestSession->distance_km : null,
                ];
            });

        return response()->json([
            'success' => true,
            'races' => $races,
        ]);
    }

    public function show(Race $race)
    {
        if ($race->created_by !== Auth::id() && Auth::user()?->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $participants = $race->participants()
            ->select('id', 'bib_number', 'name', 'predicted_time_ms')
            ->orderByRaw('CAST(bib_number AS UNSIGNED) ASC')
            ->get();

        $latestSession = $race->sessions()->latest()->first();
        $sessionData = null;
        $lapsGrouped = [];

        if ($latestSession) {
            $sessionData = [
                'id' => $latestSession->id,
                'slug' => $latestSession->slug,
                'category' => $latestSession->category,
                'distance_km' => $latestSession->distance_km,
                'started_at' => $latestSession->started_at?->toISOString(),
                'started_at_formatted' => $latestSession->started_at?->format('Y-m-d H:i:s'),
                'started_at_ms' => $latestSession->started_at ? (int) ($latestSession->started_at->getTimestamp() * 1000 + (int) ($latestSession->started_at->micro / 1000)) : null,
                'ended_at' => $latestSession->ended_at?->toISOString(),
                'timer_elapsed' => $latestSession->ended_at
                    ? $latestSession->ended_at->diffInMilliseconds($latestSession->started_at)
                    : ($latestSession->started_at ? now()->diffInMilliseconds($latestSession->started_at) : 0),
                'is_running' => $latestSession->started_at && ! $latestSession->ended_at,
            ];

            $laps = RaceSessionLap::where('race_session_id', $latestSession->id)
                ->orderBy('lap_number', 'asc')
                ->get();

            foreach ($laps as $lap) {
                $pid = $lap->race_session_participant_id;
                if (! isset($lapsGrouped[$pid])) {
                    $lapsGrouped[$pid] = [];
                }
                $lapsGrouped[$pid][] = [
                    'lap_time_ms' => $lap->lap_time_ms,
                    'total_time_ms' => $lap->total_time_ms,
                    'recorded_at' => $lap->recorded_at?->toISOString(),
                ];
            }
        }

        $participantsMapped = $participants->map(function ($p) use ($lapsGrouped) {
            $pLaps = $lapsGrouped[$p->id] ?? [];
            $totalTime = 0;
            if (count($pLaps) > 0) {
                $totalTime = end($pLaps)['total_time_ms'];
            }

            return [
                'id' => $p->id,
                'bib' => $p->bib_number,
                'name' => $p->name,
                'predictedTimeMs' => $p->predicted_time_ms,
                'laps' => $pLaps,
                'totalTime' => $totalTime,
            ];
        });

        return response()->json([
            'success' => true,
            'race' => [
                'id' => $race->id,
                'name' => $race->name,
                'logo_url' => $race->logo_path ? Storage::disk('public')->url($race->logo_path) : null,
                'category' => $latestSession ? $latestSession->category : null,
                'distance_km' => $latestSession ? $latestSession->distance_km : null,
            ],
            'session' => $sessionData,
            'participants' => $participantsMapped,
        ]);
    }

    public function storeRace(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|min:3|max:100',
            'logo' => 'nullable|file|mimes:png,jpg,jpeg|max:2048',
        ]);

        $race = Race::create([
            'name' => trim($validated['name']),
            'logo_path' => null,
            'created_by' => Auth::id(),
        ]);

        if ($request->hasFile('logo')) {
            $race->logo_path = $this->storeLogo($request->file('logo'));
            $race->save();
        }

        return response()->json([
            'success' => true,
            'race' => [
                'id' => $race->id,
                'name' => $race->name,
                'logo_url' => $race->logo_path ? Storage::disk('public')->url($race->logo_path) : null,
            ],
        ]);
    }

    public function updateRace(Request $request, Race $race)
    {
        $validated = $request->validate([
            'name' => 'required|string|min:3|max:100',
            'logo' => 'nullable|file|mimes:png,jpg,jpeg|max:2048',
        ]);

        $race->name = trim($validated['name']);

        if ($request->hasFile('logo')) {
            if ($race->logo_path) {
                Storage::disk('public')->delete($race->logo_path);
            }
            $race->logo_path = $this->storeLogo($request->file('logo'));
        }

        $race->save();

        return response()->json([
            'success' => true,
            'race' => [
                'id' => $race->id,
                'name' => $race->name,
                'logo_url' => $race->logo_path ? Storage::disk('public')->url($race->logo_path) : null,
            ],
        ]);
    }

    public function upsertParticipants(Request $request, Race $race)
    {
        try {
            $validated = $request->validate([
                'participants' => 'required|array|min:1|max:10000',
                'participants.*.bib_number' => 'required|string|max:32',
                'participants.*.name' => 'required|string|max:255',
                'participants.*.predicted_time_ms' => 'nullable|integer|min:0|max:86400000',
                'participants.*.participant_id' => 'nullable',
            ]);

            $validParticipantIds = [];
            $rawParticipantIds = collect($validated['participants'])
                ->pluck('participant_id')
                ->filter(fn ($id) => is_numeric($id) && (int) $id > 0)
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            if (! empty($rawParticipantIds)) {
                $validParticipantIds = DB::table('participants')
                    ->whereIn('id', $rawParticipantIds)
                    ->pluck('id')
                    ->all();
            }

            $items = collect($validated['participants'])
                ->map(function ($p) use ($validParticipantIds) {
                    $pid = isset($p['participant_id']) && is_numeric($p['participant_id']) ? (int) $p['participant_id'] : null;
                    if ($pid && ! in_array($pid, $validParticipantIds, true)) {
                        $pid = null;
                    }

                    return [
                        'participant_id' => $pid,
                        'bib_number' => trim((string) $p['bib_number']),
                        'name' => trim((string) $p['name']),
                        'predicted_time_ms' => array_key_exists('predicted_time_ms', $p) && is_numeric($p['predicted_time_ms']) ? (int) $p['predicted_time_ms'] : null,
                    ];
                })
                ->filter(fn ($p) => $p['bib_number'] !== '' && $p['name'] !== '')
                ->values();

            $createdOrUpdated = [];

            DB::transaction(function () use ($race, $items, &$createdOrUpdated) {
                foreach ($items as $p) {
                    $row = RaceSessionParticipant::updateOrCreate(
                        ['race_id' => $race->id, 'bib_number' => $p['bib_number']],
                        [
                            'participant_id' => $p['participant_id'],
                            'name' => $p['name'],
                            'predicted_time_ms' => $p['predicted_time_ms'],
                        ]
                    );

                    $createdOrUpdated[] = [
                        'id' => $row->id,
                        'bib_number' => $row->bib_number,
                        'name' => $row->name,
                        'predicted_time_ms' => $row->predicted_time_ms,
                    ];
                }
            }, 3);

            return response()->json([
                'success' => true,
                'participants' => $createdOrUpdated,
            ]);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi peserta gagal: ' . implode(', ', \Illuminate\Support\Arr::flatten($ve->errors())),
                'errors' => $ve->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('RaceMaster upsertParticipants error: ' . $e->getMessage(), [
                'race_id' => $race->id,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan data peserta: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function clearParticipants(Request $request, Race $race)
    {
        $user = Auth::user();
        if ($user && $user->role !== 'admin' && (int) $race->created_by !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Hanya Host pembuat race yang dapat mengosongkan peserta.',
            ], 403);
        }

        DB::transaction(function () use ($race) {
            $participantIds = RaceSessionParticipant::where('race_id', $race->id)->pluck('id');
            if ($participantIds->isNotEmpty()) {
                RaceSessionLap::whereIn('race_participant_id', $participantIds)->delete();
                RaceSessionParticipant::whereIn('id', $participantIds)->delete();
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Seluruh peserta berhasil dihapus.',
        ]);
    }

    public function publicClearParticipants(Request $request, $slug)
    {
        $session = $this->resolveRaceSession($slug);
        if (! $session->race) {
            return response()->json(['success' => false, 'message' => 'Race tidak ditemukan.'], 404);
        }

        return $this->clearParticipants($request, $session->race);
    }

    public function deleteParticipant(Request $request, Race $race, $bib)
    {
        $user = Auth::user();
        if ($user && $user->role !== 'admin' && (int) $race->created_by !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Hanya Host pembuat race yang dapat menghapus peserta.',
            ], 403);
        }

        DB::transaction(function () use ($race, $bib) {
            $participant = RaceSessionParticipant::where('race_id', $race->id)
                ->where('bib_number', (string) $bib)
                ->first();

            if ($participant) {
                RaceSessionLap::where('race_participant_id', $participant->id)->delete();
                $participant->delete();
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Peserta berhasil dihapus.',
        ]);
    }

    public function publicDeleteParticipant(Request $request, $slug, $bib)
    {
        $session = $this->resolveRaceSession($slug);
        if (! $session->race) {
            return response()->json(['success' => false, 'message' => 'Race tidak ditemukan.'], 404);
        }

        return $this->deleteParticipant($request, $session->race, $bib);
    }

    public function parseTimeToMs($timeInput): ?int
    {
        if ($timeInput === null || $timeInput === '') {
            return null;
        }
        if (is_numeric($timeInput) && strpos((string) $timeInput, ':') === false) {
            return max(0, (int) $timeInput);
        }
        $str = trim((string) $timeInput);
        $parts = explode('.', str_replace(',', '.', $str));
        $timePart = $parts[0];
        $fractionMs = 0;
        if (isset($parts[1])) {
            $f = substr($parts[1], 0, 3);
            $fractionMs = (int) str_pad($f, 3, '0');
        }
        $t = explode(':', $timePart);
        if (count($t) === 3) {
            return ((int) $t[0] * 3600 + (int) $t[1] * 60 + (int) $t[2]) * 1000 + $fractionMs;
        }
        if (count($t) === 2) {
            return ((int) $t[0] * 60 + (int) $t[1]) * 1000 + $fractionMs;
        }
        return null;
    }

    public function updateParticipantResult(Request $request, $session, $bib)
    {
        $session = $this->resolveRaceSession($session);

        $user = Auth::user();
        if ($user && $user->role !== 'admin' && $session->created_by && (int) $session->created_by !== (int) $user->id && (int) $session->race?->created_by !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Hanya Host pembuat sesi yang dapat mengedit data peserta.',
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'time' => 'nullable',
            'time_string' => 'nullable',
            'total_time_ms' => 'nullable|integer|min:0|max:86400000',
            'status' => 'nullable|in:finished,running,dnf,ready',
        ]);

        $bibStr = trim((string) $bib);
        $rsp = RaceSessionParticipant::query()
            ->where('race_id', $session->race_id)
            ->where('bib_number', $bibStr)
            ->first();

        if (! $rsp && ctype_digit($bibStr)) {
            $normalizedBib = ltrim($bibStr, '0') ?: '0';
            $rsp = RaceSessionParticipant::query()
                ->where('race_id', $session->race_id)
                ->get()
                ->first(function ($item) use ($normalizedBib) {
                    $b = trim((string) $item->bib_number);
                    return ctype_digit($b) && ((ltrim($b, '0') ?: '0') === $normalizedBib);
                });
        }

        if (! $rsp) {
            return response()->json([
                'success' => false,
                'message' => 'Peserta dengan BIB '.$bib.' tidak ditemukan pada sesi ini.',
            ], 404);
        }

        $newName = isset($validated['name']) && trim($validated['name']) !== '' ? trim($validated['name']) : $rsp->name;

        $totalTimeMs = null;
        if (isset($validated['total_time_ms']) && is_numeric($validated['total_time_ms'])) {
            $totalTimeMs = max(0, (int) $validated['total_time_ms']);
        } elseif (! empty($validated['time'])) {
            $totalTimeMs = $this->parseTimeToMs($validated['time']);
        } elseif (! empty($validated['time_string'])) {
            $totalTimeMs = $this->parseTimeToMs($validated['time_string']);
        }

        $status = $validated['status'] ?? null;

        DB::transaction(function () use ($session, $rsp, $newName, $totalTimeMs, $status) {
            $rsp->name = $newName;

            if ($rsp->participant_id) {
                DB::table('participants')->where('id', $rsp->participant_id)->update(['name' => $newName]);
            }

            if ($status === 'dnf') {
                $rsp->result_time_ms = null;
                $rsp->finished_at = null;
                RaceSessionLap::where('race_session_id', $session->id)
                    ->where('race_session_participant_id', $rsp->id)
                    ->delete();
            } elseif ($totalTimeMs !== null && $totalTimeMs > 0) {
                $rsp->result_time_ms = $totalTimeMs;
                $startedAt = $session->started_at ? Carbon::parse($session->started_at) : null;
                $finishTimestamp = $startedAt ? (clone $startedAt)->addMilliseconds($totalTimeMs) : now();
                $rsp->finished_at = $finishTimestamp;

                $lastLap = RaceSessionLap::query()
                    ->where('race_session_id', $session->id)
                    ->where('race_session_participant_id', $rsp->id)
                    ->orderByDesc('lap_number')
                    ->first();

                if ($lastLap) {
                    $prevLap = RaceSessionLap::query()
                        ->where('race_session_id', $session->id)
                        ->where('race_session_participant_id', $rsp->id)
                        ->where('lap_number', '<', $lastLap->lap_number)
                        ->orderByDesc('lap_number')
                        ->first();
                    $prevTotal = $prevLap ? (int) $prevLap->total_time_ms : 0;
                    $lastLap->total_time_ms = $totalTimeMs;
                    $lastLap->lap_time_ms = max(0, $totalTimeMs - $prevTotal);
                    $lastLap->recorded_at = $finishTimestamp;
                    $lastLap->save();
                } else {
                    RaceSessionLap::create([
                        'race_id' => $session->race_id,
                        'race_session_id' => $session->id,
                        'race_session_participant_id' => $rsp->id,
                        'participant_id' => $rsp->participant_id,
                        'lap_number' => 1,
                        'lap_time_ms' => $totalTimeMs,
                        'total_time_ms' => $totalTimeMs,
                        'delta_ms' => null,
                        'position' => 1,
                        'recorded_at' => $finishTimestamp,
                    ]);
                }
            } elseif ($status === 'ready' || ($totalTimeMs === 0 && $status !== 'finished')) {
                $rsp->result_time_ms = null;
                $rsp->finished_at = null;
                RaceSessionLap::where('race_session_id', $session->id)
                    ->where('race_session_participant_id', $rsp->id)
                    ->delete();
            }

            $rsp->save();

            if ($totalTimeMs !== null) {
                $laps = RaceSessionLap::where('race_session_id', $session->id)->orderBy('total_time_ms', 'asc')->get();
                $pos = 1;
                foreach ($laps as $l) {
                    $l->position = $pos++;
                    $l->save();
                }
            }
        });

        $standings = $this->computeStandings($session);

        $currentRank = null;
        foreach ($standings as $idx => $st) {
            if ((int) $st['race_session_participant_id'] === (int) $rsp->id) {
                $currentRank = $idx + 1;
                break;
            }
        }

        $existingCert = RaceCertificate::where('race_session_id', $session->id)
            ->where('race_session_participant_id', $rsp->id)
            ->first();

        if ($existingCert && $currentRank !== null && $totalTimeMs !== null) {
            try {
                $this->generateCertificateForParticipant($session, $rsp, $currentRank, $totalTimeMs);
            } catch (\Throwable $e) {
                // Non-blocking
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Data pelari BIB #'.$bib.' (Nama & Waktu) berhasil diperbarui!',
            'participant' => [
                'id' => $rsp->id,
                'bib' => $rsp->bib_number,
                'name' => $rsp->name,
                'total_time_ms' => $totalTimeMs,
                'total_time' => $totalTimeMs !== null ? $this->formatMs($totalTimeMs) : null,
                'status' => $status ?? ($totalTimeMs !== null && $totalTimeMs > 0 ? 'finished' : 'running'),
                'rank' => $currentRank,
            ],
            'standings' => $standings,
        ]);
    }

    public function publicUpdateParticipantResult(Request $request, $slug, $bib)
    {
        return $this->updateParticipantResult($request, $slug, $bib);
    }

    public function updateRaceParticipant(Request $request, Race $race, $bib)
    {
        $user = Auth::user();
        if ($user && $user->role !== 'admin' && (int) $race->created_by !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Hanya Host pembuat race yang dapat mengedit peserta.',
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'bib_number' => 'nullable|string|max:32',
            'predicted_time_ms' => 'nullable|integer|min:0|max:86400000',
        ]);

        $bibStr = trim((string) $bib);
        $rsp = RaceSessionParticipant::where('race_id', $race->id)
            ->where('bib_number', $bibStr)
            ->first();

        if (! $rsp && ctype_digit($bibStr)) {
            $normalizedBib = ltrim($bibStr, '0') ?: '0';
            $rsp = RaceSessionParticipant::where('race_id', $race->id)
                ->get()
                ->first(function ($item) use ($normalizedBib) {
                    $b = trim((string) $item->bib_number);
                    return ctype_digit($b) && ((ltrim($b, '0') ?: '0') === $normalizedBib);
                });
        }

        if (! $rsp) {
            return response()->json(['success' => false, 'message' => 'Peserta tidak ditemukan.'], 404);
        }

        $rsp->name = trim($validated['name']);
        if (!empty($validated['bib_number'])) {
            $rsp->bib_number = trim($validated['bib_number']);
        }
        if (array_key_exists('predicted_time_ms', $validated)) {
            $rsp->predicted_time_ms = $validated['predicted_time_ms'];
        }
        $rsp->save();

        if ($rsp->participant_id) {
            DB::table('participants')->where('id', $rsp->participant_id)->update(['name' => $rsp->name]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data peserta berhasil diperbarui.',
            'participant' => [
                'id' => $rsp->id,
                'bib' => $rsp->bib_number,
                'name' => $rsp->name,
                'predicted_time_ms' => $rsp->predicted_time_ms,
            ],
        ]);
    }

    public function publicUpdateRaceParticipant(Request $request, $slug, $bib)
    {
        $session = $this->resolveRaceSession($slug);
        if (! $session->race) {
            return response()->json(['success' => false, 'message' => 'Race tidak ditemukan.'], 404);
        }

        return $this->updateRaceParticipant($request, $session->race, $bib);
    }

    public function startSession(Request $request, Race $race)
    {
        $validated = $request->validate([
            'category' => 'nullable|string|max:100',
            'distance_km' => 'nullable|numeric|min:0.1|max:999.999',
            'start_timer_now' => 'nullable|boolean',
        ]);

        $slug = null;
        if (Schema::hasColumn('race_sessions', 'slug')) {
            for ($i = 0; $i < 5; $i++) {
                $candidate = Str::lower(Str::random(10));
                if (! RaceSession::query()->where('slug', $candidate)->exists()) {
                    $slug = $candidate;
                    break;
                }
            }
        }

        $startTimer = $request->has('start_timer_now') ? $request->boolean('start_timer_now') : true;

        $session = RaceSession::create([
            'race_id' => $race->id,
            'slug' => $slug,
            'category' => $validated['category'] ?? null,
            'distance_km' => isset($validated['distance_km']) ? (float) $validated['distance_km'] : null,
            'started_at' => $startTimer ? now() : null,
            'created_by' => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'session' => [
                'id' => $session->id,
                'race_id' => $session->race_id,
                'slug' => $session->slug,
                'started_at' => $session->started_at?->toISOString(),
                'public_results_url' => $session->slug ? route('tools.race-master.results', ['slug' => $session->slug]) : null,
            ],
        ]);
    }

    public function resolveRaceSession($session): RaceSession
    {
        if ($session instanceof RaceSession) {
            return $session;
        }

        return RaceSession::query()
            ->where('id', $session)
            ->orWhere('slug', $session)
            ->firstOrFail();
    }

    public function startSessionTimer(Request $request, $session)
    {
        $session = $this->resolveRaceSession($session);

        if (! $session->started_at) {
            if ($request->filled('started_at_ms')) {
                $session->started_at = Carbon::createFromTimestampMs((float) $request->input('started_at_ms'));
            } else {
                $session->started_at = now();
            }
            $session->save();
        }

        return response()->json([
            'success' => true,
            'session' => [
                'id' => $session->id,
                'slug' => $session->slug,
                'started_at' => $session->started_at?->toISOString(),
            ],
        ]);
    }

    public function publicStartSessionTimer(Request $request, $slug)
    {
        return $this->startSessionTimer($request, $slug);
    }

    public function updateSessionTiming(Request $request, $session)
    {
        $session = $this->resolveRaceSession($session);

        $user = Auth::user();
        if ($user && $user->role !== 'admin' && $session->created_by && (int) $session->created_by !== (int) $user->id && (int) $session->race?->created_by !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Hanya Host pembuat sesi yang dapat mengubah waktu start.',
            ], 403);
        }

        $validated = $request->validate([
            'started_at' => 'nullable|string',
            'started_at_ms' => 'nullable|numeric',
            'offset_seconds' => 'nullable|numeric',
            'recalculate_laps' => 'nullable|boolean',
        ]);

        $oldStartedAt = $session->started_at ? Carbon::parse($session->started_at) : null;
        $newStartedAt = null;

        if (!empty($validated['started_at'])) {
            $newStartedAt = Carbon::parse($validated['started_at']);
        } elseif (!empty($validated['started_at_ms'])) {
            $newStartedAt = Carbon::createFromTimestampMs((float) $validated['started_at_ms']);
        } elseif (isset($validated['offset_seconds']) && $oldStartedAt) {
            $newStartedAt = (clone $oldStartedAt)->addSeconds((float) $validated['offset_seconds']);
        }

        if (!$newStartedAt) {
            return response()->json([
                'success' => false,
                'message' => 'Format tanggal dan waktu mulai tidak valid.',
            ], 422);
        }

        $recalculateLaps = $request->has('recalculate_laps') ? $request->boolean('recalculate_laps') : true;
        $timeShiftMs = 0;
        if ($oldStartedAt) {
            // Time shift in milliseconds: old - new.
            // If new is earlier (e.g. 06:00 instead of 06:05), timeShiftMs is positive (+300000ms),
            // which adds 5 min to elapsed time and existing lap times.
            $timeShiftMs = (int) ($oldStartedAt->getTimestamp() * 1000 - $newStartedAt->getTimestamp() * 1000);
        }

        DB::transaction(function () use ($session, $newStartedAt, $timeShiftMs, $recalculateLaps) {
            $session->started_at = $newStartedAt;
            $session->save();

            if ($recalculateLaps && $timeShiftMs !== 0) {
                $laps = RaceSessionLap::where('race_session_id', $session->id)->orderBy('lap_number', 'asc')->get();
                $grouped = $laps->groupBy('race_session_participant_id');

                foreach ($grouped as $participantLaps) {
                    $prevTotal = 0;
                    foreach ($participantLaps as $lap) {
                        $newTotal = max(0, (int) $lap->total_time_ms + $timeShiftMs);
                        $newLapTime = max(0, $newTotal - $prevTotal);
                        $lap->total_time_ms = $newTotal;
                        $lap->lap_time_ms = $newLapTime;
                        $lap->save();
                        $prevTotal = $newTotal;
                    }
                }
            }
        });

        $now = now();
        $elapsedMs = 0;
        if ($session->ended_at) {
            $elapsedMs = (int) (Carbon::parse($session->started_at)->diffInMilliseconds(Carbon::parse($session->ended_at)));
        } elseif ($session->started_at) {
            $elapsedMs = (int) (Carbon::parse($session->started_at)->diffInMilliseconds($now));
        }

        $startedAtMs = (int) ($session->started_at->getTimestamp() * 1000 + (int) ($session->started_at->micro / 1000));

        return response()->json([
            'success' => true,
            'message' => 'Waktu start sesi berhasil diperbarui!',
            'session' => [
                'id' => $session->id,
                'slug' => $session->slug,
                'started_at' => $session->started_at?->toISOString(),
                'started_at_formatted' => $session->started_at?->format('Y-m-d H:i:s'),
                'started_at_ms' => $startedAtMs,
                'elapsed_ms' => $elapsedMs,
                'time_shift_ms' => $timeShiftMs,
            ],
        ]);
    }

    public function publicUpdateSessionTiming(Request $request, $slug)
    {
        return $this->updateSessionTiming($request, $slug);
    }

    public function storeLap(Request $request, $session)
    {
        $session = $this->resolveRaceSession($session);

        $validated = $request->validate([
            'bib_number' => 'required|string|max:32',
            'total_time_ms' => 'required|integer|min:0|max:86400000',
            'recorded_at' => 'nullable|date',
        ]);

        $bib = trim((string) $validated['bib_number']);
        $rsp = RaceSessionParticipant::query()
            ->where('race_id', $session->race_id)
            ->where('bib_number', $bib)
            ->first();

        if (! $rsp) {
            return response()->json([
                'success' => false,
                'message' => 'Unknown BIB',
            ], 404);
        }

        $lastLap = RaceSessionLap::query()
            ->where('race_session_id', $session->id)
            ->where('race_session_participant_id', $rsp->id)
            ->orderByDesc('lap_number')
            ->first();

        $lapNumber = $lastLap ? ($lastLap->lap_number + 1) : 1;
        $total = (int) $validated['total_time_ms'];
        $prevTotal = $lastLap ? (int) $lastLap->total_time_ms : 0;
        $lapTime = max(0, $total - $prevTotal);
        $prevLapTime = $lastLap ? (int) $lastLap->lap_time_ms : null;
        $delta = $prevLapTime === null ? null : ($lapTime - $prevLapTime);

        $recordedAt = isset($validated['recorded_at']) ? Carbon::parse($validated['recorded_at']) : now();

        $lap = DB::transaction(function () use ($session, $rsp, $lapNumber, $lapTime, $total, $delta, $recordedAt) {
            $lap = RaceSessionLap::create([
                'race_id' => $session->race_id,
                'race_session_id' => $session->id,
                'race_session_participant_id' => $rsp->id,
                'participant_id' => $rsp->participant_id,
                'lap_number' => $lapNumber,
                'lap_time_ms' => $lapTime,
                'total_time_ms' => $total,
                'delta_ms' => $delta,
                'position' => null,
                'recorded_at' => $recordedAt,
            ]);

            $position = RaceSessionLap::query()
                ->where('race_session_id', $session->id)
                ->where('lap_number', $lapNumber)
                ->where(function ($q) use ($lap) {
                    $q->where('recorded_at', '<', $lap->recorded_at)
                        ->orWhere(function ($q2) use ($lap) {
                            $q2->where('recorded_at', '=', $lap->recorded_at)->where('id', '<', $lap->id);
                        });
                })
                ->count() + 1;

            $lap->position = $position;
            $lap->save();

            return $lap;
        }, 3);

        return response()->json([
            'success' => true,
            'lap' => [
                'id' => $lap->id,
                'bib_number' => $rsp->bib_number,
                'name' => $rsp->name,
                'lap_number' => $lap->lap_number,
                'lap_time_ms' => $lap->lap_time_ms,
                'total_time_ms' => $lap->total_time_ms,
                'delta_ms' => $lap->delta_ms,
                'position' => $lap->position,
                'recorded_at' => $lap->recorded_at?->toISOString(),
            ],
        ]);
    }

    public function storeLapsBulk(Request $request, $session)
    {
        $session = $this->resolveRaceSession($session);

        $validated = $request->validate([
            'laps' => 'required|array|min:1|max:200',
            'laps.*.bib_number' => 'required|string|max:32',
            'laps.*.total_time_ms' => 'required|integer|min:0|max:86400000',
            'laps.*.recorded_at' => 'nullable|date',
        ]);

        $items = collect($validated['laps'])
            ->map(function ($x) {
                return [
                    'bib_number' => trim((string) $x['bib_number']),
                    'total_time_ms' => (int) $x['total_time_ms'],
                    'recorded_at' => isset($x['recorded_at']) ? Carbon::parse($x['recorded_at']) : now(),
                ];
            })
            ->filter(fn ($x) => $x['bib_number'] !== '')
            ->values();

        $ok = 0;
        $ignored = 0;

        DB::transaction(function () use ($session, $items, &$ok, &$ignored) {
            foreach ($items as $it) {
                $rsp = RaceSessionParticipant::query()
                    ->where('race_id', $session->race_id)
                    ->where('bib_number', $it['bib_number'])
                    ->first();

                if (! $rsp) {
                    $ignored++;
                    continue;
                }

                $lastLap = RaceSessionLap::query()
                    ->where('race_session_id', $session->id)
                    ->where('race_session_participant_id', $rsp->id)
                    ->orderByDesc('lap_number')
                    ->first();

                $total = (int) $it['total_time_ms'];
                $prevTotal = $lastLap ? (int) $lastLap->total_time_ms : 0;
                if ($total < $prevTotal) {
                    $ignored++;
                    continue;
                }

                $lapNumber = $lastLap ? ($lastLap->lap_number + 1) : 1;
                $lapTime = max(0, $total - $prevTotal);
                $prevLapTime = $lastLap ? (int) $lastLap->lap_time_ms : null;
                $delta = $prevLapTime === null ? null : ($lapTime - $prevLapTime);

                $lap = RaceSessionLap::create([
                    'race_id' => $session->race_id,
                    'race_session_id' => $session->id,
                    'race_session_participant_id' => $rsp->id,
                    'participant_id' => $rsp->participant_id,
                    'lap_number' => $lapNumber,
                    'lap_time_ms' => $lapTime,
                    'total_time_ms' => $total,
                    'delta_ms' => $delta,
                    'position' => null,
                    'recorded_at' => $it['recorded_at'],
                ]);

                $position = RaceSessionLap::query()
                    ->where('race_session_id', $session->id)
                    ->where('lap_number', $lapNumber)
                    ->where(function ($q) use ($lap) {
                        $q->where('recorded_at', '<', $lap->recorded_at)
                            ->orWhere(function ($q2) use ($lap) {
                                $q2->where('recorded_at', '=', $lap->recorded_at)->where('id', '<', $lap->id);
                            });
                    })
                    ->count() + 1;

                $lap->position = $position;
                $lap->save();
                $ok++;
            }
        }, 3);

        return response()->json([
            'success' => true,
            'stored' => $ok,
            'ignored' => $ignored,
        ]);
    }

    public function publicStoreLap(Request $request, $slug)
    {
        return $this->storeLap($request, $slug);
    }

    public function publicStoreLapsBulk(Request $request, $slug)
    {
        return $this->storeLapsBulk($request, $slug);
    }

    public function finishSession(Request $request, $session)
    {
        $session = $this->resolveRaceSession($session);

        if (! $session->ended_at) {
            $session->ended_at = now();
            if (Schema::hasColumn('race_sessions', 'slug') && ! $session->slug) {
                for ($i = 0; $i < 5; $i++) {
                    $candidate = Str::lower(Str::random(10));
                    if (! RaceSession::query()->where('slug', $candidate)->exists()) {
                        $session->slug = $candidate;
                        break;
                    }
                }
            }
            $session->save();
        }

        // Persist participants payload if sent from Race Master UI
        $inputParticipants = $request->input('participants');
        if (is_array($inputParticipants)) {
            foreach ($inputParticipants as $inp) {
                $bib = isset($inp['bib']) ? (string) $inp['bib'] : (isset($inp['bib_number']) ? (string) $inp['bib_number'] : null);
                if (! $bib) continue;
                $rsp = RaceSessionParticipant::where('race_id', $session->race_id)->where('bib_number', $bib)->first();
                if (! $rsp) continue;

                if (! empty($inp['name'])) {
                    $rsp->name = trim((string) $inp['name']);
                }

                $timeMs = isset($inp['totalTime']) ? (int) $inp['totalTime'] : (isset($inp['total_time_ms']) ? (int) $inp['total_time_ms'] : null);
                $status = $inp['status'] ?? null;

                if ($status === 'dnf') {
                    $rsp->result_time_ms = null;
                    $rsp->finished_at = null;
                    RaceSessionLap::where('race_session_id', $session->id)->where('race_session_participant_id', $rsp->id)->delete();
                } elseif ($timeMs !== null && $timeMs > 0) {
                    $rsp->result_time_ms = $timeMs;
                    $rsp->finished_at = $session->started_at ? Carbon::parse($session->started_at)->addMilliseconds($timeMs) : now();

                    $lastLap = RaceSessionLap::where('race_session_id', $session->id)->where('race_session_participant_id', $rsp->id)->orderByDesc('lap_number')->first();
                    if ($lastLap) {
                        $lastLap->total_time_ms = $timeMs;
                        $lastLap->recorded_at = $rsp->finished_at;
                        $lastLap->save();
                    } else {
                        RaceSessionLap::create([
                            'race_id' => $session->race_id,
                            'race_session_id' => $session->id,
                            'race_session_participant_id' => $rsp->id,
                            'participant_id' => $rsp->participant_id,
                            'lap_number' => 1,
                            'lap_time_ms' => $timeMs,
                            'total_time_ms' => $timeMs,
                            'position' => 1,
                            'recorded_at' => $rsp->finished_at,
                        ]);
                    }
                }
                $rsp->save();
            }
        } else {
            // Auto-populate finished participants from laps if participants array was not explicitly supplied
            $lapsSummary = RaceSessionLap::where('race_session_id', $session->id)
                ->select('race_session_participant_id', DB::raw('MAX(total_time_ms) as max_time'))
                ->groupBy('race_session_participant_id')
                ->get();
            foreach ($lapsSummary as $row) {
                if ($row->max_time > 0) {
                    $p = RaceSessionParticipant::find($row->race_session_participant_id);
                    if ($p && ! $p->result_time_ms) {
                        $p->result_time_ms = (int) $row->max_time;
                        $p->finished_at = $session->started_at ? Carbon::parse($session->started_at)->addMilliseconds((int) $row->max_time) : now();
                        $p->save();
                    }
                }
            }
        }

        $final = $this->computeStandings($session);
        $generated = $this->generateCertificatesInternal($session, $final);
        $certificates = RaceCertificate::query()
            ->where('race_session_id', $session->id)
            ->with(['raceSessionParticipant'])
            ->get()
            ->map(function (RaceCertificate $c) {
                return [
                    'id' => $c->id,
                    'bib_number' => $c->raceSessionParticipant?->bib_number,
                    'download_url' => URL::temporarySignedRoute('tools.race-master.certificates.public', now()->addDays(30), ['certificate' => $c->id]),
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'session' => [
                'id' => $session->id,
                'race_id' => $session->race_id,
                'slug' => $session->slug,
                'ended_at' => $session->ended_at?->toISOString(),
                'public_results_url' => $session->slug ? route('tools.race-master.results', ['slug' => $session->slug]) : null,
            ],
            'standings' => $final,
            'certificates_generated' => $generated,
            'certificates' => $certificates,
        ]);
    }

    public function publicFinishSession(Request $request, $slug)
    {
        return $this->finishSession($request, $slug);
    }

    public function resetSession(Request $request, $session)
    {
        $session = $this->resolveRaceSession($session);

        DB::transaction(function () use ($session) {
            RaceSessionLap::where('race_session_id', $session->id)->delete();
            $session->started_at = null;
            $session->ended_at = null;
            $session->save();
        });

        return response()->json([
            'success' => true,
            'message' => 'Session berhasil direset.',
        ]);
    }

    public function publicResetSession(Request $request, $slug)
    {
        return $this->resetSession($request, $slug);
    }

    public function liveSync(Request $request, $sessionIdentifier)
    {
        $session = RaceSession::query()
            ->where('id', $sessionIdentifier)
            ->orWhere('slug', $sessionIdentifier)
            ->with(['race'])
            ->first();

        if (! $session) {
            return response()->json([
                'success' => false,
                'message' => 'Session tidak ditemukan.',
            ], 404);
        }

        $now = now();
        $startedAt = $session->started_at ? Carbon::parse($session->started_at) : null;
        $elapsedMs = 0;
        $startedAtMs = null;
        if ($startedAt) {
            $startedAtMs = (int) ($startedAt->getTimestamp() * 1000 + (int) ($startedAt->micro / 1000));
            if ($session->ended_at) {
                $elapsedMs = (int) ($startedAt->diffInMilliseconds(Carbon::parse($session->ended_at)));
            } else {
                $elapsedMs = (int) ($startedAt->diffInMilliseconds($now));
            }
        }

        $user = Auth::user();
        $isHost = false;
        if ($user && ($user->role === 'admin' || (int) $user->id === (int) $session->race?->created_by)) {
            $isHost = true;
        }

        $sinceId = (int) $request->query('since_id', 0);
        $isSessionReset = empty($session->started_at) && empty($session->ended_at);

        // DELTA / INCREMENTAL SYNC (Ultra fast, < 1ms, < 1KB)
        if ($sinceId > 0) {
            $newLaps = RaceSessionLap::query()
                ->where('race_session_id', $session->id)
                ->where('id', '>', $sinceId)
                ->orderBy('id', 'asc')
                ->with(['raceSessionParticipant'])
                ->get();

            $maxLapId = $newLaps->max('id') ?: $sinceId;

            return response()->json([
                'success' => true,
                'is_delta' => true,
                'is_reset' => $isSessionReset,
                'is_host' => $isHost,
                'max_lap_id' => $maxLapId,
                'server_now_ms' => (int) ($now->getTimestamp() * 1000 + (int) ($now->micro / 1000)),
                'session' => [
                    'id' => $session->id,
                    'is_running' => !empty($session->started_at) && empty($session->ended_at),
                    'started_at_ms' => $startedAtMs,
                    'ended_at' => $session->ended_at?->toISOString(),
                    'elapsed_ms' => $elapsedMs,
                ],
                'new_laps' => $newLaps->map(function ($l) {
                    $recMs = $l->recorded_at ? (int) ($l->recorded_at->getTimestamp() * 1000 + (int) ($l->recorded_at->micro / 1000)) : null;
                    return [
                        'id' => $l->id,
                        'bib' => $l->raceSessionParticipant?->bib_number,
                        'name' => $l->raceSessionParticipant?->name,
                        'lap_number' => $l->lap_number,
                        'lap_time_ms' => $l->lap_time_ms,
                        'total_time_ms' => $l->total_time_ms,
                        'position' => $l->position,
                        'recorded_at' => $l->recorded_at?->toISOString(),
                        'recorded_at_ms' => $recMs,
                    ];
                })->values()->all(),
            ]);
        }

        // FULL INITIAL SYNC (Sent only once on room join)
        $participants = RaceSessionParticipant::query()
            ->where('race_id', $session->race_id)
            ->orderByRaw('CAST(bib_number AS UNSIGNED) ASC, bib_number ASC')
            ->get();

        $laps = RaceSessionLap::query()
            ->where('race_session_id', $session->id)
            ->orderBy('recorded_at', 'desc')
            ->with(['raceSessionParticipant'])
            ->get();

        $maxLapId = (int) ($laps->max('id') ?: 0);

        // Map participant stats
        $participantStats = [];
        foreach ($participants as $p) {
            $pLaps = $laps->where('race_session_participant_id', $p->id)->sortBy('lap_number')->values();
            $lastLap = $pLaps->last();
            $totalTime = $lastLap ? (int) $lastLap->total_time_ms : 0;
            $status = 'ready';
            if ($session->ended_at) {
                $status = $pLaps->count() > 0 ? 'finished' : 'dnf';
            } elseif ($pLaps->count() > 0) {
                $status = 'finished';
            } elseif ($session->started_at) {
                $status = 'running';
            }

            $participantStats[] = [
                'id' => $p->id,
                'bib' => $p->bib_number,
                'name' => $p->name,
                'laps' => $pLaps->map(fn($l) => [
                    'lap' => $l->lap_number,
                    'time' => $l->lap_time_ms,
                    'totalTime' => $l->total_time_ms,
                ])->all(),
                'status' => $status,
                'totalTime' => $totalTime,
            ];
        }

        $standings = $this->computeStandings($session);

        return response()->json([
            'success' => true,
            'is_delta' => false,
            'is_host' => $isHost,
            'max_lap_id' => $maxLapId,
            'server_now' => $now->toISOString(),
            'server_now_ms' => (int) ($now->getTimestamp() * 1000 + (int) ($now->micro / 1000)),
            'session' => [
                'id' => $session->id,
                'race_id' => $session->race_id,
                'slug' => $session->slug,
                'category' => $session->category,
                'distance_km' => $session->distance_km,
                'started_at' => $session->started_at?->toISOString(),
                'started_at_ms' => $startedAtMs,
                'ended_at' => $session->ended_at?->toISOString(),
                'elapsed_ms' => $elapsedMs,
                'is_running' => !empty($session->started_at) && empty($session->ended_at),
                'public_results_url' => $session->slug ? route('tools.race-master.results', ['slug' => $session->slug]) : null,
            ],
            'race' => [
                'id' => $session->race?->id,
                'name' => $session->race?->name,
                'logo_url' => ($session->race && $session->race->logo_path) ? Storage::disk('public')->url($session->race->logo_path) : null,
            ],
            'participants' => $participantStats,
            'standings' => $standings,
            'recent_laps' => $laps->take(25)->map(function ($l) {
                $recMs = $l->recorded_at ? (int) ($l->recorded_at->getTimestamp() * 1000 + (int) ($l->recorded_at->micro / 1000)) : null;
                return [
                    'id' => $l->id,
                    'bib' => $l->raceSessionParticipant?->bib_number,
                    'name' => $l->raceSessionParticipant?->name,
                    'lap_number' => $l->lap_number,
                    'total_time_ms' => $l->total_time_ms,
                    'position' => $l->position,
                    'recorded_at' => $l->recorded_at?->toISOString(),
                    'recorded_at_ms' => $recMs,
                ];
            })->values()->all(),
        ]);
    }

    public function generateCertificates(Request $request, RaceSession $session)
    {
        if (! $session->ended_at) {
            return response()->json([
                'success' => false,
                'message' => 'Session belum selesai.',
            ], 409);
        }

        $standings = $this->computeStandings($session);
        $generated = $this->generateCertificatesInternal($session, $standings);
        $certificates = RaceCertificate::query()
            ->where('race_session_id', $session->id)
            ->with(['raceSessionParticipant'])
            ->get()
            ->map(function (RaceCertificate $c) {
                return [
                    'id' => $c->id,
                    'bib_number' => $c->raceSessionParticipant?->bib_number,
                    'download_url' => URL::temporarySignedRoute('tools.race-master.certificates.public', now()->addDays(30), ['certificate' => $c->id]),
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'certificates_generated' => $generated,
            'certificates' => $certificates,
        ]);
    }

    public function generatePoster(Request $request, RaceSession $session)
    {
        // 1. Validasi
        $request->validate([
            'background' => 'nullable|file|mimes:png,jpg,jpeg|max:8192', // Naikkan limit jika perlu
        ]);

        $race = $session->race()->firstOrFail();
        $standings = $this->computeStandings($session);

        // 2. Setup Canvas (1080x1920 - Story Size)
        $w = 1080;
        $h = 1920;
        $img = imagecreatetruecolor($w, $h);

        // 3. Warna
        $white = imagecolorallocate($img, 255, 255, 255);
        $gold = imagecolorallocate($img, 255, 215, 0); // Untuk Juara 1
        $grey = imagecolorallocate($img, 200, 200, 200);
        $blackOptions = imagecolorallocate($img, 15, 23, 42); // Fallback bg

        // Isi background default
        imagefilledrectangle($img, 0, 0, $w, $h, $blackOptions);

        // 4. Proses Background Image (Aspect Fill / Object-fit: Cover)
        if ($request->hasFile('background')) {
            try {
                $bgFile = $request->file('background');
                $ext = strtolower($bgFile->getClientOriginalExtension());

                $src = match ($ext) {
                    'jpg', 'jpeg' => @imagecreatefromjpeg($bgFile->getRealPath()),
                    'png' => @imagecreatefrompng($bgFile->getRealPath()),
                    default => null,
                };

                if ($src) {
                    $srcW = imagesx($src);
                    $srcH = imagesy($src);

                    // Hitung rasio untuk "Cover" area
                    $ratioSrc = $srcW / $srcH;
                    $ratioDst = $w / $h;

                    if ($ratioSrc > $ratioDst) {
                        // Gambar lebih lebar dari canvas: Crop kiri-kanan
                        $newH = $h;
                        $newW = $h * $ratioSrc;
                    } else {
                        // Gambar lebih tinggi dari canvas: Crop atas-bawah
                        $newW = $w;
                        $newH = $w / $ratioSrc;
                    }

                    // Copy dan resize ke canvas
                    // Posisi X dan Y diatur minus agar gambar terpusat (Center Crop)
                    $x = ($w - $newW) / 2;
                    $y = ($h - $newH) / 2;

                    imagecopyresampled($img, $src, (int) $x, (int) $y, 0, 0, (int) $newW, (int) $newH, $srcW, $srcH);
                    imagedestroy($src);
                }
            } catch (\Exception $e) {
                // Jika gagal load gambar, biarkan background default
            }
        }

        // 5. Tambahkan Overlay Gelap (Agar teks terbaca)
        // Alpha: 0 (Opaque) - 127 (Transparent). 40 adalah sekitar 30% gelap.
        $overlay = imagecolorallocatealpha($img, 0, 0, 0, 40);
        imagefilledrectangle($img, 0, 0, $w, $h, $overlay);

        // 6. Setup Font
        // PASTIKAN FILE INI ADA. Jika tidak, ganti ke path font yang valid di server Anda.
        $fontBold = public_path('fonts/Inter-Bold.ttf');
        $fontReg = public_path('fonts/Inter-Regular.ttf');

        // Fallback jika font tidak ada (kembali ke imagestring)
        $hasFont = file_exists($fontBold) && file_exists($fontReg);

        // --- Header Section ---
        $cursorY = 80;

        // Logo Race
        if ($race->logo_path && Storage::disk('public')->exists($race->logo_path)) {
            $logoPath = Storage::disk('public')->path($race->logo_path);
            $ext = pathinfo($logoPath, PATHINFO_EXTENSION);

            $logo = match (strtolower($ext)) {
                'png' => @imagecreatefrompng($logoPath),
                'jpg', 'jpeg' => @imagecreatefromjpeg($logoPath),
                default => null
            };

            if ($logo) {
                $lw = imagesx($logo);
                $lh = imagesy($logo);

                // Resize logo max width 250px
                $targetLW = 250;
                $scale = $targetLW / $lw;
                $targetLH = $lh * $scale;

                imagecopyresampled($img, $logo, 50, 50, 0, 0, (int) $targetLW, (int) $targetLH, $lw, $lh);
                imagedestroy($logo);

                $cursorY = 50 + $targetLH + 40; // Update cursor ke bawah logo
            }
        }

        // Judul Race
        if ($hasFont) {
            imagettftext($img, 32, 0, 50, $cursorY, $white, $fontBold, strtoupper($race->name));
            imagettftext($img, 18, 0, 50, $cursorY + 40, $grey, $fontReg, 'OFFICIAL RESULTS • TOP FINISHERS');
        } else {
            // Fallback font bawaan
            imagestring($img, 5, 50, $cursorY, strtoupper(substr($race->name, 0, 20)), $white);
        }

        // --- Leaderboard Section ---
        $cursorY += 100;

        // Background kotak transparan untuk list
        $boxColor = imagecolorallocatealpha($img, 255, 255, 255, 110); // Putih transparan (glass effect)
        // Atau Hitam transparan: imagecolorallocatealpha($img, 0, 0, 0, 80);

        $boxH = 1000;
        // imagefilledrectangle($img, 40, $cursorY, $w - 40, $cursorY + $boxH, $boxColor); // Opsional: Kotak pembungkus

        $top = array_slice($standings, 0, 5);
        $rank = 1;

        foreach ($top as $row) {
            $rsp = RaceSessionParticipant::find($row['race_session_participant_id']);
            if (! $rsp) {
                continue;
            }

            // Warna Rank: Emas untuk #1, Putih sisanya
            $rankColor = ($rank === 1) ? $gold : $white;
            $name = mb_strimwidth($rsp->name, 0, 25, '...'); // Potong nama jika kepanjangan

            if ($hasFont) {
                // RANK (Besar di kiri)
                imagettftext($img, 40, 0, 60, $cursorY + 50, $rankColor, $fontBold, '#'.$rank);

                // NAMA
                imagettftext($img, 28, 0, 180, $cursorY + 45, $white, $fontBold, $name);

                // BIB & DETAILS
                imagettftext($img, 16, 0, 180, $cursorY + 80, $grey, $fontReg, 'BIB '.$rsp->bib_number);

                // WAKTU (Kanan)
                $timeText = $this->formatMs((int) $row['total_time_ms']);
                // Hitung lebar teks waktu agar rata kanan
                $bbox = imagettfbbox(24, 0, $fontBold, $timeText);
                $textW = abs($bbox[4] - $bbox[0]);
                imagettftext($img, 24, 0, $w - 60 - $textW, $cursorY + 55, $white, $fontBold, $timeText);

                // Garis pemisah tipis
                if ($rank < 5) {
                    $lineColor = imagecolorallocatealpha($img, 255, 255, 255, 100);
                    imageline($img, 60, $cursorY + 110, $w - 60, $cursorY + 110, $lineColor);
                }

            } else {
                // Fallback
                imagestring($img, 5, 50, $cursorY, "#$rank ".$name, $white);
                imagestring($img, 4, $w - 150, $cursorY, $this->formatMs((int) $row['total_time_ms']), $white);
            }

            $cursorY += 130; // Jarak antar baris
            $rank++;
        }

        // --- Footer ---
        $footerText = 'Generated by RuangLari.com';
        if ($hasFont) {
            $bbox = imagettfbbox(14, 0, $fontReg, $footerText);
            $fw = abs($bbox[4] - $bbox[0]);
            imagettftext($img, 14, 0, ($w - $fw) / 2, $h - 40, $grey, $fontReg, $footerText);
        } else {
            imagestring($img, 3, ($w / 2) - 50, $h - 40, $footerText, $grey);
        }

        // Output
        ob_start();
        imagepng($img, null, 6); // Compression 6 (balance speed/size)
        $content = ob_get_clean();
        imagedestroy($img);

        return response($content, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'inline; filename="result-poster.png"',
        ]);
    }

    public function downloadCertificate(RaceCertificate $certificate)
    {
        $path = $certificate->pdf_path;
        if (! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->download($path, 'certificate-'.$certificate->id.'.pdf');
    }

    public function downloadCertificatePublic(RaceCertificate $certificate)
    {
        $path = $certificate->pdf_path;
        if (! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->download($path, 'certificate-'.$certificate->id.'.pdf');
    }

    public function publicResultsPage(string $slug)
    {
        $session = RaceSession::query()
            ->where('id', $slug)
            ->orWhere('slug', $slug)
            ->with(['race'])
            ->first();

        if (! $session) {
            abort(404, 'Sesi perlombaan tidak ditemukan.');
        }

        $raceName = $session->race?->name ?? 'Ruang Lari Race';
        $category = $session->category ?? '';
        $distanceKm = $session->distance_km ?? '';
        $displaySlug = $session->slug ?: (string) $session->id;
        $metaTitle = "Hasil Lomba {$raceName}" . ($category ? " - {$category}" : '') . " | Leaderboard & Kartu Finisher RuangLari";
        $metaDesc = "Lihat hasil resmi, leaderboard, peringkat, waktu finish, average pace, dan unduh Kartu Finisher 4:5 resmi lomba {$raceName}" . ($category ? " kategori {$category}" : '') . " di RuangLari.com.";

        return view('tools.race-master-results', [
            'slug' => $displaySlug,
            'session' => $session,
            'race' => $session->race,
            'raceName' => $raceName,
            'category' => $category,
            'distanceKm' => $distanceKm,
            'metaTitle' => $metaTitle,
            'metaDesc' => $metaDesc,
        ]);
    }

    public function publicResultsJson(string $slug)
    {
        $session = RaceSession::query()
            ->where('id', $slug)
            ->orWhere('slug', $slug)
            ->with(['race'])
            ->first();

        if (! $session) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi perlombaan tidak ditemukan.',
            ], 404);
        }

        $standings = $this->computeStandings($session);
        $participants = RaceSessionParticipant::query()
            ->where('race_id', $session->race_id)
            ->get()
            ->keyBy('id');

        $lapsByParticipant = RaceSessionLap::query()
            ->select('race_session_participant_id', DB::raw('MAX(lap_number) as laps'), DB::raw('MAX(total_time_ms) as total_time_ms'))
            ->where('race_session_id', $session->id)
            ->groupBy('race_session_participant_id')
            ->get()
            ->keyBy('race_session_participant_id');

        $rankById = [];
        $timeById = [];
        foreach ($standings as $idx => $row) {
            $rankById[$row['race_session_participant_id']] = $idx + 1;
            $timeById[$row['race_session_participant_id']] = $row['total_time_ms'];
        }

        $distanceKm = $session->distance_km !== null ? (float) $session->distance_km : null;

        $rows = [];
        $finishedCount = 0;
        $dnfCount = 0;
        $runningCount = 0;

        foreach ($participants as $id => $p) {
            $rank = $rankById[$id] ?? null;
            $totalTimeMs = $timeById[$id] ?? ($p->result_time_ms ? (int) $p->result_time_ms : null);

            $lapRow = $lapsByParticipant->get($id);
            $laps = $lapRow ? (int) $lapRow->laps : ($totalTimeMs ? 1 : 0);

            // Determine status
            if ($totalTimeMs !== null && $totalTimeMs > 0) {
                $status = 'finished';
                $finishedCount++;
            } elseif ($session->ended_at) {
                $status = 'dnf';
                $dnfCount++;
            } else {
                $status = ($laps > 0) ? 'running' : 'ready';
                $runningCount++;
            }

            // Pace calculation
            $pace = null;
            if ($distanceKm && $distanceKm > 0 && $totalTimeMs && $totalTimeMs > 0) {
                $sec = max(1, (int) floor($totalTimeMs / 1000));
                $paceSec = (int) round($sec / $distanceKm);
                $pMin = intdiv($paceSec, 60);
                $pSec = $paceSec % 60;
                $pace = sprintf("%d'%02d\" /km", $pMin, $pSec);
            }

            $certificate = RaceCertificate::query()
                ->where('race_session_id', $session->id)
                ->where('race_session_participant_id', $id)
                ->first();

            $certificateUrl = $certificate
                ? URL::temporarySignedRoute('tools.race-master.certificates.public', now()->addDays(30), ['certificate' => $certificate->id])
                : null;

            $rows[] = [
                'participant_id' => (int) $id,
                'bib' => $p->bib_number,
                'name' => $p->name,
                'rank' => $rank,
                'laps' => $laps,
                'total_time_ms' => $totalTimeMs,
                'total_time' => $totalTimeMs !== null ? $this->formatMs($totalTimeMs) : null,
                'pace' => $pace,
                'status' => $status,
                'certificate_url' => $certificateUrl,
            ];
        }

        // Sort: finished (by rank ASC) first, then running (by laps DESC, time ASC), then DNF (by bib ASC)
        usort($rows, function ($a, $b) {
            $statusWeight = [
                'finished' => 1,
                'running' => 2,
                'ready' => 3,
                'dnf' => 4,
            ];
            $wa = $statusWeight[$a['status']] ?? 99;
            $wb = $statusWeight[$b['status']] ?? 99;

            if ($wa !== $wb) {
                return $wa <=> $wb;
            }

            if ($a['status'] === 'finished') {
                $ra = $a['rank'] ?? PHP_INT_MAX;
                $rb = $b['rank'] ?? PHP_INT_MAX;
                if ($ra !== $rb) {
                    return $ra <=> $rb;
                }
                return ($a['total_time_ms'] ?? 0) <=> ($b['total_time_ms'] ?? 0);
            }

            return strnatcmp((string) $a['bib'], (string) $b['bib']);
        });

        $sessionSlug = $session->slug ?: (string) $session->id;

        return response()->json([
            'success' => true,
            'race' => [
                'id' => $session->race_id,
                'name' => $session->race?->name,
                'logo_url' => ($session->race && $session->race->logo_path) ? Storage::disk('public')->url($session->race->logo_path) : null,
            ],
            'session' => [
                'id' => $session->id,
                'slug' => $session->slug,
                'category' => $session->category,
                'distance_km' => $distanceKm,
                'started_at' => $session->started_at?->toISOString(),
                'ended_at' => $session->ended_at?->toISOString(),
                'is_finished' => ! empty($session->ended_at),
                'public_results_url' => route('tools.race-master.results', ['slug' => $sessionSlug]),
            ],
            'summary' => [
                'total_count' => count($rows),
                'finished_count' => $finishedCount,
                'dnf_count' => $dnfCount,
                'running_count' => $runningCount,
            ],
            'results' => $rows,
        ]);
    }

    public function publicParticipantPoster(Request $request, string $slug, string $bib)
    {
        $request->validate([
            'background' => 'nullable|file|mimes:png,jpg,jpeg|max:4096',
        ]);

        $session = RaceSession::query()
            ->where('id', $slug)
            ->orWhere('slug', $slug)
            ->with(['race'])
            ->firstOrFail();

        if (! $session->ended_at) {
            return response()->json(['message' => 'Session belum selesai.'], 409);
        }

        $rsp = RaceSessionParticipant::query()
            ->where('race_id', $session->race_id)
            ->where('bib_number', $bib)
            ->first();

        if (! $rsp) {
            return response()->json(['message' => 'Unknown BIB'], 404);
        }

        $standings = $this->computeStandings($session);
        $rank = null;
        $stat = null;
        foreach ($standings as $idx => $row) {
            if ((int) $row['race_session_participant_id'] === (int) $rsp->id) {
                $rank = $idx + 1;
                $stat = $row;
                break;
            }
        }
        if (! $stat) {
            return response()->json(['message' => 'Participant has no results'], 404);
        }

        $png = $this->renderParticipantPosterPng($session, $rsp, (int) $rank, $stat, $request->file('background'));

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function publicParticipantCertificate(Request $request, string $slug, string $bib)
    {
        $session = RaceSession::query()
            ->where('id', $slug)
            ->orWhere('slug', $slug)
            ->with(['race'])
            ->firstOrFail();

        if (! $session->ended_at) {
            return response()->json(['message' => 'Session belum selesai.'], 409);
        }

        $rsp = RaceSessionParticipant::query()
            ->where('race_id', $session->race_id)
            ->where('bib_number', $bib)
            ->first();

        if (! $rsp) {
            return response()->json(['message' => 'Unknown BIB'], 404);
        }

        $standings = $this->computeStandings($session);
        $rank = null;
        $stat = null;
        foreach ($standings as $idx => $row) {
            if ((int) $row['race_session_participant_id'] === (int) $rsp->id) {
                $rank = $idx + 1;
                $stat = $row;
                break;
            }
        }
        if (! $stat) {
            return response()->json(['message' => 'Participant has no results'], 404);
        }

        $certificate = $this->generateCertificateForParticipant($session, $rsp, (int) $rank, (int) $stat['total_time_ms']);
        $downloadUrl = URL::temporarySignedRoute('tools.race-master.certificates.public', now()->addDays(30), ['certificate' => $certificate->id]);

        return response()->json([
            'success' => true,
            'certificate' => [
                'id' => $certificate->id,
                'download_url' => $downloadUrl,
            ],
        ]);
    }

    private function computeStandings(RaceSession $session): array
    {
        $participants = RaceSessionParticipant::query()
            ->where('race_id', $session->race_id)
            ->get()
            ->keyBy('id');

        $lapsByParticipant = RaceSessionLap::query()
            ->select('race_session_participant_id', DB::raw('MAX(lap_number) as laps'), DB::raw('MAX(total_time_ms) as total_time_ms'))
            ->where('race_session_id', $session->id)
            ->groupBy('race_session_participant_id')
            ->get()
            ->keyBy('race_session_participant_id');

        $standings = [];

        foreach ($participants as $id => $p) {
            $lapRow = $lapsByParticipant->get($id);
            $lapsCount = $lapRow ? (int) $lapRow->laps : 0;
            $lapTotalMs = $lapRow ? (int) $lapRow->total_time_ms : null;

            // Preferred finish time: result_time_ms if present and > 0, else max lap total_time_ms
            $timeMs = null;
            if ($p->result_time_ms !== null && (int) $p->result_time_ms > 0) {
                $timeMs = (int) $p->result_time_ms;
            } elseif ($lapTotalMs !== null && $lapTotalMs > 0) {
                $timeMs = $lapTotalMs;
            }

            if ($timeMs !== null && $timeMs > 0) {
                $standings[] = [
                    'race_session_participant_id' => (int) $id,
                    'laps' => max($lapsCount, 1),
                    'total_time_ms' => $timeMs,
                ];
            }
        }

        // Sort: Laps desc, then total_time_ms asc
        usort($standings, function ($a, $b) {
            if ($a['laps'] !== $b['laps']) {
                return $b['laps'] <=> $a['laps'];
            }
            return $a['total_time_ms'] <=> $b['total_time_ms'];
        });

        // Sync rank in database
        $rankedIds = [];
        foreach ($standings as $rankIdx => $row) {
            $pId = $row['race_session_participant_id'];
            $rankedIds[] = $pId;
            if (isset($participants[$pId])) {
                $p = $participants[$pId];
                $expectedRank = $rankIdx + 1;
                if ($p->rank !== $expectedRank) {
                    $p->rank = $expectedRank;
                    $p->save();
                }
            }
        }

        // Clear rank for unranked participants
        foreach ($participants as $id => $p) {
            if (! in_array($id, $rankedIds, true) && $p->rank !== null) {
                $p->rank = null;
                $p->save();
            }
        }

        return $standings;
    }

    private function generateCertificatesInternal(RaceSession $session, array $standings): int
    {
        $race = $session->race()->first();
        if (! $race) {
            return 0;
        }

        $logoDataUri = $this->raceLogoDataUri($race);
        $generated = 0;

        $options = new Options;
        $options->set('dpi', 300);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $rank = 1;
        foreach ($standings as $row) {
            $rsp = RaceSessionParticipant::query()->whereKey((int) $row['race_session_participant_id'])->first();
            if (! $rsp) {
                $rank++;

                continue;
            }

            $html = view('tools.race-certificate', [
                'certificateId' => 'RM-'.$session->id.'-'.$rsp->id,
                'raceName' => $race->name,
                'logoDataUri' => $logoDataUri,
                'participantName' => $rsp->name,
                'bibNumber' => $rsp->bib_number,
                'finalPosition' => $rank,
                'totalTime' => $this->formatMs((int) $row['total_time_ms']),
                'issuedAt' => now()->format('d M Y'),
            ])->render();

            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('a4', 'landscape');
            $dompdf->render();
            $output = $dompdf->output();

            $dir = 'race-certificates/'.$session->id;
            $path = $dir.'/certificate-'.$rsp->id.'.pdf';
            Storage::disk('local')->put($path, $output);

            RaceCertificate::updateOrCreate(
                [
                    'race_id' => $race->id,
                    'race_session_id' => $session->id,
                    'race_session_participant_id' => $rsp->id,
                ],
                [
                    'participant_id' => $rsp->participant_id,
                    'final_position' => $rank,
                    'total_time_ms' => (int) $row['total_time_ms'],
                    'pdf_path' => $path,
                    'created_by' => Auth::id(),
                ]
            );

            $generated++;
            $rank++;
        }

        return $generated;
    }

    private function raceLogoDataUri(Race $race): ?string
    {
        if (! $race->logo_path) {
            return null;
        }
        if (! Storage::disk('public')->exists($race->logo_path)) {
            return null;
        }
        $full = Storage::disk('public')->path($race->logo_path);
        $ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
        $mime = $ext === 'jpg' || $ext === 'jpeg' ? 'image/jpeg' : 'image/png';
        $bin = @file_get_contents($full);
        if ($bin === false) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($bin);
    }

    private function formatMs(int $ms): string
    {
        $ms = max(0, $ms);
        $cs = (int) floor(($ms % 1000) / 10);
        $totalSeconds = (int) floor($ms / 1000);
        $hours = intdiv($totalSeconds, 3600);
        $minutes = intdiv($totalSeconds % 3600, 60);
        $seconds = $totalSeconds % 60;

        return sprintf('%02d:%02d:%02d.%02d', $hours, $minutes, $seconds, $cs);
    }

    private function storeLogo($file): string
    {
        $manager = new ImageManager(new Driver);
        $image = $manager->read($file);

        if ($image->width() < 200 || $image->height() < 200) {
            throw ValidationException::withMessages([
                'logo' => 'Resolusi logo minimal 200x200 pixel.',
            ]);
        }

        $folder = 'race-logos';
        if (! Storage::disk('public')->exists($folder)) {
            Storage::disk('public')->makeDirectory($folder);
        }

        $filename = uniqid().'_'.time().'.png';
        $path = $folder.'/'.$filename;
        $fullPath = Storage::disk('public')->path($path);

        $image->toPng()->save($fullPath);

        return $path;
    }

    public function generateParticipantPoster(Request $request, RaceSession $session, $identifier)
    {
        $request->validate([
            'background' => 'nullable|file|mimes:png,jpg,jpeg|max:4096',
        ]);

        $race = $session->race()->firstOrFail();

        $rsp = RaceSessionParticipant::query()
            ->where('race_id', $session->race_id)
            ->where(function ($q) use ($identifier) {
                $q->where('id', $identifier)->orWhere('bib_number', $identifier);
            })
            ->first();

        if (! $rsp) {
            return response()->json(['message' => 'Participant not found'], 404);
        }

        $standings = $this->computeStandings($session);
        $rank = null;
        $stat = null;

        foreach ($standings as $index => $row) {
            if ($row['race_session_participant_id'] == $rsp->id) {
                $rank = $index + 1;
                $stat = $row;
                break;
            }
        }

        if (! $stat) {
            return response()->json(['message' => 'Participant has no results yet'], 404);
        }

        $png = $this->renderParticipantPosterPng($session, $rsp, (int) $rank, $stat, $request->file('background'));

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function renderParticipantPosterPng(RaceSession $session, RaceSessionParticipant $rsp, int $rank, array $stat, $backgroundFile): string
    {
        $race = $session->race()->first();

        $w = 1080;
        $h = 1920;

        $img = imagecreatetruecolor($w, $h);
        imagealphablending($img, true);
        imagesavealpha($img, true);

        // 1. Background
        $bg = null;
        if ($backgroundFile) {
            $ext = strtolower($backgroundFile->getClientOriginalExtension());
            if (in_array($ext, ['jpg', 'jpeg'])) {
                $bg = @imagecreatefromjpeg($backgroundFile->getRealPath());
            } elseif ($ext === 'png') {
                $bg = @imagecreatefrompng($backgroundFile->getRealPath());
            }
        }

        if ($bg) {
            $srcW = imagesx($bg);
            $srcH = imagesy($bg);
            $scale = max($w / max($srcW, 1), $h / max($srcH, 1));
            $newW = (int) ceil($srcW * $scale);
            $newH = (int) ceil($srcH * $scale);
            $tmp = imagecreatetruecolor($newW, $newH);
            imagecopyresampled($tmp, $bg, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);
            $x = (int) floor(($newW - $w) / 2);
            $y = (int) floor(($newH - $h) / 2);
            imagecopy($img, $tmp, 0, 0, $x, $y, $w, $h);
            imagedestroy($tmp);
            imagedestroy($bg);
        } else {
            // Default elegant dark gradient background if no image
            $topColor = imagecolorallocate($img, 15, 23, 42); // Dark slate
            $bottomColor = imagecolorallocate($img, 30, 41, 59); // Slightly lighter
            imagefilledrectangle($img, 0, 0, $w, $h, $topColor);
            // Simple gradient effect for default bg
            for ($i = 0; $i < $h; $i += 5) {
                $alpha = (int) (127 * ($i / $h)); // Fade out
                $c = imagecolorallocatealpha($img, 0, 0, 0, $alpha); // Darken bottom
                imagefilledrectangle($img, 0, $i, $w, $i + 5, $c);
            }
        }

        // 2. Gradients / Overlays (Top and Bottom)
        // Top Gradient (Dark at top -> Transparent)
        $gradientHeight = 500;
        for ($y = 0; $y < $gradientHeight; $y++) {
            // Alpha: 40 (darkish) -> 127 (transparent)
            $alpha = 40 + (int) (87 * ($y / $gradientHeight));
            $color = imagecolorallocatealpha($img, 0, 0, 0, $alpha);
            imageline($img, 0, $y, $w, $y, $color);
        }

        // Bottom Gradient (Transparent -> Dark at bottom)
        $bottomGradientHeight = 600;
        $startY = $h - $bottomGradientHeight;
        for ($y = 0; $y < $bottomGradientHeight; $y++) {
            // Alpha: 127 (transparent) -> 10 (very dark)
            $alpha = 127 - (int) (117 * ($y / $bottomGradientHeight));
            $color = imagecolorallocatealpha($img, 0, 0, 0, $alpha);
            imageline($img, 0, $startY + $y, $w, $startY + $y, $color);
        }

        // Colors
        $white = imagecolorallocate($img, 255, 255, 255);
        $offWhite = imagecolorallocate($img, 241, 245, 249);
        $gray = imagecolorallocate($img, 148, 163, 184); // Slate 400
        $accent = imagecolorallocate($img, 250, 204, 21); // Yellow 400
        $brand = imagecolorallocate($img, 129, 140, 248); // Indigo 400

        $font = $this->posterFontPath();

        // 3. Top Section: Logo & Race Name
        $logoY = 80;
        $contentX = 80;

        if ($race && $race->logo_path && Storage::disk('public')->exists($race->logo_path)) {
            $logoPath = Storage::disk('public')->path($race->logo_path);
            $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
            $logo = null;
            if ($ext === 'png') {
                $logo = @imagecreatefrompng($logoPath);
            }
            if ($ext === 'jpg' || $ext === 'jpeg') {
                $logo = @imagecreatefromjpeg($logoPath);
            }

            if ($logo) {
                $lw = imagesx($logo);
                $lh = imagesy($logo);
                $maxH = 120; // Max height for logo
                $scale = min(300 / $lw, $maxH / $lh); // Constraint width too

                $tw = (int) ($lw * $scale);
                $th = (int) ($lh * $scale);

                $dst = imagecreatetruecolor($tw, $th);
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                $t = imagecolorallocatealpha($dst, 0, 0, 0, 127);
                imagefilledrectangle($dst, 0, 0, $tw, $th, $t);
                imagecopyresampled($dst, $logo, 0, 0, 0, 0, $tw, $th, $lw, $lh);

                imagecopy($img, $dst, $contentX, $logoY, 0, 0, $tw, $th);
                imagedestroy($dst);
                imagedestroy($logo);

                $logoY += $th + 30; // Push text down
            }
        } else {
            $logoY += 20;
        }

        $raceName = $race ? strtoupper(mb_substr($race->name, 0, 35)) : 'RACE EVENT';
        $this->gdText($img, $raceName, $contentX, $logoY + 40, 32, $white, $font, 'left');
        $this->gdText($img, 'OFFICIAL RESULT', $contentX, $logoY + 90, 22, $brand, $font, 'left');

        // 4. Middle Section: Rank & Participant
        // Rank Badge (Right aligned)
        $rankText = 'RANK #'.$rank;
        $this->gdText($img, $rankText, $w - 80, 200, 48, $accent, $font, 'right');

        // Participant Info (Bottom Left, above stats)
        $nameY = $h - 550;
        $this->gdText($img, $rsp->name, 80, $nameY, 55, $white, $font, 'left');

        // BIB Pill
        $bibText = 'BIB '.$rsp->bib_number;
        // Draw a pill background for BIB
        // (Simplified as text for now, maybe add a rectangle behind it if needed, but text with accent color is clean)
        $this->gdText($img, $bibText, 80, $nameY + 80, 32, $brand, $font, 'left');

        // 5. Bottom Section: Stats Grid
        // Calculate Data
        $distanceKm = $session->distance_km !== null ? (float) $session->distance_km : null;
        if ($distanceKm === null && $session->category) {
            $distanceKm = $this->guessDistanceKm($session->category);
        }

        $totalMs = (int) ($stat['total_time_ms'] ?? 0);
        $totalSec = max(1, (int) floor($totalMs / 1000));
        $timeStr = $this->formatMs($totalMs);

        $distStr = $session->category ?: ($distanceKm ? (rtrim(rtrim(number_format($distanceKm, 2, '.', ''), '0'), '.').' KM') : '-');

        $paceStr = '-';
        $speedStr = '-';
        if ($distanceKm && $distanceKm > 0) {
            $paceSec = (int) round($totalSec / $distanceKm);
            $paceStr = sprintf('%d:%02d', intdiv($paceSec, 60), $paceSec % 60);
            $speed = ($distanceKm / ($totalSec / 3600));
            $speedStr = number_format($speed, 1);
        }

        // Draw Stats
        $statsY = $h - 250;
        $colWidth = $w / 3;

        // Col 1: Distance
        $c1 = $colWidth * 0.5;
        $this->gdText($img, 'DISTANCE', $c1, $statsY, 20, $gray, $font, 'center');
        $this->gdText($img, $distStr, $c1, $statsY + 50, 40, $white, $font, 'center');

        // Col 2: Time
        $c2 = $colWidth * 1.5;
        $this->gdText($img, 'FINISH TIME', $c2, $statsY, 20, $gray, $font, 'center');
        $this->gdText($img, $timeStr, $c2, $statsY + 50, 40, $white, $font, 'center');

        // Col 3: Pace
        $c3 = $colWidth * 2.5;
        $this->gdText($img, 'AVG PACE', $c3, $statsY, 20, $gray, $font, 'center');
        $this->gdText($img, $paceStr.' /km', $c3, $statsY + 50, 40, $white, $font, 'center');

        // Footer Line
        $lineY = $h - 120;
        imageline($img, 100, $lineY, $w - 100, $lineY, $gray);
        $this->gdText($img, 'Powered by RuangLari.com', $w / 2, $h - 60, 18, $gray, $font, 'center');

        ob_start();
        imagepng($img, null, 7);
        $png = ob_get_clean();
        imagedestroy($img);

        return $png;
    }

    private function posterFontPath(): ?string
    {
        $candidates = [
            'C:\Windows\Fonts\arialbd.ttf',
            'C:\Windows\Fonts\arial.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        ];

        foreach ($candidates as $p) {
            if (is_string($p) && file_exists($p)) {
                return $p;
            }
        }

        return null;
    }

    private function gdText($img, string $text, int $x, int $y, int $size, $color, ?string $font, string $align): void
    {
        if (! $font) {
            imagestring($img, 5, $x, $y, $text, $color);

            return;
        }

        $bbox = imagettfbbox($size, 0, $font, $text);
        $textWidth = abs($bbox[2] - $bbox[0]);

        $drawX = $x;
        if ($align === 'center') {
            $drawX = (int) round($x - ($textWidth / 2));
        } elseif ($align === 'right') {
            $drawX = (int) round($x - $textWidth);
        }

        imagettftext($img, $size, 0, $drawX, $y, $color, $font, $text);
    }

    private function guessDistanceKm(string $category): ?float
    {
        $c = strtolower(trim($category));
        if ($c === '') {
            return null;
        }

        $map = [
            '5k' => 5.0,
            '10k' => 10.0,
            'hm' => 21.1,
            'fm' => 42.195,
            'half marathon' => 21.1,
            'full marathon' => 42.195,
        ];
        if (isset($map[$c])) {
            return $map[$c];
        }

        if (str_contains($c, 'marathon') && ! str_contains($c, 'half')) {
            return 42.195;
        }
        if (str_contains($c, 'half')) {
            return 21.1;
        }

        if (preg_match('/(\d+(?:\.\d+)?)\s*k/', $c, $m)) {
            return (float) $m[1];
        }

        if (preg_match('/(\d+(?:\.\d+)?)\s*m/', $c, $m)) {
            return ((float) $m[1]) / 1000.0;
        }

        return null;
    }

    private function generateCertificateForParticipant(RaceSession $session, RaceSessionParticipant $rsp, int $rank, int $totalTimeMs): RaceCertificate
    {
        $race = $session->race()->firstOrFail();

        $logoDataUri = $this->raceLogoDataUri($race);

        $options = new Options;
        $options->set('dpi', 300);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $html = view('tools.race-certificate', [
            'certificateId' => 'RM-'.$session->id.'-'.$rsp->id,
            'raceName' => $race->name,
            'logoDataUri' => $logoDataUri,
            'participantName' => $rsp->name,
            'bibNumber' => $rsp->bib_number,
            'finalPosition' => $rank,
            'totalTime' => $this->formatMs($totalTimeMs),
            'issuedAt' => now()->format('d M Y'),
        ])->render();

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('a4', 'landscape');
        $dompdf->render();
        $output = $dompdf->output();

        $dir = 'race-certificates/'.$session->id;
        $path = $dir.'/certificate-'.$rsp->id.'.pdf';
        Storage::disk('local')->put($path, $output);

        return RaceCertificate::updateOrCreate(
            [
                'race_id' => $race->id,
                'race_session_id' => $session->id,
                'race_session_participant_id' => $rsp->id,
            ],
            [
                'participant_id' => $rsp->participant_id,
                'final_position' => $rank,
                'total_time_ms' => $totalTimeMs,
                'pdf_path' => $path,
                'created_by' => Auth::id(),
            ]
        );
    }

    /**
     * AI BIB Vision Recognition using OpenAI GPT-6-luna
     */
    public function recognizeBibVision(Request $request)
    {
        $request->validate([
            'image' => 'required|string',
        ]);

        $imageBase64 = $request->input('image');
        if (!str_starts_with($imageBase64, 'data:image')) {
            $imageBase64 = 'data:image/jpeg;base64,' . $imageBase64;
        }

        $apiKey = config('services.openai.api_key') ?: env('OPENAI_API_KEY');
        if (!$apiKey) {
            return response()->json([
                'success' => false,
                'message' => 'OPENAI_API_KEY belum dikonfigurasi di server.'
            ], 422);
        }

        $model = (string) (config('services.openai.vision_model') ?: 'gpt-6-luna');
        $payload = [
            'model' => $model,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'Kamu adalah asisten OCR spesialis lomba lari. Deteksi nomor BIB (nomor dada pelari) dari foto. Format output WAJIB JSON: {"bib": "string", "all_bibs": ["string"], "confidence": "high"|"medium"|"low"}. Prioritaskan pelari utama di posisi depan/tengah. Sertakan huruf prefix jika ada (contoh: M31385, A102). Jika tidak ada nomor BIB yang terbaca, kembalikan {"bib": "", "all_bibs": [], "confidence": "none"}.'
                ],
                [
                    'role' => 'user',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => 'Baca nomor BIB pelari dari foto lomba lari ini.'
                        ],
                        [
                            'type' => 'image_url',
                            'image_url' => [
                                'url' => $imageBase64,
                                'detail' => 'high'
                            ]
                        ]
                    ]
                ]
            ],
        ];
        if (preg_match('/^(gpt-5|gpt-6|o1|o3|o4)/i', trim($model))) {
            $payload['max_completion_tokens'] = 120;
        } else {
            $payload['temperature'] = 0;
            $payload['max_tokens'] = 120;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(15)->post('https://api.openai.com/v1/chat/completions', $payload);

            if ($response->successful()) {
                $data = $response->json();
                $content = $data['choices'][0]['message']['content'] ?? '{}';
                $parsed = json_decode($content, true);
                $bib = isset($parsed['bib']) ? trim((string)$parsed['bib']) : '';
                $allBibs = isset($parsed['all_bibs']) && is_array($parsed['all_bibs'])
                    ? array_values(array_filter(array_map('trim', $parsed['all_bibs'])))
                    : [];

                if ($bib && !in_array($bib, $allBibs)) {
                    array_unshift($allBibs, $bib);
                }

                return response()->json([
                    'success' => true,
                    'bib' => $bib,
                    'all_bibs' => $allBibs,
                    'confidence' => $parsed['confidence'] ?? ($bib ? 'high' : 'none'),
                    'engine' => $model
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'OpenAI API Error: ' . $response->status(),
                'details' => $response->json()
            ], 500);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Exception: ' . $e->getMessage()
            ], 500);
        }
    }
}
