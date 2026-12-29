<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\ProgramEnrollment;
use App\Models\ProgramSessionTracking;
use App\Models\StravaActivity;
use App\Services\DanielsRunningService;
use App\Services\CoachRunningPlan;
use App\Services\ProgramSessionReview;
use App\Services\StravaApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AthleteController extends Controller
{
    /**
     * List all athletes enrolled in coach's programs
     */
    public function index(Request $request)
    {
        $coachId = auth()->id();
        $search = $request->input('search');
        $programId = $request->input('program_id');
        $vdotMin = $request->input('vdot_min');
        $vdotMax = $request->input('vdot_max');
        $proximityRunnerId = $request->input('proximity_runner_id');
        $proximityDiff = $request->input('proximity_diff', 3.0);
        $sortBy = $request->input('sort_by', 'latest');
        $tab = $request->input('tab', 'all'); // 'all' or 'clusters'

        // Get enrollments for programs created by this coach
        $query = ProgramEnrollment::whereHas('program', function ($q) use ($coachId) {
            $q->where('coach_id', $coachId);
        })
            ->with(['runner', 'program']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($search) {
            $query->whereHas('runner', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($programId) {
            $query->where('program_id', $programId);
        }

        // Fetch all matching records first to filter/sort by PHP dynamic attributes (vdot)
        $allEnrollments = $query->get();

        // Filter by VDOT range in PHP
        if ($vdotMin !== null && $vdotMin !== '') {
            $allEnrollments = $allEnrollments->filter(fn($e) => ($e->runner->vdot ?? 0) >= (float)$vdotMin);
        }
        if ($vdotMax !== null && $vdotMax !== '') {
            $allEnrollments = $allEnrollments->filter(fn($e) => ($e->runner->vdot ?? 999) <= (float)$vdotMax);
        }

        // Proximity filter
        if ($proximityRunnerId) {
            $refRunner = \App\Models\User::find($proximityRunnerId);
            if ($refRunner && $refRunner->vdot) {
                $refVdot = $refRunner->vdot;
                $allEnrollments = $allEnrollments->filter(fn($e) => abs(($e->runner->vdot ?? 0) - $refVdot) <= (float)$proximityDiff);
            }
        }

        // Calculate clusters from the filtered list (for the clusters view)
        $sortedForClusters = $allEnrollments->filter(fn($e) => $e->runner->vdot !== null)
            ->sortByDesc(fn($e) => $e->runner->vdot);

        $vdotClusters = [];
        $currentCluster = [];
        $lastVdot = null;

        foreach ($sortedForClusters as $e) {
            $vdot = $e->runner->vdot;
            if ($lastVdot === null) {
                $currentCluster[] = $e;
            } elseif (abs($lastVdot - $vdot) <= 3.0) {
                $currentCluster[] = $e;
            } else {
                $vdotClusters[] = $currentCluster;
                $currentCluster = [$e];
            }
            $lastVdot = $vdot;
        }
        if (!empty($currentCluster)) {
            $vdotClusters[] = $currentCluster;
        }

        $noVdotAthletes = $allEnrollments->filter(fn($e) => $e->runner->vdot === null)->values();

        // Sort collection for flat list
        if ($sortBy === 'vdot_desc') {
            $allEnrollments = $allEnrollments->sortByDesc(fn($e) => $e->runner->vdot ?? -1);
        } elseif ($sortBy === 'vdot_asc') {
            $allEnrollments = $allEnrollments->sortBy(fn($e) => $e->runner->vdot ?? 999);
        } elseif ($sortBy === 'name') {
            $allEnrollments = $allEnrollments->sortBy(fn($e) => strtolower($e->runner->name));
        } else {
            $allEnrollments = $allEnrollments->sortByDesc('created_at');
        }

        // Paginate manually for the flat list view
        $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $perPage = 10;
        $currentItems = $allEnrollments->slice(($currentPage - 1) * $perPage, $perPage)->values();
        
        $enrollments = new \Illuminate\Pagination\LengthAwarePaginator(
            $currentItems,
            $allEnrollments->count(),
            $perPage,
            $currentPage,
            ['path' => \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPath()]
        );

        // Get coach's programs for filter dropdown
        $programs = \App\Models\Program::where('coach_id', $coachId)
            ->orderBy('title')
            ->get();

        // Get unique list of coach's athletes for proximity reference
        $allCoachAthletes = ProgramEnrollment::whereHas('program', function ($q) use ($coachId) {
            $q->where('coach_id', $coachId);
        })
            ->with('runner')
            ->get()
            ->unique('runner_id')
            ->map(fn($e) => $e->runner)
            ->filter(fn($r) => $r->vdot !== null)
            ->sortBy('name');

        if ($request->ajax()) {
            return view('coach.athletes._list', compact(
                'enrollments', 
                'vdotClusters', 
                'noVdotAthletes', 
                'tab'
            ))->render();
        }

        return view('coach.athletes.index', compact(
            'enrollments', 
            'programs', 
            'search', 
            'programId',
            'vdotMin',
            'vdotMax',
            'proximityRunnerId',
            'proximityDiff',
            'sortBy',
            'tab',
            'allCoachAthletes',
            'vdotClusters',
            'noVdotAthletes'
        ));
    }

    /**
     * Show athlete details and calendar (Ghost View)
     */
    public function show($enrollmentId)
    {
        $enrollment = ProgramEnrollment::with(['runner', 'program'])
            ->findOrFail($enrollmentId);

        // Verify this enrollment belongs to a program owned by the coach
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        // Get runner profile for context
        $trainingProfile = app(\App\Services\RunningProfileService::class)->getProfile($enrollment->runner);
        $trainingProfile['strava_connected'] = !empty($enrollment->runner->strava_access_token);
        $trainingProfile['history'] = app(\App\Services\TrainingHistory::class)->forRunner($enrollment->runner);
        $trainingProfile['phone'] = $enrollment->runner->phone;
        $athleteAnalytics = $this->buildAthleteAnalytics($enrollment);

        return view('coach.athletes.show', compact('enrollment', 'trainingProfile', 'athleteAnalytics'));
    }

    private function buildAthleteAnalytics(ProgramEnrollment $enrollment): array
    {
        $today = Carbon::now()->startOfDay();
        $runnerId = (int) $enrollment->runner_id;
        $startDate = $enrollment->start_date ? Carbon::parse($enrollment->start_date)->startOfDay() : null;
        $sessions = $enrollment->program?->program_json['sessions'] ?? [];
        $deletedDays = $enrollment->reschedule_history['deleted_session_days'] ?? [];

        $trackingsByDay = ProgramSessionTracking::where('enrollment_id', $enrollment->id)
            ->get()
            ->keyBy(fn ($t) => (int) $t->session_day);

        $stravaSince = $today->copy()->subDays(91);
        $stravaRuns = StravaActivity::query()
            ->where('user_id', $runnerId)
            ->where('start_date', '>=', $stravaSince)
            ->get(['id', 'strava_activity_id', 'type', 'distance_m', 'moving_time_s', 'start_date', 'raw'])
            ->filter(fn ($act) => in_array(strtolower((string) $act->type), ['run', 'virtualrun', 'trailrun', 'treadmill'], true)
                && $act->local_start_date !== null);

        $windows = [];
        foreach ([7, 28, 90] as $days) {
            $from = $today->copy()->subDays($days - 1)->startOfDay();
            $to = $today->copy()->endOfDay();

            $planned = 0;
            $completed = 0;
            $missed = 0;
            $plannedKm = 0.0;
            $rpes = [];
            $fatigue = 0;

            if ($startDate) {
                foreach ($sessions as $s) {
                    if (! is_array($s) || ! ProgramSessionReview::isTraining($s, $deletedDays)) {
                        continue;
                    }
                    $day = (int) $s['day'];
                    $tracking = $trackingsByDay->get($day);
                    $date = ($tracking && $tracking->rescheduled_date)
                        ? Carbon::parse($tracking->rescheduled_date)->startOfDay()
                        : $startDate->copy()->addDays($day - 1);
                    if (! $date->betweenIncluded($from, $to)) {
                        continue;
                    }
                    $planned++;
                    $plannedKm += (float) ($s['distance'] ?? 0);
                    $status = $tracking?->status ?? 'pending';
                    if ($status === 'completed') {
                        $completed++;
                    } elseif (in_array($status, ['missed', 'skipped'], true)) {
                        $missed++;
                    }
                    if ($tracking && $tracking->rpe !== null) {
                        $rpeVal = (int) $tracking->rpe;
                        $rpes[] = $rpeVal;
                        if ($rpeVal >= 9 || ($tracking->feeling === 'weak' && $rpeVal >= 8) || $tracking->feeling === 'terrible') {
                            $fatigue++;
                        }
                    } elseif ($tracking && $tracking->feeling === 'terrible') {
                        $fatigue++;
                    }
                }
            }

            $winRuns = $stravaRuns->filter(fn ($a) => $a->local_start_date->betweenIncluded($from, $to));
            $stravaKm = round($winRuns->sum('distance_m') / 1000, 1);

            $efValues = [];
            foreach ($winRuns as $a) {
                $hr = (float) data_get($a->raw, 'average_heartrate', 0);
                if ($hr >= 90 && $hr <= 220 && $a->distance_m >= 3000 && $a->moving_time_s > 0) {
                    $speedMpm = $a->distance_m / ($a->moving_time_s / 60);
                    $efValues[] = $speedMpm / $hr;
                }
            }

            $windows["{$days}d"] = [
                'planned_sessions' => $planned,
                'completed_sessions' => $completed,
                'missed_sessions' => $missed,
                'compliance_pct' => $planned > 0 ? (int) round(($completed / $planned) * 100) : null,
                'planned_km' => round($plannedKm, 1),
                'strava_km' => $stravaKm,
                'strava_runs' => $winRuns->count(),
                'avg_rpe' => count($rpes) > 0 ? round(array_sum($rpes) / count($rpes), 1) : null,
                'fatigue_flags' => $fatigue,
                'aerobic_efficiency' => count($efValues) > 0 ? round(array_sum($efValues) / count($efValues), 2) : null,
                'hr_samples' => count($efValues),
            ];
        }

        $recommendations = [];
        $w7 = $windows['7d'];
        $w28 = $windows['28d'];
        if ($w7['fatigue_flags'] > 0 || ($w7['avg_rpe'] !== null && $w7['avg_rpe'] >= 8.5)) {
            $recommendations[] = [
                'action' => 'Kurangi beban / tambah pemulihan',
                'severity' => 'high',
                'reason' => "Terdeteksi {$w7['fatigue_flags']} sinyal kelelahan tinggi dalam 7 hari terakhir" . ($w7['avg_rpe'] !== null ? " (rata-rata RPE {$w7['avg_rpe']})." : '.'),
            ];
        }
        if ($w7['missed_sessions'] >= 2) {
            $recommendations[] = [
                'action' => 'Tinjau ulang jadwal, jangan tumpuk sesi',
                'severity' => 'medium',
                'reason' => "{$w7['missed_sessions']} sesi terlewat dalam 7 hari terakhir. Evaluasi ketersediaan waktu atau geser ke pekan depan tanpa menggandakan beban.",
            ];
        }
        if ($w28['planned_sessions'] > 0 && $w28['compliance_pct'] !== null && $w28['compliance_pct'] < 65) {
            $recommendations[] = [
                'action' => 'Pertimbangkan penyesuaian volume / frekuensi',
                'severity' => 'medium',
                'reason' => "Kepatuhan 28 hari {$w28['compliance_pct']}% ({$w28['completed_sessions']}/{$w28['planned_sessions']} sesi). Sesuaikan rencana agar lebih realistis dan konsisten.",
            ];
        }
        if (empty($recommendations)) {
            $recommendations[] = [
                'action' => $w28['planned_sessions'] === 0 && $w28['strava_runs'] === 0 ? 'Data belum memadai' : 'Pertahankan progresi saat ini',
                'severity' => 'low',
                'reason' => $w28['planned_sessions'] === 0 && $w28['strava_runs'] === 0
                    ? 'Belum ada sesi selesai atau aktivitas Strava dalam 28 hari terakhir.'
                    : 'Tidak ada sinyal kelelahan atau penurunan kepatuhan yang memerlukan intervensi mendesak.',
            ];
        }

        return [
            'windows' => $windows,
            'recommendations' => $recommendations,
        ];
    }

    /**
     * Get athlete calendar events (Ghost View API)
     */
    public function calendarEvents(Request $request, $enrollmentId)
    {
        $enrollment = ProgramEnrollment::with(['program', 'runner'])->findOrFail($enrollmentId);

        // Verify ownership
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $program = $enrollment->program;
        $programJson = $program->program_json ?? [];
        $sessions = $programJson['sessions'] ?? [];
        $startDate = $enrollment->start_date;

        if (! $startDate) {
            return response()->json([]);
        }

        $events = [];
        $rangeStart = null;
        $rangeEnd = null;
        if ($request->filled('start') && $request->filled('end')) {
            try {
                $rangeStart = Carbon::parse($request->get('start'))->startOfDay();
                $rangeEnd = Carbon::parse($request->get('end'))->endOfDay();
            } catch (\Throwable $e) {
                $rangeStart = null;
                $rangeEnd = null;
            }
        }

        $typeColors = [
            'easy_run' => '#10B981',
            'recovery_run' => '#14B8A6',
            'long_run' => '#38BDF8',
            'tempo' => '#F59E0B',
            'tempo_run' => '#F59E0B',
            'threshold' => '#F59E0B',
            'interval' => '#EF4444',
            'repetition' => '#EC4899',
            'hill' => '#EC4899',
            'hill_repeats' => '#EC4899',
            'marathon_pace' => '#06B6D4',
            'progression' => '#818CF8',
            'strength' => '#A855F7',
            'race' => '#F97316',
            'rest' => '#64748B',
            'run' => '#38BDF8',
            'recovery' => '#14B8A6',
            'yoga' => '#C084FC',
        ];

        $resHistory = is_array($enrollment->reschedule_history) ? $enrollment->reschedule_history : [];
        $deletedSessionDays = $resHistory['deleted_session_days'] ?? [];

        // Preload all tracking rows in one query (avoid N+1 per session day)
        $trackingsByDay = ProgramSessionTracking::where('enrollment_id', $enrollment->id)
            ->get()
            ->keyBy(fn ($t) => (int) $t->session_day);

        foreach ($sessions as $index => $session) {
            if (! isset($session['day'])) {
                continue;
            }

            $sessionDayInt = (int) $session['day'];
            if (in_array($sessionDayInt, $deletedSessionDays, true)) {
                continue;
            }

            $sessionDate = $startDate->copy()->addDays($sessionDayInt - 1);

            $tracking = $trackingsByDay->get($sessionDayInt);

            // Override date if rescheduled
            if ($tracking && $tracking->rescheduled_date) {
                $sessionDate = $tracking->rescheduled_date;
            }

            $status = $tracking->status ?? 'pending';

            // Determine Color
            $type = $session['type'] ?? 'run';
            $baseColor = $typeColors[$type] ?? $typeColors['run'];

            if ($status === 'completed') {
                $backgroundColor = 'rgba(15, 23, 42, 0.92)';
                $borderColor = '#22C55E';
                $titlePrefix = '[Selesai] ';
            } elseif ($status === 'missed') {
                $backgroundColor = 'rgba(127, 29, 29, 0.45)';
                $borderColor = '#EF4444';
                $titlePrefix = '[Terlewat] ';
            } elseif (in_array($status, ['pending', 'started'], true) && ! empty($tracking?->strava_link)) {
                $backgroundColor = 'rgba(120, 53, 15, 0.35)';
                $borderColor = '#F59E0B';
                $titlePrefix = '[Cek] ';
            } else {
                $backgroundColor = 'rgba(15, 23, 42, 0.85)';
                $borderColor = $baseColor;
                $titlePrefix = '';
            }

            $events[] = [
                'id' => "session_{$index}",
                'title' => $titlePrefix.($session['title'] ?? $session['session_name'] ?? ucfirst(str_replace('_', ' ', $session['type'] ?? 'Run'))),
                'start' => $sessionDate->format('Y-m-d'),
                'backgroundColor' => $backgroundColor,
                'borderColor' => $borderColor,
                'textColor' => '#FFFFFF',
                'extendedProps' => [
                    'session_day' => $session['day'],
                    'phase' => $session['phase'] ?? null,
                    'pace_zone' => $session['pace_zone'] ?? null,
                    'target_pace' => $session['target_pace'] ?? null,
                    'rep_time' => $session['rep_time'] ?? null,
                    'repetitions' => $session['repetitions'] ?? null,
                    'rep_metres' => $session['rep_metres'] ?? null,
                    'quality_km' => $session['quality_km'] ?? 0,
                    'strength_minutes' => $session['strength_minutes'] ?? null,
                    'type' => $session['type'] ?? 'run',
                    'distance' => $session['distance'] ?? null,
                    'duration' => $session['duration'] ?? null,
                    'description' => $session['description'] ?? null,
                    'notes' => $session['notes'] ?? null,
                    'status' => $status,
                    'workout_structure' => $session['workout_structure'] ?? $session['structure_json'] ?? $session['structure'] ?? null,
                    'tracking' => $tracking,
                ],
            ];
        }

        // Fetch custom workouts & races
        $customWorkouts = \App\Models\CustomWorkout::where('runner_id', $enrollment->runner_id)->get();

        foreach ($customWorkouts as $workout) {
            $type = $workout->type;
            $baseColor = $typeColors[$type] ?? $typeColors['run'];

            if ($workout->status === 'completed') {
                $backgroundColor = 'rgba(15, 23, 42, 0.92)';
                $borderColor = '#22C55E';
                $titlePrefix = '[Selesai] ';
            } elseif ($workout->status === 'missed') {
                $backgroundColor = 'rgba(127, 29, 29, 0.45)';
                $borderColor = '#EF4444';
                $titlePrefix = '[Terlewat] ';
            } else {
                $backgroundColor = 'rgba(15, 23, 42, 0.85)';
                $borderColor = $baseColor;
                $titlePrefix = '';
            }

            if ($workout->type === 'race') {
                $backgroundColor = 'rgba(124, 45, 18, 0.42)';
                $borderColor = $typeColors['race'];
                $titlePrefix = '[Race] ';
            }

            $title = $workout->type === 'race'
                ? $titlePrefix.($workout->workout_structure['race_name'] ?? 'Race')
                : $titlePrefix.ucfirst(str_replace('_', ' ', $workout->type));

            $events[] = [
                'id' => "custom_{$workout->id}",
                'title' => $title,
                'start' => $workout->workout_date->format('Y-m-d'),
                'backgroundColor' => $backgroundColor,
                'borderColor' => $borderColor,
                'textColor' => '#FFFFFF',
                'extendedProps' => [
                    'is_custom' => true,
                    'id' => $workout->id,
                    'type' => $workout->type,
                    'distance' => $workout->distance,
                    'duration' => $workout->duration,
                    'difficulty' => $workout->difficulty,
                    'description' => $workout->description,
                    'notes' => $workout->notes,
                    'status' => $workout->status,
                    'workout_structure' => $workout->workout_structure,
                    'tracking' => null, // Placeholder for now
                ],
            ];
        }

        // Dedup: jika ada custom untuk tanggal tertentu, sembunyikan sesi program default di tanggal itu
        $customDates = collect($customWorkouts)->map(fn ($w) => $w->workout_date->format('Y-m-d'))->unique()->toArray();
        $events = array_values(array_filter($events, function ($ev) use ($customDates) {
            $isCustom = isset($ev['extendedProps']['is_custom']) && $ev['extendedProps']['is_custom'];
            if ($isCustom) {
                return true;
            }

            return ! in_array($ev['start'], $customDates);
        }));

        $stravaActivities = StravaActivity::query()
            ->where('user_id', $enrollment->runner_id)
            ->when($rangeStart && $rangeEnd, function ($q) use ($rangeStart, $rangeEnd) {
                $q->whereBetween('start_date', [$rangeStart, $rangeEnd]);
            })
            ->orderBy('start_date')
            ->get();

        foreach ($stravaActivities as $act) {
            if (! $act->local_start_date) {
                continue;
            }

            $t = strtolower((string) $act->type);

            $distKmLabel = $act->distance_m ? (' · ' . number_format(((float) $act->distance_m) / 1000, 1) . ' km') : '';
            $actTitle = trim((string) ($act->name ?: 'Strava Activity'));

            $events[] = [
                'id' => 'strava_'.$act->strava_activity_id,
                'title' => 'Strava: ' . $actTitle . $distKmLabel,
                'start' => $act->local_start_date->format('Y-m-d\TH:i:s'),
                'end' => $act->local_start_date->copy()->addSeconds((int) ($act->elapsed_time_s ?: $act->moving_time_s ?: 3600))->format('Y-m-d\TH:i:s'),
                'allDay' => false,
                'backgroundColor' => 'rgba(252, 76, 2, 0.14)',
                'borderColor' => '#FC4C02',
                'textColor' => '#FFFFFF',
                'extendedProps' => [
                    'event_type' => 'strava_activity',
                    'type' => $t ?: 'run',
                    'status' => 'completed',
                    'is_strava' => true,
                    'strava_activity_id' => $act->strava_activity_id,
                    'strava_url' => $act->strava_url,
                    'distance' => $act->distance_m ? round(((float) $act->distance_m) / 1000, 2) : null,
                    'duration' => $act->moving_time_s ? gmdate('H:i:s', (int) $act->moving_time_s) : null,
                    'description' => $act->name,
                    'tracking' => null,
                ],
            ];
        }

        return response()->json($events);
    }

    public function stravaActivityDetails(Request $request, $enrollmentId, string $stravaActivityId)
    {
        $enrollment = ProgramEnrollment::with(['program', 'runner'])->findOrFail($enrollmentId);
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        if (! is_numeric($stravaActivityId) || (string) $stravaActivityId === '0') {
            return response()->json(['success' => false, 'message' => 'Invalid activity id.'], 422);
        }
        $activityId = (string) $stravaActivityId;

        $runner = $enrollment->runner;
        $api = app(StravaApiService::class);

        try {
            $activity = StravaActivity::query()
            ->where('strava_activity_id', $activityId)
            ->first();

        if (! $activity) {
            $details = $api->fetchActivityDetails($runner, $activityId);
            if (! $details) {
                return response()->json(['success' => false, 'message' => 'Gagal mengambil detail aktivitas Strava.'], 422);
            }

            $activity = StravaActivity::updateOrCreate([
                'strava_activity_id' => $activityId,
            ], [
                'user_id' => $runner->id,
                'name' => data_get($details, 'name'),
                'type' => data_get($details, 'type'),
                'start_date' => StravaActivity::parseStravaStartDate($details),
                'distance_m' => (int) round((float) data_get($details, 'distance', 0)),
                'moving_time_s' => (int) data_get($details, 'moving_time', 0),
                'elapsed_time_s' => (int) data_get($details, 'elapsed_time', 0),
                'average_speed' => data_get($details, 'average_speed'),
                'total_elevation_gain' => data_get($details, 'total_elevation_gain'),
                'raw' => ['details' => $details],
            ]);
        }

        $raw = is_array($activity->raw) ? $activity->raw : [];
        $details = data_get($raw, 'details');
        if (! is_array($details) || empty($details)) {
            $details = $api->fetchActivityDetails($runner, $activityId);
            if (! $details) {
                return response()->json(['success' => false, 'message' => 'Gagal mengambil detail aktivitas Strava.'], 422);
            }
            $activity->update(['raw' => array_merge($raw, ['details' => $details])]);
            $raw['details'] = $details;
        }

        // Also fetch streams if not present so we can calculate exact HR & pace zones
        $streams = data_get($raw, 'streams');
        if (! is_array($streams) || empty($streams)) {
            $fetchedStreams = $api->fetchActivityStreams($runner, $activityId, ['distance', 'altitude', 'time', 'heartrate', 'cadence', 'velocity_smooth', 'watts']);
            if (is_array($fetchedStreams) && ! empty($fetchedStreams)) {
                $raw['streams'] = $fetchedStreams;
                $activity->update(['raw' => $raw]);
                $streams = $fetchedStreams;
            }
        }

        $avgSpeed = data_get($details, 'average_speed', $activity->average_speed);
        $pace = $api->formatPaceFromSpeed($avgSpeed);

        $photos = data_get($details, 'photos', []);
        $media = [];
        if (is_array($photos)) {
            $primary = data_get($photos, 'primary.urls.600') ?? data_get($photos, 'primary.urls.100');
            if ($primary) {
                $media[] = $primary;
            }
            $list = data_get($photos, 'photos', []);
            if (is_array($list)) {
                foreach ($list as $p) {
                    $url = data_get($p, 'urls.600') ?? data_get($p, 'urls.100');
                    if ($url) {
                        $media[] = $url;
                    }
                }
            }
        }
        $media = array_values(array_unique($media));

        $startObj = $activity->local_start_date ?: $activity->start_date;
        $startDate = $startObj?->toIso8601String();
        $elapsedTime = (int) data_get($details, 'elapsed_time', $activity->elapsed_time_s);
        $movingTime = (int) data_get($details, 'moving_time', $activity->moving_time_s);
        $totalTime = $elapsedTime > 0 ? $elapsedTime : ($activity->elapsed_time_s ?: 0);
        $pauseTime = max(0, ($totalTime ?: 0) - ($movingTime ?: 0));
        $endDate = null;
        if ($startDate && $totalTime) {
            try {
                $endDate = Carbon::parse($startDate)->addSeconds($totalTime)->toIso8601String();
            } catch (\Throwable $e) {
                $endDate = null;
            }
        }

        $splits = data_get($details, 'splits_metric', []);
        $splitsOut = [];
        if (is_array($splits)) {
            foreach ($splits as $idx => $s) {
                if (! is_array($s)) {
                    continue;
                }
                $splitSpeed = data_get($s, 'average_speed');
                $splitsOut[] = [
                    'split' => data_get($s, 'split') ?: ($idx + 1),
                    'distance_m' => data_get($s, 'distance'),
                    'distance_km' => round(((float) data_get($s, 'distance', 0)) / 1000, 2),
                    'moving_time_s' => data_get($s, 'moving_time'),
                    'elapsed_time_s' => data_get($s, 'elapsed_time'),
                    'elevation_difference' => data_get($s, 'elevation_difference'),
                    'average_speed' => $splitSpeed,
                    'pace' => $api->formatPaceFromSpeed($splitSpeed),
                    'average_heartrate' => data_get($s, 'average_heartrate'),
                    'average_cadence' => data_get($s, 'average_cadence'),
                ];
            }
        }

        $laps = data_get($details, 'laps', []);
        $lapsOut = [];
        if (is_array($laps)) {
            foreach ($laps as $idx => $l) {
                if (! is_array($l)) {
                    continue;
                }
                $lapSpeed = data_get($l, 'average_speed');
                $lapsOut[] = [
                    'lap_index' => $idx + 1,
                    'name' => data_get($l, 'name') ?: 'Lap ' . ($idx + 1),
                    'distance_m' => data_get($l, 'distance'),
                    'distance_km' => round(((float) data_get($l, 'distance', 0)) / 1000, 2),
                    'moving_time_s' => data_get($l, 'moving_time'),
                    'elapsed_time_s' => data_get($l, 'elapsed_time'),
                    'average_speed' => $lapSpeed,
                    'pace' => $api->formatPaceFromSpeed($lapSpeed),
                    'average_heartrate' => data_get($l, 'average_heartrate'),
                    'max_heartrate' => data_get($l, 'max_heartrate'),
                    'average_cadence' => data_get($l, 'average_cadence'),
                    'elevation_difference' => data_get($l, 'elevation_difference', data_get($l, 'total_elevation_gain', 0)),
                ];
            }
        }

        // Best efforts extraction
        $bestEfforts = data_get($details, 'best_efforts', []);
        $bestEffortsOut = [];
        if (is_array($bestEfforts)) {
            foreach ($bestEfforts as $be) {
                if (! is_array($be)) {
                    continue;
                }
                $beDist = (float) data_get($be, 'distance', 0);
                $beTime = (float) data_get($be, 'moving_time', data_get($be, 'elapsed_time', 0));
                $beSpeed = ($beDist > 0 && $beTime > 0) ? ($beDist / $beTime) : 0;
                $bestEffortsOut[] = [
                    'name' => data_get($be, 'name'),
                    'distance_m' => $beDist,
                    'distance_km' => round($beDist / 1000, 2),
                    'moving_time_s' => (int) $beTime,
                    'elapsed_time_s' => (int) data_get($be, 'elapsed_time', $beTime),
                    'pace' => $api->formatPaceFromSpeed($beSpeed),
                    'pr_rank' => data_get($be, 'pr_rank'),
                ];
            }
        }

        // Calculate Heart Rate Zones
        $runnerCtrl = app(\App\Http\Controllers\Runner\StravaController::class);
        $hrZonesData = $runnerCtrl->calculateHeartRateZones($runner, $details, $streams);
        $hrZonesOut = $hrZonesData['zones'];
        $maxHr = $hrZonesData['max_hr'] ?? (int) (data_get($details, 'max_heartrate') ?: 190);

        // Runner Training Profile Paces for context
        $trainingProfile = app(\App\Services\RunningProfileService::class)->getProfile($runner);

        return response()->json([
            'success' => true,
            'activity' => [
                'strava_activity_id' => $activity->strava_activity_id,
                'name' => $activity->name,
                'type' => $activity->type,
                'start_date' => $startObj?->toIso8601String(),
                'end_date' => $endDate,
                'distance_m' => $activity->distance_m,
                'distance_km' => $activity->distance_m ? round(((float) $activity->distance_m) / 1000, 2) : 0,
                'moving_time_s' => $activity->moving_time_s,
                'elapsed_time_s' => $activity->elapsed_time_s,
                'total_time_s' => $totalTime ?: null,
                'pause_time_s' => $pauseTime ?: null,
                'average_speed' => $avgSpeed,
                'pace' => $pace,
                'average_heartrate' => data_get($details, 'average_heartrate'),
                'max_heartrate' => data_get($details, 'max_heartrate', $maxHr),
                'average_cadence' => data_get($details, 'average_cadence'),
                'total_elevation_gain' => data_get($details, 'total_elevation_gain', $activity->total_elevation_gain),
                'elev_high' => data_get($details, 'elev_high'),
                'elev_low' => data_get($details, 'elev_low'),
                'calories' => data_get($details, 'calories'),
                'kilojoules' => data_get($details, 'kilojoules'),
                'device_name' => data_get($details, 'device_name'),
                'media' => $media,
                'splits_metric' => $splitsOut,
                'laps' => $lapsOut,
                'best_efforts' => $bestEffortsOut,
                'hr_zones' => $hrZonesOut,
                'training_profile' => $trainingProfile,
                'ai_analysis' => data_get($raw, 'ai_analysis.result'),
            ],
        ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Coach Strava Activity Details Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json(['success' => false, 'message' => 'Gagal memuat detail aktivitas Strava: ' . $e->getMessage()], 500);
        }
    }

    public function stravaActivityStreams(Request $request, $enrollmentId, string $stravaActivityId)
    {
        $enrollment = ProgramEnrollment::with(['program', 'runner'])->findOrFail($enrollmentId);
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        if (! is_numeric($stravaActivityId) || (string) $stravaActivityId === '0') {
            return response()->json(['success' => false, 'message' => 'Invalid activity id.'], 422);
        }
        $activityId = (string) $stravaActivityId;

        $runner = $enrollment->runner;
        $api = app(StravaApiService::class);

        try {
            $activity = StravaActivity::query()
            ->where('user_id', $runner->id)
            ->where('strava_activity_id', $activityId)
            ->first();

        if (! $activity) {
            $details = $api->fetchActivityDetails($runner, $activityId);
            if (! $details) {
                return response()->json(['success' => false, 'message' => 'Gagal mengambil aktivitas Strava.'], 422);
            }

            $activity = StravaActivity::create([
                'user_id' => $runner->id,
                'strava_activity_id' => $activityId,
                'name' => data_get($details, 'name'),
                'type' => data_get($details, 'type'),
                'start_date' => StravaActivity::parseStravaStartDate($details),
                'distance_m' => (int) round((float) data_get($details, 'distance', 0)),
                'moving_time_s' => (int) data_get($details, 'moving_time', 0),
                'elapsed_time_s' => (int) data_get($details, 'elapsed_time', 0),
                'average_speed' => data_get($details, 'average_speed'),
                'total_elevation_gain' => data_get($details, 'total_elevation_gain'),
                'raw' => ['details' => $details],
            ]);
        }

        $raw = is_array($activity->raw) ? $activity->raw : [];
        $streams = data_get($raw, 'streams');
        if (! is_array($streams) || empty($streams)) {
            $streams = $api->fetchActivityStreams($runner, $activityId, ['distance', 'altitude', 'time', 'heartrate', 'cadence', 'velocity_smooth', 'watts', 'temp']);
            if (! $streams) {
                return response()->json(['success' => false, 'message' => 'Gagal mengambil streams aktivitas Strava.'], 422);
            }
            $activity->update(['raw' => array_merge($raw, ['streams' => $streams])]);
        }

        $keys = ['distance', 'altitude', 'time', 'heartrate', 'cadence', 'velocity_smooth', 'watts', 'temp'];
        $out = [];
        foreach ($keys as $k) {
            $data = data_get($streams, $k.'.data');
            if (is_array($data)) {
                $out[$k] = $data;
            }
        }

        // Generate pace stream in min/km for charting (capped at max 12:00 /km for clean charts)
        if (isset($out['velocity_smooth']) && is_array($out['velocity_smooth'])) {
            $paceSeries = [];
            foreach ($out['velocity_smooth'] as $speed) {
                if (is_numeric($speed) && (float) $speed > 0.5) {
                    $minPerKm = 1000 / (float) $speed / 60;
                    $paceSeries[] = round(min(12.0, max(2.5, $minPerKm)), 2);
                } else {
                    $paceSeries[] = null;
                }
            }
            $out['pace_min_km'] = $paceSeries;
        }

        // Distance in KM
        if (isset($out['distance']) && is_array($out['distance'])) {
            $out['distance_km'] = array_map(fn($m) => round(((float)$m) / 1000, 2), $out['distance']);
        }

        return response()->json([
            'success' => true,
            'streams' => $out,
        ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Coach Strava Activity Streams Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json(['success' => false, 'message' => 'Gagal memuat stream aktivitas Strava: ' . $e->getMessage()], 500);
        }
    }

    /**
     * AI Analysis for Coach Athlete Strava Activity
     */
    public function stravaActivityAiAnalysis(Request $request, $enrollmentId, string $stravaActivityId)
    {
        $enrollment = ProgramEnrollment::with(['program', 'runner'])->findOrFail($enrollmentId);
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        if (! is_numeric($stravaActivityId) || (string) $stravaActivityId === '0') {
            return response()->json(['success' => false, 'message' => 'Invalid activity id.'], 422);
        }
        $activityId = (string) $stravaActivityId;
        $runner = $enrollment->runner;

        $activity = StravaActivity::query()
            ->where('user_id', $runner->id)
            ->where('strava_activity_id', $activityId)
            ->first();

        if (! $activity) {
            return response()->json(['success' => false, 'message' => 'Activity tidak ditemukan.'], 404);
        }

        try {
            $api = app(StravaApiService::class);
            $raw = is_array($activity->raw) ? $activity->raw : [];

            $details = data_get($raw, 'details');
            if (! is_array($details) || empty($details)) {
                $details = $api->fetchActivityDetails($runner, $activityId);
                if (! $details) {
                    return response()->json(['success' => false, 'message' => 'Gagal mengambil detail aktivitas Strava.'], 422);
                }
                $raw['details'] = $details;
            }

            $streams = data_get($raw, 'streams');
            if (! is_array($streams) || empty($streams)) {
                $streams = $api->fetchActivityStreams($runner, $activityId, ['distance', 'altitude', 'time', 'heartrate', 'cadence', 'velocity_smooth', 'watts']);
                if (is_array($streams) && ! empty($streams)) {
                    $raw['streams'] = $streams;
                } else {
                    $streams = [];
                }
            }

            $activity->update(['raw' => $raw]);

            $runnerCtrl = app(\App\Http\Controllers\Runner\StravaController::class);
            $profile = app(\App\Services\RunningProfileService::class)->getProfile($runner);
            $context = $runnerCtrl->buildRecentTrainingContext($runner->id, $activity, $profile);
            $metrics = $runnerCtrl->buildAiWorkoutPayload($activity, $details, $streams, $profile, $context, $api, $runner);
            $inputHash = md5(json_encode($metrics));

            $cachedHash = data_get($raw, 'ai_analysis.input_hash');
            $cachedResult = data_get($raw, 'ai_analysis.result');
            $force = $request->boolean('force');

            if (! $force && $cachedHash === $inputHash && is_array($cachedResult)) {
                // Return cached with formatted WA text
                $waText = $this->buildWhatsAppMessage($enrollment, $activity, $cachedResult);
                return response()->json([
                    'success' => true,
                    'analysis' => $cachedResult,
                    'wa_message' => $waText,
                    'cached' => true,
                ]);
            }

            $systemPrompt = "Anda adalah AI Senior Running Coach Ruang Lari yang sangat teliti, analitis, dan ahli dalam fisiologi olahraga lari.\n"
                ."PRINSIP UTAMA KLASIFIKASI & EVALUASI WORKOUT (WAJIB DIPATUHI SECARA MUTLAK):\n"
                ."1. ATURAN DISTRIBUSI ZONA DETAK JANTUNG (HEART RATE ZONES):\n"
                ."   - Easy Run / Recovery: WAJIB didominasi Zone 1 dan Zone 2 (aerobic base). Total Zone 1 + Zone 2 umumnya >= 65%.\n"
                ."   - ATURAN MUTLAK: DILARANG KERAS mengklasifikasikan lari sebagai 'easy_run' atau 'recovery' jika total durasi di Zone 4 (Threshold) dan Zone 5 (Anaerobic/VO2max) melebihi 30%!\n"
                ."   - Jika Zone 4 + Zone 5 tinggi (misal > 35%, apalagi > 50% - 90%):\n"
                ."     * Jika terdapat repetisi cepat-lambat (sawtooth), split KM tengah kencang diselingi split pelan, laps terstruktur, atau telemetri surge -> WAJIB KLASIFIKASIKAN SEBAGAI 'interval'.\n"
                ."     * Jika pace konstan merata dengan detak jantung tinggi konstan di Zone 4 -> klasifikasikan sebagai 'threshold' atau 'tempo'.\n"
                ."     * Jika Zone 5 sangat dominan (> 30%) -> sesi tersebut berintensitas anaerobik/VO2max sangat tinggi, BUKAN lari santai!\n"
                ."2. DETEKSI INTERVAL / REPETISI:\n"
                ."   - Periksa data 'splits_summary', 'splits_interval_analysis', 'laps_summary', 'detected_interval_structure', dan 'telemetry_surge_analysis'.\n"
                ."   - Jika split tengah lebih kencang dibanding split awal/akhir, atau ada pola selang-seling cepat-lambat, ini adalah sesi 'interval'.\n"
                ."   - Tuliskan struktur repetisi pada 'summary' secara spesifik (contoh: 'Jenis sesi: Interval (Repetisi pada split KM tengah dengan intensitas Zone 4/5).')\n"
                ."   - Evaluasi konsistensi pacing per repetisi dan kualitas recovery.\n"
                ."3. Lari dengan jarak total >= 14 km BERSTATUS 'long_run' atau 'long_run_quality'. DILARANG KERAS mengklasifikasikan lari jarak >= 14 km sebagai 'interval'!\n"
                ."4. Jawab hanya dalam Bahasa Indonesia yang ringkas, berbobot teknis pelatih lari, dan objektif. Return HARUS JSON valid.";

            $userPrompt = "Analisis workout berikut untuk pelatih (coach) dengan memperhatikan distribusi detak jantung (hr_zones_summary), split KM (splits_summary & splits_interval_analysis), laps, dan telemetri.\n"
                ."Summary WAJIB diawali dengan 'Jenis sesi: <type>.'\n"
                ."Format output JSON:\n"
                ."{\n"
                ."  \"workout_classification\": {\n"
                ."    \"type\": \"easy_run|long_run|long_run_quality|interval|tempo|threshold|recovery|mixed|unknown\",\n"
                ."    \"evidence\": [\"...\"]\n"
                ."  },\n"
                ."  \"interval_analysis\": {\n"
                ."    \"detected_structure\": \"misal: 10x 200m / 8x 400m / Interval split KM tengah / Tidak ada repetisi\",\n"
                ."    \"pacing_consistency\": \"konsisten|dropoff_di_akhir|progresif|tidak_teratur\",\n"
                ."    \"recovery_quality\": \"optimal|terlalu_singkat|terlalu_panjang|tidak_terekam\",\n"
                ."    \"notes\": \"...\"\n"
                ."  },\n"
                ."  \"summary\": \"...\",\n"
                ."  \"what_went_well\": [\"...\"],\n"
                ."  \"what_to_improve\": [\"...\"],\n"
                ."  \"risk_flags\": [\"...\"],\n"
                ."  \"pacing_evaluation\": {\n"
                ."    \"split_consistency\": \"stabil|progresif|melambat_di_akhir|fluktuatif\",\n"
                ."    \"cardiac_drift\": \"rendah|sedang|tinggi|tidak_ada_data_hr\",\n"
                ."    \"notes\": \"...\"\n"
                ."  },\n"
                ."  \"next_workout_suggestion\": {\n"
                ."    \"type\": \"easy_run|recovery|tempo|interval|long_run|rest|cross_training\",\n"
                ."    \"reason\": \"...\",\n"
                ."    \"duration\": \"...\",\n"
                ."    \"target\": \"...\"\n"
                ."  },\n"
                ."  \"recovery_advice\": [\"...\"],\n"
                ."  \"improve_next_time\": [\"...\"],\n"
                ."  \"coach_recommendation\": \"...\",\n"
                ."  \"confidence\": \"low|medium|high\"\n"
                ."}\n\n"
                ."Data workout lengkap (termasuk detak jantung zona, laps, dan split telemetri):\n".json_encode($metrics, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            $aiRaw = app(\App\Services\OpenAiService::class)->getAiResponse($userPrompt, $systemPrompt, 'gpt-6-luna');
            if (! $aiRaw) {
                return response()->json(['success' => false, 'message' => 'AI tidak mengembalikan respons.'], 502);
            }

            $jsonStr = trim(str_replace(["```json", "```"], '', $aiRaw));
            if (preg_match('/\{[\s\S]*\}/', $jsonStr, $matches)) {
                $jsonStr = $matches[0];
            }

            $decoded = json_decode($jsonStr, true);
            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                return response()->json(['success' => false, 'message' => 'AI mengembalikan format yang tidak valid.', 'raw' => $aiRaw], 500);
            }

            // Post-AI Safety Guardrail 1: Force distance >= 14km to be long_run or long_run_quality
            $distKm = (float) data_get($metrics, 'activity.distance_km', 0);
            if ($distKm >= 14 && in_array(data_get($decoded, 'workout_classification.type'), ['interval', 'easy', 'easy_run', 'mixed', 'unknown'], true)) {
                $hasVariation = data_get($metrics, 'activity.split_pace_stats.cv', 0) >= 0.15;
                $newType = $hasVariation ? 'long_run_quality' : 'long_run';
                $decoded['workout_classification']['type'] = $newType;
                $decoded['workout_classification']['evidence'] = array_merge(
                    ["Jarak total {$distKm} km diklasifikasikan secara definitif sebagai Long Run."],
                    $decoded['workout_classification']['evidence'] ?? []
                );
                if (isset($decoded['summary']) && preg_match('/Jenis sesi:\s*[^.]+\./i', $decoded['summary'])) {
                    $decoded['summary'] = preg_replace('/Jenis sesi:\s*[^.]+\./i', 'Jenis sesi: ' . ($hasVariation ? 'Long Run Quality' : 'Long Run') . '.', $decoded['summary']);
                }
            }

            // Post-AI Safety Guardrail 2: High intensity Zone 4 & 5 CANNOT be classified as easy_run or recovery!
            $highIntensityPct = (float) data_get($metrics, 'activity.hr_zones_summary.high_intensity_pct', 0);
            $aiClassification = data_get($decoded, 'workout_classification.type');
            if ($highIntensityPct >= 30 && in_array($aiClassification, ['easy_run', 'easy', 'recovery'], true)) {
                $isInterval = data_get($metrics, 'activity.splits_interval_analysis.is_interval_detected')
                    || !empty(data_get($metrics, 'activity.detected_interval_structure'))
                    || (data_get($metrics, 'activity.telemetry_surge_analysis.detected_surge_count', 0) >= 2)
                    || (data_get($metrics, 'activity.split_pace_stats.cv', 0) >= 0.08);

                $correctedType = $isInterval ? 'interval' : 'threshold';
                $decoded['workout_classification']['type'] = $correctedType;
                $decoded['workout_classification']['evidence'] = array_merge(
                    ["Koreksi fisiologis: {$highIntensityPct}% durasi latihan dihabiskan di Zone 4 (Threshold) & Zone 5 (Anaerobic). Tidak memenuhi kriteria easy run."],
                    $decoded['workout_classification']['evidence'] ?? []
                );
                if (isset($decoded['summary'])) {
                    if (preg_match('/Jenis sesi:\s*[^.]+\./i', $decoded['summary'])) {
                        $decoded['summary'] = preg_replace(
                            '/Jenis sesi:\s*[^.]+\./i',
                            'Jenis sesi: ' . ucfirst($correctedType) . ' (' . ($isInterval ? 'Interval Training' : 'High Intensity Threshold') . ').',
                            $decoded['summary']
                        );
                    }
                    $decoded['summary'] = str_ireplace(
                        ['lari santai untuk pemulihan', 'lari santai', 'fokus pada pemulihan'],
                        ['latihan intensitas tinggi dengan beban kardiovaskular tinggi', 'sesi latihan berkualitas tinggi', 'fokus pada peningkatan kapasitas ambang laktat/VO2max'],
                        $decoded['summary']
                    );
                }
            }

            $decoded['hr_zones_summary'] = data_get($metrics, 'activity.hr_zones_summary');
            $decoded['splits_interval_analysis'] = data_get($metrics, 'activity.splits_interval_analysis');

            $raw['ai_analysis'] = [
                'model' => 'gpt-6-luna',
                'created_at' => now()->toIso8601String(),
                'input_hash' => $inputHash,
                'result' => $decoded,
            ];
            $activity->update(['raw' => $raw]);

            $waText = $this->buildWhatsAppMessage($enrollment, $activity, $decoded);

            return response()->json([
                'success' => true,
                'analysis' => $decoded,
                'wa_message' => $waText,
                'cached' => false,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Coach Strava AI Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json(['success' => false, 'message' => 'Gagal menganalisis workout: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Helper to build a clean, professional WhatsApp review message
     */
    private function buildWhatsAppMessage(ProgramEnrollment $enrollment, StravaActivity $activity, array $analysis): string
    {
        $runnerName = $enrollment->runner->name ?? 'Runner';
        $coachName = auth()->user()->name ?? 'Coach';
        $actName = $activity->name ?? 'Sesi Lari';
        $dateStr = $activity->start_date ? Carbon::parse($activity->start_date)->format('d M Y') : date('d M Y');
        $distKm = $activity->distance_m ? number_format($activity->distance_m / 1000, 2) : '-';
        $durStr = $activity->moving_time_s ? gmdate('H:i:s', (int) $activity->moving_time_s) : '-';
        $paceStr = app(StravaApiService::class)->formatPaceFromSpeed($activity->average_speed) ?? '-';

        $summary = data_get($analysis, 'summary', '');
        $classification = data_get($analysis, 'workout_classification.type', 'Lari');
        $intervalAnalysis = data_get($analysis, 'interval_analysis');
        $wentWell = (array) data_get($analysis, 'what_went_well', []);
        $toImprove = (array) data_get($analysis, 'what_to_improve', []);
        $nextSuggestion = data_get($analysis, 'next_workout_suggestion.type', '');
        $nextReason = data_get($analysis, 'next_workout_suggestion.reason', '');
        $coachRec = data_get($analysis, 'coach_recommendation', '');

        $msg = "*EVALUASI SESI LATIHAN — {$coachName}*\n";
        $msg .= "Halo {$runnerName},\nBerikut hasil review dan analisis sesi latihan Anda:\n\n";
        $msg .= "Aktivitas: {$actName}\n";
        $msg .= "Tanggal: {$dateStr}\n";
        $msg .= "Jarak: {$distKm} km | Waktu: {$durStr} | Pace Rata-rata: {$paceStr} /km\n";
        if ($activity->average_heartrate) {
            $msg .= "Heart Rate Rata-rata: " . round($activity->average_heartrate) . " bpm\n";
        }
        $msg .= "\n--- RINGKASAN ANALISIS ---\n";
        $msg .= "{$summary}\n\n";

        $splitsAnalysis = data_get($analysis, 'splits_interval_analysis');
        if (is_array($intervalAnalysis) && !empty($intervalAnalysis['detected_structure']) && !str_contains(strtolower($intervalAnalysis['detected_structure']), 'tidak ada')) {
            $msg .= "*Analisis Repetisi & Interval:*\n";
            $msg .= "- Struktur: {$intervalAnalysis['detected_structure']}\n";
            if (!empty($intervalAnalysis['pacing_consistency'])) {
                $msg .= "- Konsistensi Pace: " . ucfirst(str_replace('_', ' ', $intervalAnalysis['pacing_consistency'])) . "\n";
            }
            if (!empty($intervalAnalysis['recovery_quality'])) {
                $msg .= "- Pemulihan / Rest: " . ucfirst(str_replace('_', ' ', $intervalAnalysis['recovery_quality'])) . "\n";
            }
            if (!empty($intervalAnalysis['notes'])) {
                $msg .= "- Catatan: {$intervalAnalysis['notes']}\n";
            }
            $msg .= "\n";
        } elseif (is_array($splitsAnalysis) && !empty($splitsAnalysis['is_interval_detected'])) {
            $fastList = implode(', ', $splitsAnalysis['fast_splits'] ?? []);
            $msg .= "*Analisis Repetisi & Interval (Split KM):*\n";
            if ($fastList) {
                $msg .= "- Repetisi Kencang: Split KM {$fastList}\n";
            }
            if (!empty($splitsAnalysis['spread_seconds'])) {
                $msg .= "- Rentang Selisih Pace: {$splitsAnalysis['spread_seconds']} detik/km\n";
            }
            if (!empty($splitsAnalysis['evidence'])) {
                $msg .= "- Observasi: " . implode(' ', $splitsAnalysis['evidence']) . "\n";
            }
            $msg .= "\n";
        }

        if (! empty($wentWell)) {
            $msg .= "*Poin Positif:*\n";
            foreach ($wentWell as $w) {
                $msg .= "- {$w}\n";
            }
            $msg .= "\n";
        }

        if (! empty($toImprove)) {
            $msg .= "*Evaluasi & Catatan:*\n";
            foreach ($toImprove as $ti) {
                $msg .= "- {$ti}\n";
            }
            $msg .= "\n";
        }

        if ($nextSuggestion) {
            $msg .= "*Rekomendasi Sesi Berikutnya:*\n";
            $msg .= "- Tipe: " . strtoupper(str_replace('_', ' ', $nextSuggestion)) . "\n";
            if ($nextReason) {
                $msg .= "- Fokus: {$nextReason}\n";
            }
            $msg .= "\n";
        }

        if ($coachRec) {
            $msg .= "*Saran Pemulihan & Pelatih:*\n";
            $msg .= "{$coachRec}\n\n";
        }

        $msg .= "Tetap konsisten dan jaga pemulihan dengan baik!";

        return $msg;
    }

    /**
     * Delete/Unassign program from athlete (destroy enrollment)
     */
    public function destroy($enrollmentId)
    {
        $enrollment = ProgramEnrollment::with(['program', 'runner'])->findOrFail($enrollmentId);
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $runnerName = $enrollment->runner->name ?? 'Atlet';
        $programTitle = $enrollment->program->title ?? 'Program';

        // Delete associated records & enrollment
        \App\Models\ProgramSessionTracking::where('enrollment_id', $enrollment->id)->delete();
        \App\Models\ProgramWeeklyReport::where('enrollment_id', $enrollment->id)->delete();
        \App\Models\RunnerInjuryLog::where('enrollment_id', $enrollment->id)->delete();
        $enrollment->delete();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Program {$programTitle} untuk {$runnerName} berhasil dihapus/dibatalkan.",
                'redirect' => route('coach.athletes.index')
            ]);
        }

        return redirect()->route('coach.athletes.index')->with('success', "Program {$programTitle} untuk {$runnerName} berhasil dihapus/dibatalkan.");
    }

    /**
     * Reset athlete's program progress and calendar schedule
     */
    public function resetProgram(Request $request, $enrollmentId)
    {
        $enrollment = ProgramEnrollment::with(['program', 'runner'])->findOrFail($enrollmentId);
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'delete_custom_workouts' => 'nullable|boolean',
        ]);

        // Clear all tracking logs for this enrollment
        \App\Models\ProgramSessionTracking::where('enrollment_id', $enrollment->id)->delete();

        // Optionally clear custom workouts if requested
        if ($request->boolean('delete_custom_workouts')) {
            \App\Models\CustomWorkout::where('runner_id', $enrollment->runner_id)->delete();
        }

        // Reset start date & duration
        $startDate = !empty($validated['start_date']) ? Carbon::parse($validated['start_date']) : ($enrollment->start_date ?: now()->startOfDay());
        $durationDays = 84;
        $programJson = $enrollment->program->program_json ?? [];
        $sessions = $programJson['sessions'] ?? [];
        if (! empty($sessions)) {
            $maxDay = collect($sessions)->max('day') ?: 84;
            $durationDays = (int) $maxDay;
        }
        $endDate = $startDate->copy()->addDays($durationDays - 1);

        $enrollment->update([
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => 'active',
            'reschedule_history' => [
                'reset_at' => now()->toIso8601String(),
                'deleted_session_days' => [],
            ],
        ]);

        // Notify runner
        \App\Models\Notification::create([
            'user_id' => $enrollment->runner_id,
            'type' => 'program_reset',
            'title' => 'Program Direset',
            'message' => 'Coach ' . auth()->user()->name . ' telah mereset jadwal program latihan Anda ke awal.',
            'reference_type' => 'program_enrollment',
            'reference_id' => $enrollment->id,
            'is_read' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Program latihan atlet berhasil direset ke awal.',
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
        ]);
    }

    /**
     * Delete a single program session day from calendar
     */
    public function destroySession(Request $request, $enrollmentId, $sessionDay)
    {
        $enrollment = ProgramEnrollment::with(['program', 'runner'])->findOrFail($enrollmentId);
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $day = (int) $sessionDay;
        if ($day <= 0) {
            return response()->json(['success' => false, 'message' => 'Hari sesi tidak valid.'], 422);
        }

        $history = is_array($enrollment->reschedule_history) ? $enrollment->reschedule_history : [];
        $deletedDays = $history['deleted_session_days'] ?? [];
        if (! in_array($day, $deletedDays, true)) {
            $deletedDays[] = $day;
            $history['deleted_session_days'] = array_values($deletedDays);
            $enrollment->update(['reschedule_history' => $history]);
        }

        \App\Models\ProgramSessionTracking::where('enrollment_id', $enrollment->id)
            ->where('session_day', $day)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => "Sesi latihan hari ke-{$day} berhasil dihapus dari kalender.",
        ]);
    }

    /**
     * Submit coach feedback and rating
     */
    public function storeFeedback(Request $request, $enrollmentId)
    {
        $validated = $request->validate([
            'session_day' => 'required|integer|min:1',
            'confirm_completion' => 'sometimes|boolean',
            'coach_feedback' => 'nullable|string',
            'coach_rating' => 'required|integer|min:1|max:5',
        ]);

        $enrollment = ProgramEnrollment::findOrFail($enrollmentId);

        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $day = (int) $validated['session_day'];
        $session = collect($enrollment->program->program_json['sessions'] ?? [])->firstWhere('day', $day);
        if (!$session || !ProgramSessionReview::isTraining($session, $enrollment->reschedule_history['deleted_session_days'] ?? [])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['session_day' => 'Pilih sesi latihan yang aktif.']);
        }

        $confirmed = $request->boolean('confirm_completion');
        $feedback = [
            'coach_feedback' => $validated['coach_feedback'] ?? null,
            'coach_rating' => $validated['coach_rating'],
        ];
        $key = ['enrollment_id' => $enrollment->id, 'session_day' => $day];
        if ($confirmed) {
            $saved = ProgramSessionTracking::where($key)->whereIn('status', ['pending', 'started'])
                ->whereNotNull('strava_link')->where('strava_link', '!=', '')
                ->update($feedback + ['status' => 'completed', 'completed_at' => now()]);
            if (!$saved) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'confirm_completion' => 'Status sesi berubah atau aktivitas Strava belum tertaut. Muat ulang kalender.',
                ]);
            }
        } else {
            ProgramSessionTracking::updateOrCreate($key, $feedback);
        }

        return response()->json(['success' => true, 'confirmed' => $confirmed]);
    }

    public function storeRace(Request $request, $enrollmentId)
    {
        $enrollment = ProgramEnrollment::findOrFail($enrollmentId);
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'race_name' => 'required|string|max:255',
            'workout_date' => 'required|date',
            'distance' => 'nullable|numeric|min:0.1|max:500',
            'dist_label' => 'nullable|string|max:20',
            'goal_time' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:1000',
        ]);

        $distLabel = strtoupper(trim((string) ($validated['dist_label'] ?? '')));
        $distance = $validated['distance'] ?? match ($distLabel) {
            '5K' => 5.0,
            '10K' => 10.0,
            '21K', 'HM' => 21.1,
            '42K', 'FM' => 42.2,
            default => null,
        };

        $payload = [
            'type' => 'race',
            'difficulty' => 'hard',
            'distance' => $distance,
            'description' => $validated['notes'] ?? null,
            'status' => 'pending',
            'workout_structure' => [
                'race_name' => $validated['race_name'],
                'goal_time' => $validated['goal_time'] ?? null,
                'dist_label' => $distLabel ?: null,
            ],
        ];

        $existing = \App\Models\CustomWorkout::where('runner_id', $enrollment->runner_id)
            ->whereDate('workout_date', $validated['workout_date'])
            ->first();

        if ($existing) {
            $existing->update($payload);
            $workout = $existing;
        } else {
            $workout = \App\Models\CustomWorkout::create($payload + [
                'runner_id' => $enrollment->runner_id,
                'workout_date' => $validated['workout_date'],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => $existing ? 'Event lomba diperbarui pada tanggal tersebut.' : 'Event lomba berhasil ditambahkan.',
            'workout' => $workout,
        ]);
    }

    public function storeWorkout(Request $request, $enrollmentId)
    {
        $enrollment = ProgramEnrollment::findOrFail($enrollmentId);
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'workout_date' => 'required|date',
            'type' => 'required|string',
            'difficulty' => 'required|string',
            'distance' => 'nullable|numeric',
            'duration' => 'nullable|string',
            'description' => 'nullable|string',
            'notes' => 'nullable|string',
            'workout_structure' => 'nullable|array',
        ]);

        // Upsert per tanggal untuk runner ini (override)
        $existing = \App\Models\CustomWorkout::where('runner_id', $enrollment->runner_id)
            ->whereDate('workout_date', $validated['workout_date'])
            ->first();

        if ($existing) {
            $existing->update([
                'type' => $validated['type'],
                'difficulty' => $validated['difficulty'],
                'distance' => $validated['distance'] ?? null,
                'duration' => $validated['duration'] ?? null,
                'description' => $validated['description'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'workout_structure' => $validated['workout_structure'] ?? null,
                'status' => $existing->status ?? 'pending',
            ]);

            // Notify Runner (updated)
            \App\Models\Notification::create([
                'user_id' => $enrollment->runner_id,
                'type' => 'workout_updated',
                'title' => 'Workout Updated',
                'message' => 'Coach '.auth()->user()->name.' updated your workout for '.\Carbon\Carbon::parse($validated['workout_date'])->format('d M Y'),
                'reference_type' => 'custom_workout',
                'reference_id' => $existing->id,
                'is_read' => false,
            ]);
        } else {
            $workout = \App\Models\CustomWorkout::create([
                'runner_id' => $enrollment->runner_id,
                'workout_date' => $validated['workout_date'],
                'type' => $validated['type'],
                'difficulty' => $validated['difficulty'],
                'distance' => $validated['distance'] ?? null,
                'duration' => $validated['duration'] ?? null,
                'description' => $validated['description'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'workout_structure' => $validated['workout_structure'] ?? null,
                'status' => 'pending',
            ]);

            // Notify Runner (assigned)
            \App\Models\Notification::create([
                'user_id' => $enrollment->runner_id,
                'type' => 'workout_assigned',
                'title' => 'New Workout Assigned',
                'message' => 'Coach '.auth()->user()->name.' assigned a new workout for '.\Carbon\Carbon::parse($validated['workout_date'])->format('d M Y'),
                'reference_type' => 'custom_workout',
                'reference_id' => $workout->id,
                'is_read' => false,
            ]);
        }

        return response()->json(['success' => true]);
    }

    public function updateWorkout(Request $request, $enrollmentId, $customWorkoutId)
    {
        $enrollment = ProgramEnrollment::findOrFail($enrollmentId);
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $workout = \App\Models\CustomWorkout::findOrFail($customWorkoutId);

        // Verify workout belongs to this runner
        if ((int) $workout->runner_id !== (int) $enrollment->runner_id) {
            abort(403, 'Workout does not belong to this athlete');
        }

        $validated = $request->validate([
            'workout_date' => 'required|date',
            'type' => 'required|string',
            'difficulty' => 'required|string',
            'distance' => 'nullable|numeric',
            'duration' => 'nullable|string',
            'description' => 'nullable|string',
            'notes' => 'nullable|string',
            'workout_structure' => 'nullable|array',
        ]);

        $workout->update([
            'workout_date' => $validated['workout_date'],
            'type' => $validated['type'],
            'difficulty' => $validated['difficulty'],
            'distance' => $validated['distance'] ?? null,
            'duration' => $validated['duration'] ?? null,
            'description' => $validated['description'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'workout_structure' => $validated['workout_structure'] ?? null,
        ]);

        // Notify Runner
        \App\Models\Notification::create([
            'user_id' => $enrollment->runner_id,
            'type' => 'workout_updated',
            'title' => 'Workout Updated',
            'message' => 'Coach '.auth()->user()->name.' updated your workout for '.\Carbon\Carbon::parse($validated['workout_date'])->format('d M Y'),
            'reference_type' => 'custom_workout',
            'reference_id' => $workout->id,
            'is_read' => false,
        ]);

        return response()->json(['success' => true]);
    }

    public function destroyWorkout($enrollmentId, $customWorkoutId)
    {
        $enrollment = ProgramEnrollment::findOrFail($enrollmentId);
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $workout = \App\Models\CustomWorkout::findOrFail($customWorkoutId);

        // Verify workout belongs to this runner
        if ((int) $workout->runner_id !== (int) $enrollment->runner_id) {
            abort(403, 'Workout does not belong to this athlete');
        }

        $workout->delete();

        return response()->json(['success' => true]);
    }

    public function updateWeeklyTarget(Request $request, $enrollmentId)
    {
        $enrollment = ProgramEnrollment::findOrFail($enrollmentId);
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'weekly_km_target' => 'nullable|numeric|min:0|max:999.99',
        ]);

        $runner = $enrollment->runner;
        $runner->update($validated);

        // Notify Runner
        \App\Models\Notification::create([
            'user_id' => $runner->id,
            'type' => 'target_updated',
            'title' => 'Weekly Target Updated',
            'message' => 'Coach '.auth()->user()->name.' updated your weekly target to '.($validated['weekly_km_target'] ?? 0).' km',
            'reference_type' => 'user',
            'reference_id' => $runner->id,
            'is_read' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Weekly target updated',
            'weekly_km_target' => $runner->weekly_km_target,
        ]);
    }

    public function nudgeStrava(Request $request, $enrollmentId)
    {
        $enrollment = ProgramEnrollment::findOrFail($enrollmentId);
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        // Send In-App Notification
        \App\Models\Notification::create([
            'user_id' => $enrollment->runner_id,
            'type' => 'nudge_strava',
            'title' => 'Hubungkan Strava Anda',
            'message' => 'Coach ' . auth()->user()->name . ' meminta Anda menghubungkan akun Strava Anda agar data lari dapat dipantau otomatis.',
            'reference_type' => 'program_enrollment',
            'reference_id' => $enrollment->id,
            'is_read' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi in-app berhasil dikirim ke atlet untuk menyambungkan Strava!'
        ]);
    }

    public function syncStrava(Request $request, $enrollmentId)
    {
        $enrollment = ProgramEnrollment::findOrFail($enrollmentId);
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $runner = $enrollment->runner;
        if (! $runner->strava_access_token || ! $runner->strava_refresh_token) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Strava atlet belum tersambung.',
            ], 422);
        }

        $config = \App\Models\Admin\StravaConfig::first();
        $clientId = $config->client_id ?? env('STRAVA_CLIENT_ID');
        $clientSecret = $config->client_secret ?? env('STRAVA_CLIENT_SECRET');
        if (! $clientId || ! $clientSecret) {
            return response()->json([
                'success' => false,
                'message' => 'Strava belum dikonfigurasi oleh admin.',
            ], 500);
        }

        try {
            $accessToken = $runner->strava_access_token;

            // Check if dummy token
            if (str_contains($accessToken, 'dummy') || str_contains($runner->strava_refresh_token, 'dummy')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Koneksi Strava atlet tidak valid (token dummy). Silakan minta atlet untuk menghubungkan akun Strava riil dari dashboard mereka.',
                ], 400);
            }

            $needsRefresh = false;
            if ($runner->strava_expires_at) {
                try {
                    $needsRefresh = Carbon::parse($runner->strava_expires_at)->lte(now()->addMinute());
                } catch (\Throwable $e) {
                    $needsRefresh = true;
                }
            } else {
                $needsRefresh = true;
            }

            if ($needsRefresh) {
                $refresh = \Illuminate\Support\Facades\Http::withoutVerifying()->post('https://www.strava.com/oauth/token', [
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'grant_type' => 'refresh_token',
                    'refresh_token' => $runner->strava_refresh_token,
                ]);

                if ($refresh->successful()) {
                    $tokenData = $refresh->json();
                    $accessToken = data_get($tokenData, 'access_token');

                    $runner->update([
                        'strava_access_token' => $accessToken,
                        'strava_refresh_token' => data_get($tokenData, 'refresh_token', $runner->strava_refresh_token),
                        'strava_expires_at' => now()->addSeconds((int) data_get($tokenData, 'expires_in', 0)),
                    ]);
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'Koneksi Strava atlet kedaluwarsa dan gagal diperbarui. Minta atlet menghubungkan ulang akun Strava mereka.',
                    ], 401);
                }
            }

            $after = StravaActivity::where('user_id', $runner->id)->max('start_date');
            $afterEpoch = $after ? Carbon::parse($after)->subHours(6)->timestamp : now()->subDays(45)->timestamp;

            $all = [];
            $apiFailed = false;
            $apiErrorStatus = null;

            for ($page = 1; $page <= 5; $page++) {
                $res = \Illuminate\Support\Facades\Http::withoutVerifying()
                    ->withToken($accessToken)
                    ->get('https://www.strava.com/api/v3/athlete/activities', [
                        'after' => $afterEpoch,
                        'per_page' => 50,
                        'page' => $page,
                    ]);

                if (! $res->successful()) {
                    $apiFailed = true;
                    $apiErrorStatus = $res->status();
                    break;
                }

                $items = $res->json();
                if (! is_array($items) || empty($items)) {
                    break;
                }

                $all = array_merge($all, $items);
                if (count($items) < 50) {
                    break;
                }
            }

            // If the initial API call returned 401, try to refresh token (even if we didn't think it was expired)
            if ($apiFailed && $apiErrorStatus === 401) {
                $refresh = \Illuminate\Support\Facades\Http::withoutVerifying()->post('https://www.strava.com/oauth/token', [
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'grant_type' => 'refresh_token',
                    'refresh_token' => $runner->strava_refresh_token,
                ]);

                if ($refresh->successful()) {
                    $tokenData = $refresh->json();
                    $accessToken = data_get($tokenData, 'access_token');

                    $runner->update([
                        'strava_access_token' => $accessToken,
                        'strava_refresh_token' => data_get($tokenData, 'refresh_token', $runner->strava_refresh_token),
                        'strava_expires_at' => now()->addSeconds((int) data_get($tokenData, 'expires_in', 0)),
                    ]);

                    // Retry API call
                    $all = [];
                    $apiFailed = false;
                    for ($page = 1; $page <= 5; $page++) {
                        $res = \Illuminate\Support\Facades\Http::withoutVerifying()
                            ->withToken($accessToken)
                            ->get('https://www.strava.com/api/v3/athlete/activities', [
                                'after' => $afterEpoch,
                                'per_page' => 50,
                                'page' => $page,
                            ]);

                        if (! $res->successful()) {
                            $apiFailed = true;
                            break;
                        }

                        $items = $res->json();
                        if (! is_array($items) || empty($items)) {
                            break;
                        }

                        $all = array_merge($all, $items);
                        if (count($items) < 50) {
                            break;
                        }
                    }
                }
            }

            if ($apiFailed) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengambil aktivitas Strava. Silakan minta atlet untuk menghubungkan kembali akun Strava mereka.',
                ], 502);
            }

            $uniqueById = [];
            foreach ($all as $row) {
                $id = data_get($row, 'id');
                if (is_numeric($id) && (string) $id !== '0') {
                    $uniqueById[(string) $id] = $row;
                }
            }
            $all = array_values($uniqueById);

            $imported = 0;
            $linked = 0;
            $rangeStart = null;
            $rangeEnd = null;
            $warnings = [];

            \Illuminate\Support\Facades\DB::transaction(function () use ($runner, $all, &$imported, &$linked, &$rangeStart, &$rangeEnd, &$warnings) {
                foreach ($all as $a) {
                    $activityId = data_get($a, 'id');
                    if (! is_numeric($activityId) || (string) $activityId === '0') {
                        continue;
                    }
                    $activityId = (string) $activityId;

                    $start = StravaActivity::parseStravaStartDate($a);
                    if (! $start) {
                        $warnings[] = 'Aktivitas '.$activityId.' punya start_date tidak valid, dilewati.';
                        continue;
                    }
                    $rangeStart = $rangeStart ? min($rangeStart, $start) : $start;
                    $rangeEnd = $rangeEnd ? max($rangeEnd, $start) : $start;

                    $payload = [
                        'user_id' => $runner->id,
                        'strava_activity_id' => $activityId,
                        'name' => data_get($a, 'name'),
                        'type' => data_get($a, 'type'),
                        'start_date' => $start,
                        'distance_m' => (int) round((float) data_get($a, 'distance', 0)),
                        'moving_time_s' => (int) data_get($a, 'moving_time', 0),
                        'elapsed_time_s' => (int) data_get($a, 'elapsed_time', 0),
                        'average_speed' => data_get($a, 'average_speed'),
                        'total_elevation_gain' => data_get($a, 'total_elevation_gain'),
                        'raw' => $a,
                    ];

                    try {
                        $row = StravaActivity::query()->where('strava_activity_id', $activityId)->first();
                        if ($row) {
                            $row->update($payload);
                        } else {
                            StravaActivity::create($payload);
                            $imported++;
                        }
                    } catch (\Illuminate\Database\QueryException $e) {
                        $isDuplicate = (int) ($e->errorInfo[1] ?? 0) === 1062 
                            || $e->getCode() === '23000' 
                            || str_contains($e->getMessage(), 'Duplicate entry')
                            || str_contains($e->getMessage(), '1062');
                        if (! $isDuplicate) {
                            throw $e;
                        }
                        $row = StravaActivity::query()->where('strava_activity_id', $activityId)->first();
                        if ($row) {
                            $row->update($payload);
                        }
                    }
                }

                if (! $rangeStart || ! $rangeEnd) {
                    return;
                }

                $rangeStartDate = Carbon::parse($rangeStart)->startOfDay();
                $rangeEndDate = Carbon::parse($rangeEnd)->endOfDay();

                $linked += app(\App\Services\ProgramSessionReview::class)->linkRuns(
                    $runner->id, $rangeStartDate, $rangeEndDate
                );
            });

            return response()->json([
                'success' => true,
                'message' => 'Aktivitas Strava berhasil disinkronkan!',
                'imported' => $imported,
                'linked_sessions' => $linked,
                'warnings' => $warnings,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function generateWeeklyReport(Request $request, $enrollmentId)
    {
        $enrollment = ProgramEnrollment::with(['program', 'runner'])->findOrFail($enrollmentId);
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $runner = $enrollment->runner;
        $hasStrava = !empty($runner->strava_access_token);

        $week = (int) $request->validate(['week_number' => 'required|integer|min:1'])['week_number'];
        [$startOfWeek, $endOfWeek] = ProgramSessionReview::reportPeriod($enrollment, $week);

        // 1. Scheduled program workouts
        $program = $enrollment->program;
        $startDate = $enrollment->start_date;
        $sessions = $program->program_json['sessions'] ?? [];
        $trackings = ProgramSessionTracking::where('enrollment_id', $enrollment->id)->get()->keyBy('session_day');

        $completedWorkoutsText = [];
        $linkedStravaUrls = [];
        $plannedSessions = 0;
        $completedSessions = 0;
        $missedSessions = 0;
        $awaitingConfirm = 0;
        $plannedKm = 0.0;
        $rpes = [];
        $fatigueCount = 0;

        foreach ($sessions as $session) {
            $day = (int) ($session['day'] ?? 0);
            if (!ProgramSessionReview::isTraining($session, $enrollment->reschedule_history['deleted_session_days'] ?? [])) continue;

            $sessionDate = $startDate->copy()->addDays($day - 1);
            $tracking = $trackings->get($day);
            if ($tracking && $tracking->rescheduled_date) {
                $sessionDate = Carbon::parse($tracking->rescheduled_date);
            }

            if ($sessionDate->between($startOfWeek, $endOfWeek)) {
                $plannedSessions++;
                $plannedDist = (float) ($session['distance'] ?? 0);
                $plannedKm += $plannedDist;
                $type = $session['type'] ?? 'Run';
                $status = $tracking ? ($tracking->status ?: 'pending') : 'pending';
                if (!empty($tracking?->strava_link)) {
                    $linkedStravaUrls[$tracking->strava_link] = true;
                }

                $detailStr = "- ".$sessionDate->toDateString()." Rencana: " . ucwords(str_replace('_', ' ', $type));
                if ($plannedDist > 0) $detailStr .= " ({$plannedDist} km)";

                if ($status === 'completed') {
                    $completedSessions++;
                    $rpe = $tracking->rpe ?? '-';
                    $feeling = $tracking->feeling ?? '-';
                    $notes = $tracking->notes ?? 'Tidak ada catatan';
                    $detailStr .= " | Status: SELESAI, RPE: {$rpe}, Feeling: {$feeling}, Catatan: '{$notes}'";
                    if ($tracking->rpe !== null) {
                        $rpes[] = (int) $tracking->rpe;
                        if ((int) $tracking->rpe >= 9 || ($tracking->feeling === 'weak' && (int) $tracking->rpe >= 8) || $tracking->feeling === 'terrible') {
                            $fatigueCount++;
                        }
                    } elseif ($tracking->feeling === 'terrible') {
                        $fatigueCount++;
                    }
                    $completedWorkoutsText[] = $detailStr;
                } elseif (in_array($status, ['missed', 'skipped'], true)) {
                    $missedSessions++;
                    $completedWorkoutsText[] = $detailStr . " | Status: LEWAT (" . strtoupper($status) . ")";
                } elseif (!empty($tracking?->strava_link)) {
                    $awaitingConfirm++;
                    $completedWorkoutsText[] = $detailStr . " | Status: MENUNGGU KONFIRMASI STRAVA";
                } else {
                    $completedWorkoutsText[] = $detailStr . " | Status: PENDING / BELUM SELESAI";
                }
            }
        }

        // 2. Custom Workouts
        $customWorkouts = \App\Models\CustomWorkout::where('runner_id', $runner->id)
            ->whereBetween('workout_date', [$startOfWeek, $endOfWeek])
            ->get();

        foreach ($customWorkouts as $cw) {
            $type = $cw->type;
            $dist = $cw->distance ?? 0;
            $status = $cw->status ?? 'pending';
            $detailStr = "- ".Carbon::parse($cw->workout_date)->toDateString()." Kustom: " . ucwords(str_replace('_', ' ', $type)) . " ({$dist} km)";
            if ($status === 'completed') {
                $detailStr .= " | Status: SELESAI";
            } else {
                $detailStr .= " | Status: " . strtoupper($status);
            }
            $completedWorkoutsText[] = $detailStr;
        }

        // 3. Strava activities (deduplicated against linked program sessions)
        $stravaDetailsText = [];
        $stravaTotalKm = 0.0;
        $stravaRunCount = 0;
        $unlinkedStravaKm = 0.0;
        if ($hasStrava) {
            $stravaActivities = StravaActivity::where('user_id', $runner->id)
                ->whereBetween('start_date', [$startOfWeek->copy()->subDay(), $endOfWeek->copy()->addDay()])
                ->get()->filter(fn ($act) => $act->local_start_date?->betweenIncluded($startOfWeek, $endOfWeek)
                    && in_array(strtolower($act->type ?? ''), ['run', 'virtualrun', 'trailrun', 'treadmill'], true));

            foreach ($stravaActivities as $act) {
                $distKm = $act->distance_m ? round($act->distance_m / 1000, 2) : 0;
                $stravaTotalKm += $distKm;
                $stravaRunCount++;
                $isLinked = isset($linkedStravaUrls[$act->strava_url]);
                if (! $isLinked) {
                    $unlinkedStravaKm += $distKm;
                }
                $durationMin = $act->moving_time_s ? round($act->moving_time_s / 60, 1) : 0;
                $pace = ($distKm > 0 && $act->moving_time_s > 0) ? ($act->moving_time_s / $distKm) : null;
                $paceStr = $pace ? gmdate('i:s', (int) $pace) : '-';
                $tag = $isLinked ? 'Tertaut ke sesi program' : 'Belum tertaut';

                $stravaDetailsText[] = "- ".$act->local_start_date->toDateString()." Strava Run: {$act->name} | {$distKm} km dalam {$durationMin} menit (Avg Pace: {$paceStr}/km) [{$tag}]";
            }
        }

        $avgRpe = count($rpes) > 0 ? round(array_sum($rpes) / count($rpes), 1) : null;
        $compliancePct = $plannedSessions > 0 ? (int) round(($completedSessions / $plannedSessions) * 100) : null;
        $summary = [
            'week_number' => $week,
            'period_start' => $startOfWeek->toDateString(),
            'period_end' => $endOfWeek->toDateString(),
            'planned_sessions' => $plannedSessions,
            'completed_sessions' => $completedSessions,
            'missed_sessions' => $missedSessions,
            'awaiting_confirmation' => $awaitingConfirm,
            'compliance_pct' => $compliancePct,
            'planned_km' => round($plannedKm, 1),
            'strava_km' => $hasStrava ? round($stravaTotalKm, 1) : null,
            'strava_runs' => $hasStrava ? $stravaRunCount : null,
            'unlinked_strava_km' => $hasStrava ? round($unlinkedStravaKm, 1) : null,
            'avg_rpe' => $avgRpe,
            'fatigue_flags' => $fatigueCount,
        ];

        $fallbackLines = [
            "Ringkasan Pekan {$week} ({$startOfWeek->toDateString()} s/d {$endOfWeek->toDateString()})",
            "- Sesi program selesai: {$completedSessions}/{$plannedSessions}" . ($compliancePct !== null ? " ({$compliancePct}%)" : ''),
            "- Sesi terlewat: {$missedSessions}" . ($awaitingConfirm > 0 ? " | Menunggu konfirmasi Strava: {$awaitingConfirm}" : ''),
            "- Jarak rencana: " . round($plannedKm, 1) . ' km',
            $hasStrava ? "- Jarak aktual Strava (tanpa duplikasi): " . round($stravaTotalKm, 1) . " km ({$stravaRunCount} lari)" : '- Jarak aktual Strava: Strava belum terhubung',
            $avgRpe !== null ? "- Rata-rata RPE tercatat: {$avgRpe}" . ($fatigueCount > 0 ? " | Sinyal kelelahan tinggi: {$fatigueCount} sesi" : '') : '- Rata-rata RPE: belum ada catatan RPE',
            '',
            'Rekomendasi Pekan Berikutnya:',
            $fatigueCount > 0
                ? '- Utamakan pemulihan: turunkan volume atau ganti satu sesi kualitas dengan lari ringan.'
                : ($missedSessions >= 2
                    ? '- Evaluasi kendala jadwal dan jangan menumpuk sesi yang terlewat di pekan berikutnya.'
                    : '- Pertahankan konsistensi latihan dan perbarui catatan RPE/feeling setelah sesi kunci.'),
        ];
        $fallbackDraft = implode("\n", $fallbackLines);

        // Build OpenAI Prompt
        $prompt = "Anda adalah Coach AI Ruang Lari.\n";
        $prompt .= "Buat draf laporan mingguan (Weekly Report Card) untuk atlet bernama {$runner->name}.\n";
        $prompt .= "Profil Atlet:\n";
        $prompt .= "- VDOT saat ini: " . ($runner->vdot ?? 'Belum ada') . "\n";
        $prompt .= "- Target Jarak Mingguan: " . ($runner->weekly_km_target ?? 'Belum ada') . " km\n\n";

        $prompt .= "Pekan program {$week} ({$startOfWeek->toDateString()} sampai {$endOfWeek->toDateString()}). Jarak rencana bukan jarak aktual. Jangan jumlahkan dua catatan untuk aktivitas yang sama. Jika data aktual tidak tersedia, nyatakan belum diketahui.\n";
        $prompt .= "Aktivitas Terjadwal & Log Manual:\n";
        if (empty($completedWorkoutsText)) {
            $prompt .= "- Tidak ada aktivitas terjadwal minggu ini.\n";
        } else {
            $prompt .= implode("\n", $completedWorkoutsText) . "\n";
        }

        if ($hasStrava) {
            $prompt .= "\nAktivitas Sinkronisasi Strava:\n";
            if (empty($stravaDetailsText)) {
                $prompt .= "- Tidak ada aktivitas Strava terdeteksi minggu ini.\n";
            } else {
                $prompt .= implode("\n", $stravaDetailsText) . "\n";
            }
        } else {
            $prompt .= "\n(Atlet belum menghubungkan Strava, analisis sepenuhnya berdasarkan log manual & RPE/perasaan diatas)\n";
        }

        $prompt .= "\nBerikan analisis yang konstruktif dan memotivasi menggunakan bahasa Indonesia yang lugas dan profesional.\n";
        $prompt .= "Struktur laporan wajib memiliki:\n";
        $prompt .= "1. **Ringkasan Performa**: Evaluasi volume latihan (jarak/frekuensi) dibanding target.\n";
        $prompt .= "2. **Analisis Kepatuhan & Intensitas**: Ulas RPE/perasaan atlet atau kesesuaian pace Strava.\n";
        $prompt .= "3. **Rekomendasi Pemulihan & Cedera**: Peringatan jika RPE tinggi berturut-turut atau fatigue tinggi.\n";
        $prompt .= "4. **Tindakan Lanjutan**: Apa yang harus dilakukan minggu depan.\n";

        $aiUsed = false;
        $draft = null;
        try {
            $aiService = app(\App\Services\OpenAiService::class);
            $aiResult = $aiService->getAiResponse($prompt, "Anda adalah pelatih lari profesional Indonesia.");
            if (is_string($aiResult) && trim($aiResult) !== '') {
                $draft = $aiResult;
                $aiUsed = true;
            }
        } catch (\Throwable $e) {
            $draft = null;
        }

        return response()->json([
            'success' => true,
            'week_number' => $week,
            'ai_used' => $aiUsed,
            'summary' => $summary,
            'draft' => $draft ?: $fallbackDraft,
        ]);
    }

    public function storeWeeklyReport(Request $request, $enrollmentId)
    {
        $enrollment = ProgramEnrollment::findOrFail($enrollmentId);
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'week_number' => 'required|integer|min:1',
            'report_text' => 'required|string',
        ]);

        ProgramSessionReview::reportPeriod($enrollment, (int) $validated['week_number']);

        $report = \App\Models\ProgramWeeklyReport::updateOrCreate(
            [
                'enrollment_id' => $enrollment->id,
                'week_number' => $validated['week_number'],
            ],
            [
                'report_text' => $validated['report_text'],
                'status' => 'published',
            ]
        );

        // Notify Runner
        \App\Models\Notification::create([
            'user_id' => $enrollment->runner_id,
            'type' => 'weekly_report',
            'title' => 'Evaluasi mingguan dari coach',
            'message' => 'Coach ' . auth()->user()->name . ' telah menerbitkan Rapor Mingguan (Minggu ' . $validated['week_number'] . ') Anda.',
            'reference_type' => 'program_weekly_report',
            'reference_id' => $report->id,
            'is_read' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Laporan mingguan berhasil disimpan dan diterbitkan untuk atlet.',
            'report' => $report
        ]);
    }

    /**
     * AJAX search for existing runner users (for manual enrollment autocomplete)
     */
    public function searchUsers(Request $request)
    {
        $query = trim($request->get('q', ''));
        $programId = $request->get('program_id');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $users = \App\Models\User::where('role', 'runner')
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('email', 'like', "%{$query}%")
                  ->orWhere('phone', 'like', "%{$query}%");
            })
            ->when($programId, function ($q) use ($programId) {
                // Exclude runners already enrolled in this program
                $q->whereDoesntHave('programEnrollments', function ($eq) use ($programId) {
                    $eq->where('program_id', $programId);
                });
            })
            ->select('id', 'name', 'email', 'phone', 'avatar')
            ->limit(8)
            ->get()
            ->map(fn ($u) => [
                'id'     => $u->id,
                'name'   => $u->name,
                'email'  => $u->email,
                'phone'  => $u->phone ?? '',
                'avatar' => $u->avatar ? asset('storage/' . $u->avatar) : null,
                'initials' => strtoupper(substr($u->name, 0, 1)),
            ]);

        return response()->json($users);
    }

    /**
     * Enroll runner manually
     */
    public function enrollRunner(Request $request)
    {
        $validated = $request->validate([
            'program_id'       => 'required|exists:programs,id',
            'existing_user_id' => 'nullable|exists:users,id',
            'name'             => 'required_without:existing_user_id|string|max:255',
            'email'            => 'required_without:existing_user_id|email|max:255',
            'phone'            => 'nullable|string|max:20',
            'start_date'       => 'required|date',
            'vdot'             => 'nullable|numeric|min:10|max:85',
            'vdot_mode'        => 'nullable|string|in:direct,pb,balke',
            'pb_distance'      => 'nullable|string|in:5k,10k,21k,42k',
            'pb_time'          => 'nullable|string|regex:/^([0-9]{1,2}:)?[0-9]{1,2}:[0-9]{2}$/',
            'pb_balke'         => 'nullable|numeric|min:100|max:10000',
            'password'         => 'nullable|string|min:6',
        ]);

        $program = \App\Models\Program::findOrFail($validated['program_id']);
        if ((int)$program->coach_id !== (int)auth()->id()) {
            return back()->with('error', 'Unauthorized action.');
        }

        // Calculate VDOT from input mode
        $computedVdot = null;
        $daniels = app(\App\Services\DanielsRunningService::class);

        if (($validated['vdot_mode'] ?? 'direct') === 'direct') {
            if (!empty($validated['vdot'])) {
                $computedVdot = (float)$validated['vdot'];
            }
        } elseif ($validated['vdot_mode'] === 'pb' && !empty($validated['pb_distance']) && !empty($validated['pb_time'])) {
            try {
                $computedVdot = $daniels->calculateVDOT($validated['pb_time'], $validated['pb_distance']);
            } catch (\Exception $e) {
                return back()->with('error', 'Gagal menghitung VDOT dari Personal Best. Format waktu salah (gunakan MM:SS atau HH:MM:SS).');
            }
        } elseif ($validated['vdot_mode'] === 'balke' && !empty($validated['pb_balke'])) {
            try {
                $computedVdot = (($validated['pb_balke'] / 15) - 133) * 0.172 + 33.3;
                $computedVdot = max(10, min(85, round($computedVdot, 4)));
            } catch (\Exception $e) {
                // Ignore
            }
        }

        // ── Fast-path: use existing user selected via AJAX search ──
        if (!empty($validated['existing_user_id'])) {
            $runner = \App\Models\User::findOrFail($validated['existing_user_id']);

            // Check already enrolled
            $exists = ProgramEnrollment::where('program_id', $program->id)
                ->where('runner_id', $runner->id)
                ->exists();
            if ($exists) {
                return back()->with('error', "{$runner->name} sudah terdaftar dalam program ini.");
            }

            // Enroll directly into Program Bag
            ProgramEnrollment::create([
                'program_id'     => $program->id,
                'runner_id'      => $runner->id,
                'start_date'     => null,
                'end_date'       => null,
                'status'         => 'purchased',
                'payment_status' => 'paid',
                'current_vdot'   => $computedVdot ?? $runner->vdot,
            ]);

            return back()->with('success', "{$runner->name} berhasil didaftarkan ke program bag.");
        }
        // ────────────────────────────────────────────────────────────

        // Find or create runner
        $runner = \App\Models\User::where('email', $validated['email'])->first();

        $isNewUser = false;
        $cleartextPassword = null;

        if (!$runner) {
            $isNewUser = true;
            $cleartextPassword = $validated['password'] ?? \Illuminate\Support\Str::random(8);

            // Create brand new runner
            $runner = \App\Models\User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'role' => 'runner',
                'password' => \Illuminate\Support\Facades\Hash::make($cleartextPassword),
                'is_active' => 1,
            ]);
            
            // Create a wallet for the new runner
            $wallet = \App\Models\Wallet::create([
                'user_id' => $runner->id,
                'balance' => 0.00,
            ]);
            $runner->update(['wallet_id' => $wallet->id]);
        } else {
            // Update phone if provided and not yet set
            if (!empty($validated['phone']) && empty($runner->phone)) {
                $runner->update(['phone' => $validated['phone']]);
            }
        }

        // Update PB & VDOT fields on the User model
        if ($computedVdot) {
            $times = $daniels->calculateEquivalentRaceTimes($computedVdot);
            $runnerUpdates = [];
            if (isset($times['5k']['time'])) {
                $runnerUpdates['pb_5k'] = $times['5k']['time'];
            }
            if (($validated['vdot_mode'] ?? 'direct') === 'pb' && !empty($validated['pb_distance']) && !empty($validated['pb_time'])) {
                $dist = $validated['pb_distance'];
                if ($dist === '5k') $runnerUpdates['pb_5k'] = $validated['pb_time'];
                elseif ($dist === '10k') $runnerUpdates['pb_10k'] = $validated['pb_time'];
                elseif ($dist === '21k') $runnerUpdates['pb_hm'] = $validated['pb_time'];
                elseif ($dist === '42k') $runnerUpdates['pb_fm'] = $validated['pb_time'];
            } elseif (($validated['vdot_mode'] ?? 'direct') === 'balke' && !empty($validated['pb_balke'])) {
                $runnerUpdates['pb_balke'] = $validated['pb_balke'];
            }
            $runner->update($runnerUpdates);
        }

        // Check if already enrolled in this program
        $exists = ProgramEnrollment::where('program_id', $program->id)
            ->where('runner_id', $runner->id)
            ->exists();

        if ($exists) {
            return back()->with('error', "Runner dengan email {$validated['email']} sudah terdaftar dalam program ini.");
        }

        // Enroll (go to Program Bag first)
        ProgramEnrollment::create([
            'program_id' => $program->id,
            'runner_id' => $runner->id,
            'start_date' => null,
            'end_date' => null,
            'status' => 'purchased',
            'payment_status' => 'paid', // manually enrolled by coach
            'current_vdot' => $computedVdot ?? $runner->vdot,
        ]);

        // Generate Magic Link (expires in 7 days)
        $magicLink = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'login.token', now()->addDays(7), ['user' => $runner->id]
        );

        // Send Email
        \Illuminate\Support\Facades\Mail::to($runner->email)->queue(
            new \App\Mail\RunnerEnrolledMail($runner, $program, $cleartextPassword, $magicLink)
        );

        return back()->with('success', "Runner {$runner->name} berhasil didaftarkan ke program {$program->title}.");
    }

    /**
     * Import runners and enroll them from CSV or JSON
     */
    public function importEnroll(Request $request)
    {
        $validated = $request->validate([
            'program_id' => 'required|exists:programs,id',
            'file' => 'required|file|max:2048', // max 2MB
        ]);

        $program = \App\Models\Program::findOrFail($validated['program_id']);
        if ((int)$program->coach_id !== (int)auth()->id()) {
            return back()->with('error', 'Unauthorized action.');
        }

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        $runnersData = [];

        if ($extension === 'csv') {
            $path = $file->getRealPath();
            if (($handle = fopen($path, 'r')) !== false) {
                // Read header
                $header = fgetcsv($handle, 1000, ',');
                if ($header) {
                    $header = array_map(fn($h) => strtolower(trim($h)), $header);
                    
                    // Column mapping
                    $nameIdx = array_search('name', $header);
                    $emailIdx = array_search('email', $header);
                    $phoneIdx = array_search('phone', $header);
                    $vdotIdx = array_search('vdot', $header);
                    $pbDistanceIdx = array_search('pb_distance', $header);
                    $pbTimeIdx = array_search('pb_time', $header);
                    $pbBalkeIdx = array_search('pb_balke', $header);
                    $startDateIdx = array_search('start_date', $header);

                    if ($nameIdx === false || $emailIdx === false) {
                        fclose($handle);
                        return back()->with('error', 'CSV template tidak valid. Kolom "name" dan "email" wajib ada.');
                    }

                    while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                        if (count($row) <= max($nameIdx, $emailIdx)) continue;
                        
                        $runnersData[] = [
                            'name' => trim($row[$nameIdx] ?? ''),
                            'email' => trim($row[$emailIdx] ?? ''),
                            'phone' => $phoneIdx !== false && isset($row[$phoneIdx]) ? trim($row[$phoneIdx]) : null,
                            'vdot' => $vdotIdx !== false && isset($row[$vdotIdx]) && trim($row[$vdotIdx]) !== '' ? floatval($row[$vdotIdx]) : null,
                            'pb_distance' => $pbDistanceIdx !== false && isset($row[$pbDistanceIdx]) ? trim($row[$pbDistanceIdx]) : null,
                            'pb_time' => $pbTimeIdx !== false && isset($row[$pbTimeIdx]) ? trim($row[$pbTimeIdx]) : null,
                            'pb_balke' => $pbBalkeIdx !== false && isset($row[$pbBalkeIdx]) && trim($row[$pbBalkeIdx]) !== '' ? floatval($row[$pbBalkeIdx]) : null,
                            'start_date' => $startDateIdx !== false && isset($row[$startDateIdx]) && trim($row[$startDateIdx]) !== '' ? trim($row[$startDateIdx]) : now()->format('Y-m-d'),
                        ];
                    }
                }
                fclose($handle);
            }
        } elseif ($extension === 'json') {
            $content = file_get_contents($file->getRealPath());
            $json = json_decode($content, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return back()->with('error', 'Format JSON tidak valid.');
            }

            // Standardize array structure
            $items = isset($json['runners']) ? $json['runners'] : $json;
            if (!is_array($items)) {
                return back()->with('error', 'Struktur JSON tidak valid. Harus berupa array runners.');
            }

            foreach ($items as $item) {
                $runnersData[] = [
                    'name' => trim($item['name'] ?? ''),
                    'email' => trim($item['email'] ?? ''),
                    'phone' => isset($item['phone']) ? trim($item['phone']) : null,
                    'vdot' => isset($item['vdot']) && trim($item['vdot']) !== '' ? floatval($item['vdot']) : null,
                    'pb_distance' => isset($item['pb_distance']) ? trim($item['pb_distance']) : null,
                    'pb_time' => isset($item['pb_time']) ? trim($item['pb_time']) : null,
                    'pb_balke' => isset($item['pb_balke']) && trim($item['pb_balke']) !== '' ? floatval($item['pb_balke']) : null,
                    'start_date' => isset($item['start_date']) && trim($item['start_date']) !== '' ? trim($item['start_date']) : now()->format('Y-m-d'),
                ];
            }
        } else {
            return back()->with('error', 'Tipe file tidak didukung. Harap upload file CSV atau JSON.');
        }

        if (empty($runnersData)) {
            return back()->with('error', 'Tidak ada data runner yang ditemukan dalam file.');
        }

        $successCount = 0;
        $skippedCount = 0;

        $daniels = app(\App\Services\DanielsRunningService::class);
        $durationWeeks = $program->duration_weeks ?? 12;

        foreach ($runnersData as $data) {
            $email = $data['email'];
            $name = $data['name'];
            if (empty($email) || empty($name)) {
                $skippedCount++;
                continue;
            }

            // Calculate VDOT
            $computedVdot = null;
            if (!empty($data['vdot'])) {
                $computedVdot = (float)$data['vdot'];
            } elseif (!empty($data['pb_distance']) && !empty($data['pb_time'])) {
                try {
                    $computedVdot = $daniels->calculateVDOT($data['pb_time'], $data['pb_distance']);
                } catch (\Exception $e) {}
            } elseif (!empty($data['pb_balke'])) {
                try {
                    $computedVdot = (($data['pb_balke'] / 15) - 133) * 0.172 + 33.3;
                    $computedVdot = max(10, min(85, round($computedVdot, 4)));
                } catch (\Exception $e) {}
            }

            // Find or create runner
            $runner = \App\Models\User::where('email', $email)->first();
            if (!$runner) {
                $runner = \App\Models\User::create([
                    'name' => $name,
                    'email' => $email,
                    'phone' => $data['phone'] ?? null,
                    'role' => 'runner',
                    'password' => \Illuminate\Support\Facades\Hash::make('password123'),
                    'is_active' => true,
                ]);

                // Create a wallet for the new runner
                $wallet = \App\Models\Wallet::create([
                    'user_id' => $runner->id,
                    'balance' => 0.00,
                ]);
                $runner->update(['wallet_id' => $wallet->id]);
            } else {
                if (!empty($data['phone']) && empty($runner->phone)) {
                    $runner->update(['phone' => $data['phone']]);
                }
            }

            // Update PB & VDOT fields on the User model
            if ($computedVdot) {
                $times = $daniels->calculateEquivalentRaceTimes($computedVdot);
                $runnerUpdates = [];
                if (isset($times['5k']['time'])) {
                    $runnerUpdates['pb_5k'] = $times['5k']['time'];
                }
                if (!empty($data['pb_distance']) && !empty($data['pb_time'])) {
                    $dist = $data['pb_distance'];
                    if ($dist === '5k') $runnerUpdates['pb_5k'] = $data['pb_time'];
                    elseif ($dist === '10k') $runnerUpdates['pb_10k'] = $data['pb_time'];
                    elseif ($dist === '21k') $runnerUpdates['pb_hm'] = $data['pb_time'];
                    elseif ($dist === '42k') $runnerUpdates['pb_fm'] = $data['pb_time'];
                } elseif (!empty($data['pb_balke'])) {
                    $runnerUpdates['pb_balke'] = $data['pb_balke'];
                }
                $runner->update($runnerUpdates);
            }

            // Check if already enrolled
            $exists = ProgramEnrollment::where('program_id', $program->id)
                ->where('runner_id', $runner->id)
                ->exists();

            if ($exists) {
                $skippedCount++;
                continue;
            }

            // Enroll (go to Program Bag first)
            ProgramEnrollment::create([
                'program_id' => $program->id,
                'runner_id' => $runner->id,
                'start_date' => null,
                'end_date' => null,
                'status' => 'purchased',
                'payment_status' => 'paid',
                'current_vdot' => $computedVdot ?? $runner->vdot,
            ]);

            $successCount++;
        }

        return back()->with('success', "Berhasil mengimpor runner: {$successCount} sukses, {$skippedCount} dilewati (data tidak valid atau sudah terdaftar).");
    }

    /**
     * Download import CSV template
     */
    public function downloadImportTemplate()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="runner_import_template.csv"',
        ];

        $callback = function() {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['name', 'email', 'phone', 'vdot', 'pb_distance', 'pb_time', 'pb_balke', 'start_date']);
            fputcsv($file, ['John Doe', 'johndoe@example.com', '081234567890', '45.5', '', '', '', '2026-07-01']);
            fputcsv($file, ['Jane Smith', 'janesmith@example.com', '08987654321', '', '5k', '00:22:30', '', '2026-07-15']);
            fputcsv($file, ['Budi Santoso', 'budi@example.com', '087711223344', '', '', '', '3100', '2026-07-20']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Reschedule the entire program for a runner (coach action)
     */
    public function reschedule(Request $request, $enrollmentId)
    {
        $enrollment = ProgramEnrollment::findOrFail($enrollmentId);

        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        // 1. Single Workout / Program Session Drag & Drop Reschedule
        if ($request->has('new_date') || $request->has('type')) {
            $validated = $request->validate([
                'type'        => 'required|in:program_session,custom_workout',
                'new_date'    => 'required|date',
                'workout_id'  => 'nullable|required_if:type,custom_workout|exists:custom_workouts,id',
                'session_day' => 'nullable|required_if:type,program_session|integer',
            ]);

            $newDate = Carbon::parse($validated['new_date']);

            if ($validated['type'] === 'custom_workout') {
                $workout = CustomWorkout::where('id', $validated['workout_id'])
                    ->where('runner_id', $enrollment->runner_id)
                    ->firstOrFail();

                try {
                    $workout->update(['workout_date' => $newDate]);
                } catch (\Illuminate\Database\QueryException $e) {
                    // Handle Duplicate Entry (1062) by Swapping
                    if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) {
                        $existingWorkout = CustomWorkout::where('runner_id', $enrollment->runner_id)
                            ->where('workout_date', $newDate->format('Y-m-d'))
                            ->first();

                        if ($existingWorkout) {
                            \DB::transaction(function () use ($workout, $existingWorkout, $newDate) {
                                $originalDate = $workout->workout_date;
                                $tempDate = Carbon::parse('1970-01-01');
                                while (CustomWorkout::where('runner_id', $workout->runner_id)->where('workout_date', $tempDate->format('Y-m-d'))->exists()) {
                                    $tempDate->subDay();
                                }
                                $existingWorkout->update(['workout_date' => $tempDate]);
                                $workout->update(['workout_date' => $newDate]);
                                $existingWorkout->update(['workout_date' => $originalDate]);
                            });

                            return response()->json(['success' => true, 'message' => 'Jadwal latihan ditukar karena tanggal tujuan sudah terisi.']);
                        }
                    }
                    throw $e;
                }

                return response()->json(['success' => true, 'message' => 'Latihan kustom berhasil dipindahkan.']);
            } else {
                $sessionDay = (int) $validated['session_day'];
                $sessionExists = collect($enrollment->program->program_json['sessions'] ?? [])
                    ->contains(fn ($s) => (int) ($s['day'] ?? 0) === $sessionDay);
                $deletedDays = $enrollment->reschedule_history['deleted_session_days'] ?? [];
                if (! $sessionExists || in_array($sessionDay, $deletedDays, true)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'session_day' => 'Sesi tidak ditemukan atau sudah dihapus.',
                    ]);
                }

                ProgramSessionTracking::updateOrCreate(
                    [
                        'enrollment_id' => $enrollment->id,
                        'session_day'   => $sessionDay,
                    ],
                    [
                        'rescheduled_date' => $newDate,
                    ]
                );

                return response()->json(['success' => true, 'message' => 'Sesi program berhasil dipindahkan.']);
            }
        }

        // 2. Entire Program Reschedule (New Start Date)
        $validated = $request->validate([
            'new_start_date' => 'required|date',
        ]);

        $startDate     = Carbon::parse($validated['new_start_date']);
        $program       = $enrollment->program;
        $durationWeeks = max(1, (int) ($program->duration_weeks ?? 12));
        $endDate       = $startDate->copy()->addWeeks($durationWeeks)->subDay();
        $runnerId      = $enrollment->runner_id;

        \DB::transaction(function () use ($enrollment, $startDate, $endDate) {
            // Update enrollment dates
            $enrollment->update([
                'start_date' => $startDate,
                'end_date'   => $endDate,
                'status'     => 'active',
            ]);

            // Clear all per-session reschedule overrides so sessions align to new start
            ProgramSessionTracking::where('enrollment_id', $enrollment->id)
                ->update(['rescheduled_date' => null]);
        });

        // Notify runner
        \App\Models\Notification::create([
            'user_id'        => $runnerId,
            'type'           => 'program_rescheduled',
            'title'          => 'Program Dijadwalkan Ulang',
            'message'        => 'Coach ' . auth()->user()->name . ' telah mengubah jadwal program "' . $program->title . '" mulai ' . $startDate->format('d M Y') . '.',
            'reference_type' => 'program_enrollment',
            'reference_id'   => $enrollment->id,
            'is_read'        => false,
        ]);

        return response()->json([
            'success'    => true,
            'message'    => 'Program berhasil diaktifkan / dijadwalkan ulang mulai ' . $startDate->format('d M Y') . '.',
            'start_date' => $startDate->format('Y-m-d'),
            'end_date'   => $endDate->format('Y-m-d'),
            'status'     => 'active',
        ]);
    }

    /**
     * Update athlete's VDOT & PBs (Coach Action)
     * Supports Cooper Test 12-min, Balke Test 15-min, Race PB (5k-FM), and Direct VDOT.
     */
    public function updateVdot(Request $request, $enrollmentId)
    {
        $enrollment = ProgramEnrollment::with(['program', 'runner'])->findOrFail($enrollmentId);

        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action.',
            ], 403);
        }

        $validated = $request->validate([
            'mode'            => 'required|string|in:cooper,balke,pb,direct',
            'cooper_distance' => 'nullable|numeric|min:100|max:10000',
            'balke_distance'  => 'nullable|numeric|min:100|max:10000',
            'pb_distance'     => 'nullable|string|in:5k,10k,21k,42k',
            'pb_time'         => 'nullable|string',
            'vdot_score'      => 'nullable|numeric|min:10|max:85',
        ]);

        $mode = $validated['mode'];
        $daniels = app(\App\Services\DanielsRunningService::class);
        $computedVdot = null;
        $runnerUpdates = [];

        if ($mode === 'cooper') {
            if (empty($validated['cooper_distance'])) {
                return response()->json(['success' => false, 'message' => 'Jarak tes Cooper 12 menit wajib diisi (meter).'], 422);
            }
            $meters = (float) $validated['cooper_distance'];
            $computedVdot = $daniels->calculateVDOT((string) $meters, 'cooper12');
            $runnerUpdates['pb_cooper'] = (int) $meters;
        } elseif ($mode === 'balke') {
            if (empty($validated['balke_distance'])) {
                return response()->json(['success' => false, 'message' => 'Jarak tes Balke 15 menit wajib diisi (meter).'], 422);
            }
            $meters = (float) $validated['balke_distance'];
            $computedVdot = $daniels->calculateVDOT((string) $meters, 'balke15');
            $runnerUpdates['pb_balke'] = (int) $meters;
        } elseif ($mode === 'pb') {
            if (empty($validated['pb_distance']) || empty($validated['pb_time'])) {
                return response()->json(['success' => false, 'message' => 'Jarak dan waktu PB wajib diisi.'], 422);
            }
            try {
                $computedVdot = $daniels->calculateVDOT($validated['pb_time'], $validated['pb_distance']);
                $dist = $validated['pb_distance'];
                if ($dist === '5k') $runnerUpdates['pb_5k'] = $validated['pb_time'];
                elseif ($dist === '10k') $runnerUpdates['pb_10k'] = $validated['pb_time'];
                elseif ($dist === '21k') $runnerUpdates['pb_hm'] = $validated['pb_time'];
                elseif ($dist === '42k') $runnerUpdates['pb_fm'] = $validated['pb_time'];
            } catch (\Exception $e) {
                return response()->json(['success' => false, 'message' => 'Format waktu PB tidak valid (gunakan MM:SS atau HH:MM:SS).'], 422);
            }
        } elseif ($mode === 'direct') {
            if (empty($validated['vdot_score'])) {
                return response()->json(['success' => false, 'message' => 'Skor VDOT wajib diisi.'], 422);
            }
            $computedVdot = (float) $validated['vdot_score'];
        }

        if (!$computedVdot) {
            return response()->json(['success' => false, 'message' => 'Gagal menghitung VDOT.'], 422);
        }

        $computedVdot = max(10, min(85, round($computedVdot, 4)));

        // Never overwrite actual recorded PBs with predicted equivalent race times.
        $runner = $enrollment->runner;

        // Update runner profile & enrollment
        if (!empty($runnerUpdates)) {
            $runner->update($runnerUpdates);
        }
        $enrollment->update(['current_vdot' => $computedVdot]);

        // Fetch updated training profile
        $profileService = app(\App\Services\RunningProfileService::class);
        $updatedProfile = $profileService->getProfile($runner->fresh());

        return response()->json([
            'success'         => true,
            'message'         => 'PB & Skor VDOT atlet berhasil diperbarui!',
            'computed_vdot'   => $computedVdot,
            'trainingProfile' => $updatedProfile,
        ]);
    }

    /**
     * Update custom training paces for an athlete (Coach Action)
     */
    public function updatePaces(Request $request, $enrollmentId)
    {
        $enrollment = ProgramEnrollment::with(['program', 'runner'])->findOrFail($enrollmentId);

        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action.',
            ], 403);
        }

        if ($request->boolean('reset')) {
            $enrollment->runner->update(['custom_training_paces' => null]);

            $profile = app(\App\Services\RunningProfileService::class)->getProfile($enrollment->runner->fresh());

            return response()->json([
                'success'         => true,
                'message'         => 'Pace latihan berhasil dikembalikan ke perhitungan otomatis VDOT.',
                'is_custom'       => false,
                'trainingProfile' => $profile,
            ]);
        }

        $validated = $request->validate([
            'paces'   => 'required|array',
            'paces.E' => 'nullable|string',
            'paces.M' => 'nullable|string',
            'paces.T' => 'nullable|string',
            'paces.I' => 'nullable|string',
            'paces.R' => 'nullable|string',
        ]);

        $customPaces = [];
        foreach (['E', 'M', 'T', 'I', 'R'] as $type) {
            $val = trim($validated['paces'][$type] ?? '');
            if ($val !== '') {
                $customPaces[$type] = $val;
            }
        }

        if (empty($customPaces)) {
            $enrollment->runner->update(['custom_training_paces' => null]);
        } else {
            $enrollment->runner->update(['custom_training_paces' => $customPaces]);
        }

        $profile = app(\App\Services\RunningProfileService::class)->getProfile($enrollment->runner->fresh());

        return response()->json([
            'success'         => true,
            'message'         => 'Pace latihan khusus berhasil diperbarui!',
            'is_custom'       => !empty($customPaces),
            'trainingProfile' => $profile,
        ]);
    }



    /**
     * Send manual program reminder to runner (coach action)
     */
    public function sendReminder(Request $request, $enrollmentId)
    {
        try {
            $enrollment = ProgramEnrollment::with(['program', 'runner'])->findOrFail($enrollmentId);

            if (!$enrollment->program) {
                return response()->json([
                    'success' => false,
                    'message' => 'Atlet tidak terdaftar dalam program apa pun.'
                ], 200);
            }

            if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
                abort(403);
            }

            $validated = $request->validate([
                'session_day' => 'nullable|integer',
                'custom_workout_id' => 'nullable|integer',
                'channel' => 'required|in:wa,email,both',
                'custom_message' => 'nullable|string',
            ]);

            $runner = $enrollment->runner;
            if (!$runner) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data atlet tidak ditemukan.'
                ], 200);
            }

            $program = $enrollment->program;
            $sessionData = null;

            if ($request->filled('custom_workout_id')) {
                $customWorkout = \App\Models\CustomWorkout::findOrFail($validated['custom_workout_id']);
                if ((int) $customWorkout->runner_id !== (int) $runner->id) {
                    abort(403);
                }
                $sessionData = [
                    'type' => $customWorkout->type,
                    'distance' => $customWorkout->distance,
                    'duration' => $customWorkout->duration,
                    'target_pace' => $customWorkout->workout_structure['target_pace'] ?? null,
                    'description' => $customWorkout->description,
                    'notes' => $customWorkout->notes,
                ];
            } elseif ($request->filled('session_day')) {
                $sessions = $program->program_json['sessions'] ?? [];
                $session = collect($sessions)->firstWhere('day', $validated['session_day']);
                if (!$session) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Sesi program tidak ditemukan.'
                    ], 200);
                }
                $sessionData = $session;
            } else {
                // Automatically resolve tomorrow's session, or today's session, or the next upcoming session
                if (!$enrollment->start_date) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Program belum dimulai oleh atlet.'
                    ], 200);
                }

                $sessions = $program->program_json['sessions'] ?? [];
                $trackings = ProgramSessionTracking::where('enrollment_id', $enrollment->id)->get()->keyBy('session_day');

                $tomorrow = Carbon::tomorrow()->toDateString();
                $today = Carbon::today()->toDateString();

                $tomorrowSession = null;
                $todaySession = null;
                $upcomingSession = null;
                $minUpcomingDiff = null;

                foreach ($sessions as $session) {
                    $day = (int) ($session['day'] ?? 0);
                    if ($day <= 0) continue;

                    $sessionDate = $enrollment->start_date->copy()->addDays($day - 1);
                    $tracking = $trackings->get($day);
                    if ($tracking && $tracking->rescheduled_date) {
                        $sessionDate = Carbon::parse($tracking->rescheduled_date);
                    }

                    $sessionDateStr = $sessionDate->toDateString();

                    if ($sessionDateStr === $tomorrow) {
                        $tomorrowSession = $session;
                    }
                    if ($sessionDateStr === $today) {
                        $todaySession = $session;
                    }
                    if ($sessionDateStr >= $today) {
                        $diff = Carbon::parse($sessionDateStr)->diffInDays(Carbon::today());
                        if ($minUpcomingDiff === null || $diff < $minUpcomingDiff) {
                            $minUpcomingDiff = $diff;
                            $upcomingSession = $session;
                        }
                    }
                }

                // Also check custom workouts for tomorrow or today
                $tomorrowCustom = \App\Models\CustomWorkout::where('runner_id', $runner->id)
                    ->whereDate('workout_date', $tomorrow)
                    ->first();
                $todayCustom = \App\Models\CustomWorkout::where('runner_id', $runner->id)
                    ->whereDate('workout_date', $today)
                    ->first();

                if ($tomorrowCustom) {
                    $sessionData = [
                        'type' => $tomorrowCustom->type,
                        'distance' => $tomorrowCustom->distance,
                        'duration' => $tomorrowCustom->duration,
                        'target_pace' => $tomorrowCustom->workout_structure['target_pace'] ?? null,
                        'description' => $tomorrowCustom->description,
                        'notes' => $tomorrowCustom->notes,
                    ];
                } elseif ($tomorrowSession) {
                    $sessionData = $tomorrowSession;
                } elseif ($todayCustom) {
                    $sessionData = [
                        'type' => $todayCustom->type,
                        'distance' => $todayCustom->distance,
                        'duration' => $todayCustom->duration,
                        'target_pace' => $todayCustom->workout_structure['target_pace'] ?? null,
                        'description' => $todayCustom->description,
                        'notes' => $todayCustom->notes,
                    ];
                } elseif ($todaySession) {
                    $sessionData = $todaySession;
                } elseif ($upcomingSession) {
                    $sessionData = $upcomingSession;
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tidak ada sesi latihan aktif atau mendatang yang ditemukan untuk atlet ini.'
                    ], 200);
                }
            }

            $message = $validated['custom_message'] ?? null;

            if (!$message) {
                // Generate using OpenAI or fallback
                try {
                    $profileService = app(\App\Services\RunningProfileService::class);
                    $openAiService = app(\App\Services\OpenAiService::class);
                    $profileData = $profileService->getProfile($runner);
                    
                    $type = strtolower($sessionData['type'] ?? 'rest');
                    $isRest = in_array($type, ['rest', 'rest day', 'libur']);
                    
                    $distance = $sessionData['distance'] ?? '';
                    $duration = $sessionData['duration'] ?? '';
                    $targetPace = $sessionData['target_pace'] ?? '';
                    $description = $sessionData['description'] ?? $sessionData['notes'] ?? $sessionData['instruction'] ?? '';
                    
                    $pacesInfo = "";
                    if (!empty($profileData['paces'])) {
                        $paces = $profileData['paces'];
                        $pacesInfo = "Pace Latihan: Easy (" . ($paces['easy'] ?? '-') . "), Tempo (" . ($paces['threshold'] ?? '-') . "), Interval (" . ($paces['interval'] ?? '-') . ").";
                    }

                    $prompt = "Buatkan pesan WhatsApp pengingat jadwal program lari besok.\n\n";
                    $prompt .= "Nama Atlet: {$runner->name}\n";
                    $prompt .= "Nama Program: {$program->title}\n";
                    if ($pacesInfo) $prompt .= $pacesInfo . "\n";

                    if ($isRest) {
                        $prompt .= "Jadwal Besok: REST DAY (Hari Istirahat/Pemulihan).\n";
                        $prompt .= "Instruksi: Tulis pesan singkat yang hangat agar atlet beristirahat dengan baik besok. Wajib sertakan '[LINK_CALENDAR]'.";
                    } else {
                        $prompt .= "Jadwal Besok: {$sessionData['type']}\n";
                        if ($distance) $prompt .= "Jarak: {$distance} km\n";
                        if ($duration) $prompt .= "Durasi: {$duration}\n";
                        if ($targetPace) $prompt .= "Target Pace: {$targetPace}\n";
                        if ($description) $prompt .= "Deskripsi Latihan (Instruksi Coach): {$description}\n";
                        
                        $prompt .= "Instruksi: Informasikan menu latihan besok secara singkat berdasarkan deskripsi latihan dari coach, dan beri motivasi ringkas agar semangat. Wajib sertakan '[LINK_CALENDAR]'.";
                    }

                    $coachName = auth()->user()->name ?? 'Coach';
                    $systemMessage = "Anda adalah pelatih lari (Coach lari) Ruang Lari bernama {$coachName}.\n\n"
                        . "Wajib ikuti struktur format persis berikut tanpa diubah:\n"
                        . "Halo [Nama Atlet], Kamu terdaftar di program [Nama Program] oleh coach [Nama Coach], besok kamu ada sesi: [Nama Workout]\n\n"
                        . "Deskripsi: [Penjelasan deskripsi dan panduan pace spesifik sesuai tipe latihan (Easy/Tempo/Interval/Long Run)]\n\n"
                        . "Detail kalender: [LINK_CALENDAR]\n\n"
                        . "ATURAN:\n"
                        . "- Jangan gunakan emoji sama sekali.\n"
                        . "- Jangan gunakan format markdown (seperti *bold* atau _miring_).\n"
                        . "- Tulis teks santai, jelas, profesional, dan alami.";
                    
                    $message = $openAiService->getAiResponse($prompt, $systemMessage);
                    
                    $calendarUrl = route('runner.calendar');
                    if ($message) {
                        $message = preg_replace('/[*_~`]+/', '', $message);
                        $message = preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2190}-\x{21FF}\x{2B00}-\x{2BFF}\x{FE00}-\x{FE0F}]/u', '', $message);
                        $message = preg_replace('/[ \t]+/', ' ', $message);
                        $message = preg_replace('/\n{3,}/', "\n\n", $message);
                        $message = trim($message);
                        
                        $message = str_replace('[LINK_CALENDAR]', $calendarUrl, $message);
                        if (!str_contains($message, $calendarUrl)) {
                            $message .= "\n\nDetail kalender: " . $calendarUrl;
                        }
                    } else {
                        $message = $this->getManualFallbackMessage($runner, $sessionData, $program, $calendarUrl);
                    }
                } catch (\Exception $e) {
                    $calendarUrl = route('runner.calendar');
                    $message = $this->getManualFallbackMessage($runner, $sessionData, $program, $calendarUrl);
                }
            }

            $sentChannels = [];

            if ($validated['channel'] === 'wa' || $validated['channel'] === 'both') {
                if (!$runner->phone) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Runner tidak memiliki nomor telepon terdaftar untuk WhatsApp.'
                    ], 200);
                }
                $waMessage = $message . "\n\nBalas STOP untuk berhenti menerima pengingat.";
                \App\Helpers\WhatsApp::send($runner->phone, $waMessage);
                $sentChannels[] = 'WhatsApp';
            }

            if ($validated['channel'] === 'email' || $validated['channel'] === 'both') {
                if (!$runner->email) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Runner tidak memiliki email terdaftar.'
                    ], 200);
                }
                \Illuminate\Support\Facades\Mail::to($runner->email)->send(
                    new \App\Mail\ProgramReminderMail($runner, $sessionData, $program, $message)
                );
                $sentChannels[] = 'Email';
            }

            return response()->json([
                'success' => true,
                'message' => 'Pengingat berhasil dikirim via ' . implode(' & ', $sentChannels) . '.'
            ]);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim pengingat: ' . $e->getMessage()
            ], 200);
        }
    }

    /**
     * Send Login Access credentials & instructions to athlete via WhatsApp or Email
     */
    public function sendLoginAccess(Request $request, $enrollmentId)
    {
        $enrollment = ProgramEnrollment::with(['runner', 'program'])->findOrFail($enrollmentId);

        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action.',
            ], 403);
        }

        $validated = $request->validate([
            'channel' => 'required|in:wa,email,both',
        ]);

        $runner = $enrollment->runner;
        $coachName = auth()->user()->name ?? 'Coach';
        $loginUrl = route('login');
        $resetUrl = route('password.request');
        $username = $runner->username ?: $runner->email;

        $accessMessage = "Halo {$runner->name},\n\nBerikut informasi akses login akun RuangLari Anda:\n\n🌐 Login: {$loginUrl}\n👤 Username / Email: {$username}\n🔑 Password: (Gunakan password yang sudah dibuat, atau atur ulang melalui: {$resetUrl})\n\nJika ada pertanyaan mengenai latihan, hubungi Coach {$coachName}.\n\nSalam,\nRuangLari Team";

        $sentChannels = [];
        $waUrl = null;

        try {
            if ($validated['channel'] === 'wa' || $validated['channel'] === 'both') {
                if (!$runner->phone) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Atlet tidak memiliki nomor WhatsApp terdaftar.'
                    ], 422);
                }

                $cleanPhone = preg_replace('/\D+/', '', $runner->phone);
                if (str_starts_with($cleanPhone, '0')) {
                    $cleanPhone = '62' . substr($cleanPhone, 1);
                } elseif (!str_starts_with($cleanPhone, '62')) {
                    $cleanPhone = '62' . $cleanPhone;
                }

                try {
                    \App\Helpers\WhatsApp::send($runner->phone, $accessMessage);
                } catch (\Throwable $waErr) {
                    Log::warning('WhatsApp API send failed, providing wa.me fallback', ['error' => $waErr->getMessage()]);
                }

                $waUrl = 'https://wa.me/' . $cleanPhone . '?text=' . urlencode($accessMessage);
                $sentChannels[] = 'WhatsApp';
            }

            if ($validated['channel'] === 'email' || $validated['channel'] === 'both') {
                if (!$runner->email) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Atlet tidak memiliki email terdaftar.'
                    ], 422);
                }

                \Illuminate\Support\Facades\Mail::raw($accessMessage, function ($m) use ($runner) {
                    $m->to($runner->email)
                      ->subject('Informasi Akses Login Akun RuangLari');
                });
                $sentChannels[] = 'Email';
            }

            return response()->json([
                'success' => true,
                'message' => 'Akses login berhasil dikirim via ' . implode(' & ', $sentChannels) . '.',
                'wa_url' => $waUrl
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim akses: ' . $e->getMessage()
            ], 500);
        }
    }

    private function getManualFallbackMessage($runner, $sessionData, $program, $calendarUrl)
    {
        $runnerName = $runner->name ?? 'Atlet';
        $programTitle = $program->title ?? 'Program Lari';
        $coachName = auth()->user()->name ?? 'Coach';
        
        $type = strtolower($sessionData['type'] ?? 'rest');
        $workoutTitle = $sessionData['session_name'] ?? $sessionData['title'] ?? $sessionData['name'] ?? ucfirst(str_replace('_', ' ', $type));
        $isRest = in_array($type, ['rest', 'rest day', 'libur']);

        if ($isRest) {
            return "Halo {$runnerName}, Kamu terdaftar di program {$programTitle} oleh coach {$coachName}, besok kamu ada sesi: Rest Day\n\nDeskripsi: Selamat beristirahat dan jaga kondisi tubuh untuk sesi berikutnya.\n\nDetail kalender: {$calendarUrl}";
        }

        // Retrieve runner paces profile for tailored pace guidance
        $profileService = app(\App\Services\RunningProfileService::class);
        $profileData = $profileService->getProfile($runner);
        $paces = $profileData['paces'] ?? [];

        $distanceVal = $sessionData['distance'] ?? $sessionData['target_distance'] ?? $sessionData['distance_km'] ?? '';
        $distanceStr = !empty($distanceVal) ? "{$distanceVal} km" : '-';

        $targetPaceVal = $sessionData['target_pace'] ?? $sessionData['pace'] ?? '';
        if (empty($targetPaceVal)) {
            $distNum = !empty($distanceVal) ? (float)$distanceVal : 0;
            $descLower = strtolower(($sessionData['description'] ?? '') . ' ' . ($sessionData['notes'] ?? '') . ' ' . ($sessionData['title'] ?? ''));

            $isShortRep = ($distNum > 0 && $distNum <= 0.45) || (bool)preg_match('/\b(55|50|100|150|200|250|300|350|400)\s*m\b/i', $descLower);

            if (in_array($type, ['easy_run', 'easy', 'recovery', 'recovery_run', 'run']) && !$isShortRep) {
                if (!empty($paces['E_high']) && !empty($paces['E_low'])) {
                    $targetPaceVal = $this->formatMinPerKm($paces['E_high']) . ' - ' . $this->formatMinPerKm($paces['E_low']) . ' /km (Easy Pace)';
                } elseif (isset($paces['E'])) {
                    $targetPaceVal = '~' . $this->formatMinPerKm($paces['E']) . ' /km (Easy Pace)';
                } else {
                    $targetPaceVal = 'Zona aerobik ringan (Easy Pace)';
                }
            } elseif (in_array($type, ['tempo', 'threshold', 'tempo_run'])) {
                $tPace = isset($paces['T']) ? $this->formatMinPerKm($paces['T']) : null;
                $targetPaceVal = $tPace ? "~{$tPace} /km (Tempo/Threshold)" : 'Zona threshold terkontrol';
            } elseif (in_array($type, ['repetition', 'speed', 'repeats']) || ($type === 'interval' && $isShortRep)) {
                $rPace = isset($paces['R']) ? $this->formatMinPerKm($paces['R']) : (isset($paces['I']) ? $this->formatMinPerKm($paces['I']) : null);
                $targetPaceVal = $rPace ? "~{$rPace} /km (Repetition Pace 100m-400m)" : 'Repetition Pace (Kecepatan Neuromuskular)';
            } elseif (in_array($type, ['interval', 'vo2max'])) {
                $iPace = isset($paces['I']) ? $this->formatMinPerKm($paces['I']) : null;
                $targetPaceVal = $iPace ? "~{$iPace} /km (Interval Pace 800m-1000m)" : 'Interval Pace VO2max';
            } elseif (in_array($type, ['long_run', 'long'])) {
                $mPace = isset($paces['M']) ? $this->formatMinPerKm($paces['M']) : null;
                $ePace = isset($paces['E']) ? $this->formatMinPerKm($paces['E']) : null;
                $targetPaceVal = $mPace ? "~{$mPace} /km (Marathon Pace)" : ($ePace ? "~{$ePace} /km (Endurance)" : 'Zona endurance terkontrol');
            } else {
                $targetPaceVal = 'Sesuaikan pace dengan target instruksi coach';
            }
        }

        $description = $sessionData['description'] ?? $sessionData['notes'] ?? $sessionData['instruction'] ?? 'Lakukan latihan sesuai arahan coach.';

        return "Halo {$runnerName}, Kamu terdaftar di program {$programTitle} oleh coach {$coachName}, besok kamu ada sesi: {$workoutTitle}\n\n- Jarak: {$distanceStr}\n- Target Pace: {$targetPaceVal}\n- Deskripsi: {$description}\n\nDetail kalender: {$calendarUrl}";
    }

    private function formatMinPerKm($minutes)
    {
        if (is_string($minutes) && str_contains($minutes, ':')) return $minutes;
        $m = floor((float)$minutes);
        $s = round(((float)$minutes - $m) * 60);
        return sprintf('%d:%02d', $m, $s);
    }

    /**
     * Generate AI Program preview for an athlete
     */
    public function generateAiProgram(Request $request, $enrollmentId)
    {
        if ($request->isMethod('GET')) {
            return redirect()->route('coach.athletes.show', $enrollmentId);
        }

        $enrollment = ProgramEnrollment::with(['runner', 'program'])->findOrFail($enrollmentId);

        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'program' => app(CoachRunningPlan::class)->generate($request->all()),
        ]);
    }

    public function applyAiProgram(Request $request, $enrollmentId)
    {
        if ($request->isMethod('GET')) {
            return redirect()->route('coach.athletes.show', $enrollmentId);
        }

        return DB::transaction(function () use ($request, $enrollmentId) {
            $enrollment = ProgramEnrollment::with('program')->lockForUpdate()->findOrFail($enrollmentId);
            abort_unless((int) $enrollment->program->coach_id === (int) auth()->id(), 403);

            // Rebuild from the confirmed inputs. Never accept client-supplied sessions or a target as the baseline.
            $plan = app(CoachRunningPlan::class)->generate($request->all());
            $from = Carbon::parse($plan['start_date']);
            $to = Carbon::parse($plan['target_date']);
            $start = $enrollment->start_date && $enrollment->start_date->lt(today())
                ? $enrollment->start_date : $from;
            $offset = (int) $start->diffInDays($from, false);
            $old = $enrollment->program;
            $sessions = array_values(array_filter($old->program_json['sessions'] ?? [],
                fn ($session) => ($session['day'] ?? 0) <= $offset));
            foreach ($plan['sessions'] as $session) {
                $session['day'] += $offset;
                $session['week'] = (int) ceil($session['day'] / 7);
                $sessions[] = $session;
            }

            $trackings = ProgramSessionTracking::where('enrollment_id', $enrollment->id)->lockForUpdate()->get();
            foreach ($trackings as $tracking) {
                $replaced = $tracking->session_day > $offset;
                $crossesBoundary = $tracking->rescheduled_date && $tracking->rescheduled_date->gte($from) !== $replaced;
                if ($crossesBoundary || ($replaced && (!in_array($tracking->status, ['pending', null], true)
                    || $tracking->coach_feedback || $tracking->coach_rating || $tracking->notes || $tracking->strava_link
                    || $tracking->rpe || $tracking->feeling || $tracking->completed_at))) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'start_date' => 'Ada catatan atau sesi pindahan pada rentang pengganti. Pilih tanggal mulai setelah sesi tersebut.',
                    ]);
                }
            }
            ProgramSessionTracking::where('enrollment_id', $enrollment->id)->where('session_day', '>', $offset)
                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'pending'))->delete();

            $data = [
                'title' => $plan['title'],
                'difficulty' => $plan['difficulty'],
                'distance_target' => $plan['target_distance'],
                'target_time' => $plan['goal_time'],
                'vdot_score' => $plan['initial_vdot'],
                'duration_weeks' => (int) ceil(($offset + count($plan['sessions'])) / 7),
                'program_json' => [
                    'sessions' => $sessions,
                    'summary' => $plan['coaching'],
                    'coach_plan' => [
                        'start_date' => $plan['start_date'], 'target_date' => $plan['target_date'],
                        'initial_vdot' => $plan['initial_vdot'], 'target_vdot' => $plan['target_vdot'],
                        'goal_time' => $plan['goal_time'],
                    ],
                ],
            ];
            if (empty($old->program_json['coach_plan']) || $old->is_published
                || ProgramEnrollment::where('program_id', $old->id)->where('id', '!=', $enrollment->id)->exists()) {
                $program = Program::create($data + [
                    'coach_id' => auth()->id(), 'slug' => \Illuminate\Support\Str::slug($plan['title']).'-'.\Illuminate\Support\Str::random(8),
                    'is_active' => true, 'is_published' => false,
                ]);
            } else {
                $old->update($data);
                $program = $old;
            }

            $history = $enrollment->reschedule_history ?? [];
            $history['deleted_session_days'] = array_values(array_filter($history['deleted_session_days'] ?? [],
                fn ($day) => $day <= $offset));
            $enrollment->update([
                'program_id' => $program->id, 'start_date' => $start, 'end_date' => $to,
                'target_race_date' => $to, 'status' => 'active', 'current_vdot' => $plan['initial_vdot'],
                'reschedule_history' => $history,
            ]);
            \App\Models\Notification::create([
                'user_id' => $enrollment->runner_id, 'type' => 'program_updated',
                'title' => 'Jadwal latihan diperbarui',
                'message' => 'Coach '.auth()->user()->name.' memperbarui program mulai '.$from->format('d M Y').'.',
                'reference_type' => 'program_enrollment', 'reference_id' => $enrollment->id, 'is_read' => false,
            ]);

            return response()->json(['success' => true, 'vdot' => $plan['initial_vdot']]);
        });
    }

    /**
     * Toggle enrollment status between active and inactive
     */
    public function toggleStatus(Request $request, ProgramEnrollment $enrollment)
    {
        // Verify coach authorization
        if ((int) $enrollment->program->coach_id !== (int) auth()->id()) {
            abort(403, 'Unauthorized access.');
        }

        $coach = auth()->user();
        $runner = $enrollment->runner;
        $isCurrentlyActive = ($enrollment->status === 'active');
        $newStatus = $isCurrentlyActive ? 'inactive' : 'active';

        $enrollment->status = $newStatus;
        if ($newStatus === 'inactive') {
            $enrollment->status_reason = 'Dinonaktifkan oleh Coach ' . $coach->name;
        } else {
            $enrollment->status_reason = null;
            if (! $enrollment->start_date) {
                $enrollment->start_date = now()->toDateString();
            }
        }
        $enrollment->save();

        // Send In-App Notification to Runner
        if ($runner) {
            $programTitle = $enrollment->program->title;
            $notifTitle = $newStatus === 'active'
                ? 'Program Latihan Diaktifkan'
                : 'Program Latihan Dinonaktifkan';
            $notifMsg = $newStatus === 'active'
                ? "Program latihan \"{$programTitle}\" telah diaktifkan kembali oleh Coach {$coach->name}. Anda dapat melihat jadwal latihan di kalender Anda."
                : "Program latihan \"{$programTitle}\" telah dinonaktifkan sementara oleh Coach {$coach->name}. Sesi latihan tidak akan ditampilkan di kalender Anda.";

            try {
                \App\Models\Notification::create([
                    'user_id' => $runner->id,
                    'type' => 'program_status_changed',
                    'title' => $notifTitle,
                    'message' => $notifMsg,
                    'reference_type' => 'App\Models\ProgramEnrollment',
                    'reference_id' => $enrollment->id,
                    'is_read' => false,
                ]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed creating program status notification: ' . $e->getMessage());
            }

            // WhatsApp Notification if enabled
            if (! empty($runner->phone) && ($runner->is_receive_wa ?? true)) {
                $waMessage = "Halo {$runner->name},\n\n"
                    . ($newStatus === 'active'
                        ? "Kabar baik! Program latihan \"{$programTitle}\" telah DIAKTIFKAN kembali oleh Coach {$coach->name}.\nJadwal latihan sudah dapat Anda akses di kalender RuangLari:\n" . route('runner.dashboard')
                        : "Pemberitahuan: Program latihan \"{$programTitle}\" telah DINONAKTIFKAN sementara oleh Coach {$coach->name}.\nSesi latihan tidak akan ditampilkan sementara di kalender latihan Anda.");
                try {
                    \App\Helpers\WhatsApp::send($runner->phone, $waMessage, 'transactional');
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Failed sending program status WA: ' . $e->getMessage());
                }
            }
        }

        $statusLabel = $newStatus === 'active' ? 'Aktif' : 'Non-aktif';
        $message = "Program latihan {$enrollment->program->title} untuk atlet {$runner->name} berhasil diubah menjadi {$statusLabel}.";

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $newStatus,
                'is_active' => ($newStatus === 'active'),
                'status_label' => $statusLabel,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
