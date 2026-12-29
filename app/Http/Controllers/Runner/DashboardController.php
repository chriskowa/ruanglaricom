<?php

namespace App\Http\Controllers\Runner;

use App\Http\Controllers\Controller;
use App\Models\CustomWorkout;
use App\Models\ProgramEnrollment;
use App\Models\ProgramSessionTracking;
use App\Models\StravaActivity;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        // Fail-safe: Auto-save any pending program from /buat-program-lari generator session
        if ($user && session()->has('pending_program_data')) {
            try {
                $savedEnrollment = app(\App\Http\Controllers\SelfGeneratedProgramController::class)->processAutoSaveDirect($user);
                if ($savedEnrollment) {
                    session()->flash('success', 'Program latihan Anda telah berhasil disimpan ke kalender!');
                    if (!$request->has('tab')) {
                        $request->merge(['tab' => 'calendar']);
                    }
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Dashboard auto-save failed: ' . $e->getMessage());
            }
        }

        $user->load('wallet');

        // Fetch active enrollments once with eager loaded relationships
        $activeEnrollments = ProgramEnrollment::where('runner_id', $user->id)
            ->where('status', 'active')
            ->with(['program.coach'])
            ->get();

        $enrollmentIds = $activeEnrollments->pluck('id')->toArray();

        // 1. Single batch query for Session Trackings across all active enrollments (eliminating N+1 query loops)
        $allTrackings = !empty($enrollmentIds)
            ? ProgramSessionTracking::whereIn('enrollment_id', $enrollmentIds)->get()->groupBy('enrollment_id')
            : collect();

        // 2. Fetch Weekly Reports only if user has active enrollments
        $weeklyReports = !empty($enrollmentIds)
            ? \App\Models\ProgramWeeklyReport::whereIn('enrollment_id', $enrollmentIds)
                ->where('status', 'published')
                ->latest('updated_at')
                ->get()
            : collect();

        $totalEarnings = 0;
        if ($user->wallet) {
            $totalEarnings = $user->wallet->transactions()
                ->where('type', 'commission')
                ->where('status', 'completed')
                ->sum('amount');
        }

        $startOfWeek = Carbon::now()->startOfWeek()->startOfDay();
        $endOfWeek = Carbon::now()->endOfWeek()->endOfDay();

        $weeklyPlannedKm = 0.0;
        $weeklyCompletedKm = 0.0;
        $weeklySessionsPlanned = 0;
        $weeklySessionsCompleted = 0;

        foreach ($activeEnrollments as $enrollment) {
            $program = $enrollment->program;
            if (! $program || ! $enrollment->start_date) {
                continue;
            }
            $sessions = $program->program_json['sessions'] ?? [];
            if (! is_array($sessions) || empty($sessions)) {
                continue;
            }

            // In-memory keyBy from pre-fetched session trackings
            $trackings = $allTrackings->get($enrollment->id, collect())->keyBy('session_day');

            foreach ($sessions as $session) {
                $day = (int) ($session['day'] ?? 0);
                if ($day <= 0) {
                    continue;
                }

                try {
                    $sessionDate = $enrollment->start_date->copy()->addDays($day - 1);
                } catch (\Exception $e) {
                    continue;
                }

                if (isset($trackings[$day]) && $trackings[$day]->rescheduled_date) {
                    $sessionDate = $trackings[$day]->rescheduled_date;
                }

                if ($sessionDate->lt($startOfWeek) || $sessionDate->gt($endOfWeek)) {
                    continue;
                }

                $dist = (float) ($session['distance'] ?? 0);
                $weeklyPlannedKm += $dist;
                $weeklySessionsPlanned++;

                $tracking = $trackings->get($day);
                if ($tracking && $tracking->status === 'completed') {
                    $weeklyCompletedKm += $dist;
                    $weeklySessionsCompleted++;
                }
            }
        }

        // Add UserActivity completed in current week
        $weeklyUserActivitiesKm = \App\Models\UserActivity::where('user_id', $user->id)
            ->where(function ($q) use ($startOfWeek, $endOfWeek) {
                $q->whereBetween('start_time', [$startOfWeek, $endOfWeek])
                  ->orWhere(function ($q2) use ($startOfWeek, $endOfWeek) {
                      $q2->whereNull('start_time')->whereBetween('created_at', [$startOfWeek, $endOfWeek]);
                  });
            })
            ->sum('distance_km');
        $weeklyCompletedKm += (float) $weeklyUserActivitiesKm;

        $customWorkouts = CustomWorkout::where('runner_id', $user->id)
            ->whereBetween('workout_date', [$startOfWeek, $endOfWeek])
            ->get();
        foreach ($customWorkouts as $cw) {
            $dist = (float) ($cw->distance ?? 0);
            $weeklyPlannedKm += $dist;
            $weeklySessionsPlanned++;
            if (($cw->status ?? 'pending') === 'completed') {
                $weeklyCompletedKm += $dist;
                $weeklySessionsCompleted++;
            }
        }

        $stravaConnected = (bool) $user->strava_access_token;

        // 3. Optimize Strava Queries: select only lightweight attributes to avoid loading huge raw JSON
        $recentStravaActivities = StravaActivity::where('user_id', $user->id)
            ->select([
                'id', 'user_id', 'strava_activity_id', 'name', 'type', 'start_date', 
                'distance_m', 'moving_time_s', 'elapsed_time_s', 'average_speed', 'total_elevation_gain',
                'created_at', 'updated_at'
            ])
            ->orderByDesc('start_date')
            ->take(5)
            ->get();

        $lastStravaActivity = $recentStravaActivities->first();
        $lastStravaSyncAt = $lastStravaActivity ? $lastStravaActivity->updated_at : null;

        $stravaWeekDistanceKm = (float) (StravaActivity::query()
            ->where('user_id', $user->id)
            ->whereBetween('start_date', [$startOfWeek, $endOfWeek])
            ->sum('distance_m') / 1000);

        $recentStravaActivities = $recentStravaActivities->map(function ($act) {
            $act->distance_km = $act->distance_m ? round($act->distance_m / 1000, 2) : 0;
            $act->pace_min_km = ($act->distance_m > 0) ? gmdate('i:s', (int) ($act->moving_time_s / ($act->distance_m / 1000))) : '-';
            $act->formatted_duration = gmdate('H:i:s', $act->moving_time_s);

            $type = strtolower($act->type ?? '');
            $act->border_color = match (true) {
                in_array($type, ['run', 'virtualrun', 'trailrun', 'treadmill']) => '#4CAF50',
                in_array($type, ['ride', 'virtualride', 'ebikeride']) => '#2196F3',
                $type === 'swim' => '#00BCD4',
                in_array($type, ['walk', 'hike']) => '#FF9800',
                default => '#9E9E9E'
            };

            $act->icon = match (true) {
                in_array($type, ['run', 'virtualrun', 'trailrun', 'treadmill']) => '🏃',
                in_array($type, ['ride', 'virtualride', 'ebikeride']) => '🚴',
                $type === 'swim' => '🏊',
                in_array($type, ['walk', 'hike']) => '🚶',
                default => '🏋️'
            };

            return $act;
        });

        $today = Carbon::now()->startOfDay();
        $next7 = Carbon::now()->addDays(6)->endOfDay();
        $rangeCursor = $today->copy();

        $workoutsByDate = [];
        for ($i = 0; $i < 7; $i++) {
            $workoutsByDate[$rangeCursor->format('Y-m-d')] = [];
            $rangeCursor->addDay();
        }

        $seenWorkoutKeys = [];
        $upcoming = [];

        foreach ($activeEnrollments as $enrollment) {
            $program = $enrollment->program;
            if (! $program || ! $enrollment->start_date) {
                continue;
            }
            $sessions = $program->program_json['sessions'] ?? [];
            if (! is_array($sessions) || empty($sessions)) {
                continue;
            }

            // In-memory keyBy from pre-fetched session trackings
            $trackings = $allTrackings->get($enrollment->id, collect())->keyBy('session_day');

            foreach ($sessions as $session) {
                $day = (int) ($session['day'] ?? 0);
                if ($day <= 0) {
                    continue;
                }
                try {
                    $date = $enrollment->start_date->copy()->addDays($day - 1);
                } catch (\Exception $e) {
                    continue;
                }
                $tracking = $trackings->get($day);
                if ($tracking && $tracking->rescheduled_date) {
                    $date = Carbon::parse($tracking->rescheduled_date);
                }
                if ($date->lt($today) || $date->gt($next7)) {
                    continue;
                }
                $key = 'program:'.$enrollment->id.':'.$day;
                if (isset($seenWorkoutKeys[$key])) {
                    continue;
                }
                $seenWorkoutKeys[$key] = true;

                $item = [
                    'date' => $date->format('Y-m-d'),
                    'date_label' => $date->format('D, d M'),
                    'type' => $session['type'] ?? 'Run',
                    'distance' => $session['distance'] ?? null,
                    'duration' => $session['duration'] ?? null,
                    'status' => $tracking ? ($tracking->status ?? 'pending') : 'pending',
                    'program_title' => $program->title,
                    'strava_link' => $tracking ? $tracking->strava_link : null,
                    'source' => 'program',
                    'enrollment_id' => $enrollment->id,
                    'session_day' => $day,
                    'week_number' => $session['week'] ?? floor(($day - 1) / 7) + 1,
                    'target_pace' => (in_array(strtolower(str_replace([' ', '-'], '_', $session['type'] ?? 'Run')), ['rest', 'rest_day', 'strength', 'yoga', 'cycling', 'cross_training']) || str_contains(strtolower($session['type'] ?? 'Run'), 'rest')) ? null : ($session['target_pace'] ?? $this->getPaceForSessionType($session['type'] ?? 'Run', $user->training_paces, $session['title'] ?? '', $session['description'] ?? '', $session['distance'] ?? null)),
                    'description' => $session['description'] ?? null,
                ];

                $upcoming[] = $item;
                $dateKey = $item['date'];
                if (isset($workoutsByDate[$dateKey])) {
                    $workoutsByDate[$dateKey][] = $item;
                }
            }
        }

        $customUpcoming = CustomWorkout::where('runner_id', $user->id)
            ->whereBetween('workout_date', [$today, $next7])
            ->orderBy('workout_date')
            ->get();
        foreach ($customUpcoming as $cw) {
            $key = 'custom:'.$cw->id;
            if (isset($seenWorkoutKeys[$key])) {
                continue;
            }
            $seenWorkoutKeys[$key] = true;

            $item = [
                'date' => $cw->workout_date->format('Y-m-d'),
                'date_label' => $cw->workout_date->format('D, d M'),
                'type' => $cw->type === 'race' ? ($cw->workout_structure['race_name'] ?? 'Race') : ($cw->type ?? 'Run'),
                'distance' => $cw->distance,
                'duration' => $cw->duration,
                'status' => $cw->status ?? 'pending',
                'program_title' => 'Custom',
                'strava_link' => null,
                'source' => 'custom',
                'custom_workout_id' => $cw->id,
                'week_number' => null,
                'target_pace' => null,
                'description' => $cw->description,
            ];

            $upcoming[] = $item;
            $dateKey = $item['date'];
            if (isset($workoutsByDate[$dateKey])) {
                $workoutsByDate[$dateKey][] = $item;
            }
        }

        $userActivities = \App\Models\UserActivity::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        foreach ($userActivities as $act) {
            $actDate = $act->start_time ? $act->start_time->format('Y-m-d') : $act->created_at->format('Y-m-d');
            $key = 'activity:'.$act->id;
            if (isset($seenWorkoutKeys[$key])) {
                continue;
            }
            $seenWorkoutKeys[$key] = true;

            $item = [
                'id' => $act->id,
                'date' => $actDate,
                'date_label' => $act->start_time ? $act->start_time->format('D, d M') : $act->created_at->format('D, d M'),
                'type' => 'Activity',
                'title' => $act->title,
                'distance' => (float) $act->distance_km,
                'duration' => $act->moving_time_s ? round($act->moving_time_s / 60) : 0,
                'formatted_duration' => $act->formatted_moving_time,
                'pace' => $act->formatted_avg_pace,
                'gain' => $act->elevation_gain_m,
                'calories' => $act->calories,
                'status' => 'completed',
                'program_title' => 'RuangLari Activity',
                'source' => 'activity',
                'activity_id' => $act->id,
                'coordinates' => $act->coordinates_json,
                'splits' => $act->splits_json,
                'notes' => $act->notes,
                'url' => route('activities.show', $act->id),
            ];

            if (isset($workoutsByDate[$actDate])) {
                $workoutsByDate[$actDate][] = $item;
            }
        }

        usort($upcoming, fn ($a, $b) => strcmp($a['date'], $b['date']));
        $upcoming = array_slice($upcoming, 0, 8);

        $nextWorkout = null;
        foreach ($upcoming as $w) {
            if (($w['status'] ?? 'pending') !== 'completed') {
                $nextWorkout = $w;
                break;
            }
        }
        $nextWorkout = $nextWorkout ?: ($upcoming[0] ?? null);

        $todayKey = $today->format('Y-m-d');
        $todayWorkouts = $workoutsByDate[$todayKey] ?? [];
        $todayWorkout = $todayWorkouts[0] ?? null;

        $weekStrip = [];
        $cursor = $today->copy();
        for ($i = 0; $i < 7; $i++) {
            $k = $cursor->format('Y-m-d');
            $items = $workoutsByDate[$k] ?? [];

            $completed = 0;
            $started = 0;
            $pending = 0;
            foreach ($items as $it) {
                $st = $it['status'] ?? 'pending';
                if ($st === 'completed') {
                    $completed++;
                } elseif ($st === 'started') {
                    $started++;
                } else {
                    $pending++;
                }
            }

            $status = 'rest';
            if (count($items) > 0) {
                if ($started > 0) {
                    $status = 'started';
                } elseif ($pending > 0) {
                    $status = 'pending';
                } else {
                    $status = 'completed';
                }
            }

            $weekStrip[] = [
                'date' => $k,
                'day_short' => $cursor->locale('id')->translatedFormat('D'),
                'day_num' => $cursor->format('d'),
                'is_today' => $k === $todayKey,
                'items_count' => count($items),
                'status' => $status,
                'completed_count' => $completed,
                'primary' => $items[0] ?? null,
            ];

            $cursor->addDay();
        }

        $now = Carbon::now();
        $hour = (int) $now->format('H');
        $greeting = match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat pagi',
            $hour >= 11 && $hour < 15 => 'Selamat siang',
            $hour >= 15 && $hour < 19 => 'Selamat sore',
            default => 'Selamat malam',
        };

        $registrations = \App\Models\Transaction::where(function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->orWhereHas('participants', function ($query) use ($user) {
                        $query->where('email', $user->email);
                    });
            });

        $nextRace = \App\Models\Event::query()
            ->whereIn('id', (clone $registrations)->select('event_id')
                ->whereIn('payment_status', ['paid', 'settlement', 'capture']))
            ->upcoming()
            ->first();

        $eventRegistrations = $registrations
            ->with(['event', 'participants.category'])
            ->orderBy('id', 'desc')
            ->paginate(5, ['*'], 'events_page');

        // 4. Re-use $activeEnrollments instead of executing a duplicate query!
        $enrollments = $activeEnrollments->filter(function ($e) {
            return $e->program && $e->program->is_active;
        })->values();

        // Get Program Bag (Purchased)
        $programBag = ProgramEnrollment::where('runner_id', $user->id)
            ->where('status', 'purchased')
            ->with(['program.coach'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Check for program activation or conflict modal trigger
        $targetActivateId = $request->query('activate_program') ?: request('activate_program', session('new_program_bag_id'));
        $pendingProgramToActivate = null;
        if ($targetActivateId) {
            $pendingProgramToActivate = $programBag->firstWhere('id', (int) $targetActivateId);
        }
        if (! $pendingProgramToActivate && session('show_replace_modal') && $programBag->isNotEmpty()) {
            $pendingProgramToActivate = $programBag->first();
        }
        if (! $pendingProgramToActivate && $programBag->isNotEmpty()) {
            $recentBagItem = $programBag->first(function ($item) {
                return $item->created_at && $item->created_at->diffInMinutes(now()) <= 10;
            });
            if ($recentBagItem && ($request->has('activate_program') || session()->has('new_program_bag_id') || session('show_replace_modal'))) {
                $pendingProgramToActivate = $recentBagItem;
            }
        }
        $hasActiveProgram = $activeEnrollments->isNotEmpty();
        $shouldShowConflictModal = false;

        // If runner has NO active program and requested to activate a program from bag, activate immediately!
        if (! $hasActiveProgram && $targetActivateId && $pendingProgramToActivate) {
            $startDate = Carbon::today();
            $durationWeeks = $pendingProgramToActivate->program?->duration_weeks ?? 12;
            $endDate = $startDate->copy()->addWeeks($durationWeeks);

            $pendingProgramToActivate->update([
                'status' => 'active',
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]);

            return redirect()->route('runner.dashboard', ['tab' => 'calendar'])
                ->with('success', 'Program ' . ($pendingProgramToActivate->program?->title ?? '') . ' berhasil diaktifkan di kalender latihan Anda!');
        }

        // If runner HAS an active program and requested activation from overview, redirect directly to calendar tab
        if ($hasActiveProgram && ($targetActivateId || $request->query('apply_enrollment')) && $request->query('tab') !== 'calendar') {
            $enrollmentId = $targetActivateId ?: $request->query('apply_enrollment');
            return redirect()->route('runner.dashboard', [
                'tab' => 'calendar',
                'apply_enrollment' => $enrollmentId,
            ]);
        }

        // Get Cancelled Programs (History/Archive)
        $cancelledPrograms = ProgramEnrollment::where('runner_id', $user->id)
            ->where('status', 'cancelled')
            ->with(['program.coach'])
            ->orderBy('updated_at', 'desc')
            ->get();

        // Strip heavy JSON bloat (program_json, faq_json, prerequisites_json) before passing to views
        // to prevent 1.5MB+ HTML serialization and FastCGI 503 timeouts
        $hideProgramBloat = ['program_json', 'description', 'faq_json', 'prerequisites_json'];
        $cleanProgramModel = function ($enrollment) use ($hideProgramBloat) {
            if ($enrollment && $enrollment->program) {
                $enrollment->program->makeHidden($hideProgramBloat);
            }
            return $enrollment;
        };

        $programBag->each($cleanProgramModel);
        $cancelledPrograms->each($cleanProgramModel);
        $enrollments->each($cleanProgramModel);
        $activeEnrollments->each($cleanProgramModel);
        if ($pendingProgramToActivate) {
            $cleanProgramModel($pendingProgramToActivate);
        }

        // Training Profile Data via service
        $trainingProfile = app(\App\Services\RunningProfileService::class)->getProfile($user);
        $hasActiveProgram = $activeEnrollments->isNotEmpty();
        $isAutoTarget = empty($user->weekly_km_target);
        $effectiveTarget = ($user->weekly_km_target && (float)$user->weekly_km_target > 0)
            ? (float)$user->weekly_km_target
            : round($weeklyPlannedKm, 1);

        $trainingProfile['weekly_planned_km'] = round($weeklyPlannedKm, 1);
        $trainingProfile['weekly_completed_km'] = round($weeklyCompletedKm, 1);
        $trainingProfile['auto_weekly_km_target'] = round($weeklyPlannedKm, 1);
        $trainingProfile['is_auto_target'] = $isAutoTarget;
        $trainingProfile['has_active_program'] = $hasActiveProgram;
        $trainingProfile['weekly_km_target'] = $effectiveTarget;
        $trainingProfile['manual_weekly_km_target'] = $user->weekly_km_target ? (float)$user->weekly_km_target : null;

        // Check 40 Days Challenge Enrollment
        $isEnrolled40Days = $enrollments->contains(function ($enrollment) {
            return $enrollment->program_id == 9 ||
                   ($enrollment->program && ($enrollment->program->hardcoded === '40days' || \Illuminate\Support\Str::contains($enrollment->program->slug, '40days')));
        });

        // Get Run Connect history
        $runConnectHistory = \App\Models\RunningAnalysis\Trial::where('runner_id', $user->id)
            ->whereIn('status', [
                \App\Models\RunningAnalysis\Trial::STATUS_PUBLISHED,
                \App\Models\RunningAnalysis\Trial::STATUS_APPROVED
            ])
            ->with(['session', 'latestReport'])
            ->orderBy('published_at', 'desc')
            ->get();

        // Backup original Run Connect history
        $runConnectHistoryOriginal = \App\Models\RunThread::where('creator_id', $user->id)
            ->orWhereHas('participants', function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->whereIn('status', ['joined', 'pending']);
            })
            ->with(['creator', 'participants.user'])
            ->orderBy('start_date', 'desc')
            ->orderBy('start_time', 'desc')
            ->get();

        // 5. Limit Marketplace Queries on Dashboard to latest items instead of fetching unlimited rows
        $marketplacePurchases = \App\Models\Marketplace\MarketplaceOrder::where('buyer_id', $user->id)
            ->with(['items.product.primaryImage', 'seller'])
            ->latest()
            ->take(5)
            ->get();

        $wishlistedProducts = \App\Models\Marketplace\MarketplaceWishlist::where('user_id', $user->id)
            ->with(['product.primaryImage', 'product.seller.city', 'product.brand'])
            ->latest()
            ->take(6)
            ->get();

        $pacerProfile = $user->pacer()->first();
        $pacerInboxCount = $pacerProfile
            ? \App\Models\PacerBooking::where('pacer_id', $pacerProfile->id)
                ->where('status', \App\Enums\PacerBookingStatus::PAID->value)
                ->count()
            : 0;
        $myPacerBookingsCount = \App\Models\PacerBooking::where('runner_id', $user->id)
            ->whereIn('status', [
                \App\Enums\PacerBookingStatus::PENDING->value,
                \App\Enums\PacerBookingStatus::PAID->value,
                \App\Enums\PacerBookingStatus::ACCEPTED->value,
                \App\Enums\PacerBookingStatus::CONFIRMED->value,
            ])
            ->count();

        $garminConnected = \Illuminate\Support\Facades\Schema::hasTable('garmin_connections')
            && \App\Models\GarminConnection::where('user_id', $user->id)->exists();

        return view('runner.dashboard', [
            'garminConnected' => $garminConnected,
            'activeEnrollments' => $activeEnrollments,
            'walletBalance' => $user->wallet ? $user->wallet->balance : 0,
            'totalEarnings' => $totalEarnings,
            'weeklyPlannedKm' => round($weeklyPlannedKm, 1),
            'weeklyCompletedKm' => round($weeklyCompletedKm, 1),
            'weeklySessionsPlanned' => $weeklySessionsPlanned,
            'weeklySessionsCompleted' => $weeklySessionsCompleted,
            'stravaConnected' => $stravaConnected,
            'lastStravaSyncAt' => $lastStravaSyncAt,
            'lastStravaActivity' => $lastStravaActivity,
            'stravaWeekDistanceKm' => round($stravaWeekDistanceKm, 1),
            'upcomingWorkouts' => $upcoming,
            'recentStravaActivities' => $recentStravaActivities,
            'nextWorkout' => $nextWorkout,
            'weekStrip' => $weekStrip,
            'todayWorkout' => $todayWorkout,
            'todayWorkoutCount' => count($todayWorkouts),
            'greeting' => $greeting,
            'weeklyReports' => $weeklyReports,
            'eventRegistrations' => $eventRegistrations,
            'nextRace' => $nextRace,
            'marketplacePurchases' => $marketplacePurchases,
            'wishlistedProducts' => $wishlistedProducts,
            // Calendar fields
            'enrollments' => $enrollments,
            'programBag' => $programBag,
            'pendingProgramToActivate' => $pendingProgramToActivate,
            'shouldShowConflictModal' => $shouldShowConflictModal,
            'cancelledPrograms' => $cancelledPrograms,
            'trainingProfile' => $trainingProfile,
            'isEnrolled40Days' => $isEnrolled40Days,
            'runConnectHistory' => $runConnectHistoryOriginal,
            'publishedTrials' => $runConnectHistory,
            'userActivities' => $userActivities,
            'pacerProfile' => $pacerProfile,
            'pacerInboxCount' => $pacerInboxCount,
            'myPacerBookingsCount' => $myPacerBookingsCount,
        ]);
    }

    /**
     * Helper to get pace string based on session type
     */
    private function getPaceForSessionType($type, $paces, $title = '', $description = '', $distance = null)
    {
        if (! $paces) {
            return null;
        }

        $typeLower = strtolower(str_replace([' ', '-'], '_', $type));
        if (in_array($typeLower, ['rest', 'rest_day', 'strength', 'yoga', 'cycling', 'cross_training']) || str_contains($typeLower, 'rest')) {
            return null;
        }

        $key = null;

        // Clean out any embedded guide metadata so it does not falsely trigger threshold keywords
        $cleanDescription = preg_replace('/\[LT1\/LT2 Guide:.*?\]/is', '', $description ?? '');
        $titleLower = strtolower($title);
        $combinedText = strtolower($typeLower . ' ' . $title . ' ' . $cleanDescription);
        $isNotThreshold = str_contains($combinedText, 'bukan threshold') || str_contains($combinedText, 'not threshold') || str_contains($combinedText, 'non-threshold');

        // Explicit Session Time Markers (AM vs PM) in Norwegian Double Threshold
        $isExplicitPm = !$isNotThreshold && (
            str_contains($titleLower, '[pm') ||
            str_contains($titleLower, 'pm dt') ||
            str_contains($titleLower, '1b') ||
            str_contains($titleLower, '2b') ||
            str_contains($combinedText, '[pm') ||
            str_contains($combinedText, 'sesi sore') ||
            str_contains($combinedText, 'threshold sore') ||
            str_contains($combinedText, 'tujuan sesi sore') ||
            str_contains($combinedText, 'sub-lt2 sore') ||
            str_contains($combinedText, '88-90%') ||
            str_contains($combinedText, 'pace 10k-15k') ||
            str_contains($combinedText, '10k-15k')
        );

        $isExplicitAm = !$isNotThreshold && (
            str_contains($titleLower, '[am') ||
            str_contains($titleLower, 'am dt') ||
            str_contains($titleLower, '1a') ||
            str_contains($titleLower, '2a') ||
            str_contains($combinedText, '[am') ||
            str_contains($combinedText, 'sesi pagi') ||
            str_contains($combinedText, 'sub-threshold pagi') ||
            str_contains($combinedText, 'tujuan sesi pagi') ||
            str_contains($combinedText, 'sub-lt2 pagi') ||
            str_contains($combinedText, '85-87%')
        );

        if (str_contains($typeLower, 'easy') || str_contains($typeLower, 'recovery') || str_contains($typeLower, 'warmup') || str_contains($typeLower, 'cool')) {
            $key = 'E';
        } elseif ($isExplicitPm && !$isExplicitAm) {
            // PM Threshold is Upper Threshold (LT2 / T Pace ~ 88-90% HRmax, 10K-15K Pace)
            $key = 'T';
        } elseif ($isExplicitAm) {
            // AM Threshold is Sub-Threshold (LT1 Pace ~ 85-87% HRmax, HM-Marathon Pace)
            $key = 'LT1';
        } elseif (str_contains($typeLower, 'sub_threshold') || str_contains($typeLower, 'sub-threshold') || str_contains($typeLower, 'lt1') || str_contains($typeLower, 'aerobic_threshold')) {
            $key = 'LT1';
        } elseif (str_contains($typeLower, 'tempo') || str_contains($typeLower, 'threshold') || str_contains($typeLower, 'lt2') || str_contains($typeLower, 'mlss')) {
            $key = 'T';
        } elseif (str_contains($typeLower, 'race') || str_contains($typeLower, 'time_trial')) {
            $key = 'T';
        } elseif (str_contains($typeLower, 'long') || str_contains($typeLower, 'marathon')) {
            $key = 'M';
        } elseif (str_contains($typeLower, 'interval') || str_contains($typeLower, 'vo2max')) {
            if (!$isNotThreshold && (str_contains($combinedText, 'sub-threshold') || str_contains($combinedText, 'sub_threshold') || str_contains($combinedText, 'lt1'))) {
                $key = 'LT1';
            } elseif (!$isNotThreshold && (str_contains($combinedText, 'double threshold') || str_contains($combinedText, 'threshold') || str_contains($combinedText, 'lt2') || str_contains($combinedText, 'mlss'))) {
                $key = 'T';
            } else {
                $key = 'I';
            }
        } elseif (str_contains($typeLower, 'repetition') || str_contains($typeLower, 'speed') || str_contains($typeLower, 'hill')) {
            if (!$isNotThreshold && (str_contains($combinedText, 'sub-threshold') || str_contains($combinedText, 'sub_threshold') || str_contains($combinedText, 'lt1'))) {
                $key = 'LT1';
            } elseif (!$isNotThreshold && (str_contains($combinedText, 'threshold') || str_contains($combinedText, 'lt2'))) {
                $key = 'T';
            } else {
                $key = 'R';
            }
        } else {
            if (!$isNotThreshold && (str_contains($combinedText, 'sub-threshold') || str_contains($combinedText, 'sub_threshold') || str_contains($combinedText, 'lt1'))) {
                $key = 'LT1';
            } elseif (!$isNotThreshold && (str_contains($combinedText, 'threshold') || str_contains($combinedText, 'lt2'))) {
                $key = 'T';
            } else {
                $key = 'E';
            }
        }

        // Logic override: If Interval (I) and matches short distance patterns (e.g. 100m, 200m, 400m)
        if ($key === 'I') {
            $combined = strtolower($title . ' ' . $cleanDescription);
            $isThreshold = !$isNotThreshold && (str_contains($combined, 'threshold') || str_contains($combined, 'lt1') || str_contains($combined, 'lt2'));

            // DO NOT override if this is explicitly a threshold / LT interval
            if (!$isThreshold) {
                // Replace common separators/slashes with spaces to ease regex matching
                $combinedCleaned = str_replace(['/', ',', ';', '-'], ' ', $combined);
                
                // Remove rest/recovery patterns so recovery jog distances are not misidentified as work distances
                $cleanText = preg_replace('/\b\d+(?:\s*(?:m|km|min|minutes|s|sec|seconds))?\s*(?:jog|rec|walk|rest|easy|active|recovery)\b/i', '', $combinedCleaned);
                $cleanText = preg_replace('/\b(?:jog|rec|walk|rest|easy|active|recovery)\s*\d+(?:\s*(?:m|km|min|minutes|s|sec|seconds))?\b/i', '', $cleanText);

                $isShort = false;
                if ($distance !== null && is_numeric($distance) && floatval($distance) <= 0.605) {
                    $isShort = true;
                } elseif (preg_match('/(?:^|[^\d])(100|200|300|400|500|600)\s*m\b/i', $cleanText)) {
                    $isShort = true;
                } elseif (preg_match('/(?:^|[^\d])0\.[1-6]\s*km\b/i', $cleanText)) {
                    $isShort = true;
                }

                if ($isShort) {
                    $key = 'R';
                }
            }
        }

        $pace = $paces[$key] ?? null;
        if (! $pace && $key === 'LT1') {
            $pace = $paces['M'] ?? $paces['E'] ?? null;
        }
        if (! $pace && $key === 'LT2') {
            $pace = $paces['T'] ?? null;
        }
        if (! $pace && $key === 'M') {
            $pace = $paces['E'] ?? null;
        }

        if ($pace) {
            $m = floor($pace);
            $s = round(($pace - $m) * 60);

            return sprintf('@ %d:%02d/km', $m, $s);
        }

        return null;
    }

    /**
     * Toggle WhatsApp Notification Setting
     */
    public function toggleWaNotification(\Illuminate\Http\Request $request)
    {
        $validated = $request->validate([
            'is_receive_wa' => 'required|boolean',
        ]);

        $user = auth()->user();

        if ($validated['is_receive_wa'] && !$user->hasActiveWaSubscription()) {
            return response()->json([
                'success' => false,
                'require_subscription' => true,
                'is_receive_wa' => false,
                'message' => 'Notifikasi WhatsApp program harian memerlukan langganan aktif (Rp 20.000 / bulan).',
            ], 403);
        }

        $user->update([
            'is_receive_wa' => $validated['is_receive_wa'],
        ]);

        return response()->json([
            'success' => true,
            'is_receive_wa' => $user->is_receive_wa,
            'has_subscription' => $user->hasActiveWaSubscription(),
            'expires_at' => $user->wa_subscription_expires_at ? $user->wa_subscription_expires_at->translatedFormat('d F Y') : null,
            'message' => $user->is_receive_wa 
                ? 'Notifikasi WhatsApp program harian berhasil diaktifkan.' 
                : 'Notifikasi WhatsApp program harian berhasil dinonaktifkan.',
        ]);
    }
}
